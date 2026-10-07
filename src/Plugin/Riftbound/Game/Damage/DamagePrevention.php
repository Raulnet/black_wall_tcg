<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Damage;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **437 — ce qu'un Prevent laisse passer des dégâts qu'une unité allait subir** (task-151, ⚖️ n°4
 * option A, schéma 1.62, ADR 0093).
 *
 * ```
 * 437.1.a.1. Prevent includes any applied Bonus Damage when determining the total damage being prevented.
 * 437.2.     When damage is Prevented, it is replaced with an event where it deals that much damage
 *            reduced by the Prevent Value tracked on the Unit specifically.
 * 437.3.     When damage is dealt this way, reduce the Prevent Value … by the prevented amount.
 * 437.3.a.   If the Prevent Value is 0 or less, then Prevent is no longer being tracked …
 * 437.4.     Damage dealt to a Unit that has all of that damage Prevented is not considered to have
 *            been dealt to it at all.
 * 437.5.     … The damage dealt as a result of that assignment will be affected by the Prevent action.
 * ```
 *
 * <a id="deux-formes"></a>
 * ## Deux formes, et le symétrique de `BonusDamage`
 *
 * `BonusDamage` (142) s'AJOUTE à chaque Deal et ne se stocke jamais ; un Prevent se CONSOMME
 * (« *the next 7 damage* »), donc un compte qui décroît et que rien ne redérive :
 *
 * | Forme | Occupant | Portée | Lue sur |
 * |---|---|---|---|
 * | un Prevent Value sur UNE unité | `Ki Barrier` | tout dégât — sort, capacité ou combat (437.5) | `ActiveEffect` `prevent` (1.62) |
 * | « *I don't take damage* », sous condition | `Kayn, Unleashed` | TOUT dégât, tant que la passive tient (437.1.b.1.b, `#ne-pas-subir`) | une passive relue (363) — aucun schéma |
 * | « *all spell and ability damage this turn* » | `Unyielding Spirit` | les dégâts dont la SOURCE est un sort ou une capacité (417.6), à toute unité | une passive RETARDÉE `each` / `ThisTurn` (390.4, 86) — aucun schéma |
 *
 * **Le montant reçu est le TOTAL, Bonus compris** (437.1.a.1) : l'appelant le chiffre avant de
 * demander. Les Prevent Values se consomment dans l'ordre de pose ; ce qui reste est marqué, et zéro
 * n'est pas un dégât (437.4) — l'appelant ne marque rien.
 */
