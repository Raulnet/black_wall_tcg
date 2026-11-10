<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use LogicException;

/**
 * **La pertinence d'une option** (task E3/2.11) — guideline §6.4 : « *La valeur d'une option est un niveau absolu et
 * indépendant, ancré par bandes* » ; §7.2 : `D(S)` = les options « *dont la valeur atteint `θ`* ». L'objet évalué est
 * **le futur créé** (`10-8-3`) : le niveau se lit sur l'état d'arrivée de l'option, comparé à l'état courant, à
 * travers les classes d'importance du deck. Pur : des termes, des classes et une échelle entrent, trois termes sortent.
 *
 * <a id="aveux"></a>
 * ## Deux aveux, dans cet ordre, et aucune valeur par défaut (⚖️ E3-2)
 *
 * 1. les classes d'importance sont un aveu (les 34 Playbooks, `not_derived`) → `unavailable
 *    (importance_classes_not_derived)` — la raison du deck, préfixée ; la 2.14 en fait `D(S) = A(S)` ;
 * 2. l'échelle n'a pas de bornes de bande → `unavailable (bands_not_bounded)` : le niveau rendu est une borne, et la
 *    5.4 les posera ; seules les fixtures en posent aujourd'hui.
 *
 * <a id="bandes"></a>
 * ## La règle, en mots et en bandes — jamais en poids
 *
 * Pour chaque terme que le deck classe, mesuré **des deux côtés** sur son échelle native, {@see TermChange} dit s'il
 * s'améliore, se dégrade ou reste égal pour le siège. Aucune somme, aucune demi-bande, aucun « de combien »
 * (RFT-IA-004/005) :
 *
 * - la bande de départ est **marginal** ; rien ne change → **marginal** ;
 * - la **classe la plus haute qui change décide** — les classes plus basses ne comptent plus ;
 * - sur cette classe, une amélioration seule : `high` → **très pertinent**, `medium` → **pertinent**, `low` →
 *   **marginal** (un terme de classe basse ne déplace pas l'option) ;
 * - une dégradation seule : `high` ou `medium` → **non pertinent** (une bande sous marginal, il n'y en a qu'une),
 *   `low` → **marginal** ;
 * - amélioration et dégradation sur cette même classe → **marginal** : l'une ne l'emporte pas sur l'autre, faute
 *   de poids pour les compter.
 *
 * Le niveau rendu est la **borne basse de la bande** atteinte, jamais un nombre interpolé — le plus petit niveau de
 * l'échelle que {@see PertinenceScale::bandOf()} range dans cette bande.
 *
 * <a id="compagnons"></a>
 * ## Ce qui l'accompagne
 *
 * - `pertinence:ignored` (`count`) — les clefs d'un terme classé qui ne comptent ni en bien ni en mal parce qu'un
 *   côté est `unavailable` (ou absent) : un aveu ne vaut ni amélioration ni dégradation, il se compte. Une clef
 *   compagnon mesurée sur une autre échelle que celle du terme n'est ni lue ni comptée (`TermChange#les-sens`).
 * - `pertinence:decisive` (`evaluation_term_key`) — la clef du terme qui a décidé (la première de sa classe dans
 *   l'ordre des termes d'arrivée), ou `unavailable (no_change)` / `unavailable (mixed_change)`.
 */
final class OptionPertinence
{
    public const NAME = 'pertinence';
    public const IGNORED = 'ignored';
    public const DECISIVE = 'decisive';
    public const IGNORED_SCALE = 'count';
    public const DECISIVE_SCALE = 'evaluation_term_key';

    public const CLASSES_PREFIX = 'importance_classes_';
    public const BANDS_NOT_BOUNDED = 'bands_not_bounded';
    public const NO_CHANGE = 'no_change';
    public const MIXED_CHANGE = 'mixed_change';

    /**
     * @param array<string, Term> $arrivalTerms les termes de l'état d'arrivée de l'option
     * @param array<string, Term> $stateTerms   les termes de l'état courant
     */
    public function level(
        array $arrivalTerms,
        array $stateTerms,
        ImportanceClasses $classes,
        PertinenceScale $scale,
    ): Term {
        return $this->read($arrivalTerms, $stateTerms, $classes, $scale)[self::NAME];
    }

