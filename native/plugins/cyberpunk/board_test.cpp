// Test du Board: round-trip JSON
// Build: g++ -std=c++17 -o board_test board_test.cpp board.cpp
#include "board.h"
#include <iostream>
#include <cassert>

int main() {
    std::string json = R"({"seed":42,"turn":3,"firstPlayer":0,"activeSeat":1,"phase":"main","overtime":false,"finished":false})";
    Board b = Board::fromJson(json);
    assert(b.seed == 42);
    assert(b.turn == 3);
    assert(b.firstPlayer == 0);
    assert(b.activeSeat == 1);
    assert(b.phase == "main");
    assert(!b.overtime);
    assert(!b.finished);

    std::string out = b.toJson();
    std::cout << "toJson: " << out << std::endl;
    assert(out.find("\"seed\":42") != std::string::npos);
    assert(out.find("\"turn\":3") != std::string::npos);

    std::cout << "TOUS LES TESTS PASSENT" << std::endl;
    return 0;
}
