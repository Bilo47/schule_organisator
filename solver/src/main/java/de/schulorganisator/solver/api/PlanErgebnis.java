package de.schulorganisator.solver.api;

import java.util.List;

/**
 * Ergebnis einer Planberechnung.
 *
 * @param machbar      true, wenn keine harte Regel verletzt ist
 * @param score        Bewertung, z. B. "0hard/-12soft"
 * @param harteVerstoesse Anzahl verletzter harter Regeln
 * @param weicheStrafpunkte Summe der Strafpunkte aus weichen Regeln
 * @param zuordnungen  pro Wochenstunde: welcher Unterricht wann in welchem Raum
 */
public record PlanErgebnis(boolean machbar, String score, long harteVerstoesse, long weicheStrafpunkte,
        List<Zuordnung> zuordnungen) {

    public record Zuordnung(long unterrichtId, long zeitslotId, long raumId) {
    }
}
