<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\MinibarProduct;
use App\Models\Service;
use App\Models\Stay;
use App\Models\StayConsumption;
use App\Services\AvailabilityService;
use App\Services\MinibarService;
use App\Services\PaymentService;
use App\Services\StayService;
use App\Support\Status;
use DomainException;
use Illuminate\Http\Request;

class StayController extends Controller
{
    public function __construct(private StayService $stays) {}

    public function show(Stay $stay, AvailabilityService $avail)
    {
        $stay->load(['customer', 'room.type', 'reservation', 'occupants', 'history.room', 'events.user']);
        $folio = $stay->folio();
        $rooms = collect();
        $extensionRooms = collect();
        if ($stay->isActive()) {
            $until = max($stay->end_date->toDateString(), today()->addDay()->toDateString());
            $rooms = \App\Models\Room::where('is_active', true)->where('operational_state', Status::CLEAN)->where('id', '!=', $stay->room_id)->orderBy('number')->get()
                ->filter(fn ($r) => $avail->roomIsFree($r->id, today()->toDateString(), $until, null, $stay->id));

            $requestedEnd = (string) request()->session()->getOldInput('new_end', '');
            if ($requestedEnd > $stay->end_date->toDateString()) {
                $extensionRooms = $avail->availableRooms(today()->toDateString(), $requestedEnd, $stay->guests_count)
                    ->where('operational_state', Status::CLEAN)
                    ->reject(fn ($r) => $r->id === $stay->room_id)
                    ->values();
            }
        }
        return view('admin.stays.show', [
            'stay' => $stay, 'folio' => $folio, 'rooms' => $rooms, 'extensionRooms' => $extensionRooms,
            'services' => Service::where('is_active', true)->orderBy('name')->get(),
            'minibarProducts' => $stay->isActive()
                ? MinibarProduct::where('is_active', true)
                    ->with(['roomStocks' => fn ($query) => $query->where('room_id', $stay->room_id)])
                    ->orderBy('name')->get()
                    ->filter(fn ($product) => ($product->roomStocks->first()?->quantity ?? 0) > 0)
                    ->values()
                : collect(),
            'payments' => $stay->payments()->with('receiver')->latest('id')->get(),
            'invoice' => Invoice::where('stay_id', $stay->id)->where('type', 'invoice')->where('status', 'issued')->first(),
            'preview' => $stay->isActive() ? $this->stays->previewCheckout($stay) : null,
        ]);
    }

    public function extend(Request $r, Stay $stay)
    {
        $v = $r->validate(['new_end' => 'required|date', 'room_id' => 'nullable|integer|exists:rooms,id']);
        try {
            $this->stays->extend($stay, $r->user(), $v['new_end'], isset($v['room_id']) ? (int) $v['room_id'] : null);
        } catch (DomainException $e) {
            return back()->withErrors(['new_end' => $e->getMessage()])->withInput();
        }
        return back()->with('success', 'Séjour prolongé.');
    }

    public function changeRoom(Request $r, Stay $stay)
    {
        $v = $r->validate(['room_id' => 'required|exists:rooms,id', 'reason' => 'nullable|string|max:255']);
        $this->stays->changeRoom($stay, $r->user(), (int) $v['room_id'], $v['reason'] ?? null);
        return back()->with('success', 'Chambre changée.');
    }

    public function addService(Request $r, Stay $stay)
    {
        $v = $r->validate(['description' => 'required|string|max:150', 'qty' => 'required|integer|min:1|max:99', 'unit_price' => 'required|integer|min:0']);
        $this->stays->addService($stay, $r->user(), $v['description'], (int) $v['qty'], (int) $v['unit_price']);
        return back()->with('success', 'Prestation ajoutée au compte.');
    }

    public function addMinibar(Request $r, Stay $stay, MinibarService $minibar)
    {
        $values = $r->validate([
            'product_id' => 'required|integer|exists:minibar_products,id',
            'quantity' => 'required|integer|min:1|max:9999',
            'idempotency_key' => 'required|uuid',
        ]);
        $minibar->recordConsumption(
            $stay,
            MinibarProduct::findOrFail($values['product_id']),
            (int) $values['quantity'],
            $values['idempotency_key'],
            $r->user(),
        );

        return back()->with('success', 'Boisson ajoutée au compte après vérification.');
    }

