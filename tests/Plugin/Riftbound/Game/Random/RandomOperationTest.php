<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Random;

use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Random\RandomOperation;
use App\Plugin\Riftbound\Game\Random\RandomOperations;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use PHPUnit\Framework\TestCase;

/**
 * Task 1.8 — l'enum des opérations aléatoires n'est PAS une seconde liste : ses valeurs sont les
 * noms que le moteur emploie déjà, et un nom composé se forme comme les appelants le forment.
 */
final class RandomOperationTest extends TestCase
{
    /**
     * Les constantes `OP_*` de la mise en place sont privées : la réflexion les lit sans toucher à
     * l'appelant, que le câblage (3.5) remplacera par l'enum.
     */
    public function testTheEnumIsExactlyTheEngineOperationNames(): void
    {
        $engine = [Recycle::OPERATION];
        foreach ((new \ReflectionClass(RiftboundGameSetup::class))->getConstants() as $name => $value) {
            if (str_starts_with($name, 'OP_')) {
                $engine[] = $value;
            }
        }
        sort($engine);

        $enum = array_map(static fn (RandomOperation $case): string => $case->value, RandomOperation::cases());
        sort($enum);

        self::assertSame($engine, $enum);
    }

    public function testAQualifiedNameIsTheStringTheCallersBuild(): void
    {
        $setup = new \ReflectionClass(RiftboundGameSetup::class);

        self::assertSame($setup->getConstant('OP_SHUFFLE_MAIN').':0', RandomOperation::ShuffleMain->qualified(0));
        self::assertSame($setup->getConstant('OP_SHUFFLE_RUNE').':1', RandomOperation::ShuffleRune->qualified(1));
        self::assertSame($setup->getConstant('OP_BATTLEFIELD').':1', RandomOperation::Battlefield->qualified(1));
        self::assertSame($setup->getConstant('OP_TURN_ORDER'), RandomOperation::TurnOrder->qualified());
        self::assertSame(
            sprintf('%s:%s:%d', Recycle::OPERATION, PerformMulligan::REASON, 0),
            RandomOperation::Recycle->qualified(PerformMulligan::REASON, 0),
        );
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
