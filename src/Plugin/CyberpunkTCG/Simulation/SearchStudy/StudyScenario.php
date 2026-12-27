<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\SearchStudy;

/**
 * The three scenarios of the study of the search (cyberpunk E15/5.1, ADR 0912): who plays the studied deck, then who
 * plays its opponent. The value is the scenario its campaigns are stored under, so the pool of decks they make: a list
 * added to `Resources/Decks/` before the study is played makes another pool, hence another name.
 */
enum StudyScenario: string
{
    case SearchAgainstSearch = 'ten-lists-mcts-mcts';
    case BaselineAgainstSearch = 'ten-lists-baseline-mcts';
    case SearchAgainstBaseline = 'ten-lists-mcts-baseline';

    /** @return array{deck: string, opponent: string} */
    public function behaviours(): array
    {
        return match ($this) {
            self::SearchAgainstSearch => ['deck' => 'mcts', 'opponent' => 'mcts'],
            self::BaselineAgainstSearch => ['deck' => 'baseline', 'opponent' => 'mcts'],
            self::SearchAgainstBaseline => ['deck' => 'mcts', 'opponent' => 'baseline'],
        };
    }

    /** Does the studied deck search? */
    public function searches(): bool
    {
        return self::BaselineAgainstSearch !== $this;
    }

    public function label(): string
    {
        return vsprintf('`%s` contre `%s`', $this->behaviours());
    }
}