    public function voidService(Request $r, StayConsumption $consumption)
    {
        $this->stays->voidService($consumption, $r->user(), (string) $r->input('reason'));
        return back()->with('success', 'Ligne annulée (conservée dans l\'historique).');
    }

    public function checkoutForm(Stay $stay)
    {
        abort_unless($stay->isActive(), 404);
        $stay->load(['customer', 'room']);
        return view('admin.stays.checkout', ['stay' => $stay, 'p' => $this->stays->previewCheckout($stay), 'folio' => $stay->folio()]);
    }

    public function checkout(Request $r, Stay $stay)
    {
        $v = $r->validate([
            'reason' => 'nullable|string|max:255', 'waive_penalty' => 'nullable|boolean', 'allow_debt' => 'nullable|boolean',
            'pay_amount' => 'nullable|integer|min:0', 'pay_method' => 'nullable|in:cash,mtn,moov,celtiis,card',
            'pay_tx' => 'nullable|string|max:80', 'idempotency_key' => 'nullable|string|max:64',
            'refund_now' => 'nullable|boolean', 'refund_method' => 'nullable|in:cash,mtn,moov,celtiis,card',
        ]);
        $o = ['reason' => $v['reason'] ?? null, 'waive_penalty' => $r->boolean('waive_penalty'), 'allow_debt' => $r->boolean('allow_debt'),
            'refund_now' => $r->boolean('refund_now') && $r->user()->can('refunds.create'), 'refund_method' => $v['refund_method'] ?? 'cash'];
        if ($r->user()->can('cashier.use') && !empty($v['pay_amount'])) {
            $o['pay'] = ['amount' => $v['pay_amount'], 'method' => $v['pay_method'] ?? 'cash', 'transaction_reference' => $v['pay_tx'] ?? null, 'idempotency_key' => $v['idempotency_key'] ?? null];
        }
        $stay = $this->stays->checkOut($stay, $r->user(), $o);
        $invoice = Invoice::where('stay_id', $stay->id)->where('type', 'invoice')->where('status', 'issued')->first();
        return ($invoice && $r->user()->can('invoices.view') ? redirect()->route('admin.invoices.show', $invoice) : redirect()->route('admin.stays.show', $stay))
            ->with('success', 'Départ enregistré. La chambre est à nettoyer.');
    }

    public function pay(Request $r, Stay $stay, PaymentService $payments)
    {
        $v = $r->validate(['amount' => 'required|integer|min:1', 'method' => 'required|in:cash,mtn,moov,celtiis,card', 'transaction_reference' => 'nullable|string|max:80', 'idempotency_key' => 'required|string|max:64', 'notes' => 'nullable|string|max:255']);
        $payments->record($r->user(), $v + ['stay_id' => $stay->id]);
        return back()->with('success', 'Paiement enregistré.');
    }

    public function refund(Request $r, Stay $stay, PaymentService $payments)
    {
        $v = $r->validate(['amount' => 'required|integer|min:1', 'method' => 'required|in:cash,mtn,moov,celtiis,card', 'reason' => 'required|string|max:255']);
        $payments->refund($r->user(), $v + ['stay_id' => $stay->id]);
        return back()->with('success', 'Remboursement enregistré.');
    }

    /** Ticket de réception 80 mm. Première impression = original ; les suivantes sont tracées « DUPLICATA ». */
    public function ticket(Request $r, Stay $stay)
    {
        $stay->load(['customer', 'room.type', 'reservation']);
        $duplicate = $stay->ticket_prints > 0;
        $stay->increment('ticket_prints');
        if ($duplicate) AuditLog::record('stay.ticket_reprinted', $stay, ['copy' => $stay->ticket_prints]);
        return view('print.ticket', ['stay' => $stay, 'folio' => $stay->folio(), 'duplicate' => $duplicate, 'auto' => $r->boolean('auto')]);
    }

    public function folioPrint(Stay $stay)
    {
        $stay->load(['customer', 'room', 'history.room']);
        return view('print.folio', ['stay' => $stay, 'folio' => $stay->folio(), 'items' => $stay->consumptions()->where('status', 'active')->with('barOrder.items')->get()]);
    }
}
