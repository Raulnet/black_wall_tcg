<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Core\Card\Entity\Card;
use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Game\Entity\Game;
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
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompositionKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckPopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationGroups;
use App\Repository\CardLegalityRepository;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceCompositionKpi` (one-piece E3/2.7, ⚖️ E3-6): every count of the demonstration list
 * `demonstration-ace-rouge.txt` ({@see OnePieceDemonstrationDeck}, powers and attributes of the tracked corpus) and of
 * the bicoloured `demonstration-luffy-vert-bleu.txt` (built here) is written BY HAND, never copied from the output.
 *
 * The legality is answered without a database, as `OnePieceDeckLegalityTest` answers it: no legality row (the
 * `Card::$banned` fallback), the printings lookup answering the deck's own rows.
 *
 * @phpstan-type LuffySpec array{int, OnePieceCardCategory, list<OnePieceColor>, int, ?int}
 */
final class OnePieceCompositionKpiTest extends TestCase
{
    private const G = OnePieceColor::Green;

    private const B = OnePieceColor::Blue;

    private const C = OnePieceCardCategory::Character;

    private const E = OnePieceCardCategory::Event;

    /**
     * `demonstration-luffy-vert-bleu.txt`: copies, category, colours, cost, power — from the tracked corpus.
     *
     * @var array<string, LuffySpec>
     */
    private const LUFFY_DECK = [
        'OP16-023' => [4, self::C, [self::G], 1, 3000], 'OP16-034' => [4, self::C, [self::G], 1, null],
        'OP16-025' => [4, self::C, [self::G], 2, 3000], 'OP16-027' => [4, self::C, [self::G], 2, 2000],
        'OP16-052' => [4, self::C, [self::B], 2, 3000], 'OP16-044' => [4, self::C, [self::B], 2, 2000],
        'OP16-049' => [4, self::C, [self::B], 3, null], 'OP16-026' => [4, self::C, [self::G], 4, 4000],
        'OP16-045' => [4, self::C, [self::B], 4, 6000], 'OP16-046' => [3, self::C, [self::B], 5, 6000],
        'OP16-048' => [3, self::C, [self::B], 5, 6000], 'OP16-032' => [2, self::C, [self::G], 7, 9000],
        'OP16-039' => [4, self::E, [self::G], 1, null], 'OP16-058' => [2, self::E, [self::B], 1, null],
    ];

    private int $nextId = 1000;

    public function test_the_composition_of_the_demonstration_deck_is_counted_by_hand(): void
    {
        $payload = $this->kpi()->composition((new OnePieceDemonstrationDeck())->ace());

        self::assertSame(['by_attribute', 'by_category', 'by_color', 'by_keyword', 'by_type', 'deck_size', 'leader',
            'off_leader_color_copies', 'power_by_cost'], array_keys($payload));
        self::assertSame(50, $payload['deck_size']);
        self::assertSame(
            ['colors' => ['rouge'], 'life' => 5, 'number' => 'OP16-001', 'power' => 5000],
            $payload['leader'],
        );
        self::assertSame(['evenement' => 6, 'lieu' => 2, 'personnage' => 42], $payload['by_category']);
        self::assertSame(['rouge' => 50], $payload['by_color']);
        self::assertSame(0, $payload['off_leader_color_copies']);
        self::assertSame(['distance' => 6, 'frappe' => 8, 'special' => 16, 'tranche' => 12], $payload['by_attribute']);
        self::assertSame([
            'activate_main' => 2, 'blocker' => 4, 'counter' => 4, 'double_attack' => 2, 'ko' => 15, 'main' => 2,
            'on_ko' => 11, 'on_play' => 31, 'opponents_turn' => 4, 'rush' => 8, 'trigger' => 2,
            'when_attacking' => 4, 'your_turn' => 2,
        ], $payload['by_keyword']);
        self::assertSame([
            'Hommes-poissons' => 4, 'Pays de Wano' => 4, 'Quatre Empereurs' => 8, "Royaume d'Alabasta" => 4,
            OnePieceDemonstrationDeck::BBB => 50,
        ], $payload['by_type']);
        self::assertSame([
            '1' => $this->row(8, 2000, 2000.0, 2000, 0),
            '2' => $this->row(4, 1000, 1000.0, 1000, 0),
            '3' => $this->row(8, 5000, 3500.0, 2000, 0),
            '4' => $this->row(8, 5000, 5000.0, 5000, 0),
            '5' => $this->row(7, 6000, 6000.0, 6000, 0),
            '6' => $this->row(3, 6000, 6000.0, 6000, 0),
            '7' => $this->row(2, 8000, 8000.0, 8000, 0),
            '8' => $this->row(2, 10000, 10000.0, 10000, 0),
        ], $payload['power_by_cost']);
    }

    public function test_a_bicoloured_leader_has_two_shares_and_a_card_of_neither_colour_is_counted_apart(): void
    {
        $payload = $this->kpi()->composition((new OnePieceDeckPopulation())->of($this->luffy()));

        self::assertSame(['bleu', 'vert'], $payload['leader']['colors']);
        self::assertSame([4, 'OP16-022', 5000], [$payload['leader']['life'], $payload['leader']['number'],
            $payload['leader']['power']]);
        self::assertSame(['bleu' => 24, 'vert' => 26], $payload['by_color']);
        self::assertSame(0, $payload['off_leader_color_copies']);

        $mixed = $this->luffy([
            'OP99-001' => [2, self::C, [self::G, OnePieceColor::Red], 3, 4000],
            'OP99-002' => [1, self::C, [OnePieceColor::Red], 3, 1000],
        ]);
        $payload = $this->kpi()->composition((new OnePieceDeckPopulation())->of($mixed));

        self::assertSame(53, $payload['deck_size']);
        self::assertSame(['bleu' => 24, 'rouge' => 3, 'vert' => 28], $payload['by_color']);
        self::assertSame(1, $payload['off_leader_color_copies']);
    }

    public function test_characters_without_printed_power_are_counted_apart(): void
    {
        $payload = $this->kpi()->composition((new OnePieceDeckPopulation())->of($this->luffy()));

        self::assertSame([
            '1' => $this->row(8, 3000, 3000.0, 3000, 4),
            '2' => $this->row(16, 3000, 2500.0, 2000, 0),
            '3' => ['copies' => 4, 'max' => null, 'mean' => null, 'min' => null, 'without_power' => 4],
            '4' => $this->row(8, 6000, 5000.0, 4000, 0),
            '5' => $this->row(6, 6000, 6000.0, 6000, 0),
            '7' => $this->row(2, 9000, 9000.0, 9000, 0),
        ], $payload['power_by_cost']);
        self::assertSame(['evenement' => 6, 'personnage' => 44], $payload['by_category']);
    }

    public function test_the_legality_is_the_checklist_and_verdict_of_the_legality_copied_as_they_are(): void
    {
        $deck = (new OnePieceDemonstrationDeck())->deck();
        $payload = $this->kpi()->legality($deck);

        $checks = array_values($this->legality()->checks($deck, $this->sections($deck)));
        $verdict = (new OnePieceDeckVerdict())->of($checks);
        self::assertSame(array_map(static fn (LegalityCheck $c): array => [
            'actual' => $c->actual, 'culprits' => [], 'expected' => $c->expected, 'label' => $c->label,
            'rule' => $c->rule, 'status' => $c->status, 'subject' => $c->subject,
        ], $checks), $payload['checks']);
        self::assertSame(
            ['5.1.2', '5.1.2', '5.1.2.1', '5.1.2.2', '5.1.2.3', '5.1.2', null, '5.1.2.4'],
            array_column($payload['checks'], 'rule'),
        );
        self::assertSame([
            'culprits' => [], 'failing_count' => 0, 'failing_subjects' => [], 'label' => $verdict->label(),
            'open_count' => $verdict->openCount, 'state' => 'to_check',
        ], $payload['verdict']);
    }

    public function test_an_accused_card_is_named_by_its_number_never_by_its_database_id(): void
    {
        $deck = $this->luffy(['OP99-002' => [1, self::C, [OnePieceColor::Red], 3, 1000]]);
        $payload = $this->kpi()->legality($deck);

        $colours = array_values(array_filter($payload['checks'], static fn (array $c): bool => $c['subject']
            === 'deckColours'))[0];
        self::assertSame([LegalityCheck::FAIL, '5.1.2.2', ['OP99-002']], [$colours['status'], $colours['rule'],
            $colours['culprits']]);
        self::assertSame('not_legal', $payload['verdict']['state']);
        self::assertContains('OP99-002', $payload['verdict']['culprits']);
        self::assertSame(['deckSize', 'deckColours'], $payload['verdict']['failing_subjects']);
    }

    public function test_the_payloads_are_sorted_serialisable_and_deterministic(): void
    {
        $demo = new OnePieceDemonstrationDeck();
        $deck = $demo->deck();
        $population = (new OnePieceDeckPopulation())->of($deck);
        $payloads = $this->kpi()->payloads($deck, $population);

        self::assertSame(['composition', 'legality'], array_keys($payloads));
        self::assertSame(['checks', 'verdict'], array_keys($payloads['legality']));
        $json = json_encode($payloads, \JSON_THROW_ON_ERROR);
        self::assertSame($json, json_encode($this->kpi()->payloads($deck, $population), \JSON_THROW_ON_ERROR));
        $other = (new OnePieceDemonstrationDeck())->deck();
        self::assertSame($json, json_encode(
            $this->kpi()->payloads($other, (new OnePieceDeckPopulation())->of($other)),
            \JSON_THROW_ON_ERROR,
        ));
        self::assertIsArray(json_decode($json, true, 512, \JSON_THROW_ON_ERROR));
    }

    /**
     * @return array{copies: int, max: int, mean: float, min: int, without_power: int}
     */
    private function row(int $copies, int $max, float $mean, int $min, int $withoutPower): array
    {
        return ['copies' => $copies, 'max' => $max, 'mean' => $mean, 'min' => $min, 'without_power' => $withoutPower];
    }

    private function kpi(): OnePieceCompositionKpi
    {
        return new OnePieceCompositionKpi(new OnePiecePopulationGroups(), $this->legality(), new OnePieceDeckVerdict());
    }

    private function legality(): OnePieceDeckLegality
    {
        $repository = $this->createStub(CardLegalityRepository::class);
        $repository->method('hasFormat')->willReturn(false);
        $repository->method('bannedCardIds')->willReturn([]);
        $repository->method('restrictedCopies')->willReturn([]);
        $repository->method('forbiddenPairs')->willReturn([]);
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

        return new OnePieceDeckLegality(
            new OnePieceConstructionChecks(new OnePieceCopyLimit($overrides)),
            new OnePieceFormatCheck(new CardLegalityResolver($repository), $printings),
            new OnePieceOverrideChecks($overrides),
        );
    }

    /**
     * @return array<string, DeckCard[]>
     */
    private function sections(Deck $deck): array
    {
        $sections = [];
        foreach ($deck->getDeckCards() as $line) {
            $sections[(string) $line->getSection()][] = $line;
        }

        return $sections;
    }

    /**
     * The Luffy list, `$extra` added — the Leader OP16-022, green and blue, Life 4, power 5000.
     *
     * @param array<string, LuffySpec> $extra
     */
    private function luffy(array $extra = []): Deck
    {
        $deck = (new Deck())->setName('Luffy')->setGame((new Game())->setName('One Piece')->setSlug('one_piece'));
        $leader = $this->printing('OP16-022', OnePieceCardCategory::Leader, [self::G, self::B])->setLife(4)
            ->setPower(5000);
        $deck->addDeckCard((new DeckCard())->setCard($leader)->setQuantity(1)->setSection('leader'));
        foreach ([...self::LUFFY_DECK, ...$extra] as $number => [$copies, $category, $colours, $cost, $power]) {
            $card = $this->printing($number, $category, $colours)->setCost($cost)->setPower($power);
            $deck->addDeckCard((new DeckCard())->setCard($card)->setQuantity($copies)->setSection('main'));
        }

        return $deck;
    }

    /**
     * @param list<OnePieceColor> $colours
     */
    private function printing(string $number, OnePieceCardCategory $category, array $colours): CardOnePiece
    {
        $card = (new CardOnePiece())->setCardNumber($number)->setCategory($category)->setColors($colours);
        $card->setName('Carte ' . $number)->setOriginId($number);
        (new \ReflectionProperty(Card::class, 'id'))->setValue($card, $this->nextId++);

        return $card;
    }
}
