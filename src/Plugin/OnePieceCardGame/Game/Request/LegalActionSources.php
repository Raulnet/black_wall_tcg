<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;

/**
 * The composition of the sources — what the engine says at a state at rest, and the judge of a chosen action.
 *
 * <a id="la-composition"></a>
 * It knows NO rule: it asks every source that answers the pending request's kind and hands their union to `Offer`,
 * which sorts it and refuses a duplicate or a stray action. Adding a rule is adding a source, never editing this
 * class. A pending kind that no source answers yet is a missing producer, named by an exception — never an empty
 * offer that would look like a request nobody may answer. A source may return verified answers (`Arrangement`) beside
 * its actions: they go to the offer's arrangements.
 */
#[Draft]
final readonly class LegalActionSources
{
    /** @var list<LegalActionSource> */
    private array $sources;

    /** @param iterable<LegalActionSource> $sources */
    public function __construct(iterable $sources)
    {
        $this->sources = array_values([...$sources]);
    }

    /**
     * The request pending and its complete list of legal actions; null when nothing is pending (a game over). While
     * the payment buffer is open, the request is its `pay` (`PaymentBuffer::request()`), which no state holds.
     */
    public function offer(LiveGame $game): ?Offer
    {
        $request = $game->buffer->request() ?? $game->state->pending;
        if (null === $request) {
            return null;
        }
        $actions = [];
        $arrangements = [];
        $answered = false;
        foreach ($this->sources as $source) {
            if ($source->answers() !== $request->kind) {
                continue;
            }
            $answered = true;
            foreach ($source->actions($game) as $answer) {
                $answer instanceof Arrangement ? $arrangements[] = $answer : $actions[] = $answer;
            }
        }
        if (!$answered) {
            throw new \LogicException(sprintf(
                'No source answers the `%s` request yet (%s).',
                $request->kind->value,
                $request->kind->rule(),
            ));
        }

        return new Offer($request, $actions, $arrangements);
    }

    /** Accepted or refused(rule, reason) — the same offer the seat was served, recomputed from the same game. */
    public function judge(LiveGame $game, int $seat, string $actionId): ActionVerdict
    {
        $offer = $this->offer($game);
        if (null === $offer) {
            $outcome = $game->state->outcome;
            if (null === $outcome) {
                throw new \LogicException('No request is pending and the game is not over: the engine has not '
                    . 'finished advancing.');
            }

            return ActionVerdict::refuse($outcome->rule(), 'The game is over: no request is pending.');
        }

        return $offer->judge($seat, $actionId);
    }
}
