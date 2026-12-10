<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Stay;
use App\Services\AvailabilityService;
use App\Services\StayService;
use App\Support\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReceptionController extends Controller
{
    public function __construct(private StayService $stays, private AvailabilityService $avail) {}

    public function index(Request $r)
    {
        $today = today()->toDateString();
        $term = trim((string) $r->query('q'));
        $found = null;
        if ($term !== '') {
            $found = [
                'reservations' => Reservation::with(['customer', 'room'])->whereIn('status', [Status::PENDING, Status::TO_VERIFY, Status::CONFIRMED, Status::CHECKED_IN])
                    ->where(fn ($w) => $w->where('reference', 'like', "%$term%")->orWhereHas('customer', fn ($c) => $c->where('last_name', 'like', "%$term%")->orWhere('first_name', 'like', "%$term%")->orWhere('phone', 'like', "%$term%")))
                    ->latest('id')->limit(15)->get(),
                'stays' => Stay::with(['customer', 'room'])->where('status', Status::STAY_ACTIVE)
                    ->where(fn ($w) => $w->where('code', 'like', "%$term%")->orWhereHas('room', fn ($x) => $x->where('number', 'like', "%$term%"))->orWhereHas('customer', fn ($c) => $c->where('last_name', 'like', "%$term%")->orWhere('first_name', 'like', "%$term%")->orWhere('phone', 'like', "%$term%")))
                    ->limit(15)->get(),
            ];
        }
        return view('admin.reception.index', [
            'term' => $term, 'found' => $found,
            'arrivals' => Reservation::with(['customer', 'room'])->where('check_in_date', '<=', $today)->where('check_out_date', '>', $today)
                ->whereIn('status', [Status::PENDING, Status::TO_VERIFY, Status::CONFIRMED])->orderBy('check_in_date')->get(),
            'inHouse' => Stay::with(['customer', 'room'])->where('status', Status::STAY_ACTIVE)->orderBy('end_date')->get(),
        ]);
    }

    public function walkinForm(Request $r)
    {
        $nights = max(1, (int) $r->query('nuits', 1));
        $guests = max(1, (int) $r->query('personnes', 1));
        $rooms = $this->avail->availableRooms(today()->toDateString(), today()->addDays($nights)->toDateString(), $guests)->where('operational_state', Status::CLEAN)->values();
        return view('admin.reception.walkin', compact('rooms', 'nights', 'guests'));
    }

    public function walkinStore(Request $r)
    {
        $v = $r->validate([
            'room_id' => 'required|exists:rooms,id', 'nights' => 'required|integer|min:1|max:90', 'guests_count' => 'required|integer|min:1|max:20',
            'last_name' => 'required|string|max:100', 'first_name' => 'required|string|max:100', 'phone' => 'required|string|max:30',
            'email' => 'nullable|email', 'id_type' => 'nullable|string|max:40', 'id_number' => 'nullable|string|max:60',
            'id_document' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
            'occupants' => 'nullable|array', 'occupants.*' => 'nullable|string|max:150', 'notes' => 'nullable|string|max:500',
        ]);
        $stay = $this->stays->checkInWalkIn($r->user(), $v + ['id_document' => $r->file('id_document')]);
        return $this->afterCheckIn($r, $stay);
    }

    public function checkinForm(Reservation $reservation)
    {
        $reservation->load(['customer', 'room.type']);
        $rooms = Room::where('is_active', true)->whereNotIn('operational_state', Status::notBookable())->orderBy('number')->get()
            ->filter(fn ($room) => $room->id === $reservation->room_id || $this->avail->roomIsFree($room->id, $reservation->check_in_date->toDateString(), $reservation->check_out_date->toDateString(), $reservation->id));
        return view('admin.reception.checkin', ['res' => $reservation, 'rooms' => $rooms]);
    }

    public function checkin(Request $r, Reservation $reservation)
    {
        $v = $r->validate(['room_id' => 'nullable|exists:rooms,id', 'occupants' => 'nullable|array', 'occupants.*' => 'nullable|string|max:150', 'notes' => 'nullable|string|max:500']);
        $stay = $this->stays->checkInReservation($reservation, $r->user(), $v);
        return $this->afterCheckIn($r, $stay);
    }

    private function afterCheckIn(Request $r, Stay $stay)
    {
        $msg = 'Check-in effectué. Chambre ' . $stay->room->number . '.';
        return ($r->user()->can('stays.reprint')
            ? redirect()->route('admin.stays.ticket', ['stay' => $stay, 'auto' => 1])
            : redirect()->route('admin.stays.show', $stay))->with('success', $msg);
    }

    // Clients
    public function customers(Request $r)
    {
        $q = Customer::query()->withCount(['stays', 'reservations'])->orderBy('last_name');
        if ($t = trim((string) $r->query('q'))) $q->where(fn ($w) => $w->where('last_name', 'like', "%$t%")->orWhere('first_name', 'like', "%$t%")->orWhere('phone', 'like', "%$t%"));
        return view('admin.customers.index', ['customers' => $q->paginate(25)->withQueryString()]);
    }

    public function customer(Customer $customer)
    {
        $customer->load(['reservations.room', 'stays.room']);
        $spent = $customer->stays->sum(fn ($s) => $s->folio()['billed']);
        return view('admin.customers.show', compact('customer', 'spent'));
    }

    public function customerUpdate(Request $r, Customer $customer)
    {
        $customer->update($r->validate([
            'last_name' => 'required|string|max:100', 'first_name' => 'required|string|max:100', 'phone' => 'required|string|max:30',
            'email' => 'nullable|email', 'id_type' => 'nullable|string|max:40', 'id_number' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:255', 'notes' => 'nullable|string|max:1000',
        ]));
        AuditLog::record('customer.updated', $customer);
        return back()->with('success', 'Fiche client mise à jour.');
    }

    public function customerDocument(Customer $customer)
    {
        abort_unless($customer->id_document_path && Storage::disk('local')->exists($customer->id_document_path), 404);
        AuditLog::record('customer.document_viewed', $customer);
        return Storage::disk('local')->response($customer->id_document_path);
    }
}
