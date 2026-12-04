<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Grammar;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;

/**
 * **A trigger written in plain text (10.17) → a `TextTrigger` node, and what follows it** (cyberpunk E2/2.1). The
 * moment is a `timing` form of the `durations` vocabulary — « When », « The first time », « The next time », « At
 * the end of your turn », « At the start of your turn » — and, except at the start or the end of a turn, an event
 * follows it, up to the comma where what remains begins. « The first time X each turn » and « The next time X this
 * turn » close their event on the frequency they name.
 */
final class TriggerReader
{
    /** What closes the event of a timing, when the timing has one. */
    private const CLOSINGS = ['first_time_each_turn' => ' each turn', 'next_time_this_turn' => ' this turn'];

    /** The timings that are a moment of the turn (8.6.2.2, 8.16.1): no event follows them. */
    private const MOMENTS = ['start_of_your_turn', 'end_of_your_turn', 'end_of_this_turn'];

    public function __construct(
        private readonly CyberpunkAstVocabulary $vocabulary,
        private readonly EventReader $events,
    ) {
    }

    /**
     * @return array{0: array<string, mixed>, 1: string}|null the trigger and the rest of the line; null when the line
     *                                                         opens on no timing
     */
    public function read(string $body): ?array
    {
        $timings = $this->vocabulary->alternation('durations:timing');
        if (preg_match('/^('.$timings.')\b/i', $body, $m) !== 1) {
            return null;
        }
        $timing = (string) $this->vocabulary->idFor('durations:timing', $m[1]);
        $offset = \strlen($m[1]);
        $unparsed = null;
        while (($comma = strpos($body, ', ', $offset)) !== false) {
            $offset = $comma + 1;
            $head = substr($body, 0, $comma);
            $trigger = $this->trigger($timing, $head, \strlen($m[1]));
            if ($trigger !== null) {
                return [$trigger, substr($body, $comma + 2)];
            }
            $unparsed ??= [$head, substr($body, $comma + 2)];
        }

        return $unparsed === null ? null : [
            ['kind' => 'text', 'timing' => $timing, 'event' => ['kind' => 'unparsed', 'text' => $unparsed[0]],
                'text' => $unparsed[0]],
            $unparsed[1],
        ];
    }

    /**
     * « defeat it at the end of this turn » — a moment of the turn said at the tail of an instruction, read whole:
     * the trigger of the `delayed` node that instruction becomes (8.16.1, ADR 0544).
     *
     * @return array<string, mixed>|null the trigger; null when the text is not wholly a moment of the turn
     */
    public function moment(string $text): ?array
    {
        $timings = $this->vocabulary->alternation('durations:timing');
        if (preg_match('/^('.$timings.')$/i', trim($text), $m) !== 1) {
            return null;
        }
        $timing = (string) $this->vocabulary->idFor('durations:timing', $m[1]);

        return \in_array($timing, self::MOMENTS, true)
            ? ['kind' => 'text', 'timing' => $timing, 'text' => $m[1]]
            : null;
    }

    /** @return array<string, mixed>|null */
    private function trigger(string $timing, string $head, int $length): ?array
    {
        $event = trim(substr($head, $length));
        if ($event === '') {
            return ['kind' => 'text', 'timing' => $timing, 'text' => $head];
        }
        $closing = self::CLOSINGS[$timing] ?? null;
        if ($closing !== null) {
            if (!str_ends_with(strtolower($event), $closing)) {
                return null;
            }
            $event = substr($event, 0, -\strlen($closing));
        }
        $read = $this->events->read($event);

        return $read === null ? null : ['kind' => 'text', 'timing' => $timing, 'event' => $read, 'text' => $head];
    }
}
