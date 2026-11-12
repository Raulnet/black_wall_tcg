<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **`A(S)` regroupé** — ce que {@see OptionGrouper} rend : les {@see Option} dans l'ordre de leur première action dans
 * l'offre, et le {@see GroupingReport} qui dit comment elles ont été formées.
 *
 * <a id="partition"></a>
 * ## Une partition, vérifiée à la construction
 *
 * Aucune action n'est dans deux options, et aucun groupe n'est porté par deux options — ce que `DecisionSpace` refuse
 * déjà (`#invariants`). La somme des {@see Option::count()} est donc le nombre d'actions regroupées
 * ({@see self::actionCount()}) ; avec les actions écartées (`GroupingReport#ecartees`), c'est l'offre, ce que le
 * regroupeur vérifie.
 */
final readonly class GroupingResult
{
    /**
     * @param list<Option> $options
     *
     * @throws \InvalidArgumentException une action dans deux options, ou un groupe répété
     */
    public function __construct(
        public array $options,
        public GroupingReport $report,
    ) {
        $groups = array_map(static fn (Option $option): string => $option->group->id(), $options);
        if (count(array_unique($groups)) !== count($groups)) {
            throw new \InvalidArgumentException('A grouping never carries the same option group twice.');
        }
        $actions = $this->actionIds();
        if (count(array_unique($actions)) !== count($actions)) {
            throw new \InvalidArgumentException('A grouping is a partition: an action lives in one option only.');
        }
    }

    /** `#partition` — combien d'actions de `A(S)` les options portent, ensemble. */
    public function actionCount(): int
    {
        return count($this->actionIds());
    }

    /** @return list<string> toutes les actions, option par option, dans l'ordre des options */
    public function actionIds(): array
    {
        return array_merge([], ...array_map(static fn (Option $option): array => $option->actionIds, $this->options));
    }
}
