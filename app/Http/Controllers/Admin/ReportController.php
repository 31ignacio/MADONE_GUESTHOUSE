<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Stay;
use App\Services\ReportService;
use App\Support\Money;
use App\Support\Status;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class ReportController extends Controller
{
    public function index(Request $r, ReportService $rep)
    {
        [$from, $to, $label, $key] = $rep->period($r);
        return view('admin.reports.index', [
            'label' => $label, 'key' => $key, 'from' => $from, 'to' => $to,
            'revenue' => $rep->revenue($from, $to), 'cash' => $rep->cashflow($from, $to), 'recv' => $rep->receivables(),
            'stays' => Stay::whereBetween('actual_check_out_at', [$from, $to])->count(),
            'penalties' => Money::int(Stay::whereBetween('actual_check_out_at', [$from, $to])->sum('early_departure_penalty')),
        ]);
    }

    /** Export CSV des encaissements de la période (compatible Excel : séparateur « ; », UTF-8 avec BOM). */
    public function export(Request $r, ReportService $rep)
    {
        [$from, $to] = $rep->period($r);
        $rows = Payment::with(['receiver', 'stay', 'reservation'])->where('status', Status::PAY_VERIFIED)->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')->get();
        return response()->streamDownload(function () use ($rows) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, ['Référence', 'Date', 'Montant (FCFA)', 'Moyen', 'Transaction', 'Séjour', 'Réservation', 'Encaissé par'], ';');
            foreach ($rows as $p) fputcsv($o, [$p->reference, $p->paid_at->format('d/m/Y H:i'), Money::int($p->amount), Status::method($p->method), $p->transaction_reference, $p->stay?->code, $p->reservation?->reference, $p->receiver?->name], ';');
            fclose($o);
        }, 'encaissements_' . now()->format('Ymd_His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function audit(Request $r)
    {
        $q = AuditLog::with('user')->latest('id');
        if ($a = $r->query('action')) $q->where('action', 'like', "%$a%");
        if ($u = $r->query('user')) $q->where('user_id', $u);
        return view('admin.reports.audit', ['logs' => $q->paginate(40)->withQueryString(), 'users' => \App\Models\User::orderBy('name')->get()]);
    }

    public function backups()
    {
        $dir = config('guesthouse.backup_dir');
        $files = collect(Storage::disk('local')->files($dir))->map(fn ($f) => ['name' => basename($f), 'size' => Storage::disk('local')->size($f), 'date' => \Carbon\Carbon::createFromTimestamp(Storage::disk('local')->lastModified($f))])->sortByDesc('date')->values();
        return view('admin.reports.backups', compact('files'));
    }

    public function backupCreate()
    {
        $c = config('database.connections.mysql');
        $dir = config('guesthouse.backup_dir');
        Storage::disk('local')->makeDirectory($dir);
        $file = $dir . '/gh_' . now()->format('Ymd_His') . '.sql';
        $path = Storage::disk('local')->path($file);
        $p = new Process([env('MYSQLDUMP_PATH', 'mysqldump'), '--single-transaction', '--routines', '-h', $c['host'], '-P', (string) $c['port'], '-u', $c['username'], '--result-file=' . $path, $c['database']], null, ['MYSQL_PWD' => (string) $c['password']]);
        $p->setTimeout(300);
        $p->run();
        if (!$p->isSuccessful() || !is_file($path)) {
            @unlink($path);
            throw new DomainException('Sauvegarde impossible : ' . trim($p->getErrorOutput() ?: 'mysqldump introuvable. Renseignez MYSQLDUMP_PATH dans .env.'));
        }
        AuditLog::record('backup.created', null, ['file' => basename($file)]);
        return back()->with('success', 'Sauvegarde créée : ' . basename($file));
    }

    public function backupDownload(string $file)
    {
        abort_unless(preg_match('/^gh_\d{8}_\d{6}\.sql$/', $file), 404);
        $path = config('guesthouse.backup_dir') . '/' . $file;
        abort_unless(Storage::disk('local')->exists($path), 404);
        AuditLog::record('backup.downloaded', null, ['file' => $file]);
        return Storage::disk('local')->download($path);
    }
}
