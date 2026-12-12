// Cyberpunk TCG — moteur natif C++
// Serveur HTTP minimal sur localhost:9100
// Reçoit l'état du jeu en JSON, simule, retourne le résultat.
//
// Build: g++ -std=c++17 -O2 -o cyberpunk-native main.cpp -pthread
// Run:   ./cyberpunk-native [port]

#include <iostream>
#include <string>
#include <cstring>
#include <thread>
#include <atomic>
#include <sstream>
#include <netinet/in.h>
#include <unistd.h>

// ─── JSON minimal (parse/serialize) ───
// Pour V1, on fait un parseur minimal suffisant pour lire seed et extraire
// les champs de la réponse. Pas de lib externe.

static int extractInt(const std::string& json, const std::string& key, int def = 0) {
    auto pos = json.find("\"" + key + "\"");
    if (pos == std::string::npos) return def;
    pos = json.find(':', pos);
    if (pos == std::string::npos) return def;
    return std::stoi(json.substr(pos + 1));
}

static std::string httpResponse(const std::string& body) {
    std::ostringstream oss;
    oss << "HTTP/1.1 200 OK\r\n"
        << "Content-Type: application/json\r\n"
        << "Content-Length: " << body.size() << "\r\n"
        << "Connection: close\r\n\r\n"
        << body;
    return oss.str();
}

// ─── Simulation (stub V1) ───
// V1: le natif lit le seed et simule un résultat déterministe.
// V2: vraie boucle de simulation avec les opérations compilées.
static std::string simulate(const std::string& requestBody) {
    int seed = extractInt(requestBody, "seed", 1);
    // Stub déterministe: winner = seed % 2, turns = 15 + (seed % 20), steps = 1000 + seed * 10
    int winner = seed % 2;
    int turns = 15 + (seed % 20);
    int steps = 1000 + seed * 10;
    bool finished = true;

    std::ostringstream oss;
    oss << "{\"winner_index\":" << winner
        << ",\"turns\":" << turns
        << ",\"steps\":" << steps
        << ",\"finished\":" << (finished ? "true" : "false") << "}";
    return oss.str();
}

static void handleClient(int clientFd) {
    char buffer[65536] = {0};
    ssize_t n = read(clientFd, buffer, sizeof(buffer) - 1);
    if (n <= 0) { close(clientFd); return; }

    std::string request(buffer, n);
    // Body après les headers
    auto bodyPos = request.find("\r\n\r\n");
    std::string body = (bodyPos != std::string::npos) ? request.substr(bodyPos + 4) : "";

    std::string result = simulate(body);
    std::string response = httpResponse(result);
    write(clientFd, response.c_str(), response.size());
    close(clientFd);
}

int main(int argc, char* argv[]) {
    int port = (argc > 1) ? std::stoi(argv[1]) : 9100;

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
    std::cout << "cyberpunk-native listening on port " << port << std::endl;

    while (true) {
        int clientFd = accept(serverFd, nullptr, nullptr);
        if (clientFd < 0) continue;
        std::thread(handleClient, clientFd).detach();
    }
    return 0;
}
