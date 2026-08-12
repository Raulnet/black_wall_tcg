<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;

/**
 * La Chain telle qu'un siège la voit — **le champ que la task-02 a laissé à celle-ci**, avec la
 * règle « pas de champ sans producteur » : la Chain n'en avait aucun avant le Process of Play.
 *
 * <a id="public"></a>
 * **Tout y est public, et ce n'est pas un relâchement du masquage.** La 328 fait de la Chain une
 * *Non-Board Zone* où le carton d'une carte jouée est **posé face visible** — c'est la zone qui
 * existe précisément pour que les adversaires voient ce qui est en train d'être joué et puissent y
 * répondre (359.3.c). Masquer une carte de la Chain rendrait les Reactions injouables.
 *
 * **La carte est décrite ici et pas assemblée par le navigateur** (task-09) : dire qu'un item porte
 * telle carte, tel nom et telle image demande de lire le corpus, ce qui est la définition même de
 * ce qui ne doit pas vivre dans le JS. Un item **sans carte** est légitime et arrivera : une
 * capacité activée est un item de plein droit dont aucune carte ne quitte sa zone (400).
 */
final readonly class RiftboundChainView
{
    public function __construct(
        private RiftboundHandView $cards,
    ) {
    }

    /**
     * @return array{closed: bool, passes: int, items: list<array<string, mixed>>}
     */
    public function of(Boardgame $board): array
    {
        $chain = $board->chain();
        $described = [];
        foreach ($this->cards->describe($chain->zone->cards()) as $card) {
            $described[(string) $card['instanceId']] = $card;
        }

        return [
            // 331.1 — dérivé de la Chain et de rien d'autre, comme `Boardgame::turnState()`.
            'closed' => !$chain->isEmpty(),
            // 339.1 — combien de joueurs ont passé d'affilée : ce qui dit à un écran si la
            // résolution est proche, et qu'aucun compte de l'état ne remplace (`Chain` `#passes`).
            'passes' => $chain->passesInSequence(),
            'items' => array_map(
                fn (ChainItem $item): array => $this->item($item, $described[$item->instanceId] ?? null),
                $chain->items(),
            ),
        ];
    }

    /**
     * @param array<string, mixed>|null $card
     *
     * @return array<string, mixed>
     */
    private function item(ChainItem $item, ?array $card): array
    {
        return [
            'instanceId' => $item->instanceId,
            'controller' => $item->controllerIndex,
            'kind' => $item->kind->value,
            'status' => $item->status()->value,
            // La règle qui met cette sorte d'item sur la Chain, pour la puce `.rb-ruleref` : un
            // écran qui affiche une Chain doit pouvoir dire de quoi il parle.
            'rule' => $item->kind->rule(),
            // 355 — ce qui a déjà été choisi, et qui ne changera plus (355.15).
            'choices' => $item->choices(),
            'card' => $card,
        ];
    }
}
