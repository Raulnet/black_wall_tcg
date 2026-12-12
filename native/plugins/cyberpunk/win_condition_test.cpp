// Test de la condition de victoire
// Build: g++ -std=c++17 -o win_test win_condition_test.cpp win_condition.cpp board.cpp
#include "win_condition.h"
#include <iostream>
#include <cassert>

int main() {
    Board b;
    b.seats.resize(2);
    b.seats[0].index = 0;
    b.seats[1].index = 1;
    b.activeSeat = 0;
    std::string cause;

    // 7 Gigs siège 0 = victoire siège 0
    assert(checkWin(b, 7, 3, 40, cause) == 0);
    assert(cause == "seven_gigs");

    // 7 Gigs siège 1 = victoire siège 1
    assert(checkWin(b, 2, 7, 40, cause) == 1);

    // Deck vide = défaite du siège actif
    b.activeSeat = 0;
    assert(checkWin(b, 2, 2, 0, cause) == 1);
    assert(cause == "empty_deck");

    // Rien = -1
    assert(checkWin(b, 2, 2, 40, cause) == -1);

    std::cout << "TOUS LES TESTS PASSENT" << std::endl;
    return 0;
}
