<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Ability;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\Ability;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityTrigger;
use App\Plugin\CyberpunkTCG\Game\Ability\Capability;
use App\Plugin\CyberpunkTCG\Game\Ability\CardAbilities;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Ability\UnreadableAbilities;

/**
 * The {@see Abilities} of a test, written by hand (cyberpunk E8/1.6): no artifact, no file — each card a list of lines
 * built here. {@see line()} builds a line of ability from its genre, its keyword triggers and what it carries.
 */
final readonly class HandAbilities implements Abilities
{
    /** @param array<string, CardAbilities> $cards by slug */
    public function __construct(private array $cards)
    {
    }

    /** @param list<AbilityLine> $lines */
    public static function card(string $slug, array $lines, string $type = 'Unit', string $set = 'set-a'): CardAbilities
    {
        return new CardAbilities($slug, $type, [$set], $lines);
    }

    /**
     * @param list<string> $keywords the keyword triggers of its ability
     * @param list<string> $carries  besides its genre and triggers, `dimension:value`
     */
    public static function line(int $index, LineGenre $genre, array $keywords = [], array $carries = []): AbilityLine
    {
        $triggers = array_map(static fn (string $keyword): AbilityTrigger => new AbilityTrigger($keyword), $keywords);
        $names = ['genre:' . $genre->value, ...array_map(static fn (string $k): string => 'trigger:' . $k, $keywords),
            ...$carries];

        return new AbilityLine(
            $index,
            'line ' . $index,
            $genre,
            null,
            ability: $genre->isAbility() ? new Ability($triggers) : null,
            carries: $genre->isAbility() ? array_map(Capability::of(...), $names) : [],
        );
    }

    public function abilities(string $card): CardAbilities
    {
        return $this->cards[$card] ?? throw UnreadableAbilities::of($card, 'not written by this test');
    }
}
