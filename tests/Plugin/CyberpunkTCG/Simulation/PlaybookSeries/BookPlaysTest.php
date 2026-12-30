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

    private const array LINKS = [['from' => 1, 'to' => 0, 'form' => 'equipped']];

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/book-plays-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/src/Plugin/CyberpunkTCG/Resources/Plays', 0o777, true);
    }

    protected function tearDown(): void
    {
        @unlink($this->file());
    }

    public function test_without_a_library_it_says_what_it_waits_for(): void
    {
        $this->expectExceptionMessage('n\'existe pas encore');

        $this->book()->all();
    }

    public function test_a_play_is_named_with_its_cards_and_its_links_and_nothing_else(): void
    {
        $this->write([
            self::play(['river-ward-detective-on-the-hunt', 'zetatech-faceplate']),
            self::play(['secondhand-bombus']),
            self::play(['river-ward-detective-on-the-hunt', 'mantis-blades'], 'discarded'),
        ]);

        self::assertSame(
            [['cards' => ['river-ward-detective-on-the-hunt', 'zetatech-faceplate'], 'links' => self::LINKS]],
            $this->book()->all(),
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
        $river = ['cards' => ['river-ward-detective-on-the-hunt', 'zetatech-faceplate'], 'links' => self::LINKS];
        $alt = [
            'cards' => ['alt-cunningham-soulkiller-architect', 'hanako-arasaka-daughter-of-the-emperor'],
            'links' => self::LINKS,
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
    private function write(array $plays): void
    {
        file_put_contents($this->file(), json_encode(['plays' => $plays], \JSON_THROW_ON_ERROR));
    }

    private function file(): string
    {
        return $this->root.'/src/Plugin/CyberpunkTCG/Resources/Plays/library.json';
    }
}
