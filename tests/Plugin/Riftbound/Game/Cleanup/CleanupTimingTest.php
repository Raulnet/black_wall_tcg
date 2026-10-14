<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\Attach;
use App\Plugin\Riftbound\Game\Action\Banish;
use App\Plugin\Riftbound\Game\Action\Buff;
use App\Plugin\Riftbound\Game\Action\Burn;
use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\Counter;
use App\Plugin\Riftbound\Game\Action\CreateToken;
use App\Plugin\Riftbound\Game\Action\Discard;
use App\Plugin\Riftbound\Game\Action\Disempower;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\Empower;
use App\Plugin\Riftbound\Game\Action\ExpireTurn;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\LeaveChain;
use App\Plugin\Riftbound\Game\Action\PlaceInZone;
use App\Plugin\Riftbound\Game\Action\Ready;
use App\Plugin\Riftbound\Game\Action\ReadyAll;
use App\Plugin\Riftbound\Game\Action\Recall;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ReturnToHand;
use App\Plugin\Riftbound\Game\Action\ScoreHolds;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Action\Stun;
use App\Plugin\Riftbound\Game\Action\TurnDraw;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\PoolCandidates;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\PlayDestinations;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\PlayPermissions;
use App\Plugin\Riftbound\Game\Play\RunePoolPayment;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\Turn\TurnTaskId;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Tests\Plugin\Riftbound\Game\Effect\DeclaredAffectedObjects;
/**
 * **Les timings de la 319** — un Cleanup est-il rendu Outstanding là où la règle le dit ?
 *
 * <a id="deux-questions"></a>
 * ## Deux questions, et il faut les deux
 *
 * « Le Cleanup court-il après avoir joué une carte ? » se prouve en regardant le plateau : on y
 * pose une unité à Lethal Damage, on joue, et on regarde si elle est au Trash. C'est le test de
 * comportement, et c'est le meilleur — il éprouve l'insertion *et* la routine.
 *
 * Mais plusieurs timings tombent dans le **même appel** — `begin()` en rend deux Outstanding
 * (319.3 puis 319.1) et `complete()` jusqu'à quatre — donc aucun comportement ne les distingue.
 * D'où le recensement, qui lit les sources et pose l'autre question : **existe-t-il un `case` que
 * personne n'appelle**. C'est l'idiome de `RefusalCodeTest`, et pour la même raison — aucun test
 * de comportement ne peut trouver ce qu'on a oublié d'écrire.
 *
 * <a id="huitieme"></a>
 * **La 319.8 a gagné son `case` avec la task-06**, et c'est le recensement qui l'a réclamé jusque-là
 * : « *After a Move is completed* » supposait le Standard Move (144), donc une valeur sans
 * producteur — une promesse que rien ne tient, même discipline qu'`AwaitingKind::producers()`. Les
 * huit occasions de la 319 ont désormais chacune leur site.
 */
use PHPUnit\Framework\TestCase;

