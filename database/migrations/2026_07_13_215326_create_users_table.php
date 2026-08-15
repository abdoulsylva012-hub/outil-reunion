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
        // La table `users` est déjà créée par la migration standard
        // `0001_01_01_000000_create_users_table.php`.
        // Cette migration supplémentaire créerait `users` une 2e fois,
        // ce qui provoque l'erreur "table users already exists".
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rien à supprimer car aucune table n'est créée ici.
    }
};

