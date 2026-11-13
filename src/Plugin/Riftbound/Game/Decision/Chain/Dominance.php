<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClass;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClasses;
use App\Plugin\Riftbound\Game\Decision\Evaluation\OptionPertinence;
use App\Plugin\Riftbound\Game\Decision\Evaluation\TermChange;
use App\Plugin\Riftbound\Game\Decision\Evaluation\TermNature;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;

/**
 * **L'étage 1 de la comparaison : la dominance** — guideline §7.3 étage 1 : « *dominance : gain au moins égal, coût
 * supérieur sur aucune dimension du vecteur ; puis les classes d'importance du deck* » (`08-6-2` §8) ; ⚖️ E3-2 :
 * « *dominance pure sans classes d'importance* » quand elles sont un aveu. Pur : deux options, les termes de l'état et
 * les valeurs du deck entrent, un verdict sort.
 *
 * <a id="gain"></a>
 * ## Le gain d'une option
 *
 * Le gain d'une option sur un **stock** ({@see TermNature::Stock}, échelle `difference`, moi moins lui) est la
 * différence entre le terme de son état d'arrivée et le même terme de l'état courant, clef par clef (le lieu suffixé
 * compris, `battlefield_might:0`). Un suffixe `:opponent` retourne le sens, comme dans {@see TermChange}. Les flux et
 * les termes de système n'ont pas de gain ici : ils sont en classes, et la pertinence (2.11) les lit déjà.
 *
 * Une clef de stock est **comparable** quand l'état et les deux arrivées la portent mesurée sur `difference`. Une
 * clef qu'aucune des deux arrivées ne porte mesurée n'est **pas lue** (rien ne sépare les deux options sur elle). Une
 * clef mesurée sur une arrivée et pas sur l'autre, ou sur les arrivées et pas sur l'état, rend la paire
 * **incomparable** : `null` n'est jamais un zéro. Une clef mesurée sur une autre échelle est un compagnon, non lu.
 *
 * <a id="regle"></a>
 * ## La règle, telle qu'écrite
 *
 * `a` domine `b` (au sens large) quand, dans cet ordre :
 *
 * 1. **le coût** — sur chacune des six {@see LineCostDimension} que les deux vecteurs portent lue, le coût de `a`
 *    n'est pas supérieur à celui de `b`. Une dimension `null` **des deux côtés** n'est **pas lue** : elle sort de la
 *    comparaison, comme un stock qu'aucune des deux arrivées ne porte mesuré (`#gain`) — rien ne sépare les deux
 *    options sur elle. Une dimension `null` **d'un seul côté** rend la paire **incomparable** (`null`, jamais
 *    « domine », `LineCostVector.php#non-lue`). Six dimensions non lues des deux côtés laissent le gain seul juger.
 *    Plus grand est plus coûteux : c'est le sens que la 3.6 écrit dans le vecteur ;
 * 2. **le gain, dominance pure** (classes d'importance en aveu, les 34 Playbooks) — le gain de `a` est au moins égal
 *    à celui de `b` sur **chaque** clef de stock comparable ;
 * 3. **le gain, classes mesurées** — les clefs dont le terme n'est pas classé par le deck gardent la règle pure (une
 *    classe ne parle pas pour un terme que le deck ne classe pas, et « non classé » n'est pas `low`) ; sur les clefs
 *    classées, la **classe la plus haute où les deux gains diffèrent décide** : sur cette classe, `a` doit avoir un
 *    gain au moins égal partout, et les classes plus basses ne comptent plus. Un gain sur un terme de classe haute
 *    l'emporte donc sur une perte sur un terme de classe basse ; un gain et une perte dans la classe qui décide ne
 *    dominent pas (faute de poids pour les compter). La correspondance terme → classe est celle de
 *    `DeckValues::$importanceClasses`, lue par {@see ImportanceClasses}.
 *
 * `true` : `a` domine `b` ; `false` : la paire se compare et `a` ne domine pas ; `null` : incomparable.
 *
 * <a id="narrow"></a>
 * ## Ce que l'étage retire
 *
 * {@see self::narrow()} retire une option `b` quand une autre option `a` la domine **strictement** — `a` domine `b`
 * et `b` ne domine pas `a`. Deux options équivalentes (chacune domine l'autre) restent toutes les deux : l'étage ne
 * départage pas des égales, c'est le travail des étages suivants. La relation est un préordre (une intersection de
 * comparaisons composante par composante et d'un ordre lexicographique par classe), donc une option au moins reste
 * toujours. `decided` si une seule reste, `narrowed` sinon — **jamais** `mute_by_default` : la dominance pure parle
 * toujours. Seule la part « classes » peut être muette, et la raison le dit :
 * `pure_dominance:importance_classes_{raison du deck}` ; avec des classes mesurées, cette part est absente.
 *
 * La raison dit aussi **sur quoi l'étage a comparé** : les dimensions de coût qu'aucune candidate ne porte lue sont
 * nommées, dans l'ordre de {@see LineCostDimension}, en `unread: [flexibility]` — séparée de la part « classes » par
 * `; `. Une dimension lue sur une partie des candidates seulement n'est pas nommée : elle est lue sur chaque paire qui
 * la porte des deux côtés, et rend incomparable chaque paire qui ne la porte que d'un côté. Ni aveu ni dimension non
 * lue : la raison est `null`.
 *
 * <a id="aucun-poids"></a>
 * ## Aucun poids — RFT-IA-005
 *
 * Rien du profil n'entre ici : ni les features de l'étage 4 d'une candidate, ni un poids. Le deck filtre, le profil
 * départage ; `DominanceTest::testNoWeightEntersTheDominance` le vérifie sur les imports et le code.
 */
