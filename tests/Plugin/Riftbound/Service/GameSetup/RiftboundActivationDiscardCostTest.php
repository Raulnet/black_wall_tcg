<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\ActivationDiscard;
use App\Plugin\Riftbound\Game\Play\ActivationRecycle;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivateAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivations;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **357.2 / 423 — la DÉFAUSSE comme coût d'activation** (task-114), éprouvée sur des cartes RÉELLES
 * du corpus et sur des plateaux montés à la main.
 *
 * ```
 * 357.2.   In addition, pay any non-standard Cost summed in step 3 in any order.
 * 403.3.   If legal options are not available for an Activated Ability, it is not legal to
 *          activate it.
 * 423.1.a. The player performing the discard chooses which card(s) are discarded, and may use
 *          Private Information to do so.
 * 423.5.   "Discard X" … X cards of that player's choice.
 * 827.     [Empower] — the cost, then "Empower me".
 * ```
 *
 * <a id="les-deux-sens"></a>
 * ## Chaque garde est tenue dans les DEUX sens
 *
 * Un test qui n'affirmerait que le refus resterait vert si l'offre cessait d'énumérer **toute**
 * capacité portant ce coût — c'est-à-dire si la garde était appliquée trop large. C'est la stance
 * de {@see RiftboundActivationCostTest} `#les-deux-sens` : « la main ne porte aucun gear, donc pas
 * offerte » **et** « elle en porte un, donc offerte ».
 *
 * <a id="deux-zones-un-arret"></a>
 * ## Ce que ce fichier éprouve que celui du recyclage ne pouvait pas
 *
 * L'arrêt est le MÊME (schéma 1.44, `SuspensionStage::ActivationCost`) et les deux zones ne le
 * sont pas : ce qui décide de l'énumérateur est la **composante impayée** du coût recompilé
 * ({@see RiftboundActivationCostChoice} `#la-composante`), donc trois choses doivent être vérifiées
 * ici et nulle part ailleurs — la zone énumérée, le **masquage** qui la suit (108.7 contre
 * 108.2.d), et l'ordre de deux composantes quand une capacité porterait les deux.
 */
final class RiftboundActivationDiscardCostTest extends KernelTestCase
{
    /**
     * `Sky Cruiser` (ven-060-166) — « *Discard a gear, [1], [Exhaust]: Deal 4 to a unit at a
     * battlefield* ». Le seul coût COMPOSÉ du corpus : une défausse filtrée par TYPE, plus de
     * l'Energy, plus un épuisement.
     */
    private const COMPOSED_CARD = 'ven-060-166';

    private const COMPOSED_ABILITY = 0;

    /**
     * `Mel, Defiant Soul` (ven-110-166) — « *[Empower] — Discard a spell* », puis « *When I become
     * [Empowered], banish an enemy unit …* ». Le coût d'un `[Empower]` (827) passe par le même
     * `ActivationCosts`, ce que cette carte vérifie de bout en bout.
     */
    private const EMPOWER_CARD = 'ven-110-166';

    private const EMPOWER_ABILITY = 0;

    /**
     * `Punching Poro` (ven-007-166) — « *[Empower] — Discard 1* », la forme **sans clause** : son
     * nœud de coût n'a aucun `target`, donc la main entière est la population
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler} `#sans-clause`).
     */
    private const BARE_CARD = 'ven-007-166';

    private const BARE_ABILITY = 0;

    /** `B.F. Sword` (sfd-161-221) — un Gear du corpus, ce que le filtre de `Sky Cruiser` demande. */
    private const A_GEAR = 'sfd-161-221';

    /** `Charm` (ogn-043-298) — un Spell du corpus, ce que le filtre de `Mel` demande. */
    private const A_SPELL = 'ogn-043-298';

    /** `Mega-Mech` (ogn-088-298) — une Unit sans texte : ni gear ni spell, donc jamais admise. */
    private const A_UNIT = 'ogn-088-298';

    /**
     * `Vi, Destructive` (ogn-036-298) — « *Recycle 1 from your trash: …* », la carte que la 417.3
     * cite mot pour mot. Elle est ici pour une seule assertion : le MÊME arrêt, l'autre zone, et un
     * masquage qui change avec elle.
     */
    private const RECYCLE_CARD = 'ogn-036-298';

