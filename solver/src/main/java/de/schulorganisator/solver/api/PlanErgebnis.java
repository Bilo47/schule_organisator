package de.schulorganisator.solver.api;

import java.util.List;

/**
 * Ergebnis einer Planberechnung.
 *
 * @param machbar           true, wenn keine harte Regel verletzt ist
 * @param score             Bewertung, z. B. "0hard/-12soft"
 * @param harteVerstoesse   Anzahl verletzter harter Regeln (Strafpunkte)
 * @param weicheStrafpunkte Summe der Strafpunkte aus weichen Regeln
 * @param nichtVerplant     Wochenstunden ohne Zeitslot oder Raum
 * @param zeitlimitErreicht true, wenn die Notbremse gegriffen hat; dann ist das Ergebnis nicht garantiert reproduzierbar
 * @param regelverstoesse   welche Regeln wie oft verletzt sind, damit die Schule weiß, woran es hakt
 * @param zuordnungen       pro Wochenstunde: welcher Unterricht wann in welchem Raum
 */
public record PlanErgebnis(boolean machbar, String score, long harteVerstoesse, long weicheStrafpunkte,
        int nichtVerplant, boolean zeitlimitErreicht, List<Regelverstoss> regelverstoesse, List<Zuordnung> zuordnungen) {

    public record Zuordnung(long unterrichtId, long zeitslotId, long raumId) {
    }

    public record Regelverstoss(String regel, boolean hart, int anzahl, long strafpunkte) {
    }
}
