<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\MainPhase;

use App\Plugin\Riftbound\Game\Decision\MainPhase\FirstPlayThenFirstMovePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OrderedMainPhasePolicy;
use PHPUnit\Framework\TestCase;

/**
 * Le SECOND aveu de Main Phase — celui qui active (377, 378), et ses **deux ordres**.
 *
 * Chaque test tient une moitié du nom, comme pour `FirstPlayThenFirstMovePolicyTest` : le nom est
 * ce que `session_decisions.decided_by` consigne, donc deux parties sous deux ordres ne doivent pas
 * pouvoir se confondre après coup.
 */
final class OrderedMainPhasePolicyTest extends TestCase
{
    /** **`first_play`** — les deux ordres commencent par la carte, comme le défaut. */
    public function test_both_orders_take_a_play_before_anything_else(): void
    {
        $view = $this->view(
            [MainPhaseActionKind::Pass, 'pass'],
            [MainPhaseActionKind::Activate, 'activate:p0:board-1:0:0'],
            [MainPhaseActionKind::Move, 'move:p0:board-1:0:battlefield:0'],
            [MainPhaseActionKind::Play, 'play:p0:main-2:0'],
        );

        self::assertSame('play:p0:main-2:0', OrderedMainPhasePolicy::activateBeforeMove()->choose($view));
        self::assertSame('play:p0:main-2:0', OrderedMainPhasePolicy::moveBeforeActivate()->choose($view));
    }

    /**
     * **L'ORDRE est ce que les deux noms séparent**, et il décide lequel des deux gestes une unité
     * fait dans son tour : la 144.2 fait de l'épuisement le coût du Move, donc une unité qui a
     * activé ne bouge plus, et réciproquement ({@see OrderedMainPhasePolicy} `#deux-ordres`).
     */
    public function test_the_order_decides_between_an_activation_and_a_move(): void
    {
        $view = $this->view(
            [MainPhaseActionKind::Pass, 'pass'],
            [MainPhaseActionKind::Move, 'move:p0:board-1:0:battlefield:0'],
            [MainPhaseActionKind::Activate, 'activate:p0:board-1:0:0'],
        );

        self::assertSame(
            'activate:p0:board-1:0:0',
            OrderedMainPhasePolicy::activateBeforeMove()->choose($view),
            'la position dans la liste ne décide pas, le genre si',
        );
        self::assertSame(
            'move:p0:board-1:0:battlefield:0',
            OrderedMainPhasePolicy::moveBeforeActivate()->choose($view),
        );
    }

    /** **La première activation énumérée**, jamais la deuxième ni la « meilleure ». */
    public function test_it_takes_the_first_offered_activation(): void
    {
        $chosen = OrderedMainPhasePolicy::activateBeforeMove()->choose($this->view(
            [MainPhaseActionKind::Pass, 'pass'],
            [MainPhaseActionKind::Activate, 'activate:p0:board-1:0:0'],
            [MainPhaseActionKind::Activate, 'activate:p0:board-2:0:0'],
        ));

        self::assertSame('activate:p0:board-1:0:0', $chosen);
    }

    /**
     * **Le `#sans-add` est repris tel quel** : hors d'un paiement, épuiser une rune ne fait que
     * remplir un Rune Pool que la 316.3 videra. Une activation (377) n'est pas un `[Add]` (429.2),
     * et confondre les deux prendrait pour un remplissage de pool un geste que l'adversaire peut
     * contrer.
     */
    public function test_neither_order_ever_takes_an_add_or_an_undo(): void
    {
        $view = $this->view(
            [MainPhaseActionKind::Pass, 'pass'],
            [MainPhaseActionKind::Add, 'add:exhaust:p0:rune-1:0'],
            [MainPhaseActionKind::Undo, 'add:ready:p0:rune-1:0'],
        );

        self::assertNull(OrderedMainPhasePolicy::activateBeforeMove()->choose($view));
        self::assertNull(OrderedMainPhasePolicy::moveBeforeActivate()->choose($view));
    }

    /** **`null` est la 305**, et jamais l'identifiant du Pass. */
    public function test_it_ends_the_phase_when_only_the_pass_is_offered(): void
    {
        $view = $this->view([MainPhaseActionKind::Pass, 'pass']);

        self::assertNull(OrderedMainPhasePolicy::activateBeforeMove()->choose($view));
        self::assertNull(OrderedMainPhasePolicy::moveBeforeActivate()->choose($view));
    }

    /** Les noms sont ce que le journal consigne : ils ne bougent pas sans que la mesure bouge. */
    public function test_the_two_names_are_the_admissions(): void
    {
        self::assertSame('first_play_activate_move', OrderedMainPhasePolicy::activateBeforeMove()->name());
        self::assertSame('first_play_move_activate', OrderedMainPhasePolicy::moveBeforeActivate()->name());
    }

    /**
     * **La liste est FERMÉE des deux côtés** — le catalogue résout exactement ce que `names()`
     * déclare, et rien de plus ({@see MainPhasePolicyCatalog} `#jamais-deux-listes`).
     */
    public function test_the_catalog_resolves_exactly_the_names_it_declares(): void
    {
        $catalog = new MainPhasePolicyCatalog();

        self::assertSame(
            ['first_play_then_first_move', 'first_play_activate_move', 'first_play_move_activate'],
            $catalog->names(),
        );

        foreach ($catalog->names() as $name) {
            self::assertSame($name, $catalog->fromName($name)?->name(), $name);
        }

        self::assertNull($catalog->fromName('deck_plan'), 'un profil n\'est pas une politique');
        self::assertNull($catalog->fromName('first_play_then_first_activate'));
    }

    /** Le défaut est dans le catalogue sous son nom — c'est ce qui le rend mesurable à côté. */
    public function test_the_current_default_is_in_the_catalog(): void
    {
        self::assertInstanceOf(
            FirstPlayThenFirstMovePolicy::class,
            (new MainPhasePolicyCatalog())->fromName(FirstPlayThenFirstMovePolicy::NAME),
        );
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
