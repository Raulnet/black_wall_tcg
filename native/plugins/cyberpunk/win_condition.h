// Condition de victoire Cyberpunk — miroir des règles PHP.
// 7 Gigs = victoire (StartPhaseSteps::WINNING_GIGS = 7)
// Deck vide au draw = défaite (GameEnd::EmptyDeck)

#pragma once
#include "board.h"

// Retourne le siège gagnant, ou -1 si personne / pas fini
// cause: "seven_gigs" | "empty_deck" | "overtime" | ""
int checkWin(const Board& board, int gigsSeat0, int gigsSeat1, int deckSizeSeat, std::string& cause);
