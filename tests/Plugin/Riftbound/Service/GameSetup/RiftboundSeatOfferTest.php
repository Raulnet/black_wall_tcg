<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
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
     * `Cleave` — 1 Energy, `[Action]` **seul**, « *Give a unit [Assault 3] this turn* » (477.2).
     *
     * La première carte exécutable du corpus à porter ce mot-clef (task-23, tranche 4), et donc la
     * première que la 347.1 puisse offrir — voir `#une-action-enfin`.
     */
    private const ACTION_SPELL = 'ogn-004-298';

    private const MIND_RUNE = 'ogn-089-298';

    /**
     * `Hwei, Brooding Painter` — le Chosen Champion exécutable de la tranche 7b (5 Energy, 1 Power
     * Mind).
     *
     * **Il a remplacé `Jinx, Rebel` (ogn-202-298) le 2026-08-24**, et le remplacement est le
     * résultat de la tranche plutôt qu'un ajustement : Jinx écoutait `card_discarded`, que rien
     * n'émettait, donc son déclencheur était inerte et la carte exécutable par vacuité. La 7b a
     * écrit `Discard` (422) et son émetteur — le déclencheur part désormais, et son effet
     * (`cost_gated`) n'est pas exécutable, donc la carte est retournée au refus. C'est le mouvement
     * que `EventProducer` `#vacuite` annonce mot pour mot.
     *
     * Hwei est exécutable par la même vacuité, sur un autre événement (`move_completed`, cas 2 de
     * `#grain-action`), et son domaine est **Mind** : le plateau de ce test n'a donc plus besoin de
     * runes Chaos.
     */
    private const EXECUTABLE_CHAMPION = 'unl-080-219';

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
        $actions = $this->offer()->reactionActions($this->offer()->of($board, 0));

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
        $plain = $this->offer()->showdownActions($this->offer()->of($this->boardHolding([self::PLAIN_SPELL]), 0));
        self::assertSame(['showdown:pass_focus'], array_column($plain, 'id'), 'rule 347.2');
        self::assertSame('347.2', $plain[0]['rule']);

        $board = $this->boardHolding([
            self::REACTION_SPELL,
            self::PLAIN_SPELL,
            self::OTHER_REACTION_SPELL,
            self::UNIT,
        ]);
        $actions = $this->offer()->showdownActions($this->offer()->of($board, 0));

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
     * de la task-23 a écrit la couche Ability (477.2), donc son unique instruction compile, donc la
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
            array_column($this->offer()->showdownActions($view), 'id'),
            'rule 308.1.a — un [Action] est jouable dans un Showdown State',
        );
        self::assertSame(['347.2', '347.1'], array_column($this->offer()->showdownActions($view), 'rule'));

        // 813.1 / 338.1.a — et elle reste dehors d'un état Closed, où seule une Reaction entre.
        self::assertSame(
            [ChainProcess::PASS_PRIORITY],
            array_column($this->offer()->reactionActions($view), 'id'),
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
     * vraies raisons (410.1). Un Smart Pass qui répondrait `true` ici passerait Priority que
     * personne ne détient.
     */
    public function test_the_smart_pass_needs_a_window_to_exist(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::PLAIN_SPELL]);

        self::assertFalse($this->offer()->smartPasses($board, 0), 'rule 309.1 : aucune Chain, aucune fenêtre');
    }

    /**
     * **444 — ce qu'un état Closed laisse au CONTRÔLEUR de l'item Pending : taper, ou renoncer.**
     *
     * **Deux** réponses depuis la sous-tranche 5.1.5, et pas une de plus. Les capacités `[Add]` du
     * plateau (444.2.c), puis la **reprise** (444.2.a → 358.5), qui n'est pas une façon de payer
     * mais la sortie que le « *may* » de la 444.2 réservait. Ce qui n'y est **pas** est un rang
     * `pay:{n}` — une combinaison de runes composée par le serveur pour que le navigateur en rejoue
     * une, c'est-à-dire le choix pré-fait que le ⚖️ de 5.1 refuse (`RiftboundSeatOffer`
     * `#plus-de-rangs`). C'est la liste que trois lecteurs partagent : la projection, le journal et
     * l'appartenance.
     *
     * **La règle citée n'est pas celle de la Main Phase**, et c'est la moitié du test : la 444.2.c
     * est la permission qui ouvre l'activation *ici*, quand la 429.2 est celle qui l'ouvre en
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
        self::assertSame('add:exhaust:p0:rune:0', $ids[0], 'rule 444.2.c : les taps en tête');
        self::assertSame('444.2.c', $actions[0]['rule'], 'la permission qui l’ouvre ICI');
        self::assertSame('pay', $actions[0]['type'], 'rule 312.1.b : ce n’est plus une Discretionary Action');

        // Chacune des douze runes est activable par ses DEUX capacités (164.2.a puis 164.2.b), et
        // c'est ce que `GameSessionPaymentTapTest` (a) lisait sur `projection.legalActions` avant
        // que la sous-tranche 5.5 ne retire le champ (`#forme-descendue`).
        for ($i = 0; $i < 12; $i++) {
            self::assertContains('add:exhaust:p0:rune:'.$i, $ids, 'rule 444.2.c / 164.2.a');
            self::assertContains('add:recycle:p0:rune:'.$i, $ids, 'rule 444.2.c / 164.2.b');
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
        self::assertSame('unplay:p0:'.self::UNIT.':0', $withdrawal['id'], 'rule 444.2.a');
        self::assertSame('444.2.a', $withdrawal['rule'], 'la règle du GESTE, pas celle de l’attente');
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
     * **337.1 / 444 — un item Pending est un DEVOIR, et le Smart Pass n'y touche pas.**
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
     * Le Chosen Champion (419.1.a) est dans le même montage parce qu'il pose la même question
     * depuis l'autre zone : il se joue comme une unité, donc il déplie ses Locations comme une
     * unité. Le plateau est en runes **Mind**, celles du montage par défaut : `Hwei, Brooding
     * Painter` demande 1 Power Mind, que le Recycle d'une rune Mind produit (164.2.b).
     */
    public function test_the_offer_carries_one_action_per_valid_location_and_none_for_a_spell(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::UNIT], champion: self::EXECUTABLE_CHAMPION);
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
            '419.1.a — le Chosen Champion se joue depuis sa zone, avec ses Locations comme toute unité',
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
     * La carte du siège 0 est **posée et attend son coût** (354.2) — l'état que la 444 produit.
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
     * `$champion` peuple la Champion Zone (419.1.a) et `$runeCardId` change le domaine des douze
     * runes — les deux servent au seul test qui sorte du Mind, celui de la forme d'identifiant.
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
