<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Playbook\DeckPlaybook;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlaysFile;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkListDomains;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkPrintedCards;
use App\Plugin\CyberpunkTCG\Simulation\Combos\DeckAccess;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkDeckSignature;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The plays set aside by hand (cyberpunk E17/3.3, `document/playbook/README.md#ecarter`), on a real short campaign.
 *
 * @phpstan-import-type Library from PlayLibrary
 */
final class DiscardedPlaysTest extends TestCase
{
    private const string PROJECT = __DIR__.'/../../../..';

    private const string SCHEMAS = self::PROJECT.'/src/Plugin/CyberpunkTCG/Resources/Schema/';

    private const string ADAM = 'adam-smasher-ender-of-legends';

    private const string VIKTOR = 'viktor-vektor-sit-down-and-relax';

    private const string REASON = 'Trop lent : il se joue une fois la partie décidée.';

    /** Adam Smasher and his upgrade: the whole line of this start, second against `bbg`; one play continues it, worth as much. */
    private const array PLAY = [
        'cards' => [self::ADAM, 'mandibular-upgrade'],
        'links' => [['from' => 1, 'to' => 0, 'form' => 'equipped']],
        'lists' => 'all',
        'reason' => self::REASON,
    ];

    public function testTheTrackedFileIsReadAndItsSchemaIsHeld(): void
    {
        $schema = json_decode((string) file_get_contents(self::SCHEMAS.'DiscardedPlays.schema.json'), true);

        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords($schema));
        self::assertSame([], self::file()->read()->forList('no list has this name'));
    }

    public function testTheExampleOfTheDocumentIsRead(): void
    {
        $document = (string) file_get_contents(self::PROJECT.'/src/Plugin/CyberpunkTCG/document/playbook/README.md');
        $section = explode('<a id="ecarter"></a>', $document)[1];
        self::assertSame(1, preg_match('/```json\n(.+?)```/s', $section, $example));

        self::assertFalse(self::file()->parsed($example[1])->areIn(['plays' => []]));
    }

    public function testADiscardedPlayStaysInTheLibraryWithItsReasonAndNothingElseMoves(): void
    {
        $before = self::library(DiscardedPlays::none());
        $after = self::library(self::parsed([self::PLAY]));
        $moved = array_filter(
            $after['plays'],
            static fn (array $play, int $rank): bool => $play !== $before['plays'][$rank],
            \ARRAY_FILTER_USE_BOTH,
        );

        self::assertCount(1, $moved);
        $play = array_values($moved)[0];
        self::assertSame([self::PLAY['cards'], self::PLAY['links']], [$play['cards'], $play['links']]);
        self::assertSame(['state' => 'discarded', 'reason' => self::REASON], $play['lifecycle']);
        self::assertSameSize($before['plays'], $after['plays']);
        self::assertNotSame($before['fingerprint'], $after['fingerprint']);
        $schema = json_decode((string) file_get_contents(self::SCHEMAS.'Play.schema.json'), true);
        self::assertSame([], CyberpunkJsonSchema::validate($play, $schema));
        // The reason survives the next derivation, and leaves with its line of the file.
        self::assertSame(PlayLibrary::text($after), PlayLibrary::text(self::library(self::parsed([self::PLAY]))));
        self::assertSame(PlayLibrary::text($before), PlayLibrary::text(self::library(self::parsed([]))));
    }

    /** ADR 0935, reading 5: it is no line any more, its continuation may be one, and its start stays. */
    public function testAPlayDiscardedForEveryDeckLeavesThePlaybookAndItsContinuationStays(): void
    {
        $line = static fn (array $playbook, string $start): mixed
            => ShortCampaign::answer($playbook, 'starts', $start, 'bbg', 'second')['line']['cards'] ?? null;
        $longer = [self::ADAM, 'mandibular-upgrade', 'mantis-blades'];
        $before = self::playbook(DiscardedPlays::none());
        $after = self::playbook(self::parsed([self::PLAY]));

        // Three plays are worth 20 there: the shortest was the line, then its neighbour is, and its continuation past it.
        self::assertSame(self::PLAY['cards'], $line($before, self::ADAM));
        self::assertSame([self::ADAM, 'mantis-blades'], $line($after, self::ADAM));
        self::assertSame($longer, $line($after, self::ADAM.' mandibular-upgrade'));
        self::assertNotContains(self::PLAY['cards'], array_column($after['plays'], 'cards'));
        self::assertContains($longer, array_column($after['plays'], 'cards'));
        self::assertContains(self::PLAY['cards'], array_column($after['starts'], 'cards'));
        self::assertSame([], $after['discarded']);
        self::assertSame(DeckPlaybook::text($before), DeckPlaybook::text(self::playbook(self::parsed([]))));
    }

    public function testAPlayDiscardedForOneListIsDiscardedInItsPlaybookAlone(): void
    {
        $discarded = self::parsed([['lists' => [ShortCampaign::STUDIED]] + self::PLAY]);

        self::assertSame(
            PlayLibrary::text(self::library(DiscardedPlays::none())),
            PlayLibrary::text(self::library($discarded)),
        );
        self::assertSame([], $discarded->forList('yyr'));
        $playbook = self::playbook($discarded);
        self::assertSame(
            [['cards' => self::PLAY['cards'], 'links' => self::PLAY['links'], 'reason' => self::REASON]],
            $playbook['discarded'],
        );
        self::assertNotContains(self::PLAY['cards'], array_column($playbook['plays'], 'cards'));
    }

    public function testACounterOfOneCardIsDiscardedWithNoLink(): void
    {
        $plays = LibrarySyntheses::document('playbook/library-example.json')['plays'];
        self::assertCount(1, $plays[0]['cards']);
        $after = self::parsed([['cards' => $plays[0]['cards'], 'links' => []] + self::PLAY])->applied($plays);

        self::assertSame('discarded', $after[0]['lifecycle']['state']);
        self::assertSame(\array_slice($plays, 1), \array_slice($after, 1));
    }

    public function testTheLinksMayBeWrittenInAnyOrder(): void
    {
        $links = LibrarySyntheses::links('2>0:equipped 1>0:equipped');
        $library = self::library(self::parsed([
            ['cards' => [...self::PLAY['cards'], 'mantis-blades'], 'links' => $links] + self::PLAY,
        ]));

        self::assertSame(['discarded'], array_values(array_unique(array_diff(
            array_column(array_column($library['plays'], 'lifecycle'), 'state'),
            ['discovered'],
        ))));
    }

    /** Whatever deck it is for: a play that left the book, or a mistake in its links, would say nothing otherwise. */
    public function testAPlayTheLibraryHasNotStopsTheDerivationAndIsNamed(): void
    {
        $discarded = self::parsed([
            self::PLAY,
            ['links' => LibrarySyntheses::links('0>1:played'), 'lists' => [ShortCampaign::STUDIED]] + self::PLAY,
            ['cards' => array_reverse(self::PLAY['cards'])] + self::PLAY,
        ]);

        try {
            self::library($discarded);
            self::fail('It was derived.');
        } catch (\InvalidArgumentException $refused) {
            self::assertStringNotContainsString('$.discarded[0]', $refused->getMessage());
            self::assertStringContainsString(
                '`$.discarded[1]`, « adam-smasher-ender-of-legends → mandibular-upgrade », lié `0>1:played` : '
                .'ces cartes y sont liées autrement, `1>0:equipped`',
                $refused->getMessage(),
            );
            self::assertStringContainsString('`$.discarded[2]`', $refused->getMessage());
            self::assertStringContainsString('aucun play n\'y a ces cartes, dans cet ordre', $refused->getMessage());
        }
    }

    /** @param list<string> $said */
    #[DataProvider('mistakes')]
    public function testAMistakeInTheFileIsNamed(string $json, array $said): void
    {
        try {
            self::file()->parsed($json);
            self::fail('It was read.');
        } catch (\InvalidArgumentException $refused) {
            foreach (['Resources/Plays/discarded.json', ...$said] as $part) {
                self::assertStringContainsString($part, $refused->getMessage());
            }
        }
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function mistakes(): iterable
    {
        $one = static fn (array $change): string => self::json([$change + self::PLAY]);
        $without = static fn (string $key): string => self::json([array_diff_key(self::PLAY, [$key => 0])]);
        yield 'not JSON' => ['{"format": "1.0", "discarded": [,]}', ['pas du JSON']];
        yield 'no reason' => [$without('reason'), ['$.discarded[0]', 'reason']];
        yield 'a blank reason' => [$one(['reason' => ' ']), ['$.discarded[0].reason']];
        yield 'for whom, forgotten' => [$without('lists'), ['$.discarded[0]', 'lists']];
        yield 'for whom, neither' => [$one(['lists' => 'yyr_river']), ['$.discarded[0].lists : ni `"all"`, ni des noms de listes']];
        yield 'no links' => [$without('links'), ['$.discarded[0]', 'links']];
        yield 'an unknown key' => [$one(['raison' => 'x']), ['raison']];
        yield 'a card nothing links' => [$one(['links' => []]), ['$.discarded[0].links', 'rien ne lie']];
        yield 'one card with a link' => [$one(['cards' => ['secondhand-bombus']]), ['$.discarded[0].links : un counter']];
        yield 'every mistake at once' => [
            $one(['links' => [], 'lists' => ['yyr_rivre', 'hanako_control_bbg']]),
            [
                '$.discarded[0].links', '$.discarded[0].lists[0] : la liste « yyr_rivre » n\'existe pas',
                '$.discarded[0].lists[1] : la liste « hanako_control_bbg » n\'y a pas accès, il lui manque '.self::ADAM,
            ],
        ];
        $river = ['lists' => ['yyr_river']] + self::PLAY;
        yield 'twice for every deck' => [self::json([self::PLAY, self::PLAY]), ['$.discarded[1] : `$.discarded[0]`', '`all`']];
        yield 'for a list, then every deck' => [self::json([$river, self::PLAY]), ['$.discarded[1] : `$.discarded[0]`', '`yyr_river`']];
        yield 'for every deck, then a list' => [self::json([self::PLAY, $river]), ['$.discarded[1] : `$.discarded[0]`', '`all`']];
        yield 'twice for a list' => [self::json([$river, $river]), ['$.discarded[1] : `$.discarded[0]`', '`yyr_river`']];
        yield 'a key twice' => [
            str_replace('"format":"1.0"', '"format":"1.0","discarded":[]', self::json([])), ['écrite deux fois'],
        ];
    }

    /** What looks like a key inside a reason is not one. */
    public function testAReasonMayQuoteAndUseColons(): void
    {
        $discarded = self::parsed([['reason' => 'Il dit "non": "links": \\ rien', 'lists' => ['yyr_river']] + self::PLAY]);

        self::assertSame('Il dit "non": "links": \\ rien', $discarded->forList('yyr_river')[0]['reason']);
    }

    public function testAPlayMayBeDiscardedForTwoListsWithTwoReasons(): void
    {
        $viktor = ['cards' => [self::VIKTOR, 'mantis-blades']] + self::PLAY;
        $discarded = self::parsed([
            ['lists' => ['yyr_river'], 'reason' => 'un'] + $viktor, ['lists' => ['yyr'], 'reason' => 'deux'] + $viktor,
        ]);

        self::assertSame(['deux'], array_column($discarded->forList('yyr'), 'reason'));
    }

    /** @return Library */
    private static function library(DiscardedPlays $discarded): array
    {
        return (new PlayLibrary())->of([ShortCampaign::played()], $discarded);
    }

    /** @return array<string, mixed> */
    private static function playbook(DiscardedPlays $discarded): array
    {
        return ShortCampaign::derive(
            [ShortCampaign::played()],
            self::library($discarded),
            discarded: $discarded->forList(ShortCampaign::STUDIED),
        );
    }

    /** @param list<array<string, mixed>> $entries */
    private static function parsed(array $entries): DiscardedPlays
    {
        return self::file()->parsed(self::json($entries));
    }

    /** @param list<array<string, mixed>> $entries */
    private static function json(array $entries): string
    {
        return json_encode(['format' => '1.0', 'discarded' => $entries], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);
    }

    private static function file(): DiscardedPlaysFile
    {
        $parser = new CyberpunkDeckListParser();
        $domains = new CyberpunkListDomains(new CyberpunkPrintedCards(self::PROJECT));

        return new DiscardedPlaysFile(
            self::PROJECT,
            new CyberpunkCampaignLists(new CyberpunkDeckSignature($parser, $domains)),
            new DeckAccess($parser),
        );
    }
}
