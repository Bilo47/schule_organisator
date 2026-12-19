package de.schulorganisator.solver.api;

import java.time.Duration;
import java.util.ArrayList;
import java.util.Comparator;
import java.util.HashMap;
import java.util.HashSet;
import java.util.List;
import java.util.Map;
import java.util.Set;

import org.springframework.stereotype.Service;

import ai.timefold.solver.core.api.solver.SolverFactory;
import ai.timefold.solver.core.config.solver.EnvironmentMode;
import ai.timefold.solver.core.config.solver.SolverConfig;
import ai.timefold.solver.core.config.solver.termination.TerminationConfig;
import de.schulorganisator.solver.domain.Lektion;
import de.schulorganisator.solver.domain.Raum;
import de.schulorganisator.solver.domain.Stundenplan;
import de.schulorganisator.solver.domain.StundenplanRegeln;
import de.schulorganisator.solver.domain.Zeitslot;

/** Übersetzt die Anfrage in das Timefold-Modell, rechnet und übersetzt das Ergebnis zurück. */
@Service
public class PlanService {

    static final int STANDARD_SEKUNDEN = 60;

    public PlanErgebnis berechne(PlanAnfrage anfrage) {
        Stundenplan problem = baueProblem(anfrage);
        int sekunden = anfrage.sekundenLimit() == null ? STANDARD_SEKUNDEN : anfrage.sekundenLimit();

        SolverConfig config = new SolverConfig()
            .withSolutionClass(Stundenplan.class)
            .withEntityClasses(Lektion.class)
            .withConstraintProviderClass(StundenplanRegeln.class)
            // Gleiche Eingabe, gleicher Plan: wichtig, damit Schulen Ergebnisse nachvollziehen können.
            .withEnvironmentMode(EnvironmentMode.NO_ASSERT)
            .withRandomSeed(42L)
            .withTerminationConfig(new TerminationConfig()
                .withSpentLimit(Duration.ofSeconds(sekunden))
                // Früher aufhören, wenn sich lange nichts mehr verbessert.
                .withUnimprovedSpentLimit(Duration.ofSeconds(Math.max(2, sekunden / 4))));

        Stundenplan loesung = SolverFactory.<Stundenplan>create(config).buildSolver().solve(problem);
        return baueErgebnis(loesung);
    }

    Stundenplan baueProblem(PlanAnfrage anfrage) {
        List<Zeitslot> zeitslots = anfrage.zeitslots().stream()
            .map(z -> new Zeitslot(z.id(), z.tag(), z.stunde()))
            .sorted(Comparator.comparingInt(Zeitslot::tag).thenComparingInt(Zeitslot::stunde))
            .toList();
        List<Raum> raeume = anfrage.raeume().stream().map(r -> new Raum(r.id(), r.name())).toList();

        Map<Long, Set<Long>> sperren = new HashMap<>();
        if (anfrage.sperrzeiten() != null) {
            anfrage.sperrzeiten().forEach(s ->
                sperren.computeIfAbsent(s.lehrkraftId(), k -> new HashSet<>()).add(s.zeitslotId()));
        }

        List<Lektion> lektionen = new ArrayList<>();
        long naechsteId = 1;
        for (PlanAnfrage.UnterrichtDto u : anfrage.unterrichte()) {
            Set<Long> gesperrt = Set.copyOf(sperren.getOrDefault(u.lehrkraftId(), Set.of()));
            for (int i = 0; i < u.wochenstunden(); i++) {
                lektionen.add(new Lektion(naechsteId++, u.id(), u.klasseId(), u.lehrkraftId(), u.fachId(), gesperrt));
            }
        }
        return new Stundenplan(zeitslots, raeume, lektionen);
    }

    PlanErgebnis baueErgebnis(Stundenplan loesung) {
        var score = loesung.getScore();
        List<PlanErgebnis.Zuordnung> zuordnungen = loesung.getLektionen().stream()
            .filter(l -> l.getZeitslot() != null && l.getRaum() != null)
            .map(l -> new PlanErgebnis.Zuordnung(l.getUnterrichtId(), l.getZeitslot().id(), l.getRaum().id()))
            .toList();
        return new PlanErgebnis(score.isFeasible(), score.toString(),
            -score.hardScore(), -score.softScore(), zuordnungen);
    }
}
