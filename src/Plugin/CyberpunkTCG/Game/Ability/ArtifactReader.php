<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * <a id="la-lecture"></a>
 * One CardAst artifact → the {@see CardAbilities} the engine walks — cyberpunk E8/1.6, shared by both readers.
 *
 * It reads only a schema it knows (`SCHEMAS`): an artifact of another version, of another card, or that carries a
 * genre, a bearer or a node kind outside the closed vocabularies throws {@see UnreadableAbilities}, naming the card.
 * It does not validate the artifact against the JSON schema — `cyberpunk:ast:generate` refuses to write one that
 * fails it — and never compiles anything.
 */
final class ArtifactReader
{
    /** The versions of `Resources/Schema/CardAst.schema.json` the engine reads. */
    public const array SCHEMAS = ['1.6'];

    /** @param array<mixed> $artifact */
    public static function card(array $artifact, string $card): CardAbilities
    {
        $version = $artifact['schemaVersion'] ?? null;
        if (!\in_array($version, self::SCHEMAS, true)) {
            throw UnreadableAbilities::of($card, sprintf(
                'its schema is %s, the engine reads %s',
                \is_string($version) ? $version : 'none',
                implode(', ', self::SCHEMAS),
            ));
        }
        $head = \is_array($artifact['card'] ?? null) ? $artifact['card'] : [];
        if ($card !== ($head['slug'] ?? null) || !\is_array($artifact['lines'] ?? null)) {
            throw UnreadableAbilities::of($card, 'its artifact is not this card\'s, or carries no lines');
        }
        try {
            $lines = array_map(self::line(...), array_values($artifact['lines']));
        } catch (\InvalidArgumentException|\ValueError|\TypeError $refused) {
            throw UnreadableAbilities::of($card, $refused->getMessage());
        }

        return new CardAbilities(
            $card,
            \is_string($head['type'] ?? null) ? $head['type'] : '?',
            array_values(array_filter((array) ($head['sets'] ?? []), 'is_string')),
            $lines,
        );
    }

    private static function line(mixed $line): AbilityLine
    {
        if (!\is_array($line) || !\is_int($line['index'] ?? null) || !\is_string($line['text'] ?? null)) {
            throw new \InvalidArgumentException('a line has an index and a text');
        }
        $genre = LineGenre::tryFrom((string) ($line['genre'] ?? ''))
            ?? throw new \InvalidArgumentException(sprintf('« %s » is not a genre of a line', $line['genre'] ?? ''));
        [$carries, $unparsed] = $genre->isAbility() ? LineCapabilities::of($line, $genre) : [[], false];
        $bearer = \is_array($line['bearer'] ?? null) ? $line['bearer'] : null;

        return new AbilityLine(
            $line['index'],
            $line['text'],
            $genre,
            \is_string($line['rule'] ?? null) ? $line['rule'] : null,
            array_values(array_map('strval', (array) ($line['keywords'] ?? []))),
            null === $bearer ? null : new Bearer(
                (string) ($bearer['by'] ?? ''),
                \is_string($bearer['rule'] ?? null) ? $bearer['rule'] : null,
                \is_string($bearer['because'] ?? null) ? $bearer['because'] : null,
                \is_string($bearer['question'] ?? null) ? $bearer['question'] : null,
            ),
            \is_array($line['ability'] ?? null) ? ArtifactNodes::ability($line['ability']) : null,
            \is_int($line['ofLine'] ?? null) ? $line['ofLine'] : null,
            $carries,
            $unparsed,
        );
    }
}
