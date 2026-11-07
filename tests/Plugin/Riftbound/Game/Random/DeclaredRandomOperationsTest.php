<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Random;

use App\Plugin\Riftbound\Exception\DeclaredOrderMismatch;
use App\Plugin\Riftbound\Exception\NoDeclaredOrder;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Random\DeclaredRandomOperations;
use App\Plugin\Riftbound\Game\Random\RandomOperation;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * Task 2.4 — la source de pioche déclarée : l'ordre écrit est appliqué, tout ce qui ne lui
 * correspond pas est refusé par son nom, et rien n'est jamais tiré.
 */
final class DeclaredRandomOperationsTest extends TestCase
{
    /** `cardId` → `publicCode`, dont une impression étoilée dont le code ne se dérive pas de l'id. */
    private const CODES = [
        'ogn-001-298' => 'OGN-001/298',
        'ogn-045-298' => 'OGN-045/298',
        'ogn-123-298' => 'OGN-123/298',
        'ogn-299-star-298' => 'OGN-299*/298',
    ];

    public function testADeclaredOrderIsAppliedAndCopiesKeepTheirReceivedOrder(): void
    {
        $operation = RandomOperation::ShuffleMain->qualified(0);
        $cards = [
            self::card('a', 'ogn-001-298'),
            self::card('b', 'ogn-123-298'),
            self::card('c', 'ogn-045-298'),
            self::card('d', 'ogn-123-298'),
            self::card('e', 'ogn-299-star-298'),
        ];
        $random = self::random([$operation => ['OGN-123', 'OGN-299*', 'ogn-001', 'OGN-123', 'OGN-045/298']]);

        $shuffled = $random->shuffle($operation, $cards);

        self::assertSame(['b', 'e', 'a', 'd', 'c'], array_map(
            static fn (CardInstance $card): string => $card->instanceId,
            $shuffled,
        ));
    }

    public function testAnOrderMissingACopyIsRefusedByName(): void
    {
        $operation = RandomOperation::ShuffleRune->qualified(1);
        $random = self::random([$operation => ['OGN-123', 'OGN-001']]);

        $refusal = self::mismatch(fn () => $random->shuffle($operation, [
            self::card('a', 'ogn-001-298'),
            self::card('b', 'ogn-123-298'),
            self::card('c', 'ogn-123-298'),
        ]));

        self::assertSame($operation, $refusal->operation);
        self::assertSame(['OGN-123'], $refusal->missing);
        self::assertSame([], $refusal->extra);
    }

    public function testAnOrderWithAnExtraCardIsRefusedByName(): void
    {
        $operation = RandomOperation::Recycle->qualified('mulligan', 0);
        $random = self::random([$operation => ['OGN-001', 'OGN-045', 'OGN-045']]);

        $refusal = self::mismatch(fn () => $random->shuffle($operation, [
            self::card('a', 'ogn-001-298'),
            self::card('b', 'ogn-045-298'),
        ]));

        self::assertSame([], $refusal->missing);
        self::assertSame(['OGN-045'], $refusal->extra);
    }

    public function testACardWithoutAKnownCodeIsRefused(): void
    {
        $operation = RandomOperation::ShuffleMain->qualified(0);
        $random = self::random([$operation => ['OGN-001']]);

        $this->expectException(DeclaredOrderMismatch::class);
        $random->shuffle($operation, [self::card('a', 'sfd-001-221')]);
    }

    public function testAnUndeclaredShuffleIsRefusedNeverSeeded(): void
    {
        $random = self::random(
            [RandomOperation::ShuffleMain->qualified(0) => ['OGN-001']],
            [RandomOperation::ShuffleMain->qualified(1) => 0],
        );

        try {
            // Déclarée comme un tirage, pas comme un mélange : toujours sans réponse.
            $random->shuffle(RandomOperation::ShuffleMain->qualified(1), [self::card('a', 'ogn-001-298')]);
            self::fail('Un mélange non déclaré doit être refusé.');
        } catch (NoDeclaredOrder $refusal) {
            self::assertSame('shuffle:main_deck:1', $refusal->operation);
        }
    }

    public function testADeclaredPickIsReturnedAndBothItsRefusals(): void
    {
        $battlefield = RandomOperation::Battlefield->qualified(0);
        $turnOrder = RandomOperation::TurnOrder->qualified();
        $random = self::random([], [$battlefield => 2, $turnOrder => 2, 'battlefield_selection:1' => -1]);

        self::assertSame(2, $random->pickOne($battlefield, 3));

        foreach ([[$turnOrder, 2], ['battlefield_selection:1', 3]] as [$operation, $count]) {
            try {
                $random->pickOne($operation, $count);
                self::fail("L'index déclaré de {$operation} est hors borne.");
            } catch (DeclaredOrderMismatch $refusal) {
                self::assertSame($operation, $refusal->operation);
            }
        }

        $this->expectException(NoDeclaredOrder::class);
        $random->pickOne(RandomOperation::ShuffleMain->qualified(0), 2);
    }

    public function testASecondOccurrenceOfAnOperationIsNotDeclarable(): void
    {
        $operation = RandomOperation::Recycle->qualified('mulligan', 0);
        $turnOrder = RandomOperation::TurnOrder->qualified();
        $random = self::random([$operation => ['OGN-001']], [$turnOrder => 1]);
        $cards = [self::card('a', 'ogn-001-298')];

        self::assertSame($cards, $random->shuffle($operation, $cards));
        self::assertSame(1, $random->pickOne($turnOrder, 2));

        foreach ([fn () => $random->shuffle($operation, $cards), fn () => $random->pickOne($turnOrder, 2)] as $call) {
            try {
                $call();
                self::fail('Une seconde occurrence doit être refusée.');
            } catch (NoDeclaredOrder $refusal) {
                self::assertSame(1, $refusal->occurrence);
                self::assertStringContainsString('not declarable yet', $refusal->getMessage());
            }
        }
    }

    public function testNoSeedIsHeldByTheClass(): void
    {
        $properties = (new \ReflectionClass(DeclaredRandomOperations::class))->getProperties();

        self::assertNotSame([], $properties);
        foreach ($properties as $property) {
            $type = (string) $property->getType();
            self::assertStringNotContainsStringIgnoringCase('Random\\', $type, $property->getName());
            self::assertStringNotContainsStringIgnoringCase('seed', $property->getName());
        }
    }

    /**
     * @param array<string, list<string>> $orders
     * @param array<string, int>          $picks
     */
    private static function random(array $orders, array $picks = []): DeclaredRandomOperations
    {
        return new DeclaredRandomOperations($orders, $picks, self::CODES);
    }

    private static function mismatch(callable $call): DeclaredOrderMismatch
    {
        try {
            $call();
        } catch (DeclaredOrderMismatch $refusal) {
            return $refusal;
        }
        self::fail('Un ordre déclaré qui ne correspond pas doit être refusé.');
    }

    private static function card(string $instanceId, string $cardId): CardInstance
    {
        return new CardInstance($instanceId, $cardId, 0, 0, ZoneId::MainDeck);
    }
}
