// Test de l'IA native
// Build: g++ -std=c++17 -o ai_test ai_test.cpp ai.cpp ops.cpp board.cpp
#include "ai.h"
#include <iostream>
#include <cassert>

int main() {
    Board b;
    b.seats.resize(2);
    b.seats[0].index = 0;
    b.seats[1].index = 1;
    b.activeSeat = 0;
    b.turn = 0;

    // N1 au tour 0 = Draw
    Ai n1(InfoLevel::N1_BoardOnly);
    Op a = n1.chooseAction(b);
    assert(a.kind == OpKind::Draw);

    // N1 au tour 1 = EndTurn
    b.turn = 1;
    a = n1.chooseAction(b);
    assert(a.kind == OpKind::EndTurn);

    // N3 au tour 0 = Attack
    Ai god(InfoLevel::N3_GodMode);
    b.turn = 0;
    a = god.chooseAction(b);
    assert(a.kind == OpKind::Attack);

    // Le niveau est conservé
    assert(n1.level() == InfoLevel::N1_BoardOnly);

    std::cout << "TOUS LES TESTS PASSENT" << std::endl;
    return 0;
}
