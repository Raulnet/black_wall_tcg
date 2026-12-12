// Paiement des coûts Cyberpunk — miroir de Game/Turn/Pay.php

#pragma once
#include "board.h"

// Dépense `cost` Eddies (cartes vendues) du siège. Retourne true si payé.
bool payCost(Board& board, int seat, int cost);

// Vend une carte de la main pour 1€ (SellForTurn)
bool sellForTurn(Board& board, int seat, const std::string& cardId);
