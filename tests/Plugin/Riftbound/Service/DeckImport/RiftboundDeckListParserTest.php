<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckImport;

use App\Plugin\Riftbound\Exception\InvalidDeckListException;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use PHPUnit\Framework\TestCase;

/**
 * The deck lists of `Resources/Decks` are the only input of `riftbound:decks:import`, and
 * a silently dropped line would produce a deck that is structurally valid but wrong (a
 * 38-card main deck instead of 39). These assertions therefore cover the failure modes
 * the importer cannot detect on its own: an unknown section header and a malformed line
 * must raise, never be skipped.
 */
final class RiftboundDeckListParserTest extends TestCase
{
    private RiftboundDeckListParser $parser;

    protected function setUp(): void
    {
        $this->parser = new RiftboundDeckListParser();
    }

    public function test_it_parses_every_section_of_a_real_deck_list(): void
    {
        $path = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Decks/jinx_champion_deck_origin.txt';
        $lines = $this->parser->parse((string) file_get_contents($path));

        $copies = [];
        foreach ($lines as $line) {
            $copies[$line['section']] = ($copies[$line['section']] ?? 0) + $line['quantity'];
        }

        // The Riftbound deck construction rules: 1 legend, 1 champion, 40 main deck cards
        // (the champion counts as one), 3 battlefields, 12 runes.
        self::assertSame(
            ['legend' => 1, 'champion' => 1, 'main' => 39, 'battlefield' => 3, 'rune' => 12],
            $copies,
        );
        self::assertSame(
            ['quantity' => 1, 'name' => 'Jinx, Loose Cannon', 'section' => 'legend'],
            $lines[0],
        );
    }

    public function test_it_keeps_a_card_name_holding_a_comma_or_punctuation(): void
    {
        $lines = $this->parser->parse("MainDeck:\n2 Get Excited!\n1 Vi, Destructive\n");

        self::assertSame([
            ['quantity' => 2, 'name' => 'Get Excited!', 'section' => 'main'],
            ['quantity' => 1, 'name' => 'Vi, Destructive', 'section' => 'main'],
        ], $lines);
    }

    public function test_it_rejects_an_unknown_section_header(): void
    {
        $this->expectException(InvalidDeckListException::class);
        $this->expectExceptionMessage('Unknown deck section "Sideboard"');

        $this->parser->parse("Sideboard:\n1 Gust\n");
    }

    public function test_it_rejects_a_line_without_a_quantity(): void
    {
        $this->expectException(InvalidDeckListException::class);
        $this->expectExceptionMessage('Malformed deck line "Gust"');

        $this->parser->parse("MainDeck:\nGust\n");
    }

    public function test_it_rejects_a_card_line_before_any_section(): void
    {
        $this->expectException(InvalidDeckListException::class);
        $this->expectExceptionMessage('appears before any section header');

        $this->parser->parse("3 Gust\n");
    }

    public function test_it_derives_the_deck_name_from_the_file_name(): void
    {
        self::assertSame(
            'Jinx Champion Deck Origin',
            $this->parser->deckNameFromPath('/tmp/decks/jinx_champion_deck_origin.txt'),
        );
    }
}
