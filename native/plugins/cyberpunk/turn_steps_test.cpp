// Test des étapes du tour
// Build: g++ -std=c++17 -I../../core -o turn_test turn_steps_test.cpp turn_steps.cpp win_condition.cpp board.cpp rng.cpp
#include "turn_steps.h"
#include <iostream>
#include <cassert>

int main() {
    Board b;
    b.seats.resize(2);
    b.seats[0].index = 0; b.seats[0].deckSize = 40;
    b.seats[1].index = 1; b.seats[1].deckSize = 40;
    b.activeSeat = 0;
    b.turn = 0;
    Rng rng(42, "test");

    // Draw: deckSize diminue
    runStep(b, rng, TurnStep::Draw);
    assert(b.seats[0].deckSize == 39);

    // Draw avec deck vide = défaite
    b.seats[0].deckSize = 0;
    runStep(b, rng, TurnStep::Draw);
    assert(b.finished);
    assert(b.winner == 1);

    // BeginTurn: tour suivant, siège suivant
    Board b2;
    b2.seats.resize(2);
    b2.seats[0].index = 0; b2.seats[1].index = 1;
    b2.activeSeat = 0; b2.turn = 3;
    runStep(b2, rng, TurnStep::BeginTurn);
    assert(b2.turn == 4);
    assert(b2.activeSeat == 1);

    // CheckSevenGigs avec 7 gigs = victoire
    Board b3;
    b3.seats.resize(2);
    b3.seats[0].index = 0; b3.seats[0].gigs = 7;
    b3.seats[1].index = 1; b3.seats[1].gigs = 2; b3.seats[1].deckSize = 40;
    b3.activeSeat = 0;
    runStep(b3, rng, TurnStep::CheckSevenGigs);
    assert(b3.finished);
    assert(b3.winner == 0);

    std::cout << "TOUS LES TESTS PASSENT" << std::endl;
    return 0;
}
