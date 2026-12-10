<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('minibar_products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->decimal('price', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('room_minibar_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('minibar_product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();
            $table->unique(['room_id', 'minibar_product_id']);
        });

        Schema::table('stay_consumptions', function (Blueprint $table) {
            $table->foreignId('minibar_product_id')->nullable()->after('bar_order_id')
                ->constrained('minibar_products')->nullOnDelete();
            $table->string('idempotency_key', 64)->nullable()->unique();
        });

        DB::table('permissions')->updateOrInsert(
            ['name' => 'minibar.manage'],
            ['label' => 'Gérer les boissons et stocks des réfrigérateurs', 'group' => 'Réfrigérateur'],
        );
        $permissionId = DB::table('permissions')->where('name', 'minibar.manage')->value('id');
        $roleIds = DB::table('roles')->whereIn('name', ['admin', 'manager', 'receptionist', 'cashier'])->pluck('id');
        foreach ($roleIds as $roleId) {
            DB::table('permission_role')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'minibar.manage')->value('id');
        if ($permissionId) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }

        Schema::table('stay_consumptions', function (Blueprint $table) {
            $table->dropForeign(['minibar_product_id']);
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['minibar_product_id', 'idempotency_key']);
        });

        Schema::dropIfExists('room_minibar_stocks');
        Schema::dropIfExists('minibar_products');
    }
};
