<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Census;

use App\Plugin\OnePieceCardGame\Ast\Census\CensusCorpusBuilder;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusFamily;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusMarkdown;
use PHPUnit\Framework\TestCase;

/**
 * one-piece E4/0.2 — the census on eleven real English texts ({@see CensusFixture}): each family gives the counts the
 * texts print, a number printed twice is counted once, and two runs give the same bytes.
 */
final class OnePieceFormCensusTest extends TestCase
{
    /** @var array<string, mixed> */
    private static array $report;

    public static function setUpBeforeClass(): void
    {
        $corpus = CensusCorpusBuilder::build(CensusFixture::printings());
        self::$report = CensusFixture::census()->census($corpus, 3)->toArray();
    }

    public function testANumberPrintedTwiceIsCountedOnceAndItsDivergenceListed(): void
    {
        $corpus = CensusCorpusBuilder::build(CensusFixture::printings());
        $rebecca = array_values(array_filter($corpus->cards, static fn ($c): bool => $c->number === 'OP05-091'));

        self::assertSame(11, self::$report['synthesis']['numbers']);
        self::assertSame(12, self::$report['synthesis']['printings']);
        self::assertCount(1, $rebecca);
        self::assertSame('OP05-091', $rebecca[0]->retainedId, 'the base printing, not the first served');
        self::assertSame(2, $rebecca[0]->printings);
        self::assertSame(1, self::$report['synthesis']['divergentNumbers']);
        self::assertSame(['OP05-091_p2'], self::$report['divergences'][0]['variants'][0]['ids']);
        self::assertSame(2, self::$report['families']['headers']['rows'][array_search(
            '[Blocker]',
            array_column(self::$report['families']['headers']['rows'], 'form'),
            true,
        )]['occurrences'], 'the Blocker of OP05-091 once, not once per printing');
    }

    public function testTheSynthesis(): void
    {
        $synthesis = self::$report['synthesis'];

        self::assertSame(10, $synthesis['withText']);
        self::assertSame(1, $synthesis['withTrigger']);
        self::assertSame(1, $synthesis['withoutAnyText'], 'OP14-073 prints « - »');
        self::assertSame(18, $synthesis['lines']);
        self::assertSame(16, $synthesis['headedLines']);
        self::assertSame(
            [['lines' => 1, 'numbers' => 5], ['lines' => 2, 'numbers' => 5]],
            $synthesis['headedLinesPerText'],
        );
    }

    public function testTheHeaders(): void
    {
        self::assertRow(6, 6, 'mot-clef on_play (10.2.6, keyword)', CensusFamily::Headers, '[On Play]');
        self::assertRow(1, 1, 'mot-clef don_x (10.2.9, keyword)', CensusFamily::Headers, '[DON!! xN]');
        // Since `keywords.json` 1.2 (one-piece E4/1.3) the English form is the dictionary's: no longer unfiled.
        $rushCharacter = 'mot-clef rush_character (10.1.6, effect_keyword)';
        self::assertRow(1, 1, $rushCharacter, CensusFamily::Headers, '[Rush: Character]');
        self::assertRow(1, 1, '2 crochet(s)', CensusFamily::HeaderCombinations, "[Opponent's Turn] [On K.O.]");
        self::assertRow(1, 1, '2 crochet(s)', CensusFamily::HeaderCombinations, '[Activate: Main] [Once Per Turn]');
        self::assertSame(11, self::family(CensusFamily::HeaderCombinations)['filed']['forms']);
    }

    public function testTheInlineBracketsTellAKeywordFromACardName(): void
    {
        self::assertRow(2, 2, 'mot-clef rush (10.1.1, effect_keyword)', CensusFamily::InlineBrackets, '[Rush]');
        self::assertRow(1, 1, 'nom de carte', CensusFamily::InlineBrackets, '[Rebecca]');
        // Neither name is printed by a card of the fixture: against the corpus, they are what is not filed.
        self::assertRow(1, 1, 'ni mot-clef ni nom', CensusFamily::InlineBrackets, '[Sanji]', true);
        $unblockable = 'mot-clef unblockable (10.1.7, effect_keyword)';
        self::assertRow(1, 1, $unblockable, CensusFamily::InlineBrackets, '[Unblockable]');
    }

