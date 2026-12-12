// Étapes du tour Cyberpunk — miroir de Game/Turn/TurnStep.php + StartPhaseSteps/MainPhase/EndOfTurnSteps

#pragma once
#include "board.h"
#include "rng.h"

enum class TurnStep {
    CheckSevenGigs,
    StartOfTurnEffects,
    Ready,
    Draw,
    OpenMainPhase,
    OpenReactStep,
    Fight,
    OpenStealStep,
    Steal,
    EndOfTurnTriggers,
    EndOfTurnEffects,
    LoseLag,
    ResetTurnActions,
    BeginOvertime,
    BeginTurn
};

// Exécute UNE étape du tour sur le board. Retourne l'étape effectuée.
// La boucle appelante (referee) enchaîne jusqu'à BeginTurn.
TurnStep runStep(Board& board, Rng& rng, TurnStep step);
