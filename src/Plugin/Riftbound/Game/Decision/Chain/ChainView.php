<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;

/**
 * **Ce que la politique de la chaîne lit** — guideline §7.5 : la chaîne « *lit des vues et le Snapshot de l'IA,
 * jamais le plateau* » ; ADR 0065 : la décision lit une **vue** construite par l'arbitre ; cadrage E3, bloc E : par
 * option son groupe, les termes de son état d'arrivée et son vecteur de coût ; pour l'état ses termes, `θ`, les valeurs
 * du deck, les poids, la graine ; les portes, leurs résultats.
 *
 * <a id="porte"></a>
 * ## Une vue porte, elle ne calcule pas
 *
 * Aucune méthode ici ne lit, ne compare ni ne filtre : la construction est `ChainViewFactory` (E3/3.6), la lecture
 * `ChainMainPhasePolicy` (E3/2.18). La vue refuse seulement ce qui se contredirait :
 *
 * - les options portées (`options`) et `A(S)` regroupé (`space->all`) ont **le même ensemble** d'identifiants de
 *   groupe ({@see OptionGroup::id()}), dans les deux sens — une option sans candidate ne se comparerait pas, une
 *   candidate hors de `A(S)` serait une option que l'offre ne fait pas ; une candidate répétée se refuse ;
 * - `decisionNumber` est un rang : jamais négatif ;
 * - `activePlay` est le premier des `servedPlays`, ou `null` quand aucun n'est servi (`#e3-5`) ;
 * - les termes de `state` sont clefés comme ceux d'une arrivée ({@see OptionCandidate} `#arrivee`).
 *
 * `seed` `null` est accepté : un scénario se joue sans graine, et le recours devient alors « première option » d'un
 * ordre stable (⚖️ E3-7).
 *
 * <a id="e3-5"></a>
 * ## Le Play actif, sans portefeuille — ⚖️ E3-5
 *
 * En E3, un plan viable est un Play servi par l'index du deck du siège dont les préconditions de l'étape courante
 * tiennent sur les faits publics ; `servedPlays` les liste dans l'ordre du Playbook, et « le Play actif » est le
 * premier d'entre eux. E4 remplace cette lecture par le portefeuille, par insertion, sans changer la forme de la vue.
 *
 * <a id="isolation"></a>
 * ## Aucun objet du moteur
 *
 * Rien de ce que la vue atteint n'est un `Boardgame`, un `GameSession`, un `GameSnapshot`, un `CardInstance` ni un
 * service : `PolicyViewIsolationTest` le vérifie sur les types déclarés et sur une instance, récursivement.
 */
final readonly class ChainView
{
    /**
     * @param list<OptionCandidate> $options      une candidate par option de `A(S)`, dans l'ordre de l'offre
     * @param array<string, Term>   $state        les termes de l'état courant (`OptionCandidate.php#arrivee`)
     * @param list<string>          $servedPlays  `#e3-5`, dans l'ordre du Playbook
     *
     * @throws \InvalidArgumentException `#porte`
     */
    public function __construct(
        public MainPhaseView $main,
        public array $options,
        public array $state,
        public DecisionSpace $space,
        public GateResults $gates,
        public DeckValues $deck,
        public SeatWeights $weights,
        public ?int $seed,
        public int $decisionNumber,
        public DecisionVersions $versions,
        public ?string $activePlay,
        public array $servedPlays,
    ) {
        self::assertSameOptions($options, $space);
        OptionCandidate::assertTerms($state, 'state');
        if ($decisionNumber !== abs($decisionNumber)) {
            throw new \InvalidArgumentException(sprintf(
                'The decision number is a rank, never negative: %d.',
                $decisionNumber,
            ));
        }
        self::assertActivePlay($activePlay, $servedPlays);
    }

    /**
     * La candidate d'une option, par {@see OptionGroup::id()}.
     *
     * @throws \InvalidArgumentException un identifiant qu'aucune option ne porte
     */
    public function candidate(string $groupId): OptionCandidate
    {
        foreach ($this->options as $candidate) {
            if ($candidate->id() === $groupId) {
                return $candidate;
            }
        }

        throw new \InvalidArgumentException(sprintf('No option of this view is grouped as %s.', $groupId));
    }

    /**
     * @param list<OptionCandidate> $options
     */
    private static function assertSameOptions(array $options, DecisionSpace $space): void
    {
        $ids = array_map(static fn (OptionCandidate $candidate): string => $candidate->id(), $options);
        $repeated = array_unique(array_diff_assoc($ids, array_unique($ids)));
        if ([] !== $repeated) {
            throw new \InvalidArgumentException(sprintf(
                'An option has one candidate: %s is repeated.',
                implode(', ', $repeated),
            ));
        }
        $offered = array_map(static fn (Option $option): string => $option->group->id(), $space->all);
        $notOffered = array_diff($ids, $offered);
        $notCarried = array_diff($offered, $ids);
        if ([] !== $notOffered || [] !== $notCarried) {
            throw new \InvalidArgumentException(sprintf(
                'The candidates are the options of A(S): not offered [%s], without candidate [%s].',
                implode(', ', $notOffered),
                implode(', ', $notCarried),
            ));
        }
    }

    /**
     * @param list<string> $servedPlays
     */
    private static function assertActivePlay(?string $activePlay, array $servedPlays): void
    {
        $first = [] === $servedPlays ? null : $servedPlays[array_key_first($servedPlays)];
        if ($activePlay !== $first) {
            throw new \InvalidArgumentException(sprintf(
                'The active play is the first served play, or none when none is served: "%s" given, "%s" expected.',
                $activePlay ?? 'none',
                $first ?? 'none',
            ));
        }
    }
}
