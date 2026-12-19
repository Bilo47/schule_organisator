package de.schulorganisator.solver.api;

import java.util.List;

import jakarta.validation.Valid;
import jakarta.validation.constraints.Max;
import jakarta.validation.constraints.Min;
import jakarta.validation.constraints.NotEmpty;
import jakarta.validation.constraints.NotNull;

/**
 * Eingabe für eine Planberechnung. Die Laravel-App schickt sie als JSON.
 *
 * @param zeitslots       alle Stunden der Woche
 * @param raeume          verfügbare Räume
 * @param unterrichte     was unterrichtet wird: Klasse, Fach, Lehrkraft und Wochenstunden
 * @param sperrzeiten     Zeitslots, in denen eine Lehrkraft nicht kann
 * @param sekundenLimit   maximale Rechenzeit
 */
public record PlanAnfrage(
        @NotEmpty List<@Valid ZeitslotDto> zeitslots,
        @NotEmpty List<@Valid RaumDto> raeume,
        @NotEmpty List<@Valid UnterrichtDto> unterrichte,
        List<@Valid SperrzeitDto> sperrzeiten,
        @Min(1) @Max(600) Integer sekundenLimit) {

    public record ZeitslotDto(@NotNull Long id, @Min(1) int tag, @Min(1) int stunde) {
    }

    public record RaumDto(@NotNull Long id, String name) {
    }

    public record UnterrichtDto(@NotNull Long id, @NotNull Long klasseId, @NotNull Long fachId,
            @NotNull Long lehrkraftId, @Min(1) @Max(40) int wochenstunden) {
    }

    public record SperrzeitDto(@NotNull Long lehrkraftId, @NotNull Long zeitslotId) {
    }
}
