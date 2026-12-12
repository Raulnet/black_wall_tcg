#include "referee.h"
#include "ai.h"
#include "ops.h"
#include "win_condition.h"
#include "effects.h"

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
        // Chaque tour a 3 phases: start, main, end
        for (int phase = 0; phase < 3 && !board.finished; phase++) {
            Op op = ai.chooseAction(board);
            applyOp(board, op);
            steps++;

            // V5.3: les effets se déclenchent sur les événements du tour
            std::string event = (op.kind == OpKind::Steal) ? "steal"
                              : (op.kind == OpKind::Play) ? "play"
                              : (op.kind == OpKind::Attack) ? "attack" : "";
            if (!event.empty()) {
                effects.onEvent(board, event, board.activeSeat);
            }

            // Vraie condition de victoire (5.2): 7 Gigs ou deck vide
            std::string cause;
            int seat = board.activeSeat >= 0 ? board.activeSeat : 0;
            int deckSize = seat < (int)board.seats.size() ? board.seats[seat].deckSize : 40;
            int gigs0 = board.seats.size() > 0 ? board.seats[0].gigs : 0;
            int gigs1 = board.seats.size() > 1 ? board.seats[1].gigs : 0;
            int winner = checkWin(board, gigs0, gigs1, deckSize, cause);
            if (winner >= 0) {
                board.finished = true;
                board.winner = winner;
            }
            // Plafond de sécurité anti-boucle
            if (board.turn >= 200) {
                board.finished = true;
                board.winner = -1;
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
