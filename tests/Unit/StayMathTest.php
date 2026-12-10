<?php

namespace Tests\Unit;

use App\Support\Money;
use App\Support\StayMath;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class StayMathTest extends TestCase
{
    public function test_nuitees_du_cahier_des_charges(): void
    {
        $this->assertSame(3, StayMath::nights('2026-12-10', '2026-12-13'));
        $this->assertSame(0, StayMath::nights('2026-12-13', '2026-12-10'));
    }

    public function test_acompte_une_nuit_100_pourcent_plusieurs_nuits_50(): void
    {
        $this->assertSame(10000, StayMath::deposit(10000, 1));
        $this->assertSame(15000, StayMath::deposit(30000, 3));
        $this->assertSame(5001, StayMath::deposit(10001, 2)); // arrondi supérieur
    }

    public function test_depart_anticipe_exemple_du_cahier_des_charges(): void
    {
        // 5 nuits à 10 000, départ après 2 nuits
        $r = StayMath::earlyDeparture(2 * 10000, 3, 10000, 25);
        $this->assertSame(20000, $r['consumed_amount']);
        $this->assertSame(30000, $r['remaining_value']);
        $this->assertSame(7500, $r['penalty']);
        $this->assertSame(27500, $r['final_amount']);
    }

    public function test_penalite_nulle_sans_nuit_restante(): void
    {
        $this->assertSame(0, StayMath::earlyDeparture(50000, 0, 10000, 25)['penalty']);
    }

    public function test_nuits_consommees_selon_l_heure_de_depart(): void
    {
        $this->assertSame(2, StayMath::consumedNights('2026-12-10', new DateTimeImmutable('2026-12-12 10:00'), 12, 60));
        $this->assertSame(2, StayMath::consumedNights('2026-12-10', new DateTimeImmutable('2026-12-12 12:30'), 12, 60));
        $this->assertSame(3, StayMath::consumedNights('2026-12-10', new DateTimeImmutable('2026-12-12 15:00'), 12, 60));
        $this->assertSame(1, StayMath::consumedNights('2026-12-10', new DateTimeImmutable('2026-12-10 09:00'), 12, 60));
    }

    public function test_arrondis_monetaires(): void
    {
        $this->assertSame(2500, Money::percentOf(10001, 25));
        $this->assertSame(2501, Money::percentOf(10002, 25));
        $this->assertSame('12.5', Money::pct('12.50'));
    }
}
