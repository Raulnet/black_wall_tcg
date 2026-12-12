// Test du combat et du paiement
// Build: g++ -std=c++17 -I../../core -o combat_test combat_test.cpp combat.cpp payment.cpp board.cpp rng.cpp
#include "combat.h"
#include "payment.h"
#include <iostream>
#include <cassert>

int main() {
    Board b;
    b.seats.resize(2);
    b.seats[0].index = 0; b.seats[0].gigs = 3;
    b.seats[1].index = 1; b.seats[1].gigs = 2;

    // Ajoute des cartes en main pour payer
    for (int i = 0; i < 5; i++) b.seats[0].cards.push_back({"c" + std::to_string(i), "card", 1, "hand"});

    // Paiement: 2€
    assert(payCost(b, 0, 2));
    int inHand = 0;
    for (auto& c : b.seats[0].cards) if (c.zone == "hand") inHand++;
    assert(inHand == 3);

    // Paiement impossible (pas assez)
    assert(!payCost(b, 0, 10));

    // Combat
    Rng rng(42, "combat");
    CombatResult r = resolveCombat(b, rng, 0, 1, 2, 1);
    assert(r.attackValue >= 2 && r.attackValue <= 12);
    assert(r.blockValue >= 1 && r.blockValue <= 6);

    std::cout << "TOUS LES TESTS PASSENT" << std::endl;
    return 0;
}
