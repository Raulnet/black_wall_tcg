#include "effects.h"

static std::string jsonStr(const std::string& json, const std::string& key) {
    auto pos = json.find("\"" + key + "\"");
    if (pos == std::string::npos) return "";
    pos = json.find(':', pos);
    pos = json.find('"', pos + 1);
    if (pos == std::string::npos) return "";
    auto end = json.find('"', pos + 1);
    return json.substr(pos + 1, end - pos - 1);
}

void EffectEngine::loadFromJson(const std::string& opsJson) {
    // Parse simplifié: chaque objet {"op":"trigger","event":"steal",...}
    size_t pos = 0;
    while ((pos = opsJson.find("\"op\":\"trigger\"", pos)) != std::string::npos) {
        auto end = opsJson.find('}', pos);
        if (end == std::string::npos) break;
        std::string obj = opsJson.substr(pos, end - pos + 1);
        CompiledEffect e{};
        e.card = jsonStr(obj, "card");
        e.event = jsonStr(obj, "event");
        e.rule = jsonStr(obj, "rule");
        e.action.kind = OpKind::Increase; // action par défaut du trigger
        e.action.count = 1;
        effects_.push_back(e);
        pos = end + 1;
    }
}

void EffectEngine::onEvent(Board& board, const std::string& event, int seat) {
    for (auto& e : effects_) {
        if (e.event == event) {
            triggersFired_++;
            // Applique l'action sur le siège concerné
            if (seat >= 0 && seat < (int)board.seats.size()) {
                board.seats[seat].gigs += e.action.count;
            }
        }
    }
}
