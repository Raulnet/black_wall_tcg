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
    ) {
    }

    /**
     * Les dégâts qui passent, et chaque Prevent Value consommé réduit ou retiré (437.3).
     *
     * @param bool $bySpellOrAbility 417.6 — la source est un sort ou une capacité, pas une unité en combat
     */
    public function passing(Boardgame $game, CardInstance $target, int $amount, bool $bySpellOrAbility): int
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
}
