<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;

/**
 * Les paramètres d'un mode tels qu'un lecteur les LIT (guideline §6.3, RFT-IA-006) : le Victory Score, le nombre de
 * champs et de joueurs (`GameMode`, 487.3-487.4), l'overtime (`OvertimeRule`, règlement de tournoi 408) et le revenu de
 * base d'un tour (315.3.b / 431.4.a). Rien n'y est écrit deux fois : chaque nombre vient de l'endroit qui le porte
 * déjà, et cet objet ne fait que les rassembler.
 *
 * `of(GameMode::Duel1v1)` rend la règle standard 408.2 par défaut : `GameMode` n'a qu'un cas, et 408.4 est une
 * variante **optionnelle** du règlement de tournoi (« *can be used* »), un second jeu de paramètres et non une autre
 * mécanique.
 *
 * Ce qui n'est pas ici : l'horloge de la partie (le temps atteint, les tours restants — 1.6, `ModeClock`), le compte
 * des tours par le moteur et la fin 408.2.b (3.3).
 */
final readonly class ModeParameters
{
    private function __construct(
        public int $victoryScore,
        public int $battlefieldCount,
        public int $playerCount,
        public OvertimeRule $overtime,
    ) {
    }

    public static function of(GameMode $mode, OvertimeRule $rule = OvertimeRule::Standard408_2): self
    {
        return new self($mode->victoryScore(), $mode->battlefieldCount(), $mode->playerCount(), $rule);
    }

    public function additionalTurns(): int
    {
        return $this->overtime->additionalTurns();
    }

    /** `null` sous 408.4, qui n'exige aucun écart. */
    public function winningLead(): ?int
    {
        return $this->overtime->winningLead();
    }

    public function drawWhenUndecided(): bool
    {
        return $this->overtime->drawWhenUndecided();
    }

    /**
     * Rule 315.3.b — « *The Turn Player channels 2 runes from their Rune Deck.* » (431.4.a le redit). Le nombre est
     * celui que le moteur channele à chaque Channel Phase, lu de la même constante ; la rune en plus du premier tour de
     * celui qui joue second (487.7) reste `GameMode::extraRuneOnTheDraw()`, et un Replacement de Channel (370.1.b)
     * n'est pas un revenu de base.
     */
    public function baseRuneIncome(): int
    {
        return RiftboundTurnEngine::RUNES_PER_TURN;
    }
}
