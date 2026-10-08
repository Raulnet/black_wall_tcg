<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use PHPUnit\Framework\TestCase;

/**
 * **La CHARGE UTILE d'un fait** (task-98, schéma 1.42) — ce que le vocabulaire fermé refuse, et ce
 * qu'une clef ABSENTE dit.
 *
 * Le cas central est le dernier : `0` et « absente » ne disent pas la même chose, et c'est tout le
 * contrat. Un Conquer sans Combat n'assigne rien (clef absente, la condition ne part pas), un
 * Combat sans excédent porte `0` (clef mesurée) — les confondre ferait partir
 * « *if you assigned 3 or more* » sur un lieu vide le jour où la comparaison serait `>= 0`.
 */
final class EventFactsTest extends TestCase
{
    public function testAnUnknownKeyIsRefusedRatherThanIgnored(): void
    {
        $this->expectException(\ValueError::class);

        new EventFacts(['damage_prevented' => 3]);
    }

    public function testABooleanIsNotAnInteger(): void
    {
        // PHP convertirait `true` en `1` en silence : le garde du type est ce qui l'interdit.
        $this->expectException(\InvalidArgumentException::class);

        new EventFacts([EventFact::ExcessDamage->value => true]);
    }

    public function testAnUnknownCauseKindIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new EventFacts([EventFact::CauseKind->value => 'trap']);
    }

    public function testAnEmittedEventCarriesItsFactsThroughSerialization(): void
    {
        $facts = EventFacts::none()
            ->with(EventFact::ExcessDamage, 3)
            ->with(EventFact::AfterAttack, true)
            ->with(EventFact::CauseKind, ChainItemKind::Spell->value);

        $event = new EmittedEvent(GameEvent::Conquered, 1, 'bf0', ['u1'], $facts);
        $reread = EmittedEvent::fromArray($event->jsonSerialize());

        self::assertSame(3, $reread->facts->count(EventFact::ExcessDamage));
        self::assertTrue($reread->facts->flag(EventFact::AfterAttack));
        self::assertSame(ChainItemKind::Spell, $reread->facts->causeKind());
    }

    public function testAFactlessEventWritesNoKeyAtAll(): void
    {
        $event = new EmittedEvent(GameEvent::CardPlayed, 0, 'c1');

        self::assertArrayNotHasKey('facts', $event->jsonSerialize());
        self::assertTrue(EmittedEvent::fromArray($event->jsonSerialize())->facts->isEmpty());
    }

    public function testAChainItemCarriesTheFactsAndTheEnergyItPaid(): void
    {
        $item = new ChainItem(
            'u1',
            0,
            ChainItemKind::Ability,
            facts: EventFacts::none()->with(EventFact::EnergySpent, 4),
        );
        $item->recordEnergyPaid(2);

        $reread = ChainItem::fromArray($item->jsonSerialize());

        // Les deux ne parlent pas du même play : `facts` porte celui qui a fait PARTIR la capacité
        // (383), `energyPaid` ce que CET item a payé (444.1). Les ranger ensemble les confondrait.
        self::assertSame(4, $reread->facts->count(EventFact::EnergySpent));
        self::assertSame(2, $reread->energyPaid());
    }

    /** 206.1 (schéma 1.91, task-205) — le coût de base d'une activée voyage de l'item au fait, et se relit. */
    public function testTheBaseEnergyCostOfAnActivationSurvivesSerialization(): void
    {
        $item = new ChainItem(
            'gear',
            0,
            ChainItemKind::Ability,
            awaitsController: true,
            facts: EventFacts::none()->with(EventFact::BaseEnergyCost, 12),
        );

        self::assertSame(12, ChainItem::fromArray($item->jsonSerialize())->facts->count(EventFact::BaseEnergyCost));
        self::assertSame('206.1', EventFact::BaseEnergyCost->rule());

        $this->expectException(\InvalidArgumentException::class);
        new EventFacts([EventFact::BaseEnergyCost->value => -1]);
    }

    public function testAnAbsentKeyIsNotAZero(): void
    {
        $measured = EventFacts::none()->with(EventFact::ExcessDamage, 0);

        self::assertSame(0, $measured->count(EventFact::ExcessDamage));
        self::assertTrue($measured->has(EventFact::ExcessDamage));

        self::assertNull(EventFacts::none()->count(EventFact::ExcessDamage));
        self::assertFalse(EventFacts::none()->has(EventFact::ExcessDamage));
    }
}
