// Board natif Cyberpunk — miroir de GameState PHP.
// Désérialisable depuis le JSON envoyé par le pont PHP.

#pragma once
#include <cstdint>
#include <string>
#include <vector>
#include <map>

struct Card {
    std::string id;
    std::string name;
    int cost = 0;
    // zone courante: deck, hand, trash, board, etc.
    std::string zone;
};

struct Die {
    std::string id;
    int value = 0;
    std::string zone;
};

struct Seat {
    int index = 0;
    std::vector<Card> cards;
    std::vector<Die> dice;
    int gigs = 0;        // nombre de dés Gig (victoire à 7)
    int deckSize = 40;   // taille du deck restant
    std::string soldThisTurn;
    std::string calledThisTurn;
};

struct Board {
    int seed = 0;
    int turn = 0;
    int firstPlayer = -1;
    int activeSeat = -1;
    std::string phase;
    std::vector<Seat> seats;
    bool overtime = false;
    int winner = -1;   // -1 = pas terminé
    bool finished = false;

    // Parse le JSON envoyé par PHP (état GameState::toArray())
    static Board fromJson(const std::string& json);

    // Sérialise en JSON (pour debug / comparaison de parité)
    std::string toJson() const;
};
