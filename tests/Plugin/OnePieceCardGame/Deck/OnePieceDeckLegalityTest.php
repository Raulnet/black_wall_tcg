<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck;

use App\Core\Card\Entity\Card;
use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\Legality\DeckConstructionOverrides;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceConstructionChecks;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceCopyLimit;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceFormatCheck;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceOverrideChecks;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePiecePrintings;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckLegality;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Repository\CardLegalityRepository;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceDeckLegality` on fixtures (one-piece E2/3.1): a legal deck passes every rule-founded line, and each line has
 * a deck that makes it fail, the message naming the card and the line citing its rule (5.1.2 → 5.1.2.4).
 *
 * The lookup of every printing of a number is answered here without a database; `OnePieceDeckLegalityKernelTest`
 * replays it on the test database.
 */
final class OnePieceDeckLegalityTest extends TestCase
{
    private const LEADER = 'OP01-001';

    /** @var list<CardOnePiece> the printings the lookup answers, beyond the deck's own rows */
    private array $printings = [];

    private int $nextId = 1;

    public function test_a_legal_deck_passes_every_line_a_rule_founds(): void
    {
        $checks = $this->checksFor($this->legalSections());

        foreach ($checks as $check) {
            $expected = $check->rule === null ? LegalityCheck::OPEN : LegalityCheck::PASS;
            self::assertSame($expected, $check->status, $check->label);
        }
        self::assertSame(
            ['5.1.2', '5.1.2', '5.1.2.1', '5.1.2.2', '5.1.2.3', '5.1.2', null, '5.1.2.4'],
            array_map(static fn (LegalityCheck $check): ?string => $check->rule, $checks),
        );
    }

    public function test_a_deck_without_a_leader_fails_and_its_colours_cannot_be_compared(): void
    {
        $sections = $this->legalSections();
        $sections['leader'] = [];
        $checks = $this->checksFor($sections);

        self::assertSame(LegalityCheck::FAIL, $this->find($checks, 'leaderCount')->status);
        self::assertSame(LegalityCheck::OPEN, $this->find($checks, 'deckColours')->status);
    }

    public function test_two_leaders_fail(): void
    {
        $sections = $this->legalSections();
        $sections['leader'] = [$this->line($this->card(self::LEADER, OnePieceCardCategory::Leader), 2)];
        $check = $this->find($this->checksFor($sections), 'leaderCount');

        self::assertSame(LegalityCheck::FAIL, $check->status);
        self::assertSame(2, $check->actual);
        self::assertSame('5.1.2', $check->rule);
    }

    public function test_a_character_in_the_leader_section_fails_and_is_named(): void
    {
        $sections = $this->legalSections();
        $character = $this->card('OP01-020', OnePieceCardCategory::Character);
        $sections['leader'] = [$this->line($character)];
        $check = $this->find($this->checksFor($sections), 'leaderCount');

        self::assertSame(LegalityCheck::FAIL, $check->status);
        self::assertSame([(int) $character->getId()], $check->cardIds);
    }

    public function test_a_deck_of_forty_nine_cards_fails(): void
    {
        $sections = $this->legalSections();
        $sections['main'][0]->setQuantity(3);
        $check = $this->find($this->checksFor($sections), 'deckSize');

        self::assertSame(LegalityCheck::FAIL, $check->status);
        self::assertSame(49, $check->actual);
        self::assertSame(50, $check->expected);
    }

    public function test_a_leader_inside_the_deck_fails_the_categories_and_is_named(): void
    {
        $sections = $this->legalSections();
        $leader = $this->card('OP01-002', OnePieceCardCategory::Leader);
        $sections['main'][0] = $this->line($leader, 2);
        $check = $this->find($this->checksFor($sections), 'deckCategories');

        self::assertSame(LegalityCheck::FAIL, $check->status);
        self::assertSame('5.1.2.1', $check->rule);
        self::assertStringContainsString('OP01-002', $check->label);
        self::assertSame([(int) $leader->getId()], $check->cardIds);
    }

    public function test_a_card_of_another_colour_fails_and_is_named(): void
    {
        $sections = $this->legalSections();
        $green = $this->card('OP02-030', OnePieceCardCategory::Character, [OnePieceColor::Green]);
        $sections['main'][0] = $this->line($green, 2);
        $check = $this->find($this->checksFor($sections), 'deckColours');

        self::assertSame(LegalityCheck::FAIL, $check->status);
        self::assertSame('5.1.2.2', $check->rule);
        self::assertStringContainsString('OP02-030', $check->label);
        self::assertSame([(int) $green->getId()], $check->cardIds);
    }

    /** 2.3.5 — a multicoloured card has each of its colours; one shared with the Leader admits it (task reading). */
    public function test_a_multicoloured_card_sharing_one_colour_with_the_leader_is_admitted(): void
    {
        $sections = $this->legalSections();
        $bicolour = $this->card('OP02-031', OnePieceCardCategory::Character, [OnePieceColor::Red, OnePieceColor::Green]);
        $sections['main'][0] = $this->line($bicolour, 2);

        self::assertSame(LegalityCheck::PASS, $this->find($this->checksFor($sections), 'deckColours')->status);
    }

    /** ADR 0191 — two printings of one number count together: 3 + 2 is five copies of OP01-010. */
    public function test_two_printings_of_one_number_five_copies_in_all_fail(): void
    {
        $sections = $this->legalSections();
        $base = $this->card('OP01-010', OnePieceCardCategory::Character);
        $parallel = $this->card('OP01-010', OnePieceCardCategory::Character);
        $sections['main'][0] = $this->line($base, 3);
        $sections['main'][1] = $this->line($parallel, 2);
        $check = $this->find($this->checksFor($sections), 'copiesByNumber');

        self::assertSame(LegalityCheck::FAIL, $check->status);
        self::assertSame('5.1.2.3', $check->rule);
        self::assertStringContainsString('OP01-010 ×5', $check->label);
        self::assertSame([(int) $base->getId(), (int) $parallel->getId()], $check->cardIds);
        self::assertSame(5, $check->actual);
    }

    public function test_the_don_deck_line_states_ten_cards(): void
    {
        $check = $this->find($this->checksFor($this->legalSections()), 'donDeckSize');

        self::assertSame(LegalityCheck::PASS, $check->status);
        self::assertSame('5.1.2', $check->rule);
        self::assertSame(10, $check->expected);
    }

    /** OP15-058 is listed for 5.1.2 (schema 1.1): the DON!! line points at the signal instead of asserting ten. */
    public function test_a_leader_resizing_the_don_deck_turns_the_don_line_into_a_pointer_to_its_signal(): void
    {
        $sections = $this->legalSections();
        $ener = $this->card('OP15-058', OnePieceCardCategory::Leader);
        $sections['leader'] = [$this->line($ener)];
        $checks = $this->checksFor($sections);
        $don = $this->find($checks, 'donDeckSize');
        $signal = $this->find($checks, 'constructionOverrides');

        self::assertSame(LegalityCheck::OPEN, $don->status);
        self::assertNull($don->expected);
        self::assertStringContainsString('OP15-058', $don->label);
        self::assertStringContainsString('signalement', $don->label);
        self::assertSame(LegalityCheck::OPEN, $signal->status);
        self::assertStringContainsString('« Votre deck DON!! passe à 6 cartes selon les règles. »', $signal->label);
        self::assertSame([(int) $ener->getId()], $signal->cardIds);
    }

    /**
     * ADR 0196, hypothesis 1 (E2/2.2): the lift of 5.1.2.3 is APPLIED — ten OP16-042 pass the copy limit — and the card
     * is still signalled « à vérifier à la main ». Until E2/2.2 this test asserted the opposite (FAIL on 5.1.2.3).
     */
    public function test_ten_copies_of_a_card_lifting_the_copy_limit_pass_it_and_carry_the_signal(): void
    {
        $sections = $this->legalSections();
        $prisoners = $this->card('OP16-042', OnePieceCardCategory::Character);
        $sections['main'][0] = $this->line($prisoners, 4);
        $sections['main'][1] = $this->line($prisoners, 4);
        $sections['main'][2] = $this->line($prisoners, 2);
        $checks = $this->checksFor($sections);
        $signal = $this->find($checks, 'constructionOverrides');
        $copies = $this->find($checks, 'copiesByNumber');

        self::assertSame(LegalityCheck::PASS, $copies->status);
        self::assertSame('5.1.2.3', $copies->rule);
        self::assertSame([], $copies->cardIds);
        self::assertStringContainsString('sans limite : OP16-042', $copies->label);
        self::assertSame(LegalityCheck::OPEN, $signal->status);
        self::assertSame('5.1.2.4', $signal->rule);
        self::assertStringContainsString('OP16-042', $signal->label);
        self::assertStringContainsString(
            '« Vous pouvez ajouter autant d\'exemplaires de cette carte que vous le souhaitez dans votre deck selon les '
            . 'règles. »',
            $signal->label,
        );
        self::assertStringContainsString('5.1.2.3', $signal->label);
    }

    /** The lift is per number: an unlimited card beside five copies of an ordinary one still fails, naming only it. */
    public function test_five_copies_of_an_ordinary_card_beside_an_unlimited_one_still_fail(): void
    {
        $sections = $this->legalSections();
        $mma = $this->card('OP18-093', OnePieceCardCategory::Character);
        $ordinary = $sections['main'][1]->getCard();
        \assert($ordinary instanceof CardOnePiece);
        $sections['main'][0] = $this->line($mma, 3);
        $sections['main'][1]->setQuantity(5);
        $check = $this->find($this->checksFor($sections), 'copiesByNumber');

        self::assertSame(LegalityCheck::FAIL, $check->status);
        self::assertStringContainsString($ordinary->getCardNumber() . ' ×5', $check->label);
        self::assertStringNotContainsString('OP18-093 ×', $check->label);
        self::assertSame([(int) $ordinary->getId()], $check->cardIds);
        self::assertSame(5, $check->actual);
        self::assertSame(4, $check->expected);
    }

    /** No row for the format: the resolver's fallback answers by the flag, and the line says so. */
    public function test_without_any_legality_row_the_flag_answers_and_the_line_announces_it(): void
    {
        $sections = $this->legalSections();
        $banned = $sections['main'][3]->getCard();
        \assert($banned instanceof CardOnePiece);
        $banned->setBanned(true);
        $check = $this->find($this->checksFor($sections, 'standard'), 'formatLegality');

        self::assertSame(LegalityCheck::OPEN, $check->status);
        self::assertNull($check->rule);
        self::assertStringContainsString('repli sur le drapeau', $check->label);
        self::assertStringContainsString($banned->getCardNumber() . ' bannie', $check->label);
        self::assertSame([(int) $banned->getId()], $check->cardIds);
    }

    /** A ban written on a printing the deck does not hold catches the number the deck holds (ADR 0191). */
    public function test_a_ban_on_another_printing_names_the_number_the_deck_holds(): void
    {
        $sections = $this->legalSections();
        $held = $sections['main'][2]->getCard();
        \assert($held instanceof CardOnePiece);
        $parallel = $this->card((string) $held->getCardNumber(), OnePieceCardCategory::Character);
        $this->printings[] = $parallel;
        $check = $this->find(
            $this->checksFor($sections, 'standard', ['banned' => [(int) $parallel->getId() => true]]),
            'formatLegality',
        );

        self::assertStringContainsString('Format standard', $check->label);
        self::assertStringContainsString($held->getCardNumber() . ' bannie', $check->label);
        self::assertSame([(int) $held->getId()], $check->cardIds);
        self::assertSame(1, $check->actual);
    }

    public function test_a_restricted_number_over_its_copies_is_named(): void
    {
        $sections = $this->legalSections();
        $held = $sections['main'][1]->getCard();
        \assert($held instanceof CardOnePiece);
        $check = $this->find(
            $this->checksFor($sections, 'standard', ['restricted' => [(int) $held->getId() => 1]]),
            'formatLegality',
        );

        self::assertStringContainsString($held->getCardNumber() . ' ×4, restreinte à 1', $check->label);
        self::assertSame([(int) $held->getId()], $check->cardIds);
    }

    public function test_a_forbidden_pair_both_held_is_named(): void
    {
        $sections = $this->legalSections();
        $one = $sections['main'][4]->getCard();
        $two = $sections['main'][5]->getCard();
        \assert($one instanceof CardOnePiece && $two instanceof CardOnePiece);
        $check = $this->find(
            $this->checksFor($sections, 'standard', ['pairs' => [[(int) $one->getId(), (int) $two->getId()]]]),
            'formatLegality',
        );

        self::assertStringContainsString(
            sprintf('%s et %s, paire interdite', $one->getCardNumber(), $two->getCardNumber()),
            $check->label,
        );
        self::assertSame([(int) $one->getId(), (int) $two->getId()], $check->cardIds);
    }

    public function test_it_supports_one_piece_and_nothing_else(): void
    {
        $legality = $this->legality([]);

        self::assertTrue($legality->supports((new Game())->setName('One Piece')->setSlug('one_piece')));
        self::assertFalse($legality->supports((new Game())->setName('Riftbound')->setSlug('riftbound')));
    }

    /**
     * One red Leader and fifty red Characters: twelve numbers × 4, one × 2.
     *
     * @return array<string, list<DeckCard>>
     */
    private function legalSections(): array
    {
        $main = [];
        for ($i = 1; $i <= 13; ++$i) {
            $card = $this->card(sprintf('OP01-%03d', 100 + $i), OnePieceCardCategory::Character);
            $main[] = $this->line($card, $i === 13 ? 2 : 4);
        }

        return [
            'leader' => [$this->line($this->card(self::LEADER, OnePieceCardCategory::Leader))],
            'main' => $main,
        ];
    }

    /**
     * @param array<string, DeckCard[]>                                                    $sections
     * @param array{banned?: array<int, true>, restricted?: array<int, int>, pairs?: list<array{0: int, 1: int}>} $rows
     *
     * @return list<LegalityCheck>
     */
    private function checksFor(array $sections, ?string $format = null, array $rows = []): array
    {
        $deck = (new Deck())->setName('Essai')->setGame((new Game())->setName('One Piece')->setSlug('one_piece'));

        return array_values($this->legality($rows)->checks($deck, $sections, $format));
    }

    /**
     * @param array{banned?: array<int, true>, restricted?: array<int, int>, pairs?: list<array{0: int, 1: int}>} $rows
     */
    private function legality(array $rows): OnePieceDeckLegality
    {
        $repository = $this->createStub(CardLegalityRepository::class);
        $repository->method('hasFormat')->willReturn($rows !== []);
        $repository->method('bannedCardIds')->willReturn($rows['banned'] ?? []);
        $repository->method('restrictedCopies')->willReturn($rows['restricted'] ?? []);
        $repository->method('forbiddenPairs')->willReturn($rows['pairs'] ?? []);
        $known = $this->printings;
        $printings = new class ($known) extends OnePiecePrintings {
            /** @param list<CardOnePiece> $known */
            public function __construct(private readonly array $known)
            {
            }

            public function ofNumbers(Game $game, array $numbers): array
            {
                return array_values(array_filter(
                    $this->known,
                    static fn (CardOnePiece $card): bool => \in_array($card->getCardNumber(), $numbers, true),
                ));
            }
        };

        $overrides = new DeckConstructionOverrides();

        return new OnePieceDeckLegality(
            new OnePieceConstructionChecks(new OnePieceCopyLimit($overrides)),
            new OnePieceFormatCheck(new CardLegalityResolver($repository), $printings),
            new OnePieceOverrideChecks($overrides),
        );
    }

    /**
     * @param list<OnePieceColor> $colours
     */
    private function card(string $number, OnePieceCardCategory $category, array $colours = []): CardOnePiece
    {
        $colours = $colours === [] ? [OnePieceColor::Red] : $colours;
        $card = (new CardOnePiece())->setCardNumber($number)->setCategory($category)->setColors($colours);
        $card->setName('Carte ' . $number)->setOriginId($number . '#' . $this->nextId);
        (new \ReflectionProperty(Card::class, 'id'))->setValue($card, $this->nextId++);

        return $card;
    }

    private function line(CardOnePiece $card, int $quantity = 1): DeckCard
    {
        return (new DeckCard())->setCard($card)->setQuantity($quantity);
    }

    /**
     * @param list<LegalityCheck> $checks
     */
    private function find(array $checks, string $subject): LegalityCheck
    {
        foreach ($checks as $check) {
            if ($check->subject === $subject) {
                return $check;
            }
        }
        self::fail(sprintf('No line on %s.', $subject));
    }
}
