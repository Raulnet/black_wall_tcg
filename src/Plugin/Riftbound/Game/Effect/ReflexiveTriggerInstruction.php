<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **387 / 387.1.b / 388 — « *reveal the top rune of your rune deck, then recycle it. Do one of the
 * following based on its domain:* »** (`Twisted Fate, Gambler`, task-162, ⚖️ n°2 option A).
 *
 * ```
 * 387.     Reflexive Triggers are a type of Triggered Ability that create one or more Chain Items
 *          when their condition is met.
 * 387.1.b. "Do one of the following" … The effect will specify which of the related Reflexive
 *          Triggers will go on the chain when the condition is met.
 * 388.1.   A new ability is created and added to the chain as a Pending Item.
 * 401.2.   If there is currently a game effect being resolved, continue resolving the game effect
 *          instead of continuing the following steps.
 * ```
 *
 * <a id="une-branche-est-un-item"></a>
 * ## La branche n'est pas un mode : c'est un Chain Item de plus
 *
 * Le pas révèle le dessus du deck nommé (424, la carte reste où elle est — 424.1.a.2), la recycle
 * (416.1.b : une rune sous le Rune Deck) et lit son DOMAINE : c'est lui qui désigne la branche
 * (387.1.b), programmatiquement (355.10.d) — personne ne choisit. La branche n'est PAS exécutée ici :
 * elle devient un NOUVEL item Pending posé sur la Chain (388.1), dont les cibles se choisissent à
 * sa finalisation (402.2) et auquel l'adversaire peut répondre (338.1). Tant que la résolution qui
 * l'a créé n'est pas finie, rien d'autre ne se passe (401.2) — d'où la garde du compilateur : ce pas
 * est le DERNIER de sa capacité.
 *
 * L'item porte la même source et la même capacité que celui qui résout, plus le RANG de sa branche
 * (`ChainItem` `#la-branche-reflexe`, schéma 1.68) : une recompilation retrouve la branche
 * ({@see EffectAddress::$reflexiveBranch}). **Aucune branche ne correspond** (un domaine qu'elles ne
 * nomment pas, un deck vide) : rien n'est posé (359.3.e.11).
 *
 * <a id="le-type-du-defausse"></a>
 * ## Le second sélecteur : les TYPES de la carte défaussée (task-181)
 *
 * « *Then, do the following based on the discarded card's type* » (`Hwei, Brooding Painter`) :
 * aucune carte n'est révélée (`$revealsTopOf` est `null`), la branche est choisie par les types
 * imprimés de la carte que le rang `$discardedAtStep` a défaussée, notée sur l'item à la réponse
 * (`ChainItem` `#la-carte-defaussee`). Une carte à deux types prend les deux branches, deux items.
 *
 * <a id="les-tags-du-revele"></a>
 * ## Le troisième sélecteur : les TAGS de la carte révélée par cette résolution (task-191)
 *
 * « *Then if you revealed a Bird, Cat, Dog, or Poro, do this: [Buff] a friendly unit* » (`Ivern,
 * Nurturer`) : la condition de la 387.2 porte sur la carte que le rang `$revealedAtStep` a révélée
 * (424.1), lue par la liaison de pas ({@see StepBinding}) — jamais sur le registre du tour, qui dirait
 * une révélation antérieure. Une branche dont un des tags est porté par la carte devient un item
 * Pending (388.1) ; rien de révélé, aucun tag : rien n'est posé (387.2).
 */