    /**
     * Le niveau et ses deux compagnons (`#compagnons`), clefés par leur nom.
     *
     * @param array<string, Term> $arrivalTerms
     * @param array<string, Term> $stateTerms
     *
     * @return array<string, Term>
     */
    public function read(
        array $arrivalTerms,
        array $stateTerms,
        ImportanceClasses $classes,
        PertinenceScale $scale,
    ): array {
        if (!$classes->isAvailable()) {
            return self::avowed(self::CLASSES_PREFIX . $classes->reason());
        }
        if (!$scale->hasBounds()) {
            return self::avowed(self::BANDS_NOT_BOUNDED);
        }
        [$changes, $ignored] = self::changes($arrivalTerms, $stateTerms, $classes);
        [$band, $decisive, $reason] = self::verdict($changes);
        $ignoredName = self::name(self::IGNORED);

        return [
            self::NAME => Term::measured(self::NAME, self::lowerBound($scale, $band), $scale->name),
            $ignoredName => Term::measured($ignoredName, \count($ignored), self::IGNORED_SCALE),
            self::name(self::DECISIVE) => null === $decisive
                ? Term::unavailable(self::name(self::DECISIVE), (string) $reason)
                : Term::measured(self::name(self::DECISIVE), $decisive, self::DECISIVE_SCALE),
        ];
    }

    /**
     * @param array<string, Term> $arrival
     * @param array<string, Term> $state
     *
     * @return array{list<array{key: string, class: ImportanceClass, direction: ChangeDirection}>, list<string>}
     */
    private static function changes(array $arrival, array $state, ImportanceClasses $classes): array
    {
        $changes = [];
        $ignored = [];
        foreach (array_keys([...$arrival, ...$state]) as $key) {
            $term = TermChange::termOf($key);
            $class = null === $term ? null : $classes->classOf($term);
            if (null === $term || null === $class) {
                continue;
            }
            $before = $state[$key] ?? null;
            $after = $arrival[$key] ?? null;
            if (self::isCompanion($term, $before) || self::isCompanion($term, $after)) {
                continue;
            }
            if (null === $before || null === $after) {
                $ignored[] = $key;
                continue;
            }
            if (TermStatus::Measured !== $before->status || TermStatus::Measured !== $after->status) {
                $ignored[] = $key;
                continue;
            }
            $direction = TermChange::between($key, $before, $after);
            if (null !== $direction && ChangeDirection::Unchanged !== $direction) {
                $changes[] = ['key' => $key, 'class' => $class, 'direction' => $direction];
            }
        }

        return [$changes, $ignored];
    }

    /** Une clef mesurée sur une autre échelle que celle de son terme est un compagnon (`#compagnons`). */
    private static function isCompanion(EvaluationTerm $term, ?Term $value): bool
    {
        return null !== $value && TermStatus::Measured === $value->status && $value->scale !== $term->scale();
    }

    /**
     * La bande atteinte, la clef qui l'a décidée, ou la raison de n'en nommer aucune (`#bandes`).
     *
     * @param list<array{key: string, class: ImportanceClass, direction: ChangeDirection}> $changes
     *
     * @return array{PertinenceBand, ?string, ?string}
     */
    private static function verdict(array $changes): array
    {
        foreach (ImportanceClass::cases() as $class) {
            $atClass = array_values(array_filter(
                $changes,
                static fn (array $change): bool => $change['class'] === $class,
            ));
            if ([] === $atClass) {
                continue;
            }
            $directions = array_map(static fn (array $change): ChangeDirection => $change['direction'], $atClass);
            if (\in_array(ChangeDirection::Improved, $directions, true)
                && \in_array(ChangeDirection::Degraded, $directions, true)) {
                return [PertinenceBand::Marginal, null, self::MIXED_CHANGE];
            }
            $first = reset($atClass);

            return [self::bandFor($class, $first['direction']), $first['key'], null];
        }

        return [PertinenceBand::Marginal, null, self::NO_CHANGE];
    }

    private static function bandFor(ImportanceClass $class, ChangeDirection $direction): PertinenceBand
    {
        return match (true) {
            ImportanceClass::Low === $class => PertinenceBand::Marginal,
            ChangeDirection::Degraded === $direction => PertinenceBand::Irrelevant,
            ImportanceClass::High === $class => PertinenceBand::HighlyRelevant,
            default => PertinenceBand::Relevant,
        };
    }

    /** Le plus petit niveau de l'échelle que ses bornes rangent dans `$band`. */
    private static function lowerBound(PertinenceScale $scale, PertinenceBand $band): int
    {
        foreach (range($scale->min, $scale->max) as $level) {
            if ($scale->bandOf($level) === $band) {
                return $level;
            }
        }

        throw new LogicException(sprintf('Scale "%s" has no level in band "%s".', $scale->name, $band->value));
    }

    /** @return array<string, Term> les trois termes, `unavailable` pour la même raison (`#aveux`) */
    private static function avowed(string $reason): array
    {
        return [
            self::NAME => Term::unavailable(self::NAME, $reason),
            self::name(self::IGNORED) => Term::unavailable(self::name(self::IGNORED), $reason),
            self::name(self::DECISIVE) => Term::unavailable(self::name(self::DECISIVE), $reason),
        ];
    }

    private static function name(string $suffix): string
    {
        return self::NAME . EvaluationTerm::SUFFIX_SEPARATOR . $suffix;
    }
}
