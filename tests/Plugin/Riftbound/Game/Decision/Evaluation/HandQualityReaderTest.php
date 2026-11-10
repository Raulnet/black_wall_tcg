<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Game\Decision\Evaluation\HandQualityReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PlanState;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\CardUsage;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexVersion;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Reservation;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayRole;
use PHPUnit\Framework\TestCase;

/**
 * **`HandQualityReader`** (task E3/2.8) — la qualité de main par tiers exacts, et l'état active / latente / morte de
 * chaque carte en main.
 *
 * L'index de fixture : `c-active` sert l'étape `first` de `play-a`, `c-latent` celle de `play-b`, `c-dead` n'a aucun
 * usage. L'état des plans déclaré : `play-a` viable, `play-b` non.
 */
final class HandQualityReaderTest extends TestCase
{
    private const SOURCE = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/HandQualityReader.php';

    public function testAHandOfThreeActiveLatentDead(): void
    {
        $terms = $this->read(['c-active', 'c-latent', 'c-dead']);

        self::assertSame(
            ['hand_quality', 'card_status:c-active', 'card_status:c-latent', 'card_status:c-dead'],
            array_keys($terms),
        );
        self::assertMeasured('medium', 'hand_quality_class', $terms['hand_quality']);
        self::assertMeasured('active', 'card_status_class', $terms['card_status:c-active']);
        self::assertMeasured('latent', 'card_status_class', $terms['card_status:c-latent']);
        self::assertMeasured('dead', 'card_status_class', $terms['card_status:c-dead']);
    }

    public function testTheThreeClasses(): void
    {
        self::assertSame('low', $this->quality(['c-latent', 'c-dead', 'c-dead']));
        self::assertSame('medium', $this->quality(['c-active', 'c-dead', 'c-dead']));
        self::assertSame('high', $this->quality(['c-active', 'c-active', 'c-dead']));
        self::assertSame('high', $this->quality(['c-active']));
    }

    /**
     * Les bornes sont les tiers exacts : `1/3` est `medium`, `2/3` est `high` ; juste en dessous, la classe d'avant.
     */
    public function testTheBoundsAreTheExactThirds(): void
    {
        $hand = static fn (int $active, int $cards): array => [
            ...array_fill(0, $active, 'c-active'),
            ...array_fill(0, $cards - $active, 'c-dead'),
        ];
        self::assertSame('low', $this->quality($hand(1, 4)), '1/4 < 1/3');
        self::assertSame('medium', $this->quality($hand(2, 6)), '1/3');
        self::assertSame('medium', $this->quality($hand(3, 5)), '3/5 < 2/3');
        self::assertSame('high', $this->quality($hand(4, 6)), '2/3');
        self::assertSame('low', $this->quality($hand(0, 1)), 'aucune active');
    }

    /** Chaque exemplaire compte dans la part ; un terme d'état par carte distincte. */
    public function testCopiesCountAndStatusIsPerDistinctCard(): void
    {
        $terms = $this->read(['c-active', 'c-active', 'c-dead']);

        self::assertSame('high', $terms['hand_quality']->value);
        self::assertCount(3, $terms);
    }

    public function testAnEmptyHand(): void
    {
        $terms = $this->read([]);

        self::assertSame(['hand_quality'], array_keys($terms));
        self::assertUnavailable(HandQualityReader::EMPTY_HAND, $terms['hand_quality']);
    }

    /** Sans la case `own_hand`, tout est `hand_not_visible` — même sans Play servi. */
    public function testWithoutTheOwnHandBoxNothingIsRead(): void
    {
        foreach ([new DeclaredPlanState(['play-a' => [1]]), new DeclaredPlanState()] as $plans) {
            $terms = (new HandQualityReader())->read(['c-active', 'c-dead'], $plans, $this->index(), false);

            self::assertCount(3, $terms);
            foreach ($terms as $term) {
                self::assertUnavailable(HandQualityReader::HAND_NOT_VISIBLE, $term);
            }
        }
    }

    /** Sans Play viable, tout est `no_play_served` — y compris la carte morte et la latente (`#aveux`). */
    public function testWithoutAServedPlayEverythingIsNoPlayServed(): void
    {
        $terms = (new HandQualityReader())->read(
            ['c-active', 'c-latent', 'c-dead'],
            new DeclaredPlanState(),
            $this->index(),
            true,
        );

        self::assertCount(4, $terms);
        foreach ($terms as $term) {
            self::assertUnavailable(PlanState::NO_PLAY_SERVED, $term);
        }
    }

    /** Rien de `Game\` hors `Game\Decision\` ; le Core d'évaluation. Ni constructeur ni dépendance. */
    public function testItImportsOnlyTheDecisionAndTheEvaluationCore(): void
    {
        $source = (string) file_get_contents(self::SOURCE);
        preg_match_all('/^use ([^;]+);/m', $source, $uses);
        self::assertNotEmpty($uses[1]);
        foreach ($uses[1] as $use) {
            self::assertMatchesRegularExpression(
                '/^App\\\\(Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\|Core\\\\Evaluation\\\\)/',
                $use,
            );
        }
        self::assertStringNotContainsString('function __construct', $source);
    }

    /** Deux littéraux, la définition d'un tiers et de deux tiers (`#les-tiers`), nommés ; aucun autre. */
    public function testTheOnlyNumericLiteralsAreTheThirds(): void
    {
        $source = str_replace('declare(strict_types=1);', '', (string) file_get_contents(self::SOURCE));
        $literals = [];
        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && \in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                $literals[] = $token[1];
            }
        }
        self::assertSame(['3', '2'], $literals);
        self::assertStringContainsString('public const THIRDS = 3;', $source);
        self::assertStringContainsString('public const TWO_THIRDS = 2;', $source);
    }

    /**
     * @param list<string> $hand
     *
     * @return array<string, Term>
     */
    private function read(array $hand): array
    {
        return (new HandQualityReader())->read($hand, new DeclaredPlanState(['play-a' => [1]]), $this->index(), true);
    }

    /** @param list<string> $hand */
    private function quality(array $hand): mixed
    {
        return $this->read($hand)['hand_quality']->value;
    }

    private function index(): DeckIndex
    {
        $usage = static fn (string $play): CardUsage => new CardUsage(
            new PlayReference($play, 1, PlayRole::Main),
            'first',
            [],
            Reservation::zero(),
        );

        return new DeckIndex(
            'fixture_hand',
            new DeckIndexVersion(
                'sha256:' . str_repeat('cd', 32),
                new ClassificationVersion('1.3', 'sha256:' . str_repeat('ab', 32)),
            ),
            ['c-active' => [$usage('play-a')], 'c-latent' => [$usage('play-b')], 'c-dead' => []],
            [],
            [],
            [],
        );
    }

    private static function assertMeasured(string $value, string $scale, Term $term): void
    {
        self::assertSame(TermStatus::Measured, $term->status, $term->name);
        self::assertSame($value, $term->value, $term->name);
        self::assertSame($scale, $term->scale, $term->name);
    }

    private static function assertUnavailable(string $reason, Term $term): void
    {
        self::assertSame(TermStatus::Unavailable, $term->status, $term->name);
        self::assertSame($reason, $term->reason, $term->name);
    }
}
