<?php

namespace App\Services;

use App\Models\BarOrder;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Stay;
use App\Support\Money;
use App\Support\Status;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /** @return array{0:Carbon,1:Carbon,2:string,3:string} from, to, label, key */
    public function period(Request $r): array
    {
        $key = $r->query('periode', 'today');
        switch ($key) {
            case 'week': return [now()->startOfWeek(), now()->endOfWeek(), 'Cette semaine', $key];
            case 'month': return [now()->startOfMonth(), now()->endOfMonth(), 'Ce mois', $key];
            case 'custom':
                $from = Carbon::parse($r->query('du', today()->toDateString()))->startOfDay();
                $to = Carbon::parse($r->query('au', today()->toDateString()))->endOfDay();
                if ($to->lt($from)) $to = $from->copy()->endOfDay();
                return [$from, $to, $from->format('d/m/Y') . ' – ' . $to->format('d/m/Y'), $key];
            default: return [now()->startOfDay(), now()->endOfDay(), 'Aujourd\'hui', 'today'];
        }
    }

    /** Statut commercial de chaque chambre : available | reserved | occupied. */
    public function roomStatuses(): array
    {
        $today = today()->toDateString();
        $occupied = Stay::where('status', Status::STAY_ACTIVE)->pluck('room_id')->all();
        $reserved = Reservation::where('check_in_date', '<=', $today)->where('check_out_date', '>', $today)
            ->where(function ($q) {
                $q->whereIn('status', [Status::TO_VERIFY, Status::CONFIRMED])
                  ->orWhere(fn ($q2) => $q2->where('status', Status::PENDING)->where('expires_at', '>', now()));
            })->pluck('room_id')->all();
        $map = [];
        foreach (Room::where('is_active', true)->pluck('id') as $id) {
            $map[$id] = in_array($id, $occupied) ? 'occupied' : (in_array($id, $reserved) ? 'reserved' : 'available');
        }
        return $map;
    }

    /** Chiffre d'affaires = factures émises (hors annulées) + ventes bar encaissées sur place. */
    public function revenue(Carbon $from, Carbon $to): array
    {
        $rows = DB::table('invoice_items as i')->join('invoices as v', 'v.id', '=', 'i.invoice_id')
            ->where('v.type', 'invoice')->where('v.status', 'issued')->whereBetween('v.issued_at', [$from, $to])
            ->selectRaw('i.kind, SUM(i.total) as t')->groupBy('i.kind')->pluck('t', 'kind');
        $lodging = Money::int(($rows['accommodation'] ?? 0) + ($rows['service'] ?? 0) + ($rows['penalty'] ?? 0));
        $barInvoiced = Money::int($rows['bar'] ?? 0);
        $minibar = Money::int($rows['minibar'] ?? 0);
        $barDirect = Money::int(BarOrder::where('mode', 'paid_now')->where('status', 'completed')->whereBetween('created_at', [$from, $to])->sum('total'));
        $bar = $barInvoiced + $barDirect;
        return ['lodging' => $lodging, 'bar' => $bar, 'minibar' => $minibar, 'total' => $lodging + $bar + $minibar];
    }

    public function cashflow(Carbon $from, Carbon $to): array
    {
        $in = Payment::where('status', Status::PAY_VERIFIED)->whereBetween('paid_at', [$from, $to]);
        $byMethod = (clone $in)->selectRaw('method, SUM(amount) as t')->groupBy('method')->pluck('t', 'method')->map(fn ($v) => Money::int($v))->all();
        $collected = array_sum($byMethod);
        $refunded = Money::int(Refund::whereBetween('created_at', [$from, $to])->sum('amount'));
        return ['collected' => $collected, 'refunded' => $refunded, 'net' => $collected - $refunded, 'by_method' => $byMethod];
    }

    /** Créances : séjours terminés dont le solde reste positif. */
    public function receivables(): array
    {
        $rows = DB::table('stays as s')
            ->join('customers as c', 'c.id', '=', 's.customer_id')
            ->where('s.status', Status::STAY_OUT)
            ->selectRaw("s.id, s.code, s.actual_check_out_at, CONCAT(c.last_name,' ',c.first_name) as customer,
                (s.accommodation_amount + s.early_departure_penalty
                  + COALESCE((SELECT SUM(total) FROM stay_consumptions x WHERE x.stay_id = s.id AND x.status = 'active'), 0))
                - (COALESCE((SELECT SUM(amount) FROM payments p WHERE p.status = 'verified' AND (p.stay_id = s.id OR (s.reservation_id IS NOT NULL AND p.reservation_id = s.reservation_id))), 0)
                  - COALESCE((SELECT SUM(amount) FROM refunds r WHERE r.stay_id = s.id), 0)) AS balance")
            ->havingRaw('balance > 0')->orderByDesc('s.actual_check_out_at')->get();
        return ['rows' => $rows, 'total' => Money::int($rows->sum('balance'))];
    }
}
