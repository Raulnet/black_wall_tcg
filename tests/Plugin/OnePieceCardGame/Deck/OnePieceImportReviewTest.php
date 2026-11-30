<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceDeckMutationRefusal;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceDeckMutationRefused;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceDeckMutator;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceImportReview;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckCardResolver;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `OnePieceImportReview` on the test database (one-piece E2/3.6): every diagnostic at its line or element, a clean
 * list, a list without a name, the four real lists of onepiecetopdecks, nothing written by a review, and the
 * application of a reviewed list through the mutator, all or nothing.
 *
 * The game holds, as base printings, every number of the four real lists that the tracked corpus serves (name and
 * category from `Cards/cards.normalized.json`) but the {@see self::WITHHELD} ones, plus one parallel printing —
 * inside a transaction rolled back.
 */
final class OnePieceImportReviewTest extends KernelTestCase
{
    private mixed $cards = null;

    private const PLUGIN = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame';
    private const FIXTURES = __DIR__ . '/../Fixtures/decks';
    private const KOALA = 'koala_hand_cream_11_10_2026.txt';

    /**
     * The six numbers of the real lists the tracked corpus lacked until the English supplement (E1/2.1.6) — WITHHELD
     * from this game since, so that an unknown card is still reviewed on a real list.
     */
    private const WITHHELD = ['OP01-094', 'OP06-115', 'OP07-076', 'OP07-096', 'OP08-074', 'ST04-017'];

    private EntityManagerInterface $entityManager;

    private OnePieceImportReview $review;

    private Game $game;

    private User $user;

    /** @var array<string, CardOnePiece> printing id => row */
    private array $printings = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();
        $resolver = new OnePieceDeckCardResolver($entityManager);
        $this->review = new OnePieceImportReview($resolver, new OnePieceDeckMutator($resolver));

