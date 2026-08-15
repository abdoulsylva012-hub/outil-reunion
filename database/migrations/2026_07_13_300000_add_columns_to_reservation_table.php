<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservation', function (Blueprint $table) {
            // Vérifier si les colonnes n'existent pas avant de les ajouter
            if (!Schema::hasColumn('reservation', 'reunion_id')) {
                $table->foreignId('reunion_id')
                    ->constrained('reunion')
                    ->cascadeOnDelete();
            }
            
            if (!Schema::hasColumn('reservation', 'horaire_id')) {
                $table->foreignId('horaire_id')
                    ->constrained('horaire')
                    ->cascadeOnDelete();
            }
            
            if (!Schema::hasColumn('reservation', 'user_id')) {
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
            }
            
            if (!Schema::hasColumn('reservation', 'vote')) {
                $table->enum('vote', ['ok', 'si_besoin', 'indispo'])
                    ->nullable();
            }
            
            if (!Schema::hasColumn('reservation', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('reservation', function (Blueprint $table) {
            $table->dropForeignKey(['reunion_id']);
            $table->dropForeignKey(['horaire_id']);
            $table->dropForeignKey(['user_id']);
            $table->dropColumn(['reunion_id', 'horaire_id', 'user_id', 'vote', 'updated_at']);
        });
    }
};
