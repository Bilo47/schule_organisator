package de.schulorganisator.solver;

import static org.assertj.core.api.Assertions.assertThat;
import static org.assertj.core.api.Assertions.assertThatThrownBy;

import java.util.ArrayList;
import java.util.Collections;
import java.util.HashSet;
import java.util.List;
import java.util.Set;

import org.junit.jupiter.api.Test;

import de.schulorganisator.solver.api.PlanAnfrage;
import de.schulorganisator.solver.api.PlanErgebnis;
import de.schulorganisator.solver.api.PlanService;

class PlanServiceTest {

    private final PlanService service = new PlanService(TestEinstellungen.standard());

    private static List<PlanAnfrage.ZeitslotDto> woche(int stunden) {
        List<PlanAnfrage.ZeitslotDto> slots = new ArrayList<>();
        long id = 1;
        for (int tag = 1; tag <= 5; tag++) {
            for (int stunde = 1; stunde <= stunden; stunde++) {
                slots.add(new PlanAnfrage.ZeitslotDto(id++, tag, stunde));
            }
        }
        return slots;
    }

    private static PlanAnfrage kleineSchule() {
        var raeume = List.of(new PlanAnfrage.RaumDto(1L, "A101", "normal"), new PlanAnfrage.RaumDto(2L, "A102", "normal"),
            new PlanAnfrage.RaumDto(3L, "Halle", "sporthalle"));
        // Zwei Klassen, vier Lehrkräfte, je 22 Wochenstunden, davon 2 Sport.
        var unterrichte = List.of(
            new PlanAnfrage.UnterrichtDto(1L, 1L, 1L, 1L, 6),
            new PlanAnfrage.UnterrichtDto(2L, 1L, 2L, 2L, 8),
            new PlanAnfrage.UnterrichtDto(3L, 1L, 3L, 3L, 6),
            new PlanAnfrage.UnterrichtDto(7L, 1L, 4L, 4L, 2, "sporthalle"),
            new PlanAnfrage.UnterrichtDto(4L, 2L, 1L, 1L, 6),
            new PlanAnfrage.UnterrichtDto(5L, 2L, 2L, 2L, 8),
            new PlanAnfrage.UnterrichtDto(6L, 2L, 3L, 3L, 6),
            new PlanAnfrage.UnterrichtDto(8L, 2L, 4L, 4L, 2, "sporthalle"));
        // Lehrkraft 1 kann montags nicht.
        var sperren = List.of(1L, 2L, 3L, 4L, 5L, 6L).stream()
            .map(z -> new PlanAnfrage.SperrzeitDto(1L, z)).toList();
        return new PlanAnfrage(woche(6), raeume, unterrichte, sperren, null);
    }

    @Test
    void erstelltMachbarenPlanFuerKleineSchule() {
        PlanErgebnis ergebnis = service.berechne(kleineSchule());

        assertThat(ergebnis.machbar()).isTrue();
        assertThat(ergebnis.nichtVerplant()).isZero();
        assertThat(ergebnis.zeitlimitErreicht()).isFalse();
        assertThat(ergebnis.zuordnungen()).hasSize(44);
        assertThat(ergebnis.regelverstoesse()).noneMatch(PlanErgebnis.Regelverstoss::hart);
        // Lehrkraft 1 (Unterrichte 1 und 4) liegt nie am Montag (Zeitslots 1 bis 6).
        assertThat(ergebnis.zuordnungen().stream()
            .filter(z -> z.unterrichtId() == 1 || z.unterrichtId() == 4)
            .noneMatch(z -> z.zeitslotId() <= 6)).isTrue();
        // Sport immer in der Halle.
        assertThat(ergebnis.zuordnungen().stream().filter(z -> z.unterrichtId() >= 7))
            .allMatch(z -> z.raumId() == 3);
        // Keine Klasse hat zwei Stunden gleichzeitig.
        Set<String> belegt = new HashSet<>();
        ergebnis.zuordnungen().forEach(z ->
            assertThat(belegt.add((z.unterrichtId() <= 3 || z.unterrichtId() == 7 ? "1-" : "2-") + z.zeitslotId()))
                .isTrue());
    }

    @Test
    void gleicheEingabeGibtGleichenPlanAuchInAndererReihenfolge() {
        PlanAnfrage a = kleineSchule();
        List<PlanAnfrage.UnterrichtDto> gemischt = new ArrayList<>(a.unterrichte());
        Collections.reverse(gemischt);
        List<PlanAnfrage.RaumDto> raeume = new ArrayList<>(a.raeume());
        Collections.reverse(raeume);
        PlanAnfrage b = new PlanAnfrage(a.zeitslots(), raeume, gemischt, a.sperrzeiten(), null);

        assertThat(service.berechne(b).zuordnungen()).isEqualTo(service.berechne(a).zuordnungen());
    }

    @Test
    void doppelteKennungenWerdenAbgelehnt() {
        PlanAnfrage a = kleineSchule();
        var raeume = List.of(new PlanAnfrage.RaumDto(1L, "A", null), new PlanAnfrage.RaumDto(1L, "B", null));
        assertThatThrownBy(() -> service.berechne(new PlanAnfrage(a.zeitslots(), raeume, a.unterrichte(), null, null)))
            .isInstanceOf(PlanService.UngueltigeAnfrageException.class);
    }

    @Test
    void zuGrosseAnfrageWirdAbgelehnt() {
        PlanAnfrage a = kleineSchule();
        List<PlanAnfrage.UnterrichtDto> viele = new ArrayList<>();
        for (long i = 1; i <= 100; i++) {
            viele.add(new PlanAnfrage.UnterrichtDto(i, i, 1L, i, 40));
        }
        assertThatThrownBy(() -> service.berechne(new PlanAnfrage(a.zeitslots(), a.raeume(), viele, null, null)))
            .isInstanceOf(PlanService.UngueltigeAnfrageException.class)
            .hasMessageContaining("zu gross");
    }

    @Test
    void unmoeglicherPlanNenntDieVerletzteRegel() {
        var slots = List.of(new PlanAnfrage.ZeitslotDto(1L, 1, 1));
        var raeume = List.of(new PlanAnfrage.RaumDto(1L, "A", null), new PlanAnfrage.RaumDto(2L, "B", null));
        var unterrichte = List.of(new PlanAnfrage.UnterrichtDto(1L, 1L, 1L, 1L, 1), new PlanAnfrage.UnterrichtDto(2L, 1L, 2L, 2L, 1));

        PlanErgebnis ergebnis = service.berechne(new PlanAnfrage(slots, raeume, unterrichte, null, null));

        assertThat(ergebnis.machbar()).isFalse();
        assertThat(ergebnis.regelverstoesse()).extracting(PlanErgebnis.Regelverstoss::regel).containsExactly("Klasse doppelt belegt");
    }
}
