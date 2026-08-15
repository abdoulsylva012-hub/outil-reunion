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
        Schema::create('horaire', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reunion_id')
                ->constrained('reunion')
                ->cascadeOnDelete();
            $table->dateTime('debut_a');
            $table->dateTime('termine_a');
            $table->timestamps();

            // Index pour accélérer les requêtes de disponibilité
            $table->index(['reunion_id', 'debut_a']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('horaire');
    }
};
