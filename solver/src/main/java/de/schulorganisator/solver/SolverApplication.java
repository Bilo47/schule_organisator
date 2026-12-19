package de.schulorganisator.solver;

import org.springframework.boot.SpringApplication;
import org.springframework.boot.autoconfigure.SpringBootApplication;
import org.springframework.boot.context.properties.ConfigurationPropertiesScan;

/**
 * Eigenständiger Rechendienst für Stundenpläne. Kennt keine Nutzer, Schulen oder Datenbank:
 * Die Laravel-App schickt alle Daten als JSON und speichert das Ergebnis selbst.
 */
@SpringBootApplication
@ConfigurationPropertiesScan
public class SolverApplication {

    public static void main(String[] args) {
        SpringApplication.run(SolverApplication.class, args);
    }
}
