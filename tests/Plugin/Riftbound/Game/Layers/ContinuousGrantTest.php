<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use PHPUnit\Framework\TestCase;

/**
 * **La cohérence d'un accord continu** (`ContinuousGrant` `#coherence`) — quatre façons de ranger
 * un accord dans la mauvaise couche, et quatre refus bruyants.
 *
 * C'est `ActiveEffectTest` transposé à la donnée **dérivée**, et le motif est le même : un objet
 * incohérent serait ignoré par les deux boucles du résolveur, **sans erreur et sans trace** — la
 * couche Ability compare par `===` contre `MightKeyword::cases()`, l'Arithmetic compare une
 * opération, donc un accord mal rangé ne déclencherait aucune des deux et rendrait simplement une
 * Might trop basse.
 */
final class ContinuousGrantTest extends TestCase
{
    /** 479.4 — une hausse d'Arithmetic, la forme des quinze « *I have +X [M]* » du corpus. */
    public function test_an_arithmetic_grant_is_built(): void
    {
        $grant = new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 2);

        self::assertSame(2, $grant->amount);
        self::assertNull($grant->keyword);
    }

    /** 479.3 / 807.1.a — un mot-clef de Might porte son X. */
    public function test_a_might_keyword_grant_carries_its_value(): void
    {
        $grant = new ContinuousGrant(
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            MightKeyword::Assault,
            3,
        );

        self::assertSame(MightKeyword::Assault, $grant->keyword);
    }

    /** 810.2 — un mot-clef redondant n'a pas de grandeur, donc son montant est 0. */
    public function test_a_redundant_keyword_grant_carries_no_value(): void
    {
        $grant = new ContinuousGrant(
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            MoveKeyword::Ganking,
            0,
        );

        self::assertSame(0, $grant->amount);
    }

    /** 479 — un `grant_keyword` rangé en Arithmetic serait lu par personne. */
    public function test_a_grant_keyword_cannot_sit_in_arithmetic(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Rule 477');

        new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::GrantKeyword, MightKeyword::Assault, 1);
    }

    /** 479.3 — une hausse rangée dans la couche Ability serait sommée deux fois, ou jamais. */
    public function test_an_increase_cannot_sit_in_the_ability_layer(): void
    {
        $this->expectException(\LogicException::class);

        new ContinuousGrant(EffectLayer::Ability, ModifierOperation::Increase, null, 2);
    }

    /** 479.3 — un `grant_keyword` sans mot-clef n'accorde rien, et ne le dit pas. */
    public function test_a_grant_keyword_without_a_keyword_is_refused(): void
    {
        $this->expectException(\LogicException::class);

        new ContinuousGrant(EffectLayer::Ability, ModifierOperation::GrantKeyword, null, 1);
    }

    /** 810.2 — un X sur une famille redondante entrerait dans une somme que la 807.2 lui refuse. */
    public function test_a_redundant_keyword_with_a_value_is_refused(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('redundant');

        new ContinuousGrant(EffectLayer::Ability, ModifierOperation::GrantKeyword, MoveKeyword::Ganking, 2);
    }

    /**
     * **479.4.e — le sens est l'opération, jamais le signe** (`ModifierOperation` `#pas-un-signe`).
     *
     * Un montant négatif rangé sous `Increase` serait une baisse appliquée dans la sous-couche des
     * hausses, c'est-à-dire au mauvais moment de la 479.4.e — invisible sur une somme, faux dès
     * qu'une limitation lira la valeur intermédiaire.
     */
    public function test_a_negative_amount_is_refused(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('477.3.e');

        new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Decrease, null, -2);
    }
}
