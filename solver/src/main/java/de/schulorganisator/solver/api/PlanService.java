package de.schulorganisator.solver.api;

import java.time.Duration;
import java.util.ArrayList;
import java.util.Comparator;
import java.util.HashMap;
import java.util.HashSet;
import java.util.List;
import java.util.Map;
import java.util.Set;
import java.util.concurrent.Semaphore;
import java.util.function.Function;

import org.springframework.stereotype.Service;

import ai.timefold.solver.core.api.score.HardSoftScore;
import ai.timefold.solver.core.api.solver.Solver;
import ai.timefold.solver.core.api.solver.SolverFactory;
import ai.timefold.solver.core.config.solver.EnvironmentMode;
import ai.timefold.solver.core.config.solver.SolverConfig;
import ai.timefold.solver.core.config.solver.termination.TerminationConfig;
import de.schulorganisator.solver.config.SolverEinstellungen;
import de.schulorganisator.solver.domain.Lektion;
import de.schulorganisator.solver.domain.Raum;
import de.schulorganisator.solver.domain.Stundenplan;
import de.schulorganisator.solver.domain.StundenplanRegeln;
import de.schulorganisator.solver.domain.Zeitslot;

/** Übersetzt die Anfrage in das Timefold-Modell, rechnet und übersetzt das Ergebnis zurück. */
@Service
public class PlanService {

    private final SolverEinstellungen einstellungen;
    /** Begrenzt, wie viele Pläne gleichzeitig rechnen; jeder belegt einen Prozessorkern voll (#74). */
    private final Semaphore plaetze;

    public PlanService(SolverEinstellungen einstellungen) {
        this.einstellungen = einstellungen;
        this.plaetze = new Semaphore(Math.max(1, einstellungen.maxParallel()), true);
    }

    public PlanErgebnis berechne(PlanAnfrage anfrage) {
        pruefe(anfrage);
        if (!plaetze.tryAcquire()) {
            throw new AusgelastetException();
        }
        try {
            return rechne(anfrage);
        } finally {
            plaetze.release();
        }
    }

    private PlanErgebnis rechne(PlanAnfrage anfrage) {
        Stundenplan problem = baueProblem(anfrage);
        int sekunden = anfrage.sekundenLimit() == null
            ? einstellungen.sekunden()
            : Math.min(anfrage.sekundenLimit(), einstellungen.sekunden());

        SolverConfig config = new SolverConfig()
            .withSolutionClass(Stundenplan.class)
            .withEntityClasses(Lektion.class)
            .withConstraintProviderClass(StundenplanRegeln.class)
            // Gleiche Eingabe, gleicher Plan (#77): fester Zufallsstartwert und ein Ende, das an Schritten
            // statt an der Uhr hängt. Die Zeit ist nur Notbremse und wird im Ergebnis gemeldet.
            .withEnvironmentMode(EnvironmentMode.NO_ASSERT)
            .withRandomSeed(42L)
            .withTerminationConfig(new TerminationConfig()
                .withBestScoreLimit("0hard/0soft")
                .withUnimprovedStepCountLimit(einstellungen.maxSchritte())
                .withSpentLimit(Duration.ofSeconds(sekunden)));

        SolverFactory<Stundenplan> factory = SolverFactory.create(config);
        Solver<Stundenplan> solver = factory.buildSolver();
        long start = System.nanoTime();
        Stundenplan loesung = solver.solve(problem);
        boolean zeitlimit = Duration.ofNanos(System.nanoTime() - start).compareTo(Duration.ofSeconds(sekunden)) >= 0;
        return baueErgebnis(loesung, zeitlimit);
    }

    /** Prüft Größe und innere Stimmigkeit der Anfrage, bevor Rechenzeit verbraucht wird. */
    void pruefe(PlanAnfrage anfrage) {
        int lektionen = anfrage.unterrichte().stream().mapToInt(PlanAnfrage.UnterrichtDto::wochenstunden).sum();
        if (lektionen > einstellungen.maxLektionen() || anfrage.zeitslots().size() > einstellungen.maxZeitslots()
                || anfrage.raeume().size() > einstellungen.maxRaeume()) {
            throw new UngueltigeAnfrageException("Anfrage ist zu gross: hoechstens " + einstellungen.maxLektionen()
                + " Wochenstunden, " + einstellungen.maxZeitslots() + " Zeitslots und " + einstellungen.maxRaeume() + " Raeume.");
        }
        eindeutig(anfrage.zeitslots(), PlanAnfrage.ZeitslotDto::id, "Zeitslot");
        eindeutig(anfrage.raeume(), PlanAnfrage.RaumDto::id, "Raum");
        eindeutig(anfrage.unterrichte(), PlanAnfrage.UnterrichtDto::id, "Unterricht");
        Set<String> tagStunde = new HashSet<>();
        anfrage.zeitslots().forEach(z -> {
            if (!tagStunde.add(z.tag() + "-" + z.stunde())) {
                throw new UngueltigeAnfrageException("Tag " + z.tag() + ", Stunde " + z.stunde() + " kommt doppelt vor.");
            }
        });
        if (anfrage.sperrzeiten() != null) {
            Set<Long> slots = new HashSet<>(anfrage.zeitslots().stream().map(PlanAnfrage.ZeitslotDto::id).toList());
            anfrage.sperrzeiten().forEach(s -> {
                if (!slots.contains(s.zeitslotId())) {
                    throw new UngueltigeAnfrageException("Sperrzeit verweist auf unbekannten Zeitslot " + s.zeitslotId() + ".");
                }
            });
        }
    }

