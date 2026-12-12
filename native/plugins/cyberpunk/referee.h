// Referee natif Cyberpunk — miroir de Game/Engine/Referee.php
// Boucle principale: setup → tours (start/main/end) → résultat.

#pragma once
#include "board.h"
#include "rng.h"
#include "../../core/game_plugin.h"

enum class Phase { Start, Main, End };

// Joue une partie complète avec les vraies phases du tour
SimResult runGame(Board& board, Rng& rng);
