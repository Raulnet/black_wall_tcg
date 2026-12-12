#include "effect_engine.h"

static std::string jsonStr(const std::string& json, const std::string& key) {
    auto pos = json.find("\"" + key + "\"");
    if (pos == std::string::npos) return "";
    pos = json.find(':', pos);
    pos = json.find('"', pos + 1);
    if (pos == std::string::npos) return "";
    auto end = json.find('"', pos + 1);
    return json.substr(pos + 1, end - pos - 1);
}

static EffectTiming parseTiming(const std::string& s) {
    if (s == "when") return EffectTiming::When;
    if (s == "start") return EffectTiming::AtStartOfTurn;
    if (s == "end") return EffectTiming::AtEndOfTurn;
    return EffectTiming::Activated;
}

void EffectEngine::loadFromJson(const std::string& opsJson) {
    size_t pos = 0;
    while ((pos = opsJson.find("\"op\":\"trigger\"", pos)) != std::string::npos) {
        auto end = opsJson.find('}', pos);
        if (end == std::string::npos) break;
        std::string obj = opsJson.substr(pos, end - pos + 1);
        PendingEffect e{};
        e.card = jsonStr(obj, "card");
        e.event = jsonStr(obj, "event");
        e.rule = jsonStr(obj, "rule");
        e.timing = EffectTiming::When;
        e.action.kind = OpKind::Increase;
        e.action.count = 1;
        effects_.push_back(e);
        pos = end + 1;
    }
}

void EffectEngine::pend(const std::string& event, int seat, const std::string& card, int line, const std::string& rule) {
    for (auto& e : effects_) {
        if (e.event == event && e.card == card) {
            PendingEffect p = e;
            p.seat = seat;
            p.line = line;
            pending_.push_back(p);
            totalTriggered_++;
        }
    }
}

std::vector<PendingEffect> EffectEngine::heard(const std::string& event) {
    std::vector<PendingEffect> out;
    for (auto& e : effects_) {
        if (e.event == event) out.push_back(e);
    }
    return out;
}

std::vector<PendingEffect> EffectEngine::moment(EffectTiming timing, int seat) {
    std::vector<PendingEffect> out;
    for (auto& e : effects_) {
        if (e.timing == timing) { PendingEffect p = e; p.seat = seat; out.push_back(p); }
    }
    return out;
}

bool EffectEngine::next(Board& board) {
    if (pending_.empty()) return false;
    PendingEffect p = pending_.front();
    pending_.erase(pending_.begin());
    applyOp(board, p.action);
    if (p.seat >= 0 && p.seat < (int)board.seats.size()) {
        board.seats[p.seat].gigs += p.action.count;
    }
    return true;
}
