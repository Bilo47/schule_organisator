package de.schulorganisator.solver;

import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.get;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.post;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.jsonPath;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.status;

import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.context.properties.EnableConfigurationProperties;
import org.springframework.boot.webmvc.test.autoconfigure.WebMvcTest;
import org.springframework.context.annotation.Import;
import org.springframework.http.MediaType;
import org.springframework.test.context.TestPropertySource;
import org.springframework.test.web.servlet.MockMvc;

import de.schulorganisator.solver.api.PlanController;
import de.schulorganisator.solver.api.PlanService;
import de.schulorganisator.solver.config.SolverEinstellungen;
import de.schulorganisator.solver.config.TokenFilter;

@WebMvcTest(PlanController.class)
@Import({PlanService.class, TokenFilter.class})
@EnableConfigurationProperties(SolverEinstellungen.class)
@TestPropertySource(properties = "solver.token=" + TestEinstellungen.TOKEN)
class PlanControllerTest {

    private static final String PLAN = """
        {"zeitslots":[{"id":1,"tag":1,"stunde":1},{"id":2,"tag":1,"stunde":2}],
         "raeume":[{"id":1,"name":"A101","raumart":"normal"}],
         "unterrichte":[{"id":5,"klasseId":1,"fachId":1,"lehrkraftId":1,"wochenstunden":2,"raumart":"normal"}],
         "sekundenLimit":1}
        """;

    @Autowired
    private MockMvc mockMvc;

    @Test
    void statusIstOhneTokenErreichbar() throws Exception {
        mockMvc.perform(get("/api/status"))
            .andExpect(status().isOk())
            .andExpect(jsonPath("$.status").value("ok"));
    }

    @Test
    void ohneOderMitFalschemTokenKeinPlan() throws Exception {
        mockMvc.perform(post("/api/plan").contentType(MediaType.APPLICATION_JSON).content(PLAN))
            .andExpect(status().isUnauthorized());
        mockMvc.perform(post("/api/plan").header("Authorization", "Bearer falsch")
                .contentType(MediaType.APPLICATION_JSON).content(PLAN))
            .andExpect(status().isUnauthorized());
    }

    @Test
    void lehntUnvollstaendigeAnfrageAb() throws Exception {
        mockMvc.perform(post("/api/plan").header("Authorization", "Bearer " + TestEinstellungen.TOKEN)
                .contentType(MediaType.APPLICATION_JSON).content("{\"zeitslots\":[]}"))
            .andExpect(status().isBadRequest());
    }

    @Test
    void rechnetEinenPlan() throws Exception {
        mockMvc.perform(post("/api/plan").header("Authorization", "Bearer " + TestEinstellungen.TOKEN)
                .contentType(MediaType.APPLICATION_JSON).content(PLAN))
            .andExpect(status().isOk())
            .andExpect(jsonPath("$.machbar").value(true))
            .andExpect(jsonPath("$.nichtVerplant").value(0))
            .andExpect(jsonPath("$.zuordnungen.length()").value(2));
    }
}
