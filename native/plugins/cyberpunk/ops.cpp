#include "ops.h"
#include <algorithm>

static OpKind parseKind(const std::string& s) {
    if (s == "draw") return OpKind::Draw;
    if (s == "play") return OpKind::Play;
    if (s == "attack") return OpKind::Attack;
    if (s == "steal") return OpKind::Steal;
    if (s == "increase") return OpKind::Increase;
    if (s == "decrease") return OpKind::Decrease;
    if (s == "end_turn") return OpKind::EndTurn;
    return OpKind::Unknown;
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

static int jsonInt(const std::string& json, const std::string& key, int def = 0) {
    auto pos = json.find("\"" + key + "\"");
    if (pos == std::string::npos) return def;
    pos = json.find(':', pos);
    if (pos == std::string::npos) return def;
    try { return std::stoi(json.substr(pos + 1)); } catch (...) { return def; }
}

Op Op::fromJson(const std::string& json) {
    Op op;
    op.kind = parseKind(jsonStr(json, "op"));
    op.card = jsonStr(json, "card");
    op.rule = jsonStr(json, "rule");
    op.count = jsonInt(json, "count", 1);
    op.targetSeat = jsonInt(json, "target", -1);
    return op;
}

bool applyOp(Board& board, const Op& op) {
    switch (op.kind) {
        case OpKind::Draw: {
            // Pioche count cartes pour activeSeat
            if (board.activeSeat < 0 || board.activeSeat >= (int)board.seats.size()) return false;
            // V1: on simule juste en incrémentant un compteur implicite via turn
            // V2.5: vraie pioche depuis le deck
            return true;
        }
        case OpKind::EndTurn: {
            board.turn++;
            board.activeSeat = (board.activeSeat + 1) % 2;
            return true;
        }
        case OpKind::Play:
        case OpKind::Attack:
        case OpKind::Steal:
        case OpKind::Increase:
        case OpKind::Decrease:
            // V2.5: applique l'effet sur le board
            return true;
        default:
            return false;
    }
}
