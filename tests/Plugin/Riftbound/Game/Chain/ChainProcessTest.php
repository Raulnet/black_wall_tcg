<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Chain;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\TurnState;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **Le cycle FEPR sur une Chain à un item** (337-340) — le tour complet que la tranche promet :
 * finaliser, chaque siège reçoit son opportunité, un pass chacun, puis Resolve.
 *
 * Il se teste sur un `Boardgame` nu, sans session ni snapshot, parce que `ChainProcess` est une
 * fonction pure du plateau comme `RiftboundTurnEngine` — c'est la contrainte iso qui rend une
 * partie simulée et une partie réelle comparables.
 *
 * **Ce qu'aucun de ces tests ne prouve** : qu'une carte puisse arriver là. Rien ne pose d'item sur
 * la Chain en partie réelle avant la task-03 ; les items sont donc montés à la main ici, ce qui
 * est le seul producteur que cette tranche possède et qu'elle assume.
 */
final class ChainProcessTest extends TestCase
{
    /**
     * Le cycle entier, pas à pas — et **chaque frontière de pas est une fenêtre d'opportunité**
     * (arbitrage du 2026-08-12, `docs/tasks/task-02` « La découpe des pas »).
     */
    public function test_the_whole_cycle_on_a_one_item_chain(): void
    {
        $game = $this->gameWithAPendingSpellFrom(0);
        $process = new ChainProcess();

        // Étape 1 : Finalize (337.1). Personne n'avait Priority pendant qu'un item était Pending
        // (337.1.a) ; une fois finalisé, la 337.4 la donne au contrôleur du prochain item.
        self::assertNull($game->priorityIndex(), 'rule 337.1.a');
        $finalized = $process->finalize($game);

        self::assertSame('i-spell', $finalized?->instanceId);
        self::assertFalse($finalized->isPending(), 'rule 329.3');
        self::assertSame(0, $game->priorityIndex(), 'rule 337.4 / 312.2.c');
        self::assertFalse($process->readyToResolve($game), 'personne n’a encore passé');

        // Étape 2 → 3 : le contrôleur passe (338.1.b), l'adversaire reçoit son opportunité (339.2).
        $process->passPriority($game, 0);
        self::assertSame(1, $game->priorityIndex(), 'rule 339.2');
        self::assertFalse($process->readyToResolve($game), 'un seul des deux a passé');

        // L'adversaire passe à son tour : tous ont passé d'affilée (339.1).
        $process->passPriority($game, 1);
        self::assertTrue($process->readyToResolve($game), 'rule 339.1');
        self::assertNull($game->priorityIndex(), 'plus personne n’attend : le moteur doit résoudre');

        // Étape 4 : Resolve (340.1), puis 340.2 — la Chain est vide, on repart en Open State.
        $resolved = $process->resolve($game);

        self::assertSame('i-spell', $resolved?->instanceId);
        self::assertTrue($game->chainIsEmpty());
        self::assertSame(TurnState::NeutralOpen, $game->turnState(), 'rule 340.2');
    }

    /**
     * 337.3 puis 337.4 — deux items Pending se finalisent dans l'ordre où ils ont été ajoutés
     * (337.1.b), et **Priority ne bouge qu'à la fin** (337.1.a).
     */
    public function test_pending_items_are_finalized_oldest_first_without_passing_priority(): void
    {
        $game = $this->gameWithAPendingSpellFrom(0);
        $game->pushChainItem(new ChainItem('i-reaction', 1, ChainItemKind::Spell));
        $process = new ChainProcess();

        self::assertSame('i-spell', $process->finalize($game)?->instanceId, 'rule 337.1.b');
        self::assertNull($game->priorityIndex(), 'rule 337.1.a / 337.3 — il reste du Pending');

        self::assertSame('i-reaction', $process->finalize($game)->instanceId);
        // 337.4 : le « prochain item sur la Chain » est le plus récent, celui qui résoudra.
        self::assertSame(1, $game->priorityIndex(), 'rule 337.4');

        self::assertNull($process->finalize($game), 'plus rien à finaliser');
    }

