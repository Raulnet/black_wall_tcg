<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;

/**
 * **204.2 / 355.5 / 355.15 — « *Banish THAT MANY units you control* » : le X déclaré à l'étape 2 devient le nombre de
 * désignations** (task-220, `Chronobreak` : « *As an additional cost to play this, pay any amount of Power. / Banish
 * that many units you control, then for each, its owner plays that unit back …* »).
 *
 * <a id="le-x-se-lit-sur-les-choix"></a>
 * ## Le X se lit sur les choix de l'item, comme un `[Repeat]` payé
 *
 * La compilation est une fonction pure de (`cardId`, choix) (`RiftboundEffectCompiler` `#repeat-paye`) : la grammaire
 * écrit le groupe avec la quantité `chosen_amount`, et ce site la remplace par le X que l'étape 2 a figé
 * (`ChainItem::CHOSEN_AMOUNT`, {@see AdditionalCost} `#un-montant-choisi`) — une quantité CONSTANTE, que le
 * compilateur lit en N désignations distinctes et obligatoires (355.14, `TargetRequirement` `#le-quinzieme`).
 *
 * **X = 0 — la forme nue, ou une compilation sans item — retire le groupe ET ce qui le suit** : « *banish zero units,
 * then for each …* » n'a rien à faire, et le sort se résout sans instruction. C'est aussi ce que la mesure de
 * couverture lit (elle compile sans choix) : la carte est exécutable et n'a rien à exécuter à X = 0.
 */
final class ChosenAmountShape
{
    /**
     * @param array<mixed>         $abilities
     * @param array<string, mixed> $choices
     *
     * @return array<mixed>
     */
    public static function rewrite(array $abilities, array $choices): array
    {
        $declared = ($choices[AdditionalCost::Amount->value] ?? null) === true ? $choices[ChainItem::CHOSEN_AMOUNT] ?? null : null;
        $amount = is_int($declared) && $declared > 0 ? $declared : 0;

        foreach ($abilities as $index => $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'spell_effect'
                || !is_array($ability['effect'] ?? null) || ($ability['effect']['kind'] ?? null) !== 'sequence'
                || !is_array($ability['effect']['steps'] ?? null)
            ) {
                continue;
            }

            $abilities[$index]['effect']['steps'] = self::rewriteSteps(array_values($ability['effect']['steps']), $amount);
        }

        return $abilities;
    }

    /**
     * @param list<mixed> $steps
     *
     * @return list<mixed>
     */
    private static function rewriteSteps(array $steps, int $amount): array
    {
        $rewritten = [];
        $dropped = null;

        foreach ($steps as $step) {
            $binding = is_array($step) ? ($step['target']['bindingId'] ?? null) : null;

            if (is_array($step) && ($step['target']['quantity'] ?? null) === ['kind' => 'chosen_amount'] && is_string($binding)) {
                if ($amount === 0) {
                    $dropped = $binding;

                    continue;
                }

                $step['target']['quantity'] = ['kind' => 'constant', 'amount' => $amount];
            }

            // `#le-x-se-lit-sur-les-choix` — « *then for each* » d'un groupe vide n'a rien à faire.
            if ($dropped !== null && is_array($step) && ($step['kind'] ?? null) === 'for_each'
                && ($step['each']['reference']['targetBindingId'] ?? null) === $dropped
            ) {
                continue;
            }

            $rewritten[] = $step;
        }

        return $rewritten;
    }
}
