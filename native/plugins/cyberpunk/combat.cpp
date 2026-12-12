#include "combat.h"

CombatResult resolveCombat(Board& board, Rng& rng, int attackerSeat, int defenderSeat, int attackDice, int blockDice) {
    CombatResult r{};
    r.attackerSeat = attackerSeat;
    r.defenderSeat = defenderSeat;

    // Lance les dés d'attaque (d6 par défaut)
    for (int i = 0; i < attackDice; i++) {
        r.attackValue += 1 + static_cast<int>(rng.nextInt(6));
    }
    // Lance les dés de défense
    for (int i = 0; i < blockDice; i++) {
        r.blockValue += 1 + static_cast<int>(rng.nextInt(6));
    }

    r.attackerWins = r.attackValue >= r.blockValue;

    // Le perdant perd ses unités engagées (V6.3 stub: compte de Gig)
    int loserSeat = r.attackerWins ? defenderSeat : attackerSeat;
    if (loserSeat >= 0 && loserSeat < (int)board.seats.size()) {
        board.seats[loserSeat].gigs = board.seats[loserSeat].gigs > 0 ? board.seats[loserSeat].gigs - 1 : 0;
    }
    return r;
}
