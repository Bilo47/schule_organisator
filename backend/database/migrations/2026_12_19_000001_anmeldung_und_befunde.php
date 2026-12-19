<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Änderungen aus dem Prüfbericht (#73 bis #81) und dem Rollenkonzept (#98).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Wer an welcher Schule welche Rolle hat. Der Benutzername kommt aus Keycloak.
        Schema::create('zugaenge', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schule_id')->constrained('schulen')->cascadeOnDelete();
            $table->string('benutzername', 100);
            $table->string('rolle', 30);
            // Verknüpfung mit dem Lehrkraft-Datensatz, damit "eigene" Daten erkennbar sind.
            $table->foreignId('lehrkraft_id')->nullable()->constrained('lehrkraefte')->nullOnDelete();
            $table->timestamps();
            $table->unique(['schule_id', 'benutzername', 'rolle']);
            $table->index('benutzername');
        });

        // Entscheidung 19.12.2026: Bei Abwesenheiten wird nie ein Grund gespeichert (keine Gesundheitsdaten).
        Schema::table('abwesenheiten', function (Blueprint $table) {
            $table->dropColumn(['grund', 'bemerkung']);
        });

        // Raumarten (#80): Sport nur in der Halle, IT nur im EDV-Raum.
        Schema::table('raeume', function (Blueprint $table) {
            $table->string('raumart', 30)->default('normal');
        });
        Schema::table('faecher', function (Blueprint $table) {
            $table->string('raumart', 30)->default('normal');
        });

        Schema::table('stundenplaene', function (Blueprint $table) {
            $table->unsignedInteger('nicht_verplant')->nullable();
            $table->json('regelverstoesse')->nullable();
        });

        // Höchstens eine gültige Regelung pro Stunde und Datum, auch bei gleichzeitigen Klicks (#76).
        DB::statement('CREATE UNIQUE INDEX vertretungen_eindeutig ON vertretungen (planstunde_id, datum) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX vertretungen_eindeutig');
        Schema::table('stundenplaene', fn (Blueprint $t) => $t->dropColumn(['nicht_verplant', 'regelverstoesse']));
        Schema::table('faecher', fn (Blueprint $t) => $t->dropColumn('raumart'));
        Schema::table('raeume', fn (Blueprint $t) => $t->dropColumn('raumart'));
        Schema::table('abwesenheiten', function (Blueprint $table) {
            $table->string('grund', 30)->default('sonstiges');
            $table->string('bemerkung')->nullable();
        });
        Schema::dropIfExists('zugaenge');
    }
};
