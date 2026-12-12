// Test du RNG : même seed = même séquence
// Build: g++ -std=c++17 -o rng_test rng_test.cpp rng.cpp
// Run:   ./rng_test

#include "rng.h"
#include <iostream>
#include <cassert>

int main() {
    // Test 1: déterminisme — même seed, même séquence
    Rng a(42, "draw");
    Rng b(42, "draw");
    for (int i = 0; i < 100; i++) {
        assert(a.nextRaw() == b.nextRaw());
    }
    std::cout << "OK: même seed = même séquence" << std::endl;

    // Test 2: opérations différentes = séquences différentes
    Rng c(42, "draw");
    Rng d(42, "shuffle");
    bool differ = false;
    for (int i = 0; i < 10; i++) {
        if (c.nextRaw() != d.nextRaw()) { differ = true; break; }
    }
    assert(differ);
    std::cout << "OK: opérations différentes = séquences différentes" << std::endl;

    // Test 3: nextInt dans les bornes
    Rng e(1, "test");
    for (int i = 0; i < 1000; i++) {
        uint64_t v = e.nextInt(52);
        assert(v < 52);
    }
    std::cout << "OK: nextInt dans les bornes" << std::endl;

    // Test 4: nextDouble en [0,1)
    Rng f(7, "test");
    for (int i = 0; i < 1000; i++) {
        double v = f.nextDouble();
        assert(v >= 0.0 && v < 1.0);
    }
    std::cout << "OK: nextDouble en [0,1)" << std::endl;

    // Affiche les 5 premiers nextInt(52) pour seed=42, op="draw" (référence pour test PHP)
    Rng ref(42, "draw");
    std::cout << "ref seed=42 op=draw:";
    for (int i = 0; i < 5; i++) {
        std::cout << " " << ref.nextInt(52);
    }
    std::cout << std::endl;

    std::cout << "TOUS LES TESTS PASSENT" << std::endl;
    return 0;
}
