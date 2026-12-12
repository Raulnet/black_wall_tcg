// Boucle de simulation Cyberpunk native.
// IA choisit → interpréteur applique → tour suivant → jusqu'à victoire.

#pragma once
#include "board.h"
#include "ai.h"
#include "rng.h"
#include "../../core/game_plugin.h"  // pour SimResult

struct SimConfig {
    int maxTurns = 100;          // plafond anti-boucle infinie
    int maxSteps = 10000;        // plafond de pas
    InfoLevel infoLevel = InfoLevel::N1_BoardOnly;
};

// Joue une partie complète et retourne le résultat
SimResult runSimulation(const std::string& stateJson, uint64_t seed, const SimConfig& config = {});
