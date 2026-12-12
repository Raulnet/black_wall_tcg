#include "payment.h"

bool payCost(Board& board, int seat, int cost) {
    if (seat < 0 || seat >= (int)board.seats.size()) return false;
    Seat& s = board.seats[seat];
    // V6.3 stub: chaque siège a des "eddies" implicites = cartes en main
    // On dépense depuis la hand (1 carte = 1€)
    int available = 0;
    for (auto& c : s.cards) {
        if (c.zone == "hand") available++;
    }
    if (available < cost) return false;
    // Dépense: retire `cost` cartes de la main vers la trash
    int paid = 0;
    for (auto it = s.cards.begin(); it != s.cards.end() && paid < cost; ) {
        if (it->zone == "hand") {
            it->zone = "trash";
            paid++;
        } else {
            ++it;
        }
    }
    return paid == cost;
}

bool sellForTurn(Board& board, int seat, const std::string& cardId) {
    if (seat < 0 || seat >= (int)board.seats.size()) return false;
    for (auto& c : board.seats[seat].cards) {
        if (c.id == cardId && c.zone == "hand") {
            c.zone = "eddies"; // vendue = 1€
            return true;
        }
    }
    return false;
}
