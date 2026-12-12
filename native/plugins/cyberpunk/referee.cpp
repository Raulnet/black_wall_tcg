#include "referee.h"
#include "ai.h"
#include "ops.h"
#include "win_condition.h"
#include "effect_engine.h"
#include "turn_steps.h"

// Ordre des étapes d'un tour (miroir de TurnSteps.php)
static const TurnStep TURN_ORDER[] = {
    TurnStep::CheckSevenGigs,
    TurnStep::StartOfTurnEffects,
    TurnStep::Ready,
    TurnStep::Draw,
    TurnStep::OpenMainPhase,
    TurnStep::EndOfTurnTriggers,
    TurnStep::EndOfTurnEffects,
    TurnStep::LoseLag,
    TurnStep::ResetTurnActions,
    TurnStep::BeginOvertime,
    TurnStep::BeginTurn,
};
static const int TURN_ORDER_SIZE = sizeof(TURN_ORDER) / sizeof(TURN_ORDER[0]);

// Boucle de partie avec les 3 phases du tour (start/main/end)
// V5.1: structure fidèle au Referee PHP, effets en stub
SimResult runGame(Board& board, Rng& rng) {
    Ai ai(InfoLevel::N1_BoardOnly);
    EffectEngine effects;  // V5.3: chargée depuis les ops quand présentes
    int steps = 0;
    const int maxSteps = 10000;

    // Setup: tirage du first player
    board.firstPlayer = static_cast<int>(rng.nextInt(2));
    board.activeSeat = board.firstPlayer;

    while (!board.finished && steps < maxSteps) {
        // V6.1: déroule les étapes du tour dans l'ordre du TurnSteps PHP
        for (int i = 0; i < TURN_ORDER_SIZE && !board.finished; i++) {
            runStep(board, rng, TURN_ORDER[i]);
            steps++;

            // L'IA joue une action pendant la MainPhase
            if (TURN_ORDER[i] == TurnStep::OpenMainPhase && !board.finished) {
                Op op = ai.chooseAction(board);
                applyOp(board, op);
                std::string event = (op.kind == OpKind::Steal) ? "steal"
                                  : (op.kind == OpKind::Play) ? "play"
                                  : (op.kind == OpKind::Attack) ? "attack" : "";
                if (!event.empty()) {
                    effects.pend(event, board.activeSeat, "", 0, "");
                    while (effects.next(board)) {}
                }
            }

            // Plafond de sécurité
            if (board.turn >= 200) {
                board.finished = true;
                board.winner = -1;
            }
        }
    }

    if (!board.finished) {
        board.finished = true;
        board.winner = -1;
    }

    SimResult r{};
    r.winner_index = board.winner;
    r.turns = board.turn;
    r.steps = steps;
    r.finished = board.finished;
    return r;
}
