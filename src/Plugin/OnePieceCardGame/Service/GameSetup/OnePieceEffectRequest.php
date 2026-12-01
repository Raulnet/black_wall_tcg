<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPart;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\CostStage;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\ResolvingEffects;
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
 *   order, two effects of one card two entries;
 * - <a id="cout"></a>`cost`, for `choice` only — the cost that precedes the optional effect asked (a « You may … : »,
 *   8.3.1.4, `Cost/CostStage::awaiting()`, ADR 0487 point 3, one-piece E5/4.24.1), null when none does (an optional
 *   instruction, an option, a replacement, a window declared by « can be activated when … »):
 *   `{due: {rest, return, cards}, parts: [{kind, count}]}` — `due` the numbers the payment will ask, as
 *   `payment.due` will say them once « Yes » opens it (the ① to rest, the `DON!! −X` to return, the cards to
 *   choose), `parts` each action of the cost in its order, `kind` the engine's closed vocabulary (`Cost/CostPart`:
 *   `rest_don`, `return_don`, `trash_hand`, `rest_this`…), `count` its N. Enough for a screen to write « Pay ①? »
 *   without reading the card's text.
 * - <a id="verbe"></a>`verb`, for `target` only — the verb of the instruction that asks, as its artefact writes it
 *   (`trash` on cards of the seat's hand: it discards, ADR 0479, one-piece E5/4.23.1), null without one;
 * - <a id="options"></a>`options`, for `choice` only — `[{id, text}]`, one per `choose_option` of the offer in its
 *   order, `text` the English text of that branch as the artefact cuts it (ADR 0480), null for a branch the artefact
 *   gives no text of its own; null when the request offers no option;
 * - <a id="destination"></a>`zones[].destination` and `zones[].order` — where the cards of the box go and how its order
 *   reads (ADR 0485, point 3): `deck_top`, `deck_bottom`, `life_top`, `life_bottom`, `life`, `trash` and
 *   `first_on_top`, `last_at_bottom`, `last_on_top`, both null when the instruction names no destination.
 *
 * The three say nothing (null) to a reader the card of the effect is hidden from (`source.hidden`), and are read by
 * [`OnePieceAskingInstruction`](OnePieceAskingInstruction.php) in the artefact, never cut from a text here.
 *
 * Any other request is served as it was.
 */
final readonly class OnePieceEffectRequest
{
    private const array ASKING = [RequestKind::Target, RequestKind::Choice, RequestKind::Order];

    private OnePieceAskingInstruction $asking;

    public function __construct(private CompiledTexts $texts)
    {
        $this->asking = new OnePieceAskingInstruction($texts);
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
        $source = $this->source($state, $offer, $hidden);
        $blind = true === ($source['hidden'] ?? false); // #verbe, #options, #destination: nothing to that reader
        $served = [
            ...$awaiting,
            'source' => $source,
            'upTo' => self::upTo($offer),
            'declinable' => [] !== array_filter(
                $offer->actions,
                static fn (LegalAction $action): bool => $action->kind->declines(),
            ),
            'zones' => $this->zones($state, $offer, $blind),
        ];

        return match ($offer->request->kind) {
            RequestKind::Order => [...$served, 'entries' => $this->entries($state, $offer, $hidden)],
            RequestKind::Choice => [...$served, 'cost' => $this->cost($state), 'options' => $this->options(
                $state,
                $offer,
                $blind,
            )],
            default => [...$served, 'verb' => $blind ? null : $this->asking->verb($state)], // a `target`
        };
    }

    /**
     * [Above](#cout) — the cost awaiting before the effect resolving, null when none does.
     *
     * @return array{due: array{rest: int, return: int, cards: int}, parts: list<array{kind: string, count: int}>}|null
     */
    private function cost(GameState $state): ?array
    {
        $parts = CostStage::awaitingIn($state, new ResolvingEffects($this->texts))['parts'] ?? [];
        if ([] === $parts) {
            return null;
        }
        [$rest, $return] = CostPlan::dues($parts);
        $cards = array_sum(array_map(
            static fn (CostPart $part): int => $part->chooses() ? $part->chosenCount() : 0,
            $parts,
        ));

        return [
            'due' => ['rest' => $rest, 'return' => $return, 'cards' => $cards],
            'parts' => array_map(static fn (CostPart $part): array => [
                'kind' => $part->kind,
                'count' => $part->count,
            ], $parts),
        ];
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

    /**
     * [Above](#options) — the texts null to a reader the effect's card is hidden from.
     *
     * @return list<array{id: string, text: string|null}>|null
     */
    private function options(GameState $state, Offer $offer, bool $blind): ?array
    {
        $options = $this->asking->options($state, $offer);

        return null === $options || !$blind ? $options
            : array_map(static fn (array $option): array => [...$option, 'text' => null], $options);
    }

    /**
     * The boxes of each arrangement, each with its [destination](#destination).
     *
     * @return list<array{key: string, min: int, max: int, ranked: bool, destination: string|null,
     *     order: string|null}>
     */
    private function zones(GameState $state, Offer $offer, bool $blind): array
    {
        $zones = [];
        foreach ($offer->arrangements as $arrangement) {
            foreach (self::boxes($arrangement) as $box) {
                $zones[] = [...$box, ...($blind ? ['destination' => null, 'order' => null]
                    : $this->asking->destination($state, $arrangement, $box['key']))];
            }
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
