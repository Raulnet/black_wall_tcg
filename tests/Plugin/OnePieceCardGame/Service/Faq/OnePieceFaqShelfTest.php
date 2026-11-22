<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\Faq;

use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\Faq\FaqDocument;
use App\Plugin\OnePieceCardGame\Service\Faq\FaqEntry;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqSearch;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqShelf;
use PHPUnit\Framework\TestCase;

/**
 * one-piece E4/5.4 — the imported FAQ files: validated by `Faq.schema.json` (whose keywords the plugin's subset all
 * evaluates), new / unchanged / changed, the revision they carry, and the search across them.
 */
final class OnePieceFaqShelfTest extends TestCase
{
    private const SCHEMA = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame/Resources/Schema/Faq.schema.json';

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/onepiece-faq-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->directory . '/*') ?: []);
        @rmdir($this->directory);
    }

    public function test_the_schema_uses_only_keywords_the_subset_evaluates_and_refuses_a_card_entry_in_rules(): void
    {
        $schema = json_decode((string) file_get_contents(self::SCHEMA), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($schema);
        self::assertSame([], JsonSchemaSubset::unsupportedKeywords($schema));
        $file = ['pdf' => 'qa_rules', 'title' => 'General Rules', 'revision' => '2025-02-28', 'kind' => 'rules',
            'source' => 'https://en.onepiece-cardgame.com/pdf/qa_rules.pdf?20250228',
            'entries' => [
                ['card' => 'OP06-009', 'name' => 'Shuraiya', 'question' => 'q', 'answer' => 'a', 'page' => 1],
            ]];

        self::assertNotSame([], JsonSchemaSubset::validate($file, $schema));
    }

    public function test_a_file_is_new_then_unchanged_then_changed_and_carries_its_revision(): void
    {
        $shelf = new OnePieceFaqShelf($this->directory, self::SCHEMA);
        $document = $this->document('2024-04-19');
        $entries = [new FaqEntry('OP06-009', 'Shuraiya', null, 'Can I?', 'Yes, you can.', 1)];

        self::assertNull($shelf->revisionOf('qa_op06'));
        self::assertSame(OnePieceFaqShelf::NEW, $shelf->write($document, 'cards', $entries));
        $bytes = file_get_contents($this->directory . '/qa_op06.json');
        self::assertSame(OnePieceFaqShelf::UNCHANGED, $shelf->write($document, 'cards', $entries));
        self::assertSame($bytes, file_get_contents($this->directory . '/qa_op06.json'));
        self::assertSame('2024-04-19', $shelf->revisionOf('qa_op06'));
        self::assertSame(OnePieceFaqShelf::CHANGED, $shelf->write($this->document('2024-05-01'), 'cards', $entries));
        self::assertSame('2024-05-01', $shelf->revisionOf('qa_op06'));
    }

    public function test_an_entry_the_schema_refuses_is_never_written(): void
    {
        $shelf = new OnePieceFaqShelf($this->directory, self::SCHEMA);

        try {
            $empty = new FaqEntry('OP06-009', 'Shuraiya', null, '', 'a', 1);
            $shelf->write($this->document('2024-04-19'), 'cards', [$empty]);
            self::fail('an empty question was written');
        } catch (\UnexpectedValueException) {
        }
        self::assertSame([], $shelf->all());
    }

    public function test_the_search_finds_a_card_a_text_and_a_category_across_files(): void
    {
        $shelf = new OnePieceFaqShelf($this->directory, self::SCHEMA);
        $shelf->write($this->document('2024-04-19'), 'cards', [
            new FaqEntry('OP06-009', 'Shuraiya', null, 'Is it the base power?', 'No, it does not.', 1),
            new FaqEntry('OP06-013', 'Monkey.D.Luffy', null, 'Do I play it?', 'No, you do not.', 1),
        ]);
        $rules = new FaqDocument(
            'qa_rules',
            'https://en.onepiece-cardgame.com/pdf/qa_rules.pdf?20250228',
            '2025-02-28',
            'General Rules',
        );
        $shelf->write($rules, 'rules', [new FaqEntry(null, null, 'Basic Rules', 'What is BASE POWER?', 'It is.', 2)]);
        $files = $shelf->all();

        self::assertSame(
            ['OP06-009'],
            array_column(array_column(OnePieceFaqSearch::find($files, ['card' => 'op06-009']), 'entry'), 'card'),
        );
        self::assertCount(2, OnePieceFaqSearch::find($files, ['search' => 'base power']));
        self::assertSame('qa_rules', OnePieceFaqSearch::find($files, ['category' => 'basic'])[0]['pdf']);
        self::assertSame([], OnePieceFaqSearch::find($files, ['card' => 'OP06-013', 'search' => 'base power']));
    }

    private function document(string $revision): FaqDocument
    {
        return new FaqDocument(
            'qa_op06',
            'https://en.onepiece-cardgame.com/pdf/qa_op06.pdf?' . str_replace('-', '', $revision),
            $revision,
            'BOOSTER PACK -WINGS OF THE CAPTAIN- [OP-06]',
        );
    }
}
