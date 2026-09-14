<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Play\ActivationCost;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivateAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivations;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **357.2 — les deux coûts non standard que la task-102 a écrits**, éprouvés sur des cartes RÉELLES
 * du corpus et sur des plateaux montés à la main.
 *
 * ```
 * 357.2. In addition, pay any non-standard Cost summed in step 3 in any order.
 * 402.3. If legal options are not available for an Activated Ability, it is not legal to activate it.
 * 416.3. When Recycling is listed as a Cost, the action must be able to be completed for the cost to
 *        be paid. … If they have no cards in their trash, they can't activate the ability, because
 *        they can't pay its cost.
 * 416.6. "Recycle X from [Zone]." … X cards of the instructed player's choice … Such an instruction
 *        does not target the recycled cards.
 * 442.1.a.1. Game effects that instruct a player to Disempower a card that is not currently
 *            Empowered will do nothing.
 * ```
 *
 * <a id="les-deux-sens"></a>
 * ## Chaque coût est tenu dans les DEUX sens, comme la 402.3 l'est déjà
 *
 * Un test qui n'affirmerait que le refus resterait vert si l'offre cessait d'énumérer **toute**
 * capacité portant ce coût — c'est-à-dire si la garde était appliquée trop large. C'est la stance
 * de {@see RiftboundActivationNeedsATargetTest} `#les-deux-sens`, et elle vaut deux fois ici :
 * « pas Empowered, donc pas offerte » **et** « Empowered, donc offerte » ; « le Trash est trop
 * court, donc pas offerte » **et** « il porte de quoi, donc offerte ».
 */
final class RiftboundActivationCostTest extends KernelTestCase
{
    /**
     * `Questionable Tome` (ven-054-166) — « *Disempower me, [E]1, exhaust: draw 1* » en SECONDE
     * capacité, et l'une des cinq cartes que la 442 fait entrer. Sa capacité de rang **1** porte le
     * coût, et son effet ne CIBLE rien : c'est ce qui la retient ici plutôt que `Soul's Reflection`,
     * dont le « *-2 [M] à une unité à un battlefield* » demanderait un Battlefield monté — la 402.3
     * l'écarterait alors pour une raison qui n'est pas son coût (`#les-deux-sens`).
     */
    private const DISEMPOWER_CARD = 'ven-054-166';

    private const DISEMPOWER_ABILITY = 1;

    /**
     * `Vi, Destructive` (ogn-036-298) — « *Recycle 1 from your trash: Give me +1 [M] this turn* »,
     * la carte que la 416.3 cite **mot pour mot** dans son propre exemple.
     */
    private const RECYCLE_CARD = 'ogn-036-298';

    private const RECYCLE_ABILITY = 1;

    /**
     * `Garbage Grabber` (ogn-099-298) — « *Recycle 3 from your trash, [E]1, exhaust: draw 1* », que
     * la 416.5 cite de son côté. Trois désignations, donc la borne de la 416.3 y est visible.
     */
    private const RECYCLE_THREE_CARD = 'ogn-099-298';

    /** Une Unit ordinaire du corpus, pour peupler un Trash sans rien y faire compiler. */
    private const FILLER = 'ogn-052-298';

    // -----------------------------------------------------------------------------------------
    // 442 — le `disempower`
    // -----------------------------------------------------------------------------------------

    /** **442.1.a.1** — « *will do nothing* », donc le coût n'est pas payable et la capacité n'est pas offerte. */
    public function test_a_disempower_cost_is_not_offered_while_the_source_is_not_empowered(): void
    {
        $board = $this->boardWith(self::DISEMPOWER_CARD, 'p0:src:0');

        self::assertNotContains(
            self::DISEMPOWER_ABILITY,
            $this->offeredAbilityIndexes($board),
            'rule 442.1.a.1 : un coût qui ne ferait rien n’est pas payé, donc la capacité n’est pas offerte',
        );
    }

    /** **442.1** — le miroir : le statut est là, donc le coût est complétable et la capacité est offerte. */
    public function test_the_same_ability_is_offered_once_the_source_is_empowered(): void
    {
        $board = $this->boardWith(self::DISEMPOWER_CARD, 'p0:src:0');
        // 357.1 — sa capacité coûte AUSSI [E]1 : sans Energy au pool, elle serait écartée par le
        // coût de ressources et ce test ne dirait rien du `disempower`.
        $board->player(0)->setEnergy(1);
        $board->findCard('p0:src:0')?->empower();

        self::assertContains(
            self::DISEMPOWER_ABILITY,
            $this->offeredAbilityIndexes($board),
            'rule 442.1 : le statut est là, donc il y a quelque chose à retirer',
        );
    }

