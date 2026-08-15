<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reunion', function (Blueprint $table) {
            $table->foreignId('final_slot_id')
                ->nullable()
                ->after('salle_id')
                ->constrained('horaire')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reunion', function (Blueprint $table) {
            $table->dropForeign(['final_slot_id']);
            $table->dropColumn('final_slot_id');
        });
    }
};

