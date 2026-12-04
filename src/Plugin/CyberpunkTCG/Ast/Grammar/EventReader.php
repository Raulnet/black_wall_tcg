<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Grammar;

/**
 * **What a trigger or a condition waits for → an `Event` node** (cyberpunk E2/2.1): an action or a process of the
 * game, said with the verbs of the vocabulary — « this Unit steals a Gig », « this Unit or Legend is spent », « a
 * friendly Unit wins a fight by 3+ power », « a rival Unit would steal a Gig » (a replacement waits for it, 10.24).
 * Its duration, when it carries one (« stole a Gig this turn »), is read off first.
 */
final class EventReader
{
    /** [template, verbs, fixed fields] */
    private const TEMPLATES = [
        ['{A} would @steal {T}', ['steal'], ['would' => true]],
        ['{T} would be @defeat', ['defeat'], ['passive' => true, 'would' => true]],
        ['{A} @steal or @fight', ['steal', 'fight'], []],
        ['{A} @adjust or @swap {T}', ['adjust', 'swap'], []],
        ['{A} @steal {T}', ['steal'], []],
        ['{T} is @spend', ['spend'], ['passive' => true]],
        ['{T} is @defeat', ['defeat'], ['passive' => true]],
        ['{A} @use {K}', ['use'], []],
        ['{A} @win_fight by {N}\+ power', ['win_fight'], ['margin.property' => 'power', 'margin.comparison' => 'ge']],
        ['{A} @win_fight against {T}', ['win_fight'], []],
        ['{A} @win_fight', ['win_fight'], []],
        ['{A} @lose_fight', ['lose_fight'], []],
        ['{A} @attack', ['attack'], []],
        ['{A} @fight', ['fight'], []],
        ['{A} @roll_in {T} from {Y}', ['roll_in'], []],
        ['{A} @roll a min or max value on {T}', ['roll'], ['target.states' => ['min', 'max']]],
        ['{A} @play {T}', ['play'], []],
        ['{A} @trash {T}', ['trash'], []],
    ];

    /** An event has no instruction amount nor destination: its number is a margin, its zone the target's. */
    private const ROLES = ['N' => ['margin.value', 'int'], 'Y' => ['target.zone', 'zone']];

    public function __construct(
        private readonly TemplateMatcher $matcher,
        private readonly SlotReader $slots,
        private readonly ModifierReader $modifiers,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function read(string $event): ?array
    {
        $text = trim($event);
        [$core, $modifiers] = $this->modifiers->read($text);
        if (array_diff(array_keys($modifiers), ['duration']) !== []) {
            return null;
        }
        foreach (self::TEMPLATES as [$template, $verbs, $fixed]) {
            foreach ($this->matcher->match($template, $core) as $candidate) {
                $fields = $this->slots->read($candidate, self::ROLES);
                if ($fields === null) {
                    continue;
                }
                foreach ($fixed as $path => $value) {
                    $fields = SlotReader::set($fields, $path, $value);
                }
                if (isset($fields['margin'])) {
                    $fields['margin']['text'] = $candidate['N'].'+ power';
                }

                return ['kind' => 'event', 'verbs' => $verbs] + $fields + $modifiers + ['text' => $text];
            }
        }

        return null;
    }
}
