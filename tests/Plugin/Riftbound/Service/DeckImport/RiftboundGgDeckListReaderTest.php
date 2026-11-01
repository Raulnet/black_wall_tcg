<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckImport;

use App\Plugin\Riftbound\Exception\InvalidDeckListException;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundGgDeckListReader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Task-236 T1 — the riftbound.gg reader, and the entry measurement of the task replayed
 * (`#entree-236`): 44 lines outside the sideboard, 12 runes, 8 sideboard cards — none for Annie.
 *
 * T1 reads two lists copied verbatim from the Utrecht top 8 (Viktor, Annie); since T4 the last test
 * reads the eight lists `riftbound:decks:convert` wrote into `Resources/Decks/`, with the repository's
 * own parser: the same counts, now as sections.
 */
final class RiftboundGgDeckListReaderTest extends TestCase
{
    public const VIKTOR = <<<'TXT'
        1 Viktor - Herald of the Arcane (OGN-265)
        2 Bellows Breath (SFD-080)
        1 Forbidding Waste (UNL-210)
        2 Vi - Peacekeeper (UNL-176)
        2 Shadow's Call (UNL-165)
        3 Carrion Dredger (UNL-153)
        2 Sprite Fountain (UNL-078)
        1 Chakram Dancer (UNL-071)
        1 Eclipse (UNL-063)
        1 Rockfall Path (SFD-216)
        3 Xin Zhao - Vigilant (SFD-176)
        3 Honest Broker (SFD-155)
        2 Card Sharp (SFD-081)
        5 Mind Rune (OGN-089)
        2 Wages of Pain (SFD-070)
        7 Order Rune (OGN-214)
        3 Stupefy (OGN-095)
        2 Thousand-Tailed Watcher (OGN-116)
        3 Cull the Weak (OGN-209)
        3 Hidden Blade (OGN-213)
        1 The Arena's Greatest (OGN-290)
        1 Facebreaker (OGN-220)
        3 Imperial Decree (OGN-221)
        1 Salvage (OGN-224)
        1 Viktor - Leader (OGN-246)

        Side Board:
        1 Eclipse (UNL-063)
        1 Salvage (OGN-224)
        1 Sprite Fountain (UNL-078)
        1 Safety Inspector (UNL-164)
        1 Ashe - Focused (UNL-169)
        1 Singularity (OGN-105)
        2 Pickpocket (SFD-074)
        TXT;

    public const ANNIE = <<<'TXT'
        1 Annie - Dark Child - Starter (OGS-017)
        2 Vex - Apathetic (UNL-150)
        1 Abandon (UNL-131)
        2 Star-Crossed (UNL-128)
        2 Grim Apothecary (UNL-021)
        3 Inferna (UNL-002)
        1 Seat of Power (SFD-217)
        1 Hard Bargain (SFD-136)
        2 Overzealous Fan (SFD-128)
        3 Rengar - Pouncing (SFD-025)
        3 Long Sword (SFD-022)
        3 Ferrous Forerunner (SFD-021)
        2 Cleave (OGN-004)
        3 Flash (OGS-011)
        1 Annie - Stubborn (OGS-010)
        1 Zaun Warrens (OGN-298)
        1 The Arena's Greatest (OGN-290)
        3 Traveling Merchant (OGN-185)
        3 Stacked Deck (OGN-183)
        5 Chaos Rune (OGN-166)
        3 Kai'Sa - Survivor (OGN-039)
        3 Noxus Hopeful (OGN-012)
        7 Fury Rune (OGN-007)
        TXT;

    private RiftboundGgDeckListReader $reader;

    protected function setUp(): void
    {
        $this->reader = new RiftboundGgDeckListReader();
    }

    public function test_viktor_reads_as_44_cards_12_runes_and_a_sideboard_of_8(): void
    {
        self::assertSame(['main' => 44, 'runes' => 12, 'side' => 8], $this->counts($this->reader->read(self::VIKTOR)));
    }

    public function test_annie_reads_as_44_cards_12_runes_and_no_sideboard(): void
    {
        $entries = $this->reader->read(self::ANNIE);

        self::assertSame(['main' => 44, 'runes' => 12, 'side' => 0], $this->counts($entries));
        self::assertSame(
            ['line' => 1, 'quantity' => 1, 'name' => 'Annie - Dark Child - Starter', 'code' => 'OGS-017', 'side' => false],
            $entries[0],
        );
    }

    public function test_a_variant_and_a_star_code_are_kept_as_printed(): void
    {
        self::assertSame(
            ['OGN-119a', 'OGN-066*'],
            array_column($this->reader->read("1 Some Art (OGN-119a)\n1 Some Star (OGN-066*)\n"), 'code'),
        );
    }

    public function test_a_line_without_a_code_is_refused_and_never_swallowed(): void
    {
        $this->expectException(InvalidDeckListException::class);
        $this->expectExceptionMessage('Malformed riftbound.gg line "3 Hidden Blade" on line 2');

        $this->reader->read("1 Viktor - Leader (OGN-246)\n3 Hidden Blade\n");
    }

    public function test_an_unknown_header_is_refused(): void
    {
        $this->expectException(InvalidDeckListException::class);
        $this->expectExceptionMessage('Unknown riftbound.gg header "Maybe Board" on line 2');

        $this->reader->read("1 Viktor - Leader (OGN-246)\nMaybe Board:\n1 Eclipse (UNL-063)\n");
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function utrechtLists(): iterable
    {
        foreach (['1_azir', '2_viktor', 'top4_diana', 'top4_sett', 'top8_darius', 'top8_master_yi', 'top8_rek_sai'] as $slug) {
            yield $slug => ['utrecht_rq_' . $slug, 8];
        }

        yield 'top8_annie' => ['utrecht_rq_top8_annie', 0];
    }

    #[DataProvider('utrechtLists')]
    public function test_each_converted_utrecht_list_counts_1_1_39_3_12_plus_its_sideboard(string $slug, int $sideboard): void
    {
        $path = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Decks/' . $slug . '.txt';
        $copies = [];
        foreach ((new RiftboundDeckListParser())->parse((string) file_get_contents($path)) as $line) {
            $copies[$line['section']] = ($copies[$line['section']] ?? 0) + $line['quantity'];
        }

        $expected = ['legend' => 1, 'champion' => 1, 'main' => 39, 'battlefield' => 3, 'rune' => 12];
        if ($sideboard > 0) {
            $expected['sideboard'] = $sideboard;
        }

        self::assertSame($expected, $copies);
    }

    /**
     * @param list<array{line: int, quantity: int, name: string, code: string, side: bool}> $entries
     * @return array{main: int, runes: int, side: int}
     */
    private function counts(array $entries): array
    {
        $counts = ['main' => 0, 'runes' => 0, 'side' => 0];
        foreach ($entries as $entry) {
            if ($entry['side']) {
                $counts['side'] += $entry['quantity'];

                continue;
            }

            $counts[str_ends_with($entry['name'], ' Rune') ? 'runes' : 'main'] += $entry['quantity'];
        }

        return $counts;
    }
}
