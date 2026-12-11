<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectAnswers;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Asked;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameResult;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="draw"></a>
 * The verb `draw` — cyberpunk E8/2.12, 11.8: the controller of the effect (10.1.6) moves the top card of their deck to
 * their hand, **one card at a time** (11.8.2, 11.8.2.1), as many times as the amount says — a printed `value`, or the
 * number chosen for « up to » (11.8.2.2, `choose_number` answered at `{at}.amount`) —, **times the pieces counted**
 * when it reads « draw 1 for each friendly Gig with an odd value » (`forEach`, counted at the resolution:
 * `countedAt: resolution`, 10.3.3; E8/2.14) — the pieces a target node of that form designates, or the value-pairs of
 * « each friendly value-pair of Gigs » (6.6, E8/2.16) — [`Counted`](Counted.php#pour-chaque).
 *
 * **An empty deck loses at once** (11.8.2.3, 1.14, 1.14.1): the first card that cannot be drawn ends the game, the
 * Rival winning by `empty_deck` — exactly what the draw of the turn does (`Turn\StartPhaseSteps`); the cards already
 * drawn stay drawn. Its binding (`{at}`) lists the cards drawn, in order — none drawn, no binding (10.6.1).
 *
 * **Who draws** is the actor (10.2.2, E8/2.23.1): the controller, « a Rival », or each player, the turn player first —
 * « Each player … may draw 5 » asks each their « may » ([each player](../../Request/Effect/Asked.php#chaque-joueur)),
 * and a seat that declined draws nothing. **What it does not read**: a `forEach` that `Counted` does not count, named
 * unread, and its line stays skipped.
 */
final readonly class DrawHandler implements VerbHandler
{
    private const array KEYS = ['amount', 'forEach', 'countedAt', 'actor'];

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

        return Actor::unread($node) ?? NodeForm::unread($node, self::KEYS);
    }

    public function roles(Effect $node): array
    {
        return [];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $times = $context->bound($at . '.amount')->amount ?? (int) ($node->fields['amount']['value'] ?? 0);
        if (isset($node->fields['forEach'])) {
            $times *= Counted::times($context, $node, $at);
        }
        $state = $context->state;
        $drawn = [];
        foreach (Designated::actors($context, $node) as $seat) {
            $declined = Asked::eachActs($node) && EffectAnswers::DECLINED === $context->bound(
                Asked::placeOf($at, 'modality', $node, $seat),
            )?->option;
            if (!$declined && null === $state->result) {
                [$state, $cards] = self::drawn($state, $seat, $times);
                array_push($drawn, ...$cards);
            }
        }

        return new Resolved($state, [] === $drawn ? null : new Binding($at, $drawn));
    }

    /**
     * `$seat` draws `$times` cards, one at a time (11.8.2.1); an empty deck loses at once (11.8.2.3).
     *
     * @return array{0: GameState, 1: list<string>}
     */
    private static function drawn(GameState $state, int $seat, int $times): array
    {
        $drawn = [];
        for ($i = 0; $i < $times; ++$i) {
            $current = $state->seat($seat);
            $deck = $current->cards(ZoneKind::Deck);
            if ([] === $deck) {
                return [$state->withResult(new GameResult(1 - $seat, GameEnd::EmptyDeck)), $drawn];
            }
            $drawn[] = $deck[0]->id;
            $state = $state->withSeat($current
                ->withCards(ZoneKind::Deck, array_slice($deck, 1))
                ->withCards(ZoneKind::Hand, [...$current->cards(ZoneKind::Hand), $deck[0]]));
        }

        return [$state, $drawn];
    }
}
