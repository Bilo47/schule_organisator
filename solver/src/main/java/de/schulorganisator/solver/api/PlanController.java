package de.schulorganisator.solver.api;

import java.util.Map;

import org.springframework.beans.factory.annotation.Value;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.ExceptionHandler;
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

    @ExceptionHandler(PlanService.AusgelastetException.class)
    ResponseEntity<Map<String, String>> ausgelastet(PlanService.AusgelastetException e) {
        return ResponseEntity.status(HttpStatus.SERVICE_UNAVAILABLE).header("Retry-After", "30")
            .body(Map.of("fehler", e.getMessage()));
    }

    @ExceptionHandler(PlanService.UngueltigeAnfrageException.class)
    ResponseEntity<Map<String, String>> ungueltig(PlanService.UngueltigeAnfrageException e) {
        return ResponseEntity.badRequest().body(Map.of("fehler", e.getMessage()));
    }

    public record Status(String status, String version) {
    }
}
