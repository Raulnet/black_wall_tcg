// Interpréteur d'opérations compilées pour le moteur natif Cyberpunk.
// Reçoit les ops JSON venant du CardAst PHP et les applique sur le Board.

#pragma once
#include "board.h"
#include <string>

enum class OpKind {
    Draw,
    Play,
    Attack,
    Steal,
    Increase,
    Decrease,
    EndTurn,
    Unknown
};

struct Op {
    OpKind kind = OpKind::Unknown;
    std::string card;      // slug de la carte source
    int targetSeat = -1;   // siège cible
    int count = 1;         // quantité (draw N, increase by N...)
    std::string rule;      // référence de règle (traçabilité)

    static Op fromJson(const std::string& json);
};

// Applique une op sur le board. Retourne true si l'op a été appliquée.
bool applyOp(Board& board, const Op& op);
