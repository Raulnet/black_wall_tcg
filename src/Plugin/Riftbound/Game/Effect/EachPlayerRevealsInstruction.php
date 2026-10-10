<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * <a id="pourquoi"></a>
 * **425.1 / 206 / 414.1 / 417.1.c — un lot par JOUEUR, comparé entre les joueurs** (task-219, `Mechanical Bandit` :
 * « *At the start of your Beginning Phase, each player reveals the top card of their Main Deck. If you revealed a
 * card with the lowest Energy cost, draw it. Recycle the rest.* »).
 *
 * ```
 * 425.1.     Revealing is the act of presenting a card to all players from a zone that one or more players do not
 *            have access to the information of.
 * 425.1.a.2. Cards remain in the zone they are being Revealed from.
 * 206.       Effects that need to determine a card or token's cost for any purpose always use its printed … cost.
 * 414.1.a.   Unless specified otherwise, drawing takes cards from the top of the Main Deck.
 * 417.1.c.   Each player Recycles cards to their own Main Deck and Rune Deck, regardless of which player is
 *            instructed to perform the Recycle action.
 * ```
 *
 * Trois nœuds de la grammaire — un `reveal` dont le `source` est « *each player* », un `conditional` qui compare le
 * coût IMPRIMÉ dans le lot (206), un `recycle` de « *the rest* » — font UN geste : aucune carte n'y est désignée
 * (le dessus d'un deck est secret, 108.2.a ; personne ne choisit), et le lot n'existe qu'à l'exécution. Écrit pour X :
 * N cartes par joueur, le plus bas ou le plus haut, l'Energy ou la Power. **Une égalité compte** — « *a card with the
 * lowest* » est vrai de chacune des cartes qui partagent le plus bas.
 *
 * **Rien n'est stocké** (425.1.a.2) : les cartes restent au dessus de leur deck pendant la comparaison, la pioche
 * prend la carte du dessus du contrôleur (414.1.a — c'est la sienne), et chaque autre carte est recyclée par son
 * PROPRIÉTAIRE (417.1.c). Traité par son TYPE dans `EffectExecutor::perform()`.
 */
final readonly class EachPlayerRevealsInstruction implements CompiledInstruction
{
    public function __construct(
        /** 425.3 — combien de cartes du dessus chaque joueur révèle ; le corpus n'en écrit qu'une. */
        public int $count = 1,
        /** 206 — `true` pour « *the lowest* », `false` pour « *the highest* ». */
        public bool $lowest = true,
        /** 206 — `true` pour le coût en Energy, `false` pour le coût en Power. */
        public bool $energy = true,
    ) {
        if ($count !== 1) {
            // « *draw it* » nomme UNE carte du contrôleur : un lot de plusieurs cartes par joueur demanderait laquelle.
            throw new \LogicException('Rule 425.3: a compared reveal shows one card per player.');
        }
    }

    public function rule(): string
    {
        return '425.1';
    }

    public function label(): string
    {
        return 'reveal:each_player:' . ($this->lowest ? 'lowest' : 'highest') . ':' . ($this->energy ? 'energy' : 'power');
    }

    /** `false` — le dessus d'un deck est secret (108.2.a) : rien n'y est désigné (355.10.a). */
    public function needsTarget(): bool
    {
        return false;
    }

    public function choosesFromHand(): bool
    {
        return false;
    }

    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    public function mayNameItsSource(): bool
    {
        return false;
    }

    public function takesAmount(): bool
    {
        return false;
    }

    public function needsAmount(): bool
    {
        return false;
    }
}