    /**
     * 340.4 — la Chain n'est pas vide après une résolution : le contrôleur du **nouveau** plus
     * récent item gagne Priority, et l'étape 2 rouvre pour lui.
     */
    public function test_resolving_reopens_execute_for_the_next_item(): void
    {
        $game = $this->gameWithAPendingSpellFrom(0);
        $game->pushChainItem(new ChainItem('i-reaction', 1, ChainItemKind::Spell));
        $process = new ChainProcess();
        $process->finalize($game);
        $process->finalize($game);
        $process->passPriority($game, 1);
        $process->passPriority($game, 0);

        $process->resolve($game);

        self::assertFalse($game->chainIsEmpty(), 'rule 340.3/340.4 — il reste le premier sort');
        self::assertSame(0, $game->priorityIndex(), 'rule 340.4');
        self::assertSame(0, $game->chain()->passesInSequence(), 'les passes portaient sur l’item résolu');
    }

    /** 312.1 — passer Priority sans l'avoir est refusé, et le refus porte son code. */
    public function test_a_seat_without_priority_cannot_pass_it(): void
    {
        $game = $this->gameWithAPendingSpellFrom(0);
        $process = new ChainProcess();
        $process->finalize($game);

        try {
            $process->passPriority($game, 1);
            self::fail('rule 312.1 aurait dû refuser');
        } catch (TurnRuleViolationException $e) {
            self::assertSame(RefusalCode::NoPriority->value, $e->refusalCode);
            self::assertSame('312.1', $e->rule);
        }
    }

    /** 312.1.b — pendant qu'un item est Pending, personne n'a Priority, donc personne ne la passe. */
    public function test_nobody_can_pass_while_an_item_is_still_pending(): void
    {
        $game = $this->gameWithAPendingSpellFrom(0);

        $this->expectException(\LogicException::class);

        (new ChainProcess())->passPriority($game, 0);
    }

    /**
     * 338 — il n'y a pas de Priority à passer sans Chain, et **c'est une erreur de moteur, pas un
     * refus de joueur** : finir une phase est la 305, une autre règle et une autre action.
     */
    public function test_passing_priority_without_a_chain_is_engine_misuse(): void
    {
        $game = Boardgame::newDuel('m-fepr', 'Alice', 'Bo', rngSeed: 340);
        $game->setPhase(Phase::Main);

        $this->expectException(\LogicException::class);

        (new ChainProcess())->passPriority($game, $game->turnPlayerIndex());
    }

    /**
     * **355.8 — finaliser fait de chaque cible retenue un FAIT** (task-87, `ChainProcess`
     * `#le-choix-est-un-fait`).
     *
     * Trois choses à la fois, parce que ce sont les trois moitiés du ⚖️ n°1 :
     *
     * - **un cri par cible retenue** et pas un par item — la 809.1.c compte « *each time they
     *   choose* », donc un sort qui désigne deux unités les choisit deux fois ;
     * - **l'objet choisi en SOURCE** (383.4.a), ce qui laisse « *when I am chosen* » et « *when you
     *   choose a friendly unit* » entendre le même cri chacun par son bout ;
     * - **le contrôleur de l'item en siège** : c'est *lui* qui choisit, même quand la cible est
     *   ennemie.
     *
     * Un choix qui n'est pas une cible (un mode, une case) ne crie pas : la clef seule le dit,
     * et c'est pourquoi `chosenTargets()` filtre sur le préfixe plutôt que de rendre `choices`.
     */
    public function test_finalizing_shouts_one_choice_per_chosen_target(): void
    {
        $game = $this->gameWithAPendingSpellFrom(1);
        $item = $game->chain()->items()[0];
        $item->choose(ChainItem::TARGET_CHOICE_PREFIX . ':1', 'p0:enemy-unit');
        $item->choose(ChainItem::TARGET_CHOICE_PREFIX . ':0', 'p1:friendly-unit');
        $item->choose('mode:0', 2);

        (new ChainProcess())->finalize($game);

        $shouted = array_values(array_filter(
            $game->turnLedger()->entries(),
            static fn (EmittedEvent $fact): bool => $fact->event === GameEvent::Chosen,
        ));

        self::assertCount(2, $shouted, 'rule 809.1.c — « each time they choose »');
        // L'ordre est celui des RANGS d'instruction et non celui où les clefs ont été posées.
        self::assertSame('p1:friendly-unit', $shouted[0]->sourceInstanceId);
        self::assertSame('p0:enemy-unit', $shouted[1]->sourceInstanceId);
        self::assertSame([1, 1], array_map(
            static fn (EmittedEvent $fact): int => $fact->seatIndex,
            $shouted,
        ), 'le siège est le contrôleur de l’item, jamais celui de l’objet');
    }

