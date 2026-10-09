<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\Hide;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\RunePoolPayment;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **422 — Hide**, la Game Action de la task-134 : une carte de la main ou de la Champion Zone est
 * posée **face cachée** à un Battlefield qu'on contrôle, et rien d'autre ne se produit.
 *
 * ```
 * 422.1.     Hiding a card is the act of placing a card facedown at a Battlefield you control.
 * 422.2.     Hiding is a Discretionary Action.
 * 811.1.b.   … on your turn during an Open State, you may pay [A] to hide this facedown at a
 *            battlefield you control that doesn't already have a facedown card hidden there …
 * 811.1.c.1. Hide is not a subset of Play.
 * 811.1.c.2. Hiding a card does not open a chain.
 * 107.3.b.   Each Facedown Zone has a maximum occupancy of one card.
 * 107.3.c.   Cards can only be placed in or occupy the Facedown Zone if the controller of the card
 *            also controls the associated Battlefield.
 * ```
 *
 * <a id="ce-qui-est-verifie"></a>
 * Ce que ces tests tiennent, et chacun est une phrase du règlement :
 *
 * | Ce qui est vérifié | La règle |
 * |---|---|
 * | la carte quitte sa zone pour la Facedown Zone nommée | 422.1 |
 * | le tour d'arrivée est noté | 811.1.b, schéma 1.50 |
 * | le `[A]` est payé, et il l'est **dans n'importe quel domaine** | 135.2.e.5, 445.1 |
 * | `Swift Scout` fait payer une Energy à la place | 002 |
 * | la Champion Zone est une origine légale | 422.2.a |
 * | **aucune Chain n'est ouverte**, et le geste est UN pas | 811.1.c.2 |
 * | le fait est crié, APRÈS le déplacement | 422, 423.1.b |
 * | hors de son tour, en Closed State, sur un lieu non contrôlé ou occupé : refusé | 811.1.b, 107.3.c, 107.3.b |
 *
 * <a id="les-gardes-sont-doublees"></a>
 * **Les gardes sont ici EN PLUS d'être dans l'offre**, et c'est la stance
 * d'`assertSatisfiableAbility()` (403.3) mot pour mot : une liste peut être contournée, une règle
 * non. Ces tests appellent donc la Game Action **sans passer par `RiftboundHideView`**, ce qui est
 * exactement la façon dont un client qui compose un identifiant à la main l'atteindrait.
 */
final class HideTest extends TestCase
{
    /** **422.1** — « *placing a card facedown at a Battlefield you control* ». */
    public function test_a_card_leaves_the_hand_for_the_named_facedown_zone(): void
    {
        $game = $this->board();
        $card = $this->inHand($game);

        $this->hide()->perform($game, 0, $card->instanceId, 0, $this->anyPower());

        self::assertFalse($game->player(0)->hand->contains($card->instanceId), 'elle a quitté la main');
        self::assertTrue($game->battlefieldAt(0)->facedownZone->contains($card->instanceId));
        self::assertSame(ZoneId::FacedownZone, $card->zone());
    }

    /**
     * **811.1.b — « *Beginning on the next turn* »**, donc le tour d'arrivée est un fait à garder.
     *
     * C'est le seul champ que cette task fasse monter (schéma 1.50), et il est noté **après** le
     * transfert : `moveTo()` l'efface en quittant la zone, donc l'écrire avant le rendrait `null`
     * ({@see Hide} `#le-tour-est-note`).
     */
    public function test_the_turn_it_was_hidden_on_is_recorded(): void
    {
        $game = $this->board();
        $card = $this->inHand($game);

        $this->hide()->perform($game, 0, $card->instanceId, 0, $this->anyPower());

        self::assertSame($game->turnNumber(), $card->hiddenAtTurn());
    }

    /**
     * **135.2.e.5 / 445.1** — « *[A]* » est un Power de **n'importe quel** domaine, donc le pool est
     * débité quelle que soit la couleur qu'il porte.
     */
    public function test_the_any_power_cost_is_taken_from_whatever_domain_the_pool_holds(): void
    {
        $game = $this->board();
        $card = $this->inHand($game);

        $this->hide()->perform($game, 0, $card->instanceId, 0, $this->anyPower());

        self::assertSame([], array_filter($game->player(0)->powerPool()), 'la seule rune du pool a payé');
    }

