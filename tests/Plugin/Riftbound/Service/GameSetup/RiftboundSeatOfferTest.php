<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Ce qu'un état Closed laisse d'une offre**, mesuré sur les vraies cartes du corpus.
 *
 * `RiftboundPlayableCardsTest` répond à « qu'est-ce qui est jouable » ; celui-ci répond à la
 * question que la task-12 ajoute : **parmi ces cartes, lesquelles la 813.1.c.1 autorise pendant que
 * la Chain existe**, et que faire quand la réponse est « aucune » (le Smart Pass).
 *
 * <a id="trois"></a>
 * ## Les trois sorts du corpus, et pourquoi ils suffisent
 *
 * | Carte | Coût | `[Reaction]` |
 * |---|---|---|
 * | `Consult the Past` (`ogn-083-298`) | 4 Energy | **oui** (avec `[Hidden]`) |
 * | `Premonition` (`sfd-087-221`) | 2 Energy + 3 Power Mind | **oui** |
 * | `Progress Day` (`ogn-114-298`) | 6 Energy + 1 Power Mind | non |
 *
 * Deux permissions et un refus sur des cartes que le moteur sait jouer de bout en bout : c'est
 * exactement la partition dont le filtre a besoin, et elle vient du corpus plutôt que d'une fixture
 * — une carte inventée prouverait que le filtre lit un champ, pas qu'il lit la bonne carte.
 *
 * **Le plateau est tout en runes Mind**, et ce n'est pas un détail : deux des trois sorts demandent
 * du Power Mind, que seul le Recycle d'une rune Mind produit (164.2.b). Un plateau Fury les rendrait
 * injouables pour une raison juste et ferait mesurer le plateau au lieu du filtre.
 */
final class RiftboundSeatOfferTest extends KernelTestCase
{
    /** 4 Energy, `[Hidden]` + `[Reaction]`, « Draw 2 ». */
    private const REACTION_SPELL = 'ogn-083-298';

    /** 2 Energy + 3 Power Mind, `[Reaction]`, « Draw 3 ». */
    private const OTHER_REACTION_SPELL = 'sfd-087-221';

    /** 6 Energy + 1 Power Mind, **aucun mot-clef**, « Draw 4 ». */
    private const PLAIN_SPELL = 'ogn-114-298';

    /** `Shipyard Skulker` — une unité vanilla à 3 Energy, sans le moindre mot-clef. */
    private const UNIT = 'ogn-175-298';

    /**
     * `Soulspinner` — 3 Energy, `[Ambush]` **seul** (822), et rien d'autre.
     *
     * L'une des deux cartes que la tranche 2 de la task-28 fait entrer, et la seule dont le
     * mot-clef soit nu : `Inferna` (unl-002-219) porte aussi `[Assault 2]`, ce qui ferait mesurer
     * deux choses à la fois dans un fichier qui parle de permissions.
     */
    private const AMBUSH_UNIT = 'ven-123-166';

    /**
     * `Cleave` — 1 Energy, `[Action]` **seul**, « *Give a unit [Assault 3] this turn* » (479.3).
     *
     * La première carte exécutable du corpus à porter ce mot-clef (task-23, tranche 4), et donc la
     * première que la 347.1 puisse offrir — voir `#une-action-enfin`.
     */
    private const ACTION_SPELL = 'ogn-004-298';

    /**
     * `Falling Comet` — 5 Energy Mind, `[Action]` **seul** lui aussi, « *Deal 6 to a unit at a
     * battlefield* » (418, 355.10.b).
     *
     * <a id="pas-la-premiere"></a>
     * **Elle est ici parce qu'elle CORRIGE un fait publié** (task-24, 2026-08-25). `.agent/moteur.md`
     * écrivait de `Cleave` qu'elle était « *la PREMIÈRE carte exécutable du corpus à porter
     * `[Action]` seul* » ; c'est faux, et ça l'était déjà de neuf jours. La task-16 (2026-08-15) a
     * rendu exécutables sept sorts à cible, dont **six portent `[Action]` seul** — `Falling Comet`,
     * `Final Spark`, `Hextech Ray`, `Incinerate`, `Void Seeker` et `Blast of Power` —, auxquels la
     * tranche 2 de la task-23 en a ajouté deux (`Primal Strength`, `Punch First`) avant que `Cleave`
     * n'arrive **neuvième**. La phrase de la task-06 (« *aucune carte exécutable du corpus ne porte
     * `[Action]` seul* ») a cessé d'être vraie le jour de la task-16 et personne ne l'a relue.
     *
     * Ce que ça ne change pas : la 347.1 offrait donc déjà de vraies réponses, et le Smart Pass du
     * Showdown était possible dès la task-16 plutôt que depuis la veille. Ce que ça change : ce test
     * existe, et il rougira si la lecture d'`[Action]` cesse de valoir pour une carte à cible.
     */
    private const OTHER_ACTION_SPELL = 'ogn-085-298';

    private const MIND_RUNE = 'ogn-089-298';

    /** Le domaine du Chosen Champion ci-dessous : un Recycle ne donne du Power que de sa couleur (164.2.b). */
    private const CHAOS_RUNE = 'ogn-166-298';

    /**
     * `Nocturne, Horrifying` — l'un des **deux** Chosen Champions exécutables du corpus (4 Energy,
     * 1 Power Chaos).
     *
     * **Il a remplacé `Jinx, Rebel` (ogn-202-298) le 2026-08-24**, et le remplacement est le
     * résultat de la tranche plutôt qu'un ajustement : Jinx écoutait `card_discarded`, que rien
     * n'émettait, donc son déclencheur était inerte et la carte exécutable par vacuité. La 7b a
     * écrit `Discard` (423) et son émetteur — le déclencheur part désormais, et son effet
     * (`cost_gated`) n'est pas exécutable, donc la carte est retournée au refus. C'est le mouvement
     * que `EventProducer` `#vacuite` annonce mot pour mot.
     *
     * **Puis `Hwei, Brooding Painter` (unl-080-219) le 2026-08-25**, sorti par le MÊME mouvement une
     * task plus loin : la task-37 donne son émetteur à `move_completed` (455), donc le « *When I
     * move…* » de Hwei cesse d'être inerte et son effet n'est pas exécutable. Deux remplacements,
     * une seule règle — une carte exécutable *par vacuité* le reste jusqu'au jour où l'événement
     * qu'elle écoute gagne un producteur, et les Champions exécutables passent de **3 cartes /
     * 3 noms** à **2 / 2**.
     *
     * Nocturne est exécutable par la même vacuité, sur un troisième événement
     * (`card_seen_while_looking`, cas 1 de `#grain-action` — son `[Ganking]` n'est qu'une permission
     * de Move). Son domaine est **Chaos**, donc le plateau de ce test redemande des runes Chaos, ce
     * que `boardHolding()` sait faire depuis toujours par son `$runeCardId`.
     */
    private const EXECUTABLE_CHAMPION = 'ogn-194-298';

