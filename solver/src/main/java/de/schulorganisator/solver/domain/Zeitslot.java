package de.schulorganisator.solver.domain;

/** Eine Unterrichtsstunde im Wochenraster, z. B. Tag 1 (Montag), Stunde 3. */
public record Zeitslot(long id, int tag, int stunde) {
}