final class CleanupTimingTest extends TestCase
{
    /**
     * Chaque site où un Cleanup devient Outstanding, dans l'ordre du fichier.
     *
     * La table **est** le recensement : elle se lit comme la liste des moments où ce moteur remet
     * le Board en cohérence, et un appel ajouté ailleurs la fait échouer tant qu'il n'y figure pas.
     *
     * @var array<string, list<string>>
     */
    private const SITES = [
        // 319.6 / 319.7 — les quatre gestes de la 164.2, **dans l'ordre du fichier** : épuiser et
        // le rendre (un statut change, 416), recycler et reprendre (un Game Object quitte le Board
        // ou y revient, 417.1.b). Le site est là et pas chez ses appelants depuis la sous-tranche
        // 5.1.1 de la task-19 : `PlayCard::pay()` le posait pour le paiement d'une carte,
        // `RiftboundAddAbilityAction` ne le posait pas du tout, et le geste d'un joueur devait donc
        // un ménage que le même geste d'une machine ne devait pas (`AddAbilities` `#menage`).
        'src/Plugin/Riftbound/Game/Action/AddAbilities.php' => [
            'StatusChanged',      // 319.7 — 164.2.a, la carte est épuisée
            'StatusChanged',      // 319.7 — 204.3.a, épuisée en payant un montant (task-171, `#payer-pour-ajouter`)
            'StatusChanged',      // 319.7 — l'annulation, qui la rend prête (`#undo`)
            'BoardChanged',       // 319.6 — 164.2.b / 417.1.b, la rune quitte le Board
            'BoardChanged',       // 319.6 — l'annulation, qui l'y ramène
        ],
        // 319.8 / 455 — « *When a Move action is complete, perform a Cleanup.* » Un seul site, et
        // c'est ce que la 448.3 garantit : un Move est instantané et ne passe pas par la Chain, donc
        // il n'a qu'un moment où il s'achève.
        'src/Plugin/Riftbound/Game/Action/StandardMove.php' => [
            'MoveCompleted',      // 319.8 — le Move simultané (144.3, task-232) : UNE action, UN Cleanup
            'MoveCompleted',      // 319.8 — un Move d'une unité
        ],
        // 319.1 — un Showdown qui se ferme (348) et un Combat qui se termine (468.7) font tous deux
        // repasser le tour d'un Showdown State à un Neutral State. **Le Combat Cleanup de la 468.1
        // n'est PAS ici** : c'est un `SpecialCleanup` invoqué par `invokeSpecial()`, pas un
        // déclencheur de la 319 — la 324 en fait une étape de la Resolution, pas une réaction à un
        // changement d'état.
        'src/Plugin/Riftbound/Game/Combat/CombatProcess.php' => [
            // 319.7 — 466.2.c.3 : les unités présentes au Battlefield contesté gagnent leur
            // désignation **maintenant**, et la 323.2 en reste le seul écrivain
            // (`CombatProcess` `#designations-maintenant`, task-23 tranche 1). Sans ce site, rien ne
            // faisait courir de Cleanup entre l'ouverture du Combat et le Damage Step, donc la 467.2
            // sommait la Might d'unités **sans désignation** — invisible jusqu'à `[Assault X]`.
            'StatusChanged',      // 319.7 — 466.2.c.3, à l'ouverture d'un Combat
            'StateChanged',       // 319.1 — 348.2, le Non-Combat Showdown se ferme
            'StateChanged',       // 319.1 — 468.7, le Combat se termine
        ],
        'src/Plugin/Riftbound/Game/Play/PlayCard.php' => [
            'PendingItemAdded',   // 319.3 — la carte arrive sur la Chain (354)
            'StateChanged',       // 319.1 — et l'état se ferme (354.1)
            // 402.1 (task-29) — `activate()` pose le MÊME couple, et c'est ce qui rend l'option A
            // du ⚖️ n°1 lisible ici : une capacité activée ferme l'état exactement comme une carte
            // (« *players need to take note that it is now a Closed State* », 377.3.a.1), sans
            // qu'aucun carton ne bouge. Ni 319.5 ni 319.6 ne l'accompagnent — rien ne quitte de
            // zone et rien n'entre sur le plateau.
            'PendingItemAdded',   // 319.3 — l'item de la capacité arrive sur la Chain (402.1)
            'StateChanged',       // 319.1 — et l'état se ferme (377.3.a.1)
            // 415.4 (task-219) — la source qu'une remise déclarée fait payer s'épuise à la finalisation (`complete()`,
            // `CostModifier` `#une-remise-qui-se-paie`) : un statut a changé.
            'StatusChanged',
            'ItemFinalized',      // 319.4 — 359.1 / 329.3
            'StateChanged',       // 319.1 — un sort *lingers*, la fenêtre s'ouvre (359.3.c)
            'ItemRemoved',        // 319.5 — 337.2, l'unité quitte la Chain
            'BoardChanged',       // 319.6 — 359.2.c, elle entre sur le plateau
            'StateChanged',       // 319.1 — 340.2, la Chain est vide
            // La REPRISE (445.2.a → 358.5, sous-tranche 5.1.5) : deux déclencheurs et pas trois.
            // La carte quitte la Chain (319.5) et l'état a pu rouvrir (319.1) ; elle ne va PAS sur
            // le plateau, donc aucun 319.6 — elle rentre dans une zone non-Board (420.1.a).
            'ItemRemoved',        // 319.5 — 358.5, l'item et la carte quittent la Chain
            'StateChanged',       // 319.1 — 340.2 / 310.1, l'état a peut-être rouvert
            'BoardChanged',       // 319.6 — les effets d'un sort qui résout (340.1)
            'ItemRemoved',        // 319.5 — le sort quitte la Chain
            'StateChanged',       // 319.1 — 340.2 de nouveau
            // 383.3.b.1 (task-228) — le coût de base « *kill this to* » PAYÉ (`PlayCard` `#tuer-la-source`) : la source
            // a quitté le Board par la Kill Instruction.
            'BoardChanged',       // 319.6 — 429.1.a.1, un Kill a pu vider une Location
            // 383.3.b.1 (task-39) — un coût de base IMPAYABLE. La capacité n'est pas finalisée et
            // quitte la Chain, donc les deux mêmes déclencheurs que la reprise de la 358.5 : l'item
            // s'en va (319.5) et l'état a pu rouvrir (319.1). Aucun 319.6 — rien n'a résolu, donc
            // rien n'est arrivé sur le Board ; et aucun 319.4, puisque c'est la finalisation même
            // qui n'a pas eu lieu.
            'ItemRemoved',        // 319.5 — 383.3.b.1, la capacité quitte la Chain sans finaliser
            'StateChanged',       // 319.1 — 310.1, l'état a peut-être rouvert
            // 415.4 (task-156) — un objet ami DÉSIGNÉ épuisé pour payer un coût additionnel de carte
            // (`PlayCard` `#epuiser-pour-payer`) : un statut a changé.
            'StatusChanged',      // 319.7 — 415.1
            // 124 (task-165) — un objet ami DÉSIGNÉ rendu à la main pour payer un coût additionnel de
            // carte (`PlayCard` `#rendre-pour-payer`) : le même déclencheur que son jumeau.
            'StatusChanged',      // 319.7 — 124
            // 357.2 (task-29, tranche 2) — un coût NON STANDARD payé. Deux déclencheurs et pas un :
            // un `exhaust` ou un `spend_buff` change un STATUT (319.7), un `kill` retire l'objet du
            // Board (319.6). Ils sont posés ensemble parce que la liste est payée d'un bloc, et
            // qu'un Cleanup de plus est absorbé par le point fixe de la 322 — poser le seul qui
            // s'applique demanderait de relire les coûts une troisième fois.
            'StatusChanged',      // 319.7 — 415 / 702.2.b
            'BoardChanged',       // 319.6 — 429.1.a.1, un Kill a pu vider une Location
            // Le `StatusChanged` de `pay()` a été RETIRÉ le 2026-08-17 : la 319.7 d'une rune
            // activée appartient à `AddAbilities`, qui la pose pour les deux chemins
            // (`PlayCard` `#menage-ailleurs`). Un site déplacé, jamais un site perdu.
        ],
        // **Un site pour deux appelants** : `perform()` et `pass()` changent tous deux de Phase et
        // passent par `cleanupIfPhaseChanged()`, qui nomme le déclencheur une seule fois. C'est la
        // forme voulue — la 319.2 pose une condition (« la Phase a-t-elle changé ? »), et l'écrire
        // deux fois serait deux endroits où se tromper. Les deux chemins ont chacun leur test de
        // comportement ci-dessous.
        'src/Plugin/Riftbound/Game/Turn/RiftboundTurnEngine.php' => [
            'PhaseChanged',       // 319.2
        ],
    ];

