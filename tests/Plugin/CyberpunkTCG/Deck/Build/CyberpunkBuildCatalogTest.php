<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Build;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkBuildCatalog;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkBuildEntry;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckRamLimits;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamFit;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamLimits;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkRamCheck;
use App\Plugin\CyberpunkTCG\Query\CyberpunkCardPages;
use App\Plugin\CyberpunkTCG\Query\CyberpunkFacetDictionary;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `CyberpunkBuildCatalog` on the test database (cyberpunk E4/3.3): the catalogue of the reference deck `gig control
 * GGY` (Green 4, Yellow 2), which `make db-test` imports (`cyberpunk:decks:import`) — every card once, on its default
 * printing, offered to the sections rule 7.3 gives it, admitted or refused by 3.20.5.2. It writes nothing, so no
 * transaction is opened.
 */
final class CyberpunkBuildCatalogTest extends KernelTestCase
{
    private const string ROOT = __DIR__.'/../../../../..';

    private CyberpunkBuildCatalog $catalog;

    private Deck $deck;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        $deck = $entityManager->getRepository(Deck::class)->findOneBy(['game' => $game, 'name' => 'gig control GGY']);
        if (!$deck instanceof Deck) {
            self::markTestSkipped('The Cyberpunk reference deck is not in the test database (make db-test).');
        }
        $this->deck = $deck;
        $deckCards = $entityManager->getRepository(DeckCard::class);
        $this->catalog = new CyberpunkBuildCatalog(
            $entityManager,
            new CyberpunkFacetDictionary(self::ROOT),
            new CyberpunkCardPages($entityManager),
            new CyberpunkRamLimits(),
            new CyberpunkRamCheck(new CyberpunkRamLimits()),
            $deckCards,
        );
    }

    public function testTheReferenceDeckGivesGreenFourAndYellowTwo(): void
    {
        $limits = $this->catalog->limits($this->deck);

        self::assertSame(['Red' => 0, 'Green' => 4, 'Blue' => 0, 'Yellow' => 2], $limits->toArray());
        self::assertSame('3.20.5.1', $limits->rule);
    }

    public function testEveryCardIsShownOnceOnItsDefaultPrinting(): void
    {
        $entries = $this->all([]);

        // 156 cards in the corpus, one entry each.
        self::assertCount(156, $entries);
        $sources = [];
        foreach ($entries as $entry) {
            self::assertTrue($entry->card->isDefaultPrinting(), (string) $entry->card->getName());
            $sources[] = $entry->card->getSourceCardId();
        }
        self::assertCount(156, array_unique($sources));
    }

    public function testTheReferenceDeckAdmitsAndRefusesTheExpectedCards(): void
    {
        $entries = $this->all([]);
        $fits = ['legend' => 0, 'within' => 0, 'over' => 0, 'no_ram' => 0];
        foreach ($entries as $entry) {
            $fits[null === $entry->verdict ? 'legend' : $entry->verdict->fit->value]++;
        }
        // Measured on the tracked corpus against Green 4 / Yellow 2: 29 Legends, 54 within, 72 over, Guts without RAM
        // (Wired Reaver, Yellow 3, and Zhuo, Red 4, both over since cyberpunk E1/1.7).
        self::assertSame(['legend' => 29, 'within' => 54, 'over' => 72, 'no_ram' => 1], $fits);

        $byName = [];
        foreach ($entries as $entry) {
            $byName[(string) $entry->card->getName()] = $entry;
        }
        // At the limit: Green 4 admitted.
        self::assertTrue($byName["Overwatch: Panam's Gift"]->admitted());
        // Above it: Yellow 6, Yellow 3, Blue 5, Red 1.
        $refusedNames = [
            'Adam Smasher: Metal Over Meat',
            'Alt Cunningham: Mother of Daemons',
            'Judy Álvarez: Nothing to Doubt',
            'Mantis Blades',
        ];
        foreach ($refusedNames as $refused) {
            self::assertFalse($byName[$refused]->admitted(), $refused);
            self::assertStringContainsString('3.20.5.2', (string) $byName[$refused]->refusal());
        }
        self::assertSame(
            'RAM 6 Yellow au-dessus de la limite Yellow 2 (règle 3.20.5.2)',
            $byName['Adam Smasher: Metal Over Meat']->refusal(),
        );
    }

    public function testEveryMainDeckCardOfTheReferenceDeckIsAdmitted(): void
    {
        $admitted = [];
        foreach ($this->all([]) as $entry) {
            $admitted[(string) $entry->card->getName()] = $entry->admitted();
        }
        foreach ($this->deck->getDeckCards() as $deckCard) {
            $name = (string) $deckCard->getCard()?->getName();
            self::assertTrue($admitted[$name], $name);
        }
    }

    public function testACardWithoutRamIsRefusedWithItsOwnReason(): void
    {
        $guts = $this->entry($this->all(['q' => 'Guts']), "Guts: Rebecca's Carnage");

        self::assertSame(CyberpunkRamFit::NoRam, $guts->verdict?->fit);
        self::assertFalse($guts->admitted());
        self::assertSame('Aucune RAM imprimée : carte promo inutilisable, refusée (ADR 0571)', $guts->refusal());
        self::assertSame('no_ram', $guts->toArray()['verdict']['fit'] ?? null);
        self::assertFalse($guts->toArray()['admitted']);

        // ADR 0571 names the two Legends without RAM too: refused, with the same reason.
        $david = $this->entry($this->all(['q' => 'David Martinez']), 'David Martinez: Built Different');
        self::assertNull($david->verdict);
        self::assertFalse($david->admitted());
        self::assertSame($guts->refusal(), $david->refusal());
    }

    public function testALegendIsOfferedToTheLegendsSectionOnly(): void
    {
        $entries = $this->all(['type' => ['legend']]);

        self::assertCount(29, $entries);
        $refused = [];
        foreach ($entries as $entry) {
            self::assertSame(['legends'], $entry->toArray()['sections']);
            self::assertNull($entry->verdict);
            if (!$entry->admitted()) {
                $refused[] = (string) $entry->card->getName();
            }
        }
        // only the two Legends without RAM (ADR 0571)
        sort($refused);
        self::assertSame(['David Martinez: Built Different', 'Rebecca: Having a Moment'], $refused);
        foreach ($this->all(['type' => ['unit', 'gear', 'program']]) as $entry) {
            self::assertSame(['main', 'sideboard'], $entry->toArray()['sections']);
        }
    }

    public function testAVariantOnlyCriterionStillShowsTheDefaultPrinting(): void
    {
        $entries = $this->all(['language' => ['fr']]);

        self::assertNotEmpty($entries);
        foreach ($entries as $entry) {
            self::assertTrue($entry->card->isDefaultPrinting());
            self::assertSame('en', $entry->card->getLanguage());
        }
    }

    public function testEveryPrintingIsNeverAskedOfTheBuilder(): void
    {
        $page = $this->catalog->forDeck($this->deck, ['printing' => 'all', 'color' => ['red']]);

        self::assertArrayNotHasKey('printing', $page->toArray()['criteria']);
        self::assertSame(['red'], $page->toArray()['criteria']['color']);
        foreach ($page->entries as $entry) {
            self::assertSame('Red', $entry->card->getColor());
        }
    }

    public function testAnEmptyDeckRefusesEveryColouredRam(): void
    {
        $limits = new CyberpunkDeckRamLimits(['Red' => 0, 'Green' => 0, 'Blue' => 0, 'Yellow' => 0]);
        $game = $this->deck->getGame();
        \assert($game instanceof Game);
        $page = $this->catalog->page($game, $this->catalog->filter(['color' => ['green']]), 1, $limits);

        foreach ($page->entries as $entry) {
            $ram = $entry->card->getRam();
            if (null !== $entry->verdict && null !== $ram) {
                self::assertSame(0 === $ram, $entry->admitted(), (string) $entry->card->getName());
            }
        }
        self::assertSame(['rule' => '3.20.5.1', 'limits' => $limits->toArray()], $page->toArray()['ramLimits']);
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return list<CyberpunkBuildEntry> every page of the deck's catalogue
     */
    private function all(array $query): array
    {
        $entries = [];
        $page = 1;
        do {
            $result = $this->catalog->forDeck($this->deck, [...$query, 'page' => $page]);
            $entries = [...$entries, ...$result->entries];
            ++$page;
        } while ($page <= $result->pages());

        return $entries;
    }

    /** @param list<CyberpunkBuildEntry> $entries */
    private function entry(array $entries, string $name): CyberpunkBuildEntry
    {
        foreach ($entries as $entry) {
            if ($entry->card->getName() === $name) {
                return $entry;
            }
        }
        self::fail(sprintf('No entry %s.', $name));
    }
}
