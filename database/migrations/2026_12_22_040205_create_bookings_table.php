<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('bookable_type', 30);
            $table->unsignedBigInteger('bookable_id');
            $table->string('status', 20)->default('pending_payment');
            $table->date('visit_date');
            $table->unsignedSmallInteger('participants');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('total');
            $table->string('currency', 3)->default('IDR');
            $table->string('contact_name', 100);
            $table->string('contact_email');
            $table->string('contact_phone', 20);
            $table->text('notes')->nullable();
            $table->json('snapshot');
            $table->string('idempotency_key', 64)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->boolean('needs_refund')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'idempotency_key']);
            $table->index(['bookable_type', 'bookable_id']);
            $table->index(['status', 'expires_at']);
            $table->index(['user_id', 'status', 'visit_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
