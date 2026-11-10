<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StockReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundLookahead;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **L'évaluateur et l'arbitre lisent le même plateau** (task E3/2.1) : `StockReader::flat()` depuis les faits publics
 * d'un siège (la projection masquée) égale `BattlefieldReadings::flat()` depuis la copie
 * (`RiftboundLookahead::battlefieldReadings()`), clef par clef, sur la partie de `PlayedSessionFixture` (Lux contre
 * Garen, graine 38).
 *
 * Les rangs 50 et 75, ceux que la 1.1 et la 1.2 ont lus, et en plus TOUS les rangs de la partie. Aucune carte n'y
 * est cachée, à aucun rang ni pour aucun siège : `battlefield_hidden` n'est comparé qu'à zéro contre zéro, et la
 * divergence possible des deux lectures (le contrôleur de la carte côté copie, celui du lieu côté projection, entre un
 * changement de contrôle et le Cleanup de la 323.6.a) n'est pas couverte ici — elle est à la task 3.1.
 */
final class StockReaderCrossReadingTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    public function testTheEvaluatorAndTheArbiterReadTheSameFlatVector(): void
    {
        $session = $this->playedSession(self::STEPS);
        $lookahead = static::getContainer()->get(RiftboundLookahead::class);
        \assert($lookahead instanceof RiftboundLookahead);
        $projection = static::getContainer()->get(RiftboundSessionProjection::class);
        \assert($projection instanceof RiftboundSessionProjection);
        $reader = new StockReader();

        $compared = 0;
        foreach ($session->getSnapshots() as $snapshot) {
            $board = Boardgame::fromArray($snapshot->getState());
            foreach ([0, 1] as $seat) {
                $facts = (new PublicFactsReader())->read($projection->project($session, $snapshot, $seat));
                $terms = $reader->read($facts, $seat);
                $where = sprintf('rank %d, seat %d', $snapshot->getSequence(), $seat);

                self::assertSame([], $reader->notAggregated($terms), $where);
                $copy = $lookahead->battlefieldReadings($board, $seat)->flat();
                self::assertSame($copy, $reader->flat($terms), $where);
                ++$compared;
            }
        }

        // les rangs que la 1.1 et la 1.2 ont lus sont dans la partie, et la comparaison a porté sur toute la partie
        self::assertGreaterThan(75, \count($session->getSnapshots()));
        self::assertGreaterThan(150, $compared);
    }
}
