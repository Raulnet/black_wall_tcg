<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Action\Attach;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **435 — la Game Action Attach**, ses deux issues et ce qu'elle refuse de toucher.
 *
 * Ce que ces tests tiennent que rien d'autre ne tient : le **booléen** de la 435.1.g (attacher à son
 * porteur courant ne fait rien), le détachement gratuit de la 435.1.f, et la 435.5 — « *does not
 * modify either card's state except…* », dont l'exemple du règlement est repris tel quel.
 */
final class AttachTest extends TestCase
{
    /** 435 — le geste est crié, et il porte la carte ATTACHÉE. */
    public function test_the_event_is_emitted_and_carries_the_attached_card(): void
    {
        $game = $this->board();
        $unit = $this->cardAtBase($game, 'u-1');
        $gear = $this->cardAtBase($game, 'g-1');

        self::assertTrue((new Attach())->perform($game, 1, $gear, $unit));

        $events = $game->drainEvents();
        self::assertCount(1, $events);
        self::assertSame(GameEvent::Attached, $events[0]->event);
        self::assertSame('g-1', $events[0]->sourceInstanceId, 'l’ATTACHÉ, pas le porteur');
        self::assertSame(1, $events[0]->seatIndex, 'le siège qui exécute');
    }

    /**
     * **435.1.g / 435.1.i — attacher à son porteur COURANT ne fait rien, et ne crie rien.**
     *
     * C'est le troisième geste de ce moteur dont le fait ne se produit pas à chaque appel, après
     * `Buff::place()` et `Buff::spend()`. Le booléen **est** la règle : un cri inconditionnel ferait
     * partir un « *when you equip me* » une seconde fois sur une attache qui n'a pas bougé.
     */
    public function test_attaching_to_the_current_top_most_does_nothing(): void
    {
        $game = $this->board();
        $unit = $this->cardAtBase($game, 'u-1');
        $gear = $this->cardAtBase($game, 'g-1');

        (new Attach())->perform($game, 0, $gear, $unit);
        $game->drainEvents();

        self::assertFalse((new Attach())->perform($game, 0, $gear, $unit), 'rule 435.1.g');
        self::assertSame([], $game->drainEvents(), 'rule 435.1.i : « nothing additional happens »');
        self::assertSame('u-1', $gear->attachedToInstanceId(), 'et le lien tient toujours');
    }

    /**
     * **435.1.f — attacher à un NOUVEAU porteur détache du précédent**, sans geste à écrire.
     *
     * La 718.5.d borne le lien à un seul Top-Most, donc réécrire le champ **est** le détachement
     * (`CardInstance::attachTo()`). Ce test est ce qui vérifie qu'aucun second lien ne subsiste.
     */
    public function test_attaching_to_a_new_top_most_detaches_from_the_old(): void
    {
        $game = $this->board();
        $first = $this->cardAtBase($game, 'u-1');
        $second = $this->cardAtBase($game, 'u-2');
        $gear = $this->cardAtBase($game, 'g-1');

        (new Attach())->perform($game, 0, $gear, $first);
        (new Attach())->perform($game, 0, $gear, $second);

        self::assertSame('u-2', $gear->attachedToInstanceId());
        self::assertSame([], $game->attachedTo('u-1'), 'rule 435.1.f : le premier n’a plus rien');
        self::assertSame([$gear], $game->attachedTo('u-2'));
    }

