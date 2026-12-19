package de.schulorganisator.solver.config;

import org.springframework.boot.context.properties.ConfigurationProperties;

/**
 * Grenzen und Zugang des Solver-Dienstes (#74). Werte kommen aus application.yaml bzw. Umgebungsvariablen.
 *
 * @param token            gemeinsames Geheimnis mit der Laravel-App; ohne Token nimmt der Dienst keine Pläne an
 * @param maxParallel      wie viele Pläne gleichzeitig rechnen dürfen; weitere Anfragen bekommen 503
 * @param sekunden         Notbremse für die Rechenzeit eines Plans
 * @param maxSchritte      Schritte ohne Verbesserung, nach denen die Suche endet (zeitunabhängig, #77)
 * @param maxLektionen     höchstens so viele Wochenstunden pro Anfrage
 * @param maxZeitslots     höchstens so viele Zeitslots pro Anfrage
 * @param maxRaeume        höchstens so viele Räume pro Anfrage
 * @param maxAnfrageBytes  größte erlaubte Anfrage
 */
@ConfigurationProperties(prefix = "solver")
public record SolverEinstellungen(String token, int maxParallel, int sekunden, int maxSchritte,
        int maxLektionen, int maxZeitslots, int maxRaeume, long maxAnfrageBytes) {
}
