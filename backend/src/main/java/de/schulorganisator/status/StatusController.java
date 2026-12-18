package de.schulorganisator.status;

import org.springframework.beans.factory.annotation.Value;
import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RestController;

/**
 * Einfacher Endpunkt, mit dem das Frontend prüft, ob das Backend erreichbar ist.
 */
@RestController
@RequestMapping("/api/status")
public class StatusController {

    private final String version;

    public StatusController(@Value("${app.version:dev}") String version) {
        this.version = version;
    }

    @GetMapping
    public StatusResponse status() {
        return new StatusResponse("ok", version);
    }

    public record StatusResponse(String status, String version) {
    }
}
