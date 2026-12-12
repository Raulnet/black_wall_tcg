#include "cyberpunk_plugin.h"
#include "../../core/registry.h"

// Stub V1 : simulation déterministe basée sur le seed
SimResult CyberpunkPlugin::simulate(const std::string& /*stateJson*/, uint64_t seed) {
    Rng rng(seed, "simulate");
    SimResult r{};
    r.winner_index = static_cast<int>(rng.nextInt(2));
    r.turns = 15 + static_cast<int>(rng.nextInt(20));
    r.steps = 1000 + static_cast<int>(rng.nextInt(2000));
    r.finished = true;
    return r;
}

REGISTER_NATIVE_PLUGIN(CyberpunkPlugin)
