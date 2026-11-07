<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Random;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Random\RandomOperation;
use App\Plugin\Riftbound\Game\Random\SeededRandomOperations;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Task 2.3 — l'implémentation seedée est une ÉGALITÉ avec `Boardgame::randomizerFor()` : même
 * graine, mêmes compteurs, même résultat, occurrence par occurrence. La référence est un vrai
 * `Boardgame` (`newDuel`, deux joueurs sans carte) : c'est l'ancien chemin lui-même, pas une
 * recopie de sa dérivation.
 */
final class SeededRandomOperationsTest extends TestCase
{
    private const SEEDS = [0, 1, 7, 17, 42, 1234, 99999, 2026, 31337, 2147483647];

    /** @return iterable<string, array{int}> */
    public static function seeds(): iterable
    {
        foreach (self::SEEDS as $seed) {
            yield "graine {$seed}" => [$seed];
        }
    }

    /**
     * Les cinq opérations, chacune sous un nom qualifié comme ses appelants le forment ; un
     * nombre de possibilités nul dit « un mélange », sinon c'est un tirage d'index.
     *
     * @return list<array{string, int<0, max>}>
     */
    private static function operations(): array
    {
        return [
            [RandomOperation::ShuffleMain->qualified(0), 0],
            [RandomOperation::ShuffleRune->qualified(1), 0],
            [RandomOperation::Battlefield->qualified(0), 3],
            [RandomOperation::TurnOrder->qualified(), 2],
            [RandomOperation::Recycle->qualified('mulligan', 0), 0],
        ];
    }

    #[DataProvider('seeds')]
    public function testEveryOperationEqualsTheBoardgamePathOccurrenceByOccurrence(int $seed): void
    {
        $game = Boardgame::newDuel('m', 'A', 'B', rngSeed: $seed);
        $seeded = new SeededRandomOperations($seed);
        $cards = self::cards(12);

        // Trois passes : la seconde et la troisième occurrence de chaque nom suivent le même compteur.
        for ($pass = 0; $pass < 3; ++$pass) {
            foreach (self::operations() as [$operation, $count]) {
                if (0 === $count) {
                    self::assertSame(
                        $game->randomizerFor($operation)->shuffleArray($cards),
                        $seeded->shuffle($operation, $cards),
                        "{$operation}, passe {$pass}",
                    );
                    continue;
                }
                self::assertSame(
                    $game->randomizerFor($operation)->getInt(0, $count - 1),
                    $seeded->pickOne($operation, $count),
                    "{$operation}, passe {$pass}",
                );
            }
        }

        self::assertSame($game->rngOperationCounts(), $seeded->operationCounts());
    }

    #[DataProvider('seeds')]
    public function testASecondOccurrenceDiffersFromTheFirstAndEqualsTheSecondCall(int $seed): void
    {
        $operation = RandomOperation::ShuffleMain->qualified(0);
        $cards = self::cards(20);
        $game = Boardgame::newDuel('m', 'A', 'B', rngSeed: $seed);
        $seeded = new SeededRandomOperations($seed);

        $first = $seeded->shuffle($operation, $cards);
        $second = $seeded->shuffle($operation, $cards);
        $game->randomizerFor($operation);

        self::assertNotSame($first, $second);
        self::assertSame($game->randomizerFor($operation)->shuffleArray($cards), $second);
        self::assertSame([$operation => 2], $seeded->operationCounts());
    }

    /**
     * Le tirage 115 servi AVANT le `Boardgame`, son compte rendu au constructeur comme la mise en
     * place le fait, puis une reprise depuis les compteurs du plateau : chaque occurrence suivante
     * reste celle de `randomizerFor()`.
     */
    #[DataProvider('seeds')]
    public function testTheTurnOrderDrawPrecedesTheGameAndInitialCountsResumeIt(int $seed): void
    {
        $turnOrder = RandomOperation::TurnOrder->qualified();
        $beforeTheGame = new SeededRandomOperations($seed);
        $first = $beforeTheGame->pickOne($turnOrder, 2);

        // La mise en place d'aujourd'hui (`RiftboundGameSetup::drawFirstPlayer()`).
        $setupDraw = (new Randomizer(new Mt19937(
            Boardgame::deriveSeed($seed, $turnOrder),
        )))->getInt(0, 1);
        self::assertSame($setupDraw, $first);
        self::assertSame([$turnOrder => 1], $beforeTheGame->operationCounts());

        $game = Boardgame::newDuel(
            'm',
            'A',
            'B',
            rngSeed: $seed,
            firstPlayerIndex: $first,
            rngOperationCounts: $beforeTheGame->operationCounts(),
        );
        $battlefield = RandomOperation::Battlefield->qualified(1);
        $game->randomizerFor($battlefield);

        $resumed = new SeededRandomOperations($seed, $game->rngOperationCounts());

        self::assertSame($game->randomizerFor($turnOrder)->getInt(0, 1), $resumed->pickOne($turnOrder, 2));
        self::assertSame($game->randomizerFor($battlefield)->getInt(0, 2), $resumed->pickOne($battlefield, 3));
        self::assertSame($game->rngOperationCounts(), $resumed->operationCounts());
    }

    public function testAPickAmongNothingIsRefusedAndConsumesNoOccurrence(): void
    {
        $seeded = new SeededRandomOperations(42);
        try {
            // @phpstan-ignore argument.type (le contrat dit `positive-int` : on vérifie le refus de qui le viole)
            $seeded->pickOne(RandomOperation::TurnOrder->qualified(), 0);
            self::fail('Un tirage parmi zéro possibilité doit être refusé.');
        } catch (\InvalidArgumentException) {
        }

        self::assertSame([], $seeded->operationCounts());
    }

    /** @return list<CardInstance> */
    private static function cards(int $count): array
    {
        $cards = [];
        for ($i = 0; $i < $count; ++$i) {
            $cards[] = new CardInstance("i-{$i}", 'ogn-001-298', 0, 0, ZoneId::MainDeck);
        }

        return $cards;
    }
}
