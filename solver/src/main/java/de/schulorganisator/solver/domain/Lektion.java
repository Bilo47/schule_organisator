package de.schulorganisator.solver.domain;

import java.util.Set;

import ai.timefold.solver.core.api.domain.entity.PlanningEntity;
import ai.timefold.solver.core.api.domain.common.PlanningId;
import ai.timefold.solver.core.api.domain.variable.PlanningVariable;

/**
 * Eine einzelne Wochenstunde, die verplant werden muss. Ein Unterricht mit 3 Wochenstunden
 * wird zu 3 Lektionen. Der Solver setzt {@link #zeitslot} und {@link #raum}.
 */
@PlanningEntity
public class Lektion {

    @PlanningId
    private long id;
    private long unterrichtId;
    private long klasseId;
    private long lehrkraftId;
    private long fachId;
    /** Zeitslots, in denen die Lehrkraft nicht kann (Sperrzeiten). */
    private Set<Long> gesperrteZeitslots = Set.of();

    @PlanningVariable
    private Zeitslot zeitslot;
    @PlanningVariable
    private Raum raum;

    public Lektion() {
    }

    public Lektion(long id, long unterrichtId, long klasseId, long lehrkraftId, long fachId,
            Set<Long> gesperrteZeitslots) {
        this.id = id;
        this.unterrichtId = unterrichtId;
        this.klasseId = klasseId;
        this.lehrkraftId = lehrkraftId;
        this.fachId = fachId;
        this.gesperrteZeitslots = gesperrteZeitslots;
    }

    public boolean istGesperrt() {
        return zeitslot != null && gesperrteZeitslots.contains(zeitslot.id());
    }

    public long getId() {
        return id;
    }

    public long getUnterrichtId() {
        return unterrichtId;
    }

    public long getKlasseId() {
        return klasseId;
    }

    public long getLehrkraftId() {
        return lehrkraftId;
    }

    public long getFachId() {
        return fachId;
    }

    public Zeitslot getZeitslot() {
        return zeitslot;
    }

    public void setZeitslot(Zeitslot zeitslot) {
        this.zeitslot = zeitslot;
    }

    public Raum getRaum() {
        return raum;
    }

    public void setRaum(Raum raum) {
        this.raum = raum;
    }
}
