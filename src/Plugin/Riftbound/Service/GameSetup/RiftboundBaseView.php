<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;

/**
 * La Base d'un siège, lue comme le plateau la montre : les runes d'un côté, les permanents de
 * l'autre, et les runes flottantes à part.
 *
 * **Elle existe parce que deux chemins posent la même question.** La projection en a besoin pour
 * rendre le plateau, et `RiftboundApplySessionAction` pour savoir quelles actions la Main Phase
 * ouvre — et la réponse demande de savoir ce qu'est une rune, c'est-à-dire de lire le corpus.
 * Deux résolutions séparées auraient fini par diverger sur exactement la question qu'un joueur
 * remarque : une carte cliquable dans un écran et refusée par le serveur.
 *
 * **Ce n'est PAS une zone de plus.** 107.1.c dit que les permanents *et* les runes résident dans
 * la Base, et `ZoneId::Runes` n'existe pas : le découpage est un choix d'affichage, l'état ne
 * porte qu'une Base et doit continuer.
 *
 * **Les flottantes ne sont pas dans la Base**, elles sont au fond du Rune Deck (416.1.b). Elles
 * sont ici quand même parce qu'elles comptent encore et qu'on peut les reprendre — voir
 * `Boardgame::$floatingRunes`, qui dit pourquoi ce mot n'est pas du règlement.
 */
final readonly class RiftboundBaseView
{
    /**
     * La classification du corpus qui fait d'une carte une rune — l'identifiant que
     * `card/_types.html.twig` rend déjà en pictogramme.
     */
    public const RUNE_TYPE = 'rune';

    public function __construct(
        private RiftboundHandView $cards,
    ) {
    }

    /**
     * @return array{runes: list<array<string, mixed>>, permanents: list<array<string, mixed>>, floating: list<array<string, mixed>>}
     */
    public function of(Boardgame $board, int $seatIndex): array
    {
        $player = $board->player($seatIndex);

        $onBoard = $this->describe($player->base->cards());
        $runes = [];
        $permanents = [];
        foreach ($onBoard as $card) {
            if ($this->isRune($card)) {
                $runes[] = $card;

                continue;
            }

            $permanents[] = $card;
        }

        return [
            'runes' => $runes,
            'permanents' => $permanents,
            'floating' => $this->describe($this->floating($board, $seatIndex)),
        ];
    }

    /** @param array<string, mixed> $card une entrée déjà décrite */
    public function isRune(array $card): bool
    {
        return in_array(self::RUNE_TYPE, $card['types'] ?? [], true);
    }

    /**
     * Le domaine d'une rune, ou `null` si le corpus ne connaît pas la carte.
     *
     * Une rune n'en porte qu'un (163.2.a) ; `null` n'est pas « aucun domaine » — 163.1.a appelle
     * ça `colorless` et c'en est un — mais « je ne sais pas », et un appelant qui ajouterait du
     * Power sur cette réponse-là en inventerait.
     *
     * @param array<string, mixed> $card
     */
    public function domainOf(array $card): ?string
    {
        return $card['domains'][0] ?? null;
    }

    /**
     * Les instances flottantes, retrouvées dans le Rune Deck où le Recycle les a mises.
     *
     * Un identifiant que le deck ne porte plus est **ignoré silencieusement ici**, et c'est le
     * seul endroit où ce silence est correct : la vue ne corrige pas l'état. `RuneAbilities`
     * refuse la reprise et nettoie la liste, ce qui est une décision de règle et lui appartient.
     *
     * @return list<CardInstance>
     */
    private function floating(Boardgame $board, int $seatIndex): array
    {
        $deck = $board->player($seatIndex)->runeDeck;

        $instances = [];
        foreach ($board->floatingRunes($seatIndex) as $instanceId) {
            $rune = $deck->find($instanceId);
            if ($rune !== null) {
                $instances[] = $rune;
            }
        }

        return $instances;
    }

    /**
     * @param list<CardInstance> $instances
     *
     * @return list<array<string, mixed>>
     */
    private function describe(array $instances): array
    {
        $described = $this->cards->describe($instances);

        foreach ($described as $position => $card) {
            // L'état épuisé vit sur l'instance et non sur la carte : 415.1.a parle de CETTE
            // rune-ci. Les deux listes sont dans le même ordre, ce que `describe()` garantit en
            // décrivant position par position.
            $described[$position]['exhausted'] = $instances[$position]->isExhausted();
            $described[$position]['instanceId'] = $instances[$position]->instanceId;
        }

        return $described;
    }
}
