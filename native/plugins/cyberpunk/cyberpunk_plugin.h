// Plugin natif Cyberpunk TCG — moteur + IA spécifiques à ce jeu.
// Implémente le contrat GamePlugin du Core.

#pragma once
#include "../../core/game_plugin.h"
#include "rng.h"

class CyberpunkPlugin : public GamePlugin {
public:
    std::string gameName() const override { return "cyberpunk"; }
    SimResult simulate(const std::string& stateJson, uint64_t seed) override;
};
