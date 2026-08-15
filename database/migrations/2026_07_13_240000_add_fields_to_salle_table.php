<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Colonnes déjà présentes dans la migration 215608 (renommées : lieu → localisation, note → notes)
        // Cette migration est laissée vide pour éviter les doublons avec la table 'salle'.
    }

    public function down(): void
    {
        // Rien à supprimer car les colonnes sont gérées par la migration 215608
    }
};


