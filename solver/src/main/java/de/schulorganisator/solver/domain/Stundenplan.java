package de.schulorganisator.solver.domain;

import java.util.List;

import ai.timefold.solver.core.api.domain.solution.PlanningEntityCollectionProperty;
import ai.timefold.solver.core.api.domain.solution.PlanningScore;
import ai.timefold.solver.core.api.domain.solution.PlanningSolution;
import ai.timefold.solver.core.api.domain.solution.ProblemFactCollectionProperty;
import ai.timefold.solver.core.api.domain.valuerange.ValueRangeProvider;
import ai.timefold.solver.core.api.score.HardSoftScore;

@PlanningSolution
public class Stundenplan {

    @ProblemFactCollectionProperty
    @ValueRangeProvider
    private List<Zeitslot> zeitslots;

    @ProblemFactCollectionProperty
    @ValueRangeProvider
    private List<Raum> raeume;

    @PlanningEntityCollectionProperty
    private List<Lektion> lektionen;

    @PlanningScore
    private HardSoftScore score;

    public Stundenplan() {
    }

    public Stundenplan(List<Zeitslot> zeitslots, List<Raum> raeume, List<Lektion> lektionen) {
        this.zeitslots = zeitslots;
        this.raeume = raeume;
        this.lektionen = lektionen;
    }

    public List<Zeitslot> getZeitslots() {
        return zeitslots;
    }

    public List<Raum> getRaeume() {
        return raeume;
    }

    public List<Lektion> getLektionen() {
        return lektionen;
    }

    public HardSoftScore getScore() {
        return score;
    }

    public void setScore(HardSoftScore score) {
        this.score = score;
    }
}
