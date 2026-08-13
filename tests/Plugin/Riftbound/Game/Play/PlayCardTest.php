<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\TurnDraw;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PaymentMode;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\Play\PaymentSolver;
use App\Plugin\Riftbound\Game\Play\PaymentSource;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\TurnState;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * Le Process of Play (353) sur un plateau nu — les six étapes, et les quatre refus.
 *
 * **Ce que ce fichier tient et que le test HTTP ne peut pas tenir** : la 337.2, qui n'a pas de
 * trace observable de l'extérieur. Une unité résout *dès sa finalisation*, donc l'étape 2 de la
 * FEPR ne s'ouvre jamais, donc **personne ne reçoit Priority** — et c'est en regardant Priority
 * pendant le processus qu'on le prouve, pas en regardant l'état final, qui serait le même si une
 * fenêtre s'était ouverte et refermée.
 */
final class PlayCardTest extends TestCase
{
    /**
     * Rules 354 à 359 — le processus complet, dans l'ordre où le règlement le pose.
     */
    public function test_a_unit_leaves_the_hand_pays_and_enters_the_board_exhausted(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $item = $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        self::assertSame(TurnState::NeutralClosed, $game->turnState(), 'rule 354.1');
        self::assertTrue($item->isPending(), 'rule 354.2');
        self::assertSame('base', $item->choice('location'), 'rule 355.2');
        self::assertSame(0, $game->player(0)->hand->count(), 'rule 354 : la carte a quitté sa zone');
        self::assertNotNull($game->chain()->zone->find('p0:unit:0'), 'rule 328 : posée sur la Chain');

        $card = $play->complete($game, 0, new CardCost(3, 0), $this->payWith($game, 3));

        self::assertNotNull($card, 'rule 337.2 : une unité a fini de résoudre dans ce même pas');
        self::assertTrue($game->chainIsEmpty(), 'rules 337.2 / 340.1');
        self::assertSame(TurnState::NeutralOpen, $game->turnState(), 'rule 340.2');
        self::assertSame(ZoneId::Base, $card->zone(), 'rule 359.2.c');
        self::assertTrue($card->isExhausted(), 'rule 359.2.c : elle entre ÉPUISÉE');
        self::assertSame(4, $game->player(0)->base->count(), 'trois runes et l’unité');
        self::assertSame(0, $game->player(0)->energy(), 'rule 444.1');
    }

    /**
     * **337.2 — personne ne reçoit jamais Priority en jouant une unité.**
     *
     * C'est la mesure du verdict de découpe : la fenêtre d'opportunité est ce qui coupe un pas, et
     * il n'y en a pas ici. La 337.4 accorderait Priority au contrôleur du prochain item si l'étape
     * 2 s'ouvrait ; elle ne s'ouvre pas.
     */
    public function test_playing_a_unit_never_grants_priority_to_anyone(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());
        self::assertNull($game->priorityIndex(), 'rule 312.1.b : pendant la finalisation, personne');

        $play->complete($game, 0, new CardCost(3, 0), $this->payWith($game, 3));

