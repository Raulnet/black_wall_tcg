<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\SubjectCondition;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **424.1.a / 359.3.e.13 — l'état Stunned lu AU MOMENT du fait** (schéma 1.57, task-148) : le Kill
 * le note avant que `moveTo()` ne le fasse tomber, et le look-back le relit dans la charge utile
 * (`EventFact` `#stunned`, `SubjectCondition` `#note-par-le-fait`).
 */
final class StunnedAtTheMomentOfTheFactTest extends TestCase
{
    public function test_the_kill_records_a_stunned_victim_and_only_a_stunned_one(): void
    {
        $game = Boardgame::newDuel('m-148-solari', 'Alice', 'Bo', rngSeed: 148);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone)),
        ]);
        $stunned = new CardInstance('p1:stunned', 'a-unit', 1, 1, ZoneId::Battlefield);
        $calm = new CardInstance('p1:calm', 'a-unit', 1, 1, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($stunned);
        $game->battlefieldAt(0)->units->add($calm);
        $stunned->stun();

        $kill = new Kill(new ZoneTransfer());
        $kill->byInstruction($game, $stunned);
        $kill->byInstruction($game, $calm);

        $facts = [];
        foreach ($game->drainEvents() as $event) {
            if ($event->event === GameEvent::PermanentKilled) {
                $facts[(string) $event->sourceInstanceId] = $event->facts;
            }
        }

        self::assertTrue($facts['p1:stunned']->flag(EventFact::Stunned), '424.1.a — noté avant le déplacement');
        self::assertFalse($facts['p1:calm']->has(EventFact::Stunned), 'ABSENTE quand l’objet ne l’était pas');
        self::assertFalse($stunned->isStunned(), '124.1 — l’instance l’a perdu au Trash');

        self::assertTrue(SubjectCondition::Stunned->admits($stunned, $facts['p1:stunned']), 'le look-back relit le fait');
        self::assertFalse(SubjectCondition::Stunned->admits($calm, $facts['p1:calm']));
    }

    public function test_only_a_kill_records_the_state(): void
    {
        self::assertTrue(SubjectCondition::Stunned->isRecordedByTheFact([GameEvent::PermanentKilled]));
        // 705 (task-157, schéma 1.65) — le Buff est noté par le Kill comme l'état Stunned.
        self::assertTrue(SubjectCondition::Buffed->isRecordedByTheFact([GameEvent::PermanentKilled]), '705');
        self::assertFalse(SubjectCondition::Buffed->isRecordedByTheFact([GameEvent::LeftBoard]), '319.6 — pas noté');
    }

    public function test_the_fact_is_a_boolean(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        EventFacts::fromArray(['stunned' => 1]);
    }
}
