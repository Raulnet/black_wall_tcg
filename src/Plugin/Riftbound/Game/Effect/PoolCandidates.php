<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword;

/**
 * **424 / 436.1 — les cartes du lot qu'on a le droit de DÉSIGNER**, et le lecteur UNIQUE de cette
 * population (task-136).
 *
 * <a id="jamais-deux-listes"></a>
 * Trois couches la posent — l'arrêt qui décide s'il y a lieu de demander
 * ({@see \App\Plugin\Riftbound\Game\Play\PlayCard}), l'énumérateur qui sert les candidates
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPredictChoice}) et la garde qui refuse une
 * carte hors lot — et les trois passent par ici. Deux lectures auraient offert une carte que la
 * réponse refuse, ou l'inverse.
 *
 * <a id="le-dessus-dabord"></a>
 * **Le dessus du Main Deck est la FIN de la liste** (`Draw::fromMainDeck()`), donc la population est
 * rendue à l'envers : la carte du dessus d'abord, l'ordre du **regard**. Servir l'ordre de stockage
 * afficherait « la troisième » là où le joueur regarde la première.
 *
 * <a id="moins-que-la-carte"></a>
 * ## Un `play` n'offre que les PERMANENTS, et c'est un écart NOMMÉ
 *
 * ```
 * 337.2.   If, after finalizing the Chain Item, that item is a Unit, Gear … it resolves immediately.
 * 359.3.   … a spell lingers on the Chain …
 * ```
 *
 * « *You may play one* » ne filtre rien au texte : un SORT du lot serait un choix légal. Il n'est
 * pas offert, et le moteur offre **moins** que la carte, jamais plus (ADR 0006). **Un sort se joue
 * en résolution depuis la task-161** — depuis le Trash ou le Bannissement, par une résolution
 * PARQUÉE ({@see \App\Plugin\Riftbound\Game\Play\LimitedPlay} `#le-perimetre`) —, mais pas
 * encore depuis un lot : le jeu d'un lot par CHAQUE siège (`PlayCard` `#chaque-siege-joue`) ne
 * sait pas parquer, et lever ce filtre changerait ce que les parties CPU désignent. C'est cette
 * ligne, et elle seule, qui le fera.
 */
