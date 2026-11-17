<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionContext;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Instruction\ParsedClause;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\EffectSegment;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\TestCase;

/**
 * What the instruction parser's tests share: the parser, the lexer and the segmenter on the tracked dictionaries, the
 * English faces of the tracked corpus, the `Instruction` definition of `CardAst.schema.json` 1.1, and a reading of a
 * whole section the way the assembler (E4/3.1) is expected to place a header condition — the replaced event of an
 * effect closed by `instead`, `Effect.condition` of an effect with no window and no cost, the first clause's
 * condition otherwise.
 */
abstract class InstructionTestCase extends TestCase
{
    protected const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    protected const FIXTURES = __DIR__ . '/../../Fixtures/CardAst/valid';

    private static ?OnePieceInstructionParser $parser = null;
    private static ?OnePieceTextLexer $lexer = null;
    private static ?OnePieceEffectSegmenter $segmenter = null;

    /** @var array<string, array{text: ?string, triggerText: ?string}>|null */
    private static ?array $faces = null;

    /** @var array<string, mixed>|null */
    private static ?array $schema = null;

    protected static function parser(): OnePieceInstructionParser
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        $lexicon = new OnePieceLexicon($dictionary);

        return self::$parser ??= new OnePieceInstructionParser(
            $lexicon,
            new OnePieceSelectorParser($lexicon, $dictionary),
            $dictionary,
        );
    }

    /** @return list<EffectSegment> */
    protected static function segments(string $text): array
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        $lexicon = new OnePieceLexicon($dictionary);
        self::$lexer ??= new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json'));
        self::$segmenter ??= new OnePieceEffectSegmenter($lexicon, $dictionary);

        return self::$segmenter->segment(self::$lexer->lex($text, 'en'))->segments;
    }

    /**
     * Every node a section gives, by identifier: each instruction (options included), each `Effect.condition`
     * (`t0.c`), each replaced event (`t0.r`).
     *
     * @return array<string, array<string, mixed>>
     */
    protected static function nodes(string $number, string $section = 'text'): array
    {
        $nodes = [];
        foreach (self::clauses($number, $section) as $parsed) {
            foreach ($parsed->instructions as $instruction) {
                $nodes[(string) $instruction['id']] = $instruction;
            }
            if ($parsed->replaces !== null) {
                $nodes[(string) $parsed->replaces['id']] = $parsed->replaces;
            }
        }
        foreach (self::headers($number, $section) as $node) {
            $nodes[(string) $node['id']] = $node;
        }

        return $nodes;
    }

    /** @return list<ParsedClause> the clauses of a section, each read in the context the previous one left */
    protected static function clauses(string $number, string $section = 'text'): array
    {
        $text = self::face($number, $section === 'text' ? 'text' : 'triggerText');
        $clauses = [];
        foreach (self::segments($text) as $segment) {
            $context = self::context($segment, $section, $text);
            $header = self::place($segment) === 'clause' ? $segment->condition : null;
            if ($segment->condition !== null && self::place($segment) === 'effect') {
                $condition = self::parser()->condition($segment->condition->tokens, "{$context->prefix}.c", $context)[0];
                $context = new InstructionContext($context->prefix, $section, $text, 'en', 0, $context->scope->withCondition($condition));
            }
            foreach ($segment->clauses as $index => $clause) {
                $parsed = self::parser()->parse($clause, $context, $index === 0 ? $header : null);
                $clauses[] = $parsed;
                $context = $parsed->next;
            }
        }

        return $clauses;
    }

    /** @return list<array<string, mixed>> the header conditions read on their own: `t0.c` and `t0.r` */
    protected static function headers(string $number, string $section = 'text'): array
    {
        $text = self::face($number, $section === 'text' ? 'text' : 'triggerText');
        $nodes = [];
        foreach (self::segments($text) as $segment) {
            $context = self::context($segment, $section, $text);
            if ($segment->condition === null) {
                continue;
            }
            $place = self::place($segment);
            if ($place === 'replaces') {
                $nodes[] = self::parser()->replaced($segment->condition->tokens, "{$context->prefix}.r", $context);
            } elseif ($place === 'effect') {
                $nodes[] = self::parser()->condition($segment->condition->tokens, "{$context->prefix}.c", $context)[0];
            }
        }

        return $nodes;
    }

    /** The English section of a card of the tracked corpus. */
    protected static function face(string $number, string $field = 'text'): string
    {
        if (self::$faces === null) {
            $corpus = json_decode((string) file_get_contents(self::PLUGIN . '/Cards/cards.normalized.json'), true);
            self::$faces = [];
            foreach ($corpus['cards'] as $card) {
                self::$faces[$card['number']] ??= $card['english'] ?? ['text' => null, 'triggerText' => null];
            }
        }
        $text = self::$faces[$number][$field] ?? null;
        self::assertIsString($text, "{$number} has an English {$field}");

        return $text;
    }

    /**
     * The schema errors of a node against a definition of `CardAst.schema.json`.
     *
     * @param array<string, mixed> $node
     *
     * @return list<string>
     */
    protected static function schemaErrors(array $node, string $definition = 'Instruction'): array
    {
        self::$schema ??= (array) json_decode(
            (string) file_get_contents(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'),
            true,
        );

        return JsonSchemaSubset::validate($node, ['$ref' => "#/\$defs/{$definition}", '$defs' => self::$schema['$defs']]);
    }

    /**
     * A node with every `Reference.target` set to null — the assembler resolves it against the corpus (E4/3.1).
     *
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    protected static function comparable(array $node): array
    {
        if (isset($node['reference']) && \array_key_exists('target', $node)) {
            $node['target'] = null;
        }
        // What the selector parser hands to the assembler, which completes and removes it (E4/2.3.2).
        unset($node[ParsedSelector::PARTICIPLE], $node[ParsedSelector::BARE_PLURAL]);
        // The source of a `reveal` among the cards looked at: the assembler writes it (`LookedCards`, E4/5.1.2).
        if (($node['verb'] ?? null) === 'reveal' && \is_array($node['target'] ?? null)
            && array_intersect((array) ($node['target']['categories'] ?? []), ['pronoun', 'rest_of_cards']) === []) {
            $node['target']['refersTo'] = null;
        }
        foreach ($node as $key => $value) {
            if (\is_array($value)) {
                $node[$key] = self::comparable($value);
            }
        }

        return $node;
    }

    private static function context(EffectSegment $segment, string $section, string $text): InstructionContext
    {
        return new InstructionContext(($section === 'text' ? 't' : 'g') . $segment->index, $section, $text, 'en');
    }

    /** Where the assembler puts a header condition: `replaces`, `effect` (`Effect.condition`) or `clause`. */
    private static function place(EffectSegment $segment): string
    {
        foreach ($segment->clauses as $clause) {
            if ($clause->replacement) {
                return 'replaces';
            }
        }

        return $segment->windows === [] && $segment->cost === null && $segment->textWindow === null ? 'effect' : 'clause';
    }
}
