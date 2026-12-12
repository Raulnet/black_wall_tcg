// Test de la boucle de simulation
// Build: g++ -std=c++17 -o simulator_test simulator_test.cpp simulator.cpp ai.cpp ops.cpp board.cpp rng.cpp
#include "simulator.h"
#include <iostream>
#include <cassert>

int main() {
    // Partie complète avec seed=42 (état initial avec 2 sièges)
    std::string init = R"({"seed":42,"turn":0,"activeSeat":0,"seats":[{},{}]})";
    SimResult r = runSimulation(init, 42);
    assert(r.finished);
    assert(r.turns > 0);
    assert(r.steps > 0);
    std::cout << "seed=42: winner=" << r.winner_index << " turns=" << r.turns << " steps=" << r.steps << std::endl;

    // Déterminisme: même seed = même résultat
    SimResult r2 = runSimulation(init, 42);
    assert(r.winner_index == r2.winner_index);
    assert(r.turns == r2.turns);
    assert(r.steps == r2.steps);
    std::cout << "OK: déterministe" << std::endl;

    // Seed différent = potentiellement différent
    SimResult r3 = runSimulation(init, 7);
    std::cout << "seed=7: winner=" << r3.winner_index << " turns=" << r3.turns << std::endl;

    std::cout << "TOUS LES TESTS PASSENT" << std::endl;
    return 0;
}
