// Test de l'EffectEngine complet
// Build: g++ -std=c++17 -I../../core -o ee_test effect_engine_test.cpp effect_engine.cpp ops.cpp board.cpp
#include "effect_engine.h"
#include <iostream>
#include <cassert>

int main() {
    Board b;
    b.seats.resize(2);
    b.seats[0].index = 0; b.seats[1].index = 1;

    EffectEngine ee;
    ee.loadFromJson(R"([{"op":"trigger","card":"recruits","event":"steal","rule":"10.16"}])");

    // heard détecte l'événement
    auto h = ee.heard("steal");
    assert(h.size() == 1);
    assert(h[0].card == "recruits");

    // pend + next exécute l'effet
    ee.pend("steal", 0, "recruits", 0, "10.16");
    assert(ee.pendingCount() == 1);
    assert(ee.next(b));
    assert(b.seats[0].gigs == 1);
    assert(ee.pendingCount() == 0);
    assert(!ee.next(b)); // plus rien en attente

    // moment: start of turn
    auto m = ee.moment(EffectTiming::AtStartOfTurn, 0);
    assert(m.empty()); // pas d'effet start chargés

    std::cout << "TOUS LES TESTS PASSENT" << std::endl;
    return 0;
}
