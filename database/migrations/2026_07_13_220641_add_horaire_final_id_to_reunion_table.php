<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reunion', function (Blueprint $table) {
            $table->foreignId('horaire_id')
                ->nullable()
                ->after('deadline_vote')
                ->constrained('horaire')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reunion', function (Blueprint $table) {
            $table->dropForeign(['horaire_id']);
            $table->dropColumn('horaire_id');
        });
    }
};
