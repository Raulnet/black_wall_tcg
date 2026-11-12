<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassifiedEffect;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\CardUsage;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;

/**
 * **De `A(S)` aux options** — guideline §7.2 : « *(1) les équivalences mécaniques, éliminées par le plugin ; (2) le
 * regroupement par étape de Play ; (3) hors Play, le regroupement par la classification de l'index général, un groupe
 * « non classé » n'étant jamais écarté* » (`docs/etude/fiches/07-bilan.md` Q26). Pur : il lit une vue, un
 * {@see CardLookup}, l'index du deck et la classification, et rend un {@see GroupingResult}.
 *
 * <a id="genres"></a>
 * ## Quel genre d'action entre à quel niveau
 *
 * | Genre | Niveau | Clef |
 * |---|---|---|
 * | `pass` (305) | `pass` | aucune |
 * | `play` (353) | `play_step`, sinon `classification`, sinon `unclassified` | étape ; famille, cadence, côté ; carte |
 * | `move` (144) | `mechanical_equivalence` | carte, runes, lieu, geste |
 * | `hide` (422) | `mechanical_equivalence` | carte, runes, lieu, geste |
 * | `activate` (377) | `mechanical_equivalence` | carte, runes, capacité ({@see CardLookup::targetOf()}), geste |
 * | `move_group` (144.3) | `unclassified`, une option par action | l'identifiant de l'action (`#sans-carte`) |
 * | `add` (430.2), `undo` (430.1, 164.2.b) | **aucun** : écartés de `A(S)`, comptés | `GroupingReport#ecartees` |
 *
 * **Un geste de rune n'est une décision pour personne (ADR 0175) ; le paiement d'un coup est l'affaire de la
 * politique de paiement, jamais de la chaîne.** Un `[Add]` se résout aussitôt et n'ouvre rien (430.2, 430.2.a), les
 * ressources se paient à l'étape Pay du jeu (383.3.a, 430.3) : `add` et son annulation `undo` n'entrent dans aucun
 * groupe, et `A(S)` est l'offre **moins les gestes de rune**, leur nombre dit sous
 * `GroupingReport::$excluded[rune_gestures]`. Une offre de gestes de rune et de la passe se réduit à la passe. Une
 * activation (`activate`, 377) reste une option : elle pose un item sur la Chain, un `[Add]` non — deux gestes, deux
 * préfixes.
 *
 * **Seul `play` monte aux niveaux (2) et (3)**, parce que c'est ce que l'index et la classification décrivent : un
 * usage du deck (`CardUsage`) est une carte **jouée** pour une étape, et une famille d'effet est l'effet de la carte
 * jouée. Déplacer, cacher ou activer n'est pas « jouer la carte » : ces gestes restent au niveau (1), le plus fin, où
 * deux exemplaires d'une même carte vers le même lieu font **une** option et deux lieux **deux**. Le **geste** entre
 * dans la clef (`OptionGroup#geste`) : déplacer et cacher la même carte vers le même lieu ne sont pas une
 * équivalence.
 *
 * Le lieu est `OfferedAction::$destination` quand l'offre en nomme un, sinon {@see CardLookup::targetOf()}
 * (`CardLookup#ce-que-l-offre-porte-deja`).
 *
 * <a id="deux-etapes"></a>
 * ## Une carte qui sert deux étapes — deux actions, deux options ; une action, une option et `alsoServes`
 *
 * Les usages d'une carte vers des Plays **servis** (`$servedPlays`, `ServedPlaysState::servedPlays()`, ⚖️ E3-5) sont
 * ordonnés par l'ordre des Plays servis — le premier est le Play **actif** — puis par l'ordre de l'index. Les actions
 * de la carte, dans l'ordre de l'offre, prennent ces usages **un par un** : la première va à la première étape, la
 * deuxième à la deuxième ; une action de plus que d'étapes rejoint la première étape. Deux « jouer Charm » (deux
 * exemplaires, ou deux formes) pour deux étapes font donc **deux options**, ce que Q26 demande. Quand l'offre porte
 * **moins** d'actions que d'étapes, chaque étape sans action est notée dans `GroupingReport::$alsoServes`, attachée à
 * l'option de la première étape : une action ne vit que dans **une** option (`GroupingResult#partition`), et une
 * `Option` sans action se refuse.
 *
 * « La première étape » est la première **dans l'ordre de l'index**, pas « la plus avancée » : l'index du deck ne
 * porte pas l'ordre des étapes d'un Play, et le relire dans le Playbook est la 2.14 ou E4, pas un regroupement.
 *
 * <a id="classification"></a>
 * ## Hors Play, la classification — la famille du premier effet
 *
 * Une carte classée porte une **liste** d'effets ; la clef est celle du **premier**, dans l'ordre que le classeur
 * écrit (l'ordre du texte). Une carte que la classification ne porte pas, qu'elle déclare non classée, ou qui n'a que
 * des sources de ressources sans effet, va au niveau `unclassified` — par carte, **comptée** avec sa raison
 * (`GroupingReport#non-classees`), jamais écartée. Sans classification (`null`), c'est le cas de toute carte jouée.
 *
 * <a id="sans-carte"></a>
 * ## Une action sans carte lisible
 *
 * Un `move_group` désigne plusieurs instances (`instanceId` est `null`), et {@see CardLookup::printedCardOf()} peut
 * ne pas savoir répondre. Aucune équivalence ne se prouve alors : l'action fait **sa propre** option `unclassified`,
 * clefée par son identifiant opaque, et le rapport la nomme (`withoutCard`). La perdre violerait la partition.
 *
 * <a id="sans-index"></a>
 * ## Sans index ni classification
 *
 * Seuls les niveaux (1), `unclassified` et `pass` forment des options, et le rapport dit ce qui n'a pas été lu
 * (`GroupingReport#lu`).
 */
