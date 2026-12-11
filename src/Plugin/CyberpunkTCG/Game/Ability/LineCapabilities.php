<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * <a id="ce-qu-une-ligne-porte"></a>
 * What a line of ability carries, read from its CardAst node — cyberpunk E8/1.6: one {@see Capability} per thing the
 * engine must know how to execute, deduplicated and sorted, and whether a node of it is `unparsed`.
 *
 * Its genre; each keyword it carries alone and `{Quick}`; then, walking its ability in depth, every node by its kind —
 * a keyword trigger (`trigger:play`), a trigger in words (`trigger:` its timing), an event (`event:` each verb, and a
 * keyword it names), an instruction (`verb:`, a keyword it names, its `duration` and `while`), a `choice` or a
 * `delayed` (`node:`, its moment read by the handlers and only its event named, E8/2.17), a condition (`condition:`
 * its test). Targets, filters and amounts are the verb's: the fiche that
 * declares a verb executed executes every form of it the corpus prints.
 */
final class LineCapabilities
{
    /**
     * @param array<mixed> $line the CardAst line
     *
     * @return array{list<Capability>, bool} what it carries, and whether a node of it is unparsed
     */
    public static function of(array $line, LineGenre $genre): array
    {
        $names = ['genre:' . $genre->value => true];
        foreach (\is_array($line['keywords'] ?? null) ? $line['keywords'] : [] as $keyword) {
            $names['keyword:' . (string) $keyword] = true;
        }
        $ability = \is_array($line['ability'] ?? null) ? $line['ability'] : [];
        if (true === ($ability['quick'] ?? false)) {
            $names['keyword:quick'] = true;
        }
        $unparsed = 'unparsed' === ($line['status'] ?? null);
        self::walk($ability, $names, $unparsed);
        ksort($names);

        $capabilities = array_map(static fn (string $name): Capability => Capability::of($name), array_keys($names));

        return [$capabilities, $unparsed];
    }

    /** @param array<string, true> $names */
    private static function walk(mixed $node, array &$names, bool &$unparsed): void
    {
        if (!\is_array($node)) {
            return;
        }
        foreach (self::named($node) as $name) {
            $names[$name] = true;
        }
        $unparsed = $unparsed || 'unparsed' === ($node['kind'] ?? null);
        $delayed = 'delayed' === ($node['kind'] ?? null);
        foreach ($node as $key => $child) {
            // E8/2.17: the moment a created trigger fires at is the `delayed` node's own — its event only is named
            $moment = $delayed && 'trigger' === $key && \is_array($child);
            self::walk($moment ? ($child['event'] ?? null) : $child, $names, $unparsed);
        }
    }

    /**
     * @param array<mixed> $node
     *
     * @return list<string>
     */
    private static function named(array $node): array
    {
        $kind = $node['kind'] ?? null;
        $string = static fn (string $key): ?string => \is_string($node[$key] ?? null) ? $node[$key] : null;

        return array_values(array_filter(match ($kind) {
            'keyword' => ['trigger:' . $string('keyword')],
            'text' => ['trigger:' . $string('timing')],
            'event' => [
                ...array_map(
                    static fn (mixed $verb): string => 'event:' . (\is_string($verb) ? $verb : ''),
                    (array) ($node['verbs'] ?? []),
                ),
                null === $string('keyword') ? null : 'keyword:' . $string('keyword'),
                null === $string('duration') ? null : 'duration:' . $string('duration'),
            ],
            'instruction' => [
                'verb:' . $string('verb'),
                null === $string('keyword') ? null : 'keyword:' . $string('keyword'),
                null === $string('duration') ? null : 'duration:' . $string('duration'),
                null === $string('while') ? null : 'duration:' . $string('while'),
            ],
            'choice', 'delayed' => ['node:' . $kind],
            'condition' => ['condition:' . $string('test')],
            default => [],
        }, static fn (?string $name): bool => null !== $name && !str_ends_with($name, ':')));
    }
}