final readonly class ReflexiveTriggerInstruction implements CompiledInstruction
{
    /**
     * @param list<array{domain?: string, type?: string, tags?: list<string>, steps: list<EffectStep>}> $branches 387.1.b — une
     *                                                                                      par domaine ou par
     *                                                                                      type, dans l'ordre
     *                                                                                      imprimé
     */
    public function __construct(
        public ?ZoneId $revealsTopOf,
        public bool $recyclesRevealed,
        public array $branches,
        /** `#le-type-du-defausse` — le rang de la défausse dont la carte choisit la branche. */
        public ?int $discardedAtStep = null,
        /** `#les-tags-du-revele` — le rang dont la carte RÉVÉLÉE choisit la branche par ses tags. */
        public ?int $revealedAtStep = null,
        /**
         * <a id="le-type-du-brule"></a>
         * **440.1 / 387.1 (task-198) — « *[Burn 1]. When you burn a unit this way, do this: …* »** (`Forgotten
         * Relic`) : le rang du Burn dont les cartes BRÛLÉES par cette résolution choisissent la branche par
         * leur type (`ChainItem` `#les-cartes-brulees`). La branche lit la Might IMPRIMÉE de la carte brûlée
         * (711, elle est au Trash) sur la charge utile de son item (`EventFact::Might`).
         */
        public ?int $burnedAtStep = null,
        /**
         * <a id="sans-condition"></a>
         * **387.2 (task-199) — « *If no condition is present in the ability then the Reflexive Trigger will
         * always be added to the Chain* »** (`Kharox` : « *Then you may do this: Choose a unit in their trash
         * and play it, ignoring its cost.* ») : aucun sélecteur, la seule branche est posée. Le « *you may* »
         * qui la précède est porté par le PAS (`EffectStep::$optional`, 383.3.a.3) : décliner ne pose rien.
         */
        public bool $always = false,
        /**
         * <a id="lobjet-du-pas-precedent"></a>
         * **359.3.e.14 / 388.1 (task-207) — « *Then you may do this: Empower IT* »** (`Wild Claw`) : le rang ANTÉRIEUR
         * de la capacité qui crée le Reflexive Trigger, dont l'objet désigné (la carte jouée depuis le lot) devient
         * l'objet de l'item créé — son « *it* », lu comme l'objet du fait (`EventIdentity::$instanceId`, 383.4.a) que
         * la branche nomme. La branche est compilée à part (ses rangs sont les siens) : c'est ce qui transporte la
         * liaison d'une résolution à l'autre, l'objet étant figé au moment où le Reflexive Trigger est posé. `null`
         * quand la branche ne nomme rien d'antérieur.
         */
        public ?int $carriesStep = null,
        /**
         * <a id="quand-ils-le-font"></a>
         * **390.5 / 390.5.a (task-208) — « *They play that unit to that battlefield … WHEN THEY DO, [Stun] it.* »**
         * (`Bone Skewer`) : une capacité déclenchée ENGENDRÉE par l'effet (une Delayed Linked Ability), dont la
         * condition est le jeu que le rang `$playedAtStep` provoque (419.3, noté `ChainItem::playedKey()`) et dont
         * l'objet est celui que ce jeu affecte (390.5.a — {@see $carriesStep}). Le jeu se fait pendant cette
         * résolution, donc la capacité se déclenche une fois, au plus, et devient un item Pending comme toute
         * déclenchée (la forme de la 388.1) ; rien de joué (un « *you may* » décliné, 419.3.c) : rien n'est posé.
         */
        public ?int $playedAtStep = null,
    ) {
        if (($revealsTopOf !== null) + ($discardedAtStep !== null) + ($revealedAtStep !== null) + ($burnedAtStep !== null)
            + ($always ? 1 : 0) + ($playedAtStep !== null) !== 1
        ) {
            throw new \LogicException('Rule 387.1.b: a reflexive branch is selected by exactly one thing.');
        }

        if ($revealsTopOf !== null && $revealsTopOf !== ZoneId::RuneDeck) {
            throw new \LogicException('Rule 424: only the top of a Rune Deck selects a reflexive branch here.');
        }

        if ($branches === []) {
            throw new \LogicException('Rule 387.1.b: a reflexive trigger has at least one branch.');
        }

        if ($playedAtStep !== null && (count($branches) !== 1 || $carriesStep === null)) {
            throw new \LogicException('Rule 390.5.a: a trigger linked to a play creates one ability about the played object.');
        }
        if ($always && count($branches) !== 1) {
            throw new \LogicException('Rule 387.2: a reflexive trigger without a condition creates one ability.');
        }

        foreach ($branches as $branch) {
            if ($branch['steps'] === []) {
                throw new \LogicException('Rule 388.1: a reflexive branch creates an ability that does something.');
            }
        }
    }

    /**
     * `#les-tags-du-revele` — les rangs des branches dont UN des tags est porté par la carte.
     *
     * @param list<string> $tags
     *
     * @return list<int>
     */
    public function branchesForTags(array $tags): array
    {
        $ranks = [];

        foreach ($this->branches as $rank => $branch) {
            if (array_intersect($branch['tags'] ?? [], $tags) !== []) {
                $ranks[] = $rank;
            }
        }

        return $ranks;
    }

    /** Le rang de la branche que ce domaine désigne, ou `null` (`#une-branche-est-un-item`). */
    public function branchFor(string $domain): ?int
    {
        foreach ($this->branches as $rank => $branch) {
            if (($branch['domain'] ?? null) === $domain) {
                return $rank;
            }
        }

        return null;
    }

    /**
     * `#le-type-du-defausse` — les rangs des branches que ces types désignent, dans l'ordre imprimé.
     *
     * @param list<string> $types
     *
     * @return list<int>
     */
    public function branchesForTypes(array $types): array
    {
        $ranks = [];

        foreach ($this->branches as $rank => $branch) {
            if (in_array($branch['type'] ?? null, $types, true)) {
                $ranks[] = $rank;
            }
        }

        return $ranks;
    }

    public function rule(): string
    {
        return '387';
    }

    public function label(): string
    {
        if ($this->always) {
            return 'reflexive:always';
        }

        return 'reflexive:' . implode('|', array_map(
            static fn (array $branch): string => (string) ($branch['domain'] ?? $branch['type'] ?? ''),
            $this->branches,
        ));
    }

    /** `false` — la carte révélée est choisie par le jeu (355.10.d) ; les cibles sont celles de la branche. */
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
