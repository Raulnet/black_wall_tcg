<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Battle\UnknownPowers;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Play\UnknownCosts;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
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
 * `unknownCosts` names, once each, the hand cards a Main request left out of its offer because the corpus does not
 * print their cost (`Play/UnknownCosts`, reason `cost_not_printed`) — identity → card number. `unknownPowers` names,
 * once each, the Leaders and Characters on the field at a Main request whose power the corpus does not print, kept
 * out of every battle by the PROVISIONAL restriction of `Battle/AttackRights` (`Battle/UnknownPowers`, reason
 * `power_not_printed`) — identity → card number.
 */
#[Draft]
final readonly class Tally
{
    /**
     * @param array<string, int>    $answersByKind the answers given, by action kind
     * @param array<int, int>       $factsPerTurn  the facts recorded, by the turn they were recorded on (0: setup)
     * @param array<string, string> $unknownCosts  identity → card number
     * @param array<string, string> $unknownPowers identity → card number
     */
    public function __construct(
        public int $answers = 0,
        public array $answersByKind = [],
        public int $bufferAnswers = 0,
        public array $factsPerTurn = [],
        public array $unknownCosts = [],
        public array $unknownPowers = [],
    ) {
    }

    /** An offer about to be answered: on a Main request, the cards it left out for an unprinted cost or power. */
    public function seen(GameState $state, Offer $offer, UnknownCosts $costs, UnknownPowers $powers): self
    {
        if (RequestKind::Main !== $offer->request->kind) {
            return $this;
        }
        $unknown = $this->unknownCosts;
        $ids = $costs->inHand($state, $offer->request->seat);
        foreach ($state->seat($offer->request->seat)->zone(ZoneKind::Hand)->cards as $card) {
            if (in_array($card->id, $ids, true)) {
                $unknown[$card->id] = $card->cardNumber;
            }
        }
        ksort($unknown, SORT_STRING);

        return new self(
            $this->answers,
            $this->answersByKind,
            $this->bufferAnswers,
            $this->factsPerTurn,
            $unknown,
            self::powers($state, $powers, $this->unknownPowers),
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

    /** An answer accepted on `$turn`, which recorded `$facts` facts (zero for a gesture of the buffer). */
    public function answered(string $kind, int $turn, int $facts): self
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
        );
    }
}
