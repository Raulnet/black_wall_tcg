<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Action\CreateToken;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities;
use App\Plugin\Riftbound\Game\Effect\CreatedToken;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\FriendlyEntryState;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **439 — Create**, la Game Action de la task-55, et la **186.1** qui la borne.
 *
 * ```
 * 439.1.  Creating is the action of putting a new Game Object into a zone.
 * 186.    Tokens are created on the Board or on the Chain.
 * 186.1.  If a token is put into a Non-Board zone besides the chain, it ceases to exist
 *         immediately after it finishes moving.
 * 182.    A token's controller is the controller of the effect that created it.
 * 119.    Each physical copy of a card is a separate Game Object.
 * ```
 *
 * Quatre choses seulement, et chacune est une phrase de ces règles.
 */
final class CreateTokenTest extends TestCase
{
    /** Le Gold de la 187.5 — un gear, donc aucune Might, et le seul token du périmètre qui n'en soit pas une unité. */
    private const GOLD = 'sfd-t03';

    /** Le Bird de la 187.7 — une unité de 1 Might qui porte `[Deflect]`. */
    private const BIRD = 'unl-t02';

    /**
     * **439.1 / 359.2.d** — le token est un Game Object neuf, posé à la **Base** de son contrôleur.
     *
     * Il porte le `cardId` d'une carte token du corpus, parce que c'est elle qui le DÉCRIT à
     * l'écran (`CreatedToken` `#lidentite-vient-du-corpus-les-stats-de-la-regle`) ; sans lui, la
     * projection servirait une instance sans nom ni illustration.
     */
    public function test_the_token_is_created_at_the_base_of_the_seat_that_created_it(): void
    {
        $game = $this->board();

        $token = (new CreateToken(new EntryStateResolver(new DeclaredCharacteristics(), new NoDelayedAbilities())))->forSeat($game, 1, new CreatedToken(self::GOLD, entersReady: false), PlayLocation::base());

        self::assertSame(1, $game->player(1)->base->count(), 'rule 359.2.d : il entre à la Base');
        self::assertSame(0, $game->player(0)->base->count(), 'l’autre siège ne reçoit rien');
        self::assertSame(self::GOLD, $token->cardId);
        self::assertSame(ZoneId::Base, $token->zone());
        self::assertTrue($token->isToken, 'c’est un fait de l’INSTANCE (185.1.a), jamais du corpus');
    }

    /**
     * **182 / 183** — le contrôleur de l'effet est le contrôleur **et** le propriétaire du token.
     *
     * Les deux sont écrits séparément parce que la 127.1 lit le propriétaire (où va une carte qui
     * meurt) et la 190 le contrôleur : les confondre serait juste aujourd'hui et faux le jour où un
     * effet donnera un token à quelqu'un d'autre.
     */
    public function test_the_creator_is_both_owner_and_controller(): void
    {
        $game = $this->board();

        $token = (new CreateToken(new EntryStateResolver(new DeclaredCharacteristics(), new NoDelayedAbilities())))->forSeat($game, 1, new CreatedToken(self::BIRD, entersReady: false), PlayLocation::base());

        self::assertSame(1, $token->ownerIndex(), 'rule 183');
        self::assertSame(1, $token->controllerIndex(), 'rule 182');
    }

    /**
     * **184.1 — l'état d'entrée est celui que l'EFFET écrit, et il se lit dans les deux sens.**
     *
     * Le périmètre n'a qu'une valeur atteignable (`false`, donc épuisé), et c'est justement
     * pourquoi le test pose les deux : un moteur qui dériverait l'état du TYPE rendrait le Gold
     * **prêt** (359.2.d) là où trente de ses trente-deux nœuds viennent d'une carte qui imprime
     * « *exhausted* » — le moteur appliquerait alors plus que la carte
     * (`CreatedToken` `#le-descripteur-ecrit-letat`).
     */
    public function test_the_entry_state_is_the_one_the_effect_wrote(): void
    {
        $game = $this->board();
        $creator = new CreateToken(new EntryStateResolver(new DeclaredCharacteristics(), new NoDelayedAbilities()));

        $exhausted = $creator->forSeat($game, 0, new CreatedToken(self::GOLD, entersReady: false), PlayLocation::base());
        $ready = $creator->forSeat($game, 0, new CreatedToken(self::GOLD, entersReady: true), PlayLocation::base());

        self::assertTrue($exhausted->isExhausted(), 'rule 184.1 : « play a Gold gear token exhausted »');
        self::assertFalse($ready->isExhausted(), 'rule 184.1 : l’autre moitié de la phrase');
    }

