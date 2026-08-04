<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Kpi;

use App\Core\Card\Legality\BannedCards;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Kpi\RiftboundAnalysisWindow;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckAnalyse;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundDomainIdentity;
use App\Tests\Core\Math\RecordingHypergeometric;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The Chosen Champion is not in the pile, and no KPI may pretend otherwise.
 *
 * Rule 103.2 builds a Main Deck of at least 40 cards; rule 103.2.a.1 moves the Chosen Champion to the
 * Champion Zone before the first draw. The drawable population is therefore **39**, and a
 * probability computed on 40 is not a small error — it is an answer to a question the game
 * never asks. It has been got wrong before, and the reason it can be got wrong again is that
 * the mistake is invisible: `0,3376` and `0,3452` are both plausible readings of the same
 * 3-of on turn 1, and only the second one is about this game.
 *
 * **This test is parameterised over the KPI, not written per KPI, and that is the whole
 * point.** It discovers the families by scanning `src/Plugin/Riftbound/Kpi/`, discovers each
 * family's public methods by reflection, and asserts on what they *sampled* rather than on
 * what they returned. A twenty-eighth KPI added tomorrow is covered the moment its file
 * lands, without anyone remembering to extend a list — the failure mode that a fixed
 * enumeration cannot cover, and the same reasoning that made `RiftboundRecursionProfilerTest`
 * compare a whole corpus sweep instead of a list of known cards.
 *
 * What it does **not** catch: a KPI that computes a probability without going through
 * `Hypergeometric` at all. That is a deliberate limit — the guard watches the one door every
 * drawn population currently goes through, and a KPI that hand-rolled a binomial would be a
 * bigger problem than this test.
 */
final class RiftboundDrawablePopulationTest extends TestCase
{
    /** 39 drawable cards (103.2.a.1), 12 runes split 6/6 (103.3.a), a 4-card hand (116). */
    private const DRAWABLE = 39;
    private const RUNE_DECK = 12;
    private const OPENING_HAND = 4;

    /**
     * The shared window, which is not a KPI family: it holds the assumptions the families
     * read and draws nothing itself. It is the only file of the directory this test skips,
     * and naming it here rather than filtering on a suffix means a new family is included by
     * default — the safe direction.
     */
    private const NOT_A_FAMILY = [RiftboundAnalysisWindow::class];

    private const FIRESTORM = 'ogn-001-298';
    private const SAI_SCOUT = 'ogn-002-298';
    private const ANNIE = 'ogn-003-298';
    private const TIBBERS = 'ogn-004-298';
    private const BLADE = 'ogn-005-298';
    private const FILLER = 'ogn-006-298';
    private const LEGEND = 'ogn-200-298';
    private const CLIMB = 'ogn-300-298';
    private const PAPERTREE = 'ogn-301-298';

    private RiftboundDeckComposition $composition;
    private RiftboundAnalysisWindow $window;

    protected function setUp(): void
    {
        $this->composition = (new RiftboundDeckCompositionBuilder())->build($this->buildDeck());
        $this->window = RiftboundAnalysisWindow::fromParameters($this->parameters());
    }

    /**
     * The structural half of the invariant: nothing subtracts one anywhere, the Champion is
     * simply in another section. A deck of 39 drawable cards plus a Chosen Champion is a
     * 40-card Main Deck under rule 103.2 — and 39 is what every population below must be.
     */
    public function test_the_chosen_champion_is_outside_the_drawable_population(): void
    {
        self::assertNotNull($this->composition->chosenChampion);
        self::assertSame(self::DRAWABLE, $this->composition->mainDeckSize);
        self::assertSame(self::DRAWABLE, $this->window->mainDeckSize);
    }

