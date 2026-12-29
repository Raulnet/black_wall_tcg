<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\Combos\DeckAccess;

/**
 * The plays a configuration names (cyberpunk E17/2.4, `document/engine/combos.md#nommer`): chains of the studied deck, their
 * cards and everything that links them, that the synthesis writes whatever their value. It judges what the schema cannot:
 * that each one is a chain, that none is there twice, and that the studied list has access to it ({@see DeckAccess}) —
 * without its cards, a play nobody played would say zero for a deck that cannot play it.
 */
final readonly class NamedPlays
{
    /** The key of a configuration, absent when it names none. */
    public const string KEY = 'plays';

    public function __construct(private DeckAccess $access)
    {
    }

    /** @param array<string, mixed> $configuration */
    public static function isAsked(array $configuration): bool
    {
        return isset($configuration[self::KEY]);
    }

    /**
     * @param array<string, mixed> $configuration valid against its schema
     *
     * @return list<string> what names each play in a synthesis, whatever order its links were written in
     */
    public static function names(array $configuration): array
    {
        return array_map(static function (array $play): string {
            /** @var list<array{from: int, to: int, form: string}> $links */
            $links = $play['links'];
            usort($links, static fn (array $one, array $other): int => ComboLinks::order($one) <=> ComboLinks::order($other));
            $play['links'] = $links;

            return ComboLinks::name($play);
        }, array_values($configuration[self::KEY] ?? []));
    }

    /**
     * @param array<string, mixed>                    $configuration valid against its schema
     * @param array{name: string, list: string, ...}|null $deck      the studied list, `null` when it cannot be read
     *
     * @return iterable<string, string>
     */
    public function violations(array $configuration, ?array $deck): iterable
    {
        if (!self::isAsked($configuration)) {
            return;
        }
        if (!SynthesisCombos::isAsked($configuration)) {
            yield '$.'.self::KEY => '`plays` ne se demande qu\'avec `combos`, qui écrit ses lignes';
        }
        $names = self::names($configuration);
        foreach ($configuration[self::KEY] as $rank => $play) {
            $path = \sprintf('$.%s[%d]', self::KEY, $rank);
            $fault = self::fault($play);
            if (null !== $fault) {
                yield $path.'.links' => $fault;
            }
            if (array_search($names[$rank], $names, true) !== $rank) {
                yield $path => 'la même chaîne est nommée deux fois';
            }
            $missing = null === $deck ? [] : $this->access->missing($play['cards'], $deck['list']);
            if (null !== $deck && [] !== $missing) {
                yield $path.'.cards' => \sprintf(
                    'la liste « %s » n\'y a pas accès, il lui manque %s',
                    $deck['name'],
                    implode(', ', $missing),
                );
            }
        }
    }

    /**
     * Why these cards and these links are not a chain (`document/engine/combos.md#chaine`), `null` when they are one.
     *
     * @param array{cards: list<string>, links: list<array{from: int, to: int, form: string}>} $play
     */
    private static function fault(array $play): ?string
    {
        $last = \count($play['cards']) - 1;
        $places = array_map(ComboLinks::order(...), $play['links']);
        foreach ($places as [$later, $earlier]) {
            if ($later === $earlier || $later > $last) {
                return 'un lien d\'une carte à elle-même, ou vers une carte qu\'il n\'a pas';
            }
        }

        return [] === array_diff(range(1, $last), array_column($places, 0))
            ? null
            : 'une carte que rien ne lie à une carte d\'avant';
    }
}
