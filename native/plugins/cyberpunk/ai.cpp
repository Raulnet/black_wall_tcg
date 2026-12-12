#include "ai.h"

Ai::Ai(InfoLevel level) : level_(level) {}

Op Ai::chooseAction(const Board& board) {
    Op op;
    op.targetSeat = board.activeSeat;

    // Politique V1 (stub déterministe selon le niveau):
    // N1/N1.5: end_turn si le tour est avancé, sinon draw
    // N2/N3: attaque si possible (plus de connaissance = plus agressif)
    switch (level_) {
        case InfoLevel::N1_BoardOnly:
        case InfoLevel::N1_5_MemoryLimited:
            op.kind = (board.turn % 2 == 0) ? OpKind::Draw : OpKind::EndTurn;
            op.count = 1;
            break;
        case InfoLevel::N2_Decklist:
        case InfoLevel::N3_GodMode:
            op.kind = (board.turn % 3 == 0) ? OpKind::Attack : OpKind::EndTurn;
            op.count = 1;
            break;
    }
    return op;
}
