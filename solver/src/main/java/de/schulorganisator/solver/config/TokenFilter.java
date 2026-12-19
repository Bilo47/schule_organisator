package de.schulorganisator.solver.config;

import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;

import org.springframework.http.HttpStatus;
import org.springframework.http.MediaType;
import org.springframework.stereotype.Component;
import org.springframework.web.filter.OncePerRequestFilter;

import jakarta.servlet.FilterChain;
import jakarta.servlet.ServletException;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;

/**
 * Nur die Laravel-App darf Pläne rechnen lassen (#74): sie schickt "Authorization: Bearer &lt;SOLVER_TOKEN&gt;".
 * Ist kein Token eingestellt, wird jede Planberechnung abgelehnt. Außerdem werden zu große Anfragen abgewiesen.
 */
@Component
public class TokenFilter extends OncePerRequestFilter {

    private final SolverEinstellungen einstellungen;

    public TokenFilter(SolverEinstellungen einstellungen) {
        this.einstellungen = einstellungen;
    }

    @Override
    protected boolean shouldNotFilter(HttpServletRequest request) {
        return !request.getRequestURI().startsWith("/api/plan");
    }

    @Override
    protected void doFilterInternal(HttpServletRequest request, HttpServletResponse response, FilterChain chain)
            throws ServletException, IOException {
        if (!tokenStimmt(request.getHeader("Authorization"))) {
            antworte(response, HttpStatus.UNAUTHORIZED, "Kein gueltiges Token.");
            return;
        }
        long laenge = request.getContentLengthLong();
        if (laenge < 0 || laenge > einstellungen.maxAnfrageBytes()) {
            antworte(response, laenge < 0 ? HttpStatus.LENGTH_REQUIRED : HttpStatus.CONTENT_TOO_LARGE,
                "Anfrage fehlt oder ist zu gross.");
            return;
        }
        chain.doFilter(request, response);
    }

    private boolean tokenStimmt(String header) {
        String erwartet = einstellungen.token();
        if (erwartet == null || erwartet.isBlank() || header == null || !header.startsWith("Bearer ")) {
            return false;
        }
        // Vergleich in konstanter Zeit, damit sich das Token nicht Zeichen für Zeichen erraten lässt.
        return MessageDigest.isEqual(erwartet.getBytes(StandardCharsets.UTF_8),
            header.substring(7).getBytes(StandardCharsets.UTF_8));
    }

    private static void antworte(HttpServletResponse response, HttpStatus status, String meldung) throws IOException {
        response.setStatus(status.value());
        response.setContentType(MediaType.APPLICATION_JSON_VALUE);
        response.getWriter().write("{\"fehler\":\"" + meldung + "\"}");
    }
}