    /**
     * **002 — « *You may pay [1] to hide a card with [Hidden] instead of [A]* »** (`Swift Scout`).
     *
     * Le coût traverse en **argument** parce que `Game/` ne lit aucun corpus (§7.3) : ce que ce test
     * prouve est que la Game Action paie ce qu'on lui donne, Energy comprise — la LECTURE du texte
     * de carte vit dans {@see \App\Plugin\Riftbound\Service\GameSetup\HideCostShape}.
     */
    public function test_a_card_written_cost_is_paid_instead_of_the_rule_one(): void
    {
        $game = $this->board();
        $card = $this->inHand($game);
        $game->player(0)->setEnergy(1);

        $this->hide()->perform($game, 0, $card->instanceId, 0, new CardCost(1, 0));

        self::assertSame(0, $game->player(0)->energy(), 'l’Energy a payé');
        self::assertSame(['fury' => 1], array_filter($game->player(0)->powerPool()), 'et le Power est intact');
    }

    /** **422.2.a** — « *in their hand **or Champion Zone*** ». */
    public function test_a_card_can_be_hidden_from_the_champion_zone(): void
    {
        $game = $this->board();
        $champion = new CardInstance('p0:champ:0', 'a-champion', 0, 0, ZoneId::ChampionZone);
        $game->player(0)->championZone->add($champion);

        $this->hide()->perform($game, 0, $champion->instanceId, 0, $this->anyPower());

        self::assertFalse($game->player(0)->championZone->contains($champion->instanceId));
        self::assertTrue($game->battlefieldAt(0)->facedownZone->contains($champion->instanceId));
    }

    /**
     * **811.1.c.2 — « *Hiding a card does not open a chain* »**, et c'est ce qui en fait UN pas
     * ({@see Hide} `#un-pas`).
     */
    public function test_hiding_opens_no_chain(): void
    {
        $game = $this->board();
        $card = $this->inHand($game);

        $this->hide()->perform($game, 0, $card->instanceId, 0, $this->anyPower());

        self::assertTrue($game->chain()->isEmpty(), 'rule 811.1.c.2');
    }

    /**
     * **422 — le fait est crié, un par CARTE, APRÈS le déplacement** ({@see Hide} `#le-cri`).
     *
     * `Katarina, Reckless` (unl-023-219) l'écoute — « *When you hide a card, ready me* » — et c'est
     * la **seule** écoutante du corpus.
     */
    public function test_the_event_is_emitted_and_carries_the_hidden_card(): void
    {
        $game = $this->board();
        $card = $this->inHand($game);

        $this->hide()->perform($game, 0, $card->instanceId, 0, $this->anyPower());
        $events = $game->drainEvents();

        self::assertCount(1, $events);
        self::assertSame(GameEvent::CardHidden, $events[0]->event);
        self::assertSame(0, $events[0]->seatIndex, 'rule 412.1 : le siège qui accomplit');
        self::assertSame($card->instanceId, $events[0]->sourceInstanceId);
    }

    /** **811.1.b** — « *on **your** turn* ». */
    public function test_hiding_on_another_seats_turn_is_refused(): void
    {
        $game = $this->board();
        $card = new CardInstance('p1:hand:0', 'a-hidden', 1, 1, ZoneId::Hand);
        $game->player(1)->hand->add($card);
        $game->player(1)->addPower('fury');

        $this->assertRefused(
            '811.1.b',
            RefusalCode::WrongTurnPosition,
            fn () => $this->hide()->perform($game, 1, $card->instanceId, 0, $this->anyPower()),
        );
    }

    /**
     * **811.1.b** — « *during an **Open State*** », celui de la 310 : aucune Chain.
     *
     * Ce n'est **pas** « pendant la Main Phase » : la 422.2 fait du Hide une Discretionary Action,
     * et la borne que la règle écrit est l'état, pas la phase
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundHideView} — l'écart n'a aucun
     * occupant, la Main Phase étant le seul moment où ce moteur en offre une).
     */
    public function test_hiding_during_a_closed_state_is_refused(): void
    {
        $game = $this->board();
        $card = $this->inHand($game);
        // 310.2 / 336 — une Chain qui EXISTE ferme l'état, et c'est tout ce qu'il faut ici : la
        // sorte de l'item n'entre dans aucune question de la 811.1.b.
        $game->chain()->push(new ChainItem('p0:other:0', 0, ChainItemKind::Spell));

        $this->assertRefused(
            '811.1.b',
            RefusalCode::WrongTurnPosition,
            fn () => $this->hide()->perform($game, 0, $card->instanceId, 0, $this->anyPower()),
        );
    }

    /** **422.2.a** — ni dans la main ni en Champion Zone : il n'y a rien à cacher. */
    public function test_a_card_in_neither_origin_is_refused(): void
    {
        $game = $this->board();
        $trashed = new CardInstance('p0:trash:0', 'a-hidden', 0, 0, ZoneId::Trash);
        $game->player(0)->trash->add($trashed);

        $this->assertRefused(
            '422.2.a',
            RefusalCode::NotInHand,
            fn () => $this->hide()->perform($game, 0, $trashed->instanceId, 0, $this->anyPower()),
        );
    }

