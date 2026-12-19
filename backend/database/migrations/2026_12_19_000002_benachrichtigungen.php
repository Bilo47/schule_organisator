<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * In-App-Benachrichtigungen (Glocke oben rechts). Gehen an einen Benutzernamen an einer Schule,
 * nie schulübergreifend. Inhalt ohne Gesundheitsdaten: nur "abwesend", nie ein Grund.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('benachrichtigungen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->string('benutzername', 100);
            $table->string('art', 30);
            $table->string('titel');
            $table->string('text')->nullable();
            // Seite der Oberfläche, die beim Klick geöffnet wird (z. B. vertretung, meintag).
            $table->string('seite', 30)->nullable();
            $table->timestamp('gelesen_am')->nullable();
            $table->timestamps();
            $table->index(['schule_id', 'benutzername', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('benachrichtigungen');
    }
};