    /**
     * **Un item sans cible ne crie rien**, et c'est le pendant du test ci-dessus : la 355.8 ne
     * s'applique qu'« *for all targets* », donc un sort qui n'en a aucune finalise en silence.
     * Un cri à vide ferait partir « *when you choose …* » sur chaque carte jouée.
     */
    public function test_finalizing_an_item_without_a_target_shouts_nothing(): void
    {
        $game = $this->gameWithAPendingSpellFrom(0);

        (new ChainProcess())->finalize($game);

        self::assertSame([], array_filter(
            $game->turnLedger()->entries(),
            static fn (EmittedEvent $fact): bool => $fact->event === GameEvent::Chosen,
        ));
    }

    /**
     * <a id="le-troisieme-gel"></a>
     * **383.3.a.2 / 346.1 — une capacité déclenchée RETIRÉE pendant un Showdown rend la parole.**
     *
     * Le troisième gel de ce dossier, et le même que les deux premiers : `removeChainItem()` retire
     * Priority à tout le monde dès que la Chain se vide (340.2), et cette sortie-là ne repassait pas
     * par le retour en Open State — donc le détenteur du Focus restait sans Priority, et
     * `RiftboundTurnEngine::awaitedSeat()` rendait `null` sur un plateau que personne ne pouvait
     * plus faire avancer. Mesuré : **20 parties sur 30** sur `Kennen Draft` / `Shen Champion Deck`,
     * sans qu'une ligne ne plante.
     *
     * **Le Focus ne passe PAS** (346.1) : la 383.3.a.2 déclare la capacité « *to have not
     * triggered* », donc la Chain est réputée ne s'être jamais ouverte.
     */
    public function test_a_withdrawn_trigger_gives_focus_and_priority_back_during_a_showdown(): void
    {
        $game = Boardgame::newDuel('m-withdraw', 'Alice', 'Bo', rngSeed: 383, firstPlayerIndex: 0);
        $game->setPhase(Phase::Main);
        $game->setBattlefields([new Battlefield(new CardInstance('bf:0', 'lieu', 0, 0, ZoneId::Battlefield))]);
        $game->beginShowdown(new Showdown(0));
        $game->grantFocus(0);

        $item = new ChainItem('i-trigger', 0, ChainItemKind::Ability, awaitsController: false);
        $game->pushChainItem($item);
        $game->grantPriorityTo(null);

        (new ChainProcess())->withdraw($game, $item);

        self::assertTrue($game->chainIsEmpty(), 'règle 383.3.a.2');
        self::assertSame(0, $game->focusIndex(), 'règle 346.1 — le Focus ne passe pas');
        self::assertSame(0, $game->priorityIndex(), 'règle 346 — et Priority revient avec lui');
    }

