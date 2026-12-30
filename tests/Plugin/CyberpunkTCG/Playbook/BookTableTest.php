<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Playbook\BookTable;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use PHPUnit\Framework\TestCase;

/** The tables of a playbook (cyberpunk E17/4.1), on the tracked example, and on a counter declared here. */
final class BookTableTest extends TestCase
{
    private const string EXAMPLES = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/document/playbook/';

    /** The start *Viktor Vektor*, first against `bbg`, as `document/playbook/README.md#exemple-break` says it. */
    public function testAStartItsLineAndItsIssues(): void
    {
        $rows = $this->table()->chains('bbg', 'first');
        $at = (int) array_search('viktor-vektor-sit-down-and-relax', array_column($rows, 0), true);

        self::assertSame(
            ['4', '3', '—', '—', '', 'tenue 1, DRIFT 1, BREAK 2, fin 0', ''],
            \array_slice($rows[$at], 2),
        );
        self::assertSame(
            ['  → adrenaline-converter', '1>0:equipped', '1', '1', '5', '5,0', '◆'],
            \array_slice($rows[$at + 1], 0, 7),
        );
    }

    /** The line number is what a play is set aside from: its `cards` and its `links` are there. */
    public function testAPlaySaysItsLineInTheLibrary(): void
    {
        $library = explode("\n", $this->library());
        $row = $this->table()->chains('bbg', 'second')[1];

        self::assertSame(
            ['  → mandibular-upgrade', '1>0:equipped', '1', '1', '20', '20,0', '◆'],
            \array_slice($row, 0, 7),
        );
        self::assertStringStartsWith(
            '    {"cards":["adam-smasher-ender-of-legends","mandibular-upgrade"],'
                .'"links":[{"from":1,"to":0,"form":"equipped"}]',
            $library[(int) substr($row[8], 3) - 1],
        );
    }

    /** What is not shown is counted: the plays, the shown ones and these are all there. */
    public function testThePlaysLeftOutAreCounted(): void
    {
        $playbook = $this->playbook();
        foreach (['bbg', 'rrg'] as $signature) {
            foreach (['first', 'second'] as $position) {
                $plays = array_filter(
                    $this->table()->chains($signature, $position),
                    static fn (array $row): bool => '' !== $row[8] && '0' !== $row[2],
                );
                $silent = $this->table()->silent($signature, $position);
                self::assertCount(\count($playbook['plays']) - array_sum($silent), $plays);
            }
        }
    }

    public function testACounterOfOneCardHasALineByForm(): void
    {
        $playbook = $this->playbook();
        $library = json_decode($this->library(), true, 512, \JSON_THROW_ON_ERROR);
        // A card that is also a start: the two never mix.
        $card = $playbook['starts'][0]['cards'][0];
        $counter = [
            'form' => 'defend',
            'reduced' => [['target' => 'gigs', 'total' => 1, 'inWins' => 1]],
            'campaigns' => ['7948046ef001'],
            'games' => 3,
            'wins' => 2,
            'taken' => ['total' => 15, 'inWins' => 10],
        ];
        $unwritten = ['first' => ['answer' => 'unwritten'], 'second' => ['answer' => 'unwritten']];
        $playbook['plays'][] = ['cards' => [$card], 'links' => [], 'matchups' => [
            ['signature' => 'bbg', 'first' => ['answer' => 'weighed', 'counters' => [$counter]]] + $unwritten,
            ['signature' => 'rrg'] + $unwritten,
        ]];
        $library['plays'][] = ['cards' => [$card], 'links' => []];
        $table = BookTable::of($playbook, PlayLibrary::text($library));

        self::assertSame(
            [[$card, 'defend', 'gigs', '3', '2', '15', '—', 'l. '.(7 + \count($library['plays']))]],
            $table->counters('bbg', 'first'),
        );
        self::assertSame([], $table->counters('rrg', 'first'));
        self::assertSame($this->table()->chains('bbg', 'second')[0], $table->chains('bbg', 'second')[0]);
    }

    public function testAPlaybookOfAnotherLibraryIsRefused(): void
    {
        $this->expectExceptionMessage('Le playbook de `yyr_river` ne sort pas de cette bibliothèque');

        BookTable::of(['library' => 'another'] + $this->playbook(), $this->library());
    }

    private function table(): BookTable
    {
        return BookTable::of($this->playbook(), $this->library());
    }

    /** @return array<string, mixed> */
    private function playbook(): array
    {
        $text = (string) file_get_contents(self::EXAMPLES.'playbook-example.json');

        return json_decode($text, true, 512, \JSON_THROW_ON_ERROR);
    }

    private function library(): string
    {
        return (string) file_get_contents(self::EXAMPLES.'playbook-example-library.json');
    }
}
