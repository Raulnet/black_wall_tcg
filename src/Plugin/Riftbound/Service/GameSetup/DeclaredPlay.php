<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Random\DeclaredRandomOperations;

/**
 * <a id="ce-que-le-coureur-tient"></a>
 * **Ce qu'une partie de scénario garde d'un pas à l'autre, et qu'aucun snapshot ne porte** (task 3.10) — passé à
 * {@see RiftboundAdvanceSession::advance()} par le coureur de scénario, et par lui seul.
 *
 * - `$random` : la source de pioche déclarée d'une position `from_start`, la MÊME instance pour toute la partie
 *   (`Boardgame::fromArray()` `#reprendre-une-partie-declaree`) ; `null` pour une position reprise d'un snapshot,
 *   dont le hasard est seedé et se reprend depuis sa graine.
 * - `$profiles` : le profil d'un siège dont les réponses sont déclarées, par position — UNE instance pour toute la
 *   partie, parce que le résolveur de session est rappelé à chaque pas et qu'une `DeclaredAnswers` reconstruite
 *   depuis son nom repartirait au premier rang (fiche 3.6). Un siège absent de la table décide par son
 *   `behaviour`, comme sur le chemin de session.
 *
 * Les deux entrées naissent de `DeclaredInputs`, qui refuse tout sauf `APP_ENV=test` (RFT-IA-011) ; cet objet ne
 * fait que les transporter, et rien de ce qu'il porte n'entre dans `game_sessions` (⚖️ B1).
 */
final readonly class DeclaredPlay
{
    /**
     * @param array<int, ResolvedSeatProfile> $profiles position du siège => son profil déclaré
     */
    public function __construct(
        public ?DeclaredRandomOperations $random,
        private array $profiles,
    ) {
    }

    /** Le profil déclaré de ce siège, ou `null` : il décide alors par son `behaviour`. */
    public function profileOf(int $seat): ?ResolvedSeatProfile
    {
        return $this->profiles[$seat] ?? null;
    }
}
