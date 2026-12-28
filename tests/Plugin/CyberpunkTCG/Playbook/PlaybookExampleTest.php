<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckList;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * **The two examples of a playbook** (cyberpunk E17/1.3, `document/playbook/README.md#playbook`): nothing derives one yet,
 * so they are held to their schema, to the library of `plays-example.json`, to their two lists, and to the combos and the
 * starts their numbers come from.
 */
final class PlaybookExampleTest extends TestCase
{
    private const string PLUGIN = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/';

    private const int COMPACT = \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR;

    /** The seat of the two games each example is read from, and the position it had there. */
    private const array SEATS = ['river' => ['deck', 'first'], 'hanako' => ['opponent', 'second']];

    private const string ALT = 'alt-cunningham-soulkiller-architect';

    private const string HANAKO = 'hanako-arasaka-daughter-of-the-emperor';

    private const string RIVER = 'river-ward-detective-on-the-hunt';

    public function testTheValidatorKnowsEveryKeywordOfTheSchema(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::schema()));
    }

    #[TestWith(['river'])]
    #[TestWith(['hanako'])]
    public function testTheSchemaTakesTheExample(string $name): void
    {
        self::assertSame([], self::refused(self::book($name)));
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break changes the example of Hanako */
    #[DataProvider('broken')]
    public function testTheSchemaRefusesAnotherForm(\Closure $break, string $path): void
    {
        self::assertSame([$path], array_column(self::refused($break(self::book('hanako'))), 'path'));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function broken(): iterable
    {
        $play = '$.plays[0].matchups[0].';
        $start = '$.starts[0].matchups[0].second';
        $unwritten = ['answer' => 'unwritten'];
        $none = ['total' => 0, 'inWins' => 0];
        foreach ([
            'an unwritten play with no game' => $unwritten + ['games' => 0],
            'an unwritten play with a value' => $unwritten + ['value' => $none],
            'a play weighed without its games' => [
                'answer' => 'weighed', 'campaigns' => ['7b719fc7d0c8'], 'wins' => 0, 'value' => $none,
            ],
            'a play weighed by no campaign' => [
                'answer' => 'weighed', 'campaigns' => [], 'games' => 0, 'wins' => 0, 'value' => $none,
            ],
            'an answer outside the closed list' => ['answer' => 'noAccess'],
            'no answer' => null,
        ] as $case => $answer) {
            yield $case => [self::put(['plays', 0, 'matchups', 0, 'first'], $answer), $play . 'first'];
        }
        yield 'a play that copies its drifts' => [self::put(['plays', 0, 'drifts'], []), '$.plays[0].drifts'];
        yield 'a line without outcomes' => [self::put(['starts', 0, 'matchups', 0, 'second', 'line'], null), $start];
        yield 'a DRIFT of no game' => [
            self::put(['starts', 1, 'matchups', 0, 'second', 'outcomes', 'drifts', 0, 'games'], 0),
            '$.starts[1].matchups[0].second',
        ];
        yield 'a local discard without its reason' => [
            self::put(['discarded'], [['cards' => [self::ALT, self::HANAKO]]]), '$.discarded[0].reason',
        ];
        yield 'two Legends' => [self::put(['deck', 'legends'], [self::ALT, self::RIVER]), '$.deck.legends'];
    }

    /** ADR 0928, point 8: a row no campaign wrote carries no number, and a play nobody played carries a zero. */
    public function testTheThreeAnswersAreDistinct(): void
    {
        $line = [self::ALT, self::HANAKO, self::HANAKO];
        $hanako = self::book('hanako');
        $never = ['answer' => 'weighed', 'campaigns' => ['7b719fc7d0c8'], 'games' => 0, 'wins' => 0,
            'value' => ['total' => 0, 'inWins' => 0]];
        $named = self::put(['plays', 1, 'matchups', 0, 'first'], $never)($hanako);

        self::assertSame([], self::refused($named));
        self::assertSame(['answer' => 'no access'], self::answer(self::book('river'), $line, 'yyr', 'second'));
        self::assertSame(['answer' => 'unwritten'], self::answer($hanako, $line, 'yyr', 'first'));
        self::assertSame(['answer' => 'unwritten'], self::answer($hanako, $line, 'ggy', 'first'));
        self::assertSame(0, self::answer($named, $line, 'yyr', 'first')['games']);
        self::assertSame(1, self::answer($hanako, $line, 'yyr', 'second')['games']);
    }

    #[TestWith(['river'])]
    #[TestWith(['hanako'])]
    public function testItCitesOnlyWhatItsLibraryCarries(string $name): void
    {
        $book = self::book($name);
        $library = self::json('document/playbook/plays-example.json');

        self::assertSame([], self::strangers($book, $library));

        $stranger = [self::ALT, 'pepe-najarro-working-doubles'];
        $book['plays'][] = ['cards' => $stranger, 'matchups' => []];
        self::assertSame([], self::refused($book));
        self::assertSame([self::named($stranger)], self::strangers($book, $library));
    }

    public function testAPlayTheLibraryDiscardedIsRefused(): void
    {
        $book = self::book('river');
        $discarded = [self::RIVER, 'mantis-blades', 'mantis-blades'];
        $book['plays'][] = ['cards' => $discarded, 'matchups' => []];

        $library = self::json('document/playbook/plays-example.json');
        self::assertSame([self::named($discarded)], self::strangers($book, $library));
    }

    #[TestWith(['river'])]
    #[TestWith(['hanako'])]
    public function testItsPlaysAreThoseItsListHasEveryCardOf(string $name): void
    {
        $book = self::book($name);
        $list = self::list($book['deck']['list']);
        $legends = self::cards($list, CyberpunkDeckSection::Legends);
        $cards = [...$legends, ...self::cards($list, CyberpunkDeckSection::Main)];
        sort($legends, \SORT_STRING);

        self::assertSame($legends, $book['deck']['legends']);
        self::assertSame(['river' => 'yyr', 'hanako' => 'bbg'][$name], $book['deck']['signature']);
        $discarded = array_map(self::named(...), array_column($book['discarded'], 'cards'));
        $expected = [];
        foreach (self::json('document/playbook/plays-example.json')['plays'] as $play) {
            if ('discovered' === $play['lifecycle']['state'] && [] === array_diff($play['cards'], $cards)
                && !\in_array(self::named($play['cards']), $discarded, true)) {
                $expected[] = $play['cards'];
            }
        }
        self::assertSame($expected, array_column($book['plays'], 'cards'));
        self::assertSame(self::startsOf($expected), array_column($book['starts'], 'cards'));
    }

    #[TestWith(['river'])]
    #[TestWith(['hanako'])]
    public function testItsNumbersAreThoseOfTheTwoGames(string $name): void
    {
        [$seat, $position] = self::SEATS[$name];
        $book = self::book($name);
        [$matchup] = $book['matchups'];
        $other = 'first' === $position ? 'second' : 'first';
        $plays = array_column($book['plays'], 'cards');
        $suites = self::suites($seat);

        self::assertSame([['id' => '7b719fc7d0c8', 'games' => 2, 'wins' => 1]], $matchup[$position]['campaigns']);
        self::assertSame([], $matchup[$other]['campaigns']);
        self::assertSame(self::json('document/engine/combos-example.json')['points'], $book['points']);
        foreach ([...$book['plays'], ...$book['starts']] as $row) {
            self::assertSame([$matchup['signature']], array_column($row['matchups'], 'signature'));
            self::assertSame(['answer' => 'unwritten'], $row['matchups'][0][$other]);
        }
        foreach ($book['plays'] as $play) {
            $suite = $suites[self::named($play['cards'])];
            self::assertSame(
                ['answer' => 'weighed', 'campaigns' => ['7b719fc7d0c8'], 'games' => $suite['games'],
                    'wins' => $suite['wins'], 'value' => $suite['value']],
                $play['matchups'][0][$position],
            );
        }
        foreach ($book['starts'] as $start) {
            self::assertSame(self::become($seat, $start['cards'], $plays), $start['matchups'][0][$position]);
        }
    }

    /** The BREAK the document writes out: a start of the same two games, whose plays the example's library leaves out. */
    public function testTheBreakOfTheDocumentIsTheOneOfTheGames(): void
    {
        $document = (string) file_get_contents(self::PLUGIN . 'document/playbook/README.md');
        self::assertSame(1, preg_match('/<a id="exemple-break"><\/a>.*?```json\n(.*?)```/s', $document, $found));
        $written = json_decode($found[1], true, 512, \JSON_THROW_ON_ERROR);
        $start = [self::HANAKO, self::HANAKO];

        self::assertSame(1, $written['outcomes']['break']['games']);
        self::assertSame(
            self::become('opponent', $start, array_column(self::suites('opponent'), 'cards')),
            $written,
        );
        $put = self::put(['starts', 0, 'matchups', 0, 'second'], $written);
        self::assertSame([], self::refused($put(self::book('hanako'))));
    }

    #[TestWith(['river'])]
    #[TestWith(['hanako'])]
    public function testItsFingerprintIsTheOneOfItsContent(string $name): void
    {
        $book = self::book($name);
        $content = array_diff_key($book, ['fingerprint' => 0]);

        self::assertSame(self::schema()['required'], array_keys($book));
        self::assertSame(hash('sha256', json_encode($content, self::COMPACT)), $book['fingerprint']);
    }

    /**
     * The answer of a playbook about a play in a matchup, as a reader gets it.
     *
     * @param array<string, mixed> $book
     * @param list<string>         $cards
     *
     * @return array<string, mixed>
     */
    private static function answer(array $book, array $cards, string $signature, string $position): array
    {
        foreach ($book['plays'] as $play) {
            if ($cards === $play['cards']) {
                $rows = array_column($play['matchups'], null, 'signature');

                return $rows[$signature][$position] ?? ['answer' => 'unwritten'];
            }
        }

        return ['answer' => 'no access'];
    }

    /**
     * What a playbook cites and its library does not carry, or has discarded for every deck.
     *
     * @param array<string, mixed> $book
     * @param array<string, mixed> $library
     *
     * @return list<string>
     */
    private static function strangers(array $book, array $library): array
    {
        $known = [$library['fingerprint'], ...array_column($library['campaigns'], 'id')];
        foreach ($library['plays'] as $play) {
            if ('discovered' === $play['lifecycle']['state']) {
                $known[] = self::named($play['cards']);
            }
        }
        $cited = [$book['library']];
        foreach ([...$book['plays'], ...$book['discarded']] as $play) {
            $cited[] = self::named($play['cards']);
        }
        foreach ($book['matchups'] as $matchup) {
            array_push($cited, ...array_column($matchup['first']['campaigns'], 'id'));
            array_push($cited, ...array_column($matchup['second']['campaigns'], 'id'));
        }

        return array_values(array_diff($cited, $known));
    }

    /**
     * A start read from the two games: its line among the plays, then its outcomes. One game is won and the other lost,
     * so an outcome of one game says by its `wins` which game it is: that is how a DRIFT is told from a held line.
     *
     * @param list<string>       $cards
     * @param list<list<string>> $plays
     *
     * @return array<string, mixed>
     */
    private static function become(string $seat, array $cards, array $plays): array
    {
        $start = self::starts($seat)[self::named($cards)];
        $line = self::line($seat, $cards, $plays);
        $weight = ['answer' => 'weighed', 'campaigns' => ['7b719fc7d0c8'], 'games' => $start['games'],
            'wins' => $start['wins'], 'line' => $line];
        if ($line === $cards) {
            return $weight + ['outcomes' => null];
        }
        $next = $line[\count($cards)];
        $held = self::suites($seat)[self::named([...$cards, $next])];
        $first = ['games' => 0, 'counter' => ['none' => 0, 'cards' => []]];
        $drifts = [];
        foreach ($start['followed'] as $followed) {
            if ($next === $followed['card']) {
                $first = $followed;
            } elseif (0 === (1 === $followed['wins'] ? $held['wins'] : $held['games'] - $held['wins'])) {
                self::assertSame(1, $followed['games']);
                $drifts[] = ['counter' => self::counter($followed)] + $followed;
            }
        }
        $drifts = array_map(static fn (array $drift): array => ['card' => $drift['card'], 'games' => $drift['games'],
            'wins' => $drift['wins'], 'value' => $drift['value'], 'counter' => $drift['counter']], $drifts);
        $outcomes = [
            'held' => ['games' => $held['games'], 'wins' => $held['wins'], 'value' => $held['value'],
                'counter' => self::counter($first)],
            'drifts' => $drifts,
            'break' => self::ending($start['interrupted']),
            'gameOver' => self::ending($start['gameOver']),
        ];
        $all = [$outcomes['held'], ...$drifts, $outcomes['break'], $outcomes['gameOver']];
        self::assertSame($start['games'], array_sum(array_column($all, 'games')));
        self::assertSame($start['wins'], array_sum(array_column($all, 'wins')));

        return $weight + ['outcomes' => $outcomes];
    }

    /**
     * @param list<string>       $cards
     * @param list<list<string>> $plays
     *
     * @return list<string> the play of the greatest total value from this start, the shortest when two are equal
     */
    private static function line(string $seat, array $cards, array $plays): array
    {
        $suites = self::suites($seat);
        $from = array_values(array_filter(
            $plays,
            static fn (array $play): bool => $cards === \array_slice($play, 0, \count($cards)),
        ));
        usort($from, static fn (array $one, array $other): int => [
            -$suites[self::named($one)]['value']['total'], \count($one), self::named($one),
        ] <=> [
            -$suites[self::named($other)]['value']['total'], \count($other), self::named($other),
        ]);

        return $from[0];
    }

    /**
     * @param array<string, mixed> $issue
     *
     * @return array<string, mixed>
     */
    private static function counter(array $issue): array
    {
        return ['games' => $issue['games']] + $issue['counter'];
    }

    /**
     * @param array<string, mixed> $issue
     *
     * @return array<string, mixed>
     */
    private static function ending(array $issue): array
    {
        return ['games' => $issue['games'], 'wins' => $issue['wins'], 'counter' => self::counter($issue)];
    }

    /**
     * @param list<list<string>> $plays
     *
     * @return list<list<string>> every play without its last cards, once each, in the order of the cards
     */
    private static function startsOf(array $plays): array
    {
        $starts = [];
        foreach ($plays as $play) {
            for ($length = 1; $length < \count($play); ++$length) {
                $start = \array_slice($play, 0, $length);
                $starts[self::named($start)] = $start;
            }
        }
        ksort($starts, \SORT_STRING);

        return array_values($starts);
    }

    private static function list(string $name): CyberpunkDeckList
    {
        $text = (string) file_get_contents(self::PLUGIN . 'Resources/Decks/' . $name . '.txt');

        return (new CyberpunkDeckListParser())->parse($text);
    }

    /** @return list<string> the keys of the cards of a section */
    private static function cards(CyberpunkDeckList $list, CyberpunkDeckSection $section): array
    {
        $slugs = array_column(self::json('Cards/cards.json')['cards'], 'slug', 'display_name');
        $cards = [];
        foreach ($list->lines as $line) {
            if ($section === $line->section) {
                $cards[] = $slugs[$line->displayName()];
            }
        }

        return $cards;
    }

    /**
     * @param list<int|string> $path
     *
     * @return \Closure(array<string, mixed>): array<string, mixed>
     */
    private static function put(array $path, mixed $value): \Closure
    {
        return static function (array $book) use ($path, $value): array {
            $at = &$book;
            foreach ($path as $key) {
                $at = &$at[$key];
            }
            $at = $value;

            return $book;
        };
    }

    /** @return array<string, array<string, mixed>> */
    private static function suites(string $seat): array
    {
        return self::rows(self::json('document/engine/combos-example.json')[$seat]['graph']['suites']);
    }

    /** @return array<string, array<string, mixed>> */
    private static function starts(string $seat): array
    {
        return self::rows(self::json('document/engine/starts-example.json')[$seat]);
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, array<string, mixed>>
     */
    private static function rows(array $rows): array
    {
        $named = [];
        foreach ($rows as $row) {
            $named[self::named($row['cards'])] = $row;
        }

        return $named;
    }

    /** @param array<mixed> $cards */
    private static function named(array $cards): string
    {
        return implode('/', $cards);
    }

    /**
     * @param array<string, mixed> $book
     *
     * @return list<array<string, string>>
     */
    private static function refused(array $book): array
    {
        return (new CyberpunkJsonSchemaValidator())->validate($book, self::schema());
    }

    /** @return array<string, mixed> */
    private static function schema(): array
    {
        return self::json('Resources/Schema/Playbook.schema.json');
    }

    /** @return array<string, mixed> */
    private static function book(string $name): array
    {
        return self::json('document/playbook/playbook-example-' . $name . '.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::PLUGIN . $file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
