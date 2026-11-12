<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Comment `A(S)` a été regroupé** — E3/2.12. Ce que {@see OptionGrouper} a lu, combien d'options chaque niveau a
 * formées, les étapes qu'une action sert sans y avoir d'option, et les cartes que la classification n'a pas su ranger.
 *
 * <a id="lu"></a>
 * ## Ce qui a été lu
 *
 * `indexRead` et `classificationRead` disent si l'index du deck et la classification étaient **fournis** : sans
 * index, le niveau `play_step` ne forme rien ; sans classification, le niveau `classification` non plus, et toute
 * carte jouée tombe dans `unclassified` avec la raison {@see self::NOT_READ}. Le rapport le dit, jamais un compte nul
 * seul.
 *
 * <a id="aussi-servies"></a>
 * ## `alsoServes` — une seule action pour deux étapes
 *
 * Quand l'offre porte **moins** d'actions d'une carte que la carte ne sert d'étapes de Plays servis, chaque étape sans
 * action est notée ici, attachée à l'option qui porte la première action (celle de la première étape) : Q26 dit
 * « *deux options* » de **deux actions**, et une action ne vit que dans une option (`GroupingResult#partition`).
 *
 * <a id="non-classees"></a>
 * ## Les cartes non classées, comptées avec leur raison
 *
 * `unclassifiedCards` porte chaque carte jouée rangée au niveau `unclassified`, avec l'une des quatre raisons
 * ci-dessous ; `withoutCard` les actions dont la carte imprimée ne se lit pas (un `move_group` désigne plusieurs
 * instances), chacune seule dans son option `unclassified`, clefée par son identifiant d'action.
 *
 * <a id="ecartees"></a>
 * ## Les actions écartées de `A(S)`, comptées par raison
 *
 * `excluded` compte les actions de l'offre qu'aucune option ne porte, par raison : {@see self::RUNE_GESTURES}, les
 * `add` (430.2) et `undo` (430.1, 164.2.b) — un geste de rune n'est une décision pour personne (ADR 0175,
 * `OptionGrouper#genres`). La raison est toujours présente, zéro compris : le rapport dit qu'il a regardé.
 */
final readonly class GroupingReport
{
    /** Aucune classification n'a été fournie au regroupeur. */
    public const NOT_READ = 'classification_not_read';

    /** La classification fournie ne porte pas cette carte. */
    public const ABSENT = 'absent_from_classification';

    /** `CardClassification::isUnclassified()` : aucun effet lisible ni aucune source de ressources. */
    public const UNCLASSIFIED = 'unclassified';

    /** Des sources de ressources mais aucun effet : rien ne nomme une famille, une cadence et un côté. */
    public const NO_EFFECT = 'no_effect';

    /** `#ecartees` — les gestes de rune (`add`, `undo`), écartés de `A(S)` (ADR 0175). */
    public const RUNE_GESTURES = 'rune_gestures';

    /**
     * @param array<string, int>                                                    $optionsByLevel    chaque niveau
     * @param list<array{option: string, card: string, play: string, step: string}> $alsoServes
     * @param array<string, string>                                                 $unclassifiedCards carte → raison
     * @param list<string>                                                          $withoutCard       des actions
     * @param array<string, int>                                                    $excluded          `#ecartees`
     */
    public function __construct(
        public bool $indexRead,
        public bool $classificationRead,
        public array $optionsByLevel,
        public array $alsoServes,
        public array $unclassifiedCards,
        public array $withoutCard,
        public array $excluded,
    ) {
    }

    /**
     * Combien d'options de chaque niveau, zéro compris — tous les niveaux de {@see GroupingLevel}, dans leur ordre.
     *
     * @param list<Option> $options
     *
     * @return array<string, int>
     */
    public static function countByLevel(array $options): array
    {
        $counts = [];
        foreach (GroupingLevel::cases() as $level) {
            $counts[$level->value] = count(array_filter(
                $options,
                static fn (Option $option): bool => $option->group->level === $level,
            ));
        }

        return $counts;
    }

    /** `#ecartees` — combien d'actions de l'offre aucune option ne porte, toutes raisons ensemble. */
    public function excludedCount(): int
    {
        return array_sum($this->excluded);
    }

    /**
     * @return array{
     *     indexRead: bool, classificationRead: bool, optionsByLevel: array<string, int>,
     *     alsoServes: list<array{option: string, card: string, play: string, step: string}>,
     *     unclassifiedCards: array<string, string>, withoutCard: list<string>, excluded: array<string, int>
     * }
     */
    public function toArray(): array
    {
        return [
            'indexRead' => $this->indexRead,
            'classificationRead' => $this->classificationRead,
            'optionsByLevel' => $this->optionsByLevel,
            'alsoServes' => $this->alsoServes,
            'unclassifiedCards' => $this->unclassifiedCards,
            'withoutCard' => $this->withoutCard,
            'excluded' => $this->excluded,
        ];
    }
}
