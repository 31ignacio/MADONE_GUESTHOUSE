<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BarProduct;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Stay;
use App\Services\ReportService;
use App\Support\Status;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $r, ReportService $rep)
    {
        $u = $r->user();
        if (!$u->can('dashboard.view')) {
            foreach ([['bar.sell', 'admin.bar'], ['stays.manage', 'admin.reception'], ['cashier.use', 'admin.cashier'], ['rooms.view', 'admin.rooms']] as [$perm, $route]) {
                if ($u->can($perm)) return redirect()->route($route);
            }
            abort(403, 'Aucune permission attribuée à votre rôle.');
        }

        [$from, $to, $label, $key] = $rep->period($r);
        $statuses = $rep->roomStatuses();
        $rooms = Room::with('type')->where('is_active', true)->orderBy('number')->get();
        $today = today()->toDateString();

        $counts = [
            'total' => $rooms->count(),
            'available' => collect($statuses)->filter(fn ($s, $id) => $s === 'available' && !in_array($rooms->firstWhere('id', $id)?->operational_state, Status::notBookable()))->count(),
            'reserved' => collect($statuses)->filter(fn ($s) => $s === 'reserved')->count(),
            'occupied' => collect($statuses)->filter(fn ($s) => $s === 'occupied')->count(),
            'cleaning' => $rooms->whereIn('operational_state', [Status::TO_CLEAN, Status::CLEANING])->count(),
            'maintenance' => $rooms->whereIn('operational_state', [Status::MAINTENANCE, Status::OUT_OF_SERVICE])->count(),
        ];

        $arrivals = Reservation::with(['customer', 'room'])->where('check_in_date', $today)
            ->whereIn('status', [Status::PENDING, Status::TO_VERIFY, Status::CONFIRMED])->get();
        $departures = Stay::with(['customer', 'room'])->where('status', Status::STAY_ACTIVE)->where('end_date', '<=', $today)->get();
        $revenue = $rep->revenue($from, $to);
        $cash = $rep->cashflow($from, $to);
        $recv = $rep->receivables();

        return view('admin.dashboard.index', [
            'label' => $label, 'key' => $key, 'from' => $from, 'to' => $to,
            'rooms' => $rooms, 'statuses' => $statuses, 'counts' => $counts,
            'arrivals' => $arrivals, 'departures' => $departures,
            'activeStays' => Stay::where('status', Status::STAY_ACTIVE)->count(),
            'pending' => Reservation::where('status', Status::PENDING)->where('expires_at', '>', now())->count(),
            'toVerify' => Payment::where('status', Status::PAY_DECLARED)->count(),
            'lowStock' => BarProduct::where('is_active', true)->whereColumn('stock_qty', '<=', 'alert_threshold')->count(),
            'revenue' => $revenue, 'cash' => $cash, 'recv' => $recv,
        ]);
    }
}
