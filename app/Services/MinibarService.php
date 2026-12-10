<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MinibarProduct;
use App\Models\Room;
use App\Models\RoomMinibarStock;
use App\Models\Stay;
use App\Models\StayConsumption;
use App\Models\User;
use App\Support\Money;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class MinibarService
{
    public function setRoomStock(Room $room, MinibarProduct $product, int $quantity, User $user): RoomMinibarStock
    {
        return DB::transaction(function () use ($room, $product, $quantity, $user) {
            DB::table('room_minibar_stocks')->insertOrIgnore([
                'room_id' => $room->id,
                'minibar_product_id' => $product->id,
                'quantity' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $stock = RoomMinibarStock::where('room_id', $room->id)
                ->where('minibar_product_id', $product->id)
                ->lockForUpdate()
                ->firstOrFail();
            $oldQuantity = $stock->quantity;
            $stock->update(['quantity' => $quantity]);

            AuditLog::record('refrigerator.stock_updated', $stock, [
                'room' => $room->number,
                'product' => $product->name,
                'from' => $oldQuantity,
                'to' => $quantity,
            ]);

            return $stock;
        });
    }

    public function recordConsumption(Stay $stay, MinibarProduct $product, int $quantity, string $idempotencyKey, ?User $user = null): StayConsumption
    {
        if ($quantity < 1) throw new DomainException('La quantité doit être supérieure à zéro.');

        try {
            return DB::transaction(function () use ($stay, $product, $quantity, $idempotencyKey, $user) {
                if ($existing = StayConsumption::where('idempotency_key', $idempotencyKey)->first()) {
                    return $this->assertSameRequest($existing, $stay, $product, $quantity);
                }

                $stay = Stay::lockForUpdate()->findOrFail($stay->id);
                if (!$stay->isActive()) throw new DomainException('Les boissons du réfrigérateur ne peuvent être facturées que pendant un séjour en cours.');

                $product = MinibarProduct::whereKey($product->id)->lockForUpdate()->firstOrFail();
                if (!$product->is_active) throw new DomainException('Cette boisson n\'est plus disponible.');

                $stock = RoomMinibarStock::where('room_id', $stay->room_id)
                    ->where('minibar_product_id', $product->id)
                    ->lockForUpdate()
                    ->first();
                if (!$stock || $stock->quantity < $quantity) {
                    throw new DomainException('Stock insuffisant dans le réfrigérateur de cette chambre.');
                }

                $unitPrice = Money::int($product->price);
                $consumption = StayConsumption::create([
                    'stay_id' => $stay->id,
                    'source' => 'minibar',
                    'minibar_product_id' => $product->id,
                    'idempotency_key' => $idempotencyKey,
                    'description' => $product->name,
                    'qty' => $quantity,
                    'unit_price' => $unitPrice,
                    'total' => $quantity * $unitPrice,
                    'created_by' => $user?->id,
                ]);
                $stock->decrement('quantity', $quantity);

                $actor = $user ? 'après vérification par la caisse' : 'déclarée par le client';
                $description = 'Réfrigérateur : ' . $product->name . ' × ' . $quantity . ' (' . $actor . ')';
                app(StayService::class)->event($stay, $user, 'refrigerator_consumption', $description);
                AuditLog::record($user ? 'refrigerator.staff_consumed' : 'refrigerator.customer_reported', $consumption, [
                    'stay' => $stay->code,
                    'product' => $product->name,
                    'quantity' => $quantity,
                    'total' => $consumption->total,
                ]);

                return $consumption;
            });
        } catch (QueryException $exception) {
            $existing = StayConsumption::where('idempotency_key', $idempotencyKey)->first();
            if (!$existing) throw $exception;

            return $this->assertSameRequest($existing, $stay, $product, $quantity);
        }
    }

    private function assertSameRequest(StayConsumption $existing, Stay $stay, MinibarProduct $product, int $quantity): StayConsumption
    {
        if ((int) $existing->stay_id !== $stay->id || (int) $existing->minibar_product_id !== $product->id || (int) $existing->qty !== $quantity) {
            throw new DomainException('Cette demande de consommation a déjà été utilisée.');
        }

        return $existing;
    }
}
