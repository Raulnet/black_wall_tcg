<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\MainPhase;

use App\Plugin\Riftbound\Game\Decision\MainPhase\FirstPlayThenFirstMovePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use PHPUnit\Framework\TestCase;

/**
 * Ce que la politique de Main Phase par défaut décide — **les trois choix que son nom avoue**.
 *
 * Chaque test tient une moitié du nom, ce qui est le point : `first_play_then_first_move` est une
 * promesse consignée dans `session_decisions.decided_by`, et une promesse qu'aucun test ne tient est
 * une mesure qu'on ne peut pas relire.
 */
final class FirstPlayThenFirstMovePolicyTest extends TestCase
{
    /** **`first_play`** — la première carte énumérée, jamais la deuxième ni la « meilleure ». */
    public function test_it_takes_the_first_offered_play(): void
    {
        $chosen = (new FirstPlayThenFirstMovePolicy())->choose($this->view(
            [MainPhaseActionKind::Pass, 'pass'],
            [MainPhaseActionKind::Play, 'play:p0:main-1:0'],
            [MainPhaseActionKind::Play, 'play:p0:main-2:0'],
        ));

        self::assertSame('play:p0:main-1:0', $chosen);
    }

    /**
     * **`then_first_move`** — et la destination fait partie du choix, puisque la 144.4 en offre
     * plusieurs et que chaque couple (unité, destination) est une action distincte.
     */
    public function test_it_takes_the_first_offered_move_when_nothing_can_be_played(): void
    {
        $chosen = (new FirstPlayThenFirstMovePolicy())->choose($this->view(
            [MainPhaseActionKind::Pass, 'pass'],
            [MainPhaseActionKind::Move, 'move:p0:main-1:0:battlefield:0'],
            [MainPhaseActionKind::Move, 'move:p0:main-1:0:battlefield:1'],
        ));

        self::assertSame('move:p0:main-1:0:battlefield:0', $chosen);
    }

    /**
     * **L'ordre** — jouer passe avant bouger, et le motif est mécanique
     * (`FirstPlayThenFirstMovePolicy` `#ordre`) : un Move peut stager un Combat qui gèle le tour
     * (335, 144.1.c) et empêcher de jouer, l'inverse n'arrive jamais.
     */
    public function test_a_play_comes_before_a_move(): void
    {
        $chosen = (new FirstPlayThenFirstMovePolicy())->choose($this->view(
            [MainPhaseActionKind::Pass, 'pass'],
            [MainPhaseActionKind::Move, 'move:p0:main-1:0:battlefield:0'],
            [MainPhaseActionKind::Play, 'play:p0:main-2:0'],
        ));

        self::assertSame('play:p0:main-2:0', $chosen, 'la position dans la liste ne décide pas, le genre si');
    }

    /**
     * **`null` est la 305**, et jamais l'identifiant du Pass : l'appelant a besoin de distinguer
     * « finir la phase » de « jouer cette action-ci » (`MainPhasePolicy::choose()` `#null`).
     */
    public function test_it_ends_the_phase_when_only_the_pass_is_offered(): void
    {
        $chosen = (new FirstPlayThenFirstMovePolicy())->choose($this->view([MainPhaseActionKind::Pass, 'pass']));

        self::assertNull($chosen);
    }

    /**
     * **Elle n'active jamais une capacité `[Add]`** (`#sans-add`) : hors d'un paiement, épuiser une
     * rune ne fait que remplir un Rune Pool que la 316.3 videra, et `PaymentSolver` épuise déjà ce
     * qu'il faut au moment de payer.
     */
    public function test_it_never_takes_an_add_ability(): void
    {
        $chosen = (new FirstPlayThenFirstMovePolicy())->choose($this->view(
            [MainPhaseActionKind::Pass, 'pass'],
            [MainPhaseActionKind::Add, 'add:exhaust:p0:rune-1:0'],
            [MainPhaseActionKind::Add, 'add:recycle:p0:rune-1:0'],
        ));

        self::assertNull($chosen, 'passer plutôt que de brûler une ressource pour rien');
    }

    /** Le nom est ce que le journal consigne : il ne bouge pas sans que la mesure bouge. */
    public function test_the_name_is_the_admission(): void
    {
        self::assertSame('first_play_then_first_move', (new FirstPlayThenFirstMovePolicy())->name());
    }

    /** @param array{0: MainPhaseActionKind, 1: string} ...$actions */
    private function view(array ...$actions): MainPhaseView
    {
        return new MainPhaseView(0, array_values(array_map(
            static fn (array $a): OfferedAction => new OfferedAction($a[1], $a[0], '410.1'),
            $actions,
        )));
    }
}
