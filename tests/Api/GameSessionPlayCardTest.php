<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Jouer une carte, de bout en bout, sur le chemin HTTP** — le Process of Play (353) tel qu'un
 * joueur le traverse.
 *
 * <a id="corpus"></a>
 * **Les cartes sont celles du corpus, et c'est la moitié du test.** Le Total Cost vient de l'entité
 * `CardRiftbound` (`CardCost` `#source`) et « cette unité n'a aucune capacité » vient de son
 * artefact CardAst : les deux lectures ne se prouvent que contre les vraies données. `Shipyard
 * Skulker` coûte 3 Energy et `Mountain Drake` en coûte 9 — c'est ce qui rend le couple « payable /
 * impayable » observable sans rien inventer.
 *
 * <a id="pas-de-reaction"></a>
 * **Aucune fenêtre de Reaction ne s'ouvre, et ce n'est pas un manque.**
 *
 * ```
 * 337.2. If, after finalizing the Chain Item, that item is a Unit, Gear, or an ability that Adds
 *        resources, it resolves immediately—Move to Step 4: Resolve.
 * ```
 *
 * Les étapes 2 (Execute) et 3 (Pass) de la FEPR sont donc sautées : l'adversaire ne reçoit jamais
 * Priority, et `awaiting` ne vaut jamais `reaction` en jouant une unité. La fenêtre appartient aux
 * **sorts**, qui `linger on the chain` (359.3) et à qui la 359.3.c la donne — donc à la task-04.
 * Ce fichier l'éprouve par l'absence, ce qui est la seule façon de l'éprouver : un siège adverse
 * humain reste en `none` d'un bout à l'autre.
 *
 * Ce qui s'ouvre en revanche, c'est la **445** : quand plusieurs façons de payer existent, la carte
 * reste un Pending Chain Item, l'état est Closed (354.1) et le joueur qui la joue doit dire
 * comment il paie. C'est une Decision Request et non une fenêtre — personne d'autre ne peut agir.
 */
final class GameSessionPlayCardTest extends WebTestCase
{
    /** Une unité sans aucune capacité dans son artefact CardAst, 3 Energy — voir `#corpus`. */
    private const VANILLA_UNIT = 'ogn-175-298';

    /** La même chose à 9 Energy : jamais payable avec quatre runes. */
    private const EXPENSIVE_UNIT = 'ogn-142-298';

    /**
     * `Consult the Past` — 4 Energy, « Draw 2 ».
     *
     * Il n'est là que pour la 355.2 lue à la lettre : un **sort** n'entre nulle part, donc son
     * action ne porte aucune Location. C'est la contre-épreuve de l'unité, sur le même plateau.
     */
    private const VANILLA_SPELL = 'ogn-083-298';

    private const FURY_RUNE = 'ogn-007-298';

    private const CALM_RUNE = 'ogn-042-298';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /** Le siège 0, celui qui joue : `null` tant que `game()` n'a pas monté la partie. */
    private ?User $seatZero = null;

    /**
     * Rule 316.5.a — **ce qui est payable est offert, et le reste dit pourquoi il ne l'est pas.**
     *
     * C'est la distinction « payable ≠ payé » vue depuis l'offre : elle ne demande à personne de
     * choisir comment payer, elle demande seulement s'il existe une façon de le faire.
     *
     * <a id="lu-sur-unplayable"></a>
     * **Le test lisait `legalActions` ; il lit `unplayable`, et c'est le MÊME verdict** — la
     * sous-tranche 5.5 a retiré la liste, et la main annotée était déjà l'autre moitié de la
     * réponse, calculée dans le même passage (`RiftboundSessionProjection` `#pourquoi-pas-jouable`).
     * Elle en dit d'ailleurs plus que la liste : `null` pour l'unité offerte, et pour la carte à
     * 9 Energy une **couche** (`not_payable`, celle qui s'ouvre en préparant une rune) plutôt qu'une
     * absence muette. Le `pass` de la 305, lui, n'est plus une entrée de liste : le bouton de la
     * tranche 3 le compose sans le chercher.
     */
    public function test_a_payable_unit_says_so_and_the_expensive_one_says_why_not(): void
    {
        [$client, $sessionId] = $this->game(runes: ['fury' => 2, 'calm' => 2]);
        // Les verdicts sont ceux du siège qui REGARDE, et personne ne regarde tant que personne
        // n'est connecté : c'est le masquage de la projection, pas un défaut du calcul.
        $client->loginUser($this->human());

        $hand = $this->projection($client, $sessionId)['seats'][0]['hand'];

        self::assertNull(
            $this->cardNamed($hand, self::VANILLA_UNIT)['unplayable'],
            '3 Energy, quatre runes prêtes : le moteur l’offre',
        );
        self::assertSame(
            'not_payable',
            $this->cardNamed($hand, self::EXPENSIVE_UNIT)['unplayable']['layer'],
            'rule 358.2 : 9 Energy, et la couche dit ce qu’il faudrait pour débloquer',
        );
    }

