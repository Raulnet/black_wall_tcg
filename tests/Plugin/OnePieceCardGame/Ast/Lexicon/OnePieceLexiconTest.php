<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Lexicon;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\UnknownLexiconLanguage;
use PHPUnit\Framework\TestCase;

/**
 * **The reading service of the lexicon** (one-piece E4/1.4): a language is a file, the tables say form → candidates
 * and entry → forms, a language without a file is refused, and a second language is read by the same code.
 */
final class OnePieceLexiconTest extends TestCase
{
    private const DICTIONARIES = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame/Resources/Dictionary';

    private ?string $directory = null;

    protected function tearDown(): void
    {
        if ($this->directory !== null) {
            array_map('unlink', glob($this->directory . '/*') ?: []);
            rmdir($this->directory);
        }
    }

    public function test_english_is_the_only_language_with_a_file(): void
    {
        self::assertSame(['en'], (new OnePieceLexicon(self::DICTIONARIES))->languages());
    }

    public function test_a_language_without_a_file_is_refused(): void
    {
        $this->expectException(UnknownLexiconLanguage::class);
        $this->expectExceptionMessage('"fr"');

        (new OnePieceLexicon(self::DICTIONARIES))->table('fr');
    }

    public function test_the_table_gives_the_candidates_of_a_form(): void
    {
        $table = (new OnePieceLexicon(self::DICTIONARIES))->table('en');

        self::assertSame(['durations:this_turn'], self::keys($table->candidates('during this turn')));
        self::assertSame(['keywords:trash', 'zones:trash_zone'], self::keys($table->candidates('trash')));
        // E4/1.3.1 ranged « during your opponent's turn » as the validity condition printed without brackets.
        self::assertSame(['keywords:opponents_turn'], self::keys($table->candidates('during your opponent\'s turn')));
        // E4/1.4.3: « the number of » opens a computed value, `values.json`.
        self::assertSame(['values:count'], self::keys($table->candidates('the number of')));
        self::assertSame([], $table->candidates('the end of'), 'no entry prints it');
    }

    public function test_the_forms_of_an_entry_in_file_order(): void
    {
        $lexicon = new OnePieceLexicon(self::DICTIONARIES);
        $forms = $lexicon->forms('en', new LexiconEntry('instructions', 'add'));

        self::assertSame(['add', 'adds', 'added'], array_map(static fn (LexiconForm $f): string => $f->text, $forms));
        self::assertSame('third_person', $forms[1]->fold);
        self::assertSame('add', $forms[1]->of);
        self::assertSame([], $lexicon->forms('en', new LexiconEntry('selector', 'state')));
    }

    public function test_a_dictionary_table_keeps_the_candidates_of_other_dictionaries(): void
    {
        $zones = (new OnePieceLexicon(self::DICTIONARIES))->table('en')->byDictionary('zones');

        self::assertSame(['keywords:trash', 'zones:trash_zone'], self::keys($zones['trash']));
        self::assertSame(['zones:any_order'], self::keys($zones['in any order']));
        self::assertArrayNotHasKey('during this turn', $zones);
    }

    public function test_a_second_language_is_a_file_read_by_the_same_code(): void
    {
        $this->directory = sys_get_temp_dir() . '/onepiece-lexicon-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
        file_put_contents($this->directory . '/lexicon.fr.json', (string) json_encode([
            'version' => '1.0',
            'language' => 'fr',
            'variables' => ['n' => ['kind' => 'integer', 'description' => 'un entier']],
            'folds' => [['id' => 'sentence_case', 'kind' => 'read', 'description' => 'casse']],
            'entries' => [[
                'dictionary' => 'selector',
                'id' => 'up_to_n',
                'forms' => [['form' => "jusqu'à {n}", 'cards' => ['OP01-001']]],
            ]],
            'ambiguities' => [],
            'unprinted' => [],
        ]));
        $lexicon = new OnePieceLexicon($this->directory);

        self::assertSame(['fr'], $lexicon->languages());
        self::assertSame(['selector:up_to_n'], self::keys($lexicon->table('fr')->candidates("jusqu'à {n}")));
    }

    public function test_the_notation_is_closed(): void
    {
        $form = new LexiconForm('with a cost of {n} to {m}', ['EB03-060']);
        $segments = $form->segments(['n', 'm']);

        self::assertSame('n', $segments[8]->variable);
        self::assertTrue($segments[1]->space);
        self::assertTrue($form->hasVariable(['n', 'm']));
        $this->expectException(\InvalidArgumentException::class);
        (new LexiconForm('up to {count}', []))->segments(['n']);
    }

    /**
     * @param list<LexiconEntry> $entries
     *
     * @return list<string>
     */
    private static function keys(array $entries): array
    {
        return array_map(static fn (LexiconEntry $e): string => $e->key(), $entries);
    }
}
