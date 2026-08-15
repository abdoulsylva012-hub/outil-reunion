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
        Schema::create('membre_reunion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reunion_id')
                ->constrained('reunion')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('email_externe')->nullable(); // invités sans compte
            $table->enum('role', ['required', 'optional'])->default('required');
            $table->enum('invite_status', ['EN_ATTENTE','ACCEPTER','REFUSER','TENTATIVE'])
                ->default('EN_ATTENTE');

            $table->timestamps();

            $table->unique(['reunion_id', 'user_id']);
            $table->index(['reunion_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('membre_reunion');
    }
};
