<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\PrintedTargets;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameResult;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="draw"></a>
 * The verb `draw` — cyberpunk E8/2.12, 11.8: the controller of the effect (10.1.6) moves the top card of their deck to
 * their hand, **one card at a time** (11.8.2, 11.8.2.1), as many times as the amount says — a printed `value`, or the
 * number chosen for « up to » (11.8.2.2, `choose_number` answered at `{at}.amount`) —, **times the pieces counted**
 * when it reads « draw 1 for each friendly Gig with an odd value » (`forEach`, counted at the resolution:
 * `countedAt: resolution`, 10.3.3; E8/2.14) — the pieces a target node of that form designates ({@see PrintedTargets}).
 *
 * **An empty deck loses at once** (11.8.2.3, 1.14, 1.14.1): the first card that cannot be drawn ends the game, the
 * Rival winning by `empty_deck` — exactly what the draw of the turn does (`Turn\StartPhaseSteps`); the cards already
 * drawn stay drawn. Its binding (`{at}`) lists the cards drawn, in order — none drawn, no binding (10.6.1).
 *
 * **What it does not read**: an `actor` (« Each player … may draw 5 »), a `forEach` whose pieces are no type of
 * {@see PrintedTargets} (« each friendly value-pair of Gigs »): each named unread, and its line stays skipped.
 */
final readonly class DrawHandler implements VerbHandler
{
    private const array KEYS = ['amount', 'forEach', 'countedAt'];

    public function verb(): string
    {
        return 'draw';
    }

    public function unread(Effect $node): ?string
    {
        $amount = $node->fields['amount'] ?? null;
        if (!\is_array($amount) || !\is_int($amount['value'] ?? null) || [] !== array_diff(
            array_keys($amount),
            ['value', 'upTo'],
        ) || (isset($amount['upTo']) && true !== $amount['upTo'])) {
            return 'draw: its amount';
        }
        if (isset($node->fields['forEach']) !== ('resolution' === ($node->fields['countedAt'] ?? null))) {
            return 'draw: when it counts';
        }

        return NodeForm::unread($node, self::KEYS);
    }

    public function roles(Effect $node): array
    {
        return [];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $seat = $context->effect()->controller;
        $times = $context->bound($at . '.amount')->amount ?? (int) ($node->fields['amount']['value'] ?? 0);
        if (isset($node->fields['forEach'])) {
            $times *= \count((new PrintedTargets($context->cards))->candidates(
                $context->state,
                Designated::asked($context, $node, $at),
                'forEach',
            )->designations);
        }
        $state = $context->state;
        $drawn = [];
        for ($i = 0; $i < $times; ++$i) {
            $current = $state->seat($seat);
            $deck = $current->cards(ZoneKind::Deck);
            if ([] === $deck) {
                $state = $state->withResult(new GameResult(1 - $seat, GameEnd::EmptyDeck));
                break;
            }
            $drawn[] = $deck[0]->id;
            $state = $state->withSeat($current
                ->withCards(ZoneKind::Deck, array_slice($deck, 1))
                ->withCards(ZoneKind::Hand, [...$current->cards(ZoneKind::Hand), $deck[0]]));
        }

        return new Resolved($state, [] === $drawn ? null : new Binding($at, $drawn));
    }
}
