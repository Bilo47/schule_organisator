package de.schulorganisator.solver;

import de.schulorganisator.solver.config.SolverEinstellungen;

final class TestEinstellungen {

    static final String TOKEN = "test-token";

    private TestEinstellungen() {
    }

    static SolverEinstellungen standard() {
        return new SolverEinstellungen(TOKEN, 2, 10, 20000, 3000, 100, 500, 5_000_000);
    }
}
