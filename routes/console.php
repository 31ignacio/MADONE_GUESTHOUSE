<?php

use App\Services\ReservationService;
use Illuminate\Support\Facades\Schedule;

// Libère les chambres bloquées par des réservations jamais payées.
Schedule::call(fn () => app(ReservationService::class)->expirePending())->everyMinute()->name('reservations.expire')->withoutOverlapping();
