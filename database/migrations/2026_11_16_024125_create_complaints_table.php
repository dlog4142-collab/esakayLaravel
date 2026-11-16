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
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();

            $table->foreignId('booking_id')
            ->constrained('bookins')
            ->cascadeOnDelete();

            $table->enum('complaint_category', [
            'unsafe_driving',
            'reckless_driving',
            'unprofessional_behavior',
            'rude_driver',
            'harassment',
            'late_arrival',
            'trip_cancellation',
            'route_deviation',
            'overcharging',
            'vehicle_condition',
            'dirty_vehicle',
            'poor_communication',
            'lost_item',
            'payment_issue',
            'other',
            ]);

            $table->text('description');

            $table->dateTime('incident_date')->nullable();
            $table->string('location')->nullable();

            $table->enum('priority', [
            'low', 'medium', 'high', 'urgent'
            ])->default('medium');

            $table->enum('status', [
            'pending',
            'investigating',
            'resolved',
            'dismissed'
            ])->default('pending');

            $table->text('resolution_notes')->nullable();

            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
