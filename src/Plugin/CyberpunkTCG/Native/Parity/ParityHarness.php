<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Parity;

use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredAnswers;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Engine\Concession;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Measure\GameMeasure;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupStep;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnStep;

/**
 * <a id="le-harnais"></a>
 * The harness of parity — cyberpunk E11/1.6, ADR 0725 (« action par action pour le suivi et les tests »): it replays a
 * game on the PHP engine, which is the reference, and at each move sends the Rust service the same state:
 *
 * - the **origin** of a game — `origin` with its two lists and its seed, or its declaration, PHP's `GameOrigin`
 *   expected; a game posed from a state has none (cyberpunk E12/2.1);
 * - each **imposed step** PHP takes — `advance` on the state before it, PHP's `StepTaken` and the state after expected;
 * - each **request open** — `legal-actions` on the state at rest, PHP's `Offer` expected;
 * - each **decision** — `decide` with the seat asked and its behaviour, or the rank of its declared answer, what PHP
 *   chooses expected (cyberpunk E12/2.2);
 * - each **concession** the state at rest allows — `concede` for the seat asked, then for its Rival, PHP's
 *   `Concession::of()` expected (cyberpunk E12/3.4); the game itself goes on, nobody has conceded it;
 * - each **answer** — `answer` with the seat and the action the game answers (`baseline`, `random`, or the
 *   declaration of a fixture), PHP's accepted `Answer` expected;
 * - each **game with a seed, whole** — `play` once it has ended, PHP's origin, facts, end and fingerprint expected.
 *
 * The game goes on with PHP's result whatever the service answered: the Rust engine never steers the replay. The
 * harness then proves it played THAT game — a measured game's fingerprint begins with the twelve characters
 * `measure.md` publishes, each recorded point of a fixture is the state at its rank —, or throws: a register counted
 * on another game would be a false register.
 */
