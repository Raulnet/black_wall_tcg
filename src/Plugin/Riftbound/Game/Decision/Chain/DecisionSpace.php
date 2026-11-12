<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;

/**
 * **L'espace de décision `D(S)`** — guideline §7.2 : « *`D(S)` = les options dont la valeur atteint `θ`* » ; §6.2 :
 * « *Souplesse : `|D(S)|`, après regroupement des actions en options* » ; `07-5-1` §8 (Q15) : `A(S)` est **toutes**
 * les actions légales, `D(S)` le sous-ensemble qui atteint `θ`, un seul filtre au seul endroit où un seuil intervient.
 *
 * <a id="porte-ne-filtre-pas"></a>
 * ## Il porte un espace, il ne le filtre pas
 *
 * `all` est `A(S)` regroupé en {@see Option} (E3/2.12), `retained` est `D(S)`, `pertinence` le niveau de chaque
 * option (E3/2.11). Ce type ne compare aucun niveau à `θ` : c'est `DecisionSpaceBuilder` (E3/2.14) qui construit,
 * ce type **porte** et refuse ce qui se contredit. Quand `θ` est disponible, il n'impose donc aucune cohérence entre
 * `pertinence`, `θ` et `retained` — la refaire ici dupliquerait le filtre de la 2.14.
 *
 * <a id="aveu"></a>
 * ## Un `θ` en aveu ne filtre rien et le dit — ⚖️ E3-2
 *
 * Les 34 Playbooks portent `θ` en `unavailable` ({@see Theta} `#aveu`). Alors `D(S) = A(S)` : `retained` doit
 * être **exactement** `all` (mêmes options, même ordre), sinon la construction est refusée ; {@see self::thetaApplied()}
 * rend `false` et {@see self::toArray()} porte `theta: {unavailable: raison}`. Aucune valeur de repli pour `θ`.
 *
 * <a id="invariants"></a>
 * ## Ce que la construction refuse
 *
 * - une option répétée dans `all` ou dans `retained` (même {@see OptionGroup::id()}) ;
 * - une option de `retained` absente de `all` — `D(S) ⊆ A(S)`, par `id()` ;
 * - une option de `all` sans pertinence : « ne sait pas » s'écrit `Term::unavailable`, **jamais par omission** ;
 * - une pertinence clefée par un groupe absent de `all` : elle noterait une option que `A(S)` n'offre pas.
 *
 * <a id="souplesse"></a>
 * ## Souplesse, critique, forcé — `07-5-1` §8
 *
 * {@see self::flexibility()} est `|D|` ; vide est une situation **critique**, un seul élément un tour **forcé**.
 * Le « un » se lit sur la forme d'une liste — une liste non vide dont la première clef est la dernière — et non
 * sur un littéral : le dossier `Chain/` n'en porte aucun (`OptionTest::testNoNumericLiteral`).
 *
 * <a id="non-notee"></a>
 * ## Une option retenue sans niveau est marquée — E3/2.14
 *
 * Une option dont la pertinence n'est pas mesurée (« ne sait pas », `Term::unavailable`) n'est jamais écartée sur
 * cette ignorance : `DecisionSpaceBuilder` la retient. {@see self::unrated()} la marque — les options de `retained`
 * dont la pertinence n'est pas `measured` — et {@see self::toArray()} le dit sous `retained_unrated`. La marque se
 * dérive de `pertinence`, elle ne se stocke pas.
 *
 * <a id="ecartees"></a>
 * ## Ce que `A(S)` ne porte pas, compté — ADR 0175
 *
 * `excluded` recopie `GroupingReport::$excluded` : les actions de l'offre qu'aucune option ne porte, par raison
 * (`rune_gestures`, les `add` et `undo`). Un espace construit sans regroupeur (un test) le porte vide. Il n'entre pas
 * dans {@see self::toArray()} : la trace de la décision le dit à côté de `discarded` (`ChainDecision#ecartees`).
 *
 * <a id="trace"></a>
 * ## La trace est stable
 *
 * {@see self::toArray()} trie ses clefs et les identifiants qu'il liste : deux espaces construits dans des ordres
 * différents donnent le même tableau. L'ordre de l'offre ({@see Option} `#ordre`) reste lisible dans `all` et
 * `retained`, pas dans la trace.
 */
