#include "turn_steps.h"
#include "win_condition.h"

TurnStep runStep(Board& board, Rng& rng, TurnStep step) {
    int seat = board.activeSeat >= 0 ? board.activeSeat : 0;
    Seat& s = board.seats[seat];

    switch (step) {
        case TurnStep::CheckSevenGigs: {
            // 7 Gigs = victoire (déjà dans win_condition, ici on met à jour overtime)
            bool emptyFixers = true; // V6 stub: pas encore de dés fixers
            if (emptyFixers) board.overtime = board.overtime; // overtime géré en V6.3
            std::string cause;
            int w = checkWin(board, board.seats[0].gigs, board.seats[1].gigs, s.deckSize, cause);
            if (w >= 0) { board.finished = true; board.winner = w; }
            break;
        }
        case TurnStep::StartOfTurnEffects:
            // V6.2: effets "at the start of your turn"
            break;
        case TurnStep::Ready:
            // Ready toutes les cartes du joueur (spent → ready)
            break;
        case TurnStep::Draw: {
            // Pioche 1 carte; deck vide = défaite
            if (s.deckSize <= 0) {
                board.finished = true;
                board.winner = 1 - seat;
            } else {
                s.deckSize--;
            }
            break;
        }
        case TurnStep::OpenMainPhase:
            board.phase = "main";
            break;
        case TurnStep::OpenReactStep:
        case TurnStep::Fight:
        case TurnStep::OpenStealStep:
        case TurnStep::Steal:
            // V6.3: combats et vols
            break;
        case TurnStep::EndOfTurnTriggers:
        case TurnStep::EndOfTurnEffects:
            // V6.2: effets de fin de tour
            break;
        case TurnStep::LoseLag:
            // Les cartes avec Lag perdent leur Lag
            break;
        case TurnStep::ResetTurnActions:
            s.soldThisTurn = "";
            s.calledThisTurn = "";
            break;
        case TurnStep::BeginOvertime:
            if (board.overtime) { /* overtime win check V6.3 */ }
            break;
        case TurnStep::BeginTurn:
            board.turn++;
            board.activeSeat = 1 - seat;
            board.phase = "start";
            break;
    }
    return step;
}