    /**
     * **Aucun timing n'est anonyme, et le recensement dit où il est.**
     *
     * L'échec le plus utile de ce test est celui qu'on ne cherchait pas : un appel ajouté dans un
     * fichier que la table ne connaît pas.
     */
    public function test_every_cleanup_site_is_accounted_for(): void
    {
        $found = [];

        foreach ($this->sources() as $relative => $source) {
            $triggers = $this->triggersIn($source);

            if ($triggers !== []) {
                $found[$relative] = $triggers;
            }
        }

        self::assertSame(self::SITES, $found, 'le recensement des timings de la 319');
    }

    /**
     * **Et l'inverse : aucun `case` n'attend un site.**
     *
     * Un déclencheur ajouté « pour la suite » est un moment que l'enum annonce et que le moteur
     * n'atteint jamais. La 319.8 est écartée en n'ayant pas de `case` du tout (`#huitieme`), ce qui
     * est précisément ce que cette discipline demande.
     */
    public function test_no_trigger_exists_without_a_site(): void
    {
        $used = array_unique(array_merge(...array_values(self::SITES)));

        foreach (CleanupTrigger::cases() as $case) {
            self::assertContains($case->name, $used, sprintf(
                'CleanupTrigger::%s n’est levé nulle part — un timing sans site est une promesse vide',
                $case->name,
            ));
        }
    }

    /** Chaque `case` cite la règle qui le fonde, et toutes sont des sous-règles de la 319. */
    public function test_every_trigger_cites_a_sub_rule_of_319(): void
    {
        foreach (CleanupTrigger::cases() as $case) {
            self::assertMatchesRegularExpression('/^319\.[1-8]$/', $case->rule());
        }
    }

