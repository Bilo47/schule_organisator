package de.schulorganisator.solver.domain;

/** Ein Raum. {@code raumart} ist z. B. normal, edv, sporthalle (#80). */
public record Raum(long id, String name, String raumart) {

    public static final String NORMAL = "normal";

    public boolean istFachraum() {
        return !NORMAL.equals(raumart);
    }
}
