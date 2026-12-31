<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\Combos\DeckAccess;

/**
 * The plays a configuration names (cyberpunk E17/2.4, E18/2.1, `document/engine/combos.md#nommer`): the studied deck's,
 * by their cards and everything that links them. Those of {@see KEY} are chains the synthesis writes whatever their value;
 * those of {@see JOURNEY_KEY} are only recognised by the journeys, a counter of a single card among them.
 *
 * It judges what the schema cannot: that each one is a play, that none is there twice, and that the studied list has
 * access to it ({@see DeckAccess}) — without its cards, a play nobody played would say zero for a deck that cannot play it.
 *
 * @phpstan-type Named array{
 *     cards: list<string>,
 *     links: list<array{from: int, to: int, form: string}>,
 *     intention?: array<string, mixed>|null,
 * }
 */
final readonly class NamedPlays
{
    /** The key of a configuration, absent when it names none. */
    public const string KEY = 'plays';

    /** The key of the plays that force no line: the journeys alone read them. */
    public const string JOURNEY_KEY = 'journeyPlays';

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
        return array_map(self::name(...), array_values($configuration[self::KEY] ?? []));
    }

    /**
     * @param array<string, mixed> $configuration valid against its schema
     *
     * @return list<Named> every play the journeys recognise, those that force a line first
     */
    public static function all(array $configuration): array
    {
        /** @var array{plays?: list<Named>, journeyPlays?: list<Named>} $configuration */
        return [...$configuration[self::KEY] ?? [], ...$configuration[self::JOURNEY_KEY] ?? []];
    }

    /**
     * @param array<string, mixed>                    $configuration valid against its schema
     * @param array{name: string, list: string, ...}|null $deck      the studied list, `null` when it cannot be read
     *
     * @return iterable<string, string>
     */
    public function violations(array $configuration, ?array $deck): iterable
    {
        if (self::isAsked($configuration) && !SynthesisCombos::isAsked($configuration)) {
            yield '$.'.self::KEY => '`plays` ne se demande qu\'avec `combos`, qui écrit ses lignes';
        }
        if (isset($configuration[self::JOURNEY_KEY]) && !SynthesisJourneys::isAsked($configuration)) {
            yield '$.'.self::JOURNEY_KEY => '`journeyPlays` ne se demande qu\'avec `journeys`, qui seul les lit';
        }
        $named = [];
        foreach ([self::KEY, self::JOURNEY_KEY] as $key) {
            foreach ($configuration[$key] ?? [] as $rank => $play) {
                $path = \sprintf('$.%s[%d]', $key, $rank);
                yield from self::play($play, $configuration, $path);
                $name = self::name($play);
                if (isset($named[$name])) {
                    yield $path => 'la même chaîne est nommée deux fois';
                }
                $named[$name] = true;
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
    }

    /**
     * @param Named                $play
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string, string>
     */
    private static function play(array $play, array $configuration, string $path): iterable
    {
        $fault = self::fault($play);
        if (null !== $fault) {
            yield $path.'.links' => $fault;
        }
        $asked = SynthesisJourneys::isAsked($configuration);
        if ($asked !== \array_key_exists('intention', $play)) {
            yield $path.'.intention' => $asked
                ? 'manque : `journeys` en fait un pas, un pool de cartes et une intention'
                : 'ne s\'écrit qu\'avec `journeys`, qui seul la lit';
        }
        $intention = $play['intention'] ?? ['categories' => []];
        $counters = \in_array('counter', $intention['categories'], true);
        if ($counters !== isset($intention['counters'])) {
            yield $path.'.intention' => 'des counters avec la catégorie `counter`, et jamais sans elle';
        }
        if (1 !== \count($play['cards'])) {
            return;
        }
        if (!$counters) {
            yield $path.'.cards' => 'une carte seule n\'est un play que si son intention est `counter`';
        }
        if (!SynthesisCounters::isAsked($configuration)) {
            yield $path.'.cards' => 'un counter d\'une carte ne se nomme qu\'avec `counters`, qui relève s\'il a agi';
        }
    }

    /** @param Named $play */
    private static function name(array $play): string
    {
        $play['links'] = ComboLinks::sorted($play['links']);

        return ComboLinks::name($play);
    }

    /**
     * Why these cards and these links are not a chain (`document/engine/combos.md#chaine`), `null` when they are
     * one; one card alone has no link.
     *
     * @param array{cards: list<string>, links: list<array{from: int, to: int, form: string}>, ...} $play
     */
    public static function fault(array $play): ?string
    {
        $last = \count($play['cards']) - 1;
        $places = array_map(ComboLinks::order(...), $play['links']);
        foreach ($places as [$later, $earlier]) {
            if ($later === $earlier || $later > $last) {
                return 'un lien d\'une carte à elle-même, ou vers une carte qu\'il n\'a pas';
            }
        }

        return 0 === $last || [] === array_diff(range(1, $last), array_column($places, 0))
            ? null
            : 'une carte que rien ne lie à une carte d\'avant';
    }
}