    /** **442.1 / 357.2** — payer RETIRE le statut, et le `paidWith` du journal le nomme. */
    public function test_paying_it_removes_the_empowered_status(): void
    {
        $board = $this->boardWith(self::DISEMPOWER_CARD, 'p0:src:0');
        $board->player(0)->setEnergy(1);
        $source = $board->findCard('p0:src:0');
        self::assertNotNull($source);
        $source->empower();

        // L'activation OFFERTE et non la compilation nue : `activate()` n'achève le paiement que si
        // `coveredByPool()`, ce qui demande les `PaymentOption` que l'offre a calculées.
        $activation = $this->offeredAbility($board, self::DISEMPOWER_ABILITY);

        self::assertContains(ActivationCost::Disempower, $activation->nonStandardCosts());
        self::assertContains('disempower', $activation->costs->paidWith(), '357.2 — la colonne du journal');

        $this->activateAction()->activate($board, 0, 'p0:src:0', self::DISEMPOWER_ABILITY, [$activation]);

        self::assertFalse($source->isEmpowered(), 'rule 442.1 : le statut a été retiré pour payer');
        self::assertTrue($source->isExhausted(), 'rule 414.4 : et l’épuisement du même coût a été payé aussi');
    }

    // -----------------------------------------------------------------------------------------
    // 416.3 / 416.6 — le `recycle`
    // -----------------------------------------------------------------------------------------

    /**
     * **416.3** — l'exemple de la règle, joué : « *If they have no cards in their trash, they can't
     * activate the ability, because they can't pay its cost.* »
     */
    public function test_a_recycle_cost_is_not_offered_with_an_empty_trash(): void
    {
        $board = $this->boardWith(self::RECYCLE_CARD, 'p0:vi:0');

        self::assertNotContains(
            self::RECYCLE_ABILITY,
            $this->offeredAbilityIndexes($board),
            'rule 416.3 : un Trash vide ne peut pas payer',
        );
    }

    /** **416.3** — le miroir : une carte au Trash suffit à `Recycle 1`. */
    public function test_the_same_ability_is_offered_once_the_trash_holds_a_card(): void
    {
        $board = $this->boardWith(self::RECYCLE_CARD, 'p0:vi:0');
        $this->fillTrash($board, 1);

        self::assertContains(
            self::RECYCLE_ABILITY,
            $this->offeredAbilityIndexes($board),
            'rule 416.3 : l’action peut être accomplie, donc le coût est payable',
        );
    }

    /**
     * **416.3 — « *Recycle 3* » n'est PAS offerte à deux cartes**, et c'est la borne qui distingue
     * cette règle de la 416.6 : celle-ci recycle « *as many as they can* » quand elle est
     * **instruite**, celle-là exige que l'action puisse être accomplie **en entier** pour payer.
     */
    public function test_a_recycle_three_is_not_offered_with_only_two_cards_in_the_trash(): void
    {
        $board = $this->boardWith(self::RECYCLE_THREE_CARD, 'p0:grab:0');
        // 357.1 — sa capacité coûte AUSSI [E]1 : sans Energy au pool, elle serait écartée par le
        // coût de ressources et ce test ne dirait rien du recyclage.
        $board->player(0)->setEnergy(1);
        $this->fillTrash($board, 2);
        $offeredWithTwo = $this->offeredCards($board);

        $board = $this->boardWith(self::RECYCLE_THREE_CARD, 'p0:grab:0');
        $board->player(0)->setEnergy(1);
        $this->fillTrash($board, 3);

        self::assertNotContains('p0:grab:0', $offeredWithTwo, 'rule 416.3 : deux cartes ne paient pas trois');
        self::assertContains('p0:grab:0', $this->offeredCards($board), 'rule 416.3 : trois cartes, si');
    }

    /**
     * **416.6 — déclarer OUVRE la question, et la réponse recycle.**
     *
     * Le parcours entier d'un coût qui demande : l'activation pose l'item, l'arrêt s'ouvre sur le
     * Trash, la désignation recycle la carte, et **le moteur** referme puis achève le paiement — ce
     * dernier pas n'étant la décision de personne.
     */
    public function test_declaring_it_opens_the_trash_question_and_answering_pays_it(): void
    {
        $board = $this->boardWith(self::RECYCLE_CARD, 'p0:vi:0');
        $this->fillTrash($board, 1);

        $activation = $this->offeredAbility($board, self::RECYCLE_ABILITY);
        self::assertNotNull($activation->costs->recycle);
        self::assertSame(1, $activation->costs->recycle->amount);
        self::assertSame(['recycle:1'], $activation->costs->paidWith(), '357.2 — l’identifiant porte le montant');

        $this->activateAction()->activate($board, 0, 'p0:vi:0', self::RECYCLE_ABILITY, [$activation]);

        $suspended = $board->suspendedResolution();
        self::assertNotNull($suspended, 'rule 416.6 : le choix des cartes revient au joueur');
        self::assertSame(SuspensionStage::ActivationCost, $suspended->stage);
        self::assertSame(1, $suspended->remaining);
        self::assertSame(0, $suspended->seatIndex);

        $outstanding = $this->trashChoice()->outstanding($board);
        self::assertNotNull($outstanding, '416.6 — le Trash est énuméré');
        self::assertCount(1, $outstanding['actions']);

        $this->playCardAction()->chooseDiscard($board, 0, (string) $outstanding['actions'][0]['id']);

        self::assertSame(0, $board->player(0)->trash->count(), 'rule 416.1 : la carte a quitté le Trash');
        self::assertSame(1, $board->player(0)->mainDeck->count(), 'rule 416.1 : et elle est sous le Main Deck');

        // Le pas du moteur : refermer, puis achever (`RiftboundPaymentAction` `#le-cout-designe-est-paye`).
        self::assertTrue($this->playCardAction()->activationCostIsAnswered($board));
        $this->paymentAction()->completeActivationCost($board);

        self::assertNull($board->suspendedResolution(), 'l’arrêt est refermé');

        $finalized = $board->chain()->items();
        self::assertCount(1, $finalized, '406.2 — l’item est finalisé et LINGER : ce n’est pas un [Add]');
        self::assertSame(ChainItemStatus::Finalized, $finalized[0]->status());
    }

