<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * <a id="la-suivante"></a>
 * **The request to come of a « look, keep, place the rest »** (one-piece E5/4.23.2, ADR 0485 point 1), served in
 * `awaiting.next` of the FIRST of its two requests — a VIEW, the stance of `OnePieceEffectRequest`: nothing of it enters
 * a snapshot, a fact or a trace, and no policy reads it.
 *
 * The engine keeps its two requests, in the order the rules give them (1.3.7: keep, THEN place the rest; 3.1.7: the
 * order chosen when the cards are placed): the rest is only known once the first step is applied. What a screen needs to
 * lay the one window « Hand · Top · Bottom » out at once is that rest, its boxes and their bounds — so, for every
 * enumerated answer of a `target` request whose candidates are all cards of the asked seat's deck (the cards looked),
 * the answer is applied to a COPY of the state (`Referee::answer()`), its imposed steps taken up to rest
 * (`Referee::step()`), and the request then pending is served as the projection will serve it (its own `next` null:
 * an arrangement is not answered by enumeration) — when it is the
 * arrangement of the same effect (`arrangements` not empty): `{answer, awaiting, arrangements}`. An answer that leads
 * elsewhere (a rest of one card placed without a question, a request that comes in between — the discard of a sixth
 * Character, 3.7.6.1 —, the effect over) is `{answer, awaiting: null, arrangements: []}`; `next` is null when no answer
 * leads to such an arrangement, for a request served as an arrangement (its answers are not enumerated), and to a
 * reader the effect's card is hidden from.
 *
 * It is exact by construction: the copy is what the referee will do with that answer. The screen decides nothing — it
 * reads the entry of the answer it is about to send, then sends the second answer once the second request is served.
 */
final readonly class OnePieceNextRequest
{
    private const int STEPS = 10000;

    public function __construct(private Referee $referee, private OnePieceEffectRequest $request)
    {
    }

    /**
     * @param array<string, mixed> $awaiting the request as `OnePieceEffectRequest` serves it
     *
     * @return list<array{answer: string, awaiting: array<string, mixed>|null, arrangements: list<array<string, mixed>>}>|null
     */
    public function of(array $awaiting, Offer $offer, GameState $state, ?int $forSeat): ?array
    {
        $current = $state->resolution->current?->effect;
        if (null === $current || true === ($awaiting['source']['hidden'] ?? false) || !self::looks($offer, $state)) {
            return null;
        }
        $next = [];
        foreach ($offer->actions as $action) {
            $next[] = $this->entry($state, $current, $offer->request->seat, $action->id, $forSeat);
        }

        return [] === array_filter(array_column($next, 'awaiting')) ? null : $next;
    }

    /**
     * The request `$actionId` leads to, when it is the arrangement of the same effect.
     *
     * @return array{answer: string, awaiting: array<string, mixed>|null, arrangements: list<array<string, mixed>>}
     */
    private function entry(GameState $state, QueuedEffect $current, int $seat, string $actionId, ?int $forSeat): array
    {
        $after = $this->rest($state, $seat, $actionId);
        $then = null === $after ? null : $this->referee->offer(new LiveGame($after));
        if (null === $after || null === $then || RequestKind::Target !== $then->request->kind
            || [] === $then->arrangements || !self::same($current, $after->resolution->current?->effect)) {
            return ['answer' => $actionId, 'awaiting' => null, 'arrangements' => []];
        }

        return [
            'answer' => $actionId,
            'awaiting' => [ // an arrangement: its own `next` is null (`looks()`)
                ...$this->request->served($then->request->toArray(), $then, $after, $forSeat),
                'next' => null,
            ],
            'arrangements' => array_map(static fn (Arrangement $one): array => $one->toArray(), $then->arrangements),
        ];
    }

    /** A `target` request answered by enumeration, every card it designates in the asked seat's deck. */
    private static function looks(Offer $offer, GameState $state): bool
    {
        if (RequestKind::Target !== $offer->request->kind || [] === $offer->actions || [] !== $offer->arrangements) {
            return false;
        }
        $designated = array_merge([], ...array_map(static fn ($action): array => $action->designates, $offer->actions));

        return [] !== $designated
            && [] === array_diff($designated, $state->seat($offer->request->seat)->zone(ZoneKind::Deck)->ids());
    }

    private static function same(QueuedEffect $current, ?QueuedEffect $then): bool
    {
        return null !== $then && $then->card === $current->card && $then->effect === $current->effect;
    }

    /** The state `$actionId` leads to once its imposed steps are taken, null when the offer refuses it. */
    private function rest(GameState $state, int $seat, string $actionId): ?GameState
    {
        $ruling = $this->referee->answer(new LiveGame($state), $seat, $actionId);
        if (!$ruling->verdict->isAccepted()) {
            return null;
        }
        $after = $ruling->game->state;
        for ($steps = 0; null !== ($step = $this->referee->step($after)); ++$steps) {
            if (self::STEPS < $steps) {
                throw new \LogicException('An imposed run that does not come to rest.');
            }
            $after = $step->state;
        }

        return $after;
    }
}