final class Dominance
{
    /** Le préfixe de la raison quand les classes d'importance sont un aveu (`#narrow`). */
    public const PURE = 'pure_dominance';

    /** `#narrow` — le nom de la part de la raison qui liste les dimensions de coût non lues. */
    public const UNREAD = 'unread';

    private const STOCK_SCALE = 'difference';

    /** `#narrow` — `unread: [flexibility, tempo]`. */
    private const UNREAD_FORMAT = '%s: [%s]';

    private const LIST_SEPARATOR = ', ';

    private const PART_SEPARATOR = '; ';

    /**
     * `#regle` — `true` si `a` domine `b`, `false` si non, `null` si la paire est incomparable.
     *
     * @param array<string, Term> $stateTerms les termes de l'état courant
     */
    public function dominates(OptionCandidate $a, OptionCandidate $b, array $stateTerms, DeckValues $deck): ?bool
    {
        return self::compare($a, $b, $stateTerms, ImportanceClasses::fromTerm($deck->importanceClasses));
    }

    /**
     * `#narrow` — retire les options strictement dominées, dans l'ordre de l'offre.
     *
     * @param list<OptionCandidate> $candidates
     * @param array<string, Term>   $stateTerms
     *
     * @throws \InvalidArgumentException aucune candidate
     */
    public function narrow(array $candidates, array $stateTerms, DeckValues $deck): StageVerdict
    {
        if ([] === $candidates) {
            throw new \InvalidArgumentException('The dominance stage compares at least one option.');
        }
        $classes = ImportanceClasses::fromTerm($deck->importanceClasses);
        $remaining = [];
        foreach ($candidates as $b) {
            if (!self::isStrictlyDominated($b, $candidates, $stateTerms, $classes)) {
                $remaining[] = $b->id();
            }
        }
        $single = array_key_first($remaining) === array_key_last($remaining);

        return new StageVerdict(
            ComparisonStage::Dominance,
            $single ? StageStatus::Decided : StageStatus::Narrowed,
            self::reason($classes, self::unread($candidates)),
            $remaining,
        );
    }

    /**
     * `#narrow` — la part « classes » quand elles sont un aveu, puis les dimensions non lues ; `null` sans l'une ni
     * l'autre.
     *
     * @param list<string> $unread
     */
    private static function reason(ImportanceClasses $classes, array $unread): ?string
    {
        $parts = [];
        if (!$classes->isAvailable()) {
            $pure = self::PURE . EvaluationTerm::SUFFIX_SEPARATOR . OptionPertinence::CLASSES_PREFIX;
            $parts[] = $pure . $classes->reason();
        }
        if ([] !== $unread) {
            $parts[] = sprintf(self::UNREAD_FORMAT, self::UNREAD, implode(self::LIST_SEPARATOR, $unread));
        }

        return [] === $parts ? null : implode(self::PART_SEPARATOR, $parts);
    }

    /**
     * `#narrow` — les dimensions de coût qu'aucune candidate ne porte lue, dans l'ordre de {@see LineCostDimension}.
     *
     * @param list<OptionCandidate> $candidates
     *
     * @return list<string>
     */
    private static function unread(array $candidates): array
    {
        $unread = [];
        foreach (LineCostDimension::cases() as $dimension) {
            $read = array_filter(
                $candidates,
                static fn (OptionCandidate $candidate): bool => null !== $candidate->cost->at($dimension),
            );
            if ([] === $read) {
                $unread[] = $dimension->value;
            }
        }

        return $unread;
    }

