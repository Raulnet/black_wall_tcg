<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck;

use App\Core\Card\Entity\Card;
use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceBuildEntry;
use App\Plugin\OnePieceCardGame\Deck\Build\State\OnePieceDeckLines;
use App\Plugin\OnePieceCardGame\Deck\Build\State\OnePieceDeckSerializer;
use App\Plugin\OnePieceCardGame\Deck\Legality\DeckConstructionOverrides;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceConstructionChecks;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceCopyLimit;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceDeckVerdict;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceFormatCheck;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceOverrideChecks;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePiecePrintings;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckLegality;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Repository\CardLegalityRepository;
use App\Repository\DeckCardRepository;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceDeckSerializer` on fixtures (one-piece E2/3.5): an empty deck, a legal deck, a failing deck, `5 / 4` from
 * two printings, `7 / ∞`, a Leader of the tracked list — each payload validated against `DeckBuildState.schema.json`.
 */
final class OnePieceDeckSerializerTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame';
    private const SCHEMA = self::PLUGIN . '/Resources/Schema/DeckBuildState.schema.json';
    private const DICTIONARY = self::PLUGIN . '/Resources/Dictionary/keywords.json';

    private int $nextId = 1;

    public function test_the_schema_uses_only_the_keywords_its_validator_evaluates(): void
    {
        self::assertSame([], JsonSchemaSubset::unsupportedKeywords(self::schema()));
    }

    public function test_an_empty_deck_is_the_screens_starting_state(): void
    {
        $state = $this->state(['leader' => [], 'main' => []]);

        self::assertNull($state['leader']);
        self::assertSame(
            ['count' => 0, 'target' => 50, 'remaining' => 50, 'label' => '50 more to add'],
            $state['counter'],
        );
        self::assertSame(['personnage', 'evenement', 'lieu'], array_column($state['groups'], 'category'));
        self::assertSame(['Characters', 'Events', 'Stages'], array_column($state['groups'], 'label'));
        self::assertSame('not_legal', $state['verdict']['state']);
        self::assertSame('Not legal — 2 checks failing', $state['verdict']['label']);
        self::assertSame(['leaderCount', 'deckSize'], $state['verdict']['failingSubjects']);
        self::assertSame([], $state['verdict']['culprits']);
        self::assertSame('1 more to add', $this->check($state, 'leaderCount')['shortfall']);
        self::assertSame('50 more to add', $this->check($state, 'deckSize')['shortfall']);
        self::assertSame(array_fill(0, 11, 0), array_column($state['counts']['byCost'], 'count'));
        self::assertSame(['none', '1000', '2000'], array_column($state['counts']['byCounter'], 'bucket'));
        self::assertSame("# Essai\n\n", $state['text']);
    }

    public function test_a_legal_deck_holds_its_construction_and_has_the_format_to_check(): void
    {
        $state = $this->state($this->legalSections());

        self::assertSame('OP01-001', $state['leader']['number']);
        self::assertSame(5, $state['leader']['life']);
        self::assertSame(
            ['count' => 50, 'target' => 50, 'remaining' => 0, 'label' => 'Nothing to add'],
            $state['counter'],
        );
        self::assertSame('to_check', $state['verdict']['state']);
        self::assertSame('Construction holds — 1 point to check by hand', $state['verdict']['label']);
        self::assertSame(
            [
                'Exactly one Leader card', 'Deck of 50 cards', 'Only Characters, Events and Stages',
                'Every card shares a colour with the Leader', 'At most 4 cards per card number',
                'DON!! deck — 10 cards (rule)', 'Format legality', 'Cards that change deck construction',
            ],
            array_column($state['checklist'], 'label'),
        );
        self::assertSame(
            ['5.1.2', '5.1.2', '5.1.2.1', '5.1.2.2', '5.1.2.3', '5.1.2', null, '5.1.2.4'],
            array_column($state['checklist'], 'rule'),
        );
        self::assertStringStartsWith('Carte Leader : 1', $this->check($state, 'leaderCount')['detail']);
        $lines = $state['groups'][0]['lines'];
        self::assertCount(13, $lines);
        self::assertSame(50, $state['groups'][0]['count']);
        self::assertSame([], array_filter(array_column($lines, 'failing')));
        self::assertSame(['id' => 'rush', 'printed' => '[Initiative]'], $lines[0]['keywords'][0]);
        $byCost = array_column($state['counts']['byCost'], 'count', 'bucket');
        self::assertSame(4, $byCost['1']);
        self::assertSame(14, $byCost['10+']);
        $byCounter = array_column($state['counts']['byCounter'], 'count', 'bucket');
        self::assertSame(['none' => 2, '1000' => 24, '2000' => 24], $byCounter);
        self::assertStringStartsWith(
            "# Essai\n\n1xOP01-001 Carte OP01-001\n\n4xOP01-101 Carte OP01-101\n",
            $state['text'],
        );
    }

    public function test_a_failing_deck_names_its_culprits_by_number_and_marks_their_lines(): void
    {
        $sections = $this->legalSections();
        $green = $this->card('OP02-030', OnePieceCardCategory::Character, [OnePieceColor::Green]);
        $sections['main'][0] = $this->line($green, 4);
        $state = $this->state($sections);

        self::assertSame('not_legal', $state['verdict']['state']);
        self::assertSame(['OP02-030'], $state['verdict']['culprits']);
        self::assertSame(['OP02-030'], $this->check($state, 'deckColours')['culprits']);
        $line = $this->lineOf($state, 'OP02-030');
        self::assertTrue($line['failing']);
        self::assertSame(['deckColours'], $line['failingSubjects']);
        self::assertFalse($this->lineOf($state, 'OP01-102')['failing']);
    }

    public function test_five_copies_from_two_printings_is_one_line_of_five_over_four(): void
    {
        $sections = $this->legalSections();
        $parallel = $this->card('OP01-101', OnePieceCardCategory::Character, [], 'OP01-101_p1');
        $parallel->setImgUrl('parallel.png');
        $sections['main'][] = $this->line($parallel, 1);
        $state = $this->state($sections);

        $line = $this->lineOf($state, 'OP01-101');
        self::assertSame(5, $line['quantity']);
        self::assertSame(2, $line['printings']);
        self::assertSame(4, $line['limit']);
        self::assertSame('OP01-101.png', $line['image']);
        self::assertSame(['copiesByNumber'], $line['failingSubjects']);
        self::assertSame(['OP01-101'], $this->check($state, 'copiesByNumber')['culprits']);
        self::assertSame('1 over', $state['counter']['label']);
        self::assertStringContainsString("5xOP01-101 Carte OP01-101\n", $state['text']);
    }

    public function test_seven_copies_of_a_card_lifting_the_limit_have_no_limit_and_carry_its_sentence(): void
    {
        $sections = $this->legalSections();
        $sections['main'][0] = $this->line($this->card('OP16-042', OnePieceCardCategory::Character), 7);
        $sections['main'][1]->setQuantity(1);
        $state = $this->state($sections);

        $line = $this->lineOf($state, 'OP16-042');
        self::assertSame(7, $line['quantity']);
        self::assertNull($line['limit']);
        self::assertFalse($line['failing']);
        self::assertSame(['allows', '5.1.2.3'], [$line['override']['kind'], $line['override']['rule']]);
        self::assertStringContainsString('autant d\'exemplaires', $line['override']['printed']);
        self::assertSame('pass', $this->check($state, 'copiesByNumber')['status']);
        self::assertNull($this->lineOf($state, 'OP01-103')['override']);
    }

    public function test_a_leader_of_the_tracked_list_carries_its_sentence_and_opens_the_don_line(): void
    {
        $sections = $this->legalSections();
        $sections['leader'] = [$this->line($this->card('OP15-058', OnePieceCardCategory::Leader))];
        $state = $this->state($sections);

        self::assertSame('resizes', $state['leader']['override']['kind']);
        $don = $this->check($state, 'donDeckSize');
        self::assertSame(['open', 'DON!! deck — size changed by the Leader'], [$don['status'], $don['label']]);
        self::assertSame(['OP15-058'], $this->check($state, 'constructionOverrides')['culprits']);
        self::assertSame('Construction holds — 3 points to check by hand', $state['verdict']['label']);
    }

    /** A line shows a keyword as its card prints it (5.1.4): `[Rush]` on an English card, `[Initiative]` beside it. */
    public function test_a_line_names_its_keywords_in_the_language_of_its_card(): void
    {
        $sections = $this->legalSections();
        $card = $sections['main'][0]->getCard();
        \assert($card instanceof CardOnePiece);
        $card->setLanguage(OnePieceCardLanguage::English);

        $lines = $this->state($sections)['groups'][0]['lines'];

        self::assertSame([['id' => 'rush', 'printed' => '[Rush]']], $lines[0]['keywords']);
        self::assertSame([['id' => 'rush', 'printed' => '[Initiative]']], $lines[1]['keywords']);
    }

    public function test_a_line_has_the_keys_of_a_catalogue_entry_first(): void
    {
        $line = $this->state($this->legalSections())['groups'][0]['lines'][0];
        $entry = new OnePieceBuildEntry(
            'OP01-101',
            'x',
            OnePieceCardCategory::Character,
            [],
            1,
            null,
            null,
            null,
            [],
            null,
            1,
            4,
        );

        self::assertSame(array_keys($entry->toArray()), \array_slice(array_keys($line), 0, \count($entry->toArray())));
    }

    public function test_serialize_reads_the_rows_by_section_through_the_repository(): void
    {
        $repository = $this->createStub(DeckCardRepository::class);
        $repository->method('findByDeckGroupedBySection')->willReturn($this->legalSections());

        $state = $this->serializer($repository)->serialize($this->deck(), 'standard')->toArray();

        self::assertSame('standard', $state['format']);
        self::assertSame(50, $state['counter']['count']);
        self::assertSame([], JsonSchemaSubset::validate($state, self::schema()));
    }

    public function test_the_schema_refuses_what_it_closes(): void
    {
        $state = $this->state($this->legalSections());
        $printing = $state;
        $printing['groups'][0]['lines'][0]['number'] = 'OP01-101_p1';
        $subject = $state;
        $subject['checklist'][0]['subject'] = 'somethingElse';
        $missing = $state;
        unset($missing['verdict']['culprits']);
        $ruleless = $state;
        $ruleless['checklist'][0]['rule'] = null;

        foreach ([$printing, $subject, $missing, $ruleless] as $broken) {
            self::assertNotSame([], JsonSchemaSubset::validate($broken, self::schema()));
        }
    }

    /**
     * @param array<string, DeckCard[]> $sections
     *
     * @return array<string, mixed> the payload, already validated against its schema
     */
    private function state(array $sections): array
    {
        $repository = $this->createStub(DeckCardRepository::class);
        $state = $this->serializer($repository)->ofSections($this->deck(), $sections)->toArray();
        self::assertSame([], JsonSchemaSubset::validate($state, self::schema()));

        return $state;
    }

    private function serializer(DeckCardRepository $repository): OnePieceDeckSerializer
    {
        $legality = $this->createStub(CardLegalityRepository::class);
        $legality->method('hasFormat')->willReturn(false);
        $legality->method('bannedCardIds')->willReturn([]);
        $printings = new class () extends OnePiecePrintings {
            public function __construct()
            {
            }

            public function ofNumbers(Game $game, array $numbers): array
            {
                return [];
            }
        };
        $overrides = new DeckConstructionOverrides();
        $limit = new OnePieceCopyLimit($overrides);

        return new OnePieceDeckSerializer(
            $repository,
            new OnePieceDeckLegality(
                new OnePieceConstructionChecks($limit),
                new OnePieceFormatCheck(new CardLegalityResolver($legality), $printings),
                new OnePieceOverrideChecks($overrides),
            ),
            new OnePieceDeckVerdict(),
            new OnePieceDeckLines($limit, $overrides, new OnePieceKeywordDictionary(self::DICTIONARY)),
        );
    }

    private function deck(): Deck
    {
        return (new Deck())->setName('Essai')->setGame((new Game())->setName('One Piece')->setSlug('one_piece'));
    }

    /**
     * One red Leader and fifty red Characters: twelve numbers × 4, one × 2; costs 1 → 13 (10+ from the tenth),
     * Counters alternating 1000 / 2000, none on the last.
     *
     * @return array<string, list<DeckCard>>
     */
    private function legalSections(): array
    {
        $main = [];
        for ($i = 1; $i <= 13; ++$i) {
            $card = $this->card(sprintf('OP01-%03d', 100 + $i), OnePieceCardCategory::Character);
            $card->setCost($i)->setCounter($i === 13 ? null : ($i % 2 === 0 ? 2000 : 1000))->setKeywords(['rush']);
            $main[] = $this->line($card, $i === 13 ? 2 : 4);
        }
        $leader = $this->card('OP01-001', OnePieceCardCategory::Leader)->setLife(5)->setPower(5000);

        return ['leader' => [$this->line($leader)], 'main' => $main];
    }

    /**
     * @param list<OnePieceColor> $colours
     */
    private function card(
        string $number,
        OnePieceCardCategory $category,
        array $colours = [],
        ?string $printing = null,
    ): CardOnePiece {
        $colours = $colours === [] ? [OnePieceColor::Red] : $colours;
        $card = (new CardOnePiece())->setCardNumber($number)->setCategory($category)->setColors($colours);
        $card->setName('Carte ' . $number)->setOriginId($printing ?? $number)->setImgUrl($number . '.png');
        (new \ReflectionProperty(Card::class, 'id'))->setValue($card, $this->nextId++);

        return $card;
    }

    private function line(CardOnePiece $card, int $quantity = 1): DeckCard
    {
        return (new DeckCard())->setCard($card)->setQuantity($quantity);
    }

    /**
     * @param array<string, mixed> $state
     *
     * @return array<string, mixed>
     */
    private function check(array $state, string $subject): array
    {
        foreach ($state['checklist'] as $check) {
            if ($check['subject'] === $subject) {
                return $check;
            }
        }
        self::fail(sprintf('No check on %s.', $subject));
    }

    /**
     * @param array<string, mixed> $state
     *
     * @return array<string, mixed>
     */
    private function lineOf(array $state, string $number): array
    {
        foreach ($state['groups'] as $group) {
            foreach ($group['lines'] as $line) {
                if ($line['number'] === $number) {
                    return $line;
                }
            }
        }
        self::fail(sprintf('No line for %s.', $number));
    }

    /** @return array<mixed> */
    private static function schema(): array
    {
        return json_decode((string) file_get_contents(self::SCHEMA), true, 512, \JSON_THROW_ON_ERROR);
    }
}
