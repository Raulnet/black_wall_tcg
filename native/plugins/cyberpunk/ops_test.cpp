// Test de l'interpréteur d'ops
// Build: g++ -std=c++17 -o ops_test ops_test.cpp ops.cpp board.cpp
#include "ops.h"
#include <iostream>
#include <cassert>

int main() {
    Board b;
    b.activeSeat = 0;
    b.turn = 1;
    b.seats.resize(2);  // deux sièges
    b.seats[0].index = 0;
    b.seats[1].index = 1;

    // Test end_turn: incrémente le tour, change le siège actif
    Op endTurn = Op::fromJson(R"({"op":"end_turn"})");
    assert(endTurn.kind == OpKind::EndTurn);
    assert(applyOp(b, endTurn));
    assert(b.turn == 2);
    assert(b.activeSeat == 1);

    // Test draw: op reconnue
    Op draw = Op::fromJson(R"({"op":"draw","count":2})");
    assert(draw.kind == OpKind::Draw);
    assert(draw.count == 2);
    assert(applyOp(b, draw));

    // Test op inconnue
    Op unknown = Op::fromJson(R"({"op":"bidule"})");
    assert(unknown.kind == OpKind::Unknown);
    assert(!applyOp(b, unknown));

    std::cout << "TOUS LES TESTS PASSENT" << std::endl;
    return 0;
}
