<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key', 100)->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 100)->index();
            $t->string('subject_type', 100)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('meta')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
            $t->index(['subject_type', 'subject_id']);
        });

        Schema::create('payment_accounts', function (Blueprint $t) {
            $t->id();
            $t->string('network', 20); // mtn | moov | celtiis
            $t->string('number', 30);
            $t->string('beneficiary', 120);
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('room_types', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->text('description')->nullable();
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('rooms', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->string('name', 120)->nullable();
            $t->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $t->text('description')->nullable();
            $t->unsignedTinyInteger('capacity')->default(2);
            $t->json('amenities')->nullable();
            $t->decimal('price_per_night', 12, 2);
            $t->decimal('special_price', 12, 2)->nullable();
            $t->string('operational_state', 30)->default('clean')->index();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('room_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('room_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->boolean('is_cover')->default(false);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['room_images', 'rooms', 'room_types', 'payment_accounts', 'audit_logs', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
