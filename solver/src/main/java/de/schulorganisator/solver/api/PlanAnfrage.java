package de.schulorganisator.solver.api;

import java.util.List;

import jakarta.validation.Valid;
import jakarta.validation.constraints.Max;
import jakarta.validation.constraints.Min;
import jakarta.validation.constraints.NotEmpty;
import jakarta.validation.constraints.NotNull;
import jakarta.validation.constraints.Pattern;
import jakarta.validation.constraints.Size;

/**
 * Eingabe für eine Planberechnung. Die Laravel-App schickt sie als JSON.
 *
 * @param zeitslots       alle Stunden der Woche
 * @param raeume          verfügbare Räume
 * @param unterrichte     was unterrichtet wird: Klasse, Fach, Lehrkraft, Wochenstunden und benötigte Raumart
 * @param sperrzeiten     Zeitslots, in denen eine Lehrkraft nicht kann
 * @param sekundenLimit   optional kürzere Rechenzeit; nach oben begrenzt durch die Einstellung des Dienstes
 */
public record PlanAnfrage(
        @NotEmpty List<@Valid @NotNull ZeitslotDto> zeitslots,
        @NotEmpty List<@Valid @NotNull RaumDto> raeume,
        @NotEmpty List<@Valid @NotNull UnterrichtDto> unterrichte,
        List<@Valid @NotNull SperrzeitDto> sperrzeiten,
        @Min(1) @Max(600) Integer sekundenLimit) {

    static final String RAUMART = "^[a-z_]{1,30}$";

    public record ZeitslotDto(@NotNull Long id, @Min(1) @Max(7) int tag, @Min(1) @Max(16) int stunde) {
    }

    public record RaumDto(@NotNull Long id, @Size(max = 100) String name, @Pattern(regexp = RAUMART) String raumart) {
    }

    public record UnterrichtDto(@NotNull Long id, @NotNull Long klasseId, @NotNull Long fachId,
            @NotNull Long lehrkraftId, @Min(1) @Max(40) int wochenstunden, @Pattern(regexp = RAUMART) String raumart) {

        /** Kurzform ohne Raumart, für Tests. */
        public UnterrichtDto(Long id, Long klasseId, Long fachId, Long lehrkraftId, int wochenstunden) {
            this(id, klasseId, fachId, lehrkraftId, wochenstunden, null);
        }
    }

    public record SperrzeitDto(@NotNull Long lehrkraftId, @NotNull Long zeitslotId) {
    }
}
