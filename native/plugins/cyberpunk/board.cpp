#include "board.h"
#include <sstream>

// ─── JSON minimal (extracteurs) ───
static int jsonInt(const std::string& json, const std::string& key, int def = 0) {
    auto pos = json.find("\"" + key + "\"");
    if (pos == std::string::npos) return def;
    pos = json.find(':', pos);
    if (pos == std::string::npos) return def;
    try { return std::stoi(json.substr(pos + 1)); } catch (...) { return def; }
}

static std::string jsonStr(const std::string& json, const std::string& key) {
    auto pos = json.find("\"" + key + "\"");
    if (pos == std::string::npos) return "";
    pos = json.find(':', pos);
    pos = json.find('"', pos + 1);
    if (pos == std::string::npos) return "";
    auto end = json.find('"', pos + 1);
    return json.substr(pos + 1, end - pos - 1);
}

Board Board::fromJson(const std::string& json) {
    Board b;
    b.seed = jsonInt(json, "seed", 0);
    b.turn = jsonInt(json, "turn", 0);
    b.firstPlayer = jsonInt(json, "firstPlayer", -1);
    b.activeSeat = jsonInt(json, "activeSeat", -1);
    b.phase = jsonStr(json, "phase");
    b.overtime = json.find("\"overtime\":true") != std::string::npos;
    b.finished = json.find("\"finished\":true") != std::string::npos
                 || jsonStr(json, "result") != "";
    // Sièges présents dans le JSON → on crée les sièges (même vides)
    if (json.find("\"seats\":[") != std::string::npos) {
        b.seats.resize(2);
        b.seats[0].index = 0;
        b.seats[1].index = 1;
    }
    return b;
}

std::string Board::toJson() const {
    std::ostringstream oss;
    oss << "{\"seed\":" << seed
        << ",\"turn\":" << turn
        << ",\"firstPlayer\":" << firstPlayer
        << ",\"activeSeat\":" << activeSeat
        << ",\"phase\":\"" << phase << "\""
        << ",\"overtime\":" << (overtime ? "true" : "false")
        << ",\"finished\":" << (finished ? "true" : "false")
        << ",\"winner\":" << winner
        << ",\"seats\":[" << seats.size() << "]}";
    return oss.str();
}