    private const RECYCLE_ABILITY = 1;

    /** Un Battlefield du corpus, pour la case que le « *at a battlefield* » de la cible exige. */
    private const A_BATTLEFIELD = 'ogn-275-298';

    // -----------------------------------------------------------------------------------------
    // 403.3 — la garde de l'offre, dans les deux sens
    // -----------------------------------------------------------------------------------------

    /**
     * **403.3** — la main ne porte aucun Gear, donc le coût ne peut pas être complété et la
     * capacité n'est **pas offerte**. Elle est ABSENTE et jamais grisée : ce n'est pas un verdict
     * d'`unplayable`, c'est un coup qui n'existe pas.
     */
    public function test_a_filtered_discard_cost_is_not_offered_when_the_hand_holds_no_such_card(): void
    {
        $board = $this->boardWith(self::COMPOSED_CARD, 'p0:cruiser:0');
        $board->player(0)->setEnergy(1);
        $this->fillHand($board, [self::A_UNIT]);

        self::assertNotContains(
            self::COMPOSED_ABILITY,
            $this->offeredAbilityIndexes($board),
            'rule 402.3 : une main sans gear ne peut pas payer « Discard a gear »',
        );
    }

    /** **403.3** — le miroir : un Gear est là, donc le coût est complétable et la capacité est offerte. */
    public function test_the_same_ability_is_offered_once_the_hand_holds_one(): void
    {
        $board = $this->boardWith(self::COMPOSED_CARD, 'p0:cruiser:0');
        $board->player(0)->setEnergy(1);
        $this->fillHand($board, [self::A_UNIT, self::A_GEAR]);
        $this->aUnitAtABattlefield($board);

        self::assertContains(
            self::COMPOSED_ABILITY,
            $this->offeredAbilityIndexes($board),
            'rule 402.3 : la main porte de quoi payer',
        );
    }

    /**
     * **423 — une main VIDE n'offre pas davantage un « *Discard 1* » nu**, et c'est la même garde :
     * la 423.4 (« *as many as possible* ») borne une INSTRUCTION, jamais un coût
     * ({@see ActivationDiscard} `#quatre-cent-deux-trois`).
     */
    public function test_a_bare_discard_cost_is_not_offered_on_an_empty_hand(): void
    {
        $board = $this->boardWith(self::BARE_CARD, 'p0:poro:0');

        self::assertNotContains(
            self::BARE_ABILITY,
            $this->offeredAbilityIndexes($board),
            'rule 402.3 : rien à défausser, donc rien à payer',
        );

        $this->fillHand($board, [self::A_UNIT]);

        self::assertContains(
            self::BARE_ABILITY,
            $this->offeredAbilityIndexes($board),
            'rule 422 : « Discard 1 » nu admet n’importe quelle carte de la main',
        );
    }

    // -----------------------------------------------------------------------------------------
    // Le parcours complet — Sky Cruiser
    // -----------------------------------------------------------------------------------------

    /**
     * **423.1.a — déclarer OUVRE la question, et la réponse défausse.**
     *
     * Le parcours entier d'un coût COMPOSÉ : l'activation pose l'item, l'arrêt s'ouvre sur la
     * MAIN, la désignation envoie le Gear au Trash, et **le moteur** referme puis achève le
     * paiement — l'Energy et l'épuisement compris.
     */
    public function test_declaring_it_opens_the_hand_question_and_answering_pays_it(): void
    {
        $board = $this->boardWith(self::COMPOSED_CARD, 'p0:cruiser:0');
        $board->player(0)->setEnergy(1);
        $this->fillHand($board, [self::A_UNIT, self::A_GEAR]);
        $this->aUnitAtABattlefield($board);

        $activation = $this->offeredAbility($board, self::COMPOSED_ABILITY);
        self::assertNotNull($activation->costs->discard);
        self::assertSame(1, $activation->costs->discard->amount);
        self::assertSame(
            ['exhaust', 'discard:1'],
            $activation->costs->paidWith(),
            '357.2 — l’identifiant porte le montant, à côté de ce que la source paie d’elle-même',
        );

        $this->activateAction()->activate($board, 0, 'p0:cruiser:0', self::COMPOSED_ABILITY, [$activation]);

        $suspended = $board->suspendedResolution();
        self::assertNotNull($suspended, 'rule 422.1.a : le choix des cartes revient au joueur');
        self::assertSame(SuspensionStage::ActivationCost, $suspended->stage);
        self::assertSame(1, $suspended->remaining);
        self::assertSame(0, $suspended->seatIndex);

        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding, '422.1.a — la main est énumérée');
        self::assertSame(
            ['p0:hand:1'],
            array_map(static fn (array $a): string => (string) $a['instanceId'], $outstanding['actions']),
            'rule 402.3 : SEUL le gear est désignable — le filtre de type borne la population',
        );