    /**
     * The counterpart, and the reason `mainDeckSize` is a count rather than a constant: a
     * **second** copy of the Chosen Champion listed in the main deck is drawn like any other
     * card, so it belongs in the population. Excluding the card would be as wrong as
     * including the set-aside copy.
     */
    public function test_a_second_copy_of_the_champion_is_drawable(): void
    {
        $deck = $this->buildDeck();
        $this->addCard($deck, 'main', 1, self::ANNIE, 'Annie, Fiery', 3, 1, [$this->domain('fury')], ['unit']);

        $composition = (new RiftboundDeckCompositionBuilder())->build($deck);

        self::assertSame(self::DRAWABLE + 1, $composition->mainDeckSize);
    }

    /**
     * @param class-string $family
     */
    #[DataProvider('kpiMethods')]
    public function test_every_kpi_samples_only_the_two_piles_of_the_game(string $family, string $method): void
    {
        $spy = new RecordingHypergeometric();
        $samples = $this->invoke($this->build($family, $spy), $method, $spy);

        // The Main Deck (39), the Rune Deck (12), and the Main Deck minus the opening hand —
        // the mulligan of KPI 11 digs into what the hand left behind (rule 118.1.a), which is
        // a smaller population and not a different one. Nothing else is a pile this game deals
        // from; 40 in particular is the Main Deck *including* the card 103.2.a.1 set aside.
        $allowed = [self::DRAWABLE, self::DRAWABLE - self::OPENING_HAND, self::RUNE_DECK];

        // One assertion whatever the KPI does, including "it drew nothing": a KPI that samples
        // no pile is a legitimate answer (the usage bound is not a probability at all), and a
        // conditional assertion would make those cases silently untested.
        self::assertSame([], array_values(array_diff(array_unique($samples), $allowed)), sprintf(
            '%s::%s() drew from a population outside %s. A population of %d in particular '
            . 'would be the Main Deck with the Chosen Champion still in it (103.2.a.1).',
            $family,
            $method,
            implode('/', $allowed),
            self::DRAWABLE + 1,
        ));
    }

    /**
     * A guard that asserts nothing is a guard that passes forever. This one proves the spy is
     * actually wired: across the families, the sweep must observe real draws — if a refactor
     * routed the KPI around `Hypergeometric`, the test above would go quietly vacuous and
     * this one says so.
     */
    public function test_the_sweep_observes_the_draws_it_claims_to_watch(): void
    {
        $observed = 0;
        $sampling = [];

        foreach (self::kpiMethods() as [$family, $method]) {
            $spy = new RecordingHypergeometric();
            $samples = $this->invoke($this->build($family, $spy), $method, $spy);
            $observed += \count($samples);
            if ($samples !== []) {
                $sampling[] = $family . '::' . $method;
            }
        }

        self::assertGreaterThan(100, $observed, 'The spy saw almost no draw — it is no longer wired in.');
        self::assertGreaterThan(5, \count($sampling), 'Only a handful of KPI still draw; check the wiring.');
    }

