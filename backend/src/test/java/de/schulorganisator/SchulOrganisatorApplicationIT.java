package de.schulorganisator;

import static org.assertj.core.api.Assertions.assertThat;

import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.test.context.SpringBootTest;
import org.springframework.boot.testcontainers.service.connection.ServiceConnection;
import org.springframework.jdbc.core.JdbcTemplate;
import org.testcontainers.junit.jupiter.Container;
import org.testcontainers.junit.jupiter.Testcontainers;
import org.testcontainers.postgresql.PostgreSQLContainer;

/**
 * Startet die ganze Anwendung gegen ein echtes PostgreSQL (Testcontainers)
 * und prüft, dass die Flyway-Migrationen laufen.
 * Wird übersprungen, wenn kein Docker verfügbar ist.
 */
@SpringBootTest
@Testcontainers(disabledWithoutDocker = true)
class SchulOrganisatorApplicationIT {

    @Container
    @ServiceConnection
    static PostgreSQLContainer postgres = new PostgreSQLContainer("postgres:17-alpine");

    @Autowired
    private JdbcTemplate jdbcTemplate;

    @Test
    void migrationenSindAngewendet() {
        Integer anzahl = jdbcTemplate.queryForObject(
                "SELECT count(*) FROM information_schema.tables WHERE table_name = 'schule'", Integer.class);
        assertThat(anzahl).isEqualTo(1);
    }
}