    /**
     * <a id="le-quatrieme-gel"></a>
     * **383.3.b.1 / 337.4 — une déclenchée RETIRÉE devant un item FINALISÉ rend la parole à son
     * contrôleur** (task-147).
     *
     * Le quatrième gel de ce dossier, et la même faute que le troisième : le retrait ne rendait la
     * parole que sur une Chain VIDE. Deux `Traveling Merchant` d'un même siège bougent, le premier
     * paie sa défausse de base et se finalise, le second n'a plus de main pour payer la sienne
     * (383.3.b.1) — la Chain garde le premier, sans Pending, et personne n'y tenait Priority.
     * Mesuré : `Renekton Draft` / `Zed Look At The Moves`, graine 17.
     */
    public function test_a_withdrawn_trigger_above_a_finalized_item_gives_priority_to_its_controller(): void
    {
        $game = Boardgame::newDuel('m-withdraw-over', 'Alice', 'Bo', rngSeed: 17, firstPlayerIndex: 1);
        $game->setPhase(Phase::Main);

        $finalized = new ChainItem('p1:ogn-185-298:2', 1, ChainItemKind::Ability, sourceAbilityIndex: 0, awaitsController: false);
        $withdrawn = new ChainItem('p1:ogn-185-298:1', 1, ChainItemKind::Ability, sourceAbilityIndex: 0, awaitsController: false);
        $game->pushChainItem($finalized);
        $game->pushChainItem($withdrawn);
        // 337.3 — le premier se finalise, le second est encore Pending : Priority ne bouge pas.
        (new ChainProcess())->finalize($game);
        self::assertNull($game->priorityIndex(), 'règle 337.3 — un Pending subsiste');

        (new ChainProcess())->withdraw($game, $withdrawn);

        self::assertSame([$finalized], $game->chain()->items(), 'règle 383.3.b.1 — seul le retiré part');
        self::assertSame(1, $game->priorityIndex(), 'règle 337.4 / 340.4 — le contrôleur du suivant reprend la parole');
    }

    /**
     * **329.3 / 812.1.c — finaliser une CARTE est un fait, et le registre du tour le porte.**
     *
     * C'est le fait que `[Legion]` compte, et il ne pouvait pas être `card_played` : celui-là part à
     * la RÉSOLUTION (419.4.a), donc un sort **contré** ne le crie jamais alors que la 812.1.c le
     * compte. Le cri porte le siège du CONTRÔLEUR de l'item et l'instance de la carte.
     */
    public function test_finalizing_a_card_shouts_that_it_was_finalized(): void
    {
        $game = $this->gameWithAPendingSpellFrom(1);

        (new ChainProcess())->finalize($game);

        $shouted = array_values(array_filter(
            $game->turnLedger()->entries(),
            static fn (EmittedEvent $fact): bool => $fact->event === GameEvent::CardFinalized,
        ));

        self::assertCount(1, $shouted, 'rule 329.3');
        self::assertSame('i-spell', $shouted[0]->sourceInstanceId);
        self::assertSame(1, $shouted[0]->seatIndex, 'rule 812.1.c — « by you »');
    }

    /**
     * **Une CAPACITÉ n'est pas une carte** (400, 812.1.c « *a card* »), donc elle ne crie rien.
     *
     * Sans ce filtre, une déclenchée finalisée aurait satisfait une `[Legion]` que la règle laisse
     * inactive — et la source d'une capacité ne quitte même pas sa zone (377.3.a.1).
     */
    public function test_finalizing_an_ability_shouts_no_card_finalized(): void
    {
        $game = Boardgame::newDuel('m-fepr-ab', 'Alice', 'Bo', rngSeed: 340, firstPlayerIndex: 0);
        $game->setPhase(Phase::Main);
        $game->pushChainItem(new ChainItem('i-src', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));
        $game->grantPriorityTo(null);

        (new ChainProcess())->finalize($game);

        self::assertSame([], array_filter(
            $game->turnLedger()->entries(),
            static fn (EmittedEvent $fact): bool => $fact->event === GameEvent::CardFinalized,
        ), 'rule 812.1.c — « a card »');
    }

    /** Un plateau en Main Phase avec un sort Pending du siège demandé, prêt pour l'étape 1. */
    private function gameWithAPendingSpellFrom(int $controllerIndex): Boardgame
    {
        $game = Boardgame::newDuel('m-fepr', 'Alice', 'Bo', rngSeed: 340, firstPlayerIndex: 0);
        $game->setPhase(Phase::Main);
        $game->pushChainItem(new ChainItem('i-spell', $controllerIndex, ChainItemKind::Spell));
        // 337.1.a — finaliser ne passe pas Priority, et la 312.2.a ne s'applique plus : le tour
        // est en Closed State dès que l'item est là.
        $game->grantPriorityTo(null);

        return $game;
    }
}
