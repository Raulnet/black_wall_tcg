<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassifiedEffect;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Evaluation\HandQualityReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PlanState;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ServedPlaysState;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Service\Playbook\DeckCardSource;
use App\Plugin\Riftbound\Service\Playbook\DeckIndexCompiler;
use App\Plugin\Riftbound\Service\Playbook\PlayReader;
use App\Plugin\Riftbound\Service\Playbook\PlayStore;
use App\Plugin\Riftbound\Service\Playbook\PreconditionBoxChecker;
use App\Plugin\Riftbound\Service\Playbook\UsageCompiler;
use PHPUnit\Framework\TestCase;

/**
 * **Du magasin et de l'index aux Plays servis, puis à la qualité de main** (task E3/2.8) — ce que l'évaluateur ne lit
 * pas lui-même : `PlayStore::servableFor()` (le magasin, un service) et `DeckIndexCompiler` (l'index, compilé **en
 * mémoire**, au niveau 1 que fixe le compilateur tant que la 3.2 n'est pas livrée). L'appelant passe
 * `ServablePlays::$plays` à `ServedPlaysState` (`ServedPlaysState#servables`).
 *
 * Deux sources : les **fixtures** de `DeckIndexCompilerTest` (le Playbook v2 `test_deck` qui épingle `validated-play`
 * v1, `candidate-play` v1 et `integrated-play` v3 ; le magasin `Fixtures/PlayStore/served/`) ; et, **en lecture
 * seule**, les 34 Playbooks suivis et le magasin réel `Resources/Plays/` — aucun fichier n'y est écrit.
 */
final class ServedPlaysFromStoreTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../Fixtures';

    private const RESOURCES = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources';

    private const SLUG = 'test_deck';

    private const DECK = ['ogn-001-298', 'ogn-002-298', 'ogn-003-298', 'ogn-004-298'];

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/served-plays-' . bin2hex(random_bytes(6));
        mkdir($this->dir);
        copy(self::FIXTURES . '/DeckIndexCompiler/test_deck.playbook.json', $this->dir . '/test_deck.playbook.json');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /** ⚖️ E3-5 : sur les 34 decks réels, aucun Play n'est servi — et aucun Play réel ne sert (RFT-IA-009). */
    public function testTheThirtyFourRealPlaybooksServeNoPlay(): void
    {
        $loader = new DeckPlaybookLoader(self::RESOURCES . '/Decks');
        $store = new PlayStore(self::RESOURCES . '/Plays', new PlayReader());
        $slugs = $loader->declaredSlugs();

        self::assertCount(34, $slugs);
        foreach ($slugs as $slug) {
            $playbook = $loader->load($slug);
            self::assertNotNull($playbook, $slug);
            $servable = $store->servableFor($playbook);
            self::assertSame([], $servable->plays, $slug);
            $state = new ServedPlaysState($playbook, $servable->plays, self::facts(1), 0, []);
            self::assertTrue($state->isEmpty(), $slug);
            self::assertSame(PlanState::NO_PLAY_SERVED, $state->reason(), $slug);
            self::assertSame([], $state->report(), $slug . ' ne référence aucun Play');
        }
        foreach ($store->all() as $play) {
            self::assertSame(PlayStatus::Candidate, $play->status, $play->id);
        }
    }

    /** Le Play `validated` sert et son étape tient ; le `candidate` et la version absente ne servent pas. */
    public function testTheFixtureChainFromStoreToHandQuality(): void
    {
        [$index, $plays] = $this->compiled();
        $state = $this->state($plays, 1);

        self::assertSame(['validated-play'], $state->servedPlays());
        self::assertSame([
            'validated-play@1' => ServedPlaysState::VIABLE,
            'candidate-play@1' => ServedPlaysState::NOT_SERVABLE,
            'integrated-play@3' => ServedPlaysState::NOT_SERVABLE,
        ], $state->report());

        $terms = (new HandQualityReader())->read(['ogn-001-298', 'ogn-002-298', 'ogn-003-298'], $state, $index, true);
        self::assertSame('medium', $terms['hand_quality']->value);
        self::assertSame('active', $terms['card_status:ogn-001-298']->value);
        self::assertSame('dead', $terms['card_status:ogn-002-298']->value);
        self::assertSame('dead', $terms['card_status:ogn-003-298']->value, 'non classée : aucun usage');
    }

    /** Au tour 3, l'étape de `validated-play` ne tient plus : rien n'est servi, la main n'a pas de qualité. */
    public function testWhenThePreconditionFailsTheHandIsNoPlayServed(): void
    {
        [$index, $plays] = $this->compiled();
        $state = $this->state($plays, 3);

        self::assertTrue($state->isEmpty());
        self::assertSame('precondition_false:turn_number', $state->report()['validated-play@1']);
        $terms = (new HandQualityReader())->read(['ogn-001-298'], $state, $index, true);
        foreach ($terms as $term) {
            self::assertSame(TermStatus::Unavailable, $term->status);
            self::assertSame(PlanState::NO_PLAY_SERVED, $term->reason);
        }
    }

    /** @return array{DeckIndex, list<\App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play>} */
    private function compiled(): array
    {
        $loader = new DeckPlaybookLoader($this->dir);
        $store = new PlayStore(self::FIXTURES . '/PlayStore/served', new PlayReader());
        $playbook = $loader->load(self::SLUG);
        self::assertNotNull($playbook);
        $source = new class (self::DECK) implements DeckCardSource {
            /** @param list<string> $cards */
            public function __construct(private array $cards)
            {
            }

            /** @return list<string> */
            public function cardIdsOf(string $slug): array
            {
                return $this->cards;
            }
        };
        $indexPath = $this->dir . '/InteractionIndex.json';
        file_put_contents($indexPath, json_encode(self::interactionIndex(), \JSON_THROW_ON_ERROR));
        $compiler = new DeckIndexCompiler(
            $loader,
            $source,
            new InteractionIndex($indexPath),
            $store,
            new UsageCompiler(new PreconditionBoxChecker()),
        );

        return [$compiler->compile(self::SLUG), $store->servableFor($playbook)->plays];
    }

    /** @param list<\App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play> $plays */
    private function state(array $plays, int $turn): ServedPlaysState
    {
        $playbook = (new DeckPlaybookLoader($this->dir))->load(self::SLUG);

        return new ServedPlaysState($playbook, $plays, self::facts($turn), 0, []);
    }

    private static function facts(int $turn): PublicFacts
    {
        $seat = static fn (): SeatPublicFacts => new SeatPublicFacts(
            4,
            30,
            8,
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            [],
            null,
            0,
            [],
            [],
            [],
        );

        return new PublicFacts([0 => $seat(), 1 => $seat()], [], [], new PublicTurn($turn, 0, 'main'), []);
    }

    /** @return array<string, mixed> un index général 1.3, la section de `DeckIndexCompilerTest` */
    private static function interactionIndex(): array
    {
        $section = self::section();

        return [
            'schemaVersion' => '1.3',
            'cards' => 3,
            'provides' => [],
            'requires' => [],
            'selfReplays' => [],
            'mechanics' => ['entries' => [], 'byVerb' => []],
            'classification' => ['version' => (string) ClassificationVersion::fromSection('1.3', $section)] + $section,
        ];
    }

    /** @return array{cards: array<string, mixed>, unclassified: list<string>} */
    private static function section(): array
    {
        /** @var array<string, mixed> $cards */
        $cards = json_decode((string) json_encode([
            'ogn-001-298' => self::card('ogn-001-298', 2, [self::effect(EffectFamily::BoardPresence)]),
            'ogn-002-298' => self::card('ogn-002-298', 5, [self::effect(EffectFamily::Draw)]),
            'ogn-003-298' => self::card('ogn-003-298', 1, []),
        ]), true);

        return ['cards' => $cards, 'unclassified' => ['ogn-003-298']];
    }

    /** @param list<ClassifiedEffect> $effects */
    private static function card(string $cardId, int $energy, array $effects): CardClassification
    {
        return new CardClassification(
            $cardId,
            'OGN-001/298',
            $energy,
            null,
            3,
            $effects,
            [],
            [] === $effects ? ReplaceablePower::CheapBody : ReplaceablePower::None,
            null,
        );
    }

    private static function effect(EffectFamily $family): ClassifiedEffect
    {
        return new ClassifiedEffect($family, Cadence::OneShot, Side::Own, Speed::Action);
    }
}
