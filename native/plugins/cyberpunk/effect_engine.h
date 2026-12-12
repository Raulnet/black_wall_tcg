// EffectEngine natif Cyberpunk — miroir de Game/Effect/EffectEngine.php (V6.2)
// pend/heard/moment/activate/next: cycle de vie complet d'un effet.

#pragma once
#include "board.h"
#include "ops.h"
#include <vector>
#include <string>

enum class EffectTiming { When, AtStartOfTurn, AtEndOfTurn, Activated };

struct PendingEffect {
    std::string card;
    int line = 0;
    EffectTiming timing;
    std::string event;      // pour When: l'événement déclencheur
    Op action;              // l'action à exécuter
    std::string rule;
    int seat = -1;
};

class EffectEngine {
public:
    // Charge les effets compilés depuis le JSON CardAst (task 2.3)
    void loadFromJson(const std::string& opsJson);

    // Enregistre un effet déclenché (pend)
    void pend(const std::string& event, int seat, const std::string& card, int line, const std::string& rule);

    // Détecte si un événement a déclenché des effets (heard)
    std::vector<PendingEffect> heard(const std::string& event);

    // Effets à un moment précis (moment: start/end of turn)
    std::vector<PendingEffect> moment(EffectTiming timing, int seat);

    // Exécute le prochain effet en attente sur le board (next)
    bool next(Board& board);

    int pendingCount() const { return (int)pending_.size(); }
    int totalTriggered() const { return totalTriggered_; }

private:
    std::vector<PendingEffect> effects_;    // définitions chargées
    std::vector<PendingEffect> pending_;    // file d'attente
    int totalTriggered_ = 0;
};
