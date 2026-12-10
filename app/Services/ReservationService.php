<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Setting;
use App\Models\User;
use App\Support\Codes;
use App\Support\Money;
use App\Support\Status;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ReservationService
{
    public function __construct(private AvailabilityService $avail, private PricingService $pricing) {}

    public function findOrCreateCustomer(array $d): Customer
    {
        $customer = Customer::where('phone', $d['phone'])
            ->where('last_name', $d['last_name'])->where('first_name', $d['first_name'])->first();
        $doc = ($d['id_document'] ?? null) instanceof UploadedFile ? $d['id_document']->store('id_documents', 'local') : null;
        if ($customer) {
            $customer->fill(array_filter([
                'email' => $customer->email ?: ($d['email'] ?? null),
                'id_type' => $customer->id_type ?: ($d['id_type'] ?? null),
                'id_number' => $customer->id_number ?: ($d['id_number'] ?? null),
                'id_document_path' => $customer->id_document_path ?: $doc,
            ]))->save();
            return $customer;
        }
        return Customer::create([
            'last_name' => trim($d['last_name']), 'first_name' => trim($d['first_name']), 'phone' => trim($d['phone']),
            'email' => $d['email'] ?? null, 'id_type' => $d['id_type'] ?? null, 'id_number' => $d['id_number'] ?? null,
            'id_document_path' => $doc, 'address' => $d['address'] ?? null,
        ]);
    }

    /**
     * Crée une réservation. Verrouille la chambre (SELECT ... FOR UPDATE) puis revérifie la
     * disponibilité dans la même transaction : deux clients simultanés ne peuvent pas obtenir la même chambre.
     * Retourne [Reservation, codeAcces].
     */
    public function create(array $d, ?User $by = null): array
    {
        return DB::transaction(function () use ($d, $by) {
            $room = Room::whereKey($d['room_id'])->lockForUpdate()->first();
            if (!$room || !$room->isBookable()) throw new DomainException('Cette chambre n\'est pas disponible.');
            $in = $d['check_in_date']; $out = $d['check_out_date'];
            if ($in < today()->toDateString()) throw new DomainException('La date d\'arrivée ne peut pas être dans le passé.');
            if ((int) $d['guests_count'] > $room->capacity) throw new DomainException('Cette chambre accueille au maximum ' . $room->capacity . ' personne(s).');
            if (!$this->avail->roomIsFree($room->id, $in, $out)) throw new DomainException('Cette chambre vient d\'être réservée pour ces dates. Veuillez en choisir une autre.');

            $q = $this->pricing->quote($room, $in, $out);
            $customer = $this->findOrCreateCustomer($d);
            $code = Codes::make(8);
            $reservation = Reservation::create([
                'reference' => $this->newReference(),
                'access_code_hash' => Hash::make($code),
                'receipt_token' => Codes::token(40),
                'customer_id' => $customer->id, 'room_id' => $room->id,
                'check_in_date' => $in, 'check_out_date' => $out, 'check_out_at' => $q['check_out'],
                'nights' => $q['nights'], 'guests_count' => $d['guests_count'],
                'unit_price' => $q['rate'], 'total_amount' => $q['total'], 'deposit_required' => $q['deposit'],
                'status' => $by ? Status::CONFIRMED : Status::PENDING,
                'source' => $by ? 'reception' : 'online',
                'expires_at' => $by ? null : now()->addMinutes((int) Setting::get('pending_expiry_minutes')),
                'special_requests' => $d['special_requests'] ?? null,
                'created_by' => $by?->id,
            ]);
            AuditLog::record('reservation.created', $reservation, ['source' => $reservation->source, 'total' => $q['total']]);
            return [$reservation, $code];
        });
    }

    private function newReference(): string
    {
        do { $ref = 'GH-' . date('ymd') . '-' . Codes::make(4); } while (Reservation::where('reference', $ref)->exists());
        return $ref;
    }

    /** Déclaration de paiement par le client : le montant est celui calculé par le serveur. */
    public function declarePayment(Reservation $reservation, array $d): Payment
    {
        $method = $d['method'];
        if (!PaymentAccount::where('network', $method)->where('is_active', true)->exists()) throw new DomainException('Moyen de paiement indisponible.');
        $tx = strtoupper(trim($d['transaction_reference']));
        if (Payment::where('method', $method)->where('transaction_reference', $tx)->exists()) {
            throw new DomainException('Cette référence de transaction a déjà été utilisée.');
        }
        $proof = ($d['proof'] ?? null) instanceof UploadedFile ? $d['proof']->store('payment_proofs', 'local') : null;

        try {
            return DB::transaction(function () use ($reservation, $method, $tx, $proof) {
                $r = Reservation::lockForUpdate()->findOrFail($reservation->id);
                if ($r->status === Status::PENDING && $r->expires_at && $r->expires_at->isPast()) throw new DomainException('Cette réservation a expiré. Veuillez refaire une réservation ou contacter l\'établissement.');
                if (!in_array($r->status, [Status::PENDING, Status::TO_VERIFY], true)) throw new DomainException('Cette réservation n\'attend plus de paiement.');
                if ($r->payments()->where('status', Status::PAY_DECLARED)->exists()) throw new DomainException('Un paiement est déjà en cours de vérification pour cette réservation.');
                $amount = $r->deposit_required - $r->verifiedPaid();   // montant fixé par le serveur
                if ($amount <= 0) throw new DomainException('Aucun montant à régler.');
                $p = Payment::create([
                    'reference' => 'PAY-' . date('ymd') . '-' . Codes::make(5),
                    'reservation_id' => $r->id, 'amount' => $amount, 'method' => $method,
                    'status' => Status::PAY_DECLARED, 'transaction_reference' => $tx,
                    'proof_path' => $proof, 'paid_at' => now(),
                ]);
                $r->update(['status' => Status::TO_VERIFY]);
                AuditLog::record('payment.declared', $p, ['reservation' => $r->reference, 'method' => $method]);
                return $p;
            });
        } catch (QueryException $e) {
            throw new DomainException('Cette référence de transaction a déjà été utilisée.');
        }
    }

    /** Validation / rejet d'un paiement déclaré. Seul ce geste confirme la réservation. */
    public function verifyPayment(Payment $payment, User $user, bool $approve, ?string $note = null): Payment
    {
        return DB::transaction(function () use ($payment, $user, $approve, $note) {
            $p = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($p->status !== Status::PAY_DECLARED) throw new DomainException('Ce paiement a déjà été traité.');
            $r = Reservation::lockForUpdate()->findOrFail($p->reservation_id);
            if ($approve) {
                $p->update(['status' => Status::PAY_VERIFIED, 'verified_by' => $user->id, 'received_by' => $user->id, 'notes' => $note]);
                app(PaymentService::class)->logCash($p, 'Réservation ' . $r->reference, $user->id);
                $this->refreshConfirmation($r);
            } else {
                $p->update(['status' => Status::PAY_REJECTED, 'verified_by' => $user->id, 'notes' => $note]);
                if ($r->status === Status::TO_VERIFY) {
                    $r->update(['status' => Status::PENDING, 'expires_at' => now()->addMinutes((int) Setting::get('pending_expiry_minutes'))]);
                }
            }
            AuditLog::record($approve ? 'payment.verified' : 'payment.rejected', $p, ['note' => $note]);
            return $p;
        });
    }

    /** Confirme la réservation dès que l'acompte requis est couvert par des paiements validés. */
    public function refreshConfirmation(Reservation $r): void
    {
        if (in_array($r->status, [Status::PENDING, Status::TO_VERIFY], true) && $r->verifiedPaid() >= Money::int($r->deposit_required)) {
            $r->update(['status' => Status::CONFIRMED, 'expires_at' => null]);
            AuditLog::record('reservation.confirmed', $r);
        }
    }

    public function cancel(Reservation $r, User $user, string $reason): Reservation
    {
        if (trim($reason) === '') throw new DomainException('Le motif d\'annulation est obligatoire.');
        return DB::transaction(function () use ($r, $user, $reason) {
            $r = Reservation::lockForUpdate()->findOrFail($r->id);
            if (!$r->isOpen()) throw new DomainException('Cette réservation ne peut plus être annulée.');
            $r->update(['status' => Status::CANCELLED, 'cancel_reason' => $reason, 'cancelled_at' => now()]);
            Payment::where('reservation_id', $r->id)->where('status', Status::PAY_DECLARED)->update(['status' => Status::PAY_REJECTED, 'notes' => 'Réservation annulée']);
            AuditLog::record('reservation.cancelled', $r, ['reason' => $reason]);
            return $r;
        });
    }

    /** Supprime les réservations impayées échues et libère les chambres (tâche planifiée chaque minute). */
    public function expirePending(): int
    {
        return DB::transaction(function () {
            $reservations = Reservation::where('status', Status::PENDING)
                ->where('expires_at', '<=', now())
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                if ($reservation->payments()->exists()) {
                    $reservation->update(['status' => Status::EXPIRED]);
                    continue;
                }

                $reservation->delete();
            }

            return $reservations->count();
        });
    }
}
