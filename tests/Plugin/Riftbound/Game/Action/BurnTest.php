<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Action\Burn;
use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **441 — Burn**, la Game Action de la task-79 : les N cartes du dessus du Main Deck vont au Trash.
 *
 * | Ce qui est vérifié | La règle |
 * |---|---|
 * | les cartes partent du **dessus**, dans l'ordre, vers le Trash du propriétaire | 441.1, 127.1 |
 * | « *Burn 3* » sur un deck de deux brûle 2, fait un Burn Out, puis brûle la 3ᵉ | 441.4, 432.2 |
 * | le Trash final ne porte qu'**une** carte, parce que la 432.2.b a tout recyclé | 432.2.b |
 * | un deck ET un trash vides bouclent sans jamais dépasser le nombre demandé | 432.3.a |
 */
final class BurnTest extends TestCase
{
    /**
     * **441.1** — « *moving cards from the top of a player's Main Deck to their trash* ».
     *
     * Le dessus est la **fin** de la liste (`Zone::add()`), donc « *Burn 2* » sur un deck de quatre
     * emmène les deux dernières posées, la plus haute d'abord.
     */
    public function test_it_takes_the_cards_from_the_top_in_order(): void
    {
        $game = $this->board();
        $deck = $this->stackDeck($game, 0, 4);

        $burned = $this->burn()->perform($game, 0, 2)['burned'];

        self::assertCount(2, $burned);
        self::assertSame($deck[3]->instanceId, $burned[0]->instanceId, '108.2.a : la carte du dessus');
        self::assertSame($deck[2]->instanceId, $burned[1]->instanceId);
        self::assertSame(2, $game->player(0)->mainDeck->count());
        self::assertSame(2, $game->player(0)->trash->count());
        self::assertSame(ZoneId::Trash, $burned[0]->zone());
    }

    /**
     * **441.4 + 432.2** — « *Burn 3* » sur un deck de deux, le cas que le cadrage nomme.
     *
     * Deux cartes brûlent, le Burn Out **recycle le Trash entier dans le Main Deck** — donc les
     * deux qu'on vient d'y mettre —, l'adversaire gagne un point, puis la troisième brûle depuis le
     * deck reconstitué. Le Trash final porte **une** carte, ce qui surprend et qui est ce que le
     * règlement écrit (`Burn` `#on-rebrule-ce-quon-vient-de-bruler`).
     */
    public function test_burning_more_than_the_deck_holds_burns_out_in_the_middle(): void
    {
        $game = $this->board();
        $this->stackDeck($game, 0, 2);

        $result = $this->burn()->perform($game, 0, 3);

        self::assertCount(3, $result['burned'], '440.4 : les trois cartes demandées ont brûlé');
        self::assertCount(1, $result['burnOuts'], '431.2 : un seul Burn Out a suffi');
        self::assertSame(2, $result['burnOuts'][0]['recycled'], '431.2.b : le Trash entier est reparti');
        self::assertSame(1, $result['burnOuts'][0]['pointTo'], '431.2.c : un adversaire gagne un point');
        self::assertSame(1, $game->player(1)->points());
        self::assertSame(1, $game->player(0)->trash->count(), '431.2.b : le Trash avait été vidé');
        self::assertSame(1, $game->player(0)->mainDeck->count());
    }

    /**
     * **432.3.a** — un deck vide **et** un trash vide refont un Burn Out par carte restante.
     *
     * La boucle est bornée par `amount` et non par le hasard : trois cartes demandées sur un deck
     * vide font au plus trois tours, et aucune carte ne brûle puisqu'il n'y en a aucune.
     */
    public function test_an_empty_deck_and_an_empty_trash_burn_out_once_per_missing_card(): void
    {
        $game = $this->board();

        $result = $this->burn()->perform($game, 0, 3);

        self::assertSame([], $result['burned'], 'rien à brûler, donc rien de brûlé');
        self::assertCount(3, $result['burnOuts'], '431.3.a : un Burn Out par carte manquante');
        self::assertSame(3, $game->player(1)->points());
    }

    /**
     * **127.1 — le Trash du PROPRIÉTAIRE**, la distinction que `Discard` et `Kill` tiennent déjà.
     *
     * Rien ne change de propriétaire de deck aujourd'hui, donc les deux réponses coïncident sur un
     * plateau réel ; le test les sépare en posant dans le deck du siège 0 une carte dont le
     * propriétaire est le siège 1.
     */
    public function test_the_burned_card_goes_to_the_trash_of_its_owner(): void
    {
        $game = $this->board();
        $card = new CardInstance('p0:deck:borrowed', 'ogn-175-298', ownerIndex: 1, controllerIndex: 0, zone: ZoneId::MainDeck);
        $game->player(0)->mainDeck->add($card);

        $this->burn()->perform($game, 0, 1);

        self::assertSame(0, $game->player(0)->trash->count(), 'le contrôleur du deck ne reçoit rien');
        self::assertSame(1, $game->player(1)->trash->count(), 'rule 127.1 : le Trash du propriétaire');
    }

    private function burn(): Burn
    {
        $zones = new ZoneTransfer();

        return new Burn($zones, new BurnOut(new Recycle($zones)));
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-burn', 'Alice', 'Bo', rngSeed: 11);
        $game->markMulliganed(0);
        $game->markMulliganed(1);

        return $game;
    }

    /**
     * @return list<CardInstance> dans l'ordre de pose, donc le dernier est la carte du dessus
     */
    private function stackDeck(Boardgame $game, int $seat, int $count): array
    {
        $cards = [];

        for ($i = 0; $i < $count; $i++) {
            $card = new CardInstance(sprintf('p%d:deck:%d', $seat, $i), 'ogn-175-298', $seat, $seat, ZoneId::MainDeck);
            $game->player($seat)->mainDeck->add($card);
            $cards[] = $card;
        }

        return $cards;
    }
}