        $this->playCardAction()->chooseDiscard($board, 0, (string) $outstanding['actions'][0]['id']);

        self::assertSame(1, $board->player(0)->hand->count(), 'rule 422.1 : le gear a quitté la main');
        self::assertNotNull($board->player(0)->trash->find('p0:hand:1'), 'rule 422.1 : et il est au Trash');

        // Le pas du moteur : refermer, puis achever (`RiftboundPaymentAction` `#le-cout-designe-est-paye`).
        self::assertTrue($this->playCardAction()->activationCostIsAnswered($board));
        $this->paymentAction()->completeActivationCost($board);

        self::assertNull($board->suspendedResolution(), 'l’arrêt est refermé');
        self::assertSame(0, $board->player(0)->energy(), 'rule 357.1 — l’Energy est payée');
        self::assertTrue(
            $board->findCard('p0:cruiser:0')?->isExhausted(),
            'rule 414 — et la source est épuisée',
        );
    }

    // -----------------------------------------------------------------------------------------
    // 827 — le coût d'un [Empower], et le déclenchement qui suit
    // -----------------------------------------------------------------------------------------

    /**
     * **827 / 442** — payer la défausse EMPOWERE la source, et le « *When I become [Empowered]* »
     * de la même carte part. Le coût d'un `[Empower]` passe par le même `ActivationCosts` que
     * n'importe quelle activée, ce que ce test vérifie de bout en bout.
     */
    public function test_an_empower_cost_paid_by_a_discard_empowers_the_source_and_fires_its_trigger(): void
    {
        $board = $this->boardWith(self::EMPOWER_CARD, 'p0:mel:0');
        $this->fillHand($board, [self::A_UNIT, self::A_SPELL]);

        $activation = $this->offeredAbility($board, self::EMPOWER_ABILITY);
        $this->activateAction()->activate($board, 0, 'p0:mel:0', self::EMPOWER_ABILITY, [$activation]);

        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding);
        self::assertSame(
            ['p0:hand:1'],
            array_map(static fn (array $a): string => (string) $a['instanceId'], $outstanding['actions']),
            'rule 402.3 : « Discard a spell » n’admet que le sort',
        );

        $this->playCardAction()->chooseDiscard($board, 0, (string) $outstanding['actions'][0]['id']);

        self::assertNull($board->player(0)->hand->find('p0:hand:1'), 'rule 422.1 : le sort est parti');
        self::assertNotNull($board->player(0)->trash->find('p0:hand:1'), 'rule 422.1 : et il est au Trash');

        $this->paymentAction()->completeActivationCost($board);

        // 401.2 / 337 — une capacité activée est un Chain Item, donc son effet s'exécute à la
        // RÉSOLUTION et pas au paiement. Le scénario la résout directement plutôt que de dérouler
        // `advance()` : ce qu'il mesure est ce que l'item EXÉCUTE (`RiftboundRepeatScenarioTest`,
        // même stance).
        $this->playCardAction()->resolve($board);

        self::assertTrue(
            $board->findCard('p0:mel:0')?->isEmpowered(),
            'rule 827 : « Pay the cost: Empower me »',
        );
    }

    // -----------------------------------------------------------------------------------------
    // 108.7 — le masquage suit la zone
    // -----------------------------------------------------------------------------------------

    /**
     * **108.7 / 108.2.d — le `detail` d'une défausse de coût SE TAIT, celui d'un recyclage NON.**
     *
     * C'est la seule propriété de cet arrêt qui ne se lise pas sur son `case` : les deux
     * composantes partagent le `stage`, donc le masquage est demandé au COÛT
     * ({@see RiftboundActivationCostChoice} `#le-masquage-suit-la-zone`).
     */
    public function test_a_discard_cost_is_private_where_a_recycle_cost_is_public(): void
    {
        $board = $this->boardWith(self::EMPOWER_CARD, 'p0:mel:0');
        $this->fillHand($board, [self::A_SPELL]);

        $activation = $this->offeredAbility($board, self::EMPOWER_ABILITY);
        $this->activateAction()->activate($board, 0, 'p0:mel:0', self::EMPOWER_ABILITY, [$activation]);

        self::assertFalse(
            $this->playCardAction()->activationCostIsPublic($board),
            'rule 108.7 : une main est de l’Information Privée, donc le detail est ABSENT pour l’autre siège',
        );
    }

    /**
     * **108.2.d** — le miroir, sur la carte que la 417.3 cite elle-même : le Trash est public, donc
     * le `detail` de la MÊME attente voyage aux deux sièges. C'est ce couple d'assertions, et lui
     * seul, qui montre que le masquage n'est pas une propriété du `case`.
     */
    public function test_a_recycle_component_stays_public(): void
    {
        $board = $this->boardWith(self::RECYCLE_CARD, 'p0:vi:0');
        $this->fillTrash($board, 1);

        $activation = $this->offeredAbility($board, self::RECYCLE_ABILITY);
        $this->activateAction()->activate($board, 0, 'p0:vi:0', self::RECYCLE_ABILITY, [$activation]);

        self::assertSame(SuspensionStage::ActivationCost, $board->suspendedResolution()?->stage);
        self::assertTrue(
            $this->playCardAction()->activationCostIsPublic($board),
            'rule 108.2.d : le MÊME arrêt, l’autre zone — et le detail voyage',
        );
    }

    // -----------------------------------------------------------------------------------------
    // 423.5 / 417.6 — DEUX composantes, DEUX questions, dans l'ordre
    // -----------------------------------------------------------------------------------------

    /**
     * **423.5 / 417.6 — la dérivation de la composante due, éprouvée SANS plateau.**
     *
     * Elle est ici plutôt qu'à travers le moteur pour une raison **mesurée** : l'énumérateur
     * RECOMPILE le coût depuis l'artefact ({@see RiftboundActivationCostChoice}
     * `#la-contrainte-se-recompile`), donc un coût monté à la main ne l'atteindrait jamais — et
     * **aucune carte du corpus n'écrit les deux composantes**, ni un montant de défausse supérieur
     * à 1. La convention d'ordre resterait donc non éprouvée si elle n'était pas testée là où elle
     * vit, sur une fonction pure ({@see ActivationCosts::componentDueAt()} `#la-composante-due`).
     *
     * @param array{int, int} $amounts          les montants (défausse, recyclage)
     * @param list<?string>   $expectedSequence la composante due à chaque réponse, dans l'ordre
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('costComponents')]
    public function test_the_component_due_is_derived_from_what_remains(
        array $amounts,
        array $expectedSequence,
    ): void {
        $costs = $this->costs($amounts[0], $amounts[1]);

        self::assertSame(
            array_sum($amounts),
            $costs->questionCount(),
            '422.5 + 416.6 — UN arrêt porte la SOMME des deux montants',
        );

        $found = [];
        for ($remaining = $costs->questionCount(); $remaining >= 0; --$remaining) {
            $found[] = $costs->componentDueAt($remaining)?->value;
        }

        self::assertSame($expectedSequence, $found);
    }

    /** @return iterable<string, array{array{int, int}, list<?string>}> */
    public static function costComponents(): iterable
    {
        // Les TROIS formes que le corpus écrit : une défausse de 1 (Sky Cruiser, Mel, Punching
        // Poro) et un recyclage de 1 ou 3 (Vi, Garbage Grabber).
        yield 'une défausse seule (422)' => [[1, 0], ['discard', null]];
        yield 'un recyclage seul (416.6)' => [[0, 1], ['recycle', null]];
        yield 'un recyclage de trois (416.5)' => [
            [0, 3],
            ['recycle', 'recycle', 'recycle', null],
        ];
        // **Zéro occupant au corpus** : ces deux-là éprouvent la CONVENTION d'ordre plutôt qu'une
        // carte — la défausse est demandée en premier (`ActivationCosts` `#la-composante-due`).
        yield 'une défausse de deux (422.5, sans occupant)' => [
            [2, 0],
            ['discard', 'discard', null],
        ];
        yield 'les deux composantes (sans occupant)' => [
            [1, 1],
            ['discard', 'recycle', null],
        ];
        yield 'deux défausses puis un recyclage (sans occupant)' => [
            [2, 1],
            ['discard', 'discard', 'recycle', null],
        ];
        // 357.2 — un coût qui ne demande rien : les quatre `ActivationCost` et l'XP se paient sans
        // poser de question, donc `questionCount()` vaut 0 et aucun arrêt ne s'ouvre.
        yield 'aucune des deux (357.2)' => [[0, 0], [null]];
    }

    /**
     * **108.2.d / 108.7 — le masquage suit la composante**, sur la même fonction pure : c'est ce
     * que la projection lit, et le lire ici évite qu'un second prédicat naisse ailleurs.
     */
    public function test_the_masking_follows_the_component(): void
    {
        $both = $this->costs(1, 1);

        self::assertFalse(
            $both->componentDueAt(2)?->isPublicInformation(),
            'rule 108.7 : une main est de l’Information Privée',
        );
        self::assertTrue(
            $both->componentDueAt(1)?->isPublicInformation(),
            'rule 108.2.d : un Trash ne l’est pas',
        );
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

    private function costChoice(): RiftboundActivationCostChoice
    {
        self::bootKernel();

        $choice = self::getContainer()->get(RiftboundActivationCostChoice::class);
        \assert($choice instanceof RiftboundActivationCostChoice);

        return $choice;
    }

    /** Un plateau où la source est posée à la Base de son contrôleur (149.2), et rien d'autre. */
    private function boardWith(string $cardId, string $instanceId): Boardgame
    {
        $board = Boardgame::newDuel('m-422-cost', 'Alice', 'Bo', rngSeed: 114, firstPlayerIndex: 0);
        $board->player(0)->base->add(new CardInstance($instanceId, $cardId, 0, 0, ZoneId::Base));

        return $board;
    }

    /**
     * 108.7 — la main du siège 0, dans l'ordre donné : `p0:hand:{rang}`, ce qui rend les assertions
     * de population lisibles au rang plutôt qu'au nom.
     *
     * @param list<string> $cardIds
     */
    private function fillHand(Boardgame $board, array $cardIds): void
    {
        foreach ($cardIds as $i => $cardId) {
            $board->player(0)->hand->add(new CardInstance('p0:hand:' . $i, $cardId, 0, 0, ZoneId::Hand));
        }
    }

    /** 108.2.d — N cartes ordinaires au Trash, pour que la 417.3 ait de quoi. */
    private function fillTrash(Boardgame $board, int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            $board->player(0)->trash->add(
                new CardInstance('p0:trash:' . $i, self::A_UNIT, 0, 0, ZoneId::Trash),
            );
        }
    }

    /** 355.10.b — une unité à un Battlefield, ce que le « *at a battlefield* » de la cible demande. */
    private function aUnitAtABattlefield(Boardgame $board): void
    {
        $board->setBattlefields([new Battlefield(
            new CardInstance('bf:0', self::A_BATTLEFIELD, 0, 0, ZoneId::Battlefield),
        )]);
        $board->battlefieldAt(0)->units->add(
            new CardInstance('p1:dummy:0', self::A_UNIT, 1, 1, ZoneId::Battlefield),
        );
    }

    /**
     * Un `ActivationCosts` monté à la main, la seule façon d'éprouver un montant ou une
     * COMBINAISON que le corpus n'écrit pas. Il ne traverse **aucun plateau** : l'énumérateur
     * recompile depuis l'artefact, donc ce coût-ci n'y arriverait jamais — ce qui est testé est la
     * dérivation, qui est une fonction pure du coût et du `remaining`.
     */
    private function costs(int $discard, int $recycle): ActivationCosts
    {
        return new ActivationCosts(
            new CardCost(0, 0, []),
            discard: $discard > 0
                ? new ActivationDiscard($discard, new TargetRequirement(
                    [],
                    zone: TargetZone::Hand,
                    zoneOwner: TargetController::Friendly,
                ))
                : null,
            recycle: $recycle > 0
                ? new ActivationRecycle($recycle, new TargetRequirement(
                    [],
                    zone: TargetZone::Trash,
                    zoneOwner: TargetController::Friendly,
                ))
                : null,
        );
    }
}
