<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Grundmodell des Schul-Organisators.
 * Jede Schule ist ein eigener Mandant: alle fachlichen Tabellen hängen über schule_id an ihr.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schulen', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('schulnummer', 20)->nullable()->unique();
            $table->unsignedTinyInteger('tage_pro_woche')->default(5);
            $table->unsignedTinyInteger('stunden_pro_tag')->default(8);
            $table->timestamps();
        });

        Schema::create('faecher', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->string('kuerzel', 10);
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['schule_id', 'kuerzel']);
        });

        Schema::create('lehrkraefte', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->string('kuerzel', 10);
            $table->string('vorname', 100);
            $table->string('nachname', 100);
            $table->string('email')->nullable();
            // Pflichtstunden pro Woche laut Vertrag, Grundlage der Abrechnung.
            $table->decimal('soll_stunden', 4, 1)->default(0);
            $table->timestamps();
            $table->unique(['schule_id', 'kuerzel']);
        });

        // Welche Fächer eine Lehrkraft unterrichten darf (Lehrbefähigung).
        Schema::create('fach_lehrkraft', function (Blueprint $table) {
            $table->foreignId('fach_id')->constrained('faecher')->cascadeOnDelete();
            $table->foreignId('lehrkraft_id')->constrained('lehrkraefte')->cascadeOnDelete();
            $table->primary(['fach_id', 'lehrkraft_id']);
        });

        // Wann eine Lehrkraft regelmäßig nicht unterrichten kann.
        Schema::create('sperrzeiten', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lehrkraft_id')->constrained('lehrkraefte')->cascadeOnDelete();
            $table->unsignedTinyInteger('tag');
            $table->unsignedTinyInteger('stunde');
            $table->unique(['lehrkraft_id', 'tag', 'stunde']);
        });

        Schema::create('klassen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->string('name', 50);
            // Verteiler für automatische Benachrichtigungen (Eltern, Ausbildungsbetriebe).
            $table->string('benachrichtigung_email')->nullable();
            $table->timestamps();
            $table->unique(['schule_id', 'name']);
        });

        Schema::create('raeume', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->string('name', 50);
            $table->timestamps();
            $table->unique(['schule_id', 'name']);
        });

        // Stundentafel: welche Klasse welches Fach bei wem mit wie vielen Wochenstunden hat.
        Schema::create('unterrichte', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->foreignId('klasse_id')->constrained('klassen')->cascadeOnDelete();
            $table->foreignId('fach_id')->constrained('faecher')->cascadeOnDelete();
            $table->foreignId('lehrkraft_id')->constrained('lehrkraefte')->cascadeOnDelete();
            $table->unsignedTinyInteger('wochenstunden');
            $table->timestamps();
        });

        Schema::create('stundenplaene', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->string('status', 20)->default('wartet'); // wartet, rechnet, fertig, fehler
            $table->boolean('aktiv')->default(false);
            $table->boolean('machbar')->nullable();
            $table->string('score')->nullable();
            $table->unsignedInteger('harte_verstoesse')->nullable();
            $table->unsignedInteger('weiche_strafpunkte')->nullable();
            $table->unsignedInteger('rechenzeit_sekunden')->nullable();
            $table->text('fehlermeldung')->nullable();
            $table->timestamps();
        });

        Schema::create('planstunden', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stundenplan_id')->constrained('stundenplaene')->cascadeOnDelete();
            $table->foreignId('unterricht_id')->constrained('unterrichte')->cascadeOnDelete();
            $table->foreignId('raum_id')->nullable()->constrained('raeume')->nullOnDelete();
            $table->unsignedTinyInteger('tag');
            $table->unsignedTinyInteger('stunde');
            $table->index(['stundenplan_id', 'tag', 'stunde']);
        });

        Schema::create('abwesenheiten', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->foreignId('lehrkraft_id')->constrained('lehrkraefte')->cascadeOnDelete();
            $table->date('von');
            $table->date('bis');
            $table->string('grund', 30); // krank, fortbildung, klassenfahrt, sonstiges
            $table->string('bemerkung')->nullable();
            $table->timestamps();
        });

        // Vertretungen und Ausfälle. Werden nie hart gelöscht (Aufbewahrung für die Abrechnung).
        Schema::create('vertretungen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->foreignId('planstunde_id')->constrained('planstunden')->restrictOnDelete();
            $table->date('datum');
            $table->foreignId('lehrkraft_id')->constrained('lehrkraefte')->restrictOnDelete(); // fehlende Lehrkraft
            $table->foreignId('vertretung_lehrkraft_id')->nullable()->constrained('lehrkraefte')->restrictOnDelete();
            $table->string('art', 20); // vertretung, ausfall
            $table->string('bemerkung')->nullable();
            $table->timestamp('benachrichtigt_am')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['schule_id', 'datum']);
        });

        Schema::create('klassenbuch_eintraege', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->foreignId('klasse_id')->constrained('klassen')->cascadeOnDelete();
            $table->date('datum');
            $table->unsignedTinyInteger('stunde');
            $table->foreignId('fach_id')->nullable()->constrained('faecher')->nullOnDelete();
            $table->foreignId('lehrkraft_id')->nullable()->constrained('lehrkraefte')->nullOnDelete();
            $table->string('thema');
            $table->text('hausaufgaben')->nullable();
            $table->text('fehlende')->nullable();
            $table->timestamps();
            $table->unique(['klasse_id', 'datum', 'stunde']);
        });
    }

    public function down(): void
    {
        foreach (['klassenbuch_eintraege', 'vertretungen', 'abwesenheiten', 'planstunden', 'stundenplaene',
            'unterrichte', 'raeume', 'klassen', 'sperrzeiten', 'fach_lehrkraft', 'lehrkraefte', 'faecher', 'schulen'] as $tabelle) {
            Schema::dropIfExists($tabelle);
        }
    }
};
