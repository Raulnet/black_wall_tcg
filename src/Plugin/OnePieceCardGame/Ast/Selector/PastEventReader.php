<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;

/**
 * **A past fact as a filter** (one-piece E4/2.3.2, ⚖️ E4-15, `document/ast/selector.md#fait-passe`): a verb's past
 * participle, then a form of `selector:past_event` (`played on this turn`, after `was` — which stays the predicate
 * `is` of the condition). The filter `past_event` and its `EventValue`: the verb the participle is a form of, what
 * the qualified card SUFFERED (`object: null`), no cause, and the duration the form names.
 *
 * **The duration is read off the lexicon, never written**: the form of `past_event` and a form of a duration share
 * everything after their first word (`on this turn`, `during this turn`: a preposition, then the span of time) — the
 * duration whose form does is the fact's. None: the filter is unresolved, never given a duration it does not print.
 */
final readonly class PastEventReader
{
    private const PAST_EVENT = 'selector:past_event';

    /**
     * The filter at `$start`, and the last token read; null when no participle and form of a past fact open there.
     *
     * @return array{filter: array<string, mixed>, last: int}|null
     */
    public static function read(TokenStream $stream, int $start, SelectorGrammar $grammar): ?array
    {
        $forms = $grammar->forms;
        $verb = $forms->longest(
            $stream,
            $start,
            $grammar->keys('verb'),
            static fn (LexiconForm $form, LexiconEntry $entry): bool
                => $forms->isInflection($form, $entry, SelectorGrammar::PARTICIPLE),
        );
        $next = $verb === null ? null : $stream->nextWord($verb->last + 1);
        $event = $next === null ? null : $forms->longest($stream, $next, [self::PAST_EVENT]);
        if ($verb === null || $event === null) {
            return null;
        }
        $duration = self::duration($event->form, $grammar);
        $filter = [
            'filter' => 'past_event',
            'comparator' => null,
            'value' => ['verb' => $verb->entry->id, 'object' => null, 'cause' => null, 'duration' => $duration],
            'valueMax' => null,
            'negated' => false,
            'resolved' => $duration !== null,
            'source' => $stream->source($start, $event->last),
        ];

        return ['filter' => $filter, 'last' => $event->last];
    }

    /** The duration whose form ends as the past fact's form does, past their first word; null when none does. */
    private static function duration(LexiconForm $form, SelectorGrammar $grammar): ?string
    {
        $tail = self::tail($form->text);
        foreach ($grammar->forms->table->entries() as $entry) {
            if (!\in_array($entry->key(), $grammar->keys('duration'), true)) {
                continue;
            }
            foreach ($grammar->forms->table->forms($entry) as $candidate) {
                if ($tail !== null && self::tail($candidate->text) === $tail) {
                    return $entry->id;
                }
            }
        }

        return null;
    }

    private static function tail(string $text): ?string
    {
        $space = strpos($text, ' ');

        return $space === false ? null : substr($text, $space + 1);
    }
}
