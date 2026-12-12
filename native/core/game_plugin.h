// Contrat d'un plugin natif : chaque jeu fournit son propre moteur + IA.
// Le Core ne connaît aucun jeu — il dispatche par la chaîne "game" reçue.

#pragma once
#include <string>
#include <cstdint>

// Résultat d'une simulation, identique pour tous les jeux
struct SimResult {
    int winner_index;
    int turns;
    int steps;
    bool finished;
};

// Contrat que chaque plugin natif implémente
class GamePlugin {
public:
    virtual ~GamePlugin() = default;

    // Nom du jeu géré ("cyberpunk", "riftbound", "onepiece")
    virtual std::string gameName() const = 0;

    // Simule une partie à partir de l'état JSON + seed
    virtual SimResult simulate(const std::string& stateJson, uint64_t seed) = 0;
};

// Fabrique enregistrée par chaque plugin (une par .cpp de plugin)
using PluginFactory = GamePlugin* (*)();