    /**
     * **319.2 — après une transition de Phase.**
     *
     * Le test de comportement : une unité condamnée sur le plateau, une tâche du tour qui change de
     * Phase, et elle est au Trash au retour. C'est aussi ce qui prouve que le Victory Check a bien
     * un siège ailleurs que dans `ScoreHolds`.
     */
    public function test_a_phase_transition_runs_a_cleanup(): void
    {
        $game = $this->board(runes: 0);
        $game->setPhase(Phase::Awaken);
        $doomed = $this->doomed($game);

        // Awaken → Beginning : la tâche de la 315.1.b, puis la transition de la 319.2.
        $this->engine()->perform($game, TurnTaskId::AwakenReady);

        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId), 'rule 319.2');
    }

    /**
     * **319.2 — la 305 aussi change de Phase**, et par un autre chemin que `perform()`.
     */
    public function test_ending_the_main_phase_runs_a_cleanup(): void
    {
        $game = $this->board(runes: 0);
        $doomed = $this->doomed($game);

        $this->engine()->pass($game, 0);

        self::assertSame(Phase::Ending, $game->currentPhase());
        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId), 'rule 319.2 via 305');
    }

    /**
     * **319.7 — épuiser une rune est un changement de statut**, et le chemin d'un JOUEUR le doit
     * autant que celui d'un paiement.
     *
     * <a id="le-geste-dun-joueur"></a>
     * ## Ce que ce cas garde, et pourquoi il n'existait pas avant le 2026-08-17
     *
     * Le ménage était posé par `PlayCard::pay()` et par personne d'autre : la même rune épuisée
     * devait un Cleanup quand elle payait une carte et n'en devait **aucun** quand un joueur
     * cliquait dessus (`RiftboundAddAbilityAction` → `AddAbilities`, la 164.2.a toute seule). La
     * sous-tranche 5.1.1 de la task-19 a fait emprunter ce second chemin à un siège CPU, ce qui a
     * rendu le défaut partagé — il est corrigé dans le même livrable, avec un site unique
     * (`AddAbilities` `#menage`).
     *
     * Le test appelle donc `AddAbilities` **directement**, sans passer par un Process of Play :
     * c'est la seule façon de prouver que le geste nu rend un Cleanup Outstanding.
     */
    public function test_exhausting_a_rune_on_its_own_runs_a_cleanup(): void
    {
        $game = $this->board(runes: 1);
        $doomed = $this->doomed($game);

        $this->abilities()->exhaust($game, 0, 'p0:rune:0', AddAbility::ruleGrantedRuneEnergy());

        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId), 'rule 319.7');
    }

    /**
     * **319.6 — une rune recyclée QUITTE le Board** (417.1.b), ce qui est l'autre moitié de
     * `#le-geste-dun-joueur` et une autre sous-règle.
     *
     * Elle n'est pas rangée sous la 319.7 : la 319.6 nomme « *Game Objects enter or leave the
     * Board* », et c'est le plus grand des deux faits que ce geste produit — le drapeau d'épuisement
     * qu'il efface au passage n'a plus de sens une fois la carte dans un deck.
     */
    public function test_recycling_a_rune_runs_a_cleanup(): void
    {
        $game = $this->board(runes: 1);
        $doomed = $this->doomed($game);

        $this->abilities()->recycle($game, 0, 'p0:rune:0', 'fury');

        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId), 'rule 319.6');
    }

    /**
     * **322 — le point fixe s'arrête**, et un tap n'y fait pas boucler le Cleanup.
     *
     * La garde de la 322.1 vit sur l'instance (`Cleanup::$running`), donc le vrai risque d'un site
     * de plus est un Cleanup rendu Outstanding **pendant** un Cleanup. `AddAbilities` n'est appelé
     * par aucune sous-étape de la 323, donc le cas ne se produit pas — mais la boucle lève au bout
     * de {@see Cleanup::MAX_ITERATIONS} et ce test constate qu'elle ne lève pas, sur la séquence la
     * plus dense que ces quatre gestes permettent : épuiser, rendre, recycler, reprendre.
     */
    public function test_the_four_gestures_never_spin_the_fixed_point(): void
    {
        $game = $this->board(runes: 1);
        $abilities = $this->abilities();
        $energy = AddAbility::ruleGrantedRuneEnergy();

        $abilities->exhaust($game, 0, 'p0:rune:0', $energy);
        $abilities->readyBack($game, 0, 'p0:rune:0', $energy);
        $abilities->recycle($game, 0, 'p0:rune:0', 'fury');
        $abilities->takeBack($game, 0, 'p0:rune:0', 'fury');

        // La rune est revenue à sa Base, prête, et le pool est vide : aucun tour de boucle n'a
        // laissé le plateau à moitié défait (322 : « *repeat until nothing is observed* »).
        self::assertTrue($game->player(0)->base->contains('p0:rune:0'), 'rule 417.1 — reprise');
        self::assertSame(0, $game->player(0)->energy(), 'rule 430.1 — les deux annulations ont rendu');
    }

    /**
     * **319.3 / 319.1 — poser un Pending Item sur la Chain, et fermer l'état.**
     *
     * Les deux tombent dans `begin()` et aucun comportement ne les sépare : ce que ce test prouve
     * est qu'un Cleanup court **là**, le recensement disant lesquels.
     */
    public function test_putting_a_card_on_the_chain_runs_a_cleanup(): void
    {
        $game = $this->board(runes: 3);
        $doomed = $this->doomed($game);

        $this->playCard()->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId), 'rules 319.3 et 319.1');
    }

    /**
     * **319.4 / 319.5 / 319.6 / 319.7 — finaliser, payer, quitter la Chain, entrer sur le Board.**
     *
     * Le plateau est nettoyé **avant** que l'unité condamnée n'ait la moindre chance d'être
     * confondue avec celle qui arrive : le Cleanup de `begin()` l'a déjà emportée. Ce que ce test
     * ajoute est que `complete()` en rend d'autres Outstanding — vérifié en condamnant une SECONDE
     * unité entre les deux appels, ce qu'aucun autre chemin ne fait.
     */
    public function test_finalizing_and_entering_the_board_runs_a_cleanup(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());
        // 445.2.c — le joueur tape ses runes AVANT que `complete()` ne retire du pool (445.1) ;
        // l'unité condamnée est posée après, pour que seul le ménage de `complete()` l'emporte.
        $this->fillPool($game, 3);
        $doomed = $this->doomed($game);
        $play->complete($game, 0, new CardCost(3, 0));

        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId), 'rules 319.4 à 319.7');
    }

    /**
     * **319.5 / 319.6 / 319.1 — la résolution d'un sort.**
     *
     * C'est le timing que la 321.1 rend possible : aucun Cleanup ne court **pendant** une
     * résolution, celui-ci court **après**, et c'est `resolveTopItem()` qui le rend Outstanding.
     */
    public function test_resolving_a_chain_item_runs_a_cleanup(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Spell, PlayLocation::base(), isReaction: true);
        $this->fillPool($game, 3);
        $play->complete($game, 0, new CardCost(3, 0));

        $doomed = $this->doomed($game);
        $play->resolveTopItem($game, null);

        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId), 'rules 319.5, 319.6, 319.1');
    }

    /**
     * **321 — aucun Cleanup ne court PENDANT une résolution**, et c'est structurel.
     *
     * `EffectExecutor` ne connaît pas `Cleanup` : la vérification est qu'aucun de ses fichiers ne
     * le nomme, ce qui est plus fort qu'un test de comportement — un effet qui tuerait au milieu
     * d'une résolution n'existe pas encore, donc rien à exercer, mais la **forme** garantit déjà
     * que la 321 tiendra quand il existera. 321.1 rend alors le Cleanup Outstanding après coup, ce
     * que `resolveTopItem()` fait juste au-dessus.
     *
     * **UNE seule mention est tolérée depuis la task-92, et elle est nommée** : `UnitMight` vit
     * dans `Game\Cleanup\` — c'est la question que la 142.4.b pose au ménage, restée dans son
     * dossier faute d'un lecteur qui la déplace (`UnitMight` `#pourquoi-une-couture`) — et la
     * 479.4.b la fait LIRE au moment de poser un effet limité. Lire une Might n'est pas faire
     * courir un ménage, donc le garde compte les mentions au lieu de les interdire : toute
     * occurrence de `Cleanup` qui ne serait pas cet import ferait rougir ce test comme avant.
     */
    public function test_the_effect_executor_cannot_run_a_cleanup(): void
    {
        $source = file_get_contents(
            \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Game/Effect/EffectExecutor.php',
        );

        self::assertIsString($source);
        self::assertSame(
            substr_count($source, 'Cleanup\\UnitMight'),
            substr_count($source, 'Cleanup'),
            'rule 321',
        );
    }

    /**
     * <a id="pas-de-drain-sous-une-suspension"></a>
     * **321 — une réponse qui laisse la résolution OUVERTE ne draine aucun déclenchement**, et
     * c'est un GEL mesuré qui a écrit ce test (task-73 T3).
     *
     * ```
     * 321. A cleanup cannot occur during a Resolution.
     * ```
     *
     * `RiftboundAdvanceSession` porte **quatre** réponses à une attente `choice`, et elles ne sont
     * pas dans le même état vis-à-vis de la 321 :
     *
     * | Réponse | La résolution est-elle finie ? | Draine-t-elle ? |
     * |---|---|---|
     * | `chooseDiscard()` (423.1.a, 437.1) | non — mais la 423.1.b crie **sans** rendre de Cleanup Outstanding | oui, et c'est sûr |
     * | `chooseMode()` (355.3) | l'item est encore **Pending** : rien n'a résolu | — |
     * | `chooseLocation()` (451.1) | **non** — l'item est arrêté au rang du `move` | **NON** |
     *
     * Ce que la troisième a coûté avant ce garde : `RiftboundTriggerDetector::detect()` pose les
     * capacités déclenchées sur la Chain, donc **au-dessus** de l'item suspendu. `topChainItem()`
     * cesse alors de désigner celui que la suspension nomme, la reprise résout le mauvais item, et
     * la 451.1 se repose au rang 0 du premier — indéfiniment. Une partie
     * `Kennen Miracle Yt / Zed Look At The Moves` y a bouclé sur **3 732** résolutions d'un seul
     * `Ride the Wind` (ogn-173-298), la case alternant `base` et `battlefield:0`.
     *
     * **Le garde est une lecture de SOURCE**, la stance de `#cleanup-pendant-resolution` juste
     * au-dessus : le comportement se mesure sur une partie entière, la forme se vérifie ici — et
     * c'est la forme qui empêchera la prochaine réponse de résolution de rouvrir le gel.
     */
    public function test_a_location_answer_drains_no_trigger_while_the_resolution_is_open(): void
    {
        $source = file_get_contents(
            \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php',
        );

        self::assertIsString($source);

        $start = strpos($source, 'private function chooseLocation(');
        self::assertIsInt($start, 'la réponse de la 451.1 a été renommée — relisez ce garde');

        $end = strpos($source, "\n    /**", $start);
        self::assertIsInt($end);

        self::assertStringNotContainsString(
            'triggers->detect(',
            substr($source, $start, $end - $start),
            'rule 321 : la résolution est encore ouverte, le drain appartient au pas suivant',
        );
    }

    /**
     * Les fichiers du moteur et de la session, lus une fois.
     *
     * Le balayage porte sur des dossiers et non sur la liste de `SITES`, sans quoi il ne pourrait
     * jamais découvrir un site que la table ignore — c'est-à-dire précisément ce qu'il cherche.
     *
     * @return array<string, string>
     */
    private function sources(): array
    {
        $root = \dirname(__DIR__, 5);
        $files = [];

        foreach (['src/Plugin/Riftbound/Game', 'src/Plugin/Riftbound/Service', 'src/Core/Session'] as $directory) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $directory));

            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || $file->getExtension() !== 'php') {
                    continue;
                }

                $relative = substr($file->getPathname(), strlen($root) + 1);
                // La classe elle-même nomme tous ses `case` : elle les déclare, elle ne les appelle
                // pas. Même exclusion que `RefusalCode` dans son propre recensement.
                if (str_contains($relative, 'Game/Cleanup/')) {
                    continue;
                }

                $files[$relative] = (string) file_get_contents($file->getPathname());
            }
        }

        ksort($files);

        return $files;
    }

    /**
     * Les `CleanupTrigger::X` que ce fichier cite, dans l'ordre du texte.
     *
     * @return list<string>
     */
    private function triggersIn(string $source): array
    {
        preg_match_all('/CleanupTrigger::([A-Za-z]+)/', $source, $matches);

        return array_values(array_filter(
            $matches[1],
            // `cases()`, `from()` et consorts ne sont pas des timings.
            static fn (string $name): bool => ctype_upper($name[0]),
        ));
    }

    private function board(int $runes, int $hand = 1): Boardgame
    {
        $game = Boardgame::newDuel('m-timing', 'Alice', 'Bo', rngSeed: 7);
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

    /**
     * Une unité condamnée : Might 1 déclaré, 1 dégât marqué. Elle ne meurt **que** si un Cleanup
     * court, ce qui en fait la sonde de tous les tests ci-dessus.
     */
    private function doomed(Boardgame $game): CardInstance
    {
        $card = new CardInstance('p0:doomed:' . $game->player(0)->base->count(), 'doomed', 0, 0, ZoneId::Base);
        $card->markDamage(1);
        $game->player(0)->base->add($card);

        return $card;
    }

    /**
     * **164.2.a / 445.2.c — le test tape ses runes**, ce que `complete()` faisait à sa place jusqu'à
     * la sous-tranche 5.1.3 de la task-19 : payer n'est plus qu'un retrait du Rune Pool (445.1).
     *
     * Elle passe par `abilities()`, donc par un `Cleanup` à elle : la garde de la 322.1 empêche un
     * Cleanup **imbriqué**, pas deux Cleanups successifs (`Cleanup::$running`).
     */
    private function fillPool(Boardgame $game, int $count): void
    {
        $adds = $this->abilities();

        foreach ($game->player(0)->base->cards() as $rune) {
            if ($count === 0) {
                return;
            }

            if ($rune->cardId !== 'fury-rune' || $rune->isExhausted()) {
                continue;
            }

            $adds->exhaust($game, 0, $rune->instanceId, AddAbility::ruleGrantedRuneEnergy());
            $count--;
        }
    }

    private function cleanup(): Cleanup
    {
        return new Cleanup(new LayersResolver(new DeclaredCharacteristics(['doomed' => 1])), new Kill(new ZoneTransfer()));
    }

    /** Les quatre gestes de la 164.2, avec le Cleanup qu'ils rendent Outstanding (`#menage`). */
    private function abilities(): AddAbilities
    {
        return new AddAbilities($this->cleanup());
    }

    private function playCard(): PlayCard
    {
        $cleanup = $this->cleanup();

        return new PlayCard(
            new ChainProcess(),
            $cleanup,
            new EffectExecutor(
                new TurnDraw(new Draw(), new BurnOut(new Recycle(new ZoneTransfer()))),
                new Channel(),
                // 441 (task-79) — le Burn, qui porte lui-même son Burn Out (441.4).
                new Burn(new ZoneTransfer(), new BurnOut(new Recycle(new ZoneTransfer()))),
                new Kill(new ZoneTransfer()),
                new Buff(),
                new Attach(),
                new Empower(),
                new Stun(),
                // 426 (task-72) — le contre, huitième collaborateur : il retire un Chain Item et
                // en fait sortir la carte par le site unique de la 359.3.d.
                new Counter(new LeaveChain(), new PermissionRestrictions(new DeclaredCharacteristics())),
                // 430.1 (task-51) — la même instance de `Cleanup` que `playCard()`, la stance de
                // `AddAbilities` `#menage`.
                new AddAbilities($cleanup),
                // 124.1 / 421 (task-53) — le *bounce* et le Move d'EFFET. `StandardMove` est
                // la MÊME instance que le geste discrétionnaire de la 144, ce que le ⚖️ n°1
                // impose (`StandardMove` `#la-meme-machinerie`).
                new ReturnToHand(new ZoneTransfer()),
                new StandardMove(
                    $cleanup,
                    new KeywordsResolver(new DeclaredCharacteristics()),
                    new PermissionRestrictions(new DeclaredCharacteristics()),
                    new PermissionGrants(new DeclaredCharacteristics()),
                ),
                // 440 (task-55) — le geste qui PRODUIT un Game Object, seul de
                // ce constructeur à ne déplacer aucune carte.
                new CreateToken(new EntryStateResolver(new DeclaredCharacteristics(), new NoDelayedAbilities())),
                // 355.10.d (task-56) — aucun `each` ici : l'ensemble est DÉCLARÉ vide
                // (`DeclaredAffectedObjects` `#vide-par-defaut`).
                new DeclaredAffectedObjects(),
                new Ready(new PermissionRestrictions(new DeclaredCharacteristics())),
                // 355.2.a (task-88) — où une carte jouée PAR UN EFFET peut entrer.
                new PlayDestinations(new DeclaredCharacteristics(), self::playPermissions(new DeclaredCharacteristics())),
                // 479.4.b (task-92) — la Might COURANTE d'une cible, au moment d'appliquer.
                new LayersResolver(new DeclaredCharacteristics(['doomed' => 1])),
                // 428 (task-94) — le Bannissement, la seizième Game Action.
                new Banish(new ZoneTransfer()),
                // 423.1 (task-99) — la défausse, dix-septième collaborateur : la 425.3.a lui donne une
                // forme qui ne demande rien, celle d'une carte DÉSIGNÉE dans une main révélée.
                new Discard(new ZoneTransfer()),
                // 417 (task-99) — le recyclage, dix-huitième collaborateur : la 425.4.a donne à une
                // CARTE une façon de le demander (« *Then recycle the rest* »).
                new Recycle(new ZoneTransfer()),
                new PlaceInZone(new ZoneTransfer()),
                // 456-460 (task-130) — le Recall, que la 189 fait demander par une carte.
                new Recall(new ZoneTransfer()),
            ),
            // 359.3.d / 426.1.a.1 — le site unique de la sortie de Chain (`LeaveChain`).
            new LeaveChain(),
            new Discard(new ZoneTransfer()),
            new AmbushPermission(),
            // 355.2.b (task-93) — les Locations qu'une PASSIVE rend valides. Rien n'est DÉCLARÉ
            // ici, donc aucune ne l'est : ce plateau offre *moins* que la carte, jamais plus.
            new PlayPermissions(
                new DeclaredCharacteristics(),
                new PermissionGrants(new DeclaredCharacteristics()),
                new PermissionRestrictions(new DeclaredCharacteristics()),
            ),
            // 357.2 (task-29, tranche 2) — les deux gestes qu'un coût non standard emprunte.
            new Kill(new ZoneTransfer()),
            new Buff(),
            // 356 (task-59) — l'étape 3 en entier. Rien n'est DÉCLARÉ ici, donc le résolveur ne
            // trouve aucun modificateur et rend l'imprimé plus les coûts additionnels : le Total
            // Cost que ce chemin calculait déjà (`CostResolver` `#un-seul-site`).
            new CostResolver(new DeclaredCharacteristics(), new DeclaredAffectedObjects(), new NoDelayedAbilities(), new LayersResolver(new DeclaredCharacteristics())),
            // 417 / 437.1 (task-61) — le geste d'une prédiction, jamais atteint ici : aucun
            // scénario ne suspend sur un `predict`.
            new Recycle(new ZoneTransfer()),
            // 414.1 (task-99) — la pioche d'une carte NOMMÉE, celle qu'un « *reveal one from among
            // them and draw it* » vient de désigner (425.4.a).
            new Draw(),
            // 359.2.c/d (task-85) — ce que le JEU écrit de l'état d'entrée. Rien n'est déclaré
            // ici, donc chaque carte entre sous le défaut de la règle.
            new EntryStateResolver(new DeclaredCharacteristics(), new NoDelayedAbilities()),
            // 355.2.a (task-88) — où une carte jouée PAR UN EFFET peut entrer.
            new PlayDestinations(new DeclaredCharacteristics(), self::playPermissions(new DeclaredCharacteristics())),
            // 443 (task-102) — le statut Empowered qu'un coût non standard retire.
            new Disempower(),
            // 445.1 (task-134) — l'arithmétique du paiement, extraite pour la partager avec la Game
            // Action Hide (422.2), qui paie du même pool sans être un acte de jeu (811.1.c.1).
            new RunePoolPayment(),
            // 425 / 437.1 (task-136) — la population d'un lot regardé et le geste d'un « *Put 1
            // into your hand* » (124). Aucun scénario de ce fichier ne les exerce.
            new PoolCandidates(new DeclaredCharacteristics()),
            new PlaceInZone(new ZoneTransfer()),
        );
    }

    private function engine(): RiftboundTurnEngine
    {
        $cleanup = $this->cleanup();

        return new RiftboundTurnEngine(
            new ReadyAll(new Ready(new PermissionRestrictions(new DeclaredCharacteristics()))),
            new ScoreHolds(),
            new Channel(),
            new TurnDraw(new Draw(), new BurnOut(new Recycle(new ZoneTransfer()))),
            new ExpireTurn($cleanup),
            $cleanup,
        );
    }

    /**
     * 054.1 — le filtre que `PlayDestinations` pose depuis la task-132 ({@see \App\Plugin\Riftbound\Game\Play\PlayDestinations}
     * `#can-t-beats-can`). Il est monté ici comme le moteur le monte, à partir des mêmes
     * caractéristiques déclarées : aucun plateau de ce fichier ne porte de restriction, donc il
     * n'écarte rien — ce qu'il garantit est que les deux lectures restent les mêmes.
     */
    private static function playPermissions(PrintedCharacteristics $printed): PlayPermissions
    {
        return new PlayPermissions($printed, new PermissionGrants($printed), new PermissionRestrictions($printed));
    }

}