    /**
     * @param list<OptionCandidate> $candidates
     * @param array<string, Term>   $state
     */
    private static function isStrictlyDominated(
        OptionCandidate $b,
        array $candidates,
        array $state,
        ImportanceClasses $classes,
    ): bool {
        foreach ($candidates as $a) {
            if ($a === $b) {
                continue;
            }
            if (true === self::compare($a, $b, $state, $classes) && true !== self::compare($b, $a, $state, $classes)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, Term> $state */
    private static function compare(
        OptionCandidate $a,
        OptionCandidate $b,
        array $state,
        ImportanceClasses $classes,
    ): ?bool {
        $cost = self::costNotHigher($a->cost, $b->cost);
        $gains = self::gains($a, $b, $state);
        if (null === $cost || null === $gains) {
            return null;
        }

        return $cost && self::gainAtLeast($gains, $classes);
    }

    /**
     * `#regle` point 1 — une dimension non lue des deux côtés sort de la comparaison ; `null` dès qu'une dimension
     * n'est lue que d'un côté.
     */
    private static function costNotHigher(LineCostVector $a, LineCostVector $b): ?bool
    {
        $notHigher = true;
        foreach (LineCostDimension::cases() as $dimension) {
            $costA = $a->at($dimension);
            $costB = $b->at($dimension);
            if (null === $costA && null === $costB) {
                continue;
            }
            if (null === $costA || null === $costB) {
                return null;
            }
            $notHigher = $notHigher && $costA <= $costB;
        }

        return $notHigher;
    }

    /**
     * `#gain` — les gains comparables des deux options, par clef ; `null` si une clef rend la paire incomparable.
     *
     * @param array<string, Term> $state
     *
     * @return list<array{term: EvaluationTerm, a: int|float, b: int|float}>|null
     */
    private static function gains(OptionCandidate $a, OptionCandidate $b, array $state): ?array
    {
        $gains = [];
        foreach (array_keys([...$state, ...$a->arrival, ...$b->arrival]) as $key) {
            $term = TermChange::termOf($key);
            if (null === $term || TermNature::Stock !== $term->nature()) {
                continue;
            }
            $sides = [$state[$key] ?? null, $a->arrival[$key] ?? null, $b->arrival[$key] ?? null];
            if ([] !== array_filter($sides, self::isCompanion(...))) {
                continue;
            }
            [$before, $afterA, $afterB] = array_map(self::valueOf(...), $sides);
            if (null === $afterA && null === $afterB) {
                continue;
            }
            if (null === $before || null === $afterA || null === $afterB) {
                return null;
            }
            $reversed = str_ends_with($key, EvaluationTerm::SUFFIX_SEPARATOR . TermChange::OPPONENT);
            $gains[] = [
                'term' => $term,
                'a' => $reversed ? $before - $afterA : $afterA - $before,
                'b' => $reversed ? $before - $afterB : $afterB - $before,
            ];
        }

        return $gains;
    }

    /**
     * `#regle` points 2 et 3.
     *
     * @param list<array{term: EvaluationTerm, a: int|float, b: int|float}> $gains
     */
    private static function gainAtLeast(array $gains, ImportanceClasses $classes): bool
    {
        $unclassified = $classes->isAvailable()
            ? array_filter($gains, static fn (array $gain): bool => null === $classes->classOf($gain['term']))
            : $gains;
        foreach ($unclassified as $gain) {
            if ($gain['a'] < $gain['b']) {
                return false;
            }
        }
        if (!$classes->isAvailable()) {
            return true;
        }
        foreach (ImportanceClass::cases() as $class) {
            $differing = array_filter(
                $gains,
                static fn (array $gain): bool => $class === $classes->classOf($gain['term'])
                    && ($gain['a'] < $gain['b'] || $gain['a'] > $gain['b']),
            );
            if ([] !== $differing) {
                return [] === array_filter($differing, static fn (array $gain): bool => $gain['a'] < $gain['b']);
            }
        }

        return true;
    }

    /** Une valeur mesurée sur une autre échelle que `difference` : un compagnon, non lu (`#gain`). */
    private static function isCompanion(?Term $term): bool
    {
        return null !== $term && TermStatus::Measured === $term->status && self::STOCK_SCALE !== $term->scale;
    }

    /**
     * La valeur d'un stock mesuré, `null` s'il est absent ou non mesuré — jamais zéro.
     *
     * @throws \InvalidArgumentException un stock mesuré qui n'est pas un nombre
     */
    private static function valueOf(?Term $term): int|float|null
    {
        if (null === $term || TermStatus::Measured !== $term->status) {
            return null;
        }
        if (!\is_int($term->value) && !\is_float($term->value)) {
            throw new \InvalidArgumentException(sprintf('The stock "%s" is not a number.', $term->name));
        }

        return $term->value;
    }
}
