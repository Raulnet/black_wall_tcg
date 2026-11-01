<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckImport;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckCardResolver;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundGgConversionReport;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundGgDeckListConverter;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Task-236 T2 — the converter, held by its round trip: the output parses, every line resolves by
 * NAME to the card its CODE named, and the counts are 1/1/39/3/12 (+ sideboard).
 *
 * Against the real corpus, like `RiftboundImportReviewTest`: what matters is that a code is
 * resolved against the cards a `make db` imports. Cards the corpus does not have (a second name
 * under one code, a typeless card under a numeric code) are inserted inside a rolled-back
 * transaction, the form of `RiftboundDeckPrintingTest`.
 */
final class RiftboundGgDeckListConverterTest extends KernelTestCase
{
    private RiftboundGgDeckListConverter $converter;

    private EntityManagerInterface $entityManager;

    private Game $game;

    protected function setUp(): void
    {
        self::bootKernel();

        $game = $this->service(GameRepository::class)->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound corpus in the database — run `make db-test` first.');
        }

        $this->game = $game;
        $this->converter = $this->service(RiftboundGgDeckListConverter::class);
        $this->entityManager = $this->service(EntityManagerInterface::class);
        $this->entityManager->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->entityManager->rollback();
        parent::tearDown();
    }

    public function test_viktor_converts_end_to_end_and_round_trips(): void
    {
        $report = $this->converter->convert($this->game, RiftboundGgDeckListReaderTest::VIKTOR);

        self::assertSame([], $report->refusals);
        self::assertSame(
            ['legend' => 1, 'champion' => 1, 'main' => 39, 'battlefield' => 3, 'rune' => 12, 'sideboard' => 8],
            $this->sorted($report->counts),
        );
        self::assertStringStartsWith("Legend:\n1 Viktor, Herald of the Arcane\n\nChampion:\n1 Viktor, Leader\n\nMainDeck:\n", $report->text);
        $this->assertRoundTrip($report, RiftboundGgDeckListReaderTest::VIKTOR);
        self::assertSame(
            ['OGN-089' => 'ven-r03', 'OGN-214' => 'ven-r06'],
            array_column($report->notes, 'printing', 'code'),
            'An Origins rune code resolves to the Vendetta printing by name (#une-impression-par-nom): a note.',
        );
    }

    public function test_annie_converts_without_a_sideboard_and_drops_the_starter_suffix(): void
    {
        $report = $this->converter->convert($this->game, RiftboundGgDeckListReaderTest::ANNIE);

        self::assertSame([], $report->refusals);
        self::assertSame(
            ['legend' => 1, 'champion' => 1, 'main' => 39, 'battlefield' => 3, 'rune' => 12],
            $this->sorted($report->counts),
        );
        self::assertStringStartsWith("Legend:\n1 Annie, Dark Child\n\nChampion:\n1 Annie, Stubborn\n", $report->text);
        self::assertStringNotContainsString('Sideboard:', $report->text);
        $this->assertRoundTrip($report, RiftboundGgDeckListReaderTest::ANNIE);
    }

    public function test_an_unknown_code_is_refused_with_its_line_and_nothing_is_rendered(): void
    {
        $report = $this->converter->convert($this->game, RiftboundGgDeckListReaderTest::VIKTOR . "\n1 Nowhere (ZZZ-999)\n");

        self::assertSame([['line' => 35, 'reason' => 'Code "ZZZ-999" ("Nowhere") matches no imported card']], $report->refusals);
        self::assertSame('', $report->text);
    }

    public function test_a_token_code_is_refused_by_the_reader_and_a_typeless_card_by_the_converter(): void
    {
        $token = $this->converter->convert($this->game, "1 Buff (UNL-T04)\n");
        self::assertStringContainsString('Malformed riftbound.gg line "1 Buff (UNL-T04)"', $token->refusals[0]['reason']);

        $this->insert('Typeless Probe', 'ZZZ-001/001');
        $report = $this->converter->convert($this->game, RiftboundGgDeckListReaderTest::VIKTOR . "\n1 Typeless Probe (ZZZ-001)\n");
        self::assertSame([['line' => 35, 'reason' => '"Typeless Probe" (ZZZ-001) is not a card a deck is built from']], $report->refusals);
    }

    public function test_two_names_under_one_code_are_a_refusal_never_a_pick(): void
    {
        $this->insert('Impostor', 'OGN-265/999');
        $report = $this->converter->convert($this->game, RiftboundGgDeckListReaderTest::VIKTOR);

        self::assertSame(1, $report->refusals[0]['line']);
        self::assertStringContainsString('Code "OGN-265" is printed on 2 different cards', $report->refusals[0]['reason']);
    }

    public function test_zero_champion_candidates_is_a_named_refusal(): void
    {
        $list = str_replace("1 Viktor - Leader (OGN-246)\n", '', RiftboundGgDeckListReaderTest::VIKTOR);
        $report = $this->converter->convert($this->game, $list);

        self::assertSame([[
            'line' => null,
            'reason' => 'Exactly one champion unit tagged like the Legend must be the Chosen Champion, 0 found',
        ]], $report->refusals);
    }

    public function test_two_champion_candidates_are_refused_until_the_caller_names_one(): void
    {
        $list = RiftboundGgDeckListReaderTest::VIKTOR . "\n";
        $list = str_replace('Side Board:', "1 Viktor - Innovator (OGN-117a)\n\nSide Board:", $list);

        $refused = $this->converter->convert($this->game, $list);
        self::assertSame(
            'Exactly one champion unit tagged like the Legend must be the Chosen Champion, 2 found: Viktor, Leader, Viktor, Innovator',
            $refused->refusals[0]['reason'] ?? null,
        );

        $named = $this->converter->convert($this->game, $list, 'Viktor, Innovator');
        self::assertSame([], $named->refusals);
        self::assertStringContainsString("Champion:\n1 Viktor, Innovator\n", $named->text);
        self::assertStringContainsString("\n1 Viktor, Leader\n", $named->text);
        self::assertSame(
            [['line' => 27, 'code' => 'OGN-117a', 'name' => 'Viktor, Innovator', 'printing' => 'ogn-117-298']],
            array_values(array_filter($named->notes, static fn (array $note): bool => $note['code'] === 'OGN-117a')),
            'The variant art is the same card under another printing: a note, the import keeps the name\'s.',
        );
    }

    public function test_a_sideboard_without_a_main_deck_has_no_legend_and_is_refused(): void
    {
        $report = $this->converter->convert($this->game, "Side Board:\n1 Eclipse (UNL-063)\n");

        self::assertSame([['line' => null, 'reason' => 'A deck holds exactly one Legend, the list has 0']], $report->refusals);
        self::assertSame(['sideboard' => 1], $report->counts);
    }

    private function assertRoundTrip(RiftboundGgConversionReport $report, string $source): void
    {
        $resolver = $this->service(RiftboundDeckCardResolver::class);
        $resolver->prime($this->game);
        $expected = [];
        foreach (explode("\n", $source) as $line) {
            if (preg_match('/\(([A-Z]+-\d+[a-z]?\*?)\)$/', $line, $matches) === 1) {
                $expected[] = (string) $resolver->resolveByCode($matches[1])?->getName();
            }
        }

        $names = [];
        foreach ((new RiftboundDeckListParser())->parse($report->text) as $line) {
            $names[] = (string) $resolver->resolve($line['name'])?->getName();
        }

        self::assertNotContains('', $names, 'every converted line resolves by name');
        self::assertEqualsCanonicalizing(array_values(array_unique($expected)), array_values(array_unique($names)));
    }

    /**
     * @param array<string, int> $counts
     * @return array<string, int>
     */
    private function sorted(array $counts): array
    {
        $ordered = [];
        foreach (['legend', 'champion', 'main', 'battlefield', 'rune', 'sideboard'] as $section) {
            if (isset($counts[$section])) {
                $ordered[$section] = $counts[$section];
            }
        }

        return $ordered;
    }

    private function insert(string $name, string $publicCode): void
    {
        $cardSet = $this->entityManager->getRepository(CardSet::class)->findOneBy(['originId' => 'ZZZ', 'game' => $this->game])
            ?? (new CardSet())->setName('ZZZ')->setOriginId('ZZZ')->setGame($this->game);
        $this->entityManager->persist($cardSet);
        $this->entityManager->persist((new CardRiftbound())
            ->setPublicCode($publicCode)
            ->setRarity('common')
            ->setName($name)
            ->setOriginId(strtolower(str_replace('/', '-', $publicCode)) . '-probe')
            ->setGame($this->game)
            ->setCardSet($cardSet));
        $this->entityManager->flush();
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function service(string $class): object
    {
        $service = static::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
