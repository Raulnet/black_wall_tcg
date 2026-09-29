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
 */
final readonly class ReflexiveTriggerInstruction implements CompiledInstruction
{
    /**
     * @param list<array{domain: string, steps: list<EffectStep>}> $branches 387.1.b — une par
     *                                                                       domaine, dans l'ordre imprimé
     */
    public function __construct(
        public ZoneId $revealsTopOf,
        public bool $recyclesRevealed,
        public array $branches,
    ) {
        if ($revealsTopOf !== ZoneId::RuneDeck) {
            throw new \LogicException('Rule 424: only the top of a Rune Deck selects a reflexive branch here.');
        }

        if ($branches === []) {
            throw new \LogicException('Rule 387.1.b: a reflexive trigger has at least one branch.');
        }

        foreach ($branches as $branch) {
            if ($branch['steps'] === []) {
                throw new \LogicException('Rule 388.1: a reflexive branch creates an ability that does something.');
            }
        }
    }

    /** Le rang de la branche que ce domaine désigne, ou `null` (`#une-branche-est-un-item`). */
    public function branchFor(string $domain): ?int
    {
        foreach ($this->branches as $rank => $branch) {
            if ($branch['domain'] === $domain) {
                return $rank;
            }
        }

        return null;
    }

    public function rule(): string
    {
        return '387';
    }

    public function label(): string
    {
        return 'reflexive:' . implode('|', array_column($this->branches, 'domain'));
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