    /**
     * Every public method of every file under `src/Plugin/Riftbound/Kpi/`, constructors and
     * statics aside. Reading the directory rather than a list is what makes the guard cover a
     * KPI that does not exist yet.
     *
     * @return iterable<string, array{class-string, string}>
     */
    public static function kpiMethods(): iterable
    {
        foreach (self::families() as $family) {
            foreach ((new \ReflectionClass($family))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->isConstructor() || $method->isStatic()) {
                    continue;
                }

                yield (new \ReflectionClass($family))->getShortName() . '::' . $method->getName()
                    => [$family, $method->getName()];
            }
        }
    }

    /**
     * @return list<class-string>
     */
    private static function families(): array
    {
        $directory = \dirname(__DIR__, 4) . '/src/Plugin/Riftbound/Kpi';
        $files = glob($directory . '/*.php');
        self::assertIsArray($files);
        self::assertNotSame([], $files, 'No KPI family found — the guard would sweep nothing.');

        $families = [];
        foreach ($files as $file) {
            /** @var class-string $family */
            $family = 'App\\Plugin\\Riftbound\\Kpi\\' . basename($file, '.php');
            if (!\in_array($family, self::NOT_A_FAMILY, true)) {
                $families[] = $family;
            }
        }

        return $families;
    }

    /**
     * Builds a family by matching its constructor parameters to the collaborators this test
     * knows. An unknown one fails loudly rather than being skipped: a new dependency on a KPI
     * family is exactly the change that should make someone look at this guard.
     *
     * @param class-string $family
     */
    private function build(string $family, RecordingHypergeometric $spy): object
    {
        $fixtures = \dirname(__DIR__, 2) . '/Riftbound/Fixtures/CardAst';
        $reader = new RiftboundCardAstReader($fixtures);

        $arguments = [];
        foreach ((new \ReflectionClass($family))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();
            $name = $type instanceof \ReflectionNamedType ? $type->getName() : null;

            $arguments[] = match ($name) {
                \App\Core\Math\Hypergeometric::class => $spy,
                RiftboundRecursionProfiler::class => new RiftboundRecursionProfiler($reader),
                RiftboundCardAstReader::class => $reader,
                RiftboundDomainIdentity::class => new RiftboundDomainIdentity(),
                default => self::fail(sprintf(
                    '%s takes a %s this guard cannot build. Wire it here, do not exempt the family.',
                    $family,
                    $name ?? 'parameter of no declared type',
                )),
            };
        }

        return new $family(...$arguments);
    }

    /**
     * Calls one KPI method, filling its parameters by type, and returns the populations the
     * spy saw. A signature this test cannot fill is a failure for the same reason as an
     * unknown constructor dependency.
     *
     * @return list<int>
     */
    private function invoke(object $kpi, string $method, RecordingHypergeometric $spy): array
    {
        $arguments = [];
        foreach ((new \ReflectionMethod($kpi, $method))->getParameters() as $parameter) {
            // Un paramètre **optionnel** est laissé à son défaut, et le balayage s'arrête là.
            // C'est le cas du `$maxUses` du KPI 6, qui reçoit la borne d'usage pour en tirer
            // les combos de récursion : son défaut vide est la forme « rien à croiser », donc
            // le garde observe quand même toutes les populations que le KPI échantillonne
            // seul. La sévérité qui compte est gardée intacte juste en dessous — un paramètre
            // **obligatoire** d'un type inconnu fait toujours échouer, bruyamment.
            if ($parameter->isOptional()) {
                break;
            }

            $type = $parameter->getType();
            $name = $type instanceof \ReflectionNamedType ? $type->getName() : null;

            $arguments[] = match ($name) {
                RiftboundDeckComposition::class => $this->composition,
                RiftboundAnalysisWindow::class => $this->window,
                // KPI 25 receives its banlist rather than fetching one. The flag-sourced list
                // is the neutral answer — no format named, nothing banned — which is what this
                // guard wants: it watches populations, and a banlist samples none.
                BannedCards::class => new BannedCards(null, BannedCards::SOURCE_FLAG),
                default => self::fail(sprintf(
                    '%s::%s() takes a %s this guard cannot fill.',
                    $kpi::class,
                    $method,
                    $name ?? 'parameter of no declared type',
                )),
            };
        }

        $kpi->{$method}(...$arguments);

        return array_column($spy->samples, 'population');
    }

    /**
     * The analysis defaults, taken from `RiftboundDeckAnalyse::DEFAULT_PARAMETERS` rather
     * than restated: a copy here would drift, and the first draft of this test proved it by
     * missing three keys the KPI read. The three sizes are what the analyser itself overrides
     * from the deck.
     *
     * @return array<string, mixed>
     */
    private function parameters(): array
    {
        return array_replace(RiftboundDeckAnalyse::DEFAULT_PARAMETERS, [
            'mainDeckSize' => $this->composition->mainDeckSize,
            'runeDeckSize' => $this->composition->runeDeckSize,
            'runeSplit' => $this->composition->runeSplit,
        ]);
    }

    /**
     * 39 drawable cards, 12 runes split 6 fury / 6 chaos, three Battlefields, the Legend and
     * the Chosen Champion — the shape every list of `Resources/Decks/*.txt` has. The card ids
     * are the ones the CardAst fixtures cover, so the AST-reading KPI walk real branches
     * rather than empty ones.
     */
    private function buildDeck(): Deck
    {
        $deck = (new Deck())->setName('Population guard')->setGame((new Game())->setSlug('riftbound'));

        $fury = $this->domain('fury');
        $chaos = $this->domain('chaos');
        $body = $this->domain('body');

        $this->addCard($deck, 'main', 3, self::FIRESTORM, 'Firestorm', 2, 1, [$fury], ['spell']);
        $this->addCard($deck, 'main', 3, self::SAI_SCOUT, 'Sai Scout', 1, null, [$body], ['unit'], 2);
        $annie = ['unit', 'champion'];
        $this->addCard($deck, 'main', 2, self::ANNIE, 'Annie, Fiery', 3, 1, [$fury], $annie, 3, ['Annie']);
        $this->addCard($deck, 'main', 1, self::TIBBERS, 'Tibbers', 5, 2, [$fury], ['unit', 'signature'], 6);
        $this->addCard($deck, 'main', 3, self::BLADE, 'Ionian Blade', 2, null, [$chaos], ['gear']);
        $this->addCard($deck, 'main', 27, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit'], 1);

        $this->addCard($deck, 'rune', 6, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);
        $this->addCard($deck, 'rune', 6, 'ogn-101-298', 'Chaos Rune', null, null, [$chaos], ['rune']);

        $field = ['battlefield'];
        $this->addCard($deck, 'battlefield', 2, self::CLIMB, "Aspirant's Climb", null, null, [$fury], $field);
        $this->addCard($deck, 'battlefield', 1, self::PAPERTREE, 'The Papertree', null, null, [$chaos], $field);

        $both = [$fury, $chaos];
        $this->addCard($deck, 'legend', 1, self::LEGEND, 'Dark Child', null, null, $both, ['legend'], null, ['Annie']);
        $this->addCard($deck, 'champion', 1, self::ANNIE, 'Annie, Fiery', 3, 1, [$fury], $annie, 3, ['Annie']);

        return $deck;
    }

    /**
     * @param list<Domain> $domains
     * @param list<string> $classifications card type first, then the super types
     * @param list<string> $tags
     */
    private function addCard(
        Deck $deck,
        string $section,
        int $quantity,
        string $originId,
        string $name,
        ?int $energy,
        ?int $power,
        array $domains,
        array $classifications,
        ?int $might = null,
        array $tags = [],
    ): void {
        $card = (new CardRiftbound())->setMight($might)->setEnergy($energy)->setPower($power);
        $card->setName($name)->setOriginId($originId);

        foreach ($domains as $domain) {
            $card->addDomain($domain);
        }

        foreach ($classifications as $index => $classification) {
            $card->addClassification($this->classification(
                $classification,
                $index === 0 ? Classification::CATEGORY_CARD_TYPE : Classification::CATEGORY_SUPER_TYPE,
            ));
        }

        foreach ($tags as $tag) {
            $card->addClassification($this->classification($tag, Classification::CATEGORY_TAG));
        }

        $deck->addDeckCard(
            (new DeckCard())->setCard($card)->setQuantity($quantity)->setSection($section),
        );
    }

    private function domain(string $originId): Domain
    {
        return (new Domain())->setOriginId($originId)->setName(ucfirst($originId));
    }

    private function classification(string $originId, string $category): Classification
    {
        return (new Classification())
            ->setOriginId($originId)
            ->setName(ucfirst($originId))
            ->setCategory($category)
        ;
    }
}
