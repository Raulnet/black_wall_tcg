<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconFormPattern;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconTable;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **What the English lexicon declares beside its shared forms** (one-piece E4/1.4.3, ADR 0217).
 *
 * - an OVERLAP is a form of one entry that another reading covers without a second entry listing it: the start of a
 *   longer form of another entry (`that` before `that has`), or a form the cards also print outside its entry (`by`
 *   in « reduced by 1 »). Each is declared, and the declaration is held: its entry lists the form, each longer form
 *   is listed by its entry and starts with the form and a space, each card cited outside prints it;
 * - a COMPOSITION is a family the schema 1.2 writes that the lexicon reads with forms it already lists, adding none:
 *   « the revealed card » is `the` and the participle of `reveal`, « this card's [Main] effect » is `this`, `card`
 *   and its possessive, the keyword and `effect`. Each is held on a card that prints it.
 */
final class LexiconOverlapsTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const LEXICON = '/src/Plugin/OnePieceCardGame/Resources/Dictionary/lexicon.en.json';
    private const CORPUS = '/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json';

    /** @var array<string, string>|null card number => English text and [Trigger] */
    private static ?array $texts = null;

    public function test_the_declared_overlaps_are_the_ones_the_lexicon_knows(): void
    {
        self::assertSame(
            ['that', 'in', 'by', 'the', 'equal to', 'an', 'can', 'until'],
            array_column(self::json(self::LEXICON)['overlaps'], 'form'),
        );
    }

    public function test_the_schema_refuses_an_overlap_that_names_nothing_it_overlaps(): void
    {
        $schema = self::json('/src/Plugin/OnePieceCardGame/Resources/Schema/Lexicon.schema.json');
        $document = self::json(self::LEXICON);
        self::assertSame([], JsonSchemaSubset::validate($document, $schema));

        unset($document['overlaps'][0]['longer'], $document['overlaps'][0]['outside']);
        self::assertNotSame([], JsonSchemaSubset::validate($document, $schema));
    }

    public function test_an_overlap_is_listed_by_its_entry_and_prolonged_or_printed_outside_it(): void
    {
        $table = self::table();
        foreach (self::json(self::LEXICON)['overlaps'] as $overlap) {
            $form = $overlap['form'];
            $entry = new LexiconEntry($overlap['entry']['dictionary'], $overlap['entry']['id']);
            self::assertContains($form, self::formsOf($table, $entry), "« {$form} » is not a form of its entry");
            foreach ($overlap['longer'] ?? [] as $longer) {
                $other = new LexiconEntry($longer['dictionary'], $longer['id']);
                self::assertNotSame($entry->key(), $other->key(), "« {$form} » overlaps its own entry");
                self::assertContains($longer['form'], self::formsOf($table, $other), $longer['form']);
                self::assertStringStartsWith($form . ' ', $longer['form']);
            }
            $pattern = LexiconFormPattern::compile(new LexiconForm($form, []), $table, $entry);
            foreach ($overlap['outside'] ?? [] as $card) {
                self::assertMatchesRegularExpression($pattern, self::texts()[$card], "{$card} does not print {$form}");
            }
        }
    }

    /**
     * @return iterable<string, array{string, string, list<array{string, string}>}>
     */
    public static function compositions(): iterable
    {
        $participle = static fn (string $verb): array => [['selector', 'definite'], ['instructions', $verb]];
        yield 'the revealed card (OP01-063)' => ['OP01-063', 'the revealed', $participle('reveal')];
        yield 'The selected Character (OP01-085)' => ['OP01-085', 'The selected', $participle('choose')];
        yield 'the returned Character (OP01-002)' => ['OP01-002', 'the returned', $participle('return')];
        yield 'the chosen Character (OP15-031)' => ['OP15-031', 'the chosen', $participle('choose')];
        yield 'the trashed card (EB02-039)' => [
            'EB02-039',
            'the trashed',
            [['selector', 'definite'], ['keywords', 'trash']],
        ];
        yield "this card's [Main] effect (OP01-115)" => [
            'OP01-115',
            "this card's [Main] effect",
            [['selector', 'this'], ['selector', 'card'], ['keywords', 'main'], ['selector', 'effect']],
        ];
        yield 'Your opponent chooses (OP01-038)' => [
            'OP01-038',
            'Your opponent chooses',
            [['selector', 'your'], ['selector', 'opponent_player'], ['instructions', 'choose']],
        ];
        yield 'Your opponent cannot activate (OP01-120)' => [
            'OP01-120',
            'Your opponent cannot activate',
            [
                ['selector', 'your'],
                ['selector', 'opponent_player'],
                ['predicates', 'cannot'],
                ['instructions', 'activate'],
            ],
        ];
        yield 'This Character can also attack (OP01-112)' => [
            'OP01-112',
            'This Character can',
            [['selector', 'this'], ['selector', 'character'], ['predicates', 'can']],
        ];
    }

    /**
     * A family the schema 1.2 writes with no form of its own: the printed text is exactly the forms of its entries,
     * one after another, each matched where the previous ends.
     *
     * @param list<array{string, string}> $entries
     */
    #[DataProvider('compositions')]
    public function test_a_composition_is_tiled_by_the_forms_it_already_has(
        string $card,
        string $printed,
        array $entries,
    ): void {
        $table = self::table();
        self::assertStringContainsString($printed, self::texts()[$card]);
        $offset = 0;
        foreach ($entries as [$dictionary, $id]) {
            $entry = new LexiconEntry($dictionary, $id);
            $best = null;
            foreach ($table->forms($entry) as $form) {
                $pattern = '/\G' . substr(LexiconFormPattern::compile($form, $table, $entry), 1);
                if (preg_match($pattern, $printed, $match, 0, $offset) === 1) {
                    $best = max($best ?? 0, \strlen($match[0]));
                }
            }
            self::assertNotNull($best, "« {$printed} »: no form of {$entry->key()} at {$offset}");
            $offset += $best;
            $offset += preg_match('/\G\s+/', $printed, $space, 0, $offset) === 1 ? \strlen($space[0]) : 0;
        }

        self::assertSame(\strlen($printed), $offset, "« {$printed} » is not tiled by its entries");
    }

    private static function table(): LexiconTable
    {
        return (new OnePieceLexicon(self::ROOT . '/src/Plugin/OnePieceCardGame/Resources/Dictionary/'))->table('en');
    }

    /** @return list<string> */
    private static function formsOf(LexiconTable $table, LexiconEntry $entry): array
    {
        return array_map(static fn (LexiconForm $form): string => $form->text, $table->forms($entry));
    }

    /** @return array<string, string> */
    private static function texts(): array
    {
        if (self::$texts === null) {
            self::$texts = [];
            foreach (self::json(self::CORPUS)['cards'] as $card) {
                $english = $card['english'] ?? null;
                if (\is_array($english)) {
                    self::$texts[$card['number']] = ($english['text'] ?? '') . "\n" . ($english['triggerText'] ?? '');
                }
            }
        }

        return self::$texts;
    }

    /** @return array<mixed> */
    private static function json(string $path): array
    {
        $decoded = json_decode((string) file_get_contents(self::ROOT . $path), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
