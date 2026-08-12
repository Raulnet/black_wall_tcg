<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Boardgame;

/**
 * Ce que la Main Phase ouvre à un siège : sa Base, ses cartes jouables, et la liste d'actions qui
 * en découle.
 *
 * **Elle existe parce que la réponse a désormais deux moitiés et trois lecteurs.** Le plateau
 * (429.2, 164.2) et la main (353) répondent chacun d'une partie de la 316.5.a, et la projection,
 * le chemin humain et le journal veulent tous les trois exactement le même couple. `RiftboundBaseView`
 * portait déjà cet argument pour la Base seule ; l'étendre était plus juste que de laisser chaque
 * appelant assembler les deux à sa façon — deux assemblages divergent sur la question qu'un joueur
 * remarque, une carte cliquable et refusée.
 *
 * Elle n'ajoute **aucune règle** : elle appelle les deux vues et l'énumérateur, dans cet ordre,
 * une fois.
 */
final readonly class RiftboundMainPhaseView
{
    public function __construct(
        private RiftboundBaseView $baseView,
        private RiftboundPlayableCards $playables,
        private RiftboundTurnActions $actions,
    ) {
    }

    /**
     * @return array{base: array{runes: list<array<string, mixed>>, permanents: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}, plays: list<RiftboundPlayableCard>}
     */
    public function of(Boardgame $board, int $seatIndex): array
    {
        $base = $this->baseView->of($board, $seatIndex);

        return ['base' => $base, 'plays' => $this->playables->of($board, $seatIndex, $base)];
    }

    /**
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer
     *
     * @return list<array{id: string, type: string, rule: string, instanceId?: string, cardId?: string}>
     */
    public function legalActions(array $offer): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        return $this->actions->forMainPhase($base, $offer['plays']);
    }

    /**
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer
     *
     * @throws SessionActionRefusedException
     */
    public function assertLegal(string $actionId, array $offer): void
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        $this->actions->assertLegal($actionId, $base, $offer['plays']);
    }
}
