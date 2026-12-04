<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Grammar;

/**
 * **A condition (10.3) → a `Condition` node** (cyberpunk E2/2.1), the « if » already read off: what a player
 * controls (1.7.2), two quantities compared (« you have more ☆ (Street Cred) than a Rival », « its cost equals the
 * value of a friendly Gig »), what a target is, becomes or has, a name, an empty zone, and — when none of these
 * reads — an event that has taken place (« this Unit stole a Gig this turn »).
 */
final class ConditionReader
{
    private const MARGIN = ['M' => ['margin', 'int'], 'T' => ['than', 'target']];

    /** [template, test, slot roles] — the roles that differ from {@see SlotReader::ROLES}. */
    private const TEMPLATES = [
        ['{S} @control at least {M} more {D} than {T}', 'control_more', self::MARGIN],
        ['{S} @control at least {M} {D} more than {T}', 'control_more', self::MARGIN],
        ['{S} @control {G} {D} than {T}', 'control_more', ['T' => ['than', 'target']]],
        ['{S} @control {D}', 'control', []],
        ['{S} @have {G} {H} than {T}', 'compare:than', ['T' => ['than', 'target']]],
        ['{S} @have {G} {M} {H}', 'compare:value', []],
        ['{S} @have {H} {M}\+', 'compare:at_least', []],
        ['{L} is an? {G} number', 'compare', []],
        ['{L} differs from {T}\'s by {M}\+', 'compare:differs', ['T' => ['than', 'target']]],
        ['{L} is {G}', 'compare', []],
        ['{L} {G} {R}', 'compare', []],
        ['{S} is @name {W}', 'named', []],
        ['{Z} is empty', 'empty', ['Z' => ['zone', 'zone']]],
        ['{S} @have {K}', 'has', []],
        ['{S} @become {D}', 'becomes', []],
        ['it\'s {D}', 'is:it', []],
        ['{S} is {D}', 'is', []],
        ['{S} are {D}', 'is', []],
    ];

    public function __construct(
        private readonly TemplateMatcher $matcher,
        private readonly SlotReader $slots,
        private readonly EventReader $events,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function read(string $condition): ?array
    {
        $text = trim($condition);
        $compound = $this->compound($text);
        if ($compound !== null) {
            return $compound;
        }
        foreach (self::TEMPLATES as [$template, $test, $roles]) {
            foreach ($this->matcher->match($template, $text) as $candidate) {
                $fields = $this->slots->read($candidate, $roles);
                $node = $fields === null ? null : $this->shape($test, $fields);
                if ($node !== null) {
                    return ['kind' => 'condition'] + $node + ['text' => $text];
                }
            }
        }
        $event = $this->events->read($text);

        return $event === null ? null : ['kind' => 'condition', 'test' => 'event', 'event' => $event, 'text' => $text];
    }

    /**
     * « you control a Gig with an even value and a Gig with an odd value », « that Legend is ARASAKA or has
     * {Go Solo} » — two conditions, the second borrowing the subject of the first.
     *
     * @return array<string, mixed>|null
     */
    private function compound(string $text): ?array
    {
        foreach ([' and ' => 'all', ' or ' => 'any'] as $joint => $test) {
            $offset = 0;
            while (($at = stripos($text, $joint, $offset)) !== false) {
                $offset = $at + 1;
                $left = $this->read(substr($text, 0, $at));
                $subject = \is_array($left['subject'] ?? null) ? (string) $left['subject']['text'] : null;
                $verb = $joint === ' and ' && preg_match('/^(\S+ \S+) /', $text, $m) === 1 ? $m[1] : $subject;
                $tail = substr($text, $at + \strlen($joint));
                $right = $left === null || $verb === null ? null : $this->read($verb.' '.$tail);
                if ($left !== null && $right !== null && ($left['test'] ?? null) !== 'event') {
                    return ['kind' => 'condition', 'test' => $test, 'conditions' => [$left, $right], 'text' => $text];
                }
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>|null
     */
    private function shape(string $test, array $fields): ?array
    {
        $property = $fields['property'] ?? null;
        unset($fields['property']);
        $side = static fn (mixed $of): array => [
            'property' => $property, 'of' => $of, 'text' => \is_array($of) ? $of['text'] : '',
        ];

        return match ($test) {
            'compare:than' => ['test' => 'compare', 'left' => $side($fields['subject']),
                'comparison' => $fields['comparison'], 'right' => $side($fields['than'])],
            'compare:value' => ['test' => 'compare', 'left' => $side($fields['subject']),
                'comparison' => $fields['comparison'], 'value' => $fields['value']],
            'compare:at_least' => ['test' => 'compare', 'left' => $side($fields['subject']), 'comparison' => 'ge',
                'value' => $fields['value']],
            // « differs from a Rival's by 10+ » : the gap between both sides, 10 or more (ADR 0541).
            'compare:differs' => \is_array($fields['left'] ?? null) ? ['test' => 'compare', 'left' => $fields['left'],
                'right' => ['property' => $fields['left']['property'], 'of' => $fields['than'],
                    'text' => $fields['than']['text']], 'difference' => true, 'comparison' => 'ge',
                'value' => $fields['value']] : null,
            'is:it' => ['test' => 'is', 'subject' => ['ref' => 'it', 'text' => 'it']] + $fields,
            default => ['test' => $test] + $fields,
        };
    }
}
