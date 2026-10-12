<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Ce qui décide si un `play:` s'achève dans son pas** — le Rune Pool, et rien d'autre
 * (sous-tranche 5.1.3 de la task-19).
 *
 * <a id="pool-et-pas-le-nombre"></a>
 * ## Le critère a changé, et l'ancien était un rang de paiement sous un autre nom
 *
 * `RiftboundPlayCardAction::play()` achevait la carte dès qu'il n'y avait **qu'une** façon de
 * payer — même quand cette façon consistait à taper une rune. Une carte à 3 Energy devant trois
 * runes prêtes était donc jouée en épuisant les trois, sans que le joueur les ait cliquées : un
 * choix pré-fait par le serveur, ce que le ⚖️ de 5.1 refuse mot pour mot (« *rien n'est énuméré,
 * rien n'est choisi pour lui* »).
 *
 * Le critère est désormais celui que `RiftboundPaymentAction` `#pool-seul` appliquait déjà au tap :
 * **le pool couvre** (445.1). Ce fichier tient les deux branches sur le MÊME plateau à une ligne
 * près — l'Energy qu'on y met —, ce qui est la seule façon de montrer que c'est bien le pool et pas
 * la carte qui décide.
 *
 * `GameSessionPlayCardTest` déroule la même bascule sur une vraie partie ; celui-ci répond au
 * seuil, sans HTTP, donc sans que la question « qui a tapé » se pose.
 */
final class RiftboundPlayCardActionTest extends KernelTestCase
{
    /** `Shipyard Skulker` — une unité sans capacité, 3 Energy (356). */
    private const UNIT = 'ogn-175-298';

    /** Une rune de base Fury : 1 Energy en l'épuisant (164.2.a). */
    private const FURY_RUNE = 'ogn-007-298';

    /**
     * `Brazen Buccaneer` — 6 Energy, et un coût additionnel optionnel qui le ramènerait à 4.
     *
     * Voir `#brazen`, le test daté qui borne la forme du reste-à-payer.
     */
    private const ADDITIONAL_COST = 'ogn-002-298';

    /**
     * `Kai'Sa, Rebel` (Radiance) — un Chosen Champion que le compilateur refuse (`unsupported_ability` : `[Disarm]`
     * attend le règlement de Radiance) ; `Azir` jusqu'à la task-165, `Zilean, Time Mage` jusqu'à la task-209,
     * `K'Sante, Dauntless` jusqu'à la task-211, `Kai'Sa, Rebel` jusqu'à la task-223 (`[Disarm]` écrit) : `Ziggs, Short-Fused`
     * (rad-023-167, « *Abilities of friendly gear deal 1 Bonus Damage* », `unresolved`) l'a tenu jusqu'à la task-228, qui
     * écrit sa troisième source de Bonus Damage (713) : `Neeko, Blending In` (rad-167-167, `static:condition:unresolved`,
     * task-221) tient le rôle.
     */
    private const UNEXECUTABLE_CHAMPION = 'rad-167-167';

    /**
     * `Crackshot Corsair` — « *When I attack, deal 1 to an enemy unit **here*** » (383.4.e, 359.3.f.1).
     *
     * La carte de la tranche 3 de la task-40 : sa capacité **déclenchée** cible, et son « *here* »
     * borne les candidates à la Location de sa source.
     */
    private const TRIGGER_THAT_TARGETS = 'ogn-130-298';

    /** `Final Spark` — 8 Energy, « Deal 8 to a unit » : une clause SANS restriction de zone (355.9.a.1). */
    private const TARGETING_SPELL = 'ogs-022-024';

    /** `Mountain Drake` — 10 Might, aucun texte : elle encaisse 8 sans mourir, donc on mesure le ciblage. */
    private const TARGET_UNIT = 'ogn-142-298';

    /** 355.12 — `Adaptatron` : « *When I conquer, you may kill a gear. If you do, buff me.* » */
    private const DESIGNATING_COST_TRIGGER = 'ogn-056-298';

    /** Un gear du corpus, l'objet que ce coût désigne (`B.F. Sword`, sfd-161-221). */
    private const TARGET_GEAR = 'sfd-161-221';

    /**
     * **Le pool ne couvre pas : l'item reste Pending, et les runes restent PRÊTES.**
     *
     * Trois runes Fury pour 3 Energy ne laissent qu'une façon de payer, et c'est justement le cas
     * que l'ancien critère appliquait tout seul (`#pool-et-pas-le-nombre`). Les deux assertions qui
     * comptent sont les deux dernières : rien n'a été épuisé, donc rien n'a été décidé pour lui.
     */
    public function test_a_single_way_to_pay_leaves_the_item_pending_and_the_runes_ready(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $outcome = $this->play($board);

        self::assertNull($board->player(0)->hand->find('p0:unit:0'), 'rule 354 : la carte a quitté la main');
        self::assertNotNull($board->chain()->oldestPending(), 'rule 354.2 : l’item est Pending');
        self::assertSame('353', $outcome->rule, 'rule 445 : le pas s’arrête AVANT la 359.2.c');
        self::assertFalse($outcome->detail['paid'], 'rule 445.1 : rien n’a été retiré du Rune Pool');
        self::assertSame(
            [],
            array_filter(
                $board->player(0)->base->cards(),
                static fn (CardInstance $card): bool => $card->isExhausted(),
            ),
            'rule 164.2.a : AUCUNE rune n’a été épuisée — le joueur ne les a pas cliquées',
        );
    }

    /**
     * **Ce qu'il reste à payer est servi à côté**, et il vaut le Total Cost entier tant que rien
     * n'est tapé.
     *
     * La forme est fermée à deux clefs (`RiftboundPlayCardAction` `#reste-a-payer`) : la 357.2 en
     * ajoutera d'autres le jour où un coût non standard sera exécutable, et ce test verrouille
     * l'état d'aujourd'hui pour qu'une troisième clef soit un geste et non une dérive.
     */
    public function test_the_remaining_cost_is_the_whole_total_cost_while_nothing_is_tapped(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->play($board);

        self::assertSame(
            ['energy' => 3, 'power' => []],
            $this->action()->remainingCost($board, 0),
            'rule 357.1 : le Total Cost moins un pool vide',
        );
    }

    /**
     * **Le pool couvre : la carte finit sur le Board dans CE pas-ci** (337.2).
     *
     * Le même plateau, à une ligne près — les 3 Energy sont dans le Rune Pool. C'est le cas normal
     * de la séquence décidée : le joueur (ou la politique CPU, depuis la sous-tranche 5.1.1) a tapé
     * ses runes AVANT de poser sa carte, donc jouer reste **un seul pas**.
     */
    public function test_a_covering_pool_finishes_the_play_in_the_same_step(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        // 316.3 vide les Rune Pools à l'entrée en Main Phase : on remplit APRÈS `board()`.
        $board->player(0)->setEnergy(3);

        $outcome = $this->play($board);

        self::assertTrue($board->chainIsEmpty(), 'rules 337.2 / 340.1 : l’item a résolu');
        self::assertTrue($board->player(0)->base->contains('p0:unit:0'), 'rule 359.2.c');
        self::assertTrue($outcome->detail['paid'], 'rule 445.1 : le coût a été retiré du pool');
        self::assertSame(0, $board->player(0)->energy(), 'rule 445.1 : et il ne reste rien');
        self::assertNull(
            $this->action()->remainingCost($board, 0),
            'plus aucun item Pending, donc plus rien à payer',
        );
    }

    /**
     * **`Brazen Buccaneer` (ogn-002-298) borne la forme du reste-à-payer** — test DATÉ du
     * 2026-08-18, désigné par Raulnet.
     *
     * <a id="brazen"></a>
     * « *As you play me, you may discard 1 as an additional cost. If you do, reduce my cost by
     * :rb_energy_2:* » — un `additional_cost` **optionnel** (356.2) dont la conséquence est un
     * `cost_modifier` de −2 Energy sur son propre coût de jeu (356.4.f). Son reste-à-payer vaut
     * donc **6 ou 4** selon une décision que le joueur prend à l'étape 2 du Process of Play,
     * *avant* tout paiement.
     *
     * **⚠️ ET LE REFUS EST TOMBÉ (task-143), ce que ce test annonçait** : il disait « *le jour où
     * le refus tombe, ce test rougit et dit où aller* », et il a rougi. Les trois points qu'il
     * listait sont écrits, et dans son ordre :
     *
     * 1. le producteur d'`AwaitingKind::Choice` existait depuis la task-40 et la 143 le fait servir
     *    un item de CARTE — le MÊME arrêt que le coût d'une capacité activée (schéma 1.44) ;
     * 2. le reste-à-payer descend du **site unique** du Total Cost, qui applique la 356.1.b, la
     *    356.2 et la 356.4.f dans l'ordre du règlement
     *    ({@see \App\Plugin\Riftbound\Game\Play\CostResolver} `#le-cout-additionnel-dune-carte`) ;
     * 3. la 357.2 pose le `discard` dans le même `ActivationCosts` que le reste — « *any
     *    non-standard Cost … in any order* ».
     */
    public function test_the_additional_cost_of_brazen_buccaneer_is_read_and_offered(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile(self::ADDITIONAL_COST);

        self::assertTrue($compilation->isExecutable, 'rule 356.2 : elle est jouable depuis la task-143');

        $cost = $this->compiler()->cardAdditionalCostOf(self::ADDITIONAL_COST);

        self::assertNotNull($cost, 'rule 356.2 : son coût additionnel se lit');
        self::assertTrue($cost->optional, 'rule 356.2.b.1 : « *you may* » — il se déclare');
        self::assertSame(1, $cost->costs->discard?->amount, 'rule 423.5 : une carte à défausser');
        self::assertSame(1, $cost->questionCount(), 'rule 423.1.a : une question, une réponse');
        self::assertSame(2, $cost->reduction?->energy, 'rule 356.4.f : payer remise de deux Energy');
        self::assertFalse($cost->waivesBaseCost);
    }

    /**
     * **340.1 / 420.1.a — le garde qui se taisait sur un Chosen Champion.**
     *
     * `assertExecutable()` ne lisait que la main, donc un champion que le moteur ne sait pas
     * exécuter passait ce contrôle **en silence** — le refus était pris plus loin ou pas du tout,
     * alors que ce garde existe précisément pour qui contourne la liste offerte. Il lit désormais
     * les **deux** origines de la 420.1.a.
     *
     * La carte n'est pas en main, donc rien d'autre que la Champion Zone ne peut la trouver : c'est
     * ce qui fait de ce test la mesure du correctif et pas de son voisinage.
     */
    public function test_a_chosen_champion_the_engine_cannot_execute_is_refused_by_the_guard(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->championZone->add(
            new CardInstance('p0:champion:0', self::UNEXECUTABLE_CHAMPION, 0, 0, ZoneId::ChampionZone),
        );

        try {
            $this->action()->assertExecutable($board, 0, 'p0:champion:0');
            self::fail('Rule 340.1: this was expected to be refused.');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame(RefusalCode::EffectNotExecutable->value, $refusal->refusalCode);
            self::assertSame('340.1', $refusal->rule);
        }
    }

    /**
     * Et il reste MUET sur une carte qu'aucune des deux origines ne porte : ce n'est pas sa
     * question, et la 420.1.a y répond mieux depuis `PlayCard::fromOrigin()`.
     *
     * Le constat est l'**absence de refus** — une classe qui refuserait ici deux choses à la fois
     * rendrait `RefusalCode::NotInHand` faux la moitié du temps — et le plateau doit ressortir
     * intact, puisque ce garde ne mute rien.
     */
    public function test_the_guard_says_nothing_about_a_card_in_neither_origin(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->action()->assertExecutable($board, 0, 'p0:nowhere:0');

        self::assertTrue($board->chainIsEmpty(), 'aucun refus, et rien n’a bougé');
    }

    /**
     * **355.9 — ce que l'attente `target` a le droit de proposer, et rien d'autre.**
     *
     * <a id="cibles-descendues"></a>
     * ## Pourquoi cette assertion vit ici depuis la sous-tranche 5.5
     *
     * `GameSessionTargetTest` la portait sur `projection.legalActions` — « les deux unités du
     * plateau, et rien d'autre : ni les runes, ni la carte en main ». Le ⚖️ de la sous-tranche 5.5
     * (Raulnet, 2026-08-20) a tranché un retrait **TOTAL** de ce champ, attente `target` comprise,
     * en nommant son coût : les `target:{rang}:{instance}` ne vivaient QUE là, le rang n'étant pas
     * composable sans connaître l'instruction pendante, donc **le chemin humain de la 355.8 reste
     * sans porte jusqu'à la tranche 7**, qui servira les candidates par `awaiting.detail`.
     *
     * L'énumération, elle, n'a pas bougé d'une ligne : `FirstLegalTargetPolicy` la lit toujours par
     * `targetViewFor()`, et `POST /action` la revérifie. Ce test est ce qui la tient — sans lui, le
     * retrait du champ aurait emporté la seule vérification de son CONTENU, et le jour où la
     * tranche 7 rebranchera une porte, personne n'aurait su si ce qui sort est encore juste.
     *
     * **Trois exclusions comptent**, et ce sont elles que le plateau met en scène : les runes de la
     * Base ne sont pas des unités (classification du corpus), la carte encore en main est dans une
     * zone non publique (355.10.a), et le `stepIndex` dit **pour quelle instruction** on vise —
     * `Icathian Rain` en pose six d'affilée, et un écran qui l'ignorerait poserait six fois la même
     * question.
     */
    public function test_a_pending_target_offers_the_board_units_and_nothing_else(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardAwaitingATarget();
        $actions = $this->action()->pendingTargets($board);

        self::assertSame(
            ['target:0:p1:'.self::TARGET_UNIT.':0', 'target:0:p1:'.self::TARGET_UNIT.':1'],
            array_column($actions, 'id'),
            'rule 355.9.a.1 : les unités du Board, ni les runes ni la main',
        );
        self::assertSame([0, 0], array_column($actions, 'stepIndex'), 'la première instruction');
        self::assertSame('355.8', $actions[0]['rule'], 'la règle qui pose la question');
    }

    /**
     * **355.5.b — une capacité DÉCLENCHÉE Pending ouvre la question, et son item RESTE Pending.**
     *
     * C'est le pendant exact du coût de base de la task-39 un cran plus tôt dans le Process of
     * Play : la 355 est l'étape 2, la 357 l'étape 4. Le pas rendu est une **tâche imposée** — ouvrir
     * une question n'est la décision de personne —, donc il ne porte aucun `decidedBy`.
     */
    public function test_a_pending_trigger_that_targets_opens_the_question(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->boardWithATriggerToTarget(enemies: 2);

        $step = $this->action()->pendingAbility($board);

        self::assertNotNull($step);
        self::assertSame('chain:await_target', $step->actionId);
        self::assertSame('355.5.b', $step->rule);
        self::assertSame(0, $step->seatIndex, '337.1 — le contrôleur de la capacité');

        $suspended = $board->suspendedResolution();
        self::assertNotNull($suspended);
        self::assertSame(SuspensionStage::Target, $suspended->stage);
        self::assertSame(1, $suspended->remaining, '355.8 — une désignation par instruction');

        $item = $board->chain()->oldestPending();
        self::assertNotNull($item, '329 — l’item n’est PAS finalisé tant que la question est ouverte');
        self::assertFalse($item->awaitsController, '358.5 — personne ne l’a jouée, rien n’est reprenable');
    }

    /**
     * <a id="retiree"></a>
     * **355.8 — aucune cible légale RETIRE la capacité de la Chain** (383.3.a.2, `PlayCard`
     * `#retiree`), et c'est la décision de règle de cette tranche.
     *
     * La 355.8 écrit « *In order to put a spell **or ability** on the chain, valid choices **must**
     * be made for all targets* » : ce n'est pas une instruction qu'on ignore, c'est une
     * finalisation qui échoue. La 383.3.a.2 dit ce qu'il advient de l'item — « *removed from the
     * chain and considered to have **not triggered*** » — et la 358.5 le redit depuis l'autre bout.
     *
     * **Ce n'est PAS la 359.3.e.6**, et les confondre appliquerait la moitié d'une carte : celle-là
     * ignore une *instruction* dont la cible est devenue illégale entre le choix et la résolution,
     * donc l'item résout et ses AUTRES instructions s'exécutent. Ici rien n'a pu être choisi, donc
     * rien ne résout.
     *
     * Le plateau monté ici est réel plutôt que théorique : le Corsair attaque **seul** à un
     * Battlefield vide d'ennemis, et son « *enemy unit here* » n'a donc personne à viser.
     */
    public function test_a_trigger_with_no_legal_target_is_removed_from_the_chain(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->boardWithATriggerToTarget(enemies: 0);

        $step = $this->action()->pendingAbility($board);

        self::assertNotNull($step);
        self::assertSame('chain:no_legal_target', $step->actionId);
        self::assertSame('355.8', $step->rule);

        self::assertTrue($board->chainIsEmpty(), '383.3.a.2 — la capacité a quitté la Chain');
        self::assertNull($board->suspendedResolution(), 'aucune question n’a été ouverte');
    }

    /**
     * <a id="le-cout-qui-designe"></a>
     * **355.12 — l'objet d'un « *you may kill a gear* » se DÉSIGNE comme les autres cibles**
     * (task-117, `Adaptatron` ogn-056-298).
     *
     * La question posée à la finalisation est celle de la 355.5.b, au rang du pas — pas un second
     * arrêt imbriqué dans le oui/non de la 383.3.a.3, qui ne se pose qu'ENSUITE.
     *
     * **DEUX gears et non un** : la 355.10.d.2 tranche une question à réponse unique sans la poser,
     * et c'est ce que `test_a_designating_cost_with_a_single_object_is_not_asked()` mesure juste
     * en dessous.
     */
    public function test_a_designating_cost_asks_for_its_object_at_finalization(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->boardWithADesignatingCost(gears: 2);

        $step = $this->action()->pendingAbility($board);

        self::assertNotNull($step);
        self::assertSame('chain:await_target', $step->actionId);
        self::assertSame('355.5.b', $step->rule);
        self::assertSame(SuspensionStage::Target, $board->suspendedResolution()?->stage);
    }

    /**
     * **355.10.d.2 — un seul gear ne pose AUCUNE question** : la capacité finalise avec son objet
     * déjà retenu, et ce qui reste à décider est le oui/non de la résolution.
     */
    public function test_a_designating_cost_with_a_single_object_is_not_asked(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->boardWithADesignatingCost(gears: 1);

        $step = $this->action()->pendingAbility($board);

        self::assertNotNull($step);
        self::assertSame('chain:finalize_ability', $step->actionId);
        self::assertNull($board->suspendedResolution(), 'aucune question n’a été ouverte');
    }

    /**
     * **383.3.a.2 — sans gear sur le plateau, la capacité est RETIRÉE**, par le chemin partagé de
     * `#retiree` et pas par un second.
     *
     * **C'est un écart NOMMÉ au règlement, et il est dans le sens sûr** : un « *you may* » sans
     * objet aurait pu être simplement décliné (383.3.a.3), donc le moteur offre MOINS que la carte
     * — la stance que la task-83 a prise pour le « you may » nu, appliquée telle quelle.
     */
    public function test_a_designating_cost_with_no_object_removes_the_trigger(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->boardWithADesignatingCost(gears: 0);

        $step = $this->action()->pendingAbility($board);

        self::assertNotNull($step);
        self::assertSame('chain:no_legal_target', $step->actionId);
        self::assertSame('355.8', $step->rule);
        self::assertTrue($board->chainIsEmpty(), '383.3.a.2 — la capacité a quitté la Chain');
    }

    /**
     * 355.12 — `Adaptatron` à un Battlefield, sa capacité déjà sur la Chain, avec ou sans gear à
     * viser.
     */
    private function boardWithADesignatingCost(int $gears): Boardgame
    {
        $board = Boardgame::newDuel('m-designating-cost', 'Alice', 'Bo', rngSeed: 17);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $here = new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield));
        $here->units->add(new CardInstance('p0:adaptatron:0', self::DESIGNATING_COST_TRIGGER, 0, 0, ZoneId::Battlefield));
        for ($i = 0; $i < $gears; $i++) {
            $here->units->add(new CardInstance(
                sprintf('p1:gear:%d', $i),
                self::TARGET_GEAR,
                1,
                1,
                ZoneId::Battlefield,
            ));
        }

        $board->setBattlefields([$here, new Battlefield(
            new CardInstance('bf:1', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);

        $board->pushChainItem(new ChainItem(
            instanceId: 'p0:adaptatron:0',
            controllerIndex: 0,
            kind: ChainItemKind::Ability,
            sourceAbilityIndex: 0,
        ));

        return $board;
    }

    /**
     * **359.3.f.1 — « *here* » ne propose que la Location de la SOURCE**, et l'assertion qui compte
     * est l'absence.
     *
     * Le plateau porte **deux** unités ennemies au Battlefield du Corsair et une troisième à un
     * **autre** Battlefield. Sans la restriction, la troisième serait une candidate parfaitement
     * valide — même type, même contrôleur, sur le Board (355.9.a.1) —, donc c'est elle qui distingue
     * « le filtre est appliqué » de « il se trouve qu'il n'y en avait pas d'autre ».
     *
     * **Il en faut DEUX ici et pas une**, et la première rédaction l'a appris en rougissant : à une
     * seule candidate, la 355.10.d.2 la pose **sans demander** et l'offre est donc vide. Un test qui
     * lit une offre doit d'abord s'assurer qu'une question se pose.
     */
    public function test_here_restricts_the_candidates_to_the_source_location(): void
    {
        $this->skipWithoutArtifacts();
        $board = $this->boardWithATriggerToTarget(enemies: 2, elsewhere: true);

        $this->action()->pendingAbility($board);

        $locations = array_column($this->action()->pendingTargets($board), 'location');

        self::assertSame(
            ['battlefield:0', 'battlefield:0'],
            $locations,
            '359.3.f.1 — « ici », et nulle part ailleurs',
        );
    }

    /**
     * Un plateau où `Final Spark` vient d'être joué et attend sa cible (354 → 355).
     *
     * Deux `Mountain Drake` d'en face à un Battlefield, une unité **encore en main** au siège 0, et
     * huit runes prêtes — assez pour que la carte soit payable (donc offerte, 358.2) sans que rien
     * ne soit tapé : la 355 est l'étape 2 et la 357 l'étape 4, donc l'item s'arrête sur la cible
     * avant de s'arrêter sur le coût.
     */
    private function boardAwaitingATarget(): Boardgame
    {
        $board = Boardgame::newDuel('m-play-target', 'Alice', 'Bo', rngSeed: 12);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $board->player(0)->hand->add(new CardInstance('p0:spell:0', self::TARGETING_SPELL, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:unit:0', self::UNIT, 0, 0, ZoneId::Hand));

        for ($i = 0; $i < 8; $i++) {
            $board->player(0)->base->add(
                new CardInstance(sprintf('p0:rune:%d', $i), self::FURY_RUNE, 0, 0, ZoneId::Base),
            );
        }

        $board->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);
        for ($i = 0; $i < 2; $i++) {
            $board->battlefieldAt(0)->units->add(new CardInstance(
                sprintf('p1:%s:%d', self::TARGET_UNIT, $i),
                self::TARGET_UNIT,
                1,
                1,
                ZoneId::Battlefield,
            ));
        }

        $offer = $this->seatOffer()->of($board, 0);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];
        $this->action()->play($board, 0, 'p0:spell:0', $base);

        return $board;
    }

    /**
     * **Un item de capacité DÉCLENCHÉE, Pending, posé comme la 383.3 le pose.**
     *
     * `pushChainItem()` reçoit exactement ce que `RiftboundTriggerDetector::place()` lui donne — la
     * source, son contrôleur, le rang de la capacité, sa section — et **rien de plus** :
     * `awaitsController` prend son défaut `false`, ce qui est la propriété que la 355.5.b oblige à
     * contourner autrement (`SuspensionStage` `#deux-axes`).
     *
     * @param int  $enemies   combien d'unités ennemies au Battlefield de la source
     * @param bool $elsewhere pose une ennemie de plus à un AUTRE Battlefield, celle que « here »
     *                        doit écarter
     */
    private function boardWithATriggerToTarget(int $enemies, bool $elsewhere = false): Boardgame
    {
        $board = Boardgame::newDuel('m-trigger-target', 'Alice', 'Bo', rngSeed: 13);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $here = new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield));
        $here->units->add(new CardInstance('p0:corsair:0', self::TRIGGER_THAT_TARGETS, 0, 0, ZoneId::Battlefield));
        for ($i = 0; $i < $enemies; $i++) {
            $here->units->add(new CardInstance(
                sprintf('p1:%s:%d', self::TARGET_UNIT, $i),
                self::TARGET_UNIT,
                1,
                1,
                ZoneId::Battlefield,
            ));
        }

        $far = new Battlefield(new CardInstance('bf:1', 'a-battlefield', 0, 0, ZoneId::Battlefield));
        if ($elsewhere) {
            $far->units->add(new CardInstance(
                sprintf('p1:%s:far', self::TARGET_UNIT),
                self::TARGET_UNIT,
                1,
                1,
                ZoneId::Battlefield,
            ));
        }

        $board->setBattlefields([$here, $far]);

        $board->pushChainItem(new ChainItem(
            instanceId: 'p0:corsair:0',
            controllerIndex: 0,
            kind: ChainItemKind::Ability,
            sourceAbilityIndex: 0,
        ));

        return $board;
    }

    /**
     * <a id="brazen-paye"></a>
     * **356.2.b.1 / 423 — la forme DÉCLARÉE s'annonce, DEMANDE, puis finalise à son prix réduit.**
     *
     * Le parcours entier d'un coût additionnel qui DÉSIGNE, en trois pas et dans l'ordre du Process
     * of Play : l'étape 2 déclare (`play:…:additional`), l'étape 4 demande *quelle* carte défausser
     * (423.1.a) par le MÊME arrêt qu'un coût de capacité activée (schéma 1.44), et le pas du moteur
     * qui referme achève la carte — dont le Total Cost vaut **4** et non 6, la 356.4.f ayant retiré
     * les deux Energy que payer déclenche.
     *
     * **Le pool porte SIX Energy et il en reste DEUX** : c'est ce chiffre qui rend la mesure
     * lisible. Sans la remise de la 356.4.f au site unique du Total Cost, la carte coûterait six et
     * le pool finirait à zéro.
     */
    public function test_a_declared_additional_cost_asks_for_a_card_then_finalises_at_the_reduced_price(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWithABrazenBuccaneer();
        $offer = $this->seatOffer()->of($board, 0);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        $this->action()->play($board, 0, 'p0:brazen', $base, 'base', 'additional');

        $suspended = $board->suspendedResolution();

        self::assertNotNull($suspended, 'rule 357.2 : le coût additionnel demande');
        self::assertSame(SuspensionStage::ActivationCost, $suspended->stage, 'rule 417.3 : le MÊME arrêt');
        self::assertSame(1, $suspended->remaining, 'rule 423.5 : une carte à désigner');
        self::assertCount(1, $board->chain()->items(), 'rule 354.1 : l’item est Pending');

        $this->action()->chooseDiscard($board, 0, 'choice:0:p0:spare');

        self::assertSame('p0:spare', $board->player(0)->trash->cards()[0]->instanceId, 'rule 423.1 : elle part au Trash');

        $outcome = $this->payment()->completeActivationCost($board);

        self::assertNull($board->suspendedResolution(), 'rule 417.3 : l’arrêt est refermé');
        self::assertSame([], $board->chain()->items(), 'rule 337.2 : l’unité a résolu à sa finalisation');
        self::assertNotNull($board->player(0)->base->find('p0:brazen'), 'rule 359.2 : l’unité est posée');
        self::assertSame(2, $board->player(0)->energy(), 'rule 356.4.f : quatre Energy payées, pas six');
        self::assertSame(0, $outcome->seatIndex, 'le pas est celui du siège qui joue');
    }

    /**
     * **356.4.f.1 — un coût additionnel optionnel PAYÉ ne se redemande pas** (task-178, entrée 5).
     *
     * ```
     * 356.4.f.1. An optional additional cost was "paid" if the player made the decision to pay it.
     * ```
     *
     * Le gel de `Lux Proving Grounds` / `Jinx Champion Deck Origin`, graine 18, réduit à son plateau :
     * le pool porte **quatre** Energy — la forme nue (six) n'est pas payable, seule la déclarée (quatre)
     * l'est —, et la défausse désigne la **dernière** carte de la main. La relecture de l'item Pending
     * redemandait alors une carte à défausser, ne la trouvait plus, et `pending()` rendait `null` :
     * l'arrêt se refermait sans achever la carte, et l'item restait Pending sur un pool qui le couvre.
     */
    public function test_a_paid_optional_additional_cost_is_not_asked_again_when_the_pending_item_is_read(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWithABrazenBuccaneer(energy: 4);
        $offer = $this->seatOffer()->of($board, 0);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];
        /** @var list<\App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCard> $plays */
        $plays = $offer['plays'];
        $ids = array_column($this->turnActions()->forMainPhase($base, $plays), 'id');

        self::assertNotContains('play:p0:brazen:base', $ids, 'rule 357.1 : la forme nue coûte six, le pool en porte quatre');
        self::assertContains('play:p0:brazen:base:additional', $ids, 'rule 356.4.f : la déclarée en coûte quatre');

        $this->action()->play($board, 0, 'p0:brazen', $base, 'base', 'additional');
        $this->action()->chooseDiscard($board, 0, 'choice:0:p0:spare');

        self::assertSame(0, $board->player(0)->hand->count(), 'rule 423.1 : la défausse a vidé la main');

        $this->payment()->completeActivationCost($board);

        self::assertSame([], $board->chain()->items(), 'rule 356.4.f.1 : le coût payé ne se redemande pas, la carte finit');
        self::assertNotNull($board->player(0)->base->find('p0:brazen'), 'rule 359.2 : l’unité est posée');
        self::assertSame(0, $board->player(0)->energy(), 'rule 357.1 : quatre Energy payées');
    }

    /**
     * **La forme NUE reste offerte à côté**, et c'est ce qui distingue un coût OPTIONNEL d'un
     * obligatoire : `play:{instance}:base` et `play:{instance}:base:additional` sont deux entrées
     * de la même offre, et seule la seconde demande une défausse.
     */
    public function test_both_forms_are_offered_and_only_the_declared_one_is_reduced(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardWithABrazenBuccaneer();
        $offer = $this->seatOffer()->of($board, 0);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];
        /** @var list<\App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCard> $plays */
        $plays = $offer['plays'];
        $ids = array_column($this->turnActions()->forMainPhase($base, $plays), 'id');

        self::assertContains('play:p0:brazen:base', $ids, 'rule 356.2.b : la forme nue reste offerte');
        self::assertContains('play:p0:brazen:base:additional', $ids, 'rule 356.2.b.1 : et la déclarée');
    }

    /** Un plateau en Main Phase, `Brazen Buccaneer` en main, une carte à défausser, `$energy` Energy au pool. */
    private function boardWithABrazenBuccaneer(int $energy = 6): Boardgame
    {
        $board = Boardgame::newDuel('m-brazen', 'Alice', 'Bo', rngSeed: 11);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $board->player(0)->hand->add(new CardInstance('p0:brazen', self::ADDITIONAL_COST, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:spare', self::UNIT, 0, 0, ZoneId::Hand));

        // 166.3 — le pool porte SIX Energy : la forme nue en coûte six et la forme déclarée quatre,
        // donc les deux sont offertes et l'écart de deux est exactement ce que la 356.4.f retire.
        $board->player(0)->setEnergy($energy);

        return $board;
    }

    private function turnActions(): RiftboundTurnActions
    {
        $service = static::getContainer()->get(RiftboundTurnActions::class);
        \assert($service instanceof RiftboundTurnActions);

        return $service;
    }

    private function payment(): RiftboundPaymentAction
    {
        $service = static::getContainer()->get(RiftboundPaymentAction::class);
        \assert($service instanceof RiftboundPaymentAction);

        return $service;
    }

    private function play(Boardgame $board): TurnTaskOutcome
    {
        $offer = $this->seatOffer()->of($board, 0);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        return $this->action()->play($board, 0, 'p0:unit:0', $base, 'base');
    }

    /** Un plateau en Main Phase ouverte, l'unité en main, trois runes Fury prêtes, pool VIDE. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-play-card', 'Alice', 'Bo', rngSeed: 11);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        $board->player(0)->hand->add(new CardInstance('p0:unit:0', self::UNIT, 0, 0, ZoneId::Hand));

        for ($i = 0; $i < 3; $i++) {
            $board->player(0)->base->add(
                new CardInstance(sprintf('p0:rune:%d', $i), self::FURY_RUNE, 0, 0, ZoneId::Base),
            );
        }

        return $board;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    /** Les artefacts CardAst sont gitignorés : sans eux, aucune carte n'est jouable. */
    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::UNIT) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