final readonly class DecisionSpace
{
    /**
     * @param list<Option>        $all        `A(S)` regroupé
     * @param list<Option>        $retained   `D(S)`
     * @param array<string, Term> $pertinence le niveau de chaque option, clefé par {@see OptionGroup::id()}
     * @param array<string, int>  $excluded   `#ecartees`
     *
     * @throws \InvalidArgumentException `#invariants`, ou un `θ` en aveu qui filtrerait (`#aveu`)
     */
    public function __construct(
        public array $all,
        public array $retained,
        public Theta $theta,
        public array $pertinence,
        public array $excluded = [],
    ) {
        $allIds = self::idsOf($all, 'A(S)');
        $retainedIds = self::idsOf($retained, 'D(S)');
        $outside = array_diff($retainedIds, $allIds);
        if ([] !== $outside) {
            throw new \InvalidArgumentException(sprintf(
                'D(S) is a subset of A(S): %s is retained but not offered.',
                implode(', ', $outside),
            ));
        }
        self::assertPertinence($allIds, $pertinence);
        if (!$theta->isAvailable() && $retainedIds !== $allIds) {
            throw new \InvalidArgumentException(sprintf(
                'Theta is unavailable (%s): D(S) is A(S), nothing is filtered.',
                $theta->reason(),
            ));
        }
    }

    /** `#souplesse` — `|D|`. */
    public function flexibility(): int
    {
        return \count($this->retained);
    }

    /** `#souplesse` — `D(S)` vide. */
    public function isCritical(): bool
    {
        return [] === $this->retained;
    }

    /** `#souplesse` — `D(S)` d'un seul élément : une liste non vide dont la première clef est la dernière. */
    public function isForced(): bool
    {
        return [] !== $this->retained && array_key_first($this->retained) === array_key_last($this->retained);
    }

    /** `#aveu` — `false` quand `θ` est indisponible : alors `retained` est `all`. */
    public function thetaApplied(): bool
    {
        return $this->theta->isAvailable();
    }

    /**
     * `#non-notee` — les options de `D(S)` retenues sans niveau mesuré, dans l'ordre de `retained`.
     *
     * @return list<Option>
     */
    public function unrated(): array
    {
        return array_values(array_filter(
            $this->retained,
            fn (Option $option): bool => TermStatus::Measured !== $this->pertinence[$option->group->id()]->status,
        ));
    }

    /**
     * `#trace` — clefs triées, identifiants triés.
     *
     * @return array{
     *     all: list<string>,
     *     flexibility: int,
     *     pertinence: array<string, array<string, mixed>>,
     *     retained: list<string>,
     *     retained_unrated: list<string>,
     *     theta: array<string, int|string|null>,
     *     theta_applied: bool,
     * }
     */
    public function toArray(): array
    {
        $pertinence = array_map(static fn (Term $term): array => $term->toArray(), $this->pertinence);
        ksort($pertinence, \SORT_STRING);

        return [
            'all' => self::sortedIds($this->all),
            'flexibility' => $this->flexibility(),
            'pertinence' => $pertinence,
            'retained' => self::sortedIds($this->retained),
            'retained_unrated' => self::sortedIds($this->unrated()),
            'theta' => $this->theta->isAvailable()
                ? ['band' => $this->theta->band()?->value, 'level' => $this->theta->level()]
                : ['unavailable' => $this->theta->reason()],
            'theta_applied' => $this->thetaApplied(),
        ];
    }

    /**
     * @param list<Option> $options
     *
     * @return list<string> les `id()`, dans l'ordre de la liste
     *
     * @throws \InvalidArgumentException une option répétée
     */
    private static function idsOf(array $options, string $space): array
    {
        $ids = array_map(static fn (Option $option): string => $option->group->id(), $options);
        $repeated = array_unique(array_diff_assoc($ids, array_unique($ids)));
        if ([] !== $repeated) {
            throw new \InvalidArgumentException(sprintf(
                'An option appears once in %s: %s is repeated.',
                $space,
                implode(', ', $repeated),
            ));
        }

        return $ids;
    }

    /**
     * @param list<string>        $allIds
     * @param array<string, Term> $pertinence
     */
    private static function assertPertinence(array $allIds, array $pertinence): void
    {
        $missing = array_diff($allIds, array_keys($pertinence));
        if ([] !== $missing) {
            throw new \InvalidArgumentException(sprintf(
                'Every option of A(S) has a pertinence, unavailable when unknown, never omitted: %s has none.',
                implode(', ', $missing),
            ));
        }
        $unknown = array_diff(array_keys($pertinence), $allIds);
        if ([] !== $unknown) {
            throw new \InvalidArgumentException(sprintf(
                'A pertinence rates an option of A(S): %s is not offered.',
                implode(', ', $unknown),
            ));
        }
    }

    /**
     * @param list<Option> $options
     *
     * @return list<string>
     */
    private static function sortedIds(array $options): array
    {
        $ids = array_map(static fn (Option $option): string => $option->group->id(), $options);
        sort($ids, \SORT_STRING);

        return $ids;
    }
}
