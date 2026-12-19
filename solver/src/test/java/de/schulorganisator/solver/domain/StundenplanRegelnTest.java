package de.schulorganisator.solver.domain;

import java.util.Set;

import org.junit.jupiter.api.Test;

import ai.timefold.solver.core.api.score.stream.test.ConstraintVerifier;

class StundenplanRegelnTest {

    private static final Zeitslot MO1 = new Zeitslot(1, 1, 1);
    private static final Zeitslot MO2 = new Zeitslot(2, 1, 2);
    private static final Zeitslot MO4 = new Zeitslot(4, 1, 4);
    private static final Zeitslot MO8 = new Zeitslot(8, 1, 8);
    private static final Raum R1 = new Raum(1, "A101", Raum.NORMAL);
    private static final Raum R2 = new Raum(2, "A102", Raum.NORMAL);
    private static final Raum HALLE = new Raum(3, "Halle", "sporthalle");

    private final ConstraintVerifier<StundenplanRegeln, Stundenplan> verifier =
        ConstraintVerifier.build(new StundenplanRegeln(), Stundenplan.class, Lektion.class);

    private static Lektion lektion(long id, long klasse, long lehrkraft, long fach, Zeitslot slot, Raum raum) {
        return lektion(id, klasse, lehrkraft, fach, slot, raum, Set.of());
    }

    private static Lektion lektion(long id, long klasse, long lehrkraft, long fach, Zeitslot slot, Raum raum,
            Set<Long> gesperrt) {
        Lektion l = new Lektion(id, id, klasse, lehrkraft, fach, gesperrt, Raum.NORMAL);
        l.setZeitslot(slot);
        l.setRaum(raum);
        return l;
    }

    @Test
    void lehrkraftKannNichtZweiKlassenGleichzeitigUnterrichten() {
        verifier.verifyThat(StundenplanRegeln::lehrkraftDoppeltBelegt)
            .given(lektion(1, 1, 7, 1, MO1, R1), lektion(2, 2, 7, 1, MO1, R2))
            .penalizesBy(1);
    }

    @Test
    void raumKannNurEinmalBelegtWerden() {
        verifier.verifyThat(StundenplanRegeln::raumDoppeltBelegt)
            .given(lektion(1, 1, 7, 1, MO1, R1), lektion(2, 2, 8, 1, MO1, R1))
            .penalizesBy(1);
    }

    @Test
    void klasseHatNurEinenUnterrichtGleichzeitig() {
        verifier.verifyThat(StundenplanRegeln::klasseDoppeltBelegt)
            .given(lektion(1, 1, 7, 1, MO1, R1), lektion(2, 1, 8, 2, MO1, R2))
            .penalizesBy(1);
    }

    @Test
    void sperrzeitDerLehrkraftWirdBeachtet() {
        verifier.verifyThat(StundenplanRegeln::lehrkraftGesperrt)
            .given(lektion(1, 1, 7, 1, MO1, R1, Set.of(1L)), lektion(2, 1, 7, 1, MO2, R1, Set.of(1L)))
            .penalizesBy(1);
    }

    @Test
    void doppelstundeIstErlaubtAberVerteiltesFachNicht() {
        verifier.verifyThat(StundenplanRegeln::fachMehrfachAmTag)
            .given(lektion(1, 1, 7, 1, MO1, R1), lektion(2, 1, 7, 1, MO2, R1))
            .penalizesBy(0);
        verifier.verifyThat(StundenplanRegeln::fachMehrfachAmTag)
            .given(lektion(1, 1, 7, 1, MO1, R1), lektion(2, 1, 7, 1, MO4, R1))
            .penalizesBy(1); // ein Verstoß, gewichtet mit 3 Strafpunkten
    }

    @Test
    void freistundeDerKlasseWirdGezaehlt() {
        // Stunde 1 und 4 belegt: 2 Freistunden dazwischen.
        verifier.verifyThat(StundenplanRegeln::freistundenDerKlasse)
            .given(lektion(1, 1, 7, 1, MO1, R1), lektion(2, 1, 8, 2, MO4, R1))
            .penalizesBy(2);
        verifier.verifyThat(StundenplanRegeln::freistundenDerKlasse)
            .given(lektion(1, 1, 7, 1, MO1, R1), lektion(2, 1, 8, 2, MO2, R1))
            .penalizesBy(0);
    }

    @Test
    void spaeteStundenKostenPunkte() {
        verifier.verifyThat(StundenplanRegeln::spaeteStunden)
            .given(lektion(1, 1, 7, 1, MO8, R1))
            .penalizesBy(2);
    }

    private static Lektion sport(long id, Raum raum) {
        Lektion l = new Lektion(id, id, 1, 1, 9, Set.of(), "sporthalle");
        l.setZeitslot(MO1);
        l.setRaum(raum);
        return l;
    }

    @Test
    void sportNurInDerSporthalle() {
        verifier.verifyThat(StundenplanRegeln::falscheRaumart).given(sport(1, R1)).penalizesBy(1);
        verifier.verifyThat(StundenplanRegeln::falscheRaumart).given(sport(1, HALLE)).penalizesBy(0);
    }

    @Test
    void normalesFachSollKeinenFachraumBelegen() {
        verifier.verifyThat(StundenplanRegeln::fachraumUnnoetigBelegt)
            .given(lektion(1, 1, 1, 1, MO1, HALLE)).penalizesBy(1);
        verifier.verifyThat(StundenplanRegeln::fachraumUnnoetigBelegt)
            .given(lektion(1, 1, 1, 1, MO1, R1)).penalizesBy(0);
    }
}
