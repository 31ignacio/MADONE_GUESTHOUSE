<?php

namespace App\Support;

class Status
{
    // Réservations
    const PENDING = 'pending_payment';
    const TO_VERIFY = 'payment_to_verify';
    const CONFIRMED = 'confirmed';
    const CHECKED_IN = 'checked_in';
    const COMPLETED = 'completed';
    const CANCELLED = 'cancelled';
    const EXPIRED = 'expired';
    const NO_SHOW = 'no_show';

    // Séjours
    const STAY_ACTIVE = 'active';
    const STAY_OUT = 'checked_out';

    // Paiements
    const PAY_DECLARED = 'declared';
    const PAY_VERIFIED = 'verified';
    const PAY_REJECTED = 'rejected';

    // État opérationnel des chambres
    const CLEAN = 'clean';
    const TO_CLEAN = 'to_clean';
    const CLEANING = 'cleaning';
    const MAINTENANCE = 'maintenance';
    const OUT_OF_SERVICE = 'out_of_service';

    const LABELS = [
        'pending_payment' => 'En attente de paiement', 'payment_to_verify' => 'Paiement à vérifier',
        'confirmed' => 'Confirmée', 'checked_in' => 'Arrivé', 'completed' => 'Terminée',
        'cancelled' => 'Annulée', 'expired' => 'Expirée', 'no_show' => 'Non présenté',
        'active' => 'En cours', 'checked_out' => 'Terminé',
        'declared' => 'À vérifier', 'verified' => 'Validé', 'rejected' => 'Rejeté',
        'clean' => 'Propre', 'to_clean' => 'À nettoyer', 'cleaning' => 'En nettoyage',
        'maintenance' => 'En maintenance', 'out_of_service' => 'Hors service',
        'available' => 'Disponible', 'reserved' => 'Réservée', 'occupied' => 'Occupée',
    ];

    const COLORS = [
        'pending_payment' => 'orange', 'payment_to_verify' => 'yellow', 'confirmed' => 'green',
        'checked_in' => 'blue', 'completed' => 'secondary', 'cancelled' => 'red', 'expired' => 'secondary',
        'no_show' => 'red', 'active' => 'blue', 'checked_out' => 'secondary',
        'declared' => 'yellow', 'verified' => 'green', 'rejected' => 'red',
        'clean' => 'green', 'to_clean' => 'orange', 'cleaning' => 'azure', 'maintenance' => 'red', 'out_of_service' => 'dark',
        'available' => 'green', 'reserved' => 'orange', 'occupied' => 'blue',
    ];

    const METHODS = [
        'cash' => 'Espèces', 'mtn' => 'MTN Mobile Money', 'moov' => 'Moov Money',
        'celtiis' => 'Celtiis Cash', 'card' => 'Carte bancaire',
    ];
    const MOMO = ['mtn', 'moov', 'celtiis'];

    public static function label(?string $s): string { return self::LABELS[$s] ?? (string) $s; }
    public static function color(?string $s): string { return self::COLORS[$s] ?? 'secondary'; }
    public static function method(?string $m): string { return self::METHODS[$m] ?? (string) $m; }
    public static function notBookable(): array { return [self::MAINTENANCE, self::OUT_OF_SERVICE]; }
}
