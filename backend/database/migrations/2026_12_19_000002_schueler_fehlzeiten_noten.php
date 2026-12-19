<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Schüler-Rolle mit eigener Oberfläche (#98, #106, #107, #111) und strukturierte Fehlzeiten statt Freitext (#121).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schueler', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->foreignId('klasse_id')->constrained('klassen')->restrictOnDelete();
            $table->string('vorname', 100);
            $table->string('nachname', 100);
            // Kennung aus dem Import (Untis/CSV, später DaNiS), für den Kontenabgleich (#105).
            $table->string('kennung', 50)->nullable();
            $table->timestamps();
            $table->unique(['schule_id', 'kennung']);
            $table->index(['schule_id', 'klasse_id']);
        });

        // Ein Schüler-Login gehört zu genau einem Schüler-Datensatz.
        Schema::table('zugaenge', function (Blueprint $table) {
            $table->foreignId('schueler_id')->nullable()->after('lehrkraft_id')->constrained('schueler')->cascadeOnDelete();
        });

        // Fehlzeiten pro Schüler und Klassenbuch-Stunde. Kein Grund, kein Freitext (Entscheidung 19.12.2026).
        Schema::create('fehlzeiten', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->foreignId('schueler_id')->constrained('schueler')->cascadeOnDelete();
            $table->foreignId('klassenbuch_eintrag_id')->constrained('klassenbuch_eintraege')->cascadeOnDelete();
            $table->date('datum');
            $table->unsignedTinyInteger('stunde');
            $table->boolean('entschuldigt')->default(false);
            $table->timestamps();
            $table->unique(['schueler_id', 'klassenbuch_eintrag_id']);
            $table->index(['schueler_id', 'datum']);
        });

        // #121: Das Freitextfeld "Fehlende" verschwindet, Fehlzeiten stehen jetzt in der Tabelle oben.
        Schema::table('klassenbuch_eintraege', function (Blueprint $table) {
            $table->dropColumn('fehlende');
        });

        // Noten (#111): erst nach Freigabe durch die Lehrkraft für Schüler sichtbar.
        Schema::create('noten', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->foreignId('schueler_id')->constrained('schueler')->cascadeOnDelete();
            $table->foreignId('fach_id')->constrained('faecher')->restrictOnDelete();
            $table->foreignId('lehrkraft_id')->nullable()->constrained('lehrkraefte')->nullOnDelete();
            $table->string('art', 20); // klassenarbeit, test, muendlich, sonstiges
            $table->string('bezeichnung', 100);
            $table->unsignedTinyInteger('note'); // 1 bis 6
            $table->date('datum');
            $table->timestamp('freigegeben_am')->nullable();
            $table->timestamps();
            $table->index(['schueler_id', 'freigegeben_am']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('noten');
        Schema::table('klassenbuch_eintraege', fn (Blueprint $t) => $t->text('fehlende')->nullable());
        Schema::dropIfExists('fehlzeiten');
        Schema::table('zugaenge', function (Blueprint $table) {
            $table->dropConstrainedForeignId('schueler_id');
        });
        Schema::dropIfExists('schueler');
    }
};
