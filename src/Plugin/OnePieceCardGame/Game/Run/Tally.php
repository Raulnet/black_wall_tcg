<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Battle\UnknownPowers;
use App\Plugin\OnePieceCardGame\Game\Cost\UnofferedActivations;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Play\UnknownCosts;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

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
 * `unknownCosts` names, once each, the hand cards a Main request left out of its offer because the corpus does not
 * print their cost (`Play/UnknownCosts`, reason `cost_not_printed`) — identity → card number. `unknownPowers` names,
 * once each, the Leaders and Characters on the field at a Main request whose power the corpus does not print, kept
 * out of every battle by the PROVISIONAL restriction of `Battle/AttackRights` (`Battle/UnknownPowers`, reason
 * `power_not_printed`) — identity → card number.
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
     * @param array<string, string> $unknownCosts  identity → card number
     * @param array<string, string> $unknownPowers identity → card number
     * @param list<EffectOutcome>   $effects       what became of each effect whose window opened, in game order
     * @param array<string, array{number: string, cause: string, missing: string, node: string|null}> $unoffered
     *                                             `{card} {effect}` → the activation the engine did not offer, and why
     */
    public function __construct(
        public int $answers = 0,
        public array $answersByKind = [],
        public int $bufferAnswers = 0,
        public array $factsPerTurn = [],
        public array $unknownCosts = [],
        public array $unknownPowers = [],
        public array $effects = [],
        public array $unoffered = [],
        public OfferSizes $offers = new OfferSizes(),
    ) {
    }

    /**
     * An offer about to be answered: on a Main request, the cards it left out for an unprinted cost or power, and the
     * `[Activation : Principale]` it left out for a gap of the engine (`Cost/UnofferedActivations`).
     */
    public function seen(
        GameState $state,
        Offer $offer,
        UnknownCosts $costs,
        UnknownPowers $powers,
        ?UnofferedActivations $activations = null,
    ): self {
        $sizes = $this->offers->seen($offer);
        if (RequestKind::Main !== $offer->request->kind) {
            return new self(
                $this->answers,
                $this->answersByKind,
                $this->bufferAnswers,
                $this->factsPerTurn,
                $this->unknownCosts,
                $this->unknownPowers,
                $this->effects,
                $this->unoffered,
                $sizes,
            );
        }
        $unknown = $this->unknownCosts;
        $ids = $costs->inHand($state, $offer->request->seat);
        foreach ($state->seat($offer->request->seat)->zone(ZoneKind::Hand)->cards as $card) {
            if (in_array($card->id, $ids, true)) {
                $unknown[$card->id] = $card->cardNumber;
            }
        }
        ksort($unknown, SORT_STRING);
        $seat = $offer->request->seat;
        $unoffered = $this->unoffered + ($activations?->inPlay($state, $seat) ?? [])
            + ($activations?->inHand($state, $seat) ?? []);
        ksort($unoffered, SORT_STRING);

        return new self(
            $this->answers,
            $this->answersByKind,
            $this->bufferAnswers,
            $this->factsPerTurn,
            $unknown,
            self::powers($state, $powers, $this->unknownPowers),
            $this->effects,
            $unoffered,
            $sizes,
        );
    }

    /**
     * @param array<string, string> $known the cards already named
     *
     * @return array<string, string>
     */
    private static function powers(GameState $state, UnknownPowers $powers, array $known): array
    {
        $ids = $powers->onField($state);
        foreach ($state->seats as $seat) {
            foreach ($seat->cardsById() as $id => $card) {
                if (in_array($id, $ids, true)) {
                    $known[$id] = $card->cardNumber;
                }
            }
        }
        ksort($known, SORT_STRING);

        return $known;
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
            $this->unknownCosts,
            $this->unknownPowers,
            [...$this->effects, ...(0 === $facts ? [] : $outcomes)],
            $this->unoffered,
            $this->offers,
        );
    }
}
