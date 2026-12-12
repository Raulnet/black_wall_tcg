#include "cyberpunk_plugin.h"
#include "simulator.h"
#include "../../core/registry.h"

SimResult CyberpunkPlugin::simulate(const std::string& stateJson, uint64_t seed) {
    return runSimulation(stateJson, seed);
}

REGISTER_NATIVE_PLUGIN(CyberpunkPlugin)
