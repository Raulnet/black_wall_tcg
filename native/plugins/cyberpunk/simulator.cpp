#include "simulator.h"
#include "referee.h"
#include "ops.h"

SimResult runSimulation(const std::string& stateJson, uint64_t seed, const SimConfig& config) {
    Board board = Board::fromJson(stateJson);
    board.seed = static_cast<int>(seed);
    Rng rng(seed, "simulate");
    return runGame(board, rng);
}
