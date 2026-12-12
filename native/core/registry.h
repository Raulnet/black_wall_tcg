// Registre des plugins natifs : le Core enregistre chaque plugin au démarrage.
// Aucun nom de jeu en dur dans le Core — les plugins s'enregistrent eux-mêmes.

#pragma once
#include "game_plugin.h"
#include <vector>
#include <string>
#include <memory>

class PluginRegistry {
public:
    static PluginRegistry& instance() {
        static PluginRegistry reg;
        return reg;
    }

    void add(const std::string& name, PluginFactory factory) {
        factories_.push_back({name, factory});
    }

    GamePlugin* create(const std::string& game) const {
        for (auto& [name, factory] : factories_) {
            if (name == game) {
                return factory();
            }
        }
        return nullptr;
    }

    std::vector<std::string> available() const {
        std::vector<std::string> names;
        for (auto& [name, _] : factories_) names.push_back(name);
        return names;
    }

private:
    std::vector<std::pair<std::string, PluginFactory>> factories_;
};

// Macro d'enregistrement automatique d'un plugin
#define REGISTER_NATIVE_PLUGIN(GameClass) \
    static GamePlugin* _factory_##GameClass() { return new GameClass(); } \
    static bool _reg_##GameClass = []() { \
        PluginRegistry::instance().add(GameClass().gameName(), &_factory_##GameClass); \
        return true; \
    }();
