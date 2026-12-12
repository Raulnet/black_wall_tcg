#include "simulator.h"
#include "ops.h"

SimResult runSimulation(const std::string& stateJson, uint64_t seed, const SimConfig& config) {
    Board board = Board::fromJson(stateJson);
    board.seed = static_cast<int>(seed);
    Rng rng(seed, "simulate");
    Ai ai(config.infoLevel);

    int steps = 0;
    while (!board.finished && board.turn < config.maxTurns && steps < config.maxSteps) {
        Op op = ai.chooseAction(board);
        bool ok = applyOp(board, op);
        if (!ok) {
            // Op invalide = fin de partie (pas de coup légal)
            board.finished = true;
            break;
        }
        steps++;

        // Condition de victoire V1 (stub): tour 20 = victoire du siège actif
        // V2.5+: vraie condition selon les règles Cyberpunk
        if (board.turn >= 20) {
            board.finished = true;
            board.winner = board.activeSeat;
        }
    }

    // Plafond atteint = partie terminée (pas de gagnant)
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
