<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CashRegister;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Services\ReportService;
use App\Support\Money;
use App\Support\Status;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashierController extends Controller
{
    public function index(Request $r, ReportService $rep)
    {
        $day = Carbon::parse($r->query('date', today()->toDateString()));
        $tx = CashTransaction::with('user')->whereBetween('created_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])->orderByDesc('id')->get();
        $byMethod = [];
        foreach ($tx as $t) $byMethod[$t->method] = ($byMethod[$t->method] ?? 0) + ($t->direction === 'in' ? 1 : -1) * Money::int($t->amount);
        return view('admin.cashier.index', [
            'day' => $day, 'tx' => $tx, 'byMethod' => $byMethod,
            'in' => Money::int($tx->where('direction', 'in')->sum('amount')), 'out' => Money::int($tx->where('direction', 'out')->sum('amount')),
            'open' => CashRegister::with('opener')->whereNull('closed_at')->latest('id')->first(),
            'registers' => CashRegister::with('opener')->whereNotNull('closed_at')->latest('id')->limit(8)->get(),
            'toVerify' => Payment::with('reservation')->where('status', Status::PAY_DECLARED)->latest('id')->get(),
            'recv' => $rep->receivables(),
        ]);
    }

    public function open(Request $r)
    {
        $v = $r->validate(['opening_float' => 'required|integer|min:0']);
        if (CashRegister::whereNull('closed_at')->exists()) throw new DomainException('Une session de caisse est déjà ouverte.');
        $reg = CashRegister::create(['opened_by' => $r->user()->id, 'opened_at' => now(), 'opening_float' => $v['opening_float']]);
        AuditLog::record('cash.opened', $reg, ['float' => $v['opening_float']]);
        return back()->with('success', 'Caisse ouverte.');
    }

    public function close(Request $r, CashRegister $register)
    {
        $v = $r->validate(['counted_cash' => 'required|integer|min:0', 'notes' => 'nullable|string|max:255']);
        if ($register->closed_at) throw new DomainException('Cette session est déjà clôturée.');
        DB::transaction(function () use ($register, $r, $v) {
            $cash = CashTransaction::where('cash_register_id', $register->id)->where('method', 'cash');
            $expected = Money::int($register->opening_float) + Money::int((clone $cash)->where('direction', 'in')->sum('amount')) - Money::int((clone $cash)->where('direction', 'out')->sum('amount'));
            $register->update(['closed_at' => now(), 'closed_by' => $r->user()->id, 'expected_cash' => $expected, 'counted_cash' => $v['counted_cash'], 'notes' => $v['notes'] ?? null]);
            AuditLog::record('cash.closed', $register, ['expected' => $expected, 'counted' => $v['counted_cash'], 'gap' => $v['counted_cash'] - $expected]);
        });
        return back()->with('success', 'Caisse clôturée.');
    }
}
