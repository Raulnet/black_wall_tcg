#include "referee.h"
#include "ai.h"
#include "ops.h"

// Boucle de partie avec les 3 phases du tour (start/main/end)
// V5.1: structure fidèle au Referee PHP, effets en stub
SimResult runGame(Board& board, Rng& rng) {
    Ai ai(InfoLevel::N1_BoardOnly);
    int steps = 0;
    const int maxSteps = 10000;

    // Setup: tirage du first player
    board.firstPlayer = static_cast<int>(rng.nextInt(2));
    board.activeSeat = board.firstPlayer;

    while (!board.finished && steps < maxSteps) {
        // Chaque tour a 3 phases: start, main, end
        for (int phase = 0; phase < 3 && !board.finished; phase++) {
            Op op = ai.chooseAction(board);
            applyOp(board, op);
            steps++;

            // Fin de partie V5 stub: 20 tours OU plus de cartes
            if (board.turn >= 20) {
                board.finished = true;
                board.winner = board.activeSeat;
            }
        }
        board.turn++;
        board.activeSeat = (board.activeSeat + 1) % 2;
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