final readonly class ParityHarness
{
    public function __construct(private ParityJudge $judge, private ParityRegister $register)
    {
    }

    /** @throws \App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable */
    public function play(ParityGame $game): void
    {
        $this->judge->begin($game->name);
        $declared = null === $game->declaration ? 'null' : ParityBodies::json($game->declaration->toArray());
        $replay = new ParityReplay($game->origin);
        $this->origin($game, $replay, $declared);
        $reached = self::point($game, $replay);
        while (null === $replay->state->result) {
            if ($replay->state->turn > GameMeasure::MAX_TURNS) {
                throw new \LogicException(sprintf(
                    '%s : aucune fin après %d tours.',
                    $game->name,
                    GameMeasure::MAX_TURNS,
                ));
            }
            $step = $game->referee->advance($replay->state);
            if (null !== $step) {
                $this->step($step, $replay, $declared);
            } else {
                // L'état est au repos : `advance` y rend `{"step":null,"skipped":[],"state":…}` (fiche 4.1),
                // comparé à l'octet avant que le siège demandé ne réponde.
                $this->rest($replay, $declared);
                $this->concessions($replay);
                if (!$this->answer($game, $replay, $declared)) {
                    break; // a declared game: its declaration has no answer left for the seat asked
                }
            }
            $reached += self::point($game, $replay);
        }
        if ($reached !== \count($game->points)) {
            throw new \LogicException(sprintf(
                '%s : %d point(s) enregistré(s) sur %d atteints à leur rang ; le harnais ne rejoue pas cette fixture.',
                $game->name,
                $reached,
                \count($game->points),
            ));
        }
        if (null !== $game->play) {
            $this->whole($game, $game->play, $replay);
        }
        $this->register->game($game->kind);
    }

    private function origin(ParityGame $game, ParityReplay $replay, string $declared): void
    {
        if (null === $game->decks) {
            return;
        }
        $this->judge->judge(
            'origin',
            ParityBodies::origin($game->decks, $game->origin->seed, $declared),
            ParityBodies::originated($replay->origin),
            [['game', 'origin']],
            $replay->rank,
        );
    }

    private function step(StepTaken $step, ParityReplay $replay, string $declared): void
    {
        $after = ParityBodies::json($step->state->toArray());
        $family = match (true) {
            $step->step instanceof SetupStep => 'setup_step',
            $step->step instanceof TurnStep => 'turn_step',
            $step->step instanceof EffectStep => 'effect_step',
            default => throw new \LogicException('Un pas imposé hors des trois familles : ' . $step->step->value),
        };
        $lines = [[$family, $step->step->value]];
        if (EffectStep::ResolveInstruction === $step->step && isset($step->revealed['verb'])) {
            $lines[] = ['verb', (string) $step->revealed['verb']];
        }
        $this->judge->judge(
            'advance',
            ParityBodies::advance($replay->json, $declared),
            ParityBodies::stepTaken($step, $after),
            $lines,
            $replay->rank,
        );
        $entry = '{"step":' . ParityBodies::json($step->toArray()) . ',"state":' . $after . '}';
        $replay->moved($step->state, $after, $entry);
    }

    /* The state AT REST: `advance` on it renders `{"step":null,"skipped":[],"state":…}` (fiche 4.1), compared to the
     * byte before the seat asked answers. `Referee::advance()` returns `null` there; no PHP encoder writes the
     * shape, `ParityBodies::atRest()` writes it from that `null` and `http.md`.
     */
    private function rest(ParityReplay $replay, string $declared): void
    {
        $this->judge->judge(
            'advance',
            ParityBodies::advance($replay->json, $declared),
            ParityBodies::atRest($replay->json),
            [['rest', 'advance']],
            $replay->rank,
        );
    }

    private function concessions(ParityReplay $replay): void
    {
        foreach ([0, 1] as $seat) {
            $asked = $seat === $replay->state->request?->seat;
            $this->judge->judge(
                'concede',
                ParityBodies::concede($replay->json, $seat),
                ParityBodies::conceded(Concession::of($replay->state, $seat)),
                [['concession', $asked ? 'asked' : 'not_asked']],
                $replay->rank,
            );
        }
    }

    /** The seat asked answers: `legal-actions`, then `answer`; `false` when a fixture's declaration has no more. */
    private function answer(ParityGame $game, ParityReplay $replay, string $declared): bool
    {
        $offer = $game->referee->offer($replay->state);
        if (null === $offer) {
            return null !== $game->declaration
                ? false
                : throw new \LogicException($game->name . ' : le moteur ne demande rien.');
        }
        // L'offre est jugée AVANT que le répondant ne réponde (review 4.1, P3) : une partie posée, dont le
        // répondant n'a aucune réponse, voit quand même l'offre de sa première demande comparée à l'octet —
        // le harnais compare plus, jamais moins.
        $this->judge->judge(
            'legal-actions',
            ParityBodies::legalActions($replay->json),
            ParityBodies::offer($offer),
            [['request', $offer->request->kind->value]],
            $replay->rank,
        );
        $seat = $offer->request->seat;
        $decision = ($game->answerer)($replay->state, $offer, $replay->log);
        $this->decide($game, $replay, $declared, $seat, $decision);
        if (null === $decision) {
            return false;
        }
        [$actionId] = $decision;
        $answer = $game->referee->answer($replay->state, $seat, $actionId);
        $fact = $answer->fact ?? throw new \LogicException(sprintf(
            '%s, rang %d : « %s » refusé par le moteur PHP (%s).',
            $game->name,
            $replay->rank,
            $actionId,
            $answer->verdict->reason,
        ));
        $after = ParityBodies::json($answer->state->toArray());
        $this->judge->judge(
            'answer',
            ParityBodies::answer($replay->json, $declared, $seat, $actionId),
            ParityBodies::answered($answer, $after),
            [['action', $fact->action->kind->value]],
            $replay->rank,
        );
        $entry = '{"fact":' . ParityBodies::json($fact->toArray()) . ',"state":' . $after . '}';
        $replay->moved($answer->state, $after, $entry, $fact);

        return true;
    }

    /**
     * What the seat asked decides (cyberpunk E12/2.2), before it is applied: by the behaviour of a measured game, by the
     * declaration of a declared one, its `null` included when it has no answer left. A posed game has neither.
     *
     * @param array{0: string, 1: string}|null $decision
     */
    private function decide(
        ParityGame $game,
        ParityReplay $replay,
        string $declared,
        int $seat,
        ?array $decision,
    ): void {
        if (null === $game->behaviour && null === $game->declaration) {
            return;
        }
        $answered = null === $game->declaration ? null : DeclaredAnswers::rank($replay->log, $seat);
        $this->judge->judge(
            'decide',
            ParityBodies::decide($replay->json, $declared, $seat, $game->behaviour, $answered),
            ParityBodies::decided($decision),
            [['decision', $decision[1] ?? ParityRegister::NOTHING_DECLARED]],
            $replay->rank,
        );
    }

    /**
     * The measured game proven THE measured game, then `play` on its two lists, its seed and its behaviour. A game of
     * `random` has no published fingerprint (`null`): the one PHP computes here is what `play` must give.
     *
     * @param array{decks: list<array{name: string, list: string}>, seed: int} $play
     */
    private function whole(ParityGame $game, array $play, ParityReplay $replay): void
    {
        $fingerprint = $replay->fingerprint();
        $published = $game->fingerprint;
        if (null !== $published && ('' === $published || !str_starts_with($fingerprint, $published))) {
            throw new \LogicException(sprintf(
                '%s : empreinte %s, le rapport suivi publie %s ; le harnais ne rejoue pas la partie mesurée.',
                $game->name,
                substr($fingerprint, 0, 12),
                $published ?: 'rien',
            ));
        }
        $this->judge->judge(
            'play',
            ParityBodies::play($play, $game->behaviour),
            ParityBodies::played(
                $replay->origin,
                '[' . implode(',', $replay->facts) . ']',
                $replay->json,
                $fingerprint,
            ),
            [['game', 'play']],
            $replay->rank,
        );
    }

    /** 1 when the replay stands on a recorded point of its fixture, its state the recorded one; throws if not. */
    private static function point(ParityGame $game, ParityReplay $replay): int
    {
        if (!isset($game->points[$replay->rank])) {
            return 0;
        }
        if ($game->points[$replay->rank] !== $replay->json) {
            throw new \LogicException(sprintf(
                '%s : au rang %d, l\'état rejoué n\'est pas le point enregistré.',
                $game->name,
                $replay->rank,
            ));
        }

        return 1;
    }
}
