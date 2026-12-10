<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\ArtifactReader;
use App\Plugin\CyberpunkTCG\Game\Ability\CardAbilities;

/**
 * The CardAst of a few cards written by hand, read the way a game reads an artifact (`ArtifactReader::card()`, so
 * that the capabilities a line carries are those the register computes) — cyberpunk E8/2.12. A card it does not
 * write is the `$else` reader's, or a card with no line.
 */
final readonly class LineAbilities implements Abilities
{
    /** @param array<string, list<array<string, mixed>>> $lines the raw CardAst lines, by slug */
    public function __construct(private array $lines, private ?Abilities $else = null)
    {
    }

    /**
     * A triggered line on `{PLAY}`, its effects and head condition as the CardAst writes them.
     *
     * @param list<array<string, mixed>> $effects
     * @param array<string, mixed>|null  $condition
     *
     * @return array<string, mixed>
     */
    public static function play(int $index, array $effects, ?array $condition = null, string $keyword = 'play'): array
    {
        return [
            'index' => $index,
            'text' => sprintf('{%s} line %d', ucfirst($keyword), $index),
            'genre' => 'triggered',
            'rule' => '10.16',
            'status' => 'read',
            'ability' => [
                'triggers' => [['kind' => 'keyword', 'keyword' => $keyword]],
                'quick' => false,
                'cost' => null,
                'condition' => $condition,
                'effects' => $effects,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    public static function draw(int $amount, array $fields = []): array
    {
        return ['kind' => 'instruction', 'verb' => 'draw', 'amount' => ['value' => $amount], 'text' => 'draw',
            ...$fields];
    }

    /** @return array<string, mixed> « your Street Cred is even » */
    public static function evenStreetCred(): array
    {
        return [
            'kind' => 'condition',
            'test' => 'compare',
            'left' => ['property' => 'street_cred', 'of' => ['ref' => 'you', 'text' => 'your'], 'text' => 'your ☆'],
            'comparison' => 'even',
            'text' => 'your ☆ is even',
        ];
    }

    public function abilities(string $card): CardAbilities
    {
        if (!isset($this->lines[$card])) {
            return $this->else?->abilities($card) ?? new CardAbilities($card, 'Unit', ['set-a'], []);
        }

        return ArtifactReader::card([
            'schemaVersion' => ArtifactReader::SCHEMAS[0],
            'card' => ['slug' => $card, 'type' => 'Unit', 'sets' => ['set-a']],
            'lines' => $this->lines[$card],
        ], $card);
    }
}
