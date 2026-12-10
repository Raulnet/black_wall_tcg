<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * One trigger of an ability, or of a trigger an effect creates (`delayed`) — cyberpunk E8/1.6, read from the CardAst
 * (`KeywordTrigger`, `TextTrigger`, `Unparsed`).
 *
 * - a keyword trigger (10.17.1): `$keyword` is `play`, `attack`, `call` or `defeated`;
 * - a trigger written in words (10.17): `$timing` (`when`, `first_time_each_turn`, `end_of_your_turn`, …) and, but for
 *   a start or an end of turn, the event awaited (`$event`, the CardAst node as is: its `verbs`, `actor`, `target`);
 * - an unparsed trigger: `$unparsed`, its text kept.
 */
final readonly class AbilityTrigger
{
    /** @param array<string, mixed>|null $event */
    public function __construct(
        public ?string $keyword,
        public ?string $timing = null,
        public ?array $event = null,
        public ?string $text = null,
        public bool $unparsed = false,
    ) {
    }

    /** @return list<string> the verbs of the event awaited, none for a keyword or a start or end of turn */
    public function eventVerbs(): array
    {
        $verbs = $this->event['verbs'] ?? [];

        return \is_array($verbs) ? array_values(array_filter($verbs, 'is_string')) : [];
    }

    /** Whether the event awaited is done by the card itself (« this Unit steals »): its actor is `ref: this`. */
    public function byItself(): bool
    {
        $actor = $this->event['actor'] ?? null;

        return \is_array($actor) && 'this' === ($actor['ref'] ?? null);
    }
}
