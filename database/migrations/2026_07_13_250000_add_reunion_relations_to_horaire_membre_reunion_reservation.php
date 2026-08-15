<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Note: horaire, membre_reunion et reservation ont déjà leurs colonnes
        // dans les migrations précédentes (220315, 220826, 221137).
        // Les colonnes de vote sont gérées par la migration 260000.
        // Cette migration est laissée vide car tout est déjà en place.
    }

    public function down(): void
    {
        // Rien à restaurer car cette migration n'a pas modifié de schéma
    }
};

