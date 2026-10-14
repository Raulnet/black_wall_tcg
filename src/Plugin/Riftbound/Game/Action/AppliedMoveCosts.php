<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PlayLocation;

/**
 * **204.4 / 363 — « *Ce Move vers ce Battlefield est-il taxé, et pour qui ?* »** (task-229) — le registre RELU des
 * coûts appliqués au Move, et le seul lecteur de {@see AppliedMoveCost}.
 *
 * <a id="rien-nest-stocke"></a>
 * ## Rien n'est stocké — la stance de `DeathReplacements` `#un-registre-relu`
 *
 * Une passive s'applique « *as long as its source is on the board* » (363) : la question se repose à chaque Move,
 * donc un `Gravity Field` tué cesse de taxer sans qu'aucun chemin n'ait rien à retirer, et un gear déplacé taxe sa
 * nouvelle Location. La destination taxée est la Location de la source AU MOMENT de la question (830.1.b.1).
 *
 * <a id="le-payeur"></a>
 * ## Le payeur est le siège qui CAUSE le Move (⚖️ n°2 de la task-229, option B précisée)
 *
 * « *Opponents must pay* » : un siège paie la taxe d'une source dont le contrôleur est son adversaire (740.1.b). Le
 * contrôleur de la source ne paie jamais la sienne, qu'il déplace ses unités ou celles d'un autre ; et le payeur est
 * celui qui cause le Move — sa déclaration (144), son sort ou sa capacité (451) —, jamais le contrôleur de l'unité
 * déplacée, qui n'a aucun veto (204.4.c) sur le geste d'un autre.
 */
final readonly class AppliedMoveCosts
{
    /** Le séparateur de la clef de décision (`#la-clef`) : un identifiant d'instance ne le porte jamais. */
    private const KEY_SEPARATOR = '>';

    public function __construct(private PrintedCharacteristics $printed)
    {
    }

    /**
     * **Ce que `$payerSeat` doit payer pour déplacer `$units` unités vers `$destination` en UNE action**, ou `null` quand
     * rien ne taxe ce Move — la somme des taxes des sources adverses à ce Battlefield (deux `Gravity Field` taxent deux
     * fois), et la première source, que la question montre.
     *
     * <a id="un-move-groupe"></a>
     * **144.3 (task-232) — un Move SIMULTANÉ est UNE action** : « *one or more units* » (`Gravity Field`) le taxe une
     * fois, « *for each unit beyond the first* » (`Mageseeker Investigator`, `AppliedMoveCost`
     * `#par-unite-au-dela-de-la-premiere`) `$units - 1` fois — donc rien pour un Move d'une seule unité.
     *
     * @return array{cost: CardCost, source: CardInstance}|null
     */
    public function taxOn(Boardgame $game, int $payerSeat, PlayLocation $destination, int $units = 1): ?array
    {
        $index = $destination->battlefieldIndex;

        if ($index === null) {
            return null;
        }

        $tax = null;

        // 830.1.b.1 — un gear `[Deploy]` est à la Location du Battlefield où il a été joué : il vit avec les unités de
        // ce Battlefield, jamais à la place de sa carte de lieu.
        foreach ($game->battlefieldAt($index)->units->cards() as $source) {
            if ($source->controllerIndex() === $payerSeat) {
                continue;
            }

            foreach ($this->printed->appliedMoveCosts($source->cardId) as $applied) {
                for ($due = $applied->perUnitBeyondFirst ? $units - 1 : 1; $due > 0; $due--) {
                    $tax = $tax === null
                        ? ['cost' => $applied->cost, 'source' => $source]
                        : ['cost' => $tax['cost']->plus($applied->cost), 'source' => $tax['source']];
                }
            }
        }

        return $tax;
    }

    /**
     * <a id="la-clef"></a>
     * **La clef sous laquelle la décision d'une taxe attend dans `ReplacementChoices`** (`StandardMove`
     * `#la-taxe-par-effet`) : l'unité déplacée et sa destination, deux Moves de la même unité vers deux lieux étant
     * deux questions.
     */
    public static function decisionKey(CardInstance $unit, PlayLocation $destination): string
    {
        return $unit->instanceId . self::KEY_SEPARATOR . $destination->id();
    }

    /** La destination qu'une clef de décision nomme, ou `null` si ce n'en est pas une (`#la-clef`). */
    public static function destinationOf(string $key): ?PlayLocation
    {
        $at = strrpos($key, self::KEY_SEPARATOR);

        if ($at === false) {
            return null;
        }

        try {
            return PlayLocation::fromId(substr($key, $at + 1));
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