final class OptionGrouper
{
    /**
     * @param list<string> $servedPlays les Plays servis, le premier actif (`ServedPlaysState::servedPlays()`)
     *
     * @throws \LogicException si les options ne partitionnent pas l'offre
     */
    public function group(
        MainPhaseView $view,
        CardLookup $cards,
        ?DeckIndex $index,
        ?ClassificationSection $classification,
        array $servedPlays,
    ): GroupingResult {
        $groups = [];
        $stepped = [];
        $unclassified = [];
        $withoutCard = [];
        $runeGestures = [];
        foreach ($view->actions as $position => $action) {
            if (self::isRuneGesture($action->kind)) {
                $runeGestures[] = $action->id;
                continue;
            }
            $card = null === $action->instanceId ? null : $cards->printedCardOf($action->instanceId);
            if (MainPhaseActionKind::Pass === $action->kind) {
                $groups[$position] = OptionGroup::pass();
            } elseif (null === $card) {
                $withoutCard[] = $action->id;
                $groups[$position] = OptionGroup::unclassified($action->id);
            } elseif (MainPhaseActionKind::Play !== $action->kind) {
                $groups[$position] = $this->mechanical($action, $card, $cards);
            } elseif ([] !== $this->servedUsages($card, $index, $servedPlays)) {
                $stepped[$card][] = $position;
            } else {
                [$groups[$position], $reason] = $this->classified($card, $classification);
                if (null !== $reason) {
                    $unclassified[$card] = $reason;
                }
            }
        }
        $alsoServes = $this->assignSteps($stepped, $index, $servedPlays, $groups);
        $options = $this->options($groups, $view);
        $report = new GroupingReport(
            null !== $index,
            null !== $classification,
            GroupingReport::countByLevel($options),
            $alsoServes,
            $unclassified,
            $withoutCard,
            [GroupingReport::RUNE_GESTURES => \count($runeGestures)],
        );

        return $this->checked(new GroupingResult($options, $report), $view);
    }

    /** `#genres` — un geste de rune (`add`, `undo`) n'entre dans aucune option (ADR 0175). */
    private static function isRuneGesture(MainPhaseActionKind $kind): bool
    {
        return MainPhaseActionKind::Add === $kind || MainPhaseActionKind::Undo === $kind;
    }

    /** `#genres` — niveau (1) : carte, runes payées, lieu ou capacité, geste. */
    private function mechanical(OfferedAction $action, string $card, CardLookup $cards): OptionGroup
    {
        return OptionGroup::mechanicalEquivalence(
            $card,
            $cards->paidRunesOf($action->id),
            $action->destination ?? $cards->targetOf($action->id),
            $action->kind->value,
        );
    }

