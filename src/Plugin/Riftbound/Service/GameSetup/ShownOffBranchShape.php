<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Play\ShownOffNote;

/**
 * **« *If you showed off a unit, deal damage equal to that unit's Might TO A UNIT* »** (`Primordial Roar`, task-224) —
 * une branche qui DÉSIGNE, tranchée par la décision de l'étape 2 avant que la cible ne se choisisse.
 *
 * ```
 * 355.1. If the card has an effect that specifies a choice or instructs an action that is not a cost "As I am
 *        played," or "As you play me," those choices or actions are made or performed now.
 * 355.5. If the spell or ability requires targets, choose those targets now.
 * ```
 *
 * <a id="une-decision-de-letape-2"></a>
 * ## La forme de {@see PaidCostChoiceShape}, appliquée à `[Show Off]`
 *
 * Montrer (832.1.c.2, 355.1) se décide à l'étape 2, AVANT la cible (355.5) : « *if you showed off a unit* » ne pose
 * donc pas une question de résolution mais dit si l'instruction existe. Une branche ne sait pas désigner
 * (`conditional:then:{effet}`), et ce n'est pas un manque ici : la compilation étant une fonction pure de (`cardId`,
 * choix figés), la branche se TRANCHE sur l'artefact — montrée et du bon type, l'instruction prend la place du
 * `conditional` ; sinon elle disparaît, et la carte se joue sans rien viser (rien ne se passe, 832.1.d).
 *
 * <a id="au-lieu-du-pas-precedent"></a>
 * ## Et un « *… instead* » qui remplace le pas d'avant (158.2) — `Rousing Display`
 *
 * « *Play two 1 [M] Recruit unit tokens to your base. If you showed off, play four to your base instead* » : la
 * branche REMPLACE l'instruction d'avant, et cette instruction est un `repeat` que le compilateur déroule en DEUX pas
 * (`#repeat-se-deroule`). Garder les deux branches sous une garde de résolution (`#une-branche-a-la-place`) ne
 * griserait que le dernier pas déroulé, et une garde de pas ne lit pas la charge utile de l'item
 * (`EffectStep::isActiveOn()`). La décision étant prise à l'étape 2, elle se tranche ici aussi : montré, la branche
 * prend la place du nœud précédent ; sinon elle disparaît.
 *
 * Toute autre branche (sans cible, sans « *instead* ») reste le pas de résolution qu'elle est, lu par
 * {@see ShowedOffShape} sur la charge utile de l'item — la même décision, relue.
 */
final class ShownOffBranchShape
{
    /**
     * <a id="chaque-branche"></a>
     * **Une clef de VALIDATION, jamais posée sur un item** : la compilation sans choix (l'offre, la couverture) ne voit
     * aucune branche tranchée — montrer n'a pas encore eu lieu. `RiftboundEffectCompiler::compile()` recompile donc la
     * carte avec cette clef, qui garde TOUTES les branches : une branche que le moteur ne sait pas exécuter refuse la
     * carte à l'offre, au lieu de lever au milieu d'un Process of Play une fois l'objet montré.
     */
    public const EVERY_BRANCH = 'shown_off:every_branch';

    /**
     * @param array<int|string, mixed> $abilities
     * @param array<string, mixed>     $choices   355.15 — les choix figés de l'item
     *
     * @return array<int|string, mixed>
     */
    public static function rewrite(array $abilities, array $choices): array
    {
        foreach ($abilities as $index => $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'spell_effect' || !is_array($ability['effect'] ?? null)) {
                continue;
            }

            $effect = $ability['effect'];

            if (self::designatingBranch($effect)) {
                $abilities[$index]['effect'] = self::kept($effect, $choices) ?? ['kind' => 'sequence', 'steps' => []];

                continue;
            }

            if (($effect['kind'] ?? null) === 'sequence' && is_array($effect['steps'] ?? null)) {
                $steps = [];

                foreach ($effect['steps'] as $step) {
                    if (is_array($step) && self::replacesThePreviousStep($step) && $steps !== []) {
                        // `#au-lieu-du-pas-precedent` — montré, la branche prend la place du nœud d'avant.
                        $kept = self::kept($step, $choices);
                        $steps[array_key_last($steps)] = $kept ?? $steps[array_key_last($steps)];

                        continue;
                    }

                    $steps[] = is_array($step) && self::designatingBranch($step) ? self::kept($step, $choices) : $step;
                }

                $abilities[$index]['effect']['steps'] = array_values(array_filter($steps, static fn (mixed $step): bool => $step !== null));
            }
        }

        return $abilities;
    }

    /**
     * `#chaque-branche` — cette carte a-t-elle une branche que la décision tranche ?
     *
     * @param array<int|string, mixed> $abilities
     */
    public static function hasBranches(array $abilities): bool
    {
        return self::rewrite($abilities, [self::EVERY_BRANCH => true]) !== self::rewrite($abilities, []);
    }

    /**
     * Le `then` quand l'instance 0 a montré un objet du type que la condition nomme, `null` sinon.
     *
     * @param array<string, mixed> $conditional
     * @param array<string, mixed> $choices
     *
     * @return array<string, mixed>|null
     */
    private static function kept(array $conditional, array $choices): ?array
    {
        if (($choices[self::EVERY_BRANCH] ?? null) === true && is_array($conditional['then'] ?? null)) {
            return $conditional['then'];
        }

        $note = $choices[ChainItem::SHOWN_OFF_PREFIX . ':0'] ?? null;

        if (!is_array($note)) {
            return null;
        }

        try {
            $predicate = ShowedOffShape::read($conditional['condition']);
            $shown = ShownOffNote::fromArray($note);
        } catch (UnreadableExistence|\UnexpectedValueException) {
            return null;
        }

        $types = $conditional['condition']['of']['filter']['cardTypeIds'] ?? [];

        return $shown->isOfType(is_array($types) ? array_values(array_filter($types, is_string(...))) : []) && $predicate->rule() !== ''
            ? $conditional['then']
            : null;
    }

    /**
     * `#au-lieu-du-pas-precedent` — un `conditional(showed_off)` sans `else` qui remplace le pas d'avant (158.2).
     *
     * @param array<string, mixed> $node
     */
    private static function replacesThePreviousStep(array $node): bool
    {
        return ($node['kind'] ?? null) === 'conditional' && ($node['else'] ?? null) === null
            && ($node['replacesPrevious'] ?? false) === true && is_array($node['then'] ?? null)
            && ShowedOffShape::reads(is_array($node['condition'] ?? null) ? $node['condition'] : null);
    }

    /**
     * Un `conditional(showed_off)` sans `else` dont la branche désigne un objet (une cible : ni `self`, ni `each`,
     * ni `all`, sans référence) — la forme que `TriggerEventConditionShape` `#letat-de-la-source` lit pour une source.
     *
     * @param array<string, mixed> $node
     */
    private static function designatingBranch(array $node): bool
    {
        $then = $node['then'] ?? null;

        if (($node['kind'] ?? null) !== 'conditional' || ($node['else'] ?? null) !== null
            || !ShowedOffShape::reads(is_array($node['condition'] ?? null) ? $node['condition'] : null) || !is_array($then)
        ) {
            return false;
        }

        $target = $then['target'] ?? null;

        return in_array($then['kind'] ?? null, ['action', 'choose'], true) && is_array($target)
            && ($target['reference'] ?? null) === null
            && !in_array($target['determiner'] ?? null, ['self', 'all', 'each'], true);
    }
}
