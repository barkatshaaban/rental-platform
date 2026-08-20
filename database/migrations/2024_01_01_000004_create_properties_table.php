<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Accommodation listings submitted by landlords.
     * Covers: search/filter by price, room type, distance, availability;
     * admin verification workflow; suspicious-listing suspension.
     */
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('landlord_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->nullOnDelete();

            $table->string('title');
            $table->text('description')->nullable();
            $table->string('address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Pricing
            $table->decimal('price', 12, 2);
            $table->enum('price_period', ['month', 'semester', 'year'])->default('month');

            // Room details
            $table->enum('room_type', ['single', 'double', 'triple', 'quadruple', 'self_contained', 'shared'])->default('single');
            $table->unsignedInteger('number_of_rooms')->default(1);
            $table->unsignedInteger('beds_per_room')->default(1);
            $table->unsignedInteger('total_capacity')->default(1);
            $table->unsignedInteger('available_slots')->default(1);

            // Distance can be pre-computed from lat/lng vs institution, cached here for fast filtering
            $table->decimal('distance_from_campus_km', 6, 2)->nullable();

            // Moderation / lifecycle
            $table->enum('status', ['draft', 'pending', 'verified', 'rejected', 'suspended'])->default('pending');
            $table->boolean('is_available')->default(true);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->unsignedInteger('views_count')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_available']);
            $table->index(['price', 'room_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