    /** **107.3.c** — « *the controller of the card also controls the associated Battlefield* ». */
    public function test_a_battlefield_this_seat_does_not_control_is_refused(): void
    {
        $game = $this->board();
        $card = $this->inHand($game);

        $this->assertRefused(
            '107.3.c',
            RefusalCode::IllegalLocation,
            fn () => $this->hide()->perform($game, 0, $card->instanceId, 1, $this->anyPower()),
        );
    }

    /**
     * **190.2.b** — « *Controlled by no one* » n'est pas ce siège, et la comparaison le dit sans un
     * `if` de plus ({@see Hide} `#assertTargetZoneIsFree`… — la garde est celle de la 107.3.c).
     */
    public function test_a_battlefield_nobody_controls_is_refused(): void
    {
        $game = $this->board();
        $card = $this->inHand($game);

        $this->assertRefused(
            '107.3.c',
            RefusalCode::IllegalLocation,
            fn () => $this->hide()->perform($game, 0, $card->instanceId, 2, $this->anyPower()),
        );
    }

    /** **107.3.b** — « *a maximum occupancy of one card* ». */
    public function test_a_facedown_zone_that_already_holds_a_card_is_refused(): void
    {
        $game = $this->board();
        $first = $this->inHand($game);
        $second = new CardInstance('p0:hand:1', 'a-hidden', 0, 0, ZoneId::Hand);
        $game->player(0)->hand->add($second);
        $game->player(0)->addPower('fury');

        $this->hide()->perform($game, 0, $first->instanceId, 0, $this->anyPower());

        $this->assertRefused(
            '107.3.b',
            RefusalCode::IllegalLocation,
            fn () => $this->hide()->perform($game, 0, $second->instanceId, 0, $this->anyPower()),
        );
    }

    /**
     * **445.1** — le pool ne couvre pas, donc le geste est refusé plutôt que payé à moitié.
     *
     * L'offre n'énumère jamais ce cas (une offre doit être vraie), donc y arriver est un
     * contournement de la liste — et c'est précisément ce que ce test simule.
     */
    public function test_a_pool_that_does_not_cover_the_cost_is_refused(): void
    {
        $game = $this->board();
        $card = $this->inHand($game);
        self::assertTrue($game->player(0)->spendPower('fury'), 'le pool est vidé avant le geste');

        $this->assertRefused(
            '445.1',
            RefusalCode::CostNotPayable,
            fn () => $this->hide()->perform($game, 0, $card->instanceId, 0, $this->anyPower()),
        );
    }

    /**
     * Un plateau où le siège 0 joue, contrôle le Battlefield 0, où le siège 1 contrôle le
     * Battlefield 1, et où **personne** ne contrôle le Battlefield 2 (190.2.b).
     */
    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-hide', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
        $game->markMulliganed(0);
        $game->markMulliganed(1);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield), controllerIndex: 0),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 1, 1, ZoneId::Battlefield), controllerIndex: 1),
            new Battlefield(new CardInstance('bf:2', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $game->setPhase(Phase::Main);
        $game->openMainPhase();
        $game->player(0)->addPower('fury');

        return $game;
    }

    private function inHand(Boardgame $game): CardInstance
    {
        $card = new CardInstance('p0:hand:0', 'a-hidden', 0, 0, ZoneId::Hand);
        $game->player(0)->hand->add($card);

        return $card;
    }

    /** 135.2.e.5 — le `[A]` que la 811.1.b écrit dans la RÈGLE, et qu'aucune carte n'imprime. */
    private function anyPower(): CardCost
    {
        return new CardCost(0, 0, [], 1);
    }

    private function hide(): Hide
    {
        return new Hide(new ZoneTransfer(), new RunePoolPayment());
    }

    /**
     * Le NUMÉRO et le CODE, jamais l'un sans l'autre
     * ([ADR 0009](../../../../../docs/adr/0009-un-code-de-refus-en-vocabulaire-ferme.md)) : le
     * `rule` dit **qui** a refusé, le code dit **ce qui** n'allait pas, et un test qui n'en lirait
     * qu'un laisserait l'autre dériver.
     */
    private function refusalOf(callable $geste): TurnRuleViolationException
    {
        try {
            $geste();
        } catch (TurnRuleViolationException $refus) {
            return $refus;
        }

        self::fail('le geste aurait dû être refusé');
    }

    private function assertRefused(
        string $rule,
        RefusalCode $code,
        callable $geste,
    ): void {
        $refus = $this->refusalOf($geste);

        self::assertSame($rule, $refus->rule);
        self::assertSame($code->value, $refus->refusalCode);
    }
}
