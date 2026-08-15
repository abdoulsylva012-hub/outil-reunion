<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reunion_id')
                ->constrained('reunion')
                ->cascadeOnDelete();
            $table->foreignId('salle_id')
                ->constrained('salle')
                ->cascadeOnDelete();
            $table->foreignId('horaire_id')
                ->constrained('horaire')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['reunion_id', 'salle_id', 'horaire_id'], 'room_bookings_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_bookings');
    }
};

