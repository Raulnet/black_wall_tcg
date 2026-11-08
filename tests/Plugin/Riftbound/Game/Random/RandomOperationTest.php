<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Random;

use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Random\RandomOperation;
use App\Plugin\Riftbound\Game\Random\RandomOperations;
use PHPUnit\Framework\TestCase;

/**
 * Task 1.8 — l'enum des opérations aléatoires n'est PAS une seconde liste : ses valeurs sont les
 * noms que le moteur écrit dans `rngOperationCounts`, et depuis la task 3.5 il est la seule liste —
 * les constantes `OP_*` de la mise en place et `Recycle::OPERATION` qu'il recopiait ont disparu.
 * Chaque chaîne est donc ÉPINGLÉE ici : un nom changé ferait diverger toutes les parties rejouées.
 */
final class RandomOperationTest extends TestCase
{
    public function testTheEnumIsExactlyTheEngineOperationNames(): void
    {
        $enum = array_map(static fn (RandomOperation $case): string => $case->value, RandomOperation::cases());
        sort($enum);

        self::assertSame(
            ['battlefield_selection', 'recycle', 'shuffle:main_deck', 'shuffle:rune_deck', 'turn_order'],
            $enum,
        );
    }

    public function testAQualifiedNameIsTheStringTheCallersBuild(): void
    {
        self::assertSame('shuffle:main_deck:0', RandomOperation::ShuffleMain->qualified(0));
        self::assertSame('shuffle:rune_deck:1', RandomOperation::ShuffleRune->qualified(1));
        self::assertSame('battlefield_selection:1', RandomOperation::Battlefield->qualified(1));
        self::assertSame('turn_order', RandomOperation::TurnOrder->qualified());
        self::assertSame('recycle:mulligan:0', RandomOperation::Recycle->qualified(PerformMulligan::REASON, 0));
        self::assertSame('recycle:burn_out:1', RandomOperation::Recycle->qualified(BurnOut::REASON, 1));
    }

    /** Fermé : deux formes, et une troisième attend un appelant qui la demande. */
    public function testTheContractIsClosedOnTwoOperations(): void
    {
        $methods = array_map(
            static fn (\ReflectionMethod $method): string => $method->getName(),
            (new \ReflectionClass(RandomOperations::class))->getMethods(),
        );

        self::assertSame(['shuffle', 'pickOne'], $methods);
    }
}
