<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\MainPhase;

use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use App\Plugin\Riftbound\Game\Decision\MainPhase\TakesOfferedDiscount;
use PHPUnit\Framework\TestCase;

/** task-219 — l'aveu « la forme remisée si elle est offerte » (356.4.a). */
final class TakesOfferedDiscountTest extends TestCase
{
    public function test_the_discounted_form_of_the_same_gesture_is_taken(): void
    {
        $view = new MainPhaseView(0, [
            new OfferedAction('nue', MainPhaseActionKind::Play, '355', [], 'p0:gear', 'base'),
            new OfferedAction('other', MainPhaseActionKind::Play, '355', [], 'p0:other', 'base', true),
            new OfferedAction('remise', MainPhaseActionKind::Play, '356.4.a', [], 'p0:gear', 'base', true),
        ]);

        self::assertSame('remise', TakesOfferedDiscount::formOf($view, 'nue'));
        self::assertNull(TakesOfferedDiscount::formOf($view, 'remise'), 'déjà la forme remisée');
    }

    public function test_nothing_changes_without_a_discounted_twin(): void
    {
        $view = new MainPhaseView(0, [
            new OfferedAction('nue', MainPhaseActionKind::Play, '355', [], 'p0:gear', 'base'),
            new OfferedAction('ailleurs', MainPhaseActionKind::Play, '356.4.a', [], 'p0:gear', 'battlefield:0', true),
            new OfferedAction('move', MainPhaseActionKind::Move, '144', [], 'p0:gear', 'base'),
        ]);

        self::assertNull(TakesOfferedDiscount::formOf($view, 'nue'), 'une autre Location n’est pas le même geste');
        self::assertNull(TakesOfferedDiscount::formOf($view, 'move'));
        self::assertNull(TakesOfferedDiscount::formOf($view, 'absent'));
    }
}