    /**
     * **435.4 — la Location de l'attaché devient celle du porteur**, et 435.4.a : ce n'est pas un Move.
     *
     * Le gear part de la Base et rejoint le Battlefield où l'unité se trouve. Rien ne passe par
     * `StandardMove`, donc aucun `move_completed` (455) n'est crié — la seule chose dans la file est
     * l'attache elle-même.
     */
    public function test_the_attached_card_joins_the_top_most_location(): void
    {
        $game = $this->board();
        $unit = new CardInstance('u-1', 'c-unit', 0, 0, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($unit);
        $gear = $this->cardAtBase($game, 'g-1');

        (new Attach())->perform($game, 0, $gear, $unit);

        self::assertSame(ZoneId::Battlefield, $gear->zone());
        self::assertTrue($game->battlefieldAt(0)->units->contains('g-1'), 'rule 435.4');
        self::assertFalse($game->player(0)->base->contains('g-1'), 'il a quitté la Base');

        $events = $game->drainEvents();
        self::assertCount(1, $events, 'rule 435.4.a : aucun move_completed');
        self::assertSame(GameEvent::Attached, $events[0]->event);
    }

    /**
     * **435.5 — rien d'autre ne bouge**, et le règlement donne l'exemple : « *An exhausted equipment
     * being attached to a unit does not ready the equipment.* »
     *
     * La 719.4 le dit depuis l'autre bout — les deux états d'épuisement sont indépendants —, donc le
     * gear épuisé le reste et l'unité prête aussi.
     */
    public function test_attaching_does_not_touch_any_other_state(): void
    {
        $game = $this->board();
        $unit = $this->cardAtBase($game, 'u-1');
        $gear = $this->cardAtBase($game, 'g-1');
        $gear->setExhausted(true);
        $unit->markDamage(2);

        (new Attach())->perform($game, 0, $gear, $unit);

        self::assertTrue($gear->isExhausted(), 'rule 435.5, l’exemple du règlement');
        self::assertFalse($unit->isExhausted(), 'rule 719.4 : deux états distincts');
        self::assertSame(2, $unit->damage(), 'les dégâts marqués ne bougent pas');
    }

    /**
     * **719.3 — la Base du PORTEUR, jamais celle de l'attaché.**
     *
     * La 718.5.e autorise un contrôleur différent (« *Attached cards may have different Controllers
     * from their Top-Most card* ») et la 719.3 parle de **location** : renvoyer le gear à sa propre
     * Base le séparerait de l'unité à laquelle il reste attaché. Le contrôle, lui, ne bouge pas
     * (718.5.f).
     */
    public function test_an_enemy_gear_joins_the_base_of_the_unit_it_equips(): void
    {
        $game = $this->board();
        $unit = $this->cardAtBase($game, 'u-1');

        $gear = new CardInstance('g-1', 'c-gear', 1, 1, ZoneId::Base);
        $game->player(1)->base->add($gear);

        (new Attach())->perform($game, 1, $gear, $unit);

        self::assertTrue($game->player(0)->base->contains('g-1'), 'rule 719.3 : la Location du porteur');
        self::assertFalse($game->player(1)->base->contains('g-1'));
        self::assertSame(1, $gear->controllerIndex(), 'rule 718.5.f : le contrôle ne bouge pas');
    }

    /**
     * Un porteur hors des deux Locations du Board ne fait rien bouger.
     *
     * Le lien est **écrit quand même** — la 435.1 ne conditionne pas l'attache à une Location — et
     * le Cleanup suivant le coupera (719.5). Ce test dit que la méthode ne cherche pas une zone qui
     * n'existe pas plutôt qu'elle range l'attaché n'importe où.
     */
    public function test_a_top_most_outside_the_board_moves_nothing(): void
    {
        $game = $this->board();
        $inTrash = new CardInstance('u-1', 'c-unit', 0, 0, ZoneId::Trash);
        $game->player(0)->trash->add($inTrash);
        $gear = $this->cardAtBase($game, 'g-1');

        self::assertTrue((new Attach())->perform($game, 0, $gear, $inTrash));

        self::assertSame('u-1', $gear->attachedToInstanceId());
        self::assertTrue($game->player(0)->base->contains('g-1'), 'il n’a pas bougé');
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-attach', 'Alice', 'Bo', rngSeed: 4242, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf-0', 'c-field', 0, 0, ZoneId::BattlefieldZone)),
        ]);

        return $game;
    }

    /** Une carte du siège 0, POSÉE à sa Base — `attachedTo()` balaie les zones, pas les variables. */
    private function cardAtBase(Boardgame $game, string $instanceId): CardInstance
    {
        $card = new CardInstance($instanceId, 'c-' . $instanceId, 0, 0, ZoneId::Base);
        $game->player(0)->base->add($card);

        return $card;
    }
}