    /**
     * **Rule 355.2.a — une unité est offerte UNE FOIS PAR LOCATION VALIDE.**
     *
     * ```
     * 355.2.a. By default, Valid locations include the controller's Base or a Battlefield the
     *          controller controls.
     * ```
     *
     * Le choix se fait à l'étape **2** du Process of Play, donc il est porté par l'action qui
     * annonce la carte et n'insère aucune attente — `play:{instance}:{location}`, la forme exacte
     * que `move:{instance}:{location}` emploie depuis la task-06 pour la 144.4.
     *
     * **Le contrôle est ce qui décide, et il est ici obtenu à la main** : `RiftboundGameSetup` pose
     * les battlefields « contrôlés par personne » (190.2.b), et le seul chemin réel vers le contrôle
     * est un Conquer (471.1) ou un Hold (471.2). Le second battlefield reste donc sans contrôleur, ce
     * qui en fait le témoin du test.
     *
     * <a id="compose-puis-poste"></a>
     * **Ce test LISAIT la liste ; il POSTE maintenant, et c'est le geste réel du front.** La
     * sous-tranche 5.5 a retiré `legalActions`, donc « le Battlefield que personne ne contrôle
     * n'est pas une Location valide » ne se vérifie plus par une absence dans une énumération mais
     * par le refus de l'identifiant qu'un navigateur composerait — un `422` nommé
     * (`action_not_offered`, 411.1), qui est ce qu'un joueur verrait vraiment. La forme de l'offre
     * elle-même — une entrée par couple (carte, Location), avec sa `destination` à côté de son
     * identifiant — est descendue en test unitaire (`RiftboundSeatOfferTest` `#forme-descendue`),
     * et la moitié « la Location OFFERTE est TENUE » est le test juste en dessous.
     */
    public function test_a_location_the_seat_does_not_control_is_refused(): void
    {
        [$client, $sessionId] = $this->game(runes: ['fury' => 2, 'calm' => 2], controlsBattlefield: 0);
        $client->loginUser($this->human());

        $this->post($client, $sessionId, 'play:p0:'.self::VANILLA_UNIT.':0:battlefield:1');

        self::assertResponseStatusCodeSame(422);
        $error = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
        self::assertSame(
            'action_not_offered',
            $error['code'],
            'rule 355.2.a : celui que personne ne contrôle n’est pas une Location valide',
        );
    }

    /**
     * **Rule 355.2 — « *For Units* », et un sort n'entre nulle part.**
     *
     * Son action est `play:{instance}` tout court : lui donner une destination nommerait un choix
     * que la règle ne lui offre pas, et le journal porterait une Location où il n'est jamais allé
     * (359.3.d l'envoie au Trash en résolvant).
     *
     * Même déplacement que ci-dessus (`#compose-puis-poste`) : le test cherchait l'action du sort
     * dans `legalActions` pour constater qu'elle n'avait pas de `destination` ; il **poste** le
     * `play:` que le front composerait s'il croyait le contraire, et le refus est la réponse. La
     * forme positive — un sort, une action, aucune Location à déplier — est descendue dans
     * `RiftboundSeatOfferTest`, et `GameSessionPlaySpellTest` joue l'identifiant correct de bout en
     * bout.
     */
    public function test_a_spell_given_a_location_is_refused_because_it_enters_nowhere(): void
    {
        [$client, $sessionId] = $this->game(runes: ['fury' => 2, 'calm' => 2], controlsBattlefield: 0);
        $client->loginUser($this->human());

        $this->post($client, $sessionId, 'play:p0:'.self::VANILLA_SPELL.':0:base');

        self::assertResponseStatusCodeSame(422);
        $error = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
        self::assertSame('action_not_offered', $error['code'], 'rule 355.2 : la question ne se pose pas');
    }