    /**
     * **813.1.c.1 — le filtre garde les Reactions et rien qu'elles.**
     *
     * Les quatre cartes sont payables, donc toutes les quatre sont dans `plays` ; deux seulement
     * survivent au filtre. C'est ce qui prouve que la ligne tracée est bien le mot-clef et non un
     * effet de bord du coût ou du type — une unité `[Reaction]` serait gardée aussi, la 813.3.a le
     * dit, et l'unité vanilla est ici pour montrer que ce n'est pas « les sorts » qu'on filtre.
     */
    public function test_only_reaction_cards_survive_the_closed_state(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([
            self::REACTION_SPELL,
            self::PLAIN_SPELL,
            self::OTHER_REACTION_SPELL,
            self::UNIT,
        ]);
        $offer = $this->offer()->of($board, 0);

        self::assertSame(
            [self::REACTION_SPELL, self::PLAIN_SPELL, self::OTHER_REACTION_SPELL, self::UNIT],
            array_map(static fn (object $play): string => $play->cardId, $offer['plays']),
            'les quatre sont payables : le filtre ne doit pas être une question de coût',
        );

        self::assertSame(
            [self::REACTION_SPELL, self::OTHER_REACTION_SPELL],
            array_map(static fn (object $play): string => $play->cardId, $this->offer()->reactions($offer)),
            'rule 813.1.c.1',
        );
    }

