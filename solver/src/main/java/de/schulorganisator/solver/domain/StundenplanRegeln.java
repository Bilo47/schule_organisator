package de.schulorganisator.solver.domain;

import static ai.timefold.solver.core.api.score.stream.ConstraintCollectors.count;
import static ai.timefold.solver.core.api.score.stream.ConstraintCollectors.max;
import static ai.timefold.solver.core.api.score.stream.ConstraintCollectors.min;
import static ai.timefold.solver.core.api.score.stream.Joiners.equal;

import ai.timefold.solver.core.api.score.HardSoftScore;
import ai.timefold.solver.core.api.score.stream.Constraint;
import ai.timefold.solver.core.api.score.stream.ConstraintFactory;
import ai.timefold.solver.core.api.score.stream.ConstraintProvider;

/**
 * Die Regeln eines Stundenplans.
 * Harte Regeln dürfen nie verletzt werden, weiche Regeln machen den Plan besser.
 */
public class StundenplanRegeln implements ConstraintProvider {

    @Override
    public Constraint[] defineConstraints(ConstraintFactory factory) {
        return new Constraint[] {
            raumDoppeltBelegt(factory),
            lehrkraftDoppeltBelegt(factory),
            klasseDoppeltBelegt(factory),
            lehrkraftGesperrt(factory),
            falscheRaumart(factory),
            fachraumUnnoetigBelegt(factory),
            fachMehrfachAmTag(factory),
            freistundenDerKlasse(factory),
            spaeteStunden(factory)
        };
    }

    Constraint raumDoppeltBelegt(ConstraintFactory factory) {
        return factory.forEachUniquePair(Lektion.class,
                equal(Lektion::getZeitslot),
                equal(Lektion::getRaum))
            .penalize(HardSoftScore.ONE_HARD)
            .asConstraint("Raum doppelt belegt");
    }

    Constraint lehrkraftDoppeltBelegt(ConstraintFactory factory) {
        return factory.forEachUniquePair(Lektion.class,
                equal(Lektion::getZeitslot),
                equal(Lektion::getLehrkraftId))
            .penalize(HardSoftScore.ONE_HARD)
            .asConstraint("Lehrkraft doppelt belegt");
    }

    Constraint klasseDoppeltBelegt(ConstraintFactory factory) {
        return factory.forEachUniquePair(Lektion.class,
                equal(Lektion::getZeitslot),
                equal(Lektion::getKlasseId))
            .penalize(HardSoftScore.ONE_HARD)
            .asConstraint("Klasse doppelt belegt");
    }

    Constraint lehrkraftGesperrt(ConstraintFactory factory) {
        return factory.forEach(Lektion.class)
            .filter(Lektion::istGesperrt)
            .penalize(HardSoftScore.ONE_HARD)
            .asConstraint("Lehrkraft nicht verfuegbar");
    }

    /** Sport nur in der Sporthalle, Informatik nur im EDV-Raum usw. (#80). */
    Constraint falscheRaumart(ConstraintFactory factory) {
        return factory.forEach(Lektion.class)
            .filter(Lektion::falscheRaumart)
            .penalize(HardSoftScore.ONE_HARD)
            .asConstraint("Falsche Raumart");
    }

    /** Fachräume für die Fächer freihalten, die sie brauchen. */
    Constraint fachraumUnnoetigBelegt(ConstraintFactory factory) {
        return factory.forEach(Lektion.class)
            .filter(Lektion::belegtFachraumUnnoetig)
            .penalize(HardSoftScore.ofSoft(5))
            .asConstraint("Fachraum unnoetig belegt");
    }

    /** Dasselbe Fach mehrmals am Tag ist nur als Doppelstunde (direkt hintereinander) gut. */
    Constraint fachMehrfachAmTag(ConstraintFactory factory) {
        return factory.forEachUniquePair(Lektion.class,
                equal(Lektion::getKlasseId),
                equal(Lektion::getFachId),
                equal(l -> l.getZeitslot().tag()))
            .filter((a, b) -> Math.abs(a.getZeitslot().stunde() - b.getZeitslot().stunde()) != 1)
            .penalize(HardSoftScore.ofSoft(3))
            .asConstraint("Fach mehrmals am Tag ohne Doppelstunde");
    }

    /** Lücken im Tagesplan einer Klasse (Freistunden zwischen zwei Unterrichtsstunden) vermeiden. */
    Constraint freistundenDerKlasse(ConstraintFactory factory) {
        return factory.forEach(Lektion.class)
            .groupBy(l -> new KlasseTag(l.getKlasseId(), l.getZeitslot().tag()),
                min((Lektion l) -> l.getZeitslot().stunde()),
                max((Lektion l) -> l.getZeitslot().stunde()),
                count())
            .filter((tag, erste, letzte, anzahl) -> letzte - erste + 1 > anzahl)
            .penalize(HardSoftScore.ofSoft(2), (tag, erste, letzte, anzahl) -> letzte - erste + 1 - anzahl)
            .asConstraint("Freistunde der Klasse");
    }

    record KlasseTag(long klasseId, int tag) {
    }

    /** Hält die Pläne kompakt: späte Stunden kosten etwas, damit der Unterricht früh liegt. */
    Constraint spaeteStunden(ConstraintFactory factory) {
        return factory.forEach(Lektion.class)
            .filter(l -> l.getZeitslot().stunde() > 6)
            .penalize(HardSoftScore.ONE_SOFT, l -> l.getZeitslot().stunde() - 6)
            .asConstraint("Spaete Stunde");
    }
}
