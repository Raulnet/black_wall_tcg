<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Cost\UnofferedActivations;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * What a game counted while it was played — what the log of facts cannot say afterwards.
 *
 * <a id="reponses-sans-fait"></a>
 * **An answer is not a fact.** The answers that recorded NO fact (`bufferAnswers`: opening a payment, its gestures,
 * declining the play) are counted apart: that number is what ADR 0224 keeps out of the log. The facts themselves are
 * counted from the log (`DraftTrace`), by turn here, since a fact does not carry its turn.
 *
 * `unoffered` names, once each (keyed `{card} {effect}`, the first gap seen kept), the `[Activation : Principale]` a
 * Main request left out because the engine could not execute it, and the `[Contre]` of the Events of the hand of the
 * seat asked, which a Counter step would leave out for the same reason (`Cost/UnofferedActivations`).
 *
 * <a id="les-effets"></a>
 * `offers` keeps the size of every offer about to be answered (`OfferSizes`, fiche 5.1), never written into a trace.
 *
 * `effects` gathers, fact after fact, what became of each effect whose window opened (E5-8): the state keeps only
 * those of its last fact (`State/EffectResolution`), so the trace is where a game says what it did not do.
 */
#[Draft]
final readonly class Tally
{
    /**
     * @param array<string, int>    $answersByKind the answers given, by action kind
     * @param array<int, int>       $factsPerTurn  the facts recorded, by the turn they were recorded on (0: setup)
     * @param list<EffectOutcome>   $effects       what became of each effect whose window opened, in game order
     * @param array<string, array{number: string, cause: string, missing: string, node: string|null}> $unoffered
     *                                             `{card} {effect}` → the activation the engine did not offer, and why
     */
    public function __construct(
        public int $answers = 0,
        public array $answersByKind = [],
        public int $bufferAnswers = 0,
        public array $factsPerTurn = [],
        public array $effects = [],
        public array $unoffered = [],
        public OfferSizes $offers = new OfferSizes(),
    ) {
    }

    /**
     * An offer about to be answered: on a Main request, the `[Activation : Principale]` and the `[Contre]` it left out
     * for a gap of the engine (`Cost/UnofferedActivations`).
     */
    public function seen(GameState $state, Offer $offer, ?UnofferedActivations $activations = null): self
    {
        $sizes = $this->offers->seen($offer);
        if (RequestKind::Main !== $offer->request->kind) {
            return new self(
                $this->answers,
                $this->answersByKind,
                $this->bufferAnswers,
                $this->factsPerTurn,
                $this->effects,
                $this->unoffered,
                $sizes,
            );
        }
        $seat = $offer->request->seat;
        $unoffered = $this->unoffered + ($activations?->inPlay($state, $seat) ?? [])
            + ($activations?->inHand($state, $seat) ?? []);
        ksort($unoffered, SORT_STRING);

        return new self(
            $this->answers,
            $this->answersByKind,
            $this->bufferAnswers,
            $this->factsPerTurn,
            $this->effects,
            $unoffered,
            $sizes,
        );
    }

    /**
     * An answer accepted on `$turn`, which recorded `$facts` facts (zero for a gesture of the buffer), and what the
     * effects its fact opened became (`State/EffectResolution::$outcomes`, emptied before each fact).
     *
     * @param list<EffectOutcome> $outcomes
     */
    public function answered(string $kind, int $turn, int $facts, array $outcomes = []): self
    {
        $byKind = $this->answersByKind;
        $byKind[$kind] = ($byKind[$kind] ?? 0) + 1;
        ksort($byKind, SORT_STRING);
        $perTurn = $this->factsPerTurn;
        $perTurn[$turn] = ($perTurn[$turn] ?? 0) + $facts;

        return new self(
            $this->answers + 1,
            $byKind,
            $this->bufferAnswers + (0 === $facts ? 1 : 0),
            $perTurn,
            [...$this->effects, ...(0 === $facts ? [] : $outcomes)],
            $this->unoffered,
            $this->offers,
        );
    }
}