    /**
     * **Rule 355.2.a, jusqu'au bout : l'unité entre LÀ où l'action l'a dit.**
     *
     * Le test au-dessus prouve que la Location est *offerte* ; celui-ci qu'elle est *tenue*. Les
     * deux sont nécessaires — une liste qui offrirait une case et un moteur qui poserait la carte
     * ailleurs est précisément le défaut qu'un joueur remarque en premier.
     */
    public function test_a_unit_played_to_a_battlefield_enters_there_and_not_at_the_base(): void
    {
        [$client, $sessionId] = $this->game(runes: ['fury' => 3], controlsBattlefield: 0);
        $client->loginUser($this->human());

        // 445.2.c / 164.2.a — le joueur tape ses trois runes AVANT de poser (`#tape-puis-pose`).
        $this->tapFury($client, $sessionId, 3);
        $seq = $this->projection($client, $sessionId)['seq'];
        $this->act($client, $sessionId, $seq, 'play:p0:'.self::VANILLA_UNIT.':0:battlefield:0');

        // 445.1 — le Rune Pool couvre les 3 Energy, donc la carte s'achève dans ce pas-ci : la
        // Chain est vide et l'unité est entrée.
        $units = array_column(
            $this->state($client, $sessionId)['battlefields'][0]['units']['cards'],
            'instanceId',
        );

        self::assertContains(
            'p0:'.self::VANILLA_UNIT.':0',
            $units,
            'rule 359.2.c : elle entre LÀ où l’action l’a dit',
        );
        self::assertNull(
            $this->permanentOf($this->projection($client, $sessionId)['seats'][0], self::VANILLA_UNIT),
            'rule 355.2 : et PAS à la Base — celle-ci n’est plus un défaut',
        );
    }

