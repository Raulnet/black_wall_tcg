<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\SeatRequest;
use App\Plugin\Riftbound\Exception\DeclaredBehaviourOnSessionPath;
use App\Plugin\Riftbound\Service\GameSetup\DeclaredBehaviourGuard;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStartGameSession;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Garde (c) de la task 3.6 au service que tout le chemin de session traverse — `RiftboundStartGameSession`,
 * appelé par `POST /api/sessions`, `riftbound:game:init` et `riftbound:game:measure` : un siège déclaré y est
 * refusé AVANT toute écriture, quelle que soit la liste fermée que l'appelant a consultée ou non.
 */
final class DeclaredBehaviourGuardTest extends KernelTestCase
{
    /** @return iterable<string, array{string}> */
    public static function declared(): iterable
    {
        yield 'bare family' => ['declared'];
        yield 'declared answers' => ['declared:pass,play:a'];
        yield 'declared keep' => ['declared:none'];
        yield 'behind the plan prefix' => ['deck_plan:declared:pass'];
    }

    #[DataProvider('declared')]
    public function test_the_session_path_refuses_a_declared_seat_before_writing(string $behaviour): void
    {
        $start = static::getContainer()->get(RiftboundStartGameSession::class);
        \assert($start instanceof RiftboundStartGameSession);

        try {
            // Deux listes vides : le refus tombe avant qu'on en lise une.
            $seats = [0 => SeatRequest::human(0, new Deck()), 1 => SeatRequest::cpu(1, $behaviour, new Deck())];
            $start->start(new Game(), $seats, 5, 'm');
            self::fail('A declared seat must never reach game_sessions.');
        } catch (DeclaredBehaviourOnSessionPath $refusal) {
            self::assertSame(DeclaredBehaviourOnSessionPath::RULE, $refusal->rule);
            self::assertStringContainsString(sprintf('"%s"', $behaviour), $refusal->getMessage());
        }
    }

    /** @return iterable<string, array{?string}> */
    public static function notDeclared(): iterable
    {
        yield 'human' => [null];
        yield 'default' => ['deck_plan'];
        yield 'named main phase' => ['deck_plan:first_play_activate_move'];
        yield 'scored' => ['best_score:uniform'];
        // Nommé dans la fiche 3.6 : les positions nues précèdent E1 et laissent la partie rejouable.
        yield 'bare hand positions' => ['0,2'];
    }

    #[DataProvider('notDeclared')]
    public function test_everything_else_passes(?string $behaviour): void
    {
        DeclaredBehaviourGuard::assertNotDeclared(1, $behaviour);

        $this->addToAssertionCount(1);
    }
}
