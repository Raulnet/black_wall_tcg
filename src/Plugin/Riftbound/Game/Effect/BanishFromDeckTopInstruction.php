<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * <a id="pourquoi"></a>
 * **427.1 / 108.6 — « *banish the top card of your Main Deck* »**, et, quand la phrase suivante l'écrit, la
 * permission de la JOUER depuis le Bannissement « *until your next Ending Phase* » (419.1.a, 317 — task-210 :
 * `Runeblade Anvil`, `Akali, Brash`).
 *
 * ```
 * 427.1.   Banishing is the action of placing a card from any other zone into Banishment.
 * 419.1.a. By default, a player can only Play cards from their hand or their Chosen Champion zone.
 * 413.1.a. Unless specified otherwise, drawing takes cards from the top of the Main Deck.
 * ```
 *
 * Ce n'est PAS le `banish` d'une cible : le dessus d'un deck est une zone SECRÈTE (108.2.a), rien n'y est désigné à
 * l'étape 2 (355.10.a), et la carte n'est connue qu'à l'exécution. La phrase qui la nomme ensuite (« *that card* »)
 * ne peut donc lire aucune table figée de la 355.15 : la grammaire lie les deux nœuds (`banish_target_1`), et le
 * compilateur les FUSIONNE en ce seul pas (`RiftboundEffectCompiler` `#bannir-le-dessus-du-deck`), qui pose la
 * permission sur l'instance qu'il vient de bannir ({@see \App\Plugin\Riftbound\Game\CardInstance}
 * `#jouable-depuis-le-bannissement`). Traité par son TYPE dans `EffectExecutor::perform()`.
 *
 * <a id="au-prix-imprime"></a>
 * **« *(You still pay its costs.)* »** : aucune remise — la carte est offerte depuis le Bannissement à son coût
 * imprimé, sur lequel la 356 s'applique comme depuis la main (`RiftboundPlayableCards` `#le-bannissement-ouvert`).
 */
final readonly class BanishFromDeckTopInstruction implements CompiledInstruction
{
    public function __construct(
        /** 427.5 — combien de cartes du dessus ; le corpus n'en écrit qu'une. */
        public int $count = 1,
        /** 419.1.a / 317 — la permission de jouer chaque carte bannie, jusqu'à la prochaine Ending Phase du siège. */
        public bool $permitsPlayUntilEndingPhase = false,
    ) {
        if ($count < 1) {
            throw new \LogicException('Rule 427.5: a banish names at least one card.');
        }
    }

    public function rule(): string
    {
        return '427.1';
    }

    public function label(): string
    {
        return $this->permitsPlayUntilEndingPhase ? 'banish:deck_top:playable' : 'banish:deck_top';
    }

    /** `false` — le dessus du deck est secret (108.2.a) : rien n'y est désigné (355.10.a). */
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
