#include "rng.h"
#include <functional>

// splitmix64 : déterministe, rapide, bonne distribution
static uint64_t splitmix64(uint64_t& x) {
    uint64_t z = (x += 0x9E3779B97F4A7C15ULL);
    z = (z ^ (z >> 30)) * 0xBF58476D1CE4E5B9ULL;
    z = (z ^ (z >> 27)) * 0x94D049BB133111EBULL;
    return z ^ (z >> 31);
}

Rng::Rng(uint64_t seed, const std::string& operation) {
    // Dérive le sous-flux : hash(seed + operation) comme état initial
    uint64_t h = seed ^ 0x9E3779B97F4A7C15ULL;
    for (char c : operation) {
        h ^= static_cast<uint64_t>(c);
        h *= 0x100000001B3ULL; // FNV-1a
    }
    state_ = h;
    // Avance une fois pour éviter un état nul
    next();
}

uint64_t Rng::next() {
    return splitmix64(state_);
}

double Rng::nextDouble() {
    // 53 bits de précision comme PHP (mt_rand / random_int)
    return static_cast<double>(next() >> 11) * (1.0 / 9007199254740992.0);
}

uint64_t Rng::nextInt(uint64_t n) {
    if (n == 0) return 0;
    // Rejection sampling pour éviter le biais modulo
    uint64_t limit = UINT64_MAX - (UINT64_MAX % n);
    uint64_t r;
    do {
        r = next();
    } while (r >= limit);
    return r % n;
}

bool Rng::nextBool(double p) {
    return nextDouble() < p;
}