final readonly class PoolCandidates
{
    /** 337.2 / 351 — les deux classifications qui résolvent dès leur finalisation. */
    private const PERMANENT_TYPES = ['unit', 'gear'];

    public function __construct(
        // §7.3 — la seule porte que `Game/` ait vers le corpus, celle de `PlayDestinations`.
        private PrintedCharacteristics $printed,
    ) {
    }

    /**
     * **Les cartes du lot que ce pas admet**, dans l'ordre du regard (`#le-dessus-dabord`).
     *
     * `[]` dit « rien à désigner » : le deck est vide, ou le lot ne porte que des cartes que le
     * geste ne sait pas prendre. L'appelant en tire ce que la 419.3.c écrit — « *nothing happens
     * and resolution continues* ».
     *
     * @return list<CardInstance>
     */
    public function forStep(Boardgame $game, int $seatIndex, EffectStep $step, ?ChainItem $item = null): array
    {
        $pool = $step->fromPool;

        if ($pool === null) {
            throw new \LogicException('Rule 436.1: this step does not select a card from a looked-at pool.');
        }

        // `PoolSelection` `#le-lot-dun-autre` — le deck regardé peut être celui d'en face.
        $looked = $this->lookedAt($game, $pool->deckOf($game, $seatIndex), $this->sizeOf($game, $seatIndex, $pool));

        if ($step->effect !== ExecutableEffect::Play) {
            // 124 — « *Put 1 into your hand* » prend n'importe quelle carte : une zone d'arrivée
            // n'a pas de classification à exiger.
            return $looked;
        }

        return array_values(array_filter(
            $looked,
            fn (CardInstance $card): bool => array_intersect(
                self::PERMANENT_TYPES,
                $this->printed->cardTypesOf($card),
            ) !== []
                // 355.9 — « *banish a UNIT from among them* » ({@see PoolSelection} `#une-prise-typee`).
                && ($pool->cardTypeIds === []
                    || array_intersect($pool->cardTypeIds, $this->printed->cardTypesOf($card)) !== [])
                // 711 — `PoolSelection` `#une-borne-de-might`.
                && $this->withinTheMightBound($game, $pool, $card, $item),
        ));
    }

    /**
     * `PoolSelection` `#une-borne-de-might` — la Might IMPRIMÉE de la candidate (711, elle est dans
     * le Main Deck) contre celle du référent qu'un rang antérieur a désigné, lue sur l'item (355.15).
     * Un référent introuvable ne borne rien d'admissible (359.3.f.2.a) : la candidate est écartée.
     */
    private function withinTheMightBound(Boardgame $game, PoolSelection $pool, CardInstance $card, ?ChainItem $item): bool
    {
        $bound = $pool->mightBound;

        if ($bound === null) {
            return true;
        }

        $referent = null;

        if ($bound->ofStep !== null && $item !== null) {
            $chosen = $item->choice(ChainItem::TARGET_CHOICE_PREFIX . ':' . $bound->ofStep);
            $referent = is_string($chosen) ? $game->findCard($chosen) : null;
        }

        // 711 — hors du Board, la Might imprimée ; le tué est au Trash quand le lot est regardé.
        $bounded = $referent === null ? null : $this->printed->mightOf($referent);

        return $bound->admits($this->printed->mightOf($card), $bounded);
    }

    /**
     * **416 / 413 — « *the rest* »** : les cartes du lot que la réponse n'a pas prises.
     *
     * Lues APRÈS la réponse et dans le même ordre, donc sans aucun filtre de type : ce que la carte
     * ne prend pas, elle le rend ou le pioche tel quel.
     *
     * @return list<CardInstance>
     */
    public function rest(Boardgame $game, int $seatIndex, PoolSelection $pool, ?string $taken): array
    {
        $looked = $this->lookedAt($game, $pool->deckOf($game, $seatIndex), $this->sizeOf($game, $seatIndex, $pool));

        return array_values(array_filter(
            $looked,
            static fn (CardInstance $card): bool => $card->instanceId !== $taken,
        ));
    }

    /**
     * <a id="la-taille-du-lot"></a>
     * **424 / 431.1.c — combien de cartes le lot contient**, le lecteur UNIQUE de cette taille : le
     * nombre imprimé, ou — pour un « *reveal UNTIL you reveal a unit* » ({@see PoolSelection}
     * `#jusqua-un-type`) — le rang de la première carte du dessus qui porte l'une des
     * classifications, elle comprise, et tout le deck quand aucune ne la porte (431.1.c). Les cartes
     * restent dans leur zone (424.1.a.2) et rien ne résout entre deux lectures (340.1), donc la
     * même question rend la même taille à la révélation, à la prise et au reste.
     */
    public function sizeOf(Boardgame $game, int $seatIndex, PoolSelection $pool): int
    {
        if (!$pool->revealsUntil()) {
            return $pool->size;
        }

        $fromTheTop = array_reverse($game->player($pool->deckOf($game, $seatIndex))->mainDeck->cards());

        foreach ($fromTheTop as $rank => $card) {
            if (array_intersect($pool->untilCardTypeIds, $this->printed->cardTypesOf($card)) !== []) {
                return $rank + 1;
            }
        }

        return count($fromTheTop);
    }

    /**
     * <a id="le-lot"></a>
     * **Les N cartes du dessus du Main Deck, dans l'ordre du regard** — la définition UNIQUE de
     * « le lot » (`#le-dessus-dabord`), lue par la désignation, par « *the rest* » et, depuis la
     * task-150, par le COMPTE d'un lot révélé (« *for each card with [Hidden]* », `Teemo,
     * Strategist` — {@see DerivedAmount} `#le-lot-revele`).
     *
     * @return list<CardInstance>
     */
    public function lookedAt(Boardgame $game, int $seatIndex, int $size): array
    {
        return array_reverse(array_slice($game->player($seatIndex)->mainDeck->cards(), -$size));
    }

    /**
     * **811.5 — combien de cartes du lot portent ce mot-clef IMPRIMÉ** (`#le-lot`). Lu sur la couche
     * 0 : une carte du Main Deck n'est pas un Game Object, aucune couche ne l'atteint (477).
     */
    public function countWithKeyword(Boardgame $game, int $seatIndex, int $size, PrintedOnlyKeyword $keyword): int
    {
        return count(array_filter(
            $this->lookedAt($game, $seatIndex, $size),
            fn (CardInstance $card): bool => $this->printed->hasKeyword($card, $keyword),
        ));
    }
}