    public function testTheTypesAndTheirForms(): void
    {
        self::assertRow(3, 2, 'type du corpus', CensusFamily::Types, '{Neptunian}');
        self::assertRow(1, 1, 'inclus dans un type du corpus', CensusFamily::Types, '"Baroque Works"');
        self::assertRow(3, 2, '', CensusFamily::TypeForms, '{T} type');
        self::assertRow(1, 1, '', CensusFamily::TypeForms, 'has the {T} type');
        self::assertRow(1, 1, '', CensusFamily::TypeForms, 'a type including "Q"');
        self::assertRow(1, 1, '', CensusFamily::TypeForms, '{T} or {T} type');
    }

    public function testTheDonSymbolsAndTheCosts(): void
    {
        self::assertRow(1, 1, 'chiffre cerclé U+2780', CensusFamily::DonSymbols, "\u{2783}");
        self::assertRow(1, 1, 'DON!! −N', CensusFamily::DonSymbols, 'DON!! −N');
        self::assertRow(1, 1, 'symbole DON!!', CensusFamily::Costs, 'DON(N)');
        self::assertRow(1, 1, 'DON!! −N', CensusFamily::Costs, 'DON!! −N');
        self::assertRow(1, 1, 'optionnel', CensusFamily::Costs, 'You may trash N Event from your hand');
        self::assertRow(1, 1, 'optionnel', CensusFamily::Costs, 'You may rest this Character');
        self::assertSame(4, self::family(CensusFamily::Costs)['filed']['occurrences']);
    }

    public function testTheVerbs(): void
    {
        self::assertRow(2, 2, 'impératif', CensusFamily::Verbs, 'draw');
        self::assertRow(1, 1, 'impératif', CensusFamily::Verbs, 'K.O.');
        self::assertRow(1, 1, 'impératif', CensusFamily::Verbs, 'look at');
        self::assertRow(1, 1, 'impératif', CensusFamily::Verbs, 'set … as active');
        self::assertRow(3, 3, 'déclaratif', CensusFamily::Verbs, '… gains');
        self::assertRow(1, 1, 'déclaratif', CensusFamily::Verbs, '… places');
        self::assertRow(1, 1, 'condition', CensusFamily::Verbs, '… has');
        // `Your Leader with the {Cross Guild} type or a type including "…"`: the pattern ends the subject too early.
        self::assertRow(1, 1, '', CensusFamily::Verbs, 'Your Leader with the', true);
    }

    public function testTheSelectorsAndTheirParts(): void
    {
        $selector = CensusFamily::Selectors;
        self::assertRow(1, 1, '', $selector, "up to N of your opponent's Characters with N power or less");
        self::assertRow(1, 1, '', $selector, 'up to N COLOR Character card with a cost of N to N other than [NAME]');
        self::assertRow(1, 1, '', CensusFamily::Selectors, 'the rest');
        self::assertRow(3, 2, '', CensusFamily::SelectorQuantities, 'up to N of');
        self::assertRow(2, 1, '', CensusFamily::SelectorOwners, "your opponent's");
        self::assertRow(1, 1, '', CensusFamily::SelectorCategories, 'Stages');
        self::assertRow(4, 4, '', CensusFamily::SelectorFilters, 'with a cost of N or less');
        self::assertRow(1, 1, '', CensusFamily::SelectorFilters, 'other than [NAME]');
    }

