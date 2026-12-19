package de.schulorganisator.solver;

import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.get;
import static org.springframework.test.web.servlet.request.MockMvcRequestBuilders.post;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.jsonPath;
import static org.springframework.test.web.servlet.result.MockMvcResultMatchers.status;

import org.junit.jupiter.api.Test;
import org.springframework.beans.factory.annotation.Autowired;
import org.springframework.boot.webmvc.test.autoconfigure.WebMvcTest;
import org.springframework.context.annotation.Import;
import org.springframework.http.MediaType;
import org.springframework.test.web.servlet.MockMvc;

import de.schulorganisator.solver.api.PlanController;
import de.schulorganisator.solver.api.PlanService;

@WebMvcTest(PlanController.class)
@Import(PlanService.class)
class PlanControllerTest {

    @Autowired
    private MockMvc mockMvc;

    @Test
    void meldetOk() throws Exception {
        mockMvc.perform(get("/api/status"))
            .andExpect(status().isOk())
            .andExpect(jsonPath("$.status").value("ok"));
    }

    @Test
    void lehntUnvollstaendigeAnfrageAb() throws Exception {
        mockMvc.perform(post("/api/plan").contentType(MediaType.APPLICATION_JSON).content("{\"zeitslots\":[]}"))
            .andExpect(status().isBadRequest());
    }

    @Test
    void rechnetEinenPlan() throws Exception {
        String json = """
            {"zeitslots":[{"id":1,"tag":1,"stunde":1},{"id":2,"tag":1,"stunde":2}],
             "raeume":[{"id":1,"name":"A101"}],
             "unterrichte":[{"id":5,"klasseId":1,"fachId":1,"lehrkraftId":1,"wochenstunden":2}],
             "sekundenLimit":1}
            """;
        mockMvc.perform(post("/api/plan").contentType(MediaType.APPLICATION_JSON).content(json))
            .andExpect(status().isOk())
            .andExpect(jsonPath("$.machbar").value(true))
            .andExpect(jsonPath("$.zuordnungen.length()").value(2));
    }
}
