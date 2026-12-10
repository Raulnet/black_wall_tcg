<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * The lines of a card as its CardAst carries them — cyberpunk E8/1.6, served by an {@see Abilities}: its slug, its
 * printed type, the Sets of its printings and its lines in printed order (none when it prints no text).
 */
final readonly class CardAbilities
{
    /**
     * @param list<string>      $sets
     * @param list<AbilityLine> $lines
     */
    public function __construct(
        public string $card,
        public string $type,
        public array $sets,
        public array $lines,
    ) {
    }

    /** @return list<AbilityLine> the lines that are abilities, flavour and reminders left out */
    public function abilityLines(): array
    {
        return array_values(array_filter($this->lines, static fn (AbilityLine $line): bool => $line->isAbility()));
    }

    /** Whether one of its abilities is triggered by this keyword (`play`, `attack`, `call`, `defeated`). */
    public function triggersOn(string $keyword): bool
    {
        foreach ($this->lines as $line) {
            if (null !== $line->ability && $line->ability->triggersOn($keyword)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<AbilityTrigger> the triggers of its abilities, in printed order */
    public function triggers(): array
    {
        $triggers = [];
        foreach ($this->lines as $line) {
            foreach ($line->ability->triggers ?? [] as $trigger) {
                $triggers[] = $trigger;
            }
        }

        return $triggers;
    }
}