    /**
     * **416.6 — « *does not target the recycled cards* »**, et c'est ce qui distingue ce balayage
     * d'un ciblage : rien n'est figé dans `ChainItem::$choices` (355.15).
     */
    public function test_the_designation_is_not_a_target(): void
    {
        $board = $this->boardWith(self::RECYCLE_CARD, 'p0:vi:0');
        $this->fillTrash($board, 1);

        $activation = $this->offeredAbility($board, self::RECYCLE_ABILITY);
        $this->activateAction()->activate($board, 0, 'p0:vi:0', self::RECYCLE_ABILITY, [$activation]);

        $outstanding = $this->trashChoice()->outstanding($board);
        self::assertNotNull($outstanding);
        $this->playCardAction()->chooseDiscard($board, 0, (string) $outstanding['actions'][0]['id']);

        $item = $board->chain()->oldestPending();
        self::assertNotNull($item);
        self::assertSame([], $item->choices(), 'rule 416.6 : un recyclage de coût ne cible pas');
    }

    // -----------------------------------------------------------------------------------------
    // Le harnais
    // -----------------------------------------------------------------------------------------

    /** @return list<int> */
    private function offeredAbilityIndexes(Boardgame $board): array
    {
        $indexes = [];

        foreach ($this->offered($board) as $activation) {
            $indexes[] = $activation->abilityIndex;
        }

        return $indexes;
    }

    /** @return list<string> */
    private function offeredCards(Boardgame $board): array
    {
        $instances = [];

        foreach ($this->offered($board) as $activation) {
            $instances[] = $activation->instanceId;
        }

        return $instances;
    }

    /** @return list<\App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation> */
    private function offered(Boardgame $board): array
    {
        self::bootKernel();

        $activations = self::getContainer()->get(RiftboundActivations::class);
        \assert($activations instanceof RiftboundActivations);
        $baseView = self::getContainer()->get(RiftboundBaseView::class);
        \assert($baseView instanceof RiftboundBaseView);

        return $activations->of($board, 0, $baseView->of($board, 0));
    }

    /** L'activation telle que l'OFFRE la rend — avec ses `PaymentOption`, que `activate()` lit. */
    private function offeredAbility(
        Boardgame $board,
        int $abilityIndex,
    ): \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation {
        foreach ($this->offered($board) as $activation) {
            if ($activation->abilityIndex === $abilityIndex) {
                return $activation;
            }
        }

        self::fail(sprintf('No offered ability %d on this board.', $abilityIndex));
    }

    private function activateAction(): RiftboundActivateAction
    {
        self::bootKernel();

        $action = self::getContainer()->get(RiftboundActivateAction::class);
        \assert($action instanceof RiftboundActivateAction);

        return $action;
    }

    private function playCardAction(): RiftboundPlayCardAction
    {
        self::bootKernel();

        $action = self::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($action instanceof RiftboundPlayCardAction);

        return $action;
    }

    private function paymentAction(): RiftboundPaymentAction
    {
        self::bootKernel();

        $action = self::getContainer()->get(RiftboundPaymentAction::class);
        \assert($action instanceof RiftboundPaymentAction);

        return $action;
    }

    private function trashChoice(): RiftboundActivationCostChoice
    {
        self::bootKernel();

        $choice = self::getContainer()->get(RiftboundActivationCostChoice::class);
        \assert($choice instanceof RiftboundActivationCostChoice);

        return $choice;
    }

    /** Un plateau où la source est posée à la Base de son contrôleur (149.2), et rien d'autre. */
    private function boardWith(string $cardId, string $instanceId): Boardgame
    {
        $board = Boardgame::newDuel('m-357-2', 'Alice', 'Bo', rngSeed: 102, firstPlayerIndex: 0);
        $board->player(0)->base->add(new CardInstance($instanceId, $cardId, 0, 0, ZoneId::Base));

        return $board;
    }

    /** 108.2.d — N cartes ordinaires au Trash, pour que la 416.3 ait de quoi. */
    private function fillTrash(Boardgame $board, int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            $board->player(0)->trash->add(
                new CardInstance('p0:trash:' . $i, self::FILLER, 0, 0, ZoneId::Trash),
            );
        }
    }
}