    /**
     * `#deux-etapes` — les usages de la carte vers un Play servi, dans l'ordre des Plays servis puis de l'index.
     *
     * @param list<string> $servedPlays
     *
     * @return list<CardUsage>
     */
    private function servedUsages(string $card, ?DeckIndex $index, array $servedPlays): array
    {
        if (null === $index) {
            return [];
        }
        $usages = array_values(array_filter(
            $index->usagesOf($card),
            static fn (CardUsage $usage): bool => \in_array($usage->play->id, $servedPlays, true),
        ));
        usort(
            $usages,
            static fn (CardUsage $a, CardUsage $b): int => array_search($a->play->id, $servedPlays, true)
                <=> array_search($b->play->id, $servedPlays, true),
        );

        return $usages;
    }

    /**
     * `#deux-etapes` — chaque action d'une carte qui sert des étapes prend la suivante ; les étapes sans action sont
     * rendues pour `alsoServes`.
     *
     * @param array<string, list<int>> $stepped     carte → positions des actions dans l'offre
     * @param list<string>             $servedPlays
     * @param array<int, OptionGroup>  $groups      complété en place
     *
     * @return list<array{option: string, card: string, play: string, step: string}>
     */
    private function assignSteps(array $stepped, ?DeckIndex $index, array $servedPlays, array &$groups): array
    {
        $alsoServes = [];
        foreach ($stepped as $card => $positions) {
            $card = (string) $card;
            $usages = $this->servedUsages($card, $index, $servedPlays);
            $first = reset($usages);
            if (false === $first) {
                continue;
            }
            foreach ($positions as $rank => $position) {
                $usage = $usages[$rank] ?? $first;
                $groups[$position] = OptionGroup::playStep($usage->play->id, $usage->step);
            }
            $option = OptionGroup::playStep($first->play->id, $first->step)->label();
            foreach (\array_slice($usages, \count($positions)) as $usage) {
                $alsoServes[] = [
                    'option' => $option,
                    'card' => $card,
                    'play' => $usage->play->id,
                    'step' => $usage->step,
                ];
            }
        }

        return $alsoServes;
    }

    /**
     * `#classification` — le groupe d'une carte jouée hors Play, et la raison quand elle n'est pas classée.
     *
     * @return array{OptionGroup, ?string}
     */
    private function classified(string $card, ?ClassificationSection $classification): array
    {
        $read = $classification?->cardOf($card);
        $effect = null === $read ? null : $this->firstEffect($read->effects);
        if (null === $effect) {
            $reason = match (true) {
                null === $classification => GroupingReport::NOT_READ,
                null === $read => GroupingReport::ABSENT,
                $read->isUnclassified() => GroupingReport::UNCLASSIFIED,
                default => GroupingReport::NO_EFFECT,
            };

            return [OptionGroup::unclassified($card), $reason];
        }

        return [OptionGroup::classification($effect->family, $effect->cadence, $effect->side), null];
    }

    /** @param list<ClassifiedEffect> $effects */
    private function firstEffect(array $effects): ?ClassifiedEffect
    {
        foreach ($effects as $effect) {
            return $effect;
        }

        return null;
    }

    /**
     * Les options, dans l'ordre de leur première action dans l'offre ; chacune porte ses actions dans l'ordre de
     * l'offre (`Option#ordre`).
     *
     * @param array<int, OptionGroup> $groups position dans l'offre → groupe
     *
     * @return list<Option>
     */
    private function options(array $groups, MainPhaseView $view): array
    {
        ksort($groups);
        $byId = [];
        $actions = [];
        foreach ($groups as $position => $group) {
            $byId[$group->id()] ??= $group;
            $actions[$group->id()][] = $view->actions[$position]->id;
        }

        return array_values(array_map(
            static fn (OptionGroup $group): Option => new Option($group, $actions[$group->id()]),
            $byId,
        ));
    }

    /** `GroupingResult#partition` — aucune action de l'offre n'est perdue : groupée, ou écartée et comptée. */
    private function checked(GroupingResult $result, MainPhaseView $view): GroupingResult
    {
        if ($result->actionCount() + $result->report->excludedCount() !== $view->count()) {
            throw new \LogicException(sprintf(
                'The options group %d actions and %d are excluded, the offer has %d.',
                $result->actionCount(),
                $result->report->excludedCount(),
                $view->count(),
            ));
        }

        return $result;
    }
}
