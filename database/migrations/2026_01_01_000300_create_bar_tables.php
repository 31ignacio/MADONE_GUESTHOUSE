<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bar_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('bar_products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bar_category_id')->constrained()->restrictOnDelete();
            $t->string('name', 120);
            $t->decimal('price', 12, 2);
            $t->integer('stock_qty')->default(0);
            $t->unsignedInteger('alert_threshold')->default(5);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index('is_active');
        });

        Schema::create('bar_orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->string('client_token', 64)->nullable()->unique(); // idempotence : une commande = une vente
            $t->string('mode', 20);                                // paid_now | charged_to_stay
            $t->unsignedBigInteger('stay_id')->nullable()->index();
            $t->decimal('total', 12, 2);
            $t->string('status', 20)->default('completed');        // completed | cancelled
            $t->string('cancel_reason')->nullable();
            $t->dateTime('cancelled_at')->nullable();
            $t->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->foreign('stay_id')->references('id')->on('stays')->restrictOnDelete();
            $t->index(['status', 'created_at']);
        });

        Schema::create('bar_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bar_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('bar_product_id')->constrained()->restrictOnDelete();
            $t->string('name', 120);
            $t->unsignedInteger('qty');
            $t->decimal('unit_price', 12, 2);
            $t->decimal('total', 12, 2);
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bar_product_id')->constrained()->restrictOnDelete();
            $t->string('type', 20);          // in | out | sale | sale_cancel | adjust
            $t->integer('qty');              // signé
            $t->integer('balance_after');
            $t->unsignedBigInteger('bar_order_id')->nullable()->index();
            $t->string('reason')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->decimal('price', 12, 2);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['services', 'stock_movements', 'bar_order_items', 'bar_orders', 'bar_products', 'bar_categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
