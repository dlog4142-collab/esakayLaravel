<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // care maintenance
        Schema::create('vehicle_maintenance', function (Blueprint $table) {
            $table->id();

            $table->foreignId('vehicle_id')
            ->constrained('vehicles')
            ->cascadeOnDelete();

            //Oil change, repair, inspection, etc.
            $table->enum('maintenance_type', [
            'oil_change',
            'engine_repair',
            'brake_service',
            'tire_replacement',
            'tire_rotation',
            'battery_replacement',
            'transmission_service',
            'air_conditioning',
            'cooling_system',
            'suspension_repair',
            'electrical_repair',
            'wheel_alignment',
            'vehicle_inspection',
            'preventive_maintenance',
            'body_repair',
            'other',
            ]);
            $table->text('description')->nullable();

            $table->date('maintenance_date');

            $table->decimal('cost', 12, 2)->default(0);

            $table->enum('status', [
            'scheduled',
            'in_progress',
            'completed',
            'cancelled'
            ])->default('scheduled');

            $table->enum('priority', [
            'low',
            'medium',
            'high',
            'urgent'
            ])->default('medium');

            $table->index(['vehicle_id', 'status']);
            $table->date('next_maintenance_date')->nullable();

            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_maintenance');
    }
};
