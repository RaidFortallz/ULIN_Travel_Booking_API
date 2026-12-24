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
        Schema::create('destination_availabilities', function (Blueprint $table) {
           $table->id();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('capacity')->nullable();
            $table->unsignedInteger('booked')->default(0);
            $table->boolean('is_closed')->default(false);
            $table->timestamps();

            $table->unique(['destination_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('destination_availabilities');
    }
};