    private static <T> void eindeutig(List<T> liste, Function<T, Long> id, String was) {
        Set<Long> gesehen = new HashSet<>();
        liste.forEach(e -> {
            if (!gesehen.add(id.apply(e))) {
                throw new UngueltigeAnfrageException(was + " " + id.apply(e) + " kommt doppelt vor.");
            }
        });
    }

    Stundenplan baueProblem(PlanAnfrage anfrage) {
        // Feste Reihenfolge unabhängig davon, wie die Anfrage sortiert ist (#77).
        List<Zeitslot> zeitslots = anfrage.zeitslots().stream()
            .map(z -> new Zeitslot(z.id(), z.tag(), z.stunde()))
            .sorted(Comparator.comparingInt(Zeitslot::tag).thenComparingInt(Zeitslot::stunde))
            .toList();
        List<Raum> raeume = anfrage.raeume().stream()
            .sorted(Comparator.comparingLong(PlanAnfrage.RaumDto::id))
            .map(r -> new Raum(r.id(), r.name(), r.raumart() == null ? Raum.NORMAL : r.raumart()))
            .toList();

        Map<Long, Set<Long>> sperren = new HashMap<>();
        if (anfrage.sperrzeiten() != null) {
            anfrage.sperrzeiten().forEach(s ->
                sperren.computeIfAbsent(s.lehrkraftId(), k -> new HashSet<>()).add(s.zeitslotId()));
        }

        List<Lektion> lektionen = new ArrayList<>();
        long naechsteId = 1;
        List<PlanAnfrage.UnterrichtDto> unterrichte = anfrage.unterrichte().stream()
            .sorted(Comparator.comparingLong(PlanAnfrage.UnterrichtDto::id)).toList();
        for (PlanAnfrage.UnterrichtDto u : unterrichte) {
            Set<Long> gesperrt = Set.copyOf(sperren.getOrDefault(u.lehrkraftId(), Set.of()));
            for (int i = 0; i < u.wochenstunden(); i++) {
                lektionen.add(new Lektion(naechsteId++, u.id(), u.klasseId(), u.lehrkraftId(), u.fachId(), gesperrt,
                    u.raumart()));
            }
        }
        return new Stundenplan(zeitslots, raeume, lektionen);
    }

    PlanErgebnis baueErgebnis(Stundenplan loesung, boolean zeitlimit) {
        HardSoftScore score = loesung.getScore();
        List<PlanErgebnis.Zuordnung> zuordnungen = loesung.getLektionen().stream()
            .filter(l -> l.getZeitslot() != null && l.getRaum() != null)
            .map(l -> new PlanErgebnis.Zuordnung(l.getUnterrichtId(), l.getZeitslot().id(), l.getRaum().id()))
            .toList();
        int nichtVerplant = loesung.getLektionen().size() - zuordnungen.size();
        List<PlanErgebnis.Regelverstoss> verstoesse = harteVerstoesse(loesung.getLektionen());
        return new PlanErgebnis(score.isFeasible() && nichtVerplant == 0, score.toString(),
            -score.hardScore(), -score.softScore(), nichtVerplant, zeitlimit, verstoesse, zuordnungen);
    }

    /**
     * Zählt die verletzten harten Regeln, damit die Schule sieht, woran ein Plan scheitert (#80).
     * (Die eingebaute Score-Analyse von Timefold ist in 2.x nur in der kostenpflichtigen Ausgabe.)
     */
    static List<PlanErgebnis.Regelverstoss> harteVerstoesse(List<Lektion> lektionen) {
        List<Lektion> verplant = lektionen.stream().filter(l -> l.getZeitslot() != null && l.getRaum() != null).toList();
        List<PlanErgebnis.Regelverstoss> ergebnis = new ArrayList<>();
        zaehle(ergebnis, "Raum doppelt belegt", doppelte(verplant, l -> l.getZeitslot().id() + "-" + l.getRaum().id()));
        zaehle(ergebnis, "Lehrkraft doppelt belegt", doppelte(verplant, l -> l.getZeitslot().id() + "-" + l.getLehrkraftId()));
        zaehle(ergebnis, "Klasse doppelt belegt", doppelte(verplant, l -> l.getZeitslot().id() + "-" + l.getKlasseId()));
        zaehle(ergebnis, "Lehrkraft nicht verfuegbar", (int) verplant.stream().filter(Lektion::istGesperrt).count());
        zaehle(ergebnis, "Falsche Raumart", (int) verplant.stream().filter(Lektion::falscheRaumart).count());
        return ergebnis;
    }

    /** Anzahl der Paare, die denselben Schlüssel haben (wie forEachUniquePair in den Regeln). */
    private static int doppelte(List<Lektion> lektionen, Function<Lektion, String> schluessel) {
        Map<String, Integer> anzahl = new HashMap<>();
        lektionen.forEach(l -> anzahl.merge(schluessel.apply(l), 1, Integer::sum));
        return anzahl.values().stream().mapToInt(n -> n * (n - 1) / 2).sum();
    }

    private static void zaehle(List<PlanErgebnis.Regelverstoss> liste, String regel, int anzahl) {
        if (anzahl > 0) {
            liste.add(new PlanErgebnis.Regelverstoss(regel, true, anzahl, anzahl));
        }
    }

    /** Alle Rechenplätze belegt: die Laravel-App soll später erneut fragen. */
    public static class AusgelastetException extends RuntimeException {
        AusgelastetException() {
            super("Alle Rechenplaetze sind belegt.");
        }
    }

    public static class UngueltigeAnfrageException extends RuntimeException {
        UngueltigeAnfrageException(String meldung) {
            super(meldung);
        }
    }
}
