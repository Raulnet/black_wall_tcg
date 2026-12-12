#include "win_condition.h"

static const int WINNING_GIGS = 7;

int checkWin(const Board& board, int gigsSeat0, int gigsSeat1, int deckSizeSeat, std::string& cause) {
    // 7 Gigs = victoire immédiate (règle 1.13 / StartPhaseSteps)
    if (gigsSeat0 >= WINNING_GIGS) { cause = "seven_gigs"; return 0; }
    if (gigsSeat1 >= WINNING_GIGS) { cause = "seven_gigs"; return 1; }

    // Deck vide au moment de piocher = défaite (règle 1.17 / EmptyDeck)
    if (deckSizeSeat == 0) { cause = "empty_deck"; return 1 - board.activeSeat; }

    return -1; // pas de fin
}
