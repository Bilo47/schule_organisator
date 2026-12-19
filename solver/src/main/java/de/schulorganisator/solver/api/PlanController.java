package de.schulorganisator.solver.api;

import org.springframework.beans.factory.annotation.Value;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PostMapping;
import org.springframework.web.bind.annotation.RequestBody;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RestController;

import jakarta.validation.Valid;

@RestController
@RequestMapping("/api")
public class PlanController {

    private final PlanService planService;
    private final String version;

    public PlanController(PlanService planService, @Value("${app.version:dev}") String version) {
        this.planService = planService;
        this.version = version;
    }

    @GetMapping("/status")
    public Status status() {
        return new Status("ok", version);
    }

    /** Rechnet einen Plan. Die Antwort kommt erst, wenn die Rechnung fertig ist (bis zum Zeitlimit). */
    @PostMapping("/plan")
    public PlanErgebnis plan(@Valid @RequestBody PlanAnfrage anfrage) {
        return planService.berechne(anfrage);
    }

    public record Status(String status, String version) {
    }
}
