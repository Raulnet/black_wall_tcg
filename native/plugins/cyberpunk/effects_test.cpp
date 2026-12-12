// Test du moteur d'effets
// Build: g++ -std=c++17 -o effects_test effects_test.cpp effects.cpp ops.cpp board.cpp
#include "effects.h"
#include <iostream>
#include <cassert>

int main() {
    Board b;
    b.seats.resize(2);
    b.seats[0].index = 0;
    b.seats[1].index = 1;

    EffectEngine engine;
    engine.loadFromJson(R"([{"op":"trigger","card":"6th-street-recruits","event":"steal","rule":"10.16"}])");

    // Un événement "steal" déclenche l'effet: +1 Gig pour le siège 0
    engine.onEvent(b, "steal", 0);
    assert(b.seats[0].gigs == 1);
    assert(engine.triggerCount() == 1);

    // Un autre événement "steal"
    engine.onEvent(b, "steal", 0);
    assert(b.seats[0].gigs == 2);

    // Événement inconnu = pas de trigger
    engine.onEvent(b, "play", 0);
    assert(engine.triggerCount() == 2);

    std::cout << "TOUS LES TESTS PASSENT" << std::endl;
    return 0;
}
