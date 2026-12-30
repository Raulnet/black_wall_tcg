<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Playbook\DeckPlaybook;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\PlaybookGuard;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The example of a playbook** (cyberpunk E17/3.2, `document/playbook/README.md#exemple-playbook`): the one of
 * *yyr_river* and its library, derived from {@see ShortCampaign}, held to its schema, to its guard, and to what the
 * document says of it.
 */
final class PlaybookExampleTest extends TestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    public function testTheSchemaTakesTheExampleAndTheValidatorKnowsAllOfIt(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::schema()));
        self::assertSame([], self::refused(self::book()));
        self::assertSame(self::schema()['required'], array_keys(self::book()));
    }

    public function testTheExampleIsTheDerivationOfTheShortCampaign(): void
    {
        $campaigns = [ShortCampaign::played()];

        $library = (new PlayLibrary())->of($campaigns, DiscardedPlays::none());
        self::assertSame(self::file('playbook-example-library.json'), PlayLibrary::text($library));
        self::assertSame(self::file('playbook-example.json'), DeckPlaybook::text(ShortCampaign::playbook($campaigns)));
    }

    /** Every form a playbook may take is one the schema accepts, the opponent's included. */
    public function testTheSchemaTakesWhatTheDerivationGives(): void
    {
        $campaigns = [ShortCampaign::played(), ShortCampaign::played(seed: 13)];
        foreach ([ShortCampaign::STUDIED, 'hanako_control_bbg', 'ola_rrg'] as $list) {
            self::assertSame([], self::refused(ShortCampaign::playbook($campaigns, $list)), $list);
        }
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break */
    #[DataProvider('broken')]
    public function testTheSchemaRefuses(\Closure $break, string $path): void
    {
        self::assertContains($path, array_column(self::refused($break(self::book())), 'path'));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function broken(): iterable
    {
        [$play, $start] = [self::weighed('plays'), self::weighed('starts')];
        yield 'an unwritten play with a number' => [
            self::put([...$play, 'first'], ['answer' => 'unwritten', 'games' => 0]), self::path([...$play, 'first']),
        ];
        yield 'a play weighed by no campaign' => [self::put([...$play, 'first', 'campaigns'], []), self::path([...$play, 'first'])];
        yield 'a play without its links' => [self::drop(['plays', 0], 'links'), '$.plays[0].links'];
        yield 'a play that copies its drifts' => [self::put(['plays', 0, 'drifts'], []), '$.plays[0].drifts'];
        yield 'a line without outcomes' => [self::drop([...$start, 'first'], 'outcomes'), self::path([...$start, 'first'])];
        yield 'a DRIFT of no game' => [
            self::put([...$start, 'first', 'outcomes', 'drifts', 0, 'games'], 0), self::path([...$start, 'first']),
        ];
        yield 'the version before' => [self::put(['format'], '1.0'), '$.format'];
        yield 'a local discard without its reason' => [
            self::put(['discarded'], [['cards' => ['mantis-blades'], 'links' => []]]), '$.discarded[0].reason',
        ];
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break */
    #[DataProvider('unheld')]
    public function testTheGuardSaysWhatTheSchemaCannot(\Closure $break, string $path): void
    {
        $library = json_decode(self::file('playbook-example-library.json'), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame([], iterator_to_array(PlaybookGuard::violations(self::book(), $library)));

        $broken = $break(self::book());
        self::assertSame([], self::refused($broken));
        self::assertArrayHasKey($path, iterator_to_array(PlaybookGuard::violations($broken, $library)));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function unheld(): iterable
    {
        [$play, $start] = [self::weighed('plays'), self::weighed('starts')];
        $none = str_repeat('0', 64);
        yield 'another content' => [self::put(['points', 'gigs'], 6), '$.fingerprint'];
        yield 'another library' => [self::put(['library'], $none), '$.library'];
        yield 'a play the library has not' => [
            self::put(['plays', 0, 'cards', 0], 'pepe-najarro-working-doubles'), '$.plays[0]',
        ];
        yield 'plays out of order' => [static function (array $book): array {
            [$book['plays'][0], $book['plays'][1]] = [$book['plays'][1], $book['plays'][0]];

            return $book;
        }, '$.plays[1]'];
        yield 'a start left out' => [static function (array $book): array {
            array_shift($book['starts']);

            return $book;
        }, '$.starts'];
        yield 'a matchup left out' => [self::put(['plays', 0, 'matchups'], []), '$.plays[0].matchups'];
        yield 'a discarded play still weighed' => [static function (array $book): array {
            $book['discarded'] = [array_intersect_key($book['plays'][0], ['cards' => 0, 'links' => 0]) + ['reason' => 'essai']];

            return $book;
        }, '$.discarded'];
        yield 'a campaign the matchup has not' => [
            self::put([...$play, 'first', 'campaigns'], ['0123456789ab']), self::path([...$play, 'first', 'campaigns']),
        ];
        yield 'outcomes that do not make the start' => [
            self::put([...$start, 'first', 'outcomes', 'break', 'games'], 9), self::path([...$start, 'first', 'outcomes']),
        ];
        yield 'a line from another start' => [
            self::put([...$start, 'first', 'line'], [
                'cards' => ['sketchy-ripper', 'zetatech-faceplate'], 'links' => LibrarySyntheses::links('1>0:equipped'),
            ]),
            self::path([...$start, 'first', 'line']),
        ];
    }

    /** The table of the document (`#exemple-playbook`): each of its rows, where it says. */
    public function testTheDocumentSaysWhatTheExampleHolds(): void
    {
        $document = self::file('README.md');
        $viktor = ShortCampaign::answer(self::book(), 'starts', 'viktor-vektor-sit-down-and-relax', 'bbg', 'first');

        self::assertSame(1, preg_match('/<a id="exemple-break"><\/a>.*?```json\n(.*?)```/s', $document, $found));
        self::assertSame($viktor, json_decode($found[1], true, 512, \JSON_THROW_ON_ERROR));
    }

    /** @return list<int|string> the path of the first play, or of the first start with a DRIFT, weighed against `bbg` */
    private static function weighed(string $key): array
    {
        foreach (self::book()[$key] as $rank => $row) {
            $answer = $row['matchups'][0]['first'];
            if ('plays' === $key ? isset($answer['games']) : [] !== ($answer['outcomes']['drifts'] ?? [])) {
                return [$key, $rank, 'matchups', 0];
            }
        }
        self::fail('Nothing is weighed.');
    }

    /** @param list<int|string> $path */
    private static function path(array $path): string
    {
        return '$'.implode('', array_map(
            static fn (int|string $key): string => \is_int($key) ? \sprintf('[%d]', $key) : '.'.$key,
            $path,
        ));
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

    /**
     * @param list<int|string> $path
     *
     * @return \Closure(array<string, mixed>): array<string, mixed>
     */
    private static function drop(array $path, string $gone): \Closure
    {
        return static function (array $book) use ($path, $gone): array {
            $at = &$book;
            foreach ($path as $key) {
                $at = &$at[$key];
            }
            unset($at[$gone]);

            return $book;
        };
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
        $schema = (string) file_get_contents(self::PLUGIN.'Resources/Schema/Playbook.schema.json');

        return json_decode($schema, true, 512, \JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    private static function book(): array
    {
        return json_decode(self::file('playbook-example.json'), true, 512, \JSON_THROW_ON_ERROR);
    }

    private static function file(string $name): string
    {
        return (string) file_get_contents(self::PLUGIN.'document/playbook/'.$name);
    }
}