    /**
     * Le cas complet : le Rune Pool ne couvre pas, donc l'item attend (445), donc deux pas.
     *
     * Chaque assertion nomme la règle qu'elle tient, et l'ordre du test est celui du processus :
     * l'item est posé et l'état se ferme (354.1), le joueur paie **en tapant ses runes** (445.2.c),
     * l'unité entre épuisée (359.2.c), la Chain se vide et l'état se rouvre (340.2).
     *
     * **Le critère de l'arrêt n'est plus « plusieurs façons de payer »** mais « le pool ne couvre
     * pas » (sous-tranche 5.1.3, `RiftboundPlayCardAction` `#pool-et-pas-le-nombre`) : le plateau à
     * deux domaines reste là pour ce qu'il montre — les huit `add:` que la 445.2.c ouvre —, pas
     * pour produire deux options.
     */
    public function test_playing_a_unit_closes_the_state_asks_for_a_payment_then_puts_it_on_the_board(): void
    {
        [$client, $sessionId] = $this->game(runes: ['fury' => 2, 'calm' => 2]);
        $client->loginUser($this->human());

        $seq = $this->projection($client, $sessionId)['seq'];
        $this->act($client, $sessionId, $seq, 'play:p0:'.self::VANILLA_UNIT.':0:base');

        $projection = $this->projection($client, $sessionId);

        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], 'rule 445');
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 337.1 : le contrôleur de l’item');
        self::assertTrue($projection['state']['closed'], 'rule 354.1 / 331.1');
        self::assertTrue($projection['chain']['closed']);
        self::assertCount(1, $projection['chain']['items'], 'la carte jouée, et elle seule');
        self::assertSame('pending', $projection['chain']['items'][0]['status'], 'rule 354.2');
        self::assertSame('permanent', $projection['chain']['items'][0]['kind'], 'rule 351.1');
        self::assertSame(
            ['location' => 'base'],
            $projection['chain']['items'][0]['choices'],
            'rule 355.2 : la seule Location valide, choisie sans qu’on la demande',
        );
        self::assertSame(
            self::VANILLA_UNIT,
            $projection['chain']['items'][0]['card']['cardId'],
            'la carte est publique sur la Chain (328)',
        );

        // 445.2.c — les taps sont la SEULE réponse depuis la sous-tranche 5.1.3, qui a retiré les
        // rangs `pay:{n}` (`RiftboundSeatOffer` `#plus-de-rangs`), et depuis la 5.5 plus rien n'est
        // servi du tout : la preuve qu'un tap est ouvert ici est qu'il PASSE, ce que la ligne
        // suivante fait deux fois. `GameSessionPaymentTapTest` l'éprouve de bout en bout, et
        // `RiftboundSeatOfferTest` tient l'énumération elle-même.
        self::assertArrayNotHasKey('legalActions', $projection, 'sous-tranche 5.5');

        $this->tapFury($client, $sessionId, 2);
        $this->act(
            $client,
            $sessionId,
            $this->projection($client, $sessionId)['seq'],
            'add:exhaust:p0:'.self::CALM_RUNE.':2',
        );

        $projection = $this->projection($client, $sessionId);
        $seat = $projection['seats'][0];

        self::assertSame([], $projection['chain']['items'], 'rule 340.1 : l’item a résolu');
        self::assertFalse($projection['state']['closed'], 'rule 340.2 : on repart en Open State');
        self::assertSame(AwaitingKind::Discretionary->value, $projection['awaiting']['kind'], 'rule 411.1');

        $unit = $this->permanentOf($seat, self::VANILLA_UNIT);
        self::assertNotNull($unit, 'rule 359.2.c : l’unité est entrée sur le plateau');
        self::assertTrue($unit['exhausted'], 'rule 359.2.c : elle entre ÉPUISÉE');
        self::assertCount(3, array_filter($seat['runes'], static fn (array $r): bool => $r['exhausted']), '164.2.a');
        self::assertSame(0, $seat['energy'], 'rule 445.1 : les trois Energy ont été retirées du pool');
        self::assertCount(
            1,
            array_filter($seat['hand'], static fn (array $c): bool => $c['cardId'] === self::EXPENSIVE_UNIT),
            'rule 354 : la carte jouée a quitté la main, l’autre non',
        );
    }

    /**
     * Un seul domaine sur le plateau : **une seule façon de payer, et elle ne s'applique PLUS toute
     * seule** — sous-tranche 5.1.3 de la task-19.
     *
     * <a id="plus-de-choix-prefait"></a>
     * Ce test disait l'inverse jusque-là, et son renversement est la décision : trois runes Fury
     * prêtes devant une carte à 3 Energy ne laissaient qu'un plan de paiement, donc le moteur
     * l'appliquait « sans rien demander » — c'est-à-dire en épuisant trois runes que le joueur
     * n'avait pas cliquées. C'était un rang de paiement sous un autre nom, et le ⚖️ de 5.1 le
     * refuse : « *rien n'est énuméré, rien n'est choisi pour lui* ». L'item reste donc **Pending**,
     * les runes restent **prêtes**, et c'est lui qui tape (445.2.c).
     *
     * **Ce que ça coûte est un pas de plus, et rien d'autre** : la carte s'achève dans le pas du
     * dernier tap (`RiftboundPaymentAction` `#achevement`). Une machine, elle, ne voit pas la
     * différence — elle tape avant de poser depuis la sous-tranche 5.1.1.
     */
    public function test_a_single_way_to_pay_is_no_longer_applied_without_asking(): void
    {
        [$client, $sessionId] = $this->game(runes: ['fury' => 3]);
        $client->loginUser($this->human());

        $seq = $this->projection($client, $sessionId)['seq'];
        $this->act($client, $sessionId, $seq, 'play:p0:'.self::VANILLA_UNIT.':0:base');

        $projection = $this->projection($client, $sessionId);

        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], 'rule 445');
        self::assertSame(
            ['energy' => 3, 'power' => []],
            $projection['awaiting']['detail'],
            'rule 357.1 : les 3 Energy sont dues en entier, le pool est vide',
        );
        self::assertCount(1, $projection['chain']['items'], 'rule 354.2 : l’item reste Pending');
        self::assertNull($this->permanentOf($projection['seats'][0], self::VANILLA_UNIT));
        self::assertSame(
            [],
            array_filter($projection['seats'][0]['runes'], static fn (array $r): bool => $r['exhausted']),
            'rule 164.2.a : AUCUNE rune n’a été épuisée — le joueur ne les a pas cliquées',
        );

        // Et il tape : le pool couvre au troisième, donc la carte s'achève dans ce pas-là.
        $this->tapFury($client, $sessionId, 3);
        $projection = $this->projection($client, $sessionId);

        self::assertSame(AwaitingKind::Discretionary->value, $projection['awaiting']['kind'], 'rule 411.1');
        self::assertSame([], $projection['chain']['items'], 'rules 337.2 / 340.1');
        self::assertNotNull($this->permanentOf($projection['seats'][0], self::VANILLA_UNIT));
    }

    /**
     * **430.2 vs 430.2.b** — payer en épuisant des runes ne pose rien sur la Chain.
     *
     * La 430.2 fait résoudre une capacité qui **Add** dès qu'elle est finalisée, hors Chain et sans
     * passage de Priority ; seule la 430.2.b renvoie sur la Chain les **sorts** qui ajoutent des
     * ressources. Le test regarde donc ce que la Chain a porté pendant tout le processus : un item,
     * celui de la carte jouée — jamais un par rune activée.
     */
    public function test_paying_with_add_abilities_never_puts_them_on_the_chain(): void
    {
        [$client, $sessionId] = $this->game(runes: ['fury' => 2, 'calm' => 2]);
        $client->loginUser($this->human());

        $seq = $this->projection($client, $sessionId)['seq'];
        $this->act($client, $sessionId, $seq, 'play:p0:'.self::VANILLA_UNIT.':0:base');

        self::assertCount(1, $this->projection($client, $sessionId)['chain']['items'], 'rule 330.2');

        $this->tapFury($client, $sessionId, 2);
        $this->act(
            $client,
            $sessionId,
            $this->projection($client, $sessionId)['seq'],
            'add:exhaust:p0:'.self::CALM_RUNE.':2',
        );
        $projection = $this->projection($client, $sessionId);

        self::assertSame([], $projection['chain']['items']);
        self::assertSame(0, $projection['chain']['passes'], 'rule 339.1 : personne n’a eu à passer');
    }

    /**
     * **430.2 tout court** — épuiser une rune n'ouvre RIEN, et c'est ce que l'écran doit refléter.
     *
     * Le test au-dessus regarde un `[Add]` payé **au milieu** d'un jeu de carte, donc pendant qu'un
     * item de la carte occupe déjà la Chain. Celui-ci regarde le geste **seul** : le joueur clique
     * une rune de sa Base en pleine Main Phase, ce qui est l'usage courant de la 164.2.a.
     *
     * Il fixe le critère d'acceptation visuel de la task-12 — « un `[Add]` ne produit NI
     * surimpression de Chain NI attente à l'écran » — et il le fixe **là où le front le lit**,
     * c'est-à-dire dans la projection. La surimpression n'a pas d'autre source que
     * `projection.chain` et la bande d'état pas d'autre source que `projection.state` : tant que
     * les deux répondent « rien » et « Neutral Open », aucun pixel ne peut apparaître.
     *
     * Les trois assertions disent les trois moitiés de la 430.2 : la capacité résout hors Chain,
     * personne ne reçoit Priority, et l'état ne se ferme pas (310.1).
     */
    public function test_an_add_ability_alone_opens_no_chain_and_asks_nothing(): void
    {
        [$client, $sessionId] = $this->game(runes: ['fury' => 2, 'calm' => 2], bothHuman: true);
        $client->loginUser($this->human());

        $seq = $this->projection($client, $sessionId)['seq'];
        $this->act($client, $sessionId, $seq, 'add:exhaust:p0:'.self::FURY_RUNE.':0');

        $projection = $this->projection($client, $sessionId);

        self::assertSame([], $projection['chain']['items'], 'rule 430.2 : la capacité résout HORS Chain');
        self::assertFalse(
            $projection['state']['closed'],
            'rule 310.1 : aucune Chain n’existe, donc le tour reste en Neutral Open et la bande se tait',
        );
        self::assertSame(
            AwaitingKind::Discretionary->value,
            $projection['awaiting']['kind'],
            'rule 430.2.a : ni Priority ni Focus ne passent — la Main Phase n’a pas été interrompue',
        );

        // Et le siège d'en face n'a rien reçu non plus : c'est l'autre moitié de « aucune attente
        // à l'écran », celle qu'un test sur le seul joueur actif ne verrait pas.
        $client->loginUser($this->opponent());
        self::assertSame(0, $this->projection($client, $sessionId)['awaiting']['seat']);
    }

    /**
     * **354.2 / UX §38** — l'item Pending porte tout ce que la surimpression rend, et rien n'est déduit.
     *
     * La surimpression de la task-12 affiche par item : un ordinal (l'ordre de `items`, lu et non
     * recalculé), le nom de la carte, son contrôleur, son statut et la règle qui l'a mis là. Ce
     * test verrouille la **présence** de ces cinq champs, parce que le front n'a aucun moyen d'en
     * reconstituer un seul : le nom vient du corpus (task-09) et le statut vient de la 329, que le
     * navigateur n'a pas le droit de dériver — « le Front ne détermine jamais cette transition ».
     *
     * Le moment choisi est le seul où un item **Pending** est observable : la 445 demande comment
     * payer, la carte reste sur la Chain et l'état est Closed (354.1). C'est aussi ce qui fait
     * apparaître le pointillé de `.is-pending` à l'écran.
     */
    public function test_a_pending_chain_item_carries_what_the_overlay_renders(): void
    {
        [$client, $sessionId] = $this->game(runes: ['fury' => 2, 'calm' => 2]);
        $client->loginUser($this->human());

        $seq = $this->projection($client, $sessionId)['seq'];
        $this->act($client, $sessionId, $seq, 'play:p0:'.self::VANILLA_UNIT.':0:base');

        $projection = $this->projection($client, $sessionId);
        self::assertCount(1, $projection['chain']['items']);

        $item = $projection['chain']['items'][0];

        self::assertSame('pending', $item['status'], 'rule 354.2 : l’item attend sa finalisation');
        self::assertSame(0, $item['controller'], 'rule 337.4 : qui doit répondre');
        self::assertNotSame('', (string) $item['rule'], 'la puce `.rb-ruleref` a de quoi citer');
        self::assertSame(self::VANILLA_UNIT, $item['card']['cardId'], 'rule 328 : la Chain est face visible');
        self::assertNotSame(
            self::VANILLA_UNIT,
            $item['card']['name'],
            'le NOM vient du corpus, pas de l’identifiant : sans lui la surimpression lirait « ogn-175-298 »',
        );
        self::assertTrue($projection['state']['closed'], 'rule 354.1 : l’état se ferme, la bande sort du silence');
    }

    /**
     * Le siège adverse **n'est jamais appelé à réagir** — voir `#pas-de-reaction`.
     *
     * Il est humain dans ce test, précisément pour que l'absence soit lisible : un moteur qui
     * ouvrirait la fenêtre le mettrait en `reaction` avec un `pass` à jouer.
     *
     * **L'absence se lisait sur `legalActions: []` ; elle se PROUVE désormais** (sous-tranche 5.5).
     * L'attente ne le nomme pas — c'est ce que l'écran affiche —, et le geste qu'il pourrait
     * composer est refusé par le moteur avec le code du refus inter-sièges (312.1.b). C'est la même
     * vérité, portée par la garde qui l'a toujours réellement tenue : une liste vide n'a jamais
     * empêché un client de poster.
     */
    public function test_the_opponent_is_never_asked_for_a_reaction(): void
    {
        [$client, $sessionId] = $this->game(runes: ['fury' => 2, 'calm' => 2], bothHuman: true);
        $client->loginUser($this->human());

        $this->act($client, $sessionId, $this->projection($client, $sessionId)['seq'], 'play:p0:'.self::VANILLA_UNIT.':0:base');

        $client->loginUser($this->opponent());
        $projection = $this->projection($client, $sessionId);

        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], 'on attend le joueur actif');
        self::assertSame(0, $projection['awaiting']['seat']);
        self::assertArrayNotHasKey('legalActions', $projection, 'sous-tranche 5.5');

        $this->post($client, $sessionId, 'chain:pass_priority');

        self::assertResponseStatusCodeSame(422);
        $error = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
        self::assertSame(
            'not_your_seat',
            $error['code'],
            'rule 331.1.a / 312.1.b : rien ne se joue en Closed State, et surtout pas par lui',
        );
    }

    /**
     * Rule 338.1.a.2 — en Closed State, seule une carte avec `[Reaction]` peut être jouée.
     *
     * Le refus est atteignable dès cette tranche parce que le plateau reste Closed pendant qu'un
     * paiement attend : le siège qui joue peut y poster « jouer une autre carte ».
     */
    public function test_a_second_card_cannot_be_played_while_the_state_is_closed(): void
    {
        [$client, $sessionId] = $this->game(runes: ['fury' => 2, 'calm' => 2]);
        $client->loginUser($this->human());

        $this->act($client, $sessionId, $this->projection($client, $sessionId)['seq'], 'play:p0:'.self::VANILLA_UNIT.':0:base');

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'play:p0:'.self::EXPENSIVE_UNIT.':0:base',
        ]);

        self::assertResponseStatusCodeSame(422);
        $error = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
        self::assertSame('action_not_offered', $error['code'], 'la liste ouverte est celle des paiements');
    }

    protected function tearDown(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        foreach ($this->sessionIds as $id) {
            $session = $entityManager->find(GameSession::class, $id);
            if ($session !== null) {
                $entityManager->remove($session);
            }
        }
        foreach ($this->userIds as $id) {
            $user = $entityManager->find(User::class, $id);
            if ($user !== null) {
                $entityManager->remove($user);
            }
        }
        $entityManager->flush();

        $this->sessionIds = [];
        $this->userIds = [];
        $this->seatZero = null;

        parent::tearDown();
    }

    /**
     * La carte de corpus `$cardId` dans une main décrite — **l'accès qui a remplacé la liste**.
     *
     * Depuis la sous-tranche 5.5, « le moteur offre-t-il cette carte ? » se lit sur elle et non
     * dans une énumération : `unplayable === null` veut dire offerte, un objet dit pourquoi pas.
     *
     * @param list<array<string, mixed>> $hand
     *
     * @return array<string, mixed>
     */
    private function cardNamed(array $hand, string $cardId): array
    {
        foreach ($hand as $card) {
            if ($card['cardId'] === $cardId) {
                return $card;
            }
        }

        self::fail(sprintf('"%s" n’est pas dans la main décrite.', $cardId));
    }

    /**
     * @param array<string, mixed> $seat
     *
     * @return array<string, mixed>|null
     */
    private function permanentOf(array $seat, string $cardId): ?array
    {
        foreach ($seat['permanents'] as $permanent) {
            if ($permanent['cardId'] === $cardId) {
                return $permanent;
            }
        }

        return null;
    }

    /**
     * **164.2.a / 445.2.c — le joueur épuise ses `$count` premières runes Fury**, une requête par
     * rune.
     *
     * <a id="tape-puis-pose"></a>
     * C'est le geste que la séquence décidée met en premier (⚖️ de 5.1, Raulnet 2026-08-17) : on
     * tape, puis on pose. Il passe par `POST /action` comme tout le reste — un montage qui poserait
     * l'Energy directement dans le snapshot décrirait un plateau que personne n'a joué.
     */
    private function tapFury(KernelBrowser $client, int $sessionId, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->act(
                $client,
                $sessionId,
                $this->projection($client, $sessionId)['seq'],
                sprintf('add:exhaust:p0:%s:%d', self::FURY_RUNE, $i),
            );
        }
    }

    private function act(KernelBrowser $client, int $sessionId, int $seq, string $actionId): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $seq,
            'actionId' => $actionId,
        ]);
        self::assertResponseIsSuccessful();
    }

    /**
     * Le même geste **sans** attendre un succès — pour les tests qui mesurent un refus.
     *
     * Il compose son `seq` au dernier moment, comme le front : lire l'état puis poster est
     * exactement la séquence d'un navigateur, et c'est ce qui reste du contrat après la
     * sous-tranche 5.5 (`#compose-puis-poste`).
     */
    private function post(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data']['projection'];
    }

    /**
     * Le snapshot brut, servi à côté de la projection.
     *
     * Il est lu **ici et pas ailleurs**, pour une raison nommée dans `.agent/roadmap.md` : la
     * projection ne décrit pas les battlefields, donc « où l'unité a-t-elle atterri » n'a pas
     * d'autre source aujourd'hui. C'est une lecture de `state` de plus, et elle est assumée dans un
     * test plutôt que dans un écran.
     *
     * @return array<string, mixed>
     */
    private function state(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data']['state'];
    }

    private function human(): User
    {
        \assert($this->seatZero instanceof User);

        return $this->seatZero;
    }

    private function opponent(): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $user = $entityManager->find(User::class, $this->userIds[1]);
        \assert($user instanceof User);

        return $user;
    }

    /**
     * Une partie **à sa Main Phase ouverte** : la 117 est faite, la 316.3 aussi, et le siège 0 a en
     * main les deux unités et sur sa Base les runes demandées.
     *
     * @param array<string, int> $runes                combien de runes de chaque domaine, prêtes
     * @param int|null           $controlsBattlefield  355.2.a — l'index d'un Battlefield que le
     *                                                 siège 0 contrôle, avec sa garnison (190.4.c),
     *                                                 ou `null` pour n'en contrôler aucun
     *
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(array $runes, bool $bothHuman = false, ?int $controlsBattlefield = null): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('play-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('play-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
            if ($position === 0) {
                $this->seatZero = $user;
            }
        }

        $board = $this->board($runes, $controlsBattlefield);

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position)->setController(SeatController::Human);
            $user = $entityManager->find(User::class, $this->userIds[$position]);
            \assert($user instanceof User);
            $seat->setUser($user);
            $session->addSeat($seat);
        }

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
        $session->addSnapshot(
            (new GameSnapshot())
                ->setSequence(0)
                ->setState($state)
                ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
                ->setTurnNumber($board->turnNumber())
                ->setPhase($board->currentPhase()->value),
        );

        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }
        foreach ($session->getSnapshots() as $snapshot) {
            $entityManager->persist($snapshot);
        }
        $entityManager->flush();
        $this->sessionIds[] = (int) $session->getId();

        return [$client, (int) $session->getId()];
    }

    /**
     * @param array<string, int> $runes
     */
    private function board(array $runes, ?int $controlsBattlefield = null): Boardgame
    {
        $board = Boardgame::newDuel('m-play-http', 'Seat zero', 'Seat one', rngSeed: 4242);

        foreach ([self::VANILLA_UNIT, self::EXPENSIVE_UNIT, self::VANILLA_SPELL] as $cardId) {
            $board->player(0)->hand->add($this->instance(0, $cardId, ZoneId::Hand));
        }

        if ($controlsBattlefield !== null) {
            // Deux battlefields et pas un : le second est le TÉMOIN du test. Sans lui, « la
            // Location contrôlée est offerte » ne se distinguerait pas de « toutes les Locations
            // sont offertes ».
            $board->setBattlefields([
                new Battlefield($this->instance(0, 'a-battlefield', ZoneId::Battlefield)),
                new Battlefield($this->instance(1, 'a-battlefield', ZoneId::Battlefield)),
            ]);
            $board->battlefieldAt($controlsBattlefield)->setController(0);
            // 190.4.c — un Battlefield qu'aucune Unit n'occupe perd son contrôle au Cleanup
            // suivant, et `PlayCard::complete()` en fait tourner un. La garnison est donc ce qui
            // rend le montage possible, pas un détail de décor (task-06).
            $board->battlefieldAt($controlsBattlefield)->units->add(
                $this->instance(0, self::VANILLA_UNIT, ZoneId::Battlefield, 9),
            );
        }

        $copies = 0;
        foreach ($runes as $domain => $count) {
            $cardId = $domain === 'fury' ? self::FURY_RUNE : self::CALM_RUNE;
            for ($i = 0; $i < $count; $i++) {
                $board->player(0)->base->add($this->instance(0, $cardId, ZoneId::Base, $copies++));
            }
        }

        // La 117 est faite et la 316.3 aussi : ce fichier éprouve la 353, pas le montage ni le
        // début de tour.
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $found = $entityManager->getRepository(\App\Plugin\Riftbound\Entity\CardRiftbound::class)
            ->findBy(['originId' => [self::VANILLA_UNIT, self::EXPENSIVE_UNIT, self::VANILLA_SPELL, self::FURY_RUNE, self::CALM_RUNE]]);

        if (count($found) !== 5) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        return $game;
    }
}
