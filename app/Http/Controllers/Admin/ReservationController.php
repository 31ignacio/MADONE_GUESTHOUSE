<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\AvailabilityService;
use App\Services\PaymentService;
use App\Services\PricingService;
use App\Services\ReservationService;
use App\Support\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ReservationController extends Controller
{
    public function __construct(private ReservationService $service) {}

    public function index(Request $r, AvailabilityService $avail, PricingService $pricing)
    {
        $q = Reservation::with(['customer', 'room'])->latest('id');
        if ($s = $r->query('statut')) $q->where('status', $s);
        if ($d = $r->query('date')) $q->where(fn ($w) => $w->whereDate('check_in_date', $d)->orWhereDate('check_out_date', $d));
        if ($t = trim((string) $r->query('q'))) {
            $q->where(function ($w) use ($t) {
                $w->where('reference', 'like', "%$t%")->orWhereHas('customer', fn ($c) => $c
                    ->where('last_name', 'like', "%$t%")->orWhere('first_name', 'like', "%$t%")->orWhere('phone', 'like', "%$t%"));
            });
        }

        $search = [
            'arrivee' => $r->query('arrivee'),
            'depart' => $r->query('depart'),
            'personnes' => $r->query('personnes', 1),
        ];
        $rooms = collect();
        $quotes = [];
        $searchError = null;
        if ($r->boolean('nouvelle') && $search['arrivee'] && $search['depart']) {
            $validator = Validator::make($search, [
                'arrivee' => 'required|date|after_or_equal:today',
                'depart' => 'required|date|after:arrivee',
                'personnes' => 'nullable|integer|min:1|max:20',
            ]);
            if ($validator->fails()) {
                $searchError = $validator->errors()->first();
            } else {
                $search = $validator->validated();
                $rooms = $avail->availableRooms($search['arrivee'], $search['depart'], $search['personnes'] ?? null);
                foreach ($rooms as $room) {
                    $quotes[$room->id] = $pricing->quote($room, $search['arrivee'], $search['depart']);
                }
            }
        }

        return view('admin.reservations.index', [
            'reservations' => $q->paginate(20)->withQueryString(),
            'search' => $search, 'rooms' => $rooms, 'quotes' => $quotes, 'searchError' => $searchError,
        ]);
    }

    public function create(Request $r, AvailabilityService $avail, PricingService $pricing)
    {
        $v = $r->validate(['arrivee' => 'nullable|date|after_or_equal:today', 'depart' => 'nullable|date|after:arrivee', 'personnes' => 'nullable|integer|min:1|max:20']);
        $rooms = collect(); $quotes = [];
        if (!empty($v['arrivee']) && !empty($v['depart'])) {
            $rooms = $avail->availableRooms($v['arrivee'], $v['depart'], $v['personnes'] ?? null);
            foreach ($rooms as $room) $quotes[$room->id] = $pricing->quote($room, $v['arrivee'], $v['depart']);
        }
        return view('admin.reservations.create', compact('rooms', 'quotes') + ['q' => $v]);
    }

    public function store(Request $r)
    {
        $v = $r->validate([
            'room_id' => 'required|exists:rooms,id', 'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date', 'guests_count' => 'required|integer|min:1|max:20',
            'last_name' => 'required|string|max:100', 'first_name' => 'required|string|max:100', 'phone' => 'required|string|max:30',
            'email' => 'nullable|email', 'id_type' => 'nullable|string|max:40', 'id_number' => 'nullable|string|max:60',
            'id_document' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096', 'special_requests' => 'nullable|string|max:1000',
        ]);
        [$res] = $this->service->create($v + ['id_document' => $r->file('id_document')], $r->user());
        return redirect()->route('admin.reservations.show', $res)->with('success', 'Réservation ' . $res->reference . ' enregistrée et confirmée.');
    }

    public function show(Reservation $reservation)
    {
        $reservation->load(['customer', 'room.type', 'payments.receiver', 'payments.verifier', 'stay', 'creator']);
        return view('admin.reservations.show', ['res' => $reservation]);
    }

    public function cancel(Request $r, Reservation $reservation)
    {
        $this->service->cancel($reservation, $r->user(), (string) $r->input('reason'));
        return back()->with('success', 'Réservation annulée. Les paiements déjà validés restent tracés : utilisez un remboursement si nécessaire.');
    }

    public function verify(Request $r, Payment $payment)
    {
        $v = $r->validate(['decision' => 'required|in:approve,reject', 'note' => 'nullable|string|max:255']);
        if ($v['decision'] === 'reject' && trim((string) ($v['note'] ?? '')) === '') return back()->with('error', 'Indiquez le motif du rejet.');
        $this->service->verifyPayment($payment, $r->user(), $v['decision'] === 'approve', $v['note'] ?? null);
        return back()->with('success', $v['decision'] === 'approve' ? 'Paiement validé.' : 'Paiement rejeté.');
    }

    /** Encaissement de l'acompte (ou du solde) au comptoir. */
    public function deposit(Request $r, Reservation $reservation, PaymentService $payments)
    {
        $v = $r->validate(['amount' => 'required|integer|min:1', 'method' => 'required|in:cash,mtn,moov,celtiis,card', 'transaction_reference' => 'nullable|string|max:80', 'idempotency_key' => 'required|string|max:64']);
        $payments->record($r->user(), $v + ['reservation_id' => $reservation->id]);
        return back()->with('success', 'Paiement enregistré.');
    }

    public function proof(Payment $payment)
    {
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);
        return Storage::disk('local')->response($payment->proof_path);
    }
}
