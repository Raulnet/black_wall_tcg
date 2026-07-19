<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * Mirrors GameStructure.json's "turnStructure" list exactly (itself derived
 * from CoreRules §313-317) - one case per phase actually named there.
 * "Start of Turn" in the JSON is a grouping label, not a phase a game is
 * ever IN; its four children (Awaken/Beginning/Channel/Draw) are the real
 * phases and are what this enum lists instead.
 */
enum Phase: string
{
    case Awaken = 'awaken';
    case Beginning = 'beginning';
    case Channel = 'channel';
    case Draw = 'draw';
    case Main = 'main';
    case Ending = 'ending';

    /**
     * @return list<Step> the named steps within this phase, per
     *     GameStructure.json (empty for phases with no sub-steps listed,
     *     e.g. Main Phase - PhaseTriggerParser's PHASE_EVENT_MAP already
     *     encodes the same "Beginning Phase"/"Main Phase" vocabulary
     *     CardAst text parses against, kept in sync deliberately).
     */
    public function steps(): array
    {
        return match ($this) {
            self::Beginning => [Step::Beginning, Step::Scoring],
            self::Ending => [Step::Ending, Step::Expiration],
            default => [],
        };
    }
}
