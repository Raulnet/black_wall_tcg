<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Ast\Ledger\CardReading;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use PHPUnit\Framework\TestCase;

/**
 * one-piece E4/4.3.1 — **the ledger's closed vocabulary, its attributions and the tracked ledger itself**, read from
 * the tracked files (no artifact needed): the vocabulary and the attributions validate their schemas; the code's states
 * and kinds are the dictionary's; every family names a card of the corpus that prints its example, word for word; every
 * attribution names a card of the corpus and families of the dictionary; and the tracked ledger has exactly one line
 * per number of the corpus, its counts by state summing to its total, `OP-01` with zero `unnamed`.
 */
final class CardLedgerTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../..';
    private const PLUGIN = '/src/Plugin/OnePieceCardGame';
    private const VOCABULARY = self::PLUGIN . '/Resources/Dictionary/card-ledger.json';
    private const ATTRIBUTIONS = self::PLUGIN . '/Resources/Coverage/attributions.json';
    private const LEDGER = '/resources/ast-coverage/one_piece.cards.json';
    private const CORPUS = self::PLUGIN . '/Cards/cards.normalized.json';

    public function testTheVocabularyAndTheAttributionsValidateTheirSchemas(): void
    {
        foreach ([self::VOCABULARY => 'CardLedger', self::ATTRIBUTIONS => 'CoverageAttributions'] as $file => $name) {
            $schema = self::json(self::PLUGIN . "/Resources/Schema/{$name}.schema.json");
            $document = self::json($file);
            self::assertSame([], JsonSchemaSubset::unsupportedKeywords($schema), $name);
            self::assertSame([], JsonSchemaSubset::validate($document, $schema), $name);
            self::assertSame($document['version'], $schema['properties']['version']['const'], $name);
        }
        $broken = self::json(self::VOCABULARY);
        $broken['families'][0]['unblockedBy']['kind'] = 'someday';
        $schema = self::json(self::PLUGIN . '/Resources/Schema/CardLedger.schema.json');
        self::assertNotSame([], JsonSchemaSubset::validate($broken, $schema), 'an unblocking kind out of the list');
    }

    public function testTheCodesStatesAndKindsAreTheDictionarys(): void
    {
        $vocabulary = self::json(self::VOCABULARY);

        self::assertSame(CardReading::STATES, array_column($vocabulary['states'], 'id'));
        self::assertSame(CardReading::KINDS, array_column($vocabulary['kinds'], 'id'));
        $families = array_column($vocabulary['families'], 'id');
        self::assertSame($families, array_values(array_unique($families)));
        self::assertNotContains('unnamed', $families, '`unnamed` is the absence of a family, never one');
    }

    public function testEveryFamilyNamesACardOfTheCorpusThatPrintsItsExample(): void
    {
        $texts = self::englishTexts();
        foreach (self::json(self::VOCABULARY)['families'] as $family) {
            $card = $family['example']['card'];
            self::assertArrayHasKey($card, $texts, $family['id']);
            self::assertStringContainsString($family['example']['text'], $texts[$card], $family['id']);
        }
    }

    public function testEveryAttributionNamesACardOfTheCorpusItsTextAndKnownFamilies(): void
    {
        $texts = self::englishTexts();
        $families = array_column(self::json(self::VOCABULARY)['families'], 'id');
        $keys = [];
        foreach (self::json(self::ATTRIBUTIONS)['attributions'] as $entry) {
            $where = "{$entry['card']} « {$entry['text']} »";
            self::assertArrayHasKey($entry['card'], $texts, $where);
            self::assertStringContainsString($entry['text'], $texts[$entry['card']], $where);
            self::assertSame([], array_values(array_diff($entry['families'], $families)), $where);
            self::assertArrayNotHasKey($where, $keys, 'written twice');
            $keys[$where] = true;
        }
    }

    public function testTheTrackedLedgerHasEveryNumberOfTheCorpusOnceAndCountsThem(): void
    {
        $ledger = self::json(self::LEDGER);
        $numbers = array_column($ledger['cards'], 'number');
        $corpus = array_column(self::json(self::CORPUS)['cards'], 'number');
        sort($corpus);
        $sorted = $numbers;
        sort($sorted);

        self::assertSame($corpus, $sorted, 'exactly the numbers of the corpus');
        self::assertSame(\count($numbers), \count(array_unique($numbers)), 'each once');
        self::assertSame(\count($corpus), $ledger['total']['numbers']);
        self::assertSame($ledger['total']['numbers'], array_sum($ledger['total']['states']));
        self::assertSame($ledger['total']['remainders'], $ledger['total']['named'] + $ledger['total']['unnamed']);
        foreach ($ledger['bySet'] as $set => $count) {
            self::assertSame($count['numbers'], array_sum($count['states']), (string) $set);
        }
        self::assertSame(0, $ledger['bySet']['OP-01']['unnamed'], 'OP-01 leaves no remainder unnamed');
    }

    /** @return array<string, string> number => its English text and trigger text */
    private static function englishTexts(): array
    {
        $texts = [];
        foreach (self::json(self::CORPUS)['cards'] as $card) {
            $english = (array) ($card['english'] ?? []);
            $texts[$card['number']] = ($english['text'] ?? '') . "\n" . ($english['triggerText'] ?? '');
        }

        return $texts;
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        $document = json_decode((string) file_get_contents(self::ROOT . $file), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($document);

        return $document;
    }
}
