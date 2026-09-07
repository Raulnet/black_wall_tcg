<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Delayed;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Trigger\PendingTrigger;
use PHPUnit\Framework\TestCase;

/**
 * **390.2 / 392 — le PORTEUR d'un déclencheur retardé : un Chain Item sans source** (task-90).
 *
 * ```
 * 392. Delayed Abilities are not associated with Units or Gear; they are created by other
 *      Abilities or Spells. As such they are executed when their condition and/or specified time
 *      occurs regardless of whether the source of the Delayed Ability is still on the board or
 *      not.
 * ```
 *
 * Ces tests portent sur le **contrat de l'état** (schéma 1.39) et sur les invariants qui le
 * gardent, jamais sur la grammaire — celle-ci a ses propres tests, sur des nœuds du corpus.
 */
final class DelayedTriggerTest extends TestCase
{
    /**
     * **Un item RETARDÉ fait l'aller-retour**, recette comprise, et sans source.
     */
    public function test_a_delayed_chain_item_round_trips_with_its_recipe(): void
    {
        $item = new ChainItem(
            instanceId: null,
            controllerIndex: 1,
            kind: ChainItemKind::Ability,
            delayedAddress: new EffectAddress('unl-073-219', AbilitySection::RulesText, 0, []),
            delayedStepIndex: 1,
        );

        $read = ChainItem::fromArray(json_decode(json_encode($item, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR));

        self::assertNull($read->instanceId, '392 — une capacité retardée n’a aucune source');
        $address = $read->delayedAddress ?? self::fail('390.2 — la recette accompagne l’item');
        self::assertSame('unl-073-219', $address->cardId);
        self::assertSame(0, $address->abilityIndex);
        self::assertSame(1, $read->delayedStepIndex);
    }

    /**
     * **Un état 1.38 se relit EXACTEMENT** : tout item de la Chain y avait une source.
     */
    public function test_a_1_38_item_reads_as_having_a_source(): void
    {
        $read = ChainItem::fromArray([
            'instanceId' => 'p0:spell:0',
            'controllerIndex' => 0,
            'kind' => 'spell',
            'status' => 'pending',
        ]);

        self::assertSame('p0:spell:0', $read->instanceId);
        self::assertNull($read->delayedAddress, '1.38 — aucune capacité retardée ne pouvait partir');
        self::assertNull($read->delayedStepIndex);
    }

    /** **392 — un item sans source qui ne serait pas une capacité retardée est un item MUET.** */
    public function test_an_item_with_neither_a_source_nor_a_recipe_is_refused(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Rule 392');

        new ChainItem(instanceId: null, controllerIndex: 0, kind: ChainItemKind::Ability);
    }

    /** **La recette arrive ENTIÈRE ou pas du tout** — une adresse sans rang ne se relit pas. */
    public function test_half_a_recipe_is_refused(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Rule 390.2');

        new ChainItem(
            instanceId: null,
            controllerIndex: 0,
            kind: ChainItemKind::Ability,
            delayedAddress: new EffectAddress('unl-073-219', AbilitySection::RulesText, 0, []),
        );
    }

    /** **Un `PendingTrigger` retardé porte la même recette**, et fait l'aller-retour avec. */
    public function test_a_pending_trigger_carries_the_recipe(): void
    {
        $trigger = new PendingTrigger(
            instanceId: null,
            seatIndex: 1,
            abilityIndex: null,
            section: AbilitySection::RulesText,
            event: 'permanent_killed',
            delayedAddress: new EffectAddress('unl-095-219', AbilitySection::RulesText, 0, []),
            delayedStepIndex: 1,
        );

        $read = PendingTrigger::fromArray(
            json_decode(json_encode($trigger, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
        );

        self::assertNull($read->instanceId);
        self::assertSame('unl-095-219', $read->delayedAddress?->cardId);
        self::assertSame(1, $read->delayedStepIndex);
        self::assertSame(1, $read->seatIndex, '392 / 740.1.a — le contrôleur est celui de l’ENTRÉE');
    }

    /**
     * **317.2.c — le filtre d'expiration, et ce qu'il ne referme PAS** (`DelayedWindow`
     * `#deux-valeurs`).
     *
     * Une fenêtre qui traverse un tour est la seule chose que ce pas doit laisser en place ; tant
     * que l'énumération n'avait qu'une valeur, la comparaison aurait été une tautologie.
     */
    public function test_only_a_this_turn_window_expires_at_the_cleanup(): void
    {
        $board = Boardgame::newDuel('m-delayed', 'Alice', 'Bo', rngSeed: 3);

        $board->addDelayedAbility(
            0,
            new EffectAddress('ogn-289-298', AbilitySection::RulesText, 0, []),
            0,
            DelayedWindow::ThisTurn,
            DelayedQuantifier::First,
        );
        $crossing = $board->addDelayedAbility(
            0,
            new EffectAddress('unl-050-219', AbilitySection::RulesText, 0, []),
            0,
            DelayedWindow::UntilNextMainPhase,
            DelayedQuantifier::First,
        );

        $expired = $board->expireDelayedAbilities();

        self::assertCount(1, $expired, '317.2.c — seule la fenêtre du TOUR tombe');
        self::assertSame(
            [$crossing->id],
            array_map(static fn ($entry): string => $entry->id, $board->delayedAbilities()),
            '390.2 — « at the start of your next Main Phase » traverse le ménage de fin de tour',
        );
    }
}