        // Chain vide + Main Phase : la 312.2.a rend Priority au Turn Player depuis la position,
        // ce qui n'est pas la même chose que l'avoir reçue par la 337.4.
        self::assertSame(0, $game->priorityIndex(), 'rule 312.2.a');
        self::assertSame(0, $game->chain()->passesInSequence(), 'rule 339.1 : personne n’a eu à passer');
    }

    /**
     * **429.2 — payer avec des capacités `[Add]` ne pose rien sur la Chain.**
     *
     * La Chain porte un item : la carte jouée. Les trois runes activées pour la payer résolvent
     * immédiatement et hors Chain, et c'est la 429.2.b — les **sorts** qui ajoutent des ressources
     * — qui marque la frontière à ne pas franchir.
     */
    public function test_the_add_abilities_that_pay_never_reach_the_chain(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        self::assertCount(1, $game->chain()->items(), 'rule 330.2');

        $play->complete($game, 0, new CardCost(3, 0), $this->payWith($game, 3));

        self::assertSame([], $game->chain()->items());
        self::assertCount(
            3,
            array_filter($game->player(0)->base->cards(), static fn (CardInstance $c): bool => $c->isExhausted() && $c->cardId === 'fury-rune'),
            'rule 164.2.a : les trois runes ont bien payé',
        );
    }

    /** Rule 354 — on ne joue que ce qu'on a en main. */
    public function test_a_card_that_is_not_in_hand_is_refused(): void
    {
        $game = $this->board(runes: 3);

        $refusal = $this->refusalOf(fn () => $this->playCard()->begin(
            $game,
            0,
            'p0:nowhere:0',
            ChainItemKind::Permanent,
            PlayLocation::base(),
        ));

        self::assertSame(RefusalCode::NotInHand->value, $refusal->refusalCode);
        self::assertSame('354', $refusal->rule);
    }

    /**
     * Rule 338.1.a.2 — en Closed State, seule une carte avec `[Reaction]` peut être jouée.
     *
     * Le second appel arrive alors que le premier item est encore Pending, c'est-à-dire exactement
     * la situation qu'un paiement en attente crée sur le chemin HTTP.
     */
    public function test_a_second_card_is_refused_while_the_state_is_closed(): void
    {
        $game = $this->board(runes: 3, hand: 2);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        $refusal = $this->refusalOf(fn () => $play->begin(
            $game,
            0,
            'p0:unit:1',
            ChainItemKind::Permanent,
            PlayLocation::base(),
        ));

        self::assertSame(RefusalCode::NotAReaction->value, $refusal->refusalCode);
        self::assertSame('338.1.a.2', $refusal->rule);

        // …et une carte qui PORTE le keyword passe, ce qui est le sens de l'exception.
        $play->begin($game, 0, 'p0:unit:1', ChainItemKind::Permanent, PlayLocation::base(), isReaction: true);
        self::assertCount(2, $game->chain()->items());
    }

    /** Rule 355.2.a — un Battlefield que le siège ne contrôle pas n'est pas une Location valide. */
    public function test_a_battlefield_nobody_controls_is_not_a_legal_location(): void
    {
        $game = $this->board(runes: 3);

        $refusal = $this->refusalOf(fn () => $this->playCard()->begin(
            $game,
            0,
            'p0:unit:0',
            ChainItemKind::Permanent,
            PlayLocation::battlefield(0),
        ));

        self::assertSame(RefusalCode::IllegalLocation->value, $refusal->refusalCode);
        self::assertSame('355.2.a', $refusal->rule);
        self::assertTrue($game->chainIsEmpty(), 'rule 358.5 : rien n’a bougé sur un refus');
    }

    /**
     * Rule 358.2 — un paiement qui ne couvre pas le coût est refusé **avant** d'activer quoi que
     * ce soit (`PlayCard` `#avant`).
     *
     * L'assertion qui compte est la seconde : les runes sont encore prêtes. Ce moteur ne sait pas
     * défaire un paiement à moitié fait, donc il vérifie d'abord.
     */
    public function test_a_payment_that_does_not_cover_the_cost_leaves_the_board_untouched(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();
        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        $refusal = $this->refusalOf(
            fn () => $play->complete($game, 0, new CardCost(3, 0), $this->payWith($game, 2)),
        );

        self::assertSame(RefusalCode::CostNotPayable->value, $refusal->refusalCode);
        self::assertSame('358.2', $refusal->rule);
        self::assertSame([], array_filter(
            $game->player(0)->base->cards(),
            static fn (CardInstance $card): bool => $card->isExhausted(),
        ), 'aucune rune n’a été épuisée');
    }

    /** Le paiement de `$count` runes que le solveur produit — le même code que la partie réelle. */
    private function payWith(Boardgame $game, int $count): PaymentOption
    {
        $sources = [];
        foreach ($game->player(0)->base->cards() as $rune) {
            $sources[] = new PaymentSource(
                $rune->instanceId,
                $rune->cardId,
                PaymentMode::Exhaust,
                AddAbility::ruleGrantedRuneEnergy(),
                'fury',
            );
        }

        return (new PaymentSolver())->options(new CardCost($count, 0), $sources)[0];
    }

    private function refusalOf(callable $act): TurnRuleViolationException
    {
        try {
            $act();
        } catch (TurnRuleViolationException $refusal) {
            return $refusal;
        }

        self::fail('This was expected to be refused by a rule.');
    }

    private function playCard(): PlayCard
    {
        return new PlayCard(
            new AddAbilities(),
            new ChainProcess(),
            new Cleanup(),
            new EffectExecutor(new TurnDraw(new Draw(), new BurnOut(new Recycle())), new Channel()),
        );
    }

    /** Un plateau à sa Main Phase ouverte, avec `$runes` runes prêtes et `$hand` unités en main. */
    private function board(int $runes, int $hand = 1): Boardgame
    {
        $game = Boardgame::newDuel('m-play', 'Alice', 'Bo', rngSeed: 7);
        $game->markMulliganed(0);
        $game->markMulliganed(1);
        $game->setPhase(Phase::Main);
        $game->openMainPhase();

        for ($i = 0; $i < $hand; $i++) {
            $game->player(0)->hand->add(
                new CardInstance(sprintf('p0:unit:%d', $i), 'a-unit', 0, 0, ZoneId::Hand),
            );
        }
        for ($i = 0; $i < $runes; $i++) {
            $game->player(0)->base->add(
                new CardInstance(sprintf('p0:rune:%d', $i), 'fury-rune', 0, 0, ZoneId::Base),
            );
        }

        return $game;
    }
}
