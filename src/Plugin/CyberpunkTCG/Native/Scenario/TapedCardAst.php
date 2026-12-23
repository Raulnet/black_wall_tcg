<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\ArtifactReader;
use App\Plugin\CyberpunkTCG\Game\Ability\CardAbilities;

/**
 * The CardAst a test read a card from (cyberpunk E12/2.9): the artifact its `CardAbilities` came from, whole when it is
 * the corpus's, completed when the test wrote its lines by hand — a header, a status, its text. A line a test built as
 * an object is written back from it, its ability from the node it was read from.
 */
final class TapedCardAst
{
    private const array COMPUTED_FROM = [
        'corpus' => 'carte fictive',
        'rulebook' => 'NOV 17, 2026',
        'keywords' => '1.3',
        'vocabulary' => '1.1',
    ];

    /** @return array<string, mixed> */
    public static function of(CardAbilities $card, string $type): array
    {
        $artifact = EngineOrigins::of($card);
        if (\is_array($artifact) && isset($artifact['computedFrom'])) {
            return $artifact;
        }
        $lines = \is_array($artifact) ? $artifact['lines'] : array_map(self::line(...), $card->lines);
        $lines = array_map(self::worded(...), $lines);
        $texts = array_column($lines, 'text');

        return [
            'schemaVersion' => ArtifactReader::SCHEMAS[0],
            'computedFrom' => self::COMPUTED_FROM,
            'card' => ['slug' => $card->card, 'number' => '000', 'name' => $card->card, 'type' => $type,
                'sets' => $card->sets],
            'text' => [] === $texts ? null : implode("\n", $texts),
            'status' => self::status(array_column($lines, 'status')),
            'lines' => $lines,
        ];
    }

    /**
     * The schema wants the words of what a quantity is read on (`of`); two tests leave them out, and get those of the
     * quantity. No rule reads them.
     *
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function worded(array $node): array
    {
        if (isset($node['of']['ref'], $node['text']) && !isset($node['of']['text'])) {
            $node['of']['text'] = $node['text'];
        }

        return array_map(static fn (mixed $inner): mixed => \is_array($inner) ? self::worded($inner) : $inner, $node);
    }

    /** @param list<string> $lines the status of each line */
    private static function status(array $lines): string
    {
        $unread = \count(array_keys($lines, 'unparsed', true));

        return match (true) {
            [] === $lines => 'empty',
            0 === $unread => 'complete',
            \in_array('read', $lines, true) => 'partial',
            default => 'unparsed',
        };
    }

    /** @return array<string, mixed> */
    private static function line(AbilityLine $line): array
    {
        $written = [
            'index' => $line->index,
            'text' => $line->text,
            'genre' => $line->genre->value,
            'rule' => $line->rule,
            'status' => $line->isAbility() ? 'read' : 'not_ability',
        ];
        if (null === $line->ability) {
            return $written;
        }
        $node = EngineOrigins::of($line->ability);
        if (!\is_array($node) || [] !== $line->keywords || null !== $line->bearer || null !== $line->ofLine) {
            throw new \LogicException(sprintf('The line « %s » cannot be written back as a CardAst.', $line->text));
        }

        if (\is_array($node['cost'] ?? null)) {
            $node['cost'] += ['eddies' => null, 'spend' => false, 'text' => $line->text];
        }

        return $written + ['ability' => $node + [
            'triggers' => [],
            'quick' => false,
            'cost' => null,
            'condition' => null,
        ]];
    }
}