    public function testZonesDurationsModifiersAndConnectors(): void
    {
        self::assertRow(3, 3, '', CensusFamily::Zones, 'from your hand');
        self::assertRow(1, 1, '', CensusFamily::Zones, 'at the bottom of their deck');
        self::assertRow(3, 3, '', CensusFamily::Durations, 'during this turn');
        self::assertRow(1, 1, '', CensusFamily::Modifiers, '+N power');
        self::assertRow(4, 4, 'coût', CensusFamily::Connectors, ': (coût)');
        self::assertRow(3, 3, 'phrase', CensusFamily::Connectors, 'Then,');
        self::assertRow(1, 1, 'clause', CensusFamily::Connectors, 'and (clause)');
    }

    public function testTheParenthesesSayWhatTheyFollowAndAreReadByNoOtherFamily(): void
    {
        $notes = CensusFamily::Parentheses;
        self::assertRow(1, 1, 'note du mot-clef blocker', $notes, '(After your opponent declares an attack, you may '
            . 'rest this card to make it the new target of the attack.)');
        self::assertRow(1, 1, 'note du mot-clef rush', $notes, '(This card can attack on the turn in which it is '
            . 'played.)');
        self::assertRow(1, 1, 'note d\'un symbole de DON!! (hors dictionnaire)', CensusFamily::Parentheses, '(You may '
            . 'rest the specified number of DON!! cards in your cost area.)');
        self::assertRow(
            1,
            1,
            'note du mot-clef unblockable (à distance)',
            CensusFamily::Parentheses,
            '(This card cannot be blocked.)',
        );
        self::assertNotContains('This card', array_column(self::family(CensusFamily::Selectors)['rows'], 'form'));
        self::assertNotContains('cannot', array_column(self::family(CensusFamily::Connectors)['rows'], 'form'));
    }

    public function testTheCoverageAndTheResidue(): void
    {
        $headers = self::family(CensusFamily::Headers)['coverage'];

        self::assertSame(['top' => 5, 'occurrences' => 68.4, 'cards' => 50.0], $headers[0]);
        self::assertSame(['top' => 'toutes', 'occurrences' => 100.0, 'cards' => 100.0], $headers[4]);
        self::assertSame(97.0, self::$report['synthesis']['coveredShare']);
        self::assertRow(1, 1, '', CensusFamily::Residue, 'the same number of cards');
    }

    public function testTwoRunsGiveTheSameBytes(): void
    {
        $again = CensusFixture::census()->census(CensusCorpusBuilder::build(CensusFixture::printings()), 3)->toArray();

        self::assertSame(
            json_encode(self::$report, \JSON_THROW_ON_ERROR),
            json_encode($again, \JSON_THROW_ON_ERROR),
        );
        self::assertSame(CensusMarkdown::render(self::$report), CensusMarkdown::render($again));
    }

    public function testExplainReadsOneCard(): void
    {
        $corpus = CensusCorpusBuilder::build(CensusFixture::printings());
        $explained = CensusFixture::census()->explain($corpus, 'OP15-048');

        self::assertNotNull($explained);
        self::assertContains('… places — déclaratif', $explained['verbs']);
        self::assertContains('at the bottom of their deck', $explained['zones']);
        self::assertNull(CensusFixture::census()->explain($corpus, 'NOPE'));
    }

    /**
     * @return array<string, mixed>
     */
    private static function family(CensusFamily $family): array
    {
        return self::$report['families'][$family->value];
    }

    private static function assertRow(
        int $occurrences,
        int $cards,
        string $detail,
        CensusFamily $family,
        string $form,
        bool $unfiled = false,
    ): void {
        $rows = self::family($family)[$unfiled ? 'unfiledRows' : 'rows'];
        $found = array_values(array_filter($rows, static fn (array $r): bool => $r['form'] === $form));
        self::assertCount(1, $found, \sprintf('%s : « %s » absent', $family->value, $form));
        self::assertSame(
            [$occurrences, $cards, $detail],
            [$found[0]['occurrences'], $found[0]['cards'], $found[0]['detail']],
            \sprintf('%s : « %s »', $family->value, $form),
        );
    }
}
