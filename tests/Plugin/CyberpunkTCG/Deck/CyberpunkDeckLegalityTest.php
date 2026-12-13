<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck;

use App\Core\Card\Entity\CardLegality;
use App\Core\Card\Legality\CardLegalityStatus;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Deck\Service\DeckLegalityService;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkCopyLimit;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkConstructionChecks;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkFormatCheck;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkRamCheck;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckCardResolver;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImporter;
use App\Repository\DeckCardRepository;
use App\Repository\DeckRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `CyberpunkDeckLegality` on the test database (cyberpunk E4/3.1): the reference deck green on every line, and one red
 * deck per line, each built from the default printings of the corpus `make db-test` loads. The decks are built in
 * memory — `DeckCard` rows never persisted — except the reference deck, imported in a transaction rolled back and read
 * back as `/decks` reads it (`DeckCardRepository::findByDeckGroupedBySection`).
 */
final class CyberpunkDeckLegalityTest extends KernelTestCase
{
    /** The reference deck's last line, followed by a sideboard of the one card `standard` says not legal. */
    private const string REBECCA_SIDEBOARD = "2 Memory Relapse\n\n// Sideboard (1)\n1 Rebecca: Having a Moment\n";

    private EntityManagerInterface $entityManager;

    private CyberpunkDeckLegality $legality;

