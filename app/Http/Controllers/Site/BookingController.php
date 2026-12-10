<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Setting;
use App\Models\MinibarProduct;
use App\Services\MinibarService;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use App\Services\ReservationService;
use App\Support\Money;
use App\Support\Status;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class BookingController extends Controller
{
    private const COMPLETED_ACCESS_MESSAGE = 'Votre code de suivi a expiré car cette réservation est terminée. Contactez l\'établissement si vous avez besoin d\'aide.';

    public function __construct(private AvailabilityService $avail, private PricingService $pricing, private ReservationService $reservations) {}

    public function home()
    {
        $rooms = Room::with(['type', 'images'])->where('is_active', true)->whereNotIn('operational_state', Status::notBookable())->orderBy('price_per_night')->take(6)->get();
        return view('public.home', compact('rooms'));
    }

    public function rooms(Request $r)
    {
        $v = $r->validate([
            'arrivee' => 'nullable|date|after_or_equal:today', 'depart' => 'nullable|date|after:arrivee',
            'personnes' => 'nullable|integer|min:1|max:20',
        ]);
        $searched = !empty($v['arrivee']) && !empty($v['depart']);
        $quotes = [];
        if ($searched) {
            $rooms = $this->avail->availableRooms($v['arrivee'], $v['depart'], $v['personnes'] ?? null);
            foreach ($rooms as $room) $quotes[$room->id] = $this->pricing->quote($room, $v['arrivee'], $v['depart']);
        } else {
            $rooms = Room::with(['type', 'images'])->where('is_active', true)->whereNotIn('operational_state', Status::notBookable())->orderBy('price_per_night')->get();
        }
        return view('public.rooms', compact('rooms', 'quotes', 'searched') + ['q' => $v]);
    }

    public function room(Request $r, Room $room)
    {
        abort_unless($room->is_active, 404);
        $room->load(['type', 'images']);
        $q = $r->validate(['arrivee' => 'nullable|date|after_or_equal:today', 'depart' => 'nullable|date|after:arrivee', 'personnes' => 'nullable|integer|min:1|max:20']);
        $quote = null; $free = null;
        if (!empty($q['arrivee']) && !empty($q['depart'])) {
            $free = $room->isBookable() && $this->avail->roomIsFree($room->id, $q['arrivee'], $q['depart']);
            $quote = $this->pricing->quote($room, $q['arrivee'], $q['depart']);
        }
        return view('public.room', compact('room', 'quote', 'free', 'q'));
    }

    public function form(Request $r)
    {
        $v = $r->validate(['room' => 'required|integer|exists:rooms,id', 'arrivee' => 'required|date|after_or_equal:today', 'depart' => 'required|date|after:arrivee', 'personnes' => 'nullable|integer|min:1|max:20']);
        $room = Room::with(['type', 'images'])->findOrFail($v['room']);
        if (!$room->isBookable() || !$this->avail->roomIsFree($room->id, $v['arrivee'], $v['depart'])) {
            return redirect()->route('public.rooms', ['arrivee' => $v['arrivee'], 'depart' => $v['depart']])->with('error', 'Cette chambre n\'est plus disponible pour ces dates.');
        }
        $quote = $this->pricing->quote($room, $v['arrivee'], $v['depart']);
        return view('public.book', ['room' => $room, 'quote' => $quote, 'q' => $v]);
    }

    public function store(Request $r)
    {
        $v = $r->validate([
            'room_id' => 'required|integer|exists:rooms,id',
            'check_in_date' => 'required|date|after_or_equal:today', 'check_out_date' => 'required|date|after:check_in_date',
            'guests_count' => 'required|integer|min:1|max:20',
            'last_name' => 'required|string|max:100', 'first_name' => 'required|string|max:100',
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s().-]{8,20}$/'],
            'email' => 'nullable|email|max:150',
            'id_type' => 'nullable|string|max:40', 'id_number' => 'nullable|string|max:60',
            'id_document' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'special_requests' => 'nullable|string|max:1000',
        ], ['phone.regex' => 'Numéro de téléphone invalide.']);

        [$reservation, $code] = $this->reservations->create($v + ['id_document' => $r->file('id_document')]);

        $access = $r->session()->get('booking_access', []);
        $access[$reservation->reference] = true;
        $r->session()->put('booking_access', $access);
        return redirect()->route('public.payment', $reservation->reference)->with('access_code', $code);
    }

    private function authorizeAccess(Request $r, string $reference): Reservation
    {
        $res = Reservation::with(['room.type', 'customer', 'payments'])->where('reference', $reference)->firstOrFail();
        if (empty($r->session()->get('booking_access', [])[$reference])) {
            abort(redirect()->route('public.track')->with('error', 'Saisissez votre référence et votre code d\'accès pour consulter cette réservation.'));
        }
        if ($res->status === Status::COMPLETED) {
            $this->clearBookingAccess($r, $reference);
            abort(redirect()->route('public.track')->with('error', self::COMPLETED_ACCESS_MESSAGE));
        }
        return $res;
    }

    private function clearBookingAccess(Request $r, string $reference): void
    {
        $access = $r->session()->get('booking_access', []);
        unset($access[$reference]);
        if ($access) {
            $r->session()->put('booking_access', $access);
        } else {
            $r->session()->forget('booking_access');
        }
    }

    /** Page de suivi + instructions de paiement. */
    public function payment(Request $r, string $reference)
    {
        $res = $this->authorizeAccess($r, $reference);
        $res->load(['stay.barOrders' => fn ($query) => $query
            ->where('mode', 'charged_to_stay')
            ->with('items')
            ->orderByDesc('created_at'), 'stay.consumptions']);
        $barOrders = $res->stay?->barOrders ?? collect();
        $minibarConsumptions = $res->stay?->consumptions->where('source', 'minibar')->sortByDesc('id') ?? collect();
        $folio = $res->stay?->folio();
        $minibarProducts = collect();
        if ($res->stay?->isActive()) {
            $minibarProducts = MinibarProduct::where('is_active', true)
                ->with(['roomStocks' => fn ($query) => $query->where('room_id', $res->stay->room_id)])
                ->orderBy('name')
                ->get()
                ->filter(fn ($product) => ($product->roomStocks->first()?->quantity ?? 0) > 0)
                ->values();
        }
        $accounts = PaymentAccount::where('is_active', true)->orderBy('sort')->orderBy('id')->get();
        $declared = $res->payments->whereIn('status', [Status::PAY_DECLARED, Status::PAY_VERIFIED])->sortByDesc('id')->first();
        $due = max(0, Money::int($res->deposit_required) - $res->verifiedPaid());
        $whatsapp = $res->status === Status::TO_VERIFY && $declared ? $this->whatsappUrl($res, $declared) : null;
        return view('public.payment', compact('res', 'accounts', 'declared', 'due', 'whatsapp', 'barOrders', 'minibarProducts', 'minibarConsumptions', 'folio'));
    }

    public function minibar(Request $r, string $reference, MinibarService $minibar)
    {
        $res = $this->authorizeAccess($r, $reference);
        $values = $r->validate([
            'product_id' => 'required|integer|exists:minibar_products,id',
            'quantity' => 'required|integer|min:1|max:9999',
            'idempotency_key' => 'required|uuid',
        ]);
        if ($res->status !== Status::CHECKED_IN || !$res->stay?->isActive()) {
            throw new DomainException('La déclaration des boissons est disponible uniquement pendant un séjour en cours.');
        }

        $minibar->recordConsumption(
            $res->stay,
            MinibarProduct::findOrFail($values['product_id']),
            (int) $values['quantity'],
            $values['idempotency_key'],
        );

        return redirect()->route('public.payment', $reference)->with('success', 'Boisson ajoutée au compte de votre séjour.');
    }

    public function declare(Request $r, string $reference)
    {
        $res = $this->authorizeAccess($r, $reference);
        $v = $r->validate([
            'method' => 'required|in:mtn,moov,celtiis',
            'transaction_reference' => 'required|string|min:4|max:80',
            'proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ], ['transaction_reference.required' => 'Indiquez la référence de la transaction reçue par SMS.']);
        $this->reservations->declarePayment($res, $v + ['proof' => $r->file('proof')]);
        return redirect()->route('public.payment', $reference)->with('success', 'Paiement déclaré. Notre équipe le vérifie et confirmera votre réservation.');
    }

    public function trackForm() { return view('public.track'); }

    public function track(Request $r)
    {
        $v = $r->validate(['reference' => 'required|string|max:30', 'code' => 'required|string|max:20']);
        $res = Reservation::where('reference', strtoupper(trim($v['reference'])))->first();
        if (!$res || !Hash::check(strtoupper(trim($v['code'])), $res->access_code_hash)) {
            return back()->withInput(['reference' => $v['reference']])->with('error', 'Référence ou code d\'accès incorrect.');
        }
        if ($res->status === Status::COMPLETED) {
            $this->clearBookingAccess($r, $res->reference);
            return back()->withInput(['reference' => $v['reference']])->with('error', self::COMPLETED_ACCESS_MESSAGE);
        }
        $access = $r->session()->get('booking_access', []);
        $access[$res->reference] = true;
        $r->session()->put('booking_access', $access);
        return redirect()->route('public.payment', $res->reference);
    }

    /** Quittance publique : lien à jeton aléatoire, sans données personnelles complètes. */
    public function receipt(string $token)
    {
        $res = Reservation::with(['room.type', 'customer', 'payments'])->where('receipt_token', $token)->firstOrFail();
        return response()->view('public.receipt', ['res' => $res, 'paid' => $res->verifiedPaid()])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function whatsappUrl(Reservation $res, Payment $p): ?string
    {
        $num = preg_replace('/\D+/', '', (string) Setting::get('whatsapp_number'));
        if (!$num) return null;
        $msg = "Bonjour, je viens d'effectuer le paiement de ma réservation.\n\n"
            . "Référence : {$res->reference}\n"
            . "Nom : {$res->customer->full_name}\n"
            . "Chambre : {$res->room->label}\n"
            . 'Arrivée : ' . $res->check_in_date->format('d/m/Y') . ' à partir de ' . Setting::get('checkin_hour') . "h00\n"
            . 'Départ : ' . $res->check_out_at->format('d/m/Y \à H\hi') . "\n"
            . 'Montant versé : ' . Money::fmt($p->amount) . "\n"
            . 'Moyen de paiement : ' . Status::method($p->method) . "\n"
            . "Référence de transaction : {$p->transaction_reference}\n\n"
            . 'Voici mon justificatif : ' . route('public.receipt', $res->receipt_token) . "\n\n"
            . 'Merci de confirmer ma réservation.';
        return 'https://wa.me/' . $num . '?text=' . rawurlencode($msg);
    }
}
