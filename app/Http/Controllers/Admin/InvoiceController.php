<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Stay;
use App\Services\InvoiceService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $service) {}

    public function index(Request $r)
    {
        $q = Invoice::with(['customer', 'stay'])->latest('id');
        if ($t = trim((string) $r->query('q'))) $q->where(fn ($w) => $w->where('number', 'like', "%$t%")->orWhereHas('customer', fn ($c) => $c->where('last_name', 'like', "%$t%")->orWhere('first_name', 'like', "%$t%")));
        if ($s = $r->query('type')) $q->where('type', $s);
        return view('admin.invoices.index', ['invoices' => $q->paginate(25)->withQueryString()]);
    }

    private function data(Invoice $invoice): array
    {
        $invoice->load(['items', 'customer', 'stay', 'parent']);
        $folio = $invoice->stay?->folio();
        return ['invoice' => $invoice, 'folio' => $folio];
    }

    public function show(Invoice $invoice) { return view('admin.invoices.show', $this->data($invoice)); }

    public function a4(Invoice $invoice)
    {
        $invoice->increment('prints');
        return view('print.invoice', $this->data($invoice) + ['copy' => $invoice->prints > 1]);
    }

    public function thermal(Request $r, Invoice $invoice)
    {
        $invoice->increment('prints');
        if ($invoice->prints > 1) AuditLog::record('invoice.reprinted', $invoice, ['copy' => $invoice->prints]);
        return view('print.invoice-thermal', $this->data($invoice) + ['copy' => $invoice->prints > 1, 'auto' => $r->boolean('auto')]);
    }

    public function void(Request $r, Invoice $invoice)
    {
        $note = $this->service->void($invoice, $r->user(), (string) $r->input('reason'));
        return redirect()->route('admin.invoices.show', $note)->with('success', 'Facture annulée par l\'avoir ' . $note->number . '.');
    }

    public function issue(Request $r, Stay $stay)
    {
        abort_if($stay->isActive(), 422, 'Le séjour est en cours : la facture est émise au départ.');
        $inv = $this->service->issueForStay($stay, $r->user());
        return redirect()->route('admin.invoices.show', $inv)->with('success', 'Facture ' . $inv->number . ' émise.');
    }
}
