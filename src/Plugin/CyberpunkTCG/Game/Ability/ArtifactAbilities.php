<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * The {@see Abilities} of artifacts already in memory — cyberpunk E8/1.6: the register of the engine compiles the
 * tracked corpus as the coverage of the compiler does (`cyberpunk:engine:coverage`), so that its guard sees the
 * grammar of now and not artifacts left on disk; it reads them by the same {@see ArtifactReader} as a game.
 */
final class ArtifactAbilities implements Abilities
{
    /** @var array<string, CardAbilities> by slug, in the order given */
    private array $cards = [];

    /** @param array<string, array<mixed>> $artifacts by slug */
    public function __construct(array $artifacts)
    {
        foreach ($artifacts as $card => $artifact) {
            $this->cards[$card] = ArtifactReader::card($artifact, $card);
        }
    }

    public function abilities(string $card): CardAbilities
    {
        return $this->cards[$card] ?? throw UnreadableAbilities::of($card, 'no artifact among those given');
    }

    /** @return list<CardAbilities> every card, in the order given */
    public function all(): array
    {
        return array_values($this->cards);
    }
}