    /**
     * **338.1 — la liste offerte : passer d'abord, puis ce que la fenêtre autorise.**
     *
     * L'ordre est celui que `RiftboundTurnActions` `#fenetre` fixe, et la règle citée est **338.1.a**
     * et non 353 : un écran qui afficherait « 305 » ou « 353 » à côté d'une Reaction dirait que la
     * Main Phase autorise ce clic, ce qui est faux en état Closed.
     */
    public function test_the_window_offers_the_pass_first_then_each_reaction(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::REACTION_SPELL, self::PLAIN_SPELL]);
        // 430.2.a — les `add:` du plateau sont offerts aussi (`#les-taps-du-showdown`), et ne sont
        // pas des réponses : ce test lit les RÉPONSES de la fenêtre.
        $actions = RiftboundTurnActions::answersIn($this->offer()->reactionActions($this->offer()->of($board, 0)));

        self::assertSame(
            [ChainProcess::PASS_PRIORITY, 'play:p0:' . self::REACTION_SPELL . ':0'],
            array_column($actions, 'id'),
        );
        self::assertSame(['338.1.b', '338.1.a'], array_column($actions, 'rule'));
    }

    /**
     * **347 / 308.1.a — ce qu'un Showdown offre : la passe du Focus, et ce que la 813.1 y ajoute.**
     *
     * <a id="showdown-descendu"></a>
     * `GameSessionShowdownTest` asseyait « passer, et rien d'autre » sur `projection.legalActions` ;
     * la sous-tranche 5.5 a retiré ce champ, et l'objet de l'assertion est l'offre — donc elle
     * descend ici. Elle y gagne son contraste, qui est ce qui la rend lisible : **sur une main sans
     * permission, la passe est réellement tout ce qui reste**, et c'est le cas que le plateau de la
     * task-06 montait.
     *
     * La seconde moitié corrige ce que la première laissait croire. Le filtre du Showdown est plus
     * LARGE que celui d'un état Closed : la 813.1 fait d'une Reaction une Action qui peut en plus
     * jouer sur la Chain, donc les deux `[Reaction]` du corpus y entrent, sous la **347.1** et non
     * la 353.
     *
     * **Ce qui manquait au corpus était une carte exécutable portant `[Action]` seul**, et elle est
     * arrivée le 2026-08-25 : voir {@see self::test_a_showdown_offers_the_first_action_only_card()}.
     */
    public function test_a_showdown_offers_the_focus_pass_then_what_permission_allows(): void
    {
        $this->skipWithoutArtifacts();

        // Une main sans aucune permission : exactement ce que le plateau de `GameSessionShowdownTest`
        // tient, et la passe est tout ce qui reste.
        // Les RÉPONSES de la fenêtre : les taps de la Base y sont offerts aussi (430.3), et
        // `ShowdownRuneTapsTest` les tient (`RiftboundTurnActions` `#les-taps-du-showdown`).
        $plain = RiftboundTurnActions::answersIn(
            $this->offer()->showdownActions($this->offer()->of($this->boardHolding([self::PLAIN_SPELL]), 0)),
        );
        self::assertSame(['showdown:pass_focus'], array_column($plain, 'id'), 'rule 347.2');
        self::assertSame('347.2', $plain[0]['rule']);

        $board = $this->boardHolding([
            self::REACTION_SPELL,
            self::PLAIN_SPELL,
            self::OTHER_REACTION_SPELL,
            self::UNIT,
        ]);
        $actions = RiftboundTurnActions::answersIn($this->offer()->showdownActions($this->offer()->of($board, 0)));

        self::assertSame(
            ['showdown:pass_focus', 'play:p0:'.self::REACTION_SPELL.':0', 'play:p0:'.self::OTHER_REACTION_SPELL.':0'],
            array_column($actions, 'id'),
            'rule 813.1 : une Reaction est une Action — le sort nu et l’unité restent dehors',
        );
        self::assertSame(['347.2', '347.1', '347.1'], array_column($actions, 'rule'), 'la règle du Showdown, pas la 353');
    }

    /**
     * **806.1 / 308.1.a — la PREMIÈRE carte exécutable du corpus à porter `[Action]` seul**, et
     * c'est ici qu'on le voit, exactement là où le test voisin disait qu'on le verrait.
     *
     * <a id="une-action-enfin"></a>
     * `Cleave` (ogn-004-298) lit « *[Action] — Give a unit [Assault 3] this turn* » : la tranche 4
     * de la task-23 a écrit la couche Ability (479.3), donc son unique instruction compile, donc la
     * carte devient exécutable — et son mot-clef, jusque-là simple **permission** sans porteur
     * exécutable (`RiftboundEffectCompiler` `#permissifs`), a enfin quelque chose à permettre.
     *
     * Trois choses que ce test tient et qu'aucun autre ne peut :
     *
     * - **la 347.1 s'applique à un `[Action]` comme à une `[Reaction]`**, et le `rule` servi le dit.
     *   Le lecteur (`isAction()`) existait depuis la task-06 sans jamais rendre `true` sur une carte
     *   exécutable : c'est la première fois que sa branche « vraie » est exercée par le corpus ;
     * - **la cible est ce qui la rend offerte**, et le plateau la porte : un `grant_keyword` cible
     *   (355.8), donc `Cleave` reste injouable sur un plateau vide. L'unité est posée à la **Base**
     *   parce que sa clause ne porte pas « *at a battlefield* » (355.9.a.1) ;
     * - **elle n'entre PAS dans la fenêtre de Reactions** : la 813.1 fait d'une Reaction une Action,
     *   jamais l'inverse, et un état Closed n'autorise que la 338.1.a. Les deux moitiés ensemble
     *   sont ce qui montre que la ligne tracée est bien le mot-clef.
     */
    public function test_a_showdown_offers_the_first_action_only_card(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::ACTION_SPELL], unitsAtBase: [self::UNIT]);
        $view = $this->offer()->of($board, 0);

        self::assertSame(
            ['showdown:pass_focus', 'play:p0:' . self::ACTION_SPELL . ':0'],
            array_column(RiftboundTurnActions::answersIn($this->offer()->showdownActions($view)), 'id'),
            'rule 308.1.a — un [Action] est jouable dans un Showdown State',
        );
        self::assertSame(
            ['347.2', '347.1'],
            array_column(RiftboundTurnActions::answersIn($this->offer()->showdownActions($view)), 'rule'),
        );

        // 813.1 / 338.1.a — et elle reste dehors d'un état Closed, où seule une Reaction entre.
        self::assertSame(
            [ChainProcess::PASS_PRIORITY],
            array_column(RiftboundTurnActions::answersIn($this->offer()->reactionActions($view)), 'id'),
            'rule 338.1.a.2 — [Action] ne dit rien d’un état Closed',
        );
    }

    /**
     * **§45-46 — le Smart Pass ne se déclenche que sur une main sans réponse.**
     *
     * Les deux moitiés du contrat, sur le même plateau à une carte près : avec une Reaction en main
     * le moteur ne décide rien, sans elle il passe. C'est ce qui empêche le Smart Pass de dévorer la
     * fenêtre que ce chantier vient d'ouvrir.
     */
    public function test_the_smart_pass_fires_only_when_nothing_can_answer(): void
    {
        $this->skipWithoutArtifacts();

        $withAnAnswer = $this->boardHolding([self::REACTION_SPELL]);
        $this->closeTheState($withAnAnswer);
        self::assertFalse($this->offer()->smartPasses($withAnAnswer, 0), 'une réponse existe');

        $withNone = $this->boardHolding([self::PLAIN_SPELL]);
        $this->closeTheState($withNone);
        self::assertTrue($this->offer()->smartPasses($withNone, 0), 'rule 338.1 : seul le Pass reste');
    }

    /**
     * **Le Smart Pass est une propriété de la MAIN, jamais de la Chain.**
     *
     * Le même siège, la même main sans réponse — et pourtant `false`, parce qu'il n'y a pas de
     * fenêtre : sans Chain, la 359.3.c n'a rien ouvert et la Main Phase attend le joueur pour de
     * vraies raisons (411.1). Un Smart Pass qui répondrait `true` ici passerait Priority que
     * personne ne détient.
     */
    public function test_the_smart_pass_needs_a_window_to_exist(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::PLAIN_SPELL]);

        self::assertFalse($this->offer()->smartPasses($board, 0), 'rule 309.1 : aucune Chain, aucune fenêtre');
    }

    /**
     * **806.1 — `Cleave` n'est pas la première, et c'est MESURÉ** (`#pas-la-premiere`).
     *
     * `Falling Comet` (ogn-085-298) porte `[Action]` seul et compile depuis la task-16 : la 347.1
     * l'offre donc dans un Showdown, exactement comme `Cleave`, et la 338.1.a la refuse pour la
     * raison qui refuse `Cleave` — la 813.1 fait d'une Reaction une Action, jamais l'inverse.
     *
     * **Le plateau garnit le Battlefield plutôt que la Base**, et c'est sa clause qui l'impose :
     * « *a unit **at a battlefield*** » est une restriction de cible (355.10.b), là où le
     * « *a unit* » de `Cleave` se satisfait d'une unité à la Base (355.9.a.1). Deux cartes, deux
     * montages, et c'est la règle qui les sépare.
     */
    public function test_a_second_action_only_card_was_playable_nine_days_before_cleave(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::OTHER_ACTION_SPELL]);
        $this->openShowdownOn($board, focus: 0, garrison: [self::UNIT]);
        $view = $this->offer()->of($board, 0);

        self::assertSame(
            ['showdown:pass_focus', 'play:p0:' . self::OTHER_ACTION_SPELL . ':0'],
            array_column(RiftboundTurnActions::answersIn($this->offer()->showdownActions($view)), 'id'),
            'rule 308.1.a — un [Action] de la task-16 est jouable dans un Showdown State',
        );
        self::assertSame(
            ['347.2', '347.1'],
            array_column(RiftboundTurnActions::answersIn($this->offer()->showdownActions($view)), 'rule'),
        );

        // 813.1 / 338.1.a — et elle reste dehors d'un état Closed, comme `Cleave`.
        self::assertSame(
            [ChainProcess::PASS_PRIORITY],
            array_column(RiftboundTurnActions::answersIn($this->offer()->reactionActions($view)), 'id'),
            'rule 338.1.a.2 — [Action] ne dit rien d’un état Closed',
        );

        // §45-46 — donc le Smart Pass ne parle pas : une réponse existe (`#showdown-smart-pass`).
        self::assertFalse($this->offer()->smartPasses($board, 0), 'rule 347.1');
    }

    /**
     * **347 / §45-46 — le Smart Pass du SHOWDOWN, sur le même plateau à une carte près.**
     *
     * <a id="showdown-smart-pass"></a>
     * La seconde fenêtre du Smart Pass (task-24), et les deux moitiés de son contrat côte à côte :
     * une main sans permission ne laisse que la passe (347.2), donc le moteur passe ; la même main
     * plus `Cleave` porte une réponse (347.1), donc l'arrêt est total. Écrire les deux ici et pas
     * dans deux tests est ce qui empêche les deux montages de diverger — c'est la forme exacte que
     * `test_the_smart_pass_fires_only_when_nothing_can_answer()` a posée pour la 338.1.
     *
     * **L'unité à la Base n'est pas un décor** : `Cleave` cible (355.8, 355.9.a.1), donc sans elle
     * la carte serait injouable et le test mesurerait le ciblage au lieu du mot-clef.
     */
    public function test_the_smart_pass_fires_on_a_showdown_with_nothing_to_play(): void
    {
        $this->skipWithoutArtifacts();

        $withNone = $this->boardHolding([self::PLAIN_SPELL], unitsAtBase: [self::UNIT]);
        $this->openShowdownOn($withNone, focus: 0);
        self::assertTrue($this->offer()->smartPasses($withNone, 0), 'rule 347.2 : seule la passe reste');

        $withAnAnswer = $this->boardHolding([self::PLAIN_SPELL, self::ACTION_SPELL], unitsAtBase: [self::UNIT]);
        $this->openShowdownOn($withAnAnswer, focus: 0);
        self::assertFalse($this->offer()->smartPasses($withAnAnswer, 0), 'rule 347.1 : une [Action] payable');
    }

    /**
     * **347.2 — il ne parle que pour le siège qui tient le FOCUS.**
     *
     * La borne que `RiftboundSeatOffer` `#deux-fenetres` pose : le Focus est vérifié ici plutôt que
     * supposé de l'appelant. Un `true` rendu au siège qui ne le tient pas ferait passer un droit que
     * la 347 ne lui donne pas — et le pas suivant ferait tourner le Focus dans le mauvais sens
     * (347.2.b).
     *
     * Les deux réponses sont lues sur le MÊME plateau, ce qui est ce qui rend la borne visible :
     * les deux sièges y ont exactement zéro permission à jouer, et un seul reçoit `true`.
     */
    public function test_the_showdown_smart_pass_speaks_only_for_the_focus_holder(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::PLAIN_SPELL]);
        $this->openShowdownOn($board, focus: 1);

        self::assertFalse($this->offer()->smartPasses($board, 0), 'rule 347.2 : il ne tient pas le Focus');
        self::assertTrue($this->offer()->smartPasses($board, 1), 'rule 347.2 : lui, oui');
    }

    /**
     * **336 — un Showdown CLOSED est d'abord une fenêtre de Reactions, et c'est elle qui répond.**
     *
     * L'ordre que `RiftboundSeatOffer` `#deux-fenetres` impose, éprouvé par la seule main qui puisse
     * le montrer : `Cleave` porte `[Action]` **seul** (806.1), donc la 347.1 l'accepte et la 338.1.a
     * non (813.1 fait d'une Reaction une Action, jamais l'inverse). Les deux branches donnent donc
     * des réponses **opposées** sur la même main, et c'est ce qui rend l'ordre observable :
     *
     * | Plateau | Branche | Réponse |
     * |---|---|---|
     * | Showdown Open, Chain vide | 347 | `false` — `Cleave` est une réponse |
     * | Showdown **Closed** (un item Finalized) | 338.1 | `true` — `Cleave` n'est pas une Reaction |
     *
     * Une lecture qui prendrait le Showdown d'abord répondrait `false` à la seconde ligne, et le
     * moteur offrirait `showdown:pass_focus` là où la 339 attend une passe de **Priority**.
     */
    public function test_a_closed_showdown_is_answered_by_the_reactions_window(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::ACTION_SPELL], unitsAtBase: [self::UNIT]);
        $this->openShowdownOn($board, focus: 0);

        self::assertFalse($this->offer()->smartPasses($board, 0), 'rule 347.1 — une [Action] payable');

        $this->closeTheState($board);

        self::assertTrue($this->offer()->smartPasses($board, 0), 'rule 336 — la Chain a le sol, et 338.1.a.2 refuse');
    }

    /**
     * **445 — ce qu'un état Closed laisse au CONTRÔLEUR de l'item Pending : taper, ou renoncer.**
     *
     * **Deux** réponses depuis la sous-tranche 5.1.5, et pas une de plus. Les capacités `[Add]` du
     * plateau (445.2.c), puis la **reprise** (445.2.a → 358.5), qui n'est pas une façon de payer
     * mais la sortie que le « *may* » de la 445.2 réservait. Ce qui n'y est **pas** est un rang
     * `pay:{n}` — une combinaison de runes composée par le serveur pour que le navigateur en rejoue
     * une, c'est-à-dire le choix pré-fait que le ⚖️ de 5.1 refuse (`RiftboundSeatOffer`
     * `#plus-de-rangs`). C'est la liste que trois lecteurs partagent : la projection, le journal et
     * l'appartenance.
     *
     * **La règle citée n'est pas celle de la Main Phase**, et c'est la moitié du test : la 445.2.c
     * est la permission qui ouvre l'activation *ici*, quand la 430.2 est celle qui l'ouvre en
     * Neutral Open. Le `type` suit — `pay` et non `discretionary`, puisque personne ne détient
     * Priority pendant une finalisation (312.1.b) — et la reprise cite sa **propre** règle, parce
     * que ce n'est pas la même permission.
     */
    public function test_a_pending_payment_offers_the_taps_and_the_withdrawal(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::UNIT]);
        $this->awaitPaymentOf($board, 'p0:'.self::UNIT.':0');
        $offer = $this->offer()->of($board, 0);
        $actions = $this->offer()->paymentActions($offer);

        $ids = array_column($actions, 'id');
        self::assertSame('add:exhaust:p0:rune:0', $ids[0], 'rule 445.2.c : les taps en tête');
        self::assertSame('445.2.c', $actions[0]['rule'], 'la permission qui l’ouvre ICI');
        self::assertSame('pay', $actions[0]['type'], 'rule 312.1.b : ce n’est plus une Discretionary Action');

        // Chacune des douze runes est activable par ses DEUX capacités (164.2.a puis 164.2.b), et
        // c'est ce que `GameSessionPaymentTapTest` (a) lisait sur `projection.legalActions` avant
        // que la sous-tranche 5.5 ne retire le champ (`#forme-descendue`).
        for ($i = 0; $i < 12; $i++) {
            self::assertContains('add:exhaust:p0:rune:'.$i, $ids, 'rule 445.2.c / 164.2.a');
            self::assertContains('add:recycle:p0:rune:'.$i, $ids, 'rule 445.2.c / 164.2.b');
        }

        // Douze runes Mind : douze épuisements puis douze recyclages, rien de flottant — et la
        // reprise en queue, à la place que l'ordre stable lui donne.
        self::assertCount(25, $ids, 'sous-tranche 5.1.5 : les taps et la reprise, RIEN d’autre');
        self::assertCount(24, array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'add:')));

        // Les deux absences, exhaustives et nommées, descendues du même test d'API : aucune carte
        // ne se joue en Closed State (331.1.a) et aucun rang `pay:{n}` n'a survécu à la 5.1.3.
        self::assertSame([], array_values(array_filter(
            $ids,
            static fn (string $id): bool => str_starts_with($id, 'play:'),
        )), 'rule 331.1.a');
        self::assertSame([], array_values(array_filter(
            $ids,
            static fn (string $id): bool => str_starts_with($id, 'pay:'),
        )), 'sous-tranche 5.1.3 : plus aucun rang n’est composé par le serveur');

        $withdrawal = $actions[24];
        self::assertSame('unplay:p0:'.self::UNIT.':0', $withdrawal['id'], 'rule 445.2.a');
        self::assertSame('445.2.a', $withdrawal['rule'], 'la règle du GESTE, pas celle de l’attente');
        self::assertSame('pay', $withdrawal['type']);
        self::assertSame('p0:'.self::UNIT.':0', $withdrawal['instanceId']);
    }

    /**
     * **337.1 / 312.1.b — la reprise n'est offerte qu'au CONTRÔLEUR de l'item.**
     *
     * Le même plateau vu depuis le siège d'en face : ses runes lui restent (l'offre décrit ce qu'il
     * tient, pas ce qu'il peut faire à cet instant — `#hors-phase`), mais rien ne lui propose de
     * défaire une pose qui n'est pas la sienne. C'est structurel plutôt que filtré : `of()` ne range
     * l'item dans `pending` que s'il en est le contrôleur.
     */
    public function test_the_withdrawal_is_offered_to_nobody_else(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::UNIT]);
        $this->awaitPaymentOf($board, 'p0:'.self::UNIT.':0');

        $ids = array_column($this->offer()->paymentActions($this->offer()->of($board, 1)), 'id');

        self::assertSame([], array_values(array_filter(
            $ids,
            static fn (string $id): bool => str_starts_with($id, 'unplay:'),
        )), 'rule 337.1');
    }

    /**
     * **383.3 — une capacité déclenchée n'a AUCUN acte de jeu à défaire.**
     *
     * Personne ne l'a jouée : le moteur l'a posée sur la Chain toute faite, et sa source n'a quitté
     * aucune zone (`ChainItem` `#zone`). Lui offrir une reprise ferait promettre de rendre une carte
     * à une zone d'où elle n'est jamais partie — et `ChainItem::$origin` vaut `null` pour elle,
     * précisément pour que ce cas ne puisse pas se glisser.
     */
    public function test_a_pending_ability_offers_no_withdrawal(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::UNIT]);
        $board->pushChainItem(new ChainItem('p0:legend:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $ids = array_column($this->offer()->paymentActions($this->offer()->of($board, 0)), 'id');

        self::assertCount(24, $ids, 'rule 383.3 : les taps seuls');
    }

    /**
     * **312.1.b — l'autre siège n'a RIEN de tout ça.**
     *
     * Le refus inter-sièges est pris en amont par `awaitedSeat()` (337.1) et la projection ne
     * construit alors aucune liste ; ce que ce test tient est l'autre bout, l'appartenance : un
     * identifiant que le contrôleur pourrait poster est refusé quand la liste offerte est celle
     * d'un siège qui ne tient rien. Sans ce garde, un client qui devinerait un identifiant
     * activerait la rune d'en face.
     */
    public function test_the_payment_membership_refuses_what_the_offer_never_carried(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::UNIT]);
        // Le siège 1 n'a ni rune ni main : son offre est vide, donc rien ne lui est légal.
        $offer = $this->offer()->of($board, 1);

        $this->expectException(SessionActionRefusedException::class);
        $this->offer()->assertLegalPayment('add:exhaust:p0:rune:0', $offer);
    }

    /**
     * **337.1 / 445 — un item Pending est un DEVOIR, et le Smart Pass n'y touche pas.**
     *
     * La distinction que `RiftboundSeatOffer` `#hors-smart-pass` nomme : pendant qu'une carte attend
     * son paiement, l'état est Closed (354.1) mais personne ne détient Priority (312.1.b) — il n'y a
     * donc rien à passer. Un Smart Pass qui lirait « Closed » au lieu de « fenêtre ouverte » ferait
     * passer Priority au milieu d'une finalisation.
     */
    public function test_a_pending_item_is_not_a_window_the_smart_pass_may_close(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::PLAIN_SPELL]);
        $board->pushChainItem(new ChainItem('p0:elsewhere:0', 1, ChainItemKind::Spell));

        self::assertFalse($this->offer()->smartPasses($board, 0), 'rule 337.1 : un devoir, pas une fenêtre');
    }

    /**
     * **355.2.a — une unité est offerte UNE FOIS PAR LOCATION VALIDE, et un sort n'en a aucune.**
     *
     * ```
     * 355.2.a. By default, Valid locations include the controller's Base or a Battlefield the
     *          controller controls.
     * ```
     *
     * <a id="forme-descendue"></a>
     * ## Ce que ce test a reçu de `GameSessionPlayCardTest`
     *
     * Trois tests d'API asseyaient cette forme sur `projection.legalActions` : l'unité offerte une
     * fois par Location, le Battlefield que **personne** ne contrôle qui n'en est pas une, et le
     * sort dont l'identifiant ne nomme aucune destination (« *For Units* »). La sous-tranche 5.5 a
     * retiré ce champ, et **l'objet de ces assertions est l'offre** : elles descendent ici plutôt
     * que de disparaître, sur la liste contre laquelle `POST /action` contrôle très exactement
     * l'identifiant qu'un navigateur compose.
     *
     * Ce que ça garde vivant : le front compose `play:{instance}:{location}` pour une unité et
     * `play:{instance}` tout court pour un sort (`turn.js`, `drag.js`). Si l'offre cessait de
     * fabriquer ces deux formes-là, chaque geste du plateau serait refusé et **rien** dans les
     * tests d'API ne le dirait plus.
     *
     * Le Chosen Champion (420.1.a) est dans le même montage parce qu'il pose la même question
     * depuis l'autre zone : il se joue comme une unité, donc il déplie ses Locations comme une
     * unité. Le plateau est en runes **Chaos** depuis le 2026-08-25 (task-37, voir
     * `EXECUTABLE_CHAMPION`) : `Nocturne, Horrifying` demande 1 Power Chaos, que le Recycle d'une
     * rune Chaos produit (164.2.b). L'unité vanilla, elle, ne demande que de l'Energy, et un
     * épuisement en donne quel que soit le domaine (164.2.a) — elle est donc indifférente au
     * changement.
     */
    public function test_the_offer_carries_one_action_per_valid_location_and_none_for_a_spell(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding(
            [self::UNIT],
            champion: self::EXECUTABLE_CHAMPION,
            runeCardId: self::CHAOS_RUNE,
        );
        $this->stageTwoBattlefields($board, controlledBySeatZero: 0);

        $actions = $this->offer()->legalActions($this->offer()->of($board, 0));
        $ids = array_column($actions, 'id');

        self::assertContains('pass', $ids, 'rule 305, toujours en tête');
        self::assertContains('play:p0:'.self::UNIT.':0:base', $ids, '355.2.a : la Base, toujours valide');
        self::assertContains(
            'play:p0:'.self::UNIT.':0:battlefield:0',
            $ids,
            '355.2.a : et le Battlefield que ce siège contrôle',
        );
        self::assertNotContains(
            'play:p0:'.self::UNIT.':0:battlefield:1',
            $ids,
            '355.2.a : celui que personne ne contrôle n’est pas une Location valide',
        );
        self::assertContains(
            'play:p0:champion:0:base',
            $ids,
            '420.1.a — le Chosen Champion se joue depuis sa zone, avec ses Locations comme toute unité',
        );

        // La destination est servie À CÔTÉ de l'identifiant, comme l'instance : un écran doit
        // pouvoir relier une action à la case qu'il dessine sans découper une chaîne.
        $toBattlefield = array_values(array_filter(
            $actions,
            static fn (array $action): bool => ($action['destination'] ?? null) === 'battlefield:0'
                && ($action['instanceId'] ?? null) === 'p0:'.self::UNIT.':0',
        ));
        self::assertCount(1, $toBattlefield, 'une action par couple (carte, Location)');
        self::assertSame('353', $toBattlefield[0]['rule']);

        // Le même plateau, un sort à la place de l'unité : Mind cette fois, puisque `Consult the
        // Past` ne demande que de l'Energy et que le montage de référence est celui-là.
        $spells = array_values(array_filter(
            $this->offer()->legalActions($this->offer()->of($this->boardHolding([self::REACTION_SPELL]), 0)),
            static fn (array $action): bool => ($action['cardId'] ?? null) === self::REACTION_SPELL,
        ));

        self::assertCount(1, $spells, 'un sort, une action — aucune Location à déplier');
        self::assertSame('play:p0:'.self::REACTION_SPELL.':0', $spells[0]['id']);
        self::assertArrayNotHasKey('destination', $spells[0], 'rule 355.2 : la question ne se pose pas');
    }

    /**
     * Deux Battlefields, dont un seul contrôlé — et une garnison sur celui-là.
     *
     * La 190.4.c interdit un Battlefield contrôlé que **plus aucune** unité n'occupe : un montage
     * qui l'oublierait décrirait un plateau qu'aucune partie ne produit (task-06, tranche 1).
     */
    /**
     * **822.1.b — une unité `[Ambush]` entre dans la fenêtre de la 338.1, et SEULEMENT par la
     * Location qui lui en donne le droit.**
     *
     * ```
     * 822.1.b. …"I have [Reaction] as long as I'm being played to a battlefield where you control
     *          Units."
     * ```
     *
     * C'est la conséquence entière du ⚖️ n°2 vue d'en haut, et le montage la rend lisible : le
     * plateau porte **deux** Battlefields, tous deux garnis par le siège 0, dont **un seul** qu'il
     * contrôle. La Main Phase offre donc trois Locations et la fenêtre de Reactions **deux** — les
     * battlefields, et pas la Base.
     *
     * **La Base est ce que ce test existe pour voir disparaître.** Sans la restriction, le siège se
     * verrait offrir `play:…:base` en état Closed, un geste que `PlayCard::assertTiming()`
     * refuserait aussitôt (338.1.a.2) : c'est « la carte cliquable et refusée » que
     * `RiftboundSeatOffer` `#filtre` existe pour empêcher, appliquée à une **Location** plutôt qu'à
     * une carte.
     *
     * **Les deux ensembles se RECOUPENT sans s'inclure, et le montage le montre** : `battlefield:1`
     * est offert deux fois par la règle (355.2.a le contrôle, 822.1.b la garnison) et **une seule**
     * fois dans la liste — le dédoublonnage de `locationsFor()` —, tandis que `battlefield:0` n'a que
     * la seconde. Une Location offerte deux fois produirait deux actions au même identifiant, donc
     * une ligne d'`alternatives` en double dans le journal.
     */
    public function test_an_ambush_unit_enters_the_reaction_window_by_that_location_only(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::AMBUSH_UNIT, self::UNIT]);
        $this->stageTwoBattlefields($board, controlledBySeatZero: 1);
        // 822.1.b — une garnison au SECOND Battlefield, que le siège 0 ne contrôle pas : c'est là
        // que la permission s'ajoute, et nulle part ailleurs.
        $board->battlefieldAt(0)->units->add(
            new CardInstance('p0:garrison:1', self::UNIT, 0, 0, ZoneId::Battlefield),
        );

        $offer = $this->offer()->of($board, 0);
        $ambusher = $offer['plays'][0];

        self::assertSame(self::AMBUSH_UNIT, $ambusher->cardId);
        self::assertSame(
            ['base', 'battlefield:1', 'battlefield:0'],
            array_map(static fn (object $l): string => $l->id(), $ambusher->locations()),
            '355.2.a puis 355.2.b — le contrôle d’abord, la permission ensuite',
        );

        $reactions = $this->offer()->reactions($offer);

        self::assertSame(
            [self::AMBUSH_UNIT],
            array_map(static fn (object $play): string => $play->cardId, $reactions),
            '822.1.b — l’unité vanilla n’a aucune permission',
        );
        self::assertSame(
            ['battlefield:1', 'battlefield:0'],
            array_map(static fn (object $l): string => $l->id(), $reactions[0]->locations()),
            '822.1.b — les DEUX Battlefields garnis, et surtout PAS la Base',
        );
    }

    /**
     * **Sans garnison, Ambush n'ouvre RIEN** — et c'est le même plateau à une unité près.
     *
     * La 822.1.b conditionne la permission à « *where you control Units* » : un siège qui n'en a
     * nulle part n'a ni Location de plus (355.2.b) ni `[Reaction]` (338.1.a.2). Le contraste est
     * posé sur le montage du test précédent moins sa garnison, ce qui est ce qui rend la condition
     * observable plutôt que promise.
     */
    public function test_ambush_opens_nothing_without_a_garrison(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::AMBUSH_UNIT]);
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);

        $offer = $this->offer()->of($board, 0);

        self::assertSame(
            ['base'],
            array_map(static fn (object $l): string => $l->id(), $offer['plays'][0]->locations()),
        );
        self::assertSame([], $this->offer()->reactions($offer), '338.1.a.2');
    }

    /**
     * **⚖️ n°2 — le SMART PASS ne change pas d'une ligne, et ce test est ce qui le vérifie.**
     *
     * Le cadrage de la tranche 2 le demandait mot pour mot : « *il lit `reactionActions()` /
     * `showdownPlays()`, qui gagnent des cartes* ». La preuve est qu'il **cesse de passer** sur un
     * plateau où la seule réponse possible est une unité Ambush — donc que `smartPasses()` a vu la
     * carte arriver dans la fenêtre sans qu'une ligne le concernant ne bouge.
     *
     * Les deux moitiés sur le même montage, à une garnison près :
     *
     * | Le siège a des unités à un Battlefield | `smartPasses()` |
     * |---|---|
     * | oui | **non** — la 822.1.b lui donne une réponse |
     * | non | **oui** — des alternatives vides ne sont pas une décision |
     *
     * **Rien de ce qui suit n'est un test du Smart Pass lui-même** (il en a trois autres) : ce qui
     * est éprouvé est que sa question — « *l'offre de cette fenêtre est-elle vide ?* » — reçoit une
     * réponse neuve sans avoir été reformulée.
     */
    public function test_the_smart_pass_stops_firing_when_an_ambush_unit_can_answer(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::AMBUSH_UNIT]);
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $this->closeTheState($board);

        self::assertTrue($this->offer()->smartPasses($board, 0), 'aucune garnison, aucune réponse');

        $board->battlefieldAt(0)->units->add(
            new CardInstance('p0:garrison:0', self::UNIT, 0, 0, ZoneId::Battlefield),
        );

        self::assertFalse(
            $this->offer()->smartPasses($board, 0),
            '822.1.b — une réponse existe, donc l’arrêt est total (task-12)',
        );
    }

    /**
     * <a id="lannulation-suit-la-ressource"></a>
     * **164.2.a — une rune tapée POUR RIEN se redresse, une rune dont l'Energy a servi non**
     * (task-33, 2026-08-26).
     *
     * C'est le ⚖️ de la sous-tranche 5.1.5 porté dans l'**offre** : `AddAbilities` `#undo` refuse
     * un `add:ready:` dès que ce que la rune a ajouté a payé quelque chose, et l'offre le listait
     * quand même — donc `POST /action` le vérifiait contre une liste qui promettait un `422`.
     * `#plus-de-legalactions` interdit cet écart d'un mot : « *`POST /action` vérifie
     * l'appartenance à l'offre* » suppose que l'offre soit vraie.
     *
     * **Les deux moitiés sont sur le MÊME plateau à une dépense près**, ce qui est ce qui rend
     * l'assertion lisible : la rune 0 est tapée dans les deux cas, et seule la seconde voit son
     * Energy partir. Un montage qui n'aurait que la moitié « ça disparaît » ne dirait pas que
     * l'annulation est encore offerte quand elle doit l'être — c'est-à-dire ne dirait pas que la
     * tranche n'a rien cassé.
     *
     * **L'épuisement passe par le VRAI service** (`AddAbilities::exhaust()`) et non par un
     * `setExhausted(true)` : le drapeau et le pool doivent bouger ensemble, et le poser à la main
     * ferait mesurer un plateau que rien ne produit.
     */
    public function test_a_tap_that_paid_for_nothing_can_still_be_undone(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([]);
        $this->abilities()->exhaust($board, 0, 'p0:rune:0', AddAbility::ruleGrantedRuneEnergy());

        self::assertContains(
            'add:ready:p0:rune:0',
            array_column($this->offer()->legalActions($this->offer()->of($board, 0)), 'id'),
            '164.2.a — son Energy est encore au pool, donc le clic est réversible',
        );

        // 445 — la carte a été payée : l'Energy a quitté le pool, et le geste a désormais des
        // conséquences ailleurs. `AddAbilities` `#undo` le refuse ; l'offre cesse de le promettre.
        $board->player(0)->spendEnergy(1);

        self::assertNotContains(
            'add:ready:p0:rune:0',
            array_column($this->offer()->legalActions($this->offer()->of($board, 0)), 'id'),
            '430.1 — ce qu’elle a ajouté a servi',
        );
    }

    /**
     * **164.2.b — le RECYCLAGE repris suit son propre Power, et rien d'autre.**
     *
     * Le pendant exact du test précédent sur la seconde capacité de la 164.2, et il vaut d'être
     * écrit à part plutôt que déduit : les deux annulations ne gardent pas la même ressource —
     * `readyBack()` reprend l'Energy, `takeBack()` le Power du **domaine** de la rune (164.2.b.1),
     * chacune sous sa propre garde (`AddAbilities` `#exhausted`). Une offre qui les aurait
     * confondues aurait retiré le `takeback` en dépensant de l'Energy.
     *
     * **La dépense porte donc sur le Power Mind**, et l'assertion vérifie dans les deux sens que
     * c'est bien celle-là qui compte.
     */
    public function test_a_recycled_rune_can_be_taken_back_until_its_power_is_spent(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([]);
        $this->abilities()->recycle($board, 0, 'p0:rune:0', 'mind');

        self::assertContains(
            'add:takeback:p0:rune:0',
            array_column($this->offer()->legalActions($this->offer()->of($board, 0)), 'id'),
            '164.2.b — le Power est encore au pool',
        );

        $board->player(0)->spendPower('mind');

        self::assertNotContains(
            'add:takeback:p0:rune:0',
            array_column($this->offer()->legalActions($this->offer()->of($board, 0)), 'id'),
            '164.2.b — il a payé, donc la reprise n’est plus offerte',
        );
    }

    /**
     * **430.2 / 164.2.b — ce que la garde ne touche PAS, et c'est la moitié qui protège la tranche.**
     *
     * Une annulation retirée est un geste de moins ; si la garde débordait, elle en retirerait un
     * que la règle offre. Trois choses sont donc affirmées sur le plateau le plus dépensé qui soit
     * (rune tapée, Energy consommée) :
     *
     * - **les onze runes PRÊTES gardent leurs deux capacités** — `add:exhaust:` et `add:recycle:`
     *   n'annulent rien, donc la ressource ne les concerne pas ;
     * - **la rune épuisée garde son `add:recycle:`** : la 164.2.b est une capacité à part entière
     *   dont le coût est la carte elle-même, pas une annulation de la 164.2.a ;
     * - **`pass` reste en tête** (305), l'action qui existe indépendamment du plateau.
     */
    public function test_the_guard_removes_the_undo_and_nothing_else(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([]);
        $this->abilities()->exhaust($board, 0, 'p0:rune:0', AddAbility::ruleGrantedRuneEnergy());
        $board->player(0)->spendEnergy(1);

        $ids = array_column($this->offer()->legalActions($this->offer()->of($board, 0)), 'id');

        self::assertSame('pass', $ids[0], 'rule 305 — inchangée');
        self::assertContains('add:recycle:p0:rune:0', $ids, '164.2.b sur la rune épuisée');
        for ($i = 1; $i < 12; $i++) {
            self::assertContains('add:exhaust:p0:rune:'.$i, $ids, '164.2.a — les prêtes ne bougent pas');
            self::assertContains('add:recycle:p0:rune:'.$i, $ids, '164.2.b — ni leur recyclage');
        }

        // Onze épuisements, douze recyclages, zéro annulation : la seule action perdue est celle
        // que la règle refuse.
        self::assertCount(24, $ids, '1 pass + 11 exhaust + 12 recycle');
    }

    /**
     * **445.2.c — l'attente de PAIEMENT lit la même garde, parce qu'elle lit le même énumérateur.**
     *
     * `forPayment()` et `forMainPhase()` partagent `addActions()` (`#un-seul-emetteur-add`), donc
     * la tranche n'avait rien à écrire ici — et c'est précisément pour ça que le test existe : une
     * seconde boucle aurait fini par oublier la garde d'un côté, et c'est le côté où un joueur est
     * le plus susceptible d'avoir déjà dépensé quelque chose.
     */
    public function test_the_payment_window_hides_the_same_impossible_undo(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::UNIT]);
        $this->abilities()->exhaust($board, 0, 'p0:rune:0', AddAbility::ruleGrantedRuneEnergy());
        $this->awaitPaymentOf($board, 'p0:'.self::UNIT.':0');

        $offer = $this->offer()->of($board, 0);
        self::assertContains(
            'add:ready:p0:rune:0',
            array_column($this->offer()->paymentActions($offer), 'id'),
            '445.2.c — rien n’a encore été dépensé',
        );

        $board->player(0)->spendEnergy(1);

        self::assertNotContains(
            'add:ready:p0:rune:0',
            array_column($this->offer()->paymentActions($this->offer()->of($board, 0)), 'id'),
            '430.1 — la même garde, l’autre moment',
        );
    }

    /**
     * **L'`assertLegal` n'a PAS bougé, et le refus reste pour qui contourne la liste.**
     *
     * Point 2 de la spécification de la task-33, tenu par une assertion plutôt que par une phrase :
     * une offre plus juste ne remplace pas une garde d'exécution. Un client qui composerait
     * `add:ready:` sans le lire dans l'offre reçoit le refus d'appartenance
     * (`RefusalCode::ActionNotOffered`), et `AddAbilities::readyBack()` reposerait derrière la
     * garde de règle (`RefusalCode::AddedResourcesSpent`) pour qui contournerait les deux.
     */
    public function test_a_composed_undo_that_left_the_offer_is_still_refused(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([]);
        $this->abilities()->exhaust($board, 0, 'p0:rune:0', AddAbility::ruleGrantedRuneEnergy());
        $board->player(0)->spendEnergy(1);

        $this->expectException(SessionActionRefusedException::class);
        $this->offer()->assertLegal('add:ready:p0:rune:0', $this->offer()->of($board, 0));
    }

    private function abilities(): AddAbilities
    {
        $service = static::getContainer()->get(AddAbilities::class);
        \assert($service instanceof AddAbilities);

        return $service;
    }

    private function stageTwoBattlefields(Boardgame $board, int $controlledBySeatZero): void
    {
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $board->battlefieldAt($controlledBySeatZero)->setController(0);
        $board->battlefieldAt($controlledBySeatZero)->units->add(
            new CardInstance('p0:garrison:0', self::UNIT, 0, 0, ZoneId::Battlefield),
        );
    }

    private function offer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    /**
     * **344 / 345 — un Showdown ouvert au Battlefield 0, et le Focus posé sur un siège.**
     *
     * Il est monté à la main plutôt que provoqué par un Move, à l'inverse de `GameSessionShowdownTest`
     * `#pourquoi-un-move`, et c'est la répartition de ce fichier : ce qui est éprouvé ici est **ce
     * que l'offre laisse**, pas la chaîne de règles qui ouvre la fenêtre. Le chemin réel a son test,
     * sur le chemin HTTP et avec une base de données.
     *
     * `grantFocus()` après `beginShowdown()` et jamais avant — la 313.5 interdit le Focus en Neutral
     * State, et l'état ne cesse de l'être qu'une fois le Showdown posé (`CombatProcess::open()`).
     *
     * `$garrison` pose des unités **au Battlefield** (141.1.a.1) plutôt qu'à la Base, pour la seule
     * carte qui l'exige — voir `#pas-la-premiere`.
     *
     * @param list<string> $garrison
     */
    private function openShowdownOn(Boardgame $board, int $focus, array $garrison = []): void
    {
        $battlefield = new Battlefield(new CardInstance('bf:0', self::MIND_RUNE, 0, 0, ZoneId::Battlefield));
        foreach ($garrison as $position => $cardId) {
            $battlefield->units->add(
                new CardInstance(sprintf('p0:bf-unit:%d', $position), $cardId, 0, 0, ZoneId::Battlefield),
            );
        }

        $board->setBattlefields([$battlefield]);
        $board->beginShowdown(new Showdown(0));
        $board->grantFocus($focus);
    }

    /**
     * Un item **Finalized** d'en face : la fenêtre de la 359.3.c telle qu'elle s'ouvre vraiment.
     *
     * Il appartient au siège 1 pour que rien ne soit Pending du côté de 0 — c'est la situation où
     * l'adversaire vient de lancer un sort et où le siège 0 tient Priority pour y répondre.
     */
    private function closeTheState(Boardgame $board): void
    {
        $item = new ChainItem('p1:spell:0', 1, ChainItemKind::Spell);
        $item->finalize();
        $board->pushChainItem($item);
    }

    /**
     * La carte du siège 0 est **posée et attend son coût** (354.2) — l'état que la 445 produit.
     *
     * Elle quitte la main pour la Chain comme `PlayCard::begin()` le ferait, parce que c'est de
     * cette main-là que `of()` construit `plays` : la laisser des deux côtés ferait mesurer une
     * offre qu'aucun plateau réel ne porte.
     */
    private function awaitPaymentOf(Boardgame $board, string $instanceId): void
    {
        $card = $board->player(0)->hand->remove($instanceId);
        self::assertNotNull($card, 'le montage doit tenir cette carte en main');

        $card->moveTo(ZoneId::Chain);
        $board->chain()->zone->add($card);
        $board->pushChainItem(
            new ChainItem($instanceId, 0, ChainItemKind::Permanent, origin: ZoneId::Hand),
        );
    }

    /**
     * Un plateau à sa Main Phase ouverte, douze runes **Mind** prêtes, et ces cartes en main.
     *
     * `$champion` peuple la Champion Zone (420.1.a) et `$runeCardId` change le domaine des douze
     * runes — les deux servent au seul test qui sorte du Mind, celui de la forme d'identifiant : son
     * Chosen Champion demande 1 Power **Chaos** depuis la task-37 (2026-08-25), donc il lui faut ses
     * propres runes.
     *
     * @param list<string> $cardIds     ce que le siège 0 tient en main
     * @param list<string> $unitsAtBase 141.1.a.1 — des unités posées à SA Base, pour les sorts qui
     *                                  ciblent (355.8). Le défaut vide est ce que tous les tests
     *                                  écrits avant la 355.8 supposent : un plateau sans cible
     */
    private function boardHolding(
        array $cardIds,
        ?string $champion = null,
        string $runeCardId = self::MIND_RUNE,
        array $unitsAtBase = [],
    ): Boardgame {
        $board = Boardgame::newDuel('m-seat-offer', 'Alice', 'Bo', rngSeed: 3);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        foreach ($cardIds as $cardId) {
            $board->player(0)->hand->add(
                new CardInstance(sprintf('p0:%s:0', $cardId), $cardId, 0, 0, ZoneId::Hand),
            );
        }
        for ($i = 0; $i < 12; $i++) {
            $board->player(0)->base->add(
                new CardInstance(sprintf('p0:rune:%d', $i), $runeCardId, 0, 0, ZoneId::Base),
            );
        }
        foreach ($unitsAtBase as $position => $cardId) {
            $board->player(0)->base->add(
                new CardInstance(sprintf('p0:unit:%d', $position), $cardId, 0, 0, ZoneId::Base),
            );
        }
        if ($champion !== null) {
            $board->player(0)->championZone->add(
                new CardInstance('p0:champion:0', $champion, 0, 0, ZoneId::ChampionZone),
            );
        }

        return $board;
    }

    /** Les artefacts CardAst sont gitignorés : sans eux, aucune carte n'est jouable ni Reaction. */
    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::REACTION_SPELL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
