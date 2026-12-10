<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->string('type', 20)->default('invoice');           // invoice | credit_note
            $t->foreignId('parent_id')->nullable()->constrained('invoices')->restrictOnDelete();
            $t->foreignId('stay_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->string('status', 20)->default('issued');          // issued | void
            $t->decimal('total', 12, 2);
            $t->string('void_reason')->nullable();
            $t->json('snapshot')->nullable();                     // client, chambre, dates figés à l'émission
            $t->dateTime('issued_at');
            $t->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedSmallInteger('prints')->default(0);
            $t->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 20);                               // accommodation | bar | service | penalty
            $t->string('description');
            $t->decimal('qty', 10, 2)->default(1);
            $t->decimal('unit_price', 12, 2);
            $t->decimal('total', 12, 2);
        });

        Schema::create('stay_consumptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stay_id')->constrained()->restrictOnDelete();
            $t->string('source', 20);                             // bar | service
            $t->foreignId('bar_order_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->string('description');
            $t->unsignedInteger('qty')->default(1);
            $t->decimal('unit_price', 12, 2);
            $t->decimal('total', 12, 2);
            $t->string('status', 20)->default('active');          // active | voided
            $t->string('void_reason')->nullable();
            $t->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('voided_at')->nullable();
            $t->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['stay_id', 'status']);
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();
            $t->foreignId('reservation_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('stay_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('bar_order_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('invoice_id')->nullable()->constrained()->restrictOnDelete();
            $t->decimal('amount', 12, 2);
            $t->string('method', 20);
            $t->string('status', 20)->default('verified');        // declared | verified | rejected
            $t->string('transaction_reference', 80)->nullable();
            $t->string('proof_path')->nullable();
            $t->string('idempotency_key', 64)->nullable()->unique();
            $t->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('paid_at')->nullable();
            $t->string('notes')->nullable();
            $t->timestamps();
            $t->unique(['method', 'transaction_reference']);      // une transaction Mobile Money ne sert qu'une fois
            $t->index(['status', 'paid_at']);
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();
            $t->foreignId('stay_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('reservation_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('bar_order_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();
            $t->decimal('amount', 12, 2);
            $t->string('method', 20);
            $t->string('reason');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('cash_registers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $t->dateTime('opened_at');
            $t->decimal('opening_float', 12, 2)->default(0);
            $t->dateTime('closed_at')->nullable();
            $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->decimal('expected_cash', 12, 2)->nullable();
            $t->decimal('counted_cash', 12, 2)->nullable();
            $t->string('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('cash_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cash_register_id')->nullable()->constrained()->nullOnDelete();
            $t->string('direction', 3);                           // in | out
            $t->string('method', 20);
            $t->decimal('amount', 12, 2);
            $t->string('label');
            $t->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('refund_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        foreach (['cash_transactions', 'cash_registers', 'refunds', 'payments', 'stay_consumptions', 'invoice_items', 'invoices'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
