<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;

/**
 * What a screen must be able to say of a request an EFFECT poses (one-piece E5/4.23), served in `awaiting` beside its
 * four keys — a VIEW of the offer and of the state, the stance of `LegalAction::$idle`: nothing of it enters a
 * snapshot, a fact or a trace, and no policy reads it.
 *
 * <a id="les-clefs"></a>
 * For a `target`, `choice` or `order` request:
 *
 * - `source: {card, effect, text}` — the effect resolving (`resolution.current`), `text` the English text of that
 *   effect as its artefact cuts it (`source.text`; no French exists at that grain); null for the request of a
 *   replacement (a K.O. or a damage waiting for it, one-piece E5/4.27) and for `order`. A card the reader does not see
 *   is named by its place, `hidden: true`, without `effect` nor `text`;
 * - `upTo` — whether the offer allows fewer than `amount` (« Ne rien choisir », a smaller size): the number is a
 *   ceiling;
 * - `declinable` — whether the offer carries an answer that declines (`ActionKind::declines()`);
 * - `zones: [{key, min, max, ranked}]` — the boxes of each arrangement, the shape of the `OpLook` window: `chosen`
 *   for an ordered choice or an arrangement without sides, `top` and `bottom` for one with sides; empty without one;
 * - `entries: [{card, effect, text}]`, for `order` only — one per answer, in the order of the offer: the effects to
 *   order, two effects of one card two entries.
 *
 * Any other request is served as it was.
 */
final readonly class OnePieceEffectRequest
{
    private const array ASKING = [RequestKind::Target, RequestKind::Choice, RequestKind::Order];

    public function __construct(private CompiledTexts $texts)
    {
    }

    /**
     * @param array<string, mixed> $awaiting the request as served
     *
     * @return array<string, mixed>
     */
    public function served(array $awaiting, Offer $offer, GameState $state, ?int $forSeat): array
    {
        if (!in_array($offer->request->kind, self::ASKING, true)) {
            return $awaiting;
        }
        $hidden = null === $forSeat ? null : OnePieceHiddenCards::for($state, $forSeat);
        $served = [
            ...$awaiting,
            'source' => $this->source($state, $offer, $hidden),
            'upTo' => self::upTo($offer),
            'declinable' => [] !== array_filter(
                $offer->actions,
                static fn (LegalAction $action): bool => $action->kind->declines(),
            ),
            'zones' => self::zones($offer),
        ];

        return RequestKind::Order === $offer->request->kind
            ? [...$served, 'entries' => $this->entries($state, $offer, $hidden)]
            : $served;
    }

    /** @return array<string, mixed>|null */
    private function source(GameState $state, Offer $offer, ?OnePieceHiddenCards $hidden): ?array
    {
        $current = $state->resolution->current?->effect;
        $replacing = null !== $state->resolution->knockOut || 'asked' === $state->battle?->replacement;
        if (RequestKind::Order === $offer->request->kind || null === $current || $replacing) {
            return null;
        }

        return $this->named($current->card, $current->number, $current->effect, $hidden);
    }

    /** @return list<array<string, mixed>> */
    private function entries(GameState $state, Offer $offer, ?OnePieceHiddenCards $hidden): array
    {
        $entries = [];
        foreach ($offer->actions as $action) {
            $queued = self::queued($state, $action);
            $effect = null === $queued ? null : $this->texts->effects($queued->number)[(int) $action->value] ?? null;
            if (null !== $queued && null !== $effect) {
                $entries[] = $this->named($queued->card, $queued->number, $effect->id(), $hidden);
            }
        }

        return $entries;
    }

    /** @return array<string, mixed> the effect `$effect` of `$card`, named as the reader sees it */
    private function named(string $card, string $number, string $effect, ?OnePieceHiddenCards $hidden): array
    {
        if (null !== $hidden && $hidden->hides($card)) {
            return ['card' => $hidden->name($card), 'hidden' => true, 'effect' => null, 'text' => null];
        }
        $text = null;
        foreach ($this->texts->effects($number) as $compiled) {
            if ($effect === $compiled->id()) {
                $text = $compiled->node->node('source')?->string('text');
            }
        }

        return ['card' => $card, 'effect' => $effect, 'text' => $text];
    }

    private static function queued(GameState $state, LegalAction $action): ?QueuedEffect
    {
        foreach ($state->resolution->queue as $queued) {
            if (ActionKind::ResolveFirst === $action->kind && $queued->card === ($action->designates[0] ?? null)) {
                return $queued;
            }
        }

        return null;
    }

    /** [Above](#les-clefs) — the smallest selection the offer allows is below the number the request carries. */
    private static function upTo(Offer $offer): bool
    {
        $amount = $offer->request->amount;
        if (null === $amount) {
            return false;
        }
        $sizes = [];
        foreach ($offer->actions as $action) {
            $sizes[] = match ($action->kind) {
                ActionKind::ChooseNothing => 0,
                ActionKind::ChooseTarget => count($action->designates),
                default => $amount,
            };
        }
        foreach ($offer->arrangements as $arrangement) {
            $sizes[] = $arrangement->sizes[0] ?? $amount; // sorted, at least one (`Arrangement`)
        }

        return [] !== $sizes && min($sizes) < $amount;
    }

    /** @return list<array{key: string, min: int, max: int, ranked: bool}> */
    private static function zones(Offer $offer): array
    {
        $zones = [];
        foreach ($offer->arrangements as $arrangement) {
            $zones = [...$zones, ...self::boxes($arrangement)];
        }

        return $zones;
    }

    /** @return list<array{key: string, min: int, max: int, ranked: bool}> */
    private static function boxes(Arrangement $arrangement): array
    {
        $sizes = $arrangement->sizes; // sorted, at least one (`Arrangement`)
        [$min, $max] = [$sizes[0] ?? 0, $sizes[count($sizes) - 1] ?? 0];
        if (!$arrangement->sides) {
            return [['key' => 'chosen', 'min' => $min, 'max' => $max, 'ranked' => true]];
        }

        return [
            ['key' => 'top', 'min' => 0, 'max' => $max, 'ranked' => true],
            ['key' => 'bottom', 'min' => 0, 'max' => $max, 'ranked' => true],
        ];
    }
}
