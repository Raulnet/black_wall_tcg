<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Assembly\CardFace;
use App\Plugin\OnePieceCardGame\Ast\Assembly\TrackedCardCorpus;
use App\Plugin\OnePieceCardGame\Ast\Cost\OnePieceCostParser;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstValidator;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\TestCase;

/**
 * **The cards the AST held back from the engine** (one-piece E4/5.1.30, ADR 0351), against their English text:
 *
 * - the three forms read without a schema change — a cost closed by « to activate this effect » (`OP17-040`), the
 *   active « would leave the field » (`OP05-100`), a condition printed as a list (`OP11-023`); their goldens are
 *   refreshed;
 * - the limit: the `from` the engine finds missing on `add` and `play` is NOT written — a Character of the field, a
 *   card the effect names (`this`), a prohibition: the artefact already says each, the card is returned to E5.
 */
final class RetainedCardsTest extends TestCase
{
    private ?OnePieceAstAssembler $assembler = null;

    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';

    private ?TrackedCardCorpus $corpus = null;

    /** OP17-040: the marker and the period close an optional cost, as the colon would; the next sentence is the body. */
    public function testAnActivationMarkerClosesTheCost(): void
    {
        $effect = $this->artifact('OP17-040')['text'][1];

        self::assertTrue($effect['resolved']);
        self::assertSame(['automatic', 'when'], [$effect['category'], $effect['windows'][0]['window']]);
        self::assertSame(
            [true, 'you may trash 1 card from your hand', 'trash'],
            [$effect['cost']['optional'], $effect['cost']['source']['text'],
                $effect['cost']['actions'][0]['instruction']['verb']],
        );
        self::assertSame(['Your Leader gains +3000 power during this battle'], array_map(
            static fn (array $instruction): string => $instruction['source']['text'],
            $effect['instructions'],
        ));
    }

    /** OP05-100: « would leave the field » is written as « would be removed from the field » is. */
    public function testTheZoneLeftIsTheSource(): void
    {
        $replaced = $this->artifact('OP05-100')['text'][1]['replaces'];

        self::assertTrue($replaced['resolved']);
        self::assertSame(
            ['would', 'leave', null, ['character'], 'field', null],
            [$replaced['predicate'], $replaced['verb'], $replaced['actor'], $replaced['target']['categories'],
                $replaced['from']['zone'], $replaced['zone']],
        );
    }

    /** OP11-023: three leaves, the first closed by a comma, the last joined by `and`: one compound `and`. */
    public function testAConditionListIsOneConjunction(): void
    {
        $effect = $this->artifact('OP11-023')['text'][0];

        self::assertTrue($effect['resolved']);
        self::assertSame('and', $effect['condition']['operator']);
        self::assertSame(
            ['your Leader has the {Fish-Man} type', 'you have 3 or less Life cards',
                'your opponent has 5 or more rested cards'],
            array_map(static fn (array $leaf): string => $leaf['source']['text'], $effect['condition']['operands']),
        );
    }

    /** A body opening on its subject after a comma (« add … and set it as active, and add … ») is not a leaf. */
    public function testABodyIsNotReadAsALeaf(): void
    {
        $effect = $this->artifact('OP16-075')['text'][0];

        self::assertSame('If your Leader has the {Navy} type', $effect['instructions'][0]['condition']['source']['text']);
    }

    /**
     * The `from` absent on `add` and `play` is returned to E5: a Character selector is a card of the field (as
     * `return`, `place`, `trash` write it), `this card` is the card itself, a prohibition moves nothing.
     */
    public function testTheMissingSourceIsNotWritten(): void
    {
        $field = $this->artifact('OP03-123')['text'][0]['instructions'][0];
        $self = $this->artifact('ST09-002')['trigger'][0]['instructions'][1];
        $prohibition = $this->artifact('EB05-021')['text'][0]['instructions'][2];

        self::assertSame(['add', ['character'], null], [$field['verb'], $field['target']['categories'], $field['from']]);
        self::assertSame(['add', 'this', null], [$self['verb'], $self['target']['owner'], $self['from']]);
        self::assertSame(['play', 'cannot', null], [$prohibition['verb'], $prohibition['predicate'],
            $prohibition['from']]);
    }

    /** @return array<string, mixed> */
    private function artifact(string $number): array
    {
        $face = $this->corpus()->face($number);
        $artifact = $this->assemble($number, $face);
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $face?->text, $face?->triggerText);
        self::assertSame([], array_map('strval', $validation->violations), $number);

        return $artifact;
    }

    /** @return array<string, mixed> */
    private function assemble(string $number, ?CardFace $face): array
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        if ($this->assembler === null) {
            $lexicon = new OnePieceLexicon($dictionary);
            $selectors = new OnePieceSelectorParser($lexicon, $dictionary);
            $this->assembler = new OnePieceAstAssembler(
                $lexicon,
                new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json')),
                new OnePieceEffectSegmenter($lexicon, $dictionary),
                new OnePieceInstructionParser($lexicon, $selectors, $dictionary),
                new OnePieceCostParser($lexicon, $selectors, $dictionary),
                $this->corpus(),
                $dictionary,
            );
        }

        return $this->assembler->assemble($number, $face);
    }

    private function corpus(): TrackedCardCorpus
    {
        return $this->corpus ??= new TrackedCardCorpus(
            self::PLUGIN . '/Cards/cards.normalized.json',
            self::PLUGIN . '/Resources/Dictionary',
        );
    }
}
