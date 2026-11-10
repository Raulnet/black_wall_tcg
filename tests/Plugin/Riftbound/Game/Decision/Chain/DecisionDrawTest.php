<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Exception\NoDeclaredOrder;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionDraw;
use App\Plugin\Riftbound\Game\Random\DeclaredRandomOperations;
use App\Plugin\Riftbound\Game\Random\RandomOperations;
use App\Plugin\Riftbound\Game\Random\SeededRandomOperations;
use PHPUnit\Framework\TestCase;

/**
 * E3/2.17 — `DecisionDraw.php#tirage` : le recours tire sous `decision_tiebreak:{n}` avec graine, rend la première
 * option sans graine et le dit, et ne tire rien sur une seule option.
 */
final class DecisionDrawTest extends TestCase
{
    private const SOURCE = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Chain/DecisionDraw.php';

    private const KEYS = ['opt-a', 'opt-b', 'opt-c', 'opt-d', 'opt-e'];

    private const SEED = 42;

    /** Figés le 2026-11-10 : ce que `SeededRandomOperations(42)` tire sous `decision_tiebreak:1` et `:2`. */
    private const DRAWN_AT_1 = 'opt-c';

    private const DRAWN_AT_2 = 'opt-d';

    public function testTwoGamesOfTheSameSeedDrawTheSameOptionAtTheSameDecision(): void
    {
        foreach (range(1, 40) as $decision) {
            self::assertSame(
                (new DecisionDraw(new SeededRandomOperations(self::SEED)))->pick(self::KEYS, $decision),
                (new DecisionDraw(new SeededRandomOperations(self::SEED)))->pick(self::KEYS, $decision),
                sprintf('decision %d', $decision),
            );
        }
    }

    /** Rejouable : sur la graine 42, les décisions 1 et 2 tirent deux options différentes — figées. */
    public function testTwoDecisionNumbersCanDrawDifferently(): void
    {
        $first = (new DecisionDraw(new SeededRandomOperations(self::SEED)))->pick(self::KEYS, 1);
        $second = (new DecisionDraw(new SeededRandomOperations(self::SEED)))->pick(self::KEYS, 2);

        self::assertSame(self::DRAWN_AT_1, $first);
        self::assertSame(self::DRAWN_AT_2, $second);
    }

    /** L'indice tiré est celui de `pickOne('decision_tiebreak:{n}', count)`, lu dans l'ordre de l'offre. */
    public function testTheOperationCarriesTheDecisionNumberAndTheIndexReadsTheOffer(): void
    {
        $spy = new class () implements RandomOperations {
            /** @var list<array{string, int}> */
            public array $calls = [];

            public function shuffle(string $operation, array $cards): array
            {
                throw new \LogicException('The draw never shuffles.');
            }

            public function pickOne(string $operation, int $count): int
            {
                $this->calls[] = [$operation, $count];

                return 2;
            }
        };
        $draw = new DecisionDraw($spy);

        self::assertSame('opt-c', $draw->pick(self::KEYS, 17));
        self::assertSame([['decision_tiebreak:17', 5]], $spy->calls);
        self::assertSame('decision_tiebreak:17', $draw->operation(17));
        self::assertNull($draw->mode(17));
    }

    public function testWithoutSeedTheFirstOptionAndTheModeSaysSo(): void
    {
        $draw = new DecisionDraw(new DeclaredRandomOperations([], [], []));

        self::assertSame('opt-a', $draw->pick(self::KEYS, 9));
        self::assertSame(DecisionDraw::FIRST_WITHOUT_SEED, $draw->mode(9));
        self::assertSame('decision_tiebreak:9', $draw->operation(9));
    }

    public function testADeclaredPickIsDrawnAsDeclared(): void
    {
        $draw = new DecisionDraw(new DeclaredRandomOperations([], ['decision_tiebreak:4' => 3], []));

        self::assertSame('opt-d', $draw->pick(self::KEYS, 4));
        self::assertNull($draw->mode(4));
    }

    /** Une seconde occurrence du même nom reste le refus du scénario, jamais un repli. */
    public function testASecondOccurrenceInADeclaredGameIsStillRefused(): void
    {
        $draw = new DecisionDraw(new DeclaredRandomOperations([], ['decision_tiebreak:4' => 3], []));
        $draw->pick(self::KEYS, 4);

        $this->expectException(NoDeclaredOrder::class);
        $draw->pick(self::KEYS, 4);
    }

    public function testOneOptionIsReturnedWithoutDrawing(): void
    {
        $silent = new class () implements RandomOperations {
            public function shuffle(string $operation, array $cards): array
            {
                throw new \LogicException('No draw on a single option.');
            }

            public function pickOne(string $operation, int $count): int
            {
                throw new \LogicException('No draw on a single option.');
            }
        };
        $draw = new DecisionDraw($silent);

        self::assertSame('opt-a', $draw->pick(['opt-a'], 3));
        self::assertNull($draw->operation(3));
        self::assertNull($draw->mode(3));
    }

    public function testNoOptionIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new DecisionDraw(new SeededRandomOperations(self::SEED)))->pick([], 1);
    }

    /** `DecisionDraw.php#aucun-flux-partage` — aucune fonction aléatoire de PHP dans la source. */
    public function testTheSourceCallsNoPhpRandomness(): void
    {
        $called = [];
        $tokens = token_get_all((string) file_get_contents(self::SOURCE));
        foreach ($tokens as $token) {
            if (is_array($token) && T_STRING === $token[0]) {
                $called[] = strtolower($token[1]);
            }
        }
        $forbidden = [
            'mt_rand', 'mt_srand', 'rand', 'srand', 'random_int', 'random_bytes', 'shuffle', 'str_shuffle',
            'array_rand', 'lcg_value', 'mt_getrandmax', 'uniqid', 'randomizer', 'mt19937',
        ];

        self::assertSame([], array_values(array_intersect($called, $forbidden)));
    }
}
