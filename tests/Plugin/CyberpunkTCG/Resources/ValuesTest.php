<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Resources;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisValues;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The declared part of the values** (cyberpunk E16/1.2): `Resources/Values/values.json` validates its schema, and
 * says what `document/values/README.md` says — the same sentences, the same rules, the same numbers, row by row.
 *
 * That each cited rule still reads as it did is not asked here: `make rules-check GAME=cyberpunk` asks it.
 */
final class ValuesTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../../..';
    private const string PLUGIN = '/src/Plugin/CyberpunkTCG';
    private const string SCHEMA = self::PLUGIN.'/Resources/Schema/Values.schema.json';
    private const string FILE = self::PLUGIN.'/Resources/Values/values.json';
    private const string DOCUMENT = self::PLUGIN.'/document/values/README.md';

    /** The group of a default => the anchor its table stands under. */
    private const array GROUPS = [
        'payment' => 'defauts-paiement',
        'play' => 'defauts-cartes',
        'hand_and_deck' => 'defauts-pioche',
        'field' => 'defauts-field',
        'gigs' => 'defauts-gigs',
    ];

    public function testTheSchemaUsesOnlyTheKeywordsItsValidatorChecks(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::json(self::SCHEMA)));
    }

    public function testTheFileValidatesItsSchemaAndTheSchemaRefusesWhatItCloses(): void
    {
        $values = self::json(self::FILE);
        self::assertSame([], CyberpunkJsonSchema::validate($values, self::json(self::SCHEMA)));

        $broken = $values;
        unset($broken['rules'][0]['fingerprint']);
        self::assertNotSame([], CyberpunkJsonSchema::validate($broken, self::json(self::SCHEMA)), 'no fingerprint');
        $broken = $values;
        $broken['defaults'][0]['rules'] = [];
        self::assertNotSame([], CyberpunkJsonSchema::validate($broken, self::json(self::SCHEMA)), 'no rule');
        $broken = $values;
        $broken['values'][0]['reference']['lines'][0]['formula'] = '3 + t';
        self::assertNotSame([], CyberpunkJsonSchema::validate($broken, self::json(self::SCHEMA)), 'extra property');
    }

    public function testItsIdentifiersAreUniqueAndPointSomewhere(): void
    {
        $values = self::json(self::FILE);
        foreach (['resources', 'defaults', 'rates', 'values'] as $part) {
            $ids = array_column($values[$part], 'id');
            self::assertSame(array_unique($ids), $ids, $part);
        }
        foreach ($values['values'] as $value) {
            self::assertContains($value['resource'], array_column($values['resources'], 'id'), $value['id']);
            self::assertContains($value['reading'], SynthesisValues::READINGS, $value['id']);
        }
        foreach ($values['decisions'] as $adr) {
            self::assertCount(1, glob(self::ROOT.'/docs/adr/'.$adr.'-*.md') ?: [], 'ADR '.$adr);
        }
    }

    public function testTheResourcesAndTheRatesAreThoseOfTheDocument(): void
    {
        $values = self::json(self::FILE);

        self::assertSame(self::table('ressources'), self::written($values['resources']));
        self::assertSame(self::table('taux'), self::written($values['rates']));
    }

    public function testTheDefaultsAreThoseOfTheDocumentGroupByGroup(): void
    {
        $defaults = self::json(self::FILE)['defaults'];
        foreach (self::GROUPS as $group => $anchor) {
            $declared = array_values(array_filter($defaults, static fn (array $row): bool => $row['group'] === $group));
            $rows = array_map(static fn (array $row): array => \array_slice($row, 0, 2), self::table($anchor));

            self::assertSame($rows, self::written($declared), $group);
        }
    }

    public function testTheValuesAreThoseOfTheDocumentWithTheirUnitAndTheirPlaceInTheCurve(): void
    {
        $values = self::json(self::FILE)['values'];
        $rows = self::table('values');

        self::assertSame(array_map(static fn (array $row): string => trim($row[0], '`'), $rows), array_column($values, 'id'));
        foreach ($values as $i => $value) {
            self::assertSame($value['aggregated'], $rows[$i][3] === 'oui', $value['id']);
            $card = array_column(self::table(str_replace('_', '-', $value['id'])), 1, 0);
            self::assertSame(
                ['Mesure', 'Unité', 'Référence', 'Hypothèses', 'Portée', 'Ce qu\'elle ne dit pas'],
                array_keys($card),
                $value['id'].' declares its seven fields in the document, its name first',
            );
            self::assertSame($value['unit'], $card['Unité'], $value['id']);
        }
    }

    /** A turn of a position falls in one line and one only, from the first turn on. */
    public function testEveryTurnOfEveryBaselineHasOneLine(): void
    {
        $baselines = 0;
        foreach (self::json(self::FILE)['values'] as $value) {
            if ('rules_baseline' !== $value['reference']['kind']) {
                continue;
            }
            ++$baselines;
            foreach (['first', 'second'] as $position) {
                foreach (range(1, 30) as $turn) {
                    self::assertCount(1, self::lines($value['id'], $position, $turn), "{$value['id']} {$position} {$turn}");
                }
            }
        }
        self::assertSame(3, $baselines);
    }

    /** @param list<string> $positions the positions the row of the document speaks of */
    #[DataProvider('baselineRows')]
    public function testTheBaselinesOfTheDocumentAreTheFormulasOfTheFile(
        string $value,
        string $row,
        array $positions,
    ): void {
        $published = self::turns($value, $row);
        foreach ($positions as $position) {
            foreach ($published as $turn => $cell) {
                self::assertSame($cell, (string) self::baseline($value, $position, $turn), "{$position} {$turn}");
            }
        }
    }

    /** @return iterable<string, array{string, string, list<string>}> */
    public static function baselineRows(): iterable
    {
        yield 'eddies, first' => ['value_resource', 'premier', ['first']];
        yield 'eddies, second' => ['value_resource', 'second', ['second']];
        yield 'cards' => ['value_card', 'cartes reçues (7.9.1, 8.6.4)', ['first', 'second']];
        yield 'gigs' => ['value_gig', 'Gigs de la règle seule', ['first', 'second']];
    }

    /** What the document publishes of the two detail curves follows from the baseline of the Gigs. */
    public function testTheTablesOfTheDetailCurvesFollowFromTheGigsOfTheRules(): void
    {
        $victory = array_column(self::json(self::FILE)['values'], 'reference', 'id')['value_gig_victory']['amount'];
        $gigs = static fn (string $position, int $turn): int => self::baseline('value_gig', $position, $turn);
        foreach (range(1, 7) as $turn) {
            $first = $gigs('first', $turn);
            $second = $gigs('second', $turn);
            $before = $turn > 1 ? $gigs('second', $turn - 1) : 0;

            self::assertSame((string) $first, self::turns('value_gig_victory', 'Gigs de la règle seule')[$turn]);
            self::assertSame(self::percent($first / $victory), self::turns('value_gig_victory', 'avancement')[$turn]);
            self::assertSame(self::percent($first / ($first + $before)), self::turns('value_gig_share', 'premier')[$turn]);
            self::assertSame(self::percent($second / ($first + $second)), self::turns('value_gig_share', 'second')[$turn]);
        }
    }

    /** The generic document names no rule: its numbers would be those of one game. */
    public function testTheGenericDocumentCitesNoRule(): void
    {
        $generic = (string) file_get_contents(self::ROOT.'/docs/VALUES.md');
        $prose = (string) preg_replace(['/\]\([^)]*\)/', '/`[^`\n]*`/'], [']', ''], $generic);

        self::assertDoesNotMatchRegularExpression('~(?<![\w./-])\d{1,2}(?:\.\d+)+(?![\w/])~', $prose);
    }

    private static function percent(float $share): string
    {
        return round($share * 100).' %';
    }

    private static function baseline(string $value, string $position, int $turn): int
    {
        $line = self::lines($value, $position, $turn)[0];
        $amount = $line['constant'] + $line['perTurn'] * $turn;

        return min($amount, $line['maximum'] ?? $amount);
    }

    /** @return list<array<string, mixed>> the lines a turn of a position falls in */
    private static function lines(string $value, string $position, int $turn): array
    {
        $reference = array_column(self::json(self::FILE)['values'], 'reference', 'id')[$value];

        return array_values(array_filter(
            $reference['lines'],
            static fn (array $line): bool => $line['position'] === $position
                && $line['fromTurn'] <= $turn && $turn <= ($line['toTurn'] ?? $turn),
        ));
    }

    /** @return array<int, string> the cells of a row of the « Tour `t` » table of a value, by turn */
    private static function turns(string $value, string $row): array
    {
        foreach (self::tables(str_replace('_', '-', $value)) as $table) {
            if ('Tour `t`' === $table[0][0]) {
                foreach ($table as $cells) {
                    if ($cells[0] === $row) {
                        return array_combine(array_map(intval(...), \array_slice($table[0], 1)), \array_slice($cells, 1));
                    }
                }
            }
        }
        self::fail(\sprintf('%s publishes no row « %s »', $value, $row));
    }

    /**
     * @param list<array<string, mixed>> $entries
     *
     * @return list<list<string>> the entries as the rows of a table of the document
     */
    private static function written(array $entries): array
    {
        return array_map(static function (array $entry): array {
            unset($entry['id'], $entry['group']);
            $entry['rules'] = implode(', ', $entry['rules']);

            return array_values($entry);
        }, $entries);
    }

    /** @return list<list<string>> the first table under an anchor, its header left out */
    private static function table(string $anchor): array
    {
        return \array_slice(self::tables($anchor)[0], 1);
    }

    /** @return list<list<list<string>>> every table between an anchor and the next one, bold and links undone */
    private static function tables(string $anchor): array
    {
        $document = (string) file_get_contents(self::ROOT.self::DOCUMENT);
        $section = explode('<a id="'.$anchor.'"></a>', $document)[1] ?? self::fail('no anchor '.$anchor);
        $section = explode("\n<a id=", $section)[0];
        $section = (string) preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', str_replace('**', '', $section));
        $tables = [];
        foreach (preg_split('/\n(?!\|)/', $section) ?: [] as $block) {
            $rows = array_values(array_filter(
                explode("\n", $block),
                static fn (string $line): bool => str_starts_with($line, '|') && !str_starts_with($line, '|---'),
            ));
            if ([] !== $rows) {
                $tables[] = array_map(
                    static fn (string $row): array => array_map(trim(...), explode('|', trim($row, '|'))),
                    $rows,
                );
            }
        }

        return $tables;
    }

    /** @return array<string, mixed> */
    private static function json(string $path): array
    {
        $document = json_decode((string) file_get_contents(self::ROOT.$path), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($document));

        return $document;
    }
}
