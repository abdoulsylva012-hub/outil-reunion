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
        // Colonne 'role' déjà présente dans 0001_01_01_000000_create_users_table
        // via $table->enum('role', ['admin', 'organisateur', 'participant'])->default('participant');
        // Cette migration est laissée vide pour éviter le doublon.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rien à faire car la colonne est gérée par la migration de création
    }
};