    /**
     * **119 — chaque token est un Game Object SÉPARÉ**, donc deux créations ne se confondent pas.
     *
     * Le compteur vit sur le plateau et jamais sur un compte d'objets présents : un token qui a
     * cessé d'exister (186.1) ne laisse rien derrière lui, donc recompter rendrait un rang déjà
     * donné (`Boardgame` `#compteur-de-tokens`).
     */
    public function test_two_tokens_of_the_same_card_are_two_objects(): void
    {
        $game = $this->board();
        $creator = new CreateToken(new EntryStateResolver(new DeclaredCharacteristics(), new NoDelayedAbilities()));

        $first = $creator->forSeat($game, 0, new CreatedToken(self::GOLD, entersReady: false), PlayLocation::base());
        $second = $creator->forSeat($game, 0, new CreatedToken(self::GOLD, entersReady: false), PlayLocation::base());

        self::assertNotSame(
            $first->instanceId,
            $second->instanceId,
            'rule 119 : deux exemplaires du même carton sont deux objets',
        );
        self::assertSame(2, $game->player(0)->base->count());
    }

    /**
     * **186.1 — un token qui quitte le Board CESSE D'EXISTER**, et c'est vérifié sur le geste réel.
     *
     * Le Kill (428) envoie normalement la carte au Trash (127.1) ; un token n'y arrive jamais parce
     * que le point de passage unique de la 124.1 le retire aussitôt après le déplacement
     * (`ZoneTransfer` `#pourquoi-un-point-de-passage`). Le test regarde donc **le Trash**, seul
     * endroit où la différence entre une carte et un token soit observable.
     */
    public function test_a_killed_token_leaves_nothing_behind(): void
    {
        $game = $this->board();
        $token = (new CreateToken(new EntryStateResolver(new DeclaredCharacteristics(), new NoDelayedAbilities())))->forSeat($game, 0, new CreatedToken(self::BIRD, entersReady: false), PlayLocation::base());

        (new Kill(new ZoneTransfer()))->toTrash($game, $token);

        self::assertSame(0, $game->player(0)->base->count(), 'il a quitté la Base');
        self::assertSame(0, $game->player(0)->trash->count(), 'rule 186.1 : il a CESSÉ D’EXISTER');
    }

    /**
     * **186.1 — et une carte ORDINAIRE, elle, arrive bien au Trash.**
     *
     * La moitié qui rend la précédente lisible : sans elle, « le Trash est vide » se lirait aussi
     * bien « le Kill ne range rien ». C'est le même geste, le même point de passage, et la seule
     * chose qui change est `isToken` (185.1.a).
     */
    public function test_a_killed_card_still_reaches_the_trash(): void
    {
        $game = $this->board();
        $card = new CardInstance('p0:unit:0', 'ogn-175-298', 0, 0, ZoneId::Base);
        $game->player(0)->base->add($card);

        (new Kill(new ZoneTransfer()))->toTrash($game, $card);

        self::assertSame(1, $game->player(0)->trash->count(), 'rule 127.1 : une carte, elle, se range');
    }

    /**
     * **363 / 740.1.a — « *Your tokens enter ready* »** (`Renata Glasc`, task-85 T2), et c'est le
     * SECOND appelant d'`EntryStateResolver`.
     *
     * ```
     * 184.1.   The effect may state that the token enters ready or exhausted.
     * 363.     Passive Abilities apply as long as their source is on the board.
     * ```
     *
     * **La passive l'emporte sur le défaut de l'EFFET**, et le témoin le prouve sur le même
     * plateau : sans la source, le Gold entre épuisé comme les trente nœuds du corpus l'écrivent ;
     * avec elle, il entre prêt sans qu'une ligne du descripteur n'ait changé.
     */
    public function test_a_friendly_passive_makes_a_token_enter_ready(): void
    {
        $game = $this->board();
        $renata = new CardInstance('p0:renata:0', 'renata', 0, 0, ZoneId::Base);
        $creator = new CreateToken(new EntryStateResolver(new DeclaredCharacteristics(
            entryStateGrantsByCardId: [
                'renata' => [new FriendlyEntryState(
                    entersReady: true,
                    unitsOnly: false,
                    tokensOnly: true,
                    excludesSource: false,
                )],
            ],
        ), new NoDelayedAbilities()));

        $before = $creator->forSeat($game, 0, new CreatedToken(self::GOLD, entersReady: false), PlayLocation::base());
        self::assertTrue($before->isExhausted(), 'rule 184.1 : sans la passive, l’effet décide');

        $game->player(0)->base->add($renata);

        $after = $creator->forSeat($game, 0, new CreatedToken(self::GOLD, entersReady: false), PlayLocation::base());
        self::assertFalse($after->isExhausted(), 'rule 363 : « *Your tokens enter ready* »');

        $other = $creator->forSeat($game, 1, new CreatedToken(self::GOLD, entersReady: false), PlayLocation::base());
        self::assertTrue($other->isExhausted(), 'rule 740.1.a : elle ne traverse pas la table');
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-create-token', 'Alice', 'Bo', rngSeed: 55);
        $game->markMulliganed(0);
        $game->markMulliganed(1);

        return $game;
    }
}
