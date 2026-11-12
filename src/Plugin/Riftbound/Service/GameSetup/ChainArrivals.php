<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Evaluation\Term;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Belief\BeliefService;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicStep;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionCandidate;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationInputs;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StateEvaluator;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;

/**
 * **Une option jouée sur une copie, et ce qu'on lit à son arrivée** (task E3/3.6) — ADR 0103 : l'arbitre joue, la
 * décision lit. Pour chaque option, son **représentant** (`Option::representative()`, la première action de l'offre)
 * est joué par {@see CopyStep::step()} — le pas de `RiftboundLookahead` : taper d'abord, jouer, avancer jusqu'à
 * retomber —, puis :
 *
 * - l'état d'arrivée est **projeté pour le siège** et ajouté à son historique public comme un pas de plus
 *   (`#un-pas-de-plus`), et la Connaissance est **étendue** de ce pas (`BeliefService::extend()`), jamais
 *   reconstruite ;
 * - les termes d'arrivée sont ceux de `StateEvaluator` sur ce contexte, avec `removed` (`ChainLineCosts#retirees`) et
 *   les Plays servables du siège — ni `D(S)` ni audit à l'arrivée : `flexibility`, `pressure` et `alignment` y restent
 *   les aveux `requires:*` de l'évaluateur ;
 * - le coût (`ChainLineCosts#le-sens`) et les `features` de l'étage 4 (`#features`).
 *
 * <a id="un-pas-de-plus"></a>
 * ## Un pas de plus, au rang suivant
 *
 * Le pas d'arrivée porte le rang de la décision plus un : il n'existe dans aucune session (le plateau d'une copie
 * n'appartient à personne, `RiftboundLookahead#un-pas-de-sequence`), et le snapshot qui le projette est **détaché** —
 * jamais ajouté à la session ni persisté. Une partie déclarée (graine `null`) se projette sous une graine de lecture,
 * jamais tirée, la stance de `ScenarioRunner#une-graine-pour-lire`.
 *
 * <a id="features"></a>
 * ## Les `features` de l'étage 4
 *
 * Celles de l'action représentante (`OfferedAction::$features`, les `ActionFeature` que `BestScoreMainPhasePolicy`
 * lit), puis les `StateReading` de l'arrivée (`RiftboundLookahead::readings()`, que `BestAfterStatePolicy` lit).
 * **Une clef commune aux deux vocabulaires (`might`) garde la valeur de l'action** : c'est ce que le profil
 * `uniform` pondère aujourd'hui.
 *
 * <a id="refusee-sur-la-copie"></a>
 * ## Une option que le moteur refuse sur la copie
 *
 * Elle reste une option de `A(S)` (la vue exige une candidate par option) : arrivée vide, coût entièrement `null`
 * (`ChainLineCosts::unread()`), `features` de l'action seules. La pertinence la compte alors parmi les termes ignorés.
 */
final readonly class ChainArrivals
{
    /** `#un-pas-de-plus` — la graine d'un snapshot détaché que la projection lit, jamais tirée. */
    public const READING_SEED = 0;

    public function __construct(
        private CopyStep $lookahead,
        private RiftboundSessionProjection $projection,
        private BeliefService $beliefs,
        private StateEvaluator $evaluator,
        private ChainLineCosts $costs,
        private RiftboundLookahead $readings,
    ) {
    }

    /** @param CopyBudget|null $budget la copie d'arrivée y est comptée, jamais refusée (`CopyBudget#ce-qui-compte`) */
    public function candidate(
        ChainPosition $position,
        Option $option,
        MainPhaseView $offer,
        ?CopyBudget $budget = null,
    ): OptionCandidate {
        $actionId = $option->representative();
        $features = self::actionFeatures($offer, $actionId);
        $budget?->arrival();
        $after = $this->lookahead->step($position->session, $position->board, $position->seat, $actionId);
        if (null === $after) {
            return new OptionCandidate($option, [], ChainLineCosts::unread(), $features);
        }
        $arrival = $this->arrivalTerms($position, $after);

        return new OptionCandidate(
            $option,
            $arrival,
            $this->costs->vector($position->board, $after, $position->seat, $position->state, $arrival),
            [...$this->readings->readings($after, $position->seat), ...$features],
        );
    }

    /** `#un-pas-de-plus` — un plateau projeté pour le siège, au rang donné, par un snapshot détaché. */
    public function step(GameSession $session, Boardgame $board, int $rank, int $seat): PublicStep
    {
        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
        $state['rngSeed'] ??= self::READING_SEED;
        $snapshot = (new GameSnapshot())
            ->setSequence($rank)
            ->setState($state)
            ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
            ->setTurnNumber($board->turnNumber())
            ->setPhase($board->currentPhase()->value)
        ;

        return new PublicStep($rank, $this->projection->project($session, $snapshot, $seat));
    }

    /** @return array<string, Term> */
    private function arrivalTerms(ChainPosition $position, Boardgame $after): array
    {
        $step = $this->step($position->session, $after, $position->history->last()->rank + 1, $position->seat);
        $history = new PublicHistory($position->seat, [...$position->history->steps, $step]);

        return $this->evaluator->evaluate(
            $this->extended($position->context, $step),
            $history,
            $after->modeParameters(),
            $after->clock(),
            new EvaluationInputs(
                removedCardIds: $this->costs->removed($position->board, $after, $position->opponent()),
                servablePlays: $position->servable,
            ),
        );
    }

    private function extended(PlayGameContext $context, PublicStep $step): PlayGameContext
    {
        return new PlayGameContext(
            $context->seatIndex,
            $context->boxes,
            $context->ownDecklist,
            $this->beliefs->extend($context->knowledge, $step),
            $context->projection,
            $context->has(InformationBox::OpponentDecklist) ? $context->opponentDecklist() : null,
            $context->hasDeckIndex() ? $context->deckIndex() : null,
            $context->hasPlaybook() ? $context->playbook() : null,
            $context->hasClassification() ? $context->classification() : null,
        );
    }

    /** @return array<string, float> */
    private static function actionFeatures(MainPhaseView $offer, string $actionId): array
    {
        foreach ($offer->actions as $action) {
            if ($action->id === $actionId) {
                return $action->features;
            }
        }

        return [];
    }
}