        $this->game = (new Game())->setName('One Piece Card Game (test)')->setSlug('one_piece_import_review_test');
        $set = (new CardSet())->setOriginId('622117')->setName('OP-17 (test)')->setGame($this->game);
        $this->entityManager->persist($this->game);
        $this->entityManager->persist($set);
        foreach ($this->corpusCards() as $number => [$name, $category]) {
            $this->card($set, $number, $number, $name, $category);
        }
        $this->card($set, 'OP17-084_p1', 'OP17-084', 'Parallel', OnePieceCardCategory::Character);
        $this->user = $this->user('owner');
        $this->entityManager->flush();
    }

    protected function tearDown(): void
    {
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_the_koala_list_is_applicable(): void
    {
        $result = $this->review->review($this->game, $this->fixture(self::KOALA))->toArray();

        self::assertTrue($result['ok']);
        self::assertSame('json_array', $result['form']);
        self::assertSame('koala_hand_cream_11_10_2026', $result['name']);
        self::assertSame([], $result['diagnostics']);
        self::assertSame('OP12-081', $result['preview']['leader']['card_number'] ?? null);
        self::assertSame(51, $result['preview']['copies']);
        self::assertSame(50, $result['preview']['main_copies']);
        self::assertSame(\count($result['preview']['lines']), $result['preview']['numbers']);
        self::assertSame(
            ['card_number' => 'OP17-084', 'name' => $this->corpusCards()['OP17-084'][0], 'quantity' => 3,
                'section' => 'main', 'position' => 3],
            $result['preview']['lines'][1],
        );
    }

    /**
     * @return array<string, array{string, array<int, string>}>
     */
    public static function unknownLists(): array
    {
        return [
            'black_teach' => ['black_teach_sabotee_yp_11_08_2026.txt', [42 => 'OP07-096']],
            'purple_kaido' => ['purple_kaido_shimomon_11_12_2026.txt', [
                11 => 'OP08-074', 38 => 'OP01-094', 46 => 'OP07-076', 50 => 'ST04-017',
            ]],
            'robin' => ['robin_dalen_11_12_2026.txt', [48 => 'OP06-115']],
        ];
    }

    /**
     * @param array<int, string> $absent position => number
     */
    #[DataProvider('unknownLists')]
    public function test_a_real_list_naming_an_absent_card_is_not_applicable(string $file, array $absent): void
    {
        $result = $this->review->review($this->game, $this->fixture($file))->toArray();

        self::assertFalse($result['ok']);
        $expected = [];
        foreach ($absent as $position => $number) {
            $expected[] = ['position' => $position, 'locus' => 'element ' . $position, 'kind' => 'unknown_card',
                'blocking' => true, 'text' => $number,
                'message' => sprintf('element %d — %s is not in the card list', $position, $number)];
        }
        self::assertSame($expected, $result['diagnostics']);
        self::assertSame($this->resolvedCopies($file, $absent), $result['preview']['copies'], 'Resolved lines only.');
    }

    public function test_each_diagnostic_of_a_line_list_has_its_line(): void
    {
        $text = "# Essai\n1xOP12-081\n4xOP17-084\nnot a card\n0xOP17-086\n2xOP16-001_p1\n// comment\n1 OP17-084\n"
            . "4xOP07-096\n";

        $result = $this->review->review($this->game, $text)->toArray();

        self::assertFalse($result['ok']);
        self::assertSame('Essai', $result['name']);
        self::assertSame([
            [4, 'unreadable', true, 'line 4 — not a card is not a card line: write 4xOP16-001 or 4 OP16-001'],
            [5, 'non_positive_quantity', true, 'line 5 — 0xOP17-086 has a quantity below 1: a card line needs at '
                . 'least one copy'],
            [6, 'printing_id', true, 'line 6 — OP16-001_p1 names a printing, not a card'],
            [8, 'merged', false, 'line 8 — OP17-084 is listed again: its quantity is added to line 3'],
            [9, 'unknown_card', true, 'line 9 — OP07-096 is not in the card list'],
        ], $this->summary($result['diagnostics']));
        self::assertSame(5, $result['preview']['main_copies'], 'The merged line is summed.');
    }

    public function test_a_line_list_without_a_name_is_read_with_its_own_line_numbers(): void
    {
        $result = $this->review->review($this->game, "1xOP12-081\n4xOP17-084\n4 OP17-084_p2\n")->toArray();

        self::assertNull($result['name']);
        self::assertSame(
            [[3, 'printing_id', true, 'line 3 — OP17-084_p2 names a printing, not a card']],
            $this->summary($result['diagnostics']),
        );
        self::assertSame([1, 2], array_column($result['preview']['lines'], 'position'));

        $clean = $this->review->review($this->game, "\n1xOP12-081\n4xOP17-084\n")->toArray();
        self::assertTrue($clean['ok']);
        self::assertSame(5, $clean['preview']['copies']);
    }

    public function test_several_leaders_are_not_applicable_and_no_leader_is(): void
    {
        $two = $this->review->review($this->game, "1xOP12-081\n1xOP17-058\n4xOP17-084\n")->toArray();
        self::assertFalse($two['ok']);
        self::assertSame(['several_leaders', 'several_leaders'], array_column($two['diagnostics'], 'kind'));
        self::assertSame(
            'line 1 — OP12-081 is one of 2 Leader cards in the list: a deck has exactly one Leader (5.1.2)',
            $two['diagnostics'][0]['message'],
        );

        $twice = $this->review->review($this->game, "2xOP12-081\n")->toArray();
        self::assertSame(['several_leaders'], array_column($twice['diagnostics'], 'kind'));

        $none = $this->review->review($this->game, "4xOP17-084\n")->toArray();
        self::assertTrue($none['ok']);
        self::assertNull($none['preview']['leader']);
    }

    public function test_an_empty_or_unreadable_list_is_not_applicable(): void
    {
        foreach (['' => 'empty_list', "# Nom\n// rien\n" => 'empty_list', '["Nom"]' => 'empty_list',
            '[not json' => 'unreadable_list', '["OP12-081","OP17-084"]' => 'unreadable_list'] as $text => $kind) {
            $result = $this->review->review($this->game, (string) $text)->toArray();
            self::assertFalse($result['ok'], (string) $text);
            self::assertSame([$kind], array_column($result['diagnostics'], 'kind'), (string) $text);
            self::assertNull($result['diagnostics'][0]['locus']);
        }
    }

    public function test_a_review_writes_nothing(): void
    {
        $deck = $this->deck(['OP17-086' => 2]);
        $this->entityManager->flush();

        $this->review->review($this->game, $this->fixture(self::KOALA));
        $this->review->review($this->game, $this->fixture('robin_dalen_11_12_2026.txt'));

        $unitOfWork = $this->entityManager->getUnitOfWork();
        $unitOfWork->computeChangeSets();
        self::assertSame([], $unitOfWork->getScheduledEntityInsertions());
        self::assertSame([], $unitOfWork->getScheduledEntityUpdates());
        self::assertSame([], $unitOfWork->getScheduledEntityDeletions());
        self::assertSame(['OP17-086|main' => 2], $this->composition($deck));
    }

    public function test_applying_replaces_the_composition_and_keeps_the_name(): void
    {
        $deck = $this->deck(['OP17-058' => 1], OnePieceDeckSection::Leader);
        $this->add($deck, ['OP17-084' => 1, 'OP17-084_p1' => 1, 'OP09-089' => 3]);
        $this->entityManager->flush();
        $kept = $this->lineOf($deck, 'OP17-084');

        $result = $this->review->apply($deck, $this->user, $this->fixture(self::KOALA));
        $this->entityManager->flush();

        self::assertTrue($result->isApplicable());
        self::assertSame('En construction', $deck->getName(), 'The name of the list is not applied.');
        self::assertSame(1, $this->composition($deck)['OP12-081|leader'] ?? null);
        self::assertArrayNotHasKey('OP17-058|leader', $this->composition($deck));
        self::assertArrayNotHasKey('OP09-089|main', $this->composition($deck));
        self::assertSame(50, array_sum($this->composition($deck)) - 1);
        self::assertSame(1, $this->composition($deck)['OP17-084_p1|main'] ?? null, 'A parallel counts in the total.');
        self::assertSame(2, $this->composition($deck)['OP17-084|main'] ?? null);
        self::assertSame($kept, $this->lineOf($deck, 'OP17-084'), 'A kept row keeps its id.');
    }

    public function test_a_leader_misfiled_in_main_is_refused_before_anything_moves(): void
    {
        $deck = $this->deck(['OP17-086' => 2, 'OP09-081' => 1]);

        try {
            $this->review->apply($deck, $this->user, $this->fixture(self::KOALA));
            self::fail('Expected a refusal.');
        } catch (OnePieceDeckMutationRefused $refused) {
            self::assertSame(OnePieceDeckMutationRefusal::LeaderByQuantity, $refused->reason);
        }
        self::assertSame(['OP09-081|main' => 1, 'OP17-086|main' => 2], $this->composition($deck));
        self::assertSame(1, $deck->getRevision());
    }

    public function test_applying_a_list_without_a_leader_removes_the_leader(): void
    {
        $deck = $this->deck(['OP12-081' => 1], OnePieceDeckSection::Leader);

        $this->review->apply($deck, $this->user, "4xOP17-084\n");

        self::assertSame(['OP17-084|main' => 4], $this->composition($deck));
    }

    public function test_applying_a_list_that_is_not_applicable_writes_nothing(): void
    {
        $deck = $this->deck(['OP17-086' => 2]);

        $result = $this->review->apply($deck, $this->user, $this->fixture('robin_dalen_11_12_2026.txt'));

        self::assertFalse($result->isApplicable());
        self::assertSame(['OP17-086|main' => 2], $this->composition($deck));
        self::assertSame(1, $deck->getRevision());
    }

    public function test_applying_to_an_imported_or_foreign_deck_is_refused_and_moves_nothing(): void
    {
        $imported = $this->deck(['OP17-086' => 2])->setImported(true);
        $foreign = $this->deck(['OP17-086' => 2])->setOwner($this->user('other'));

        $cases = [
            [$imported, OnePieceDeckMutationRefusal::ImportedDeck],
            [$foreign, OnePieceDeckMutationRefusal::NotYours],
        ];
        foreach ($cases as [$deck, $reason]) {
            try {
                $this->review->apply($deck, $this->user, $this->fixture(self::KOALA));
                self::fail('Expected a refusal.');
            } catch (OnePieceDeckMutationRefused $refused) {
                self::assertSame($reason, $refused->reason);
            }
            self::assertSame(['OP17-086|main' => 2], $this->composition($deck));
            self::assertSame(1, $deck->getRevision());
        }
    }

    /**
     * @param array<int, string> $absent
     */
    private function resolvedCopies(string $file, array $absent): int
    {
        /** @var list<string> $elements */
        $elements = json_decode($this->fixture($file), true, flags: \JSON_THROW_ON_ERROR);

        return \count(array_diff(\array_slice($elements, 1), $absent));
    }

    /**
     * @param list<array{position: int|null, kind: string, blocking: bool, message: string}> $diagnostics
     *
     * @return list<array{int|null, string, bool, string}>
     */
    private function summary(array $diagnostics): array
    {
        return array_map(
            static fn (array $d): array => [$d['position'], $d['kind'], $d['blocking'], $d['message']],
            $diagnostics,
        );
    }

    private function fixture(string $file): string
    {
        return (string) file_get_contents(self::FIXTURES . '/' . $file);
    }

    /**
     * @return array<string, array{string, OnePieceCardCategory}> number => [name, category], for the numbers the
     *                                                             four real lists name and the corpus serves
     */
    private function corpusCards(): array
    {
        if (null !== $this->cards) {
            return $this->cards;
        }
        $wanted = [];
        foreach (glob(self::FIXTURES . '/*.txt') ?: [] as $file) {
            /** @var list<string> $elements */
            $elements = json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR);
            $wanted += array_flip(\array_slice($elements, 1));
        }
        /** @var array{cards: list<array{number: string, name: string, category: string}>} $corpus */
        $corpus = json_decode(
            (string) file_get_contents(self::PLUGIN . '/Cards/cards.normalized.json'),
            true,
            flags: \JSON_THROW_ON_ERROR,
        );
        $this->cards = [];
        foreach ($corpus['cards'] as $card) {
            if (isset($wanted[$card['number']]) && !\in_array($card['number'], self::WITHHELD, true)) {
                $this->cards[$card['number']] = [$card['name'], OnePieceCardCategory::from($card['category'])];
            }
        }

        return $this->cards;
    }

    private function card(CardSet $set, string $printing, string $number, string $name, OnePieceCardCategory $cat): void
    {
        $card = (new CardOnePiece())->setCardNumber($number)->setCategory($cat);
        $card->setName($name)->setOriginId($printing)->setGame($this->game)->setCardSet($set);
        $this->entityManager->persist($card);
        $this->printings[$printing] = $card;
    }

    /**
     * @param array<string, int> $lines printing id => quantity
     */
    private function deck(array $lines, OnePieceDeckSection $section = OnePieceDeckSection::Main): Deck
    {
        $deck = (new Deck())->setName('En construction')->setGame($this->game)->setOwner($this->user);
        $this->add($deck, $lines, $section);
        $this->entityManager->persist($deck);

        return $deck;
    }

    /**
     * @param array<string, int> $lines printing id => quantity
     */
    private function add(Deck $deck, array $lines, OnePieceDeckSection $section = OnePieceDeckSection::Main): void
    {
        foreach ($lines as $printing => $quantity) {
            $deck->addDeckCard((new DeckCard())
                ->setCard($this->printings[$printing])
                ->setSection($section->value)
                ->setQuantity($quantity));
        }
    }

    private function user(string $name): User
    {
        $user = (new User())
            ->setEmail(sprintf('review-%s-%d@example.test', $name, random_int(1, 999999999)))
            ->setUsername(sprintf('review-%s-%d', $name, random_int(1, 999999999)))
            ->setPassword('x');
        $this->entityManager->persist($user);

        return $user;
    }

    private function lineOf(Deck $deck, string $printing): ?DeckCard
    {
        foreach ($deck->getDeckCards() as $line) {
            if ($line->getCard()?->getOriginId() === $printing) {
                return $line;
            }
        }

        return null;
    }

    /**
     * @return array<string, int> printing id|section => quantity, sorted
     */
    private function composition(Deck $deck): array
    {
        $composition = [];
        foreach ($deck->getDeckCards() as $line) {
            $composition[$line->getCard()?->getOriginId() . '|' . $line->getSection()] = $line->getQuantity();
        }
        ksort($composition);

        return $composition;
    }
}
