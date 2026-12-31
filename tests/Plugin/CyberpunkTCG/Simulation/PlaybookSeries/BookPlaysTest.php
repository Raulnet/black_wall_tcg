<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation\PlaybookSeries;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Simulation\Combos\DeckAccess;
use App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries\BookPlays;
use PHPUnit\Framework\TestCase;

/** The plays of the library a campaign can name (cyberpunk E17/4.3), on libraries written in a temporary directory. */
final class BookPlaysTest extends TestCase
{
    private const string DECKS = __DIR__.'/../../../../../src/Plugin/CyberpunkTCG/Resources/Decks/';

    private const string PLAYBOOK = 'Decks/yyr_river.playbook.json';

    private const array COUNTERS = [['form' => 'attack', 'targets' => ['power']]];

    private const array LINKS = [['from' => 1, 'to' => 0, 'form' => 'equipped']];

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/book-plays-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/src/Plugin/CyberpunkTCG/Resources/Plays', 0o777, true);
        mkdir($this->root.'/src/Plugin/CyberpunkTCG/Resources/Decks');
    }

    protected function tearDown(): void
    {
        @unlink($this->file());
        @unlink($this->file(self::PLAYBOOK));
    }

    public function test_without_a_library_it_says_what_it_waits_for(): void
    {
        $this->expectExceptionMessage('n\'existe pas encore');

        $this->book()->all();
    }

    public function test_a_play_is_named_with_its_cards_its_links_and_its_intention(): void
    {
        $this->write([
            self::play(['river-ward-detective-on-the-hunt', 'zetatech-faceplate']),
            ['links' => [], 'categories' => ['counter'], 'counters' => self::COUNTERS] + self::play(['secondhand-bombus']),
            self::play(['river-ward-detective-on-the-hunt', 'mantis-blades'], 'discarded'),
        ]);

        self::assertSame(
            [
                [
                    'cards' => ['river-ward-detective-on-the-hunt', 'zetatech-faceplate'],
                    'links' => self::LINKS,
                    'intention' => null,
                ],
                [
                    'cards' => ['secondhand-bombus'],
                    'links' => [],
                    'intention' => ['categories' => ['counter'], 'counters' => self::COUNTERS],
                ],
            ],
            $this->book()->all(),
        );
    }

    /** What the playbook of the list says: a pool is as played as all its plays, a form of a counter is not added to another. */
    public function test_the_pools_come_whole_the_most_played_first(): void
    {
        $named = static fn (string $one, string $other): array => ['cards' => [$one, $other], 'links' => self::LINKS, 'intention' => null];
        $alone = ['cards' => ['e'], 'links' => [], 'intention' => null];
        $plays = [$named('a', 'b'), $named('a', 'c'), $named('b', 'a'), $named('c', 'd'), $named('d', 'c'), $alone];
        self::assertSame(
            [[$plays[0], $plays[2]], [$plays[1]], [$plays[3], $plays[4]], [$alone]],
            $this->book()->byPool($plays, 'yyr_river'),
            'without a playbook, the order of the library',
        );

        $weighed = static fn (array $play, array $first, array $second): array => [
            'cards' => $play['cards'],
            'links' => $play['links'],
            'matchups' => [['signature' => 'yyr', 'first' => $first, 'second' => $second]],
        ];
        $unwritten = ['answer' => 'unwritten'];
        $this->write([
            $weighed($plays[1], ['answer' => 'weighed', 'games' => 5], $unwritten),
            $weighed($plays[3], ['answer' => 'weighed', 'games' => 3], ['answer' => 'weighed', 'games' => 1]),
            $weighed($plays[4], ['answer' => 'weighed', 'games' => 2], $unwritten),
            $weighed($alone, ['answer' => 'weighed', 'counters' => [['games' => 4], ['games' => 3]]], $unwritten),
        ], self::PLAYBOOK);
        self::assertSame(
            [[$plays[3], $plays[4]], [$plays[1]], [$alone], [$plays[0], $plays[2]]],
            $this->book()->byPool($plays, 'yyr_river'),
        );
    }

    public function test_a_library_that_does_not_say_the_links_is_refused(): void
    {
        $play = self::play(['river-ward-detective-on-the-hunt', 'zetatech-faceplate']);
        unset($play['links']);
        $this->write([$play]);

        $this->expectExceptionMessage('river-ward-detective-on-the-hunt → zetatech-faceplate');

        $this->book()->all();
    }

    public function test_a_list_is_given_only_the_plays_it_has_every_card_of(): void
    {
        $river = ['cards' => ['river-ward-detective-on-the-hunt', 'zetatech-faceplate'], 'links' => self::LINKS, 'intention' => null];
        $alt = [
            'cards' => ['alt-cunningham-soulkiller-architect', 'hanako-arasaka-daughter-of-the-emperor'],
            'links' => self::LINKS,
            'intention' => null,
        ];
        $list = static fn (string $name): string => (string) file_get_contents(self::DECKS.$name.'.txt');

        self::assertSame([$river], $this->book()->accessible([$river, $alt], $list('yyr_river')));
        self::assertSame([$alt], $this->book()->accessible([$river, $alt], $list('hanako_control_bbg')));
    }

    private function book(): BookPlays
    {
        return new BookPlays($this->root, new DeckAccess(new CyberpunkDeckListParser()));
    }

    /**
     * @param list<string> $cards
     *
     * @return array<string, mixed>
     */
    private static function play(array $cards, string $state = 'discovered'): array
    {
        return ['cards' => $cards, 'links' => self::LINKS, 'lifecycle' => ['state' => $state]];
    }

    /** @param list<array<string, mixed>> $plays */
    private function write(array $plays, string $file = 'Plays/library.json'): void
    {
        file_put_contents($this->file($file), json_encode(['plays' => $plays], \JSON_THROW_ON_ERROR));
    }

    private function file(string $file = 'Plays/library.json'): string
    {
        return $this->root.'/src/Plugin/CyberpunkTCG/Resources/'.$file;
    }
}
