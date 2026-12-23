<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\ArtifactAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\Characteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Card\Trigger;

/** The cards of a tracked book, read as `document/engine/scenario.md#cartes` says: the book, and it alone. */
final readonly class BookCards implements CharacteristicsReader
{
    /** `null` when no card of the book has a CardAst: its cases had no reader of them. */
    public ?ArtifactAbilities $abilities;

    /** @var array<string, array<string, mixed>> by slug */
    private array $cards;

    /** @param array<string, mixed> $book */
    public function __construct(array $book)
    {
        $cards = [];
        foreach ($book['cards'] as $card) {
            $cards[$card['printed']['slug']] = $card;
        }
        $this->cards = $cards;
        $asts = array_filter(array_map(static fn (array $card): ?array => $card['ast'], $cards));
        $this->abilities = [] === $asts ? null : new ArtifactAbilities($asts);
    }

    public function characteristics(string $card): Characteristics
    {
        $one = $this->cards[$card]
            ?? throw new \InvalidArgumentException(sprintf('No card %s in this book.', $card));

        return null === $one['characteristics'] ? $this->derived($one) : self::written($one['characteristics']);
    }

    /** @param array<string, mixed> $card */
    private function derived(array $card): Characteristics
    {
        $abilities = $this->abilities;
        if (!$abilities instanceof Abilities) {
            throw new \LogicException('Characteristics follow from a CardAst, and this book has none.');
        }

        $printed = TrackedPrintedCorpus::fromArray(['cards' => [$card['printed']]]);

        return (new AbilityCharacteristics($printed, $abilities))->characteristics($card['printed']['slug']);
    }

    /** @param array<string, mixed> $read */
    private static function written(array $read): Characteristics
    {
        return new Characteristics(
            CardType::from($read['type']),
            $read['cost'],
            $read['sellTag'],
            $read['power'],
            $read['effectText'],
            $read['call'],
            $read['play'],
            array_values(array_map(Trigger::from(...), $read['triggers'])),
            $read['tags'],
            $read['name'],
            $read['color'],
        );
    }
}
