<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Assembly;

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
 * **What the assembler completes of a selector, once the clause is read** (one-piece E4/2.3.2): the referent of a
 * participle (`ParticipleAnaphora`) and the `all` of a bare plural (`BarePlural`), on cards that print each, against
 * their English text — and where each is NOT written, a reading resolved and false being worse than none.
 */
final class SelectorCompletionTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';

    private static ?TrackedCardCorpus $corpus = null;

    public function testAParticipleTakesUpTheTargetOfItsVerbFollowedToItsReferent(): void
    {
        // OP01-063: « Choose 1 card …; your opponent reveals that card. If the revealed card is an Event, … »
        $subject = self::artifact('OP01-063')['text'][0]['instructions'][2]['condition']['subject'];

        self::assertSame(['the revealed card', 't0.i0.target', true], [$subject['source']['text'],
            $subject['refersTo'], $subject['resolved']]);
    }

    public function testAParticipleTakesUpTheTargetOfACost(): void
    {
        // ST22-001: « You may reveal 1 card … from your hand: Draw 1 card and place the revealed card at the top … »
        $target = self::artifact('ST22-001')['text'][0]['instructions'][1]['target'];

        self::assertSame(['the revealed card', 't0.k.i0.target'], [$target['source']['text'], $target['refersTo']]);
    }

    public function testSelectedWithoutASelectionTakesUpThePredicatesTarget(): void
    {
        // EB02-021: « Up to 1 of your … Characters gains +6000 power … Then, the selected Character will not … » — no
        // instruction selects; the one card the player selected under `gains` is taken up (E4/5.1.27).
        $target = self::artifact('EB02-021')['text'][0]['instructions'][1]['target'];

        self::assertSame([true, 't0.i0.target'], [$target['resolved'], $target['refersTo']]);
        self::assertArrayNotHasKey('_unparsed', $target);
    }

    public function testAPluralParticipleOfTwoTargetsTakesThemAllUp(): void
    {
        // OP07-059: « select your opponent's rested Leader and up to 1 Character card. The selected cards will not … »
        // — schema 1.9 (E4/5.1.26.1): `refersToAll`, `refersTo` staying null.
        $target = self::artifact('OP07-059')['text'][0]['instructions'][2]['target'];

        self::assertSame(['The selected cards', true, null, ['t0.i0.target', 't0.i1.target']], [
            $target['source']['text'], $target['resolved'], $target['refersTo'], $target['refersToAll']]);
    }

    public function testABarePluralIsEveryCardWhereTheClauseSaysSo(): void
    {
        $all = ['quantity' => 'all', 'value' => null, 'comparator' => null, 'implicit' => true, 'source' => null];

        // OP01-067: the target of a modifier; OP09-022: the subject of a statement.
        self::assertSame($all, self::artifact('OP01-067')['text'][1]['instructions'][0]['target']['quantity']);
        self::assertSame($all, self::artifact('OP09-022')['text'][0]['instructions'][0]['target']['quantity']);
    }

    public function testABarePluralThatIsTheObjectOfAnActionIsNotEveryCard(): void
    {
        // EB05-021: « you cannot play Character cards during this turn » — the object of `play`, never all of them.
        $instruction = self::artifact('EB05-021')['text'][0]['instructions'][2];

        self::assertSame('Character cards', $instruction['target']['source']['text'] ?? null);
        self::assertNull($instruction['target']['quantity']);
    }

    /** @return array<string, mixed> */
    private static function artifact(string $number): array
    {
        $dictionary = self::PLUGIN . '/Resources/Dictionary';
        $lexicon = new OnePieceLexicon($dictionary);
        $selectors = new OnePieceSelectorParser($lexicon, $dictionary);
        $face = self::corpus()->face($number);
        $artifact = (new OnePieceAstAssembler(
            $lexicon,
            new OnePieceTextLexer($lexicon, new OnePieceKeywordExtractor($dictionary . '/keywords.json')),
            new OnePieceEffectSegmenter($lexicon, $dictionary),
            new OnePieceInstructionParser($lexicon, $selectors, $dictionary),
            new OnePieceCostParser($lexicon, $selectors, $dictionary),
            self::corpus(),
            $dictionary,
        ))->assemble($number, $face);
        $validation = (new OnePieceAstValidator(self::PLUGIN . '/Resources/Schema/CardAst.schema.json'))
            ->validate($artifact, $face?->text, $face?->triggerText);
        self::assertSame([], array_map('strval', $validation->violations), $number);

        return $artifact;
    }

    private static function corpus(): TrackedCardCorpus
    {
        return self::$corpus ??= new TrackedCardCorpus(
            self::PLUGIN . '/Cards/cards.normalized.json',
            self::PLUGIN . '/Resources/Dictionary',
        );
    }
}