final readonly class DamagePrevention
{
    /**
     * <a id="ne-pas-subir"></a>
     * **437.1.b.1.b — un Prevent Value « *All* » tenu par une passive** (task-155) : la valeur de
     * létal que la 437.5.a ajoute à la Might d'une unité qui ne subit aucun dégât. Un nombre fini et
     * non `PHP_INT_MAX` : il s'additionne à une Might sans déborder, et aucune assignation n'en
     * atteint le quart.
     */
    public const ALL = PHP_INT_MAX >> 2;

    public function __construct(
        private DelayedAbilityReader $delayed = new NoDelayedAbilities(),
        // 437.1.b.1.b — `null` est le régime des montages à la main, qui ne posent aucune passive.
        private ?PermissionRestrictions $restrictions = null,
        // 437.1.b (task-194) — `#le-prevent-permanent` ; `null` est le régime des montages à la main.
        private ?PrintedCharacteristics $printed = null,
    ) {
    }

    /**
     * Les dégâts qui passent, et chaque Prevent Value consommé réduit ou retiré (437.3).
     *
     * @param bool $bySpellOrAbility 417.6 — la source est un sort ou une capacité, pas une unité en combat
     */
    public function passing(
        Boardgame $game,
        CardInstance $target,
        int $amount,
        bool $bySpellOrAbility,
        ?int $dealerSeat = null,
    ): int {
        // 437.1.b (task-194) — `#le-prevent-permanent` : rien ne passe, et rien n'est consommé.
        if ($amount > 0 && $bySpellOrAbility && $this->enemySpellDamageIsPrevented($game, $target, $dealerSeat)) {
            return 0;
        }

        // `#doubler` — le Prevent d'abord, le doublement ensuite.
        return $this->prevented($game, $target, $amount, $bySpellOrAbility) * $this->doublingFactorOn($game, $target);
    }

    /**
     * <a id="le-prevent-permanent"></a>
     * **437.1.b / 364.3.a — « *While you control 7 or more runes, prevent all damage that enemy spells and
     * abilities would deal to me* »** (`Esteemed Hierophant`, task-194) : une passive de l'unité BLESSÉE, relue à
     * chaque dégât (`PrintedCharacteristics` `#le-prevent-permanent-imprime`) — aucune entrée n'est posée ni
     * consommée. Elle tient quand le dégât vient d'un sort ou d'une capacité (417.6) que contrôle un ADVERSAIRE du
     * contrôleur de l'unité, et que sa condition est vraie à cet instant (364.3.a), lue pour ce contrôleur. Un
     * siège inconnu (`null`) ne prévient rien : le côté sûr est que le dégât passe.
     */
    private function enemySpellDamageIsPrevented(Boardgame $game, CardInstance $target, ?int $dealerSeat): bool
    {
        $controller = $target->controllerIndex();

        if ($this->printed === null || $dealerSeat === null || $dealerSeat === $controller) {
            return false;
        }

        foreach ($this->printed->spellDamagePreventions($target->cardId) as [$condition]) {
            if ($condition === null
                || $condition->isSatisfiedBy($game, $controller, $target->instanceId, EventFacts::none())
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="doubler"></a>
     * **369.1 / 370.1.b — « *Double all damage that would be dealt to it this turn* »** (`Lotus Trap`,
     * task-193) : chaque entrée `double_damage` suivie sur l'unité multiplie par deux le dégât qui passe,
     * et n'est jamais consommée (« *all damage … this turn* ») ; deux entrées sont deux Replacements, chacun
     * appliqué une fois au même événement (370.2) — un facteur 4.
     *
     * **L'ordre Prevent puis Double est FIXÉ, et c'est un écart nommé** : la 372 fait choisir l'ordre au
     * contrôleur de l'unité, et la 465.2.c.5 en donne les deux issues (`Lotus Trap` et une Prevent Value de
     * 2 : 2 ou 4 dégâts). Prévenir d'abord rend toujours le moins de dégâts ; la question n'est pas posée.
     */
    public function doublingFactorOn(Boardgame $game, CardInstance $unit): int
    {
        $factor = 1;

        foreach ($game->activeEffectsOn($unit->instanceId) as $effect) {
            if ($effect->operation === ModifierOperation::DoubleDamage) {
                $factor *= 2;
            }
        }

        return $factor;
    }

    /** 437.2 / 437.3 — ce que les Prevent Values laissent passer, chacune consommée. */
    private function prevented(Boardgame $game, CardInstance $target, int $amount, bool $bySpellOrAbility): int
    {
        if ($amount <= 0) {
            return 0;
        }

        // `#ne-pas-subir` — « *I don't take damage* » : rien ne passe, et rien n'est consommé.
        if ($this->takesNoDamage($game, $target)) {
            return 0;
        }

        if ($bySpellOrAbility && $this->allSpellAndAbilityDamageIsPrevented($game, $target)) {
            return 0;
        }

        // `#le-prochain-degat` — le premier dégât consomme l'entrée, quelle que soit sa quantité.
        $amount = $this->nextDamagePassing($game, $target, $amount);

        if ($amount === 0) {
            return 0;
        }

        foreach ($game->activeEffectsOn($target->instanceId) as $effect) {
            if ($effect->operation !== ModifierOperation::Prevent) {
                continue;
            }

            $absorbed = min($effect->amount, $amount);
            $amount -= $absorbed;
            $left = $effect->amount - $absorbed;

            $game->replaceActiveEffect($effect, $left < 1 ? null : new ActiveEffect(
                $effect->sourceInstanceId,
                $effect->targetInstanceId,
                $effect->layer,
                $effect->operation,
                $left,
                $effect->duration,
            ));

            if ($amount === 0) {
                return 0;
            }
        }

        return $amount;
    }

    /**
     * **437.5.a — la somme des Prevent Values suivies sur cette unité**, que le létal d'une
     * assignation de combat doit franchir en plus de la Might : « *A unit with 2 [M] … "prevent the
     * first 3 damage" … would need to be assigned 5 damage* ».
     */
    public function valueOn(Boardgame $game, CardInstance $unit): int
    {
        if ($this->takesNoDamage($game, $unit)) {
            return self::ALL;
        }

        $value = 0;

        foreach ($game->activeEffectsOn($unit->instanceId) as $effect) {
            if ($effect->operation === ModifierOperation::Prevent) {
                $value += $effect->amount;
            }
        }

        // 437.5.b — « *No amount of damage is ever considered lethal if the Prevent Value is "All"* » :
        // une entrée `#le-prochain-degat` compte pour sa valeur, plafonnée à ALL.
        foreach ($this->nextDamageEntries($game, $unit) as [, $prevented]) {
            $value = min(self::ALL, $value + $prevented);
        }

        return $value;
    }

    /** `#ne-pas-subir` — une passive interdit-elle à cette unité de subir des dégâts ? */
    private function takesNoDamage(Boardgame $game, CardInstance $target): bool
    {
        return $this->restrictions?->forbid($game, $target, PassivePermission::TakeDamage) ?? false;
    }

    /** `#deux-formes` — une fenêtre « *Prevent all spell and ability damage this turn* » couvre-t-elle cette unité ? */
    private function allSpellAndAbilityDamageIsPrevented(Boardgame $game, CardInstance $target): bool
    {
        foreach ($game->delayedAbilities() as $entry) {
            $instruction = $this->delayed->read($entry);

            // `applies` décrit les unités protégées : « *all* » les décrit toutes, sans contrôleur.
            if ($instruction !== null && $instruction->preventsSpellAndAbilityDamage
                && $instruction->applies?->controller === null
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="le-prochain-degat"></a>
     * **437.1.b.2 / 437.7 — « *The next time that unit would be dealt damage this turn, prevent it* »**
     * (`Counter Strike`, task-170) : une entrée retardée `first` qui surveille CETTE unité
     * ({@see \App\Plugin\Riftbound\Game\Effect\DelayedInstruction} `#prevenir-le-prochain-degat`).
     * Le premier dégât la CONSOMME — la 437.1.b.2 l'applique « *to the next damage* » —, et ce qui passe
     * est ce dégât moins sa Prevent Value, jamais négatif (437.2.a). « *All* » ne laisse rien passer, et un
     * dégât entièrement prévenu n'est pas infligé (437.4) : l'appelant ne marque rien.
     *
     * **Écart nommé** : plusieurs Prevent sur une même unité s'appliqueraient dans l'ordre que le joueur
     * affecté choisit (370.2) ; ce moteur applique d'abord l'entrée retardée, puis les Prevent Values
     * suivies dans l'ordre de pose. Aucune carte du corpus ne pose les deux sur une unité.
     */
    private function nextDamagePassing(Boardgame $game, CardInstance $target, int $amount): int
    {
        foreach ($this->nextDamageEntries($game, $target) as [$entry, $prevented]) {
            $game->removeDelayedAbility($entry->id);

            return max(0, $amount - $prevented);
        }

        return $amount;
    }

    /**
     * Les entrées `#le-prochain-degat` qui surveillent cette unité, avec leur Prevent Value.
     *
     * @return list<array{0: \App\Plugin\Riftbound\Game\Delayed\DelayedAbility, 1: int}>
     */
    private function nextDamageEntries(Boardgame $game, CardInstance $unit): array
    {
        $entries = [];

        foreach ($game->delayedAbilities() as $entry) {
            if ($entry->boundToInstanceId !== $unit->instanceId) {
                continue;
            }

            $prevented = $this->delayed->read($entry)?->preventsNextDamage;

            if ($prevented !== null) {
                $entries[] = [$entry, $prevented];
            }
        }

        return $entries;
    }
}
