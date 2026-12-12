// RNG déterministe pour le moteur natif Cyberpunk.
// Même graine = même séquence, identique côté PHP (test de parité 3.2).
//
// Algorithme : splitmix64 (simple, déterministe, bonne distribution pour un jeu de cartes).
// Le PHP dérive des flux par opération nommée : on accepte (seed, operation) et on
// hashe l'operation dans le seed pour obtenir un sous-flux indépendant.

#pragma once
#include <cstdint>
#include <string>

class Rng {
public:
    // Construit un RNG à partir d'une graine et d'un nom d'opération (sous-flux)
    explicit Rng(uint64_t seed, const std::string& operation = "");

    // Nombre aléatoire en [0, 1)
    double nextDouble();

    // Entier aléatoire en [0, n)
    uint64_t nextInt(uint64_t n);

    // Bool aléatoire (p = probabilité de true)
    bool nextBool(double p);

    // Prochain uint64 brut (public pour les tests de parité)
    uint64_t nextRaw() { return next(); }

private:
    uint64_t state_;
    uint64_t next();
};
