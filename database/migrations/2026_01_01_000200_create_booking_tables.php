<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('last_name', 100);
            $t->string('first_name', 100);
            $t->string('phone', 30)->index();
            $t->string('email')->nullable();
            $t->string('id_type', 40)->nullable();
            $t->string('id_number', 60)->nullable();
            $t->string('id_document_path')->nullable();
            $t->string('address')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('reservations', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();
            $t->string('access_code_hash');
            $t->string('receipt_token', 64)->unique();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->foreignId('room_id')->constrained()->restrictOnDelete();
            $t->date('check_in_date');
            $t->date('check_out_date');
            $t->dateTime('check_out_at');
            $t->unsignedSmallInteger('nights');
            $t->unsignedTinyInteger('guests_count')->default(1);
            $t->decimal('unit_price', 12, 2);           // instantané du tarif
            $t->decimal('total_amount', 12, 2);
            $t->decimal('deposit_required', 12, 2);
            $t->string('status', 30)->default('pending_payment');
            $t->string('source', 20)->default('online'); // online | reception
            $t->dateTime('expires_at')->nullable();
            $t->text('special_requests')->nullable();
            $t->string('cancel_reason')->nullable();
            $t->dateTime('cancelled_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['room_id', 'check_in_date', 'check_out_date']);
            $t->index(['status', 'expires_at']);
        });

        Schema::create('stays', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->foreignId('reservation_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->foreignId('room_id')->constrained()->restrictOnDelete();
            $t->date('start_date');
            $t->date('end_date');
            $t->date('segment_start_date');
            $t->dateTime('check_in_at');
            $t->dateTime('expected_check_out_at');
            $t->dateTime('actual_check_out_at')->nullable();
            $t->unsignedSmallInteger('nights_booked');
            $t->unsignedSmallInteger('nights_consumed')->nullable();
            $t->decimal('rate', 12, 2);
            $t->decimal('accommodation_amount', 12, 2)->default(0);
            $t->unsignedTinyInteger('guests_count')->default(1);
            $t->string('status', 20)->default('active');
            $t->decimal('penalty_pct_applied', 5, 2)->nullable();
            $t->decimal('early_departure_penalty', 12, 2)->default(0);
            $t->string('early_departure_reason')->nullable();
            $t->boolean('penalty_waived')->default(false);
            $t->string('ticket_number', 30)->nullable()->unique();
            $t->unsignedSmallInteger('ticket_prints')->default(0);
            $t->text('notes')->nullable();
            $t->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['room_id', 'status', 'start_date', 'end_date']);
        });

        Schema::create('stay_occupants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stay_id')->constrained()->cascadeOnDelete();
            $t->string('full_name', 150);
            $t->string('id_type', 40)->nullable();
            $t->string('id_number', 60)->nullable();
            $t->timestamps();
        });

        Schema::create('stay_room_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stay_id')->constrained()->cascadeOnDelete();
            $t->foreignId('room_id')->constrained()->restrictOnDelete();
            $t->decimal('rate', 12, 2);
            $t->date('from_date');
            $t->date('to_date');
            $t->unsignedSmallInteger('nights');
            $t->decimal('amount', 12, 2);
            $t->string('reason')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('stay_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stay_id')->constrained()->cascadeOnDelete();
            $t->string('type', 40);
            $t->text('description');
            $t->json('meta')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['stay_events', 'stay_room_history', 'stay_occupants', 'stays', 'reservations', 'customers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
