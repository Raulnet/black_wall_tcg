// Core natif — un seul binaire pour tous les jeux.
// Reçoit {"game": "cyberpunk", "state": ..., "seed": ...} et dispatche
// vers le plugin enregistré correspondant.
//
// Build: g++ -std=c++17 -O2 -o native-engine core/main.cpp plugins/*/*.cpp -pthread -I core -I plugins/cyberpunk
// Run:   ./native-engine [port]

#include "registry.h"
#include <iostream>
#include <string>
#include <sstream>
#include <thread>
#include <netinet/in.h>
#include <unistd.h>

// ─── JSON minimal ───
static std::string extractString(const std::string& json, const std::string& key) {
    auto pos = json.find("\"" + key + "\"");
    if (pos == std::string::npos) return "";
    pos = json.find(':', pos);
    if (pos == std::string::npos) return "";
    pos = json.find('"', pos + 1);
    if (pos == std::string::npos) return "";
    auto end = json.find('"', pos + 1);
    return json.substr(pos + 1, end - pos - 1);
}

static uint64_t extractInt(const std::string& json, const std::string& key, uint64_t def = 0) {
    auto pos = json.find("\"" + key + "\"");
    if (pos == std::string::npos) return def;
    pos = json.find(':', pos);
    if (pos == std::string::npos) return def;
    try { return std::stoull(json.substr(pos + 1)); } catch (...) { return def; }
}

static std::string extractObject(const std::string& json, const std::string& key) {
    auto pos = json.find("\"" + key + "\"");
    if (pos == std::string::npos) return "{}";
    pos = json.find('{', pos);
    if (pos == std::string::npos) return "{}";
    int depth = 1;
    for (size_t i = pos + 1; i < json.size() && depth > 0; i++) {
        if (json[i] == '{') depth++;
        else if (json[i] == '}') depth--;
        if (depth == 0) return json.substr(pos, i - pos + 1);
    }
    return "{}";
}

// ─── HTTP ───
static std::string httpResponse(const std::string& body, int status = 200) {
    std::ostringstream oss;
    oss << "HTTP/1.1 " << status << (status == 200 ? " OK" : " Bad Request") << "\r\n"
        << "Content-Type: application/json\r\n"
        << "Content-Length: " << body.size() << "\r\n"
        << "Connection: close\r\n\r\n"
        << body;
    return oss.str();
}

static void handleClient(int clientFd) {
    char buffer[131072] = {0};
    ssize_t n = read(clientFd, buffer, sizeof(buffer) - 1);
    if (n <= 0) { close(clientFd); return; }

    std::string request(buffer, n);
    auto bodyPos = request.find("\r\n\r\n");
    std::string body = (bodyPos != std::string::npos) ? request.substr(bodyPos + 4) : "";

    std::string game = extractString(body, "game");
    uint64_t seed = extractInt(body, "seed", 1);
    std::string state = extractObject(body, "state");

    auto& reg = PluginRegistry::instance();
    GamePlugin* plugin = reg.create(game);
    if (!plugin) {
        std::string err = "{\"error\":\"jeu inconnu: " + game + "\"}";
        std::string resp = httpResponse(err, 400);
        write(clientFd, resp.c_str(), resp.size());
        close(clientFd);
        return;
    }

    SimResult result = plugin->simulate(state, seed);
    std::ostringstream oss;
    oss << "{\"winner_index\":" << result.winner_index
        << ",\"turns\":" << result.turns
        << ",\"steps\":" << result.steps
        << ",\"finished\":" << (result.finished ? "true" : "false") << "}";

    std::string resp = httpResponse(oss.str());
    write(clientFd, resp.c_str(), resp.size());
    close(clientFd);
}

int main(int argc, char* argv[]) {
    int port = (argc > 1) ? std::stoi(argv[1]) : 9100;

    // Liste les plugins enregistrés
    std::cout << "Plugins natifs chargés:";
    for (auto& name : PluginRegistry::instance().available()) {
        std::cout << " " << name;
    }
    std::cout << std::endl;

    int serverFd = socket(AF_INET, SOCK_STREAM, 0);
    int opt = 1;
    setsockopt(serverFd, SOL_SOCKET, SO_REUSEADDR, &opt, sizeof(opt));

    sockaddr_in addr{};
    addr.sin_family = AF_INET;
    addr.sin_addr.s_addr = INADDR_ANY;
    addr.sin_port = htons(port);

    if (bind(serverFd, (sockaddr*)&addr, sizeof(addr)) < 0) {
        std::cerr << "bind failed on port " << port << std::endl;
        return 1;
    }
    listen(serverFd, 64);
    std::cout << "native-engine listening on port " << port << std::endl;

    while (true) {
        int clientFd = accept(serverFd, nullptr, nullptr);
        if (clientFd < 0) continue;
        std::thread(handleClient, clientFd).detach();
    }
    return 0;
}