    private Game $game;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $legality = static::getContainer()->get(CyberpunkDeckLegality::class);
        \assert($legality instanceof CyberpunkDeckLegality);
        $this->legality = $legality;
    }

    protected function tearDown(): void
    {
        if (isset($this->entityManager) && $this->entityManager->getConnection()->isTransactionActive()) {
            $this->entityManager->getConnection()->rollBack();
        }
        parent::tearDown();
    }

    public function testTheCoreResolvesThisPluginForTheCyberpunkGame(): void
    {
        $service = static::getContainer()->get(DeckLegalityService::class);
        \assert($service instanceof DeckLegalityService);

        self::assertInstanceOf(CyberpunkDeckLegality::class, $service->provider($this->game));
    }

    public function testTheReferenceDeckImportedAndReadBackIsGreenOnEveryLine(): void
    {
        $this->entityManager->getConnection()->beginTransaction();
        /** @var DeckRepository $decks */
        $decks = $this->entityManager->getRepository(Deck::class);
        $resolver = new CyberpunkDeckCardResolver($this->entityManager);
        $importer = new CyberpunkDeckImporter($this->entityManager, $decks, $resolver);
        $list = (new CyberpunkDeckListParser())->parse((new TrackedCorpus())->referenceDeck());
        $deck = $importer->import($list, $this->game)->deck;
        self::assertInstanceOf(Deck::class, $deck);
        $this->entityManager->flush();
        $repository = static::getContainer()->get(DeckCardRepository::class);
        \assert($repository instanceof DeckCardRepository);

        $checks = $this->legality->checks($deck, $repository->findByDeckGroupedBySection($deck));

        self::assertSame([
            ['legends', 'pass', '7.3', 3, 3],
            ['legendNames', 'pass', '7.3.1', 0, 0],
            ['mainSize', 'pass', '7.3.2', 40, '40-50'],
            ['mainLegends', 'pass', '7.3', 0, 0],
            ['copies', 'pass', '7.3.3', 0, 0],
            ['ramLimits', 'pass', '7.3.4', 0, 0],
            ['formatLegality', 'pass', '7.3.6', 0, 0],
        ], $this->summary($checks));
        self::assertSame(
            'RAM Limits: Red 0, Green 4, Blue 0, Yellow 2 — no main deck card over them',
            $checks[5]->label,
        );
        self::assertSame(
            'Format standard (corpus source and hand-curated list): no card not legal',
            $checks[6]->label,
        );
        foreach ($checks as $check) {
            self::assertSame([], $check->cardIds, $check->subject);
        }
    }

    public function testEveryRuleCitedIsReadInTheRulebook(): void
    {
        $corpus = new TrackedCorpus();
        $deck = (string) $corpus->rule(CyberpunkConstructionChecks::RULE_DECK);
        self::assertStringContainsString('3 Legend cards', $deck);
        self::assertStringContainsString('40-50 non-Legend cards', $deck);
        self::assertStringContainsString(
            'no fewer than 40 and no more than 50',
            (string) $corpus->rule(CyberpunkConstructionChecks::RULE_MAIN_SIZE),
        );
        self::assertStringContainsString('same name', (string) $corpus->rule(CyberpunkCopyLimit::RULE_LEGEND_NAMES));
        self::assertStringContainsString('three (3) copies', (string) $corpus->rule(CyberpunkCopyLimit::RULE_COPIES));
        self::assertStringContainsString('within its RAM Limits', (string) $corpus->rule(CyberpunkRamCheck::RULE));
        self::assertStringContainsString('legal according to', (string) $corpus->rule(CyberpunkFormatCheck::RULE));
        self::assertStringContainsString('side deck', (string) $corpus->rule('1.7.1'));
    }

    /**
     * One red deck per line: the reference deck with one change, and the line it must turn red.
     *
     * @return iterable<string, array{0: list<array{string, string}>, 1: string, 2: int, 3?: list<string>}>
     */
    public static function redDecks(): iterable
    {
        $goro = "1 Goro Takemura: Hands Unclean\n";
        yield '7.3 four Legends' => [
            [["1 Padre: Man of the Cross\n", "1 Padre: Man of the Cross\n".$goro]],
            'legends',
            0,
        ];
        yield '7.3 a Unit under Legends' => [
            [["1 Padre: Man of the Cross\n", "1 Padre: Man of the Cross\n1 Corpo Security\n"]],
            'legends',
            1,
        ];
        yield '7.3.1 two Goro Takemura' => [
            [
                ["1 Hanako Arasaka: Daughter of the Emperor\n", $goro],
                ["1 Padre: Man of the Cross\n", "1 Goro Takemura: Vengeful Bodyguard\n"],
            ],
            'legendNames',
            2,
        ];
        yield '7.3.2 thirty-nine cards' => [[["3 Corpo Security\n", "2 Corpo Security\n"]], 'mainSize', 0];
        yield '7.3 a Legend in the main deck' => [
            [["3 Corpo Security\n", "3 Corpo Security\n".$goro]],
            'mainLegends',
            1,
        ];
        yield '7.3.3 four copies' => [[["3 Corpo Security\n", "4 Corpo Security\n"]], 'copies', 1];
        yield '7.3.4 a Red card over a Red limit of 0' => [
            [["3 Corpo Security\n", "2 Corpo Security\n1 Mantis Blades\n"]],
            'ramLimits',
            1,
        ];
        yield '7.3.4 a card without RAM in the main deck (ADR 0571)' => [
            [["3 Corpo Security\n", "2 Corpo Security\n1 Guts: Rebecca's Carnage\n"]],
            'ramLimits',
            1,
        ];
        yield '7.3.4 a Legend without RAM (ADR 0571)' => [
            // Padre's Green 2 leaves with him: MaxTac Squadron and Sandevistan (Green 3) go over a Green limit of 2.
            [["1 Padre: Man of the Cross\n", "1 David Martinez: Built Different\n"]],
            'ramLimits',
            3,
        ];
        yield '1.7.1 eight cards in the sideboard (ADR 0570)' => [
            [["2 Memory Relapse\n", "2 Memory Relapse\n\n// Sideboard (8)\n3 6th Street Recruits\n3 Adrenaline Converter\n2 All is Lost\n"]],
            'sideboard',
            0,
        ];
        // Rebecca prints no RAM either: the 7.3.4 line accuses her too (ADR 0571).
        yield '7.3.6 Rebecca is not legal in standard, even in the sideboard' => [
            [["2 Memory Relapse\n", self::REBECCA_SIDEBOARD]],
            'formatLegality',
            1,
            ['ramLimits'],
        ];
    }

    /**
     * @param list<array{string, string}> $changes
     * @param list<string>                $alsoRed the lines the same change turns red before this one
     */
    #[DataProvider('redDecks')]
    public function testOneRedDeckPerLine(array $changes, string $subject, int $accused, array $alsoRed = []): void
    {
        $text = (new TrackedCorpus())->referenceDeck();
        foreach ($changes as [$from, $to]) {
            self::assertStringContainsString($from, $text);
            $text = str_replace($from, $to, $text);
        }

        $checks = $this->checks($text);

        $red = array_values(array_filter(
            $checks,
            static fn (LegalityCheck $c): bool => LegalityCheck::FAIL === $c->status,
        ));
        self::assertSame(
            [...$alsoRed, $subject],
            array_map(static fn (LegalityCheck $c): string => $c->subject, $red),
            $text,
        );
        $line = $this->bySubject($checks, $subject);
        self::assertCount($accused, $line->cardIds);
        self::assertNotNull($line->rule);
    }

    public function testTheRamLineNamesTheCardOverItsLimit(): void
    {
        $text = (new TrackedCorpus())->referenceDeck();
        $checks = $this->checks(str_replace("3 Corpo Security\n", "2 Corpo Security\n1 Mantis Blades\n", $text));

        self::assertSame(
            'RAM Limits: Red 0, Green 4, Blue 0, Yellow 2 — over: Mantis Blades (Red 1 > 0)',
            $this->bySubject($checks, 'ramLimits')->label,
        );
    }

    public function testAnotherFormatIsReadFromTheSourceAndAnUnknownOneStaysOpen(): void
    {
        $rebecca = str_replace("2 Memory Relapse\n", self::REBECCA_SIDEBOARD, (new TrackedCorpus())->referenceDeck());

        self::assertSame(LegalityCheck::FAIL, $this->bySubject($this->checks($rebecca), 'formatLegality')->status);
        $sealed = $this->bySubject($this->checks($rebecca, 'sealed'), 'formatLegality');
        self::assertSame(LegalityCheck::PASS, $sealed->status);
        $unknown = $this->bySubject($this->checks($rebecca, 'vintage'), 'formatLegality');
        self::assertSame(LegalityCheck::OPEN, $unknown->status);
        self::assertSame(
            'Format vintage (corpus source and hand-curated list): '
            .'44 card(s) whose legality in this format the source does not state',
            $unknown->label,
        );
    }

    public function testASideboardOfSevenCardsIsGreenAndItsCopiesCountWithTheMainDeck(): void
    {
        $text = (new TrackedCorpus())->referenceDeck()
            ."\n// Sideboard (7)\n1 Riot Shield\n3 6th Street Recruits\n3 Overwatch: Panam's Gift\n";

        $checks = $this->checks($text);

        $sideboard = $this->bySubject($checks, 'sideboard');
        self::assertSame(LegalityCheck::PASS, $sideboard->status);
        self::assertSame('1.7.1', $sideboard->rule);
        self::assertSame(7, $sideboard->actual);
        self::assertSame('0-7', $sideboard->expected);
        self::assertSame('Sideboard: 7 card(s) (0-7, ADR 0570)', $sideboard->label);
        // the sideboard counts with the main deck for 7.3.3 (ADR 0569): Riot Shield ×4
        self::assertSame(LegalityCheck::FAIL, $this->bySubject($checks, 'copies')->status);
        self::assertSame(LegalityCheck::PASS, $this->bySubject($checks, 'mainSize')->status);
    }

    public function testACardWithoutRamIsRefusedWithItsOwnReasonInAnySection(): void
    {
        $text = (new TrackedCorpus())->referenceDeck()."\n// Sideboard (1)\n1 Guts: Rebecca's Carnage\n";

        $ram = $this->bySubject($this->checks($text), 'ramLimits');

        self::assertSame(LegalityCheck::FAIL, $ram->status);
        self::assertSame([(int) $this->card("Guts: Rebecca's Carnage")->getId()], $ram->cardIds);
        self::assertSame(
            'RAM Limits: Red 0, Green 4, Blue 0, Yellow 2 — no main deck card over them; '
            ."no RAM, promo card(s) refused (ADR 0571): Guts: Rebecca's Carnage",
            $ram->label,
        );
    }

    public function testACardBannedByTheFlagIsRefusedByTheFormatLine(): void
    {
        $sections = $this->sections((new TrackedCorpus())->referenceDeck());
        $security = $this->card('Corpo Security');
        $deck = (new Deck())->setGame($this->game);
        self::assertSame(LegalityCheck::PASS, $this->bySubject($this->legality->checks($deck, $sections), 'formatLegality')->status);

        $security->setBanned(true);
        try {
            $format = $this->bySubject($this->legality->checks($deck, $sections), 'formatLegality');
        } finally {
            $security->setBanned(false);
        }

        self::assertSame(LegalityCheck::FAIL, $format->status);
        self::assertSame([(int) $security->getId()], $format->cardIds);
        self::assertSame(
            'Format standard (corpus source and hand-curated list): '
            .'refused by the hand-curated list: Corpo Security (banned, banned flag)',
            $format->label,
        );
    }

    public function testTheFormatLineReadsTheCuratedListBannedAndRestricted(): void
    {
        $this->entityManager->getConnection()->beginTransaction();
        $sections = $this->sections((new TrackedCorpus())->referenceDeck());
        $deck = (new Deck())->setGame($this->game);
        $security = $this->card('Corpo Security');
        $this->entityManager->persist((new CardLegality())->setCard($security)->setGame($this->game)
            ->setFormat('standard')->setStatus(CardLegalityStatus::Restricted)->setCopies(3));
        $this->entityManager->flush();

        // restricted to 3, the deck holds 3: green; restricted to 2: red, with its count.
        self::assertSame(LegalityCheck::PASS, $this->bySubject($this->legality->checks($deck, $sections), 'formatLegality')->status);
        $legality = $this->entityManager->getRepository(CardLegality::class)->findOneBy(['card' => $security]);
        self::assertInstanceOf(CardLegality::class, $legality);
        $legality->setCopies(2);
        $this->entityManager->flush();
        $format = $this->bySubject($this->legality->checks($deck, $sections), 'formatLegality');
        self::assertSame(LegalityCheck::FAIL, $format->status);
        self::assertStringContainsString(
            'Corpo Security (restricted to 2, 3 in the deck, card_legality standard)',
            $format->label,
        );

        // banned in the table; the flag is no longer read once the format has a row, and sealed falls back to it.
        $legality->setStatus(CardLegalityStatus::Banned)->setCopies(null)->setBanned(true);
        $this->entityManager->flush();
        $format = $this->bySubject($this->legality->checks($deck, $sections), 'formatLegality');
        self::assertSame([(int) $security->getId()], $format->cardIds);
        self::assertStringContainsString('Corpo Security (banned, card_legality standard)', $format->label);
        self::assertSame(
            LegalityCheck::PASS,
            $this->bySubject($this->legality->checks($deck, $sections, 'sealed'), 'formatLegality')->status,
        );
    }

    /**
     * The two cards of Burn Bright (cyberpunk E1/1.7, ADR 0806) are in the database with their Set, and a deck that holds
     * either is refused by the format line — today by the corpus source, which says both `not-legal` in `standard`; the
     * hand-curated list says nothing of them yet (ADR 0807 waits on how its rows are laid, the task file says why).
     */
    public function testTheTwoCardsOfBurnBrightAreInTheDatabaseAndRefusedByTheFormatLine(): void
    {
        foreach (['Wired Reaver' => '057', "Zhuo: Maine's Answer" => '028'] as $name => $number) {
            $card = $this->card($name);
            self::assertSame('SET-EDGERUNNERS-BURN-BRIGHT', $card->getCardSet()?->getOriginId(), $name);
            self::assertSame('Edgerunners: Burn Bright', $card->getCardSet()->getName(), $name);
            self::assertSame('SET-EDGERUNNERS-BURN-BRIGHT-'.$number, $card->getOriginId(), $name);
            self::assertSame(['sealed' => 'not-legal', 'standard' => 'not-legal'], $card->getLegalities(), $name);
            self::assertFalse($card->isBanned(), $name);
            self::assertSame([], $this->entityManager->getRepository(CardLegality::class)->findBy(['card' => $card]));

            $text = str_replace(
                "2 Memory Relapse\n",
                "2 Memory Relapse\n\n// Sideboard (1)\n1 ".$name."\n",
                (new TrackedCorpus())->referenceDeck(),
            );
            $checks = $this->checks($text);
            $red = array_filter($checks, static fn (LegalityCheck $c): bool => LegalityCheck::FAIL === $c->status);
            self::assertSame(['formatLegality'], array_values(array_map(
                static fn (LegalityCheck $c): string => $c->subject,
                $red,
            )), $name);
            $format = $this->bySubject($checks, 'formatLegality');
            self::assertSame([(int) $card->getId()], $format->cardIds, $name);
            self::assertSame(
                'Format standard (corpus source and hand-curated list): not legal according to the corpus source: '
                .$name,
                $format->label,
            );
        }
    }

    public function testARowOfNoKnownSectionIsAnOpenLineNeverDropped(): void
    {
        $sections = $this->sections((new TrackedCorpus())->referenceDeck());
        $sections['reserve'] = [(new DeckCard())->setCard($this->card('Riot Shield'))->setQuantity(2)];

        $unread = $this->bySubject($this->legality->checks(new Deck(), $sections), 'unread');

        self::assertSame(LegalityCheck::OPEN, $unread->status);
        self::assertSame(2, $unread->actual);
    }

    /** @return array<LegalityCheck> */
    private function checks(string $text, ?string $format = null): array
    {
        return $this->legality->checks(new Deck(), $this->sections($text), $format);
    }

    /** @return array<string, list<DeckCard>> section => rows, in memory, on the default printing of each card */
    private function sections(string $text): array
    {
        $list = (new CyberpunkDeckListParser())->parse($text);
        self::assertSame([], $list->refusals, $text);
        $sections = [];
        foreach ($list->lines as $line) {
            $sections[$line->section->value][] = (new DeckCard())
                ->setCard($this->card($line->displayName()))
                ->setSection($line->section->value)
                ->setQuantity($line->quantity);
        }

        return $sections;
    }

    private function card(string $displayName): CardCyberpunk
    {
        $card = $this->entityManager->getRepository(CardCyberpunk::class)
            ->findOneBy(['game' => $this->game, 'name' => $displayName, 'defaultPrinting' => true]);
        self::assertInstanceOf(CardCyberpunk::class, $card, $displayName);

        return $card;
    }

    /** @param array<LegalityCheck> $checks */
    private function bySubject(array $checks, string $subject): LegalityCheck
    {
        foreach ($checks as $check) {
            if ($check->subject === $subject) {
                return $check;
            }
        }
        self::fail(sprintf('No line « %s ».', $subject));
    }

    /**
     * @param array<LegalityCheck> $checks
     *
     * @return array<array{string, string, ?string, int|string|null, int|string|null}>
     */
    private function summary(array $checks): array
    {
        return array_map(
            static fn (LegalityCheck $c): array => [$c->subject, $c->status, $c->rule, $c->actual, $c->expected],
            $checks,
        );
    }
}
