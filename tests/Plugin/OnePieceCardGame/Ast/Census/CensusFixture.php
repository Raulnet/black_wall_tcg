<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Ast\Census;

use App\Plugin\OnePieceCardGame\Ast\Census\CensusBrackets;
use App\Plugin\OnePieceCardGame\Ast\Census\OnePieceFormCensus;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListPrinting;
use App\Plugin\OnePieceCardGame\Service\Keyword\BracketExclusions;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;

/**
 * Eleven real English texts, copied from the official English list (one-piece E4/0.2), and the census wired against
 * the tracked dictionaries. `OP05-091` is printed twice, its parallel FIRST and with its reminder text: the census must
 * keep the base printing and count one number.
 */
final class CensusFixture
{
    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    public const DICTIONARY = self::PLUGIN . '/Resources/Dictionary/keywords.json';
    public const EXCLUSIONS = self::PLUGIN . '/Resources/Dictionary/bracket-exclusions.json';

    private const BLOCKER = '[Blocker] (After your opponent declares an attack, you may rest this card to make it '
        . 'the new target of the attack.)';
    private const REBECCA = '[On Play] Add up to 1 black Character card with a cost of 3 to 7 other than [Rebecca] '
        . 'from your trash to your hand. Then, play up to 1 black Character card with a cost of 3 or less from your '
        . 'hand rested.';

    /** id, name, types, text, trigger */
    private const CARDS = [
        ['OP05-091_p2', 'Rebecca', 'Dressrosa', self::BLOCKER . "\n" . self::REBECCA, null],
        ['OP05-091', 'Rebecca', 'Dressrosa', "[Blocker]\n" . self::REBECCA, null],
        ['EB05-014', 'Shirahoshi', 'Merfolk/Fish-Man Island', '[On Play] Look at 5 cards from the top of your deck; '
            . 'reveal up to a total of 2 [Megalo] or {Neptunian} type cards and add them to your hand. Then, trash the '
            . "rest.\n[Activate: Main] You may rest this Character: Up to 1 of your {Neptunian} type Characters with "
            . '6000 power or less gains [Rush] during this turn.', null],
        ['OP15-048', 'Chinjao', 'Dressrosa/Happosui Army', "[On Play] You may trash 1 Event from your hand: Draw 2 "
            . "cards.\n[Opponent's Turn] [On K.O.] Your opponent places 1 card from their hand at the bottom of their "
            . 'deck.', null],
        ['EB04-011', 'Scaled Neptunian', 'Neptunian', '[Rush: Character] (This card can attack Characters on the turn '
            . "in which it is played.)\n[On Play] Draw a card for each of your {Neptunian} type Characters. Then, "
            . 'trash the same number of cards from your hand.', null],
        ['OP14-073', 'Machvise', 'Donquixote Pirates', '-', null],
        ['OP07-017', 'Dragon Breath', 'Revolutionary Army', "[Main] K.O. up to 1 of your opponent's Characters with "
            . "3000 power or less and up to 1 of your opponent's Stages with a cost of 1 or less.",
            "[Trigger] Activate this card's [Main] effect."],
        ['OP05-070', 'Fra-Nosuke', 'Straw Hat Crew', '[DON!! x1] If you have 8 or more DON!! cards on your field, this '
            . "Character gains [Rush].\n(This card can attack on the turn in which it is played.)", null],
        ['OP01-003', 'Monkey.D.Luffy', 'Supernovas/Straw Hat Crew', "[Activate: Main] [Once Per Turn] \u{2783} "
            . '(You may rest the specified number of DON!! cards in your cost area.): Set up to 1 of your '
            . '{Supernovas} or {Straw Hat Crew} type Character cards with a cost of 5 or less as active. It gains '
            . '+1000 power during this turn.', null],
        ['OP01-079', 'Ms. All Sunday', 'Baroque Works', self::BLOCKER . "\n[On K.O.] If your Leader has the {Baroque "
            . 'Works} type, add up to 1 Event from your trash to your hand.', null],
        ['EB03-031', 'Vinsmoke Reiju', 'The Vinsmoke Family/GERMA 66', "[Your Turn] [On Play] DON!! \u{2212}1: If your "
            . 'Leader is [Sanji], activate the [Main] effect of up to 1 Event card with a cost of 7 or less in your '
            . 'trash.', null],
        ['OP18-047', 'Mr.1(Daz.Bonez)', 'Cross Guild/Former Baroque Works', '[On Play] Your Leader with the {Cross '
            . 'Guild} type or a type including "Baroque Works" gains [Unblockable] during this turn.' . "\n"
            . '(This card cannot be blocked.)', null],
    ];

    /**
     * @return list<CardListPrinting>
     */
    public static function printings(): array
    {
        return array_map(static fn (array $c): CardListPrinting => new CardListPrinting(
            $c[0],
            explode('_', $c[0])[0],
            'C',
            'CHARACTER',
            $c[1],
            'Cost',
            '1',
            'Strike',
            '1000',
            '-',
            'Red',
            '1',
            $c[2],
            $c[3],
            $c[4],
            'OP-01',
            null,
            'https://example.test/' . $c[0] . '.png',
        ), self::CARDS);
    }

    public static function census(): OnePieceFormCensus
    {
        return new OnePieceFormCensus(new CensusBrackets(
            new OnePieceKeywordExtractor(self::DICTIONARY),
            new BracketExclusions(self::EXCLUSIONS),
            self::DICTIONARY,
        ));
    }
}
