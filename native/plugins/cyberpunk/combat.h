// Combat Cyberpunk — miroir de AttackSteps + Fight + Block

#pragma once
#include "board.h"
#include "rng.h"

// Lance une attaque: assignez des attaquants, lance les dés, retourne le résultat
struct CombatResult {
    int attackerSeat = -1;
    int defenderSeat = -1;
    int attackValue = 0;
    int blockValue = 0;
    bool attackerWins = false;
};

// Résout un combat: attaque vs défense, le perdant perd ses unités engagées
CombatResult resolveCombat(Board& board, Rng& rng, int attackerSeat, int defenderSeat, int attackDice, int blockDice);
