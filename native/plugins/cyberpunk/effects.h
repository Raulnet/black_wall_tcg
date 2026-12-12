// Moteur d'effets natif Cyberpunk — applique les ops CardAst pendant la partie.
// Miroir de Game/Effect/EffectEngine.php (version V1: triggers simples).

#pragma once
#include "board.h"
#include "ops.h"
#include <vector>
#include <string>

struct CompiledEffect {
    std::string card;
    std::string event;   // "steal", "play", etc.
    Op action;           // l'action à exécuter quand le trigger est rencontré
    std::string rule;
};

class EffectEngine {
public:
    // Charge les effets compilés depuis le JSON (CardAst PHP sérialisé, task 2.3)
    void loadFromJson(const std::string& opsJson);

    // Vérifie si un événement déclenche des effets, et les applique
    void onEvent(Board& board, const std::string& event, int seat);

    int triggerCount() const { return triggersFired_; }

private:
    std::vector<CompiledEffect> effects_;
    int triggersFired_ = 0;
};
