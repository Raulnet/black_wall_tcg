<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\Discard;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **423 — Discard**, la Game Action de la tranche 7b : une carte quitte la main pour le Trash.
 *
 * Trois choses seulement, et chacune est une phrase du règlement :
 *
 * | Ce qui est vérifié | La règle |
 * |---|---|
 * | la carte passe de la main au Trash de son **propriétaire** | 423.1, 127.1 |
 * | le fait est crié **après** le déplacement | 423.1.b |
 * | une carte qui n'est pas dans cette main est refusée | 423.1 |
 */
final class DiscardTest extends TestCase
{
    /**
     * **423.1** — « *moving it from a player's hand directly into their trash* ».
     *
     * « Directement » : aucune zone intermédiaire, et aucun Move (la 423 n'est pas la 455).
     */
    public function test_the_card_goes_from_the_hand_to_its_owners_trash(): void
    {
        $game = $this->board();
        $card = $this->inHand($game, 0);

        $discarded = (new Discard(new ZoneTransfer()))->fromHand($game, 0, $card->instanceId);

        self::assertSame($card, $discarded);
        self::assertSame(0, $game->player(0)->hand->count(), 'rule 422.1 : elle a quitté la main');
        self::assertSame(1, $game->player(0)->trash->count(), 'rule 422.1 : elle est au Trash');
        self::assertSame(ZoneId::Trash, $card->zone());
    }

    /**
     * **423.1.b — le fait est crié APRÈS, et c'est l'inverse du Kill.**
     *
     * « *"When I am discarded" abilities … are executed **after** discarding has occurred* », là où
     * la 808.1.d.2 fait annoncer une mort **avant** de déplacer la carte. Le test regarde la zone au
     * moment où l'événement est lu : la carte est déjà au Trash, ce qui est exactement ce que la
     * règle décrit et ce qui explique que `GameEvent::CardDiscarded` ne regarde pas en arrière.
     */
    public function test_the_event_is_emitted_and_carries_the_discarded_card(): void
    {
        $game = $this->board();
        $card = $this->inHand($game, 1);

        (new Discard(new ZoneTransfer()))->fromHand($game, 1, $card->instanceId);

        $events = $game->drainEvents();

        self::assertCount(1, $events);
        self::assertSame(GameEvent::CardDiscarded, $events[0]->event);
        self::assertSame(1, $events[0]->seatIndex, 'le siège dont l’action a produit le fait');
        self::assertSame($card->instanceId, $events[0]->sourceInstanceId, '383.4.a : à QUOI c’est arrivé');
        self::assertSame(ZoneId::Trash, $card->zone(), 'rule 422.1.b : la carte a déjà bougé');
    }

    /**
     * **423** — une carte que ce siège ne tient pas n'est pas défaussable, et le refus le dit.
     *
     * Le cas atteignable est celui d'un client en retard d'un pas ou d'un identifiant fabriqué à la
     * main : l'offre n'énumère que la main du choisissant. C'est la garde de règle derrière la
     * garde de liste, comme partout dans ce moteur.
     */
    public function test_a_card_that_is_not_in_that_hand_is_refused(): void
    {
        $game = $this->board();
        $this->inHand($game, 0);

        try {
            (new Discard(new ZoneTransfer()))->fromHand($game, 0, 'p1:elsewhere:0');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame('422.1', $refusal->rule);
            self::assertSame(RefusalCode::NotInHand->value, $refusal->refusalCode);
            self::assertSame([], $game->drainEvents(), 'rien n’est arrivé, donc rien n’est crié');

            return;
        }

        self::fail('This was expected to be refused by a rule.');
    }

    /**
     * **127.1 — le Trash du PROPRIÉTAIRE**, et la distinction n'est pas vide par principe.
     *
     * Rien ne change de contrôleur aujourd'hui (189), donc les deux réponses coïncident sur un
     * plateau réel ; le test les sépare en construisant une carte dont le contrôleur n'est pas le
     * propriétaire, ce qui est le seul moyen de vérifier laquelle des deux le code lit.
     */
    public function test_the_card_goes_to_the_trash_of_its_owner_and_not_its_controller(): void
    {
        $game = $this->board();
        $card = new CardInstance('p1:borrowed:0', 'ogn-175-298', ownerIndex: 1, controllerIndex: 0, zone: ZoneId::Hand);
        $game->player(0)->hand->add($card);

        (new Discard(new ZoneTransfer()))->fromHand($game, 0, $card->instanceId);

        self::assertSame(0, $game->player(0)->trash->count(), 'le contrôleur ne reçoit rien');
        self::assertSame(1, $game->player(1)->trash->count(), 'rule 127.1 : le Trash du propriétaire');
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-discard', 'Alice', 'Bo', rngSeed: 7);
        $game->markMulliganed(0);
        $game->markMulliganed(1);

        return $game;
    }

    private function inHand(Boardgame $game, int $seat): CardInstance
    {
        $card = new CardInstance(sprintf('p%d:hand:0', $seat), 'ogn-175-298', $seat, $seat, ZoneId::Hand);
        $game->player($seat)->hand->add($card);

        return $card;
    }
}
