// IA native Cyberpunk — politique de décision côté C++.
// Plusieurs niveaux d'information (task 2.9/2.10).

#pragma once
#include "board.h"
#include "ops.h"

enum class InfoLevel {
    N1_BoardOnly,       // voit seulement le board public
    N1_5_MemoryLimited, // + compte cartes, N dernières du trash
    N2_Decklist,        // + decklist adverse
    N3_GodMode          // voit tout (mains, pioches)
};

class Ai {
public:
    explicit Ai(InfoLevel level = InfoLevel::N1_BoardOnly);

    // Choisit la prochaine action à jouer pour le siège actif
    Op chooseAction(const Board& board);

    InfoLevel level() const { return level_; }

private:
    InfoLevel level_;
};
