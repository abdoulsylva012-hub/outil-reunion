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
        Schema::create('reunion', function (Blueprint $table) {
            $table->id();
            $table->string('titre');
            $table->text('agenda')->nullable();
            $table->foreignId('organizer_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->enum('status', ['BROUILLON','EN_VOTE','CONFIRMER','ANNULER'])
                ->default('BROUILLON');
            $table->timestamp('deadline_vote')->nullable();
            // final_slot_id ajouté après time_slots (voir migration suivante)
            $table->foreignId('salle_id')
                ->nullable()
                ->constrained('salle')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reunion');
    }
};
