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
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
        $table->string('slug')->unique();
        $table->string('name');
        $table->string('city', 100);
        $table->string('province', 100);
        $table->string('category', 30);
        $table->text('description');
        $table->unsignedInteger('ticket_price')->nullable();
        $table->decimal('rating', 2, 1)->default(0);
        $table->unsignedInteger('reviews_count')->default(0);
        $table->decimal('latitude', 10, 7)->nullable();
        $table->decimal('longitude', 10, 7)->nullable();
        $table->json('facilities')->nullable();
        $table->string('cover_image')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();

        $table->index(['is_active', 'rating']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('destinations');
    }
};
