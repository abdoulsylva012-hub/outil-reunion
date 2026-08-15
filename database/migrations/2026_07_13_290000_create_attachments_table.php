<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reunion_id')->constrained('reunion')->cascadeOnDelete();
            $table->string('filename'); // Nom original du fichier
            $table->string('path'); // Chemin de stockage
            $table->string('mime_type'); // Type MIME
            $table->bigInteger('size'); // Taille en bytes
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
