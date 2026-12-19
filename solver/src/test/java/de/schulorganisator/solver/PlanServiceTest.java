package de.schulorganisator.solver;

import static org.assertj.core.api.Assertions.assertThat;

import java.util.ArrayList;
import java.util.HashSet;
import java.util.List;
import java.util.Set;

import org.junit.jupiter.api.Test;

import de.schulorganisator.solver.api.PlanAnfrage;
import de.schulorganisator.solver.api.PlanErgebnis;
import de.schulorganisator.solver.api.PlanService;

class PlanServiceTest {

    @Test
    void erstelltMachbarenPlanFuerKleineSchule() {
        List<PlanAnfrage.ZeitslotDto> slots = new ArrayList<>();
        long id = 1;
        for (int tag = 1; tag <= 5; tag++) {
            for (int stunde = 1; stunde <= 6; stunde++) {
                slots.add(new PlanAnfrage.ZeitslotDto(id++, tag, stunde));
            }
        }
        var raeume = List.of(new PlanAnfrage.RaumDto(1L, "A101"), new PlanAnfrage.RaumDto(2L, "A102"));
        // Zwei Klassen, drei Lehrkräfte, je 20 Wochenstunden.
        var unterrichte = List.of(
            new PlanAnfrage.UnterrichtDto(1L, 1L, 1L, 1L, 6),
            new PlanAnfrage.UnterrichtDto(2L, 1L, 2L, 2L, 8),
            new PlanAnfrage.UnterrichtDto(3L, 1L, 3L, 3L, 6),
            new PlanAnfrage.UnterrichtDto(4L, 2L, 1L, 1L, 6),
            new PlanAnfrage.UnterrichtDto(5L, 2L, 2L, 2L, 8),
            new PlanAnfrage.UnterrichtDto(6L, 2L, 3L, 3L, 6));
        // Lehrkraft 1 kann montags nicht.
        var sperren = List.of(1L, 2L, 3L, 4L, 5L, 6L).stream()
            .map(z -> new PlanAnfrage.SperrzeitDto(1L, z)).toList();

        PlanErgebnis ergebnis = new PlanService()
            .berechne(new PlanAnfrage(slots, raeume, unterrichte, sperren, 3));

        assertThat(ergebnis.machbar()).isTrue();
        assertThat(ergebnis.zuordnungen()).hasSize(40);
        // Lehrkraft 1 (Unterrichte 1 und 4) liegt nie am Montag (Zeitslots 1 bis 6).
        assertThat(ergebnis.zuordnungen().stream()
            .filter(z -> z.unterrichtId() == 1 || z.unterrichtId() == 4)
            .noneMatch(z -> z.zeitslotId() <= 6)).isTrue();
        // Keine Klasse hat zwei Stunden gleichzeitig.
        Set<String> belegt = new HashSet<>();
        ergebnis.zuordnungen().forEach(z ->
            assertThat(belegt.add((z.unterrichtId() <= 3 ? "1-" : "2-") + z.zeitslotId())).isTrue());
    }
}
