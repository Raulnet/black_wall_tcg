<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\TurnLedger;
use PHPUnit\Framework\TestCase;

/**
 * **383.1 / 383.1.b — le registre du tour, et le compte « avant celui-ci ».**
 *
 * Ce que ces cas tiennent est la propriété dont tout le reste de la task-75 dépend : un compte
 * porte sur ce qui s'est produit **avant** l'événement interrogé, dans l'ordre du registre. Une
 * lecture qui compterait tout le registre ferait qu'un « *the first time* » ne parte **jamais**
 * (il verrait toujours au moins lui-même), et une lecture par valeur ferait partir deux fois la
 * capacité sur deux morts simultanées — les deux extrémités de la même erreur.
 */
final class TurnLedgerTest extends TestCase
{
    public function testAnEmptyLedgerCountsNothing(): void
    {
        $ledger = new TurnLedger();
        $event = new EmittedEvent(GameEvent::MoveCompleted, 0, 'u1');

        self::assertSame(0, $ledger->occurrencesBefore($event, 'u1', null));
    }

    /**
     * « *The first time I move each turn* » (383.1) — le premier Move d'une unité en compte zéro
     * avant lui, le second en compte un.
     */
    public function testItCountsOnlyWhatCameBeforeForTheSameObject(): void
    {
        $ledger = new TurnLedger();

        $first = new EmittedEvent(GameEvent::MoveCompleted, 0, 'u1');
        $second = new EmittedEvent(GameEvent::MoveCompleted, 0, 'u1');
        $ledger->append($first);
        $ledger->append($second);

        self::assertSame(0, $ledger->occurrencesBefore($first, 'u1', null));
        self::assertSame(1, $ledger->occurrencesBefore($second, 'u1', null));
    }

    /**
     * **La portée par OBJET ne compte pas ce qui est arrivé à un autre** (383.4.a) : deux unités
     * qui bougent chacune une fois ont chacune leur « première fois ».
     */
    public function testAnotherObjectDoesNotCount(): void
    {
        $ledger = new TurnLedger();

        $other = new EmittedEvent(GameEvent::MoveCompleted, 0, 'u2');
        $mine = new EmittedEvent(GameEvent::MoveCompleted, 0, 'u1');
        $ledger->append($other);
        $ledger->append($mine);

        self::assertSame(0, $ledger->occurrencesBefore($mine, 'u1', null));
    }

    /**
     * **La portée par SIÈGE** — « *your second card each turn* », `reference.role: controller`.
     */
    public function testTheSeatScopeCountsWhatThatSeatDid(): void
    {
        $ledger = new TurnLedger();

        $mine = new EmittedEvent(GameEvent::CardPlayed, 0, 'c1');
        $theirs = new EmittedEvent(GameEvent::CardPlayed, 1, 'c2');
        $second = new EmittedEvent(GameEvent::CardPlayed, 0, 'c3');
        $ledger->append($mine);
        $ledger->append($theirs);
        $ledger->append($second);

        self::assertSame(1, $ledger->occurrencesBefore($second, null, 0), 'la carte adverse ne compte pas');
        self::assertSame(0, $ledger->occurrencesBefore($theirs, null, 1));
    }

    /** Un autre genre de fait ne compte pas : la 383.1 nomme « *a game action or event* ». */
    public function testAnotherEventDoesNotCount(): void
    {
        $ledger = new TurnLedger();

        $ledger->append(new EmittedEvent(GameEvent::CardPlayed, 0, 'u1'));
        $move = new EmittedEvent(GameEvent::MoveCompleted, 0, 'u1');
        $ledger->append($move);

        self::assertSame(0, $ledger->occurrencesBefore($move, 'u1', null));
    }

    /**
     * **383.1.b — deux faits SIMULTANÉS, et une seule « première fois ».**
     *
     * Deux unités amies meurent au même Combat Damage Step : les deux entrées sont indiscernables
     * champ pour champ, et c'est l'ORDRE du registre qui les sépare. La première en compte zéro
     * avant elle, la seconde en compte une — donc « *the first time a friendly unit dies each
     * turn* » ne part qu'une fois, sur le premier de la file.
     */
    public function testTwoSimultaneousFactsLeaveOnlyOneFirstTime(): void
    {
        $ledger = new TurnLedger();

        $firstDeath = new EmittedEvent(GameEvent::PermanentKilled, 0, 'u1');
        $secondDeath = new EmittedEvent(GameEvent::PermanentKilled, 0, 'u2');
        $ledger->append($firstDeath);
        $ledger->append($secondDeath);

        self::assertSame(0, $ledger->occurrencesBefore($firstDeath, null, 0));
        self::assertSame(1, $ledger->occurrencesBefore($secondDeath, null, 0));
    }

    /** Un tour qui finit remet l'ardoise à zéro, comme `$scoredThisTurn` (472). */
    public function testClearingEmptiesIt(): void
    {
        $ledger = new TurnLedger();
        $ledger->append(new EmittedEvent(GameEvent::CardPlayed, 0, 'c1'));

        $ledger->clear();

        self::assertSame([], $ledger->entries());
    }

    /**
     * La sérialisation est un aller-retour exact — c'est ce qui permet à un compte de survivre à
     * une reprise de snapshot, et donc à `Boardgame::SCHEMA_VERSION` de monter pour ça.
     */
    public function testItRoundTrips(): void
    {
        $ledger = new TurnLedger();
        $ledger->append(new EmittedEvent(GameEvent::MoveCompleted, 1, 'u1', ['bf0']));

        $payload = json_decode(json_encode($ledger, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);

        $rebuilt = TurnLedger::fromArray($payload);
        $entries = $rebuilt->entries();

        self::assertCount(1, $entries);
        self::assertSame(GameEvent::MoveCompleted, $entries[0]->event);
        self::assertSame(1, $entries[0]->seatIndex);
        self::assertSame('u1', $entries[0]->sourceInstanceId);
        self::assertSame(['bf0'], $entries[0]->participantInstanceIds);
    }

    /**
     * **La relecture LÈVE sur un événement inconnu**, la stance de `SuspensionStage::from()` : un
     * fait qu'un moteur plus récent sait crier ne doit pas disparaître d'un compte de la 383.1.
     */
    public function testAnUnknownEventThrows(): void
    {
        $this->expectException(\ValueError::class);

        TurnLedger::fromArray([['event' => 'nothing_like_this', 'seatIndex' => 0]]);
    }
}
