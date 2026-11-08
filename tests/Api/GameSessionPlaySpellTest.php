<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Jouer un sort, de bout en bout, sur le chemin HTTP** — et la fenêtre de Reactions que jouer une
 * unité n'ouvre pas.
 *
 * <a id="trois-pas"></a>
 * ## Trois pas là où une unité en prend un
 *
 * C'est toute la différence entre les deux, et elle est écrite dans le règlement :
 *
 * ```
 * 359.3.  A Spell lingers on the Chain.
 * 359.3.c Other players have an opportunity to play Reactions before the resolution of spells.
 * 359.3.d Otherwise, execute the game effect of the spell, from top to bottom of the rules text
 *         of the card and then place the card in the Trash of the owning player.
 * ```
 *
 * | Pas | Ce qui se passe | Qui agit |
 * |---|---|---|
 * | 1 | la carte quitte la main, est payée, devient un **Finalized Chain Item** | le joueur |
 * | 2 | chaque siège passe Priority, à son tour | les joueurs (338.1.b, 339) |
 * | 3 | le sort exécute ses effets et va au Trash | le **moteur** (340, 359.3.d) |
 *
 * Le critère de découpe est celui de toute la tranche — **un pas se termine là où une fenêtre
 * d'opportunité s'ouvre** — et un sort en ouvre une, là où la 337.2 en prive une unité.
 *
 * <a id="corpus"></a>
 * **Le sort est celui du corpus, et c'est la moitié du test.** `Consult the Past` (ogn-083-298)
 * coûte 4 Energy, porte `[Hidden]` et `[Reaction]`, et son texte est « Draw 2 ». Les trois lectures
 * qui la rendent jouable viennent des vraies données : le coût de `CardRiftbound`, le fait que ses
 * deux mots-clefs soient **purement permissifs** (811.3, 813.3) et l'instruction elle-même, de son
 * artefact CardAst. Aucune ne se prouve sur une fixture inventée.
 *
 * Les deux sièges sont **humains** dans tous ces tests : c'est la seule façon de voir la fenêtre
 * s'ouvrir plutôt que d'être refermée dans la foulée par `PassAlwaysPolicy`. Le chemin CPU est
 * éprouvé à part.
 */
final class GameSessionPlaySpellTest extends WebTestCase
{
    /** `Consult the Past` — 4 Energy, `[Hidden]` + `[Reaction]`, « Draw 2 ». Voir `#corpus`. */
    private const SPELL = 'ogn-083-298';

    /**
     * `Decree of Strength` — un sort que ce moteur ne sait PAS exécuter : son recyclage est fait par un
     * joueur désigné (`unsupported_field:recycle.source:player`), 1 Energy et aucun Power.
     *
     * <a id="elle-a-change-196"></a>
     * **Il a remplacé `Decree of Insight` (ven-061-166) le 2026-10-08** (task-196) : « *Ignore [Deflect] while
     * paying this spell's cost* » est lu comme un fait du coût (`RiftboundDeflectCost` `#ignorer-en-payant`),
     * donc Decree of Insight compile, et sa cible la range sous `no_legal_choice`.
     *
     * <a id="elle-a-change-197"></a>
     * **`Wild Claw` (ven-089-166) a remplacé `Decree of Strength` (ven-085-166) le 2026-10-07** (task-197) : « *They
     * recycle that card* » est accompli par le joueur désigné (412.1), donc Decree of Strength compile ; Wild Claw
     * garde son refus (le « *do this* » d'un sort) et ne cible rien.
     *
     * <a id="elle-a-change-228"></a>
     * **`Neeko, Blending In` (rad-167-167) a remplacé `Hexplosive Minefield` le 2026-10-12** (task-228) : la retardée qui
     * porte un compte est écrite (391.2), donc Hexplosive Minefield compile — et **plus aucun sort du corpus n'est refusé**.
     * Le témoin est une UNITÉ, le seul refus que les tasks 228 et 229 laissent (`static:condition:unresolved`, task-221) :
     * ce test prouve la couche `not_executable` d'une carte en main, et une unité y passe comme un sort, avant le coût
     * (340.1 puis 445). Le nom de la constante garde l'histoire du rôle.
     *
     * <a id="elle-a-change-224"></a>
     * **`Hexplosive Minefield` (rad-142-167) a remplacé `Primordial Roar` le 2026-10-11** (task-224) : `[Show Off]` est
     * écrit (832), donc Primordial Roar compile. Le témoin est le seul sort de Radiance encore refusé — « *Kill any number
     * of friendly Bomb tokens* », `unparsed_context: kill`, refus nommé de la 222. Même couche `not_executable`.
     *
     * <a id="elle-a-change-210"></a>
     * **`Primordial Roar` (rad-082-167) a remplacé `Hunker Down` le 2026-10-09** (task-210) : « *It can't move this turn* »
     * est le `restrict_permission` de l'objet sujet (CardAst 2.179), donc Hunker Down compile. Le témoin attend le
     * règlement de Radiance : il porte `[Show Off]`, que la grammaire ne lit pas (`unsupported_node: unresolved`) et ne
     * lira pas avant ce règlement (dossier 210 `#attend-le-reglement`). Même couche `not_executable`.
     *
     * <a id="elle-a-change-208"></a>
     * **`Hunker Down` (rad-034-167) a remplacé `Decree of Focus` le 2026-10-09** (task-208) : la disjonction de ses deux
     * relations est écrite (CardAst 2.178), donc Decree of Focus compile — et plus aucun sort des cinq Sets publiés n'est
     * refusé. Le témoin vient de Radiance, Set PARTIEL dont aucune mécanique n'est écrite avant son règlement : sa grammaire
     * ne le lit pas (`unsupported_node: unresolved`), et il le restera tant que ce règlement n'est pas publié. Même prix
     * (1 Energy, aucun Power), même `[Reaction]`.
     *
     * <a id="elle-a-change-207"></a>
     * **`Decree of Focus` (ven-040-166) a remplacé `Wild Claw` le 2026-10-09** (task-207) : le « *do this* » d'un sort
     * est lu (`RiftboundEffectCompiler` `#un-reflexe-pose-par-un-sort`), donc Wild Claw compile ; Decree of Focus garde
     * son refus (`choose:unrecorded_restriction`, 1 Energy, aucun Power).
     *
     * <a id="elle-a-change-158"></a>
     * **Il a remplacé `Bullet Time` (ogn-268-298) le 2026-09-24** (task-158) : « *Pay any amount of
     * [A]* » est une porte au montant choisi (`CostGatedInstruction` `#un-montant-choisi`), donc
     * Bullet Time compile, et son Battlefield désigné le range sous `no_legal_choice`.
     *
     * <a id="elle-a-change-150"></a>
     * **Il a remplacé `Catalyst of Aeons` (ogn-138-298) le 2026-09-24** (task-150) : le nœud
     * `shortfall` a un exécuteur (431.5, `ShortfallInstruction`), donc Catalyst compile et se joue.
     *
     * <a id="elle-a-change"></a>
     * **Elle a remplacé `Abandon` (unl-131-219) le 2026-09-05** (task-72) : ce sort-là *contrait et
     * prédisait*, et les deux ont désormais un exécuteur — la 437 depuis la task-61, la 426 depuis
     * la tranche 3 de la task-72. Il compile donc en entier et n'est plus refusé qu'à la couche
     * `no_legal_choice`, faute de sort à contrer sur une Chain vide (355.8). **C'est une
     * conséquence mesurable des tranches, pas un bruit** — et ce qui la rend visible est que ce
     * test-ci prouve la couche `not_executable`, qui ne se prouve que sur une carte qui ne compile
     * pas.
     *
     * Celle-ci ne CIBLE rien, donc elle ne peut jamais glisser vers `no_legal_choice` : le seul
     * chemin par lequel elle changerait de couche est un exécuteur pour `shortfall`.
     */
    private const UNPLAYABLE_SPELL = 'rad-167-167';

    /**
     * `Progress Day` — 6 Energy + 1 Power Mind, « Draw 4 », et **aucun mot-clef**.
     *
     * C'est le troisième sort jouable du corpus, et le seul des trois qui ne porte pas
     * `[Reaction]` : il est donc la contre-épreuve exacte de la 338.1.a.2 — jouable en Main Phase,
     * refusé en état Closed, sans qu'aucune autre différence n'intervienne.
     */
    private const VANILLA_SPELL = 'ogn-114-298';

    private const FURY_RUNE = 'ogn-007-298';

    /** `Progress Day` demande 1 Power **Mind** (163.2.a), qu'une rune Fury ne produit pas. */
    private const MIND_RUNE = 'ogn-089-298';

    /** 163.2.a — le domaine dont `Progress Day` demande son Power. */
    private const MIND_DOMAIN = 'mind';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<User> */
    private array $users = [];

    /**
     * **Le test de la tranche** : un sort réel du corpus, joué de bout en bout, en trois pas.
     *
     * Il tient ensemble tout ce que la task-04 a écrit — la compilation depuis l'artefact, la sorte
     * de Chain Item, la fenêtre de la 359.3.c, l'exécution de la 414, et le Trash de la 359.3.d.
     */
    public function test_a_spell_is_played_answered_then_resolves_and_draws(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        // Pas 1 — 354 à 359 : la carte quitte la main et s'arrête, Finalized, sur la Chain.
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Reaction->value, $projection['awaiting']['kind'], 'rule 359.3.c');
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 337.4 : le contrôleur de l’item');
        self::assertTrue($projection['state']['closed'], 'rule 310.2 : une Chain existe');
        self::assertCount(1, $projection['chain']['items'], 'rule 359.3 : le sort LINGERS');
        self::assertSame(0, $this->seat($projection, 0)['trashCount'], 'la carte n’est pas encore au Trash');
        // 338.1 offre DEUX gestes depuis la task-12, et c'est bien la MAIN qui n'en laisse qu'un
        // ici : les quatre runes viennent de payer le sort, donc plus rien n'est payable. Les tests
        // qui exercent l'autre geste montent le plateau pour ça (`board()` `#runes`).
        // Depuis la sous-tranche 5.5 ça ne se lit plus sur une liste mais sur les cartes elles-mêmes
        // (`#offert-se-lit-ici`) — et passer est un identifiant que le bouton COMPOSE, jamais un
        // élément qu'il pioche.
        foreach ($this->seat($projection, 0)['hand'] as $card) {
            self::assertNotNull(
                $card['unplayable'],
                'rule 338.1 : rien de payable, donc passer est tout ce qui reste',
            );
        }

        // Pas 2 — 338.1.b puis 339.2 : chaque siège passe, l'un après l'autre.
        $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);

        $client->loginUser($this->users[1]);
        $projection = $this->projection($client, $sessionId);
        self::assertSame(1, $projection['awaiting']['seat'], 'rule 339.2 : au joueur suivant');

        $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);

        // 339.1 — plus personne ne détient Priority : la partie attend le MOTEUR, pas un siège.
        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::None->value, $projection['awaiting']['kind']);
        self::assertTrue($projection['advance'], 'rule 340 : un pas reste, et il est au moteur');

        // Pas 3 — 340 / 359.3.d : le sort s'exécute, puis va au Trash de son propriétaire.
        // `seq` comme sur `/action` : le garde de concurrence est du HTTP, et il vaut pour les deux.
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful();

        $step = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('359.3.d', $step['data']['step']['rule']);
        self::assertSame(['draw'], $step['data']['step']['detail']['steps']);

        $client->loginUser($this->users[0]);
        $projection = $this->projection($client, $sessionId);

        self::assertSame([], $projection['chain']['items'], 'rule 340.2 : la Chain est vide');
        self::assertFalse($projection['state']['closed'], 'rule 310.1 : retour en Neutral Open');
        self::assertSame(1, $this->seat($projection, 0)['trashCount'], 'rule 359.3.d : au Trash du PROPRIÉTAIRE');
        // Deux cartes en main au départ, une jouée, deux piochées : la 414 a bien fait « Draw 2 »,
        // et le compte le dit sans ambiguïté puisque la carte jouée, elle, est au Trash.
        self::assertCount(3, $projection['seats'][0]['hand'], 'rule 414 : « Draw 2 »');
        self::assertSame(4, $this->seat($projection, 0)['mainDeckCount'], 'six moins les deux piochées');
        self::assertSame(
            AwaitingKind::Discretionary->value,
            $projection['awaiting']['kind'],
            'rule 411.1 : la Main Phase reprend',
        );
    }

    /**
     * **340.1 — une carte dont ce moteur ne sait pas tout exécuter n'est pas jouable du tout.**
     *
     * Elle est en main, elle est parfaitement payable, et le refus le dit : c'est le moteur qui ne
     * suit pas, pas le Rune Pool. Le code fermé (`effect_not_executable`) est ce qui distingue ce
     * refus d'un `action_not_offered`, qui ne dirait que « elle n'était pas dans la liste ».
     */
    public function test_a_spell_whose_effects_are_not_executable_is_refused_by_name(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $projection = $this->projection($client, $sessionId);
        // Un seul des deux sorts en main est offert, et depuis la sous-tranche 5.5 chacun le dit
        // lui-même (`#offert-se-lit-ici`) : `null` pour celui que le moteur sait exécuter, la
        // couche `not_executable` pour l'autre — ce qu'aucune liste ne pouvait dire.
        self::assertNull($this->verdictOn($projection, 'p0:' . self::SPELL . ':0'));

        $refused = $this->verdictOn($projection, 'p0:' . self::UNPLAYABLE_SPELL . ':0');
        self::assertNotNull($refused, 'rule 340.1 : elle n’est pas offerte');
        self::assertSame('not_executable', $refused['layer'], 'rule 340.1 : elle ne s’ouvrira pas de la partie');

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $projection['seq'],
            'actionId' => 'play:p0:' . self::UNPLAYABLE_SPELL . ':0',
        ]);

        self::assertResponseStatusCodeSame(422);
        $error = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
        self::assertSame('effect_not_executable', $error['code']);
    }

    /**
     * **312.1 — la fenêtre appartient au siège prioritaire, et à lui seul.**
     *
     * L'adversaire qui poste son Pass trop tôt est refusé par `not_your_seat`, en citant la 312.1
     * plutôt que la 316.5.b : ce n'est pas la Main Phase de quelqu'un qui est en jeu ici, c'est le
     * droit exclusif d'agir qu'est Priority.
     */
    public function test_the_seat_without_priority_cannot_pass_in_the_window(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $client->loginUser($this->users[1]);
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => ChainProcess::PASS_PRIORITY,
        ]);

        self::assertResponseStatusCodeSame(422);
        $error = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
        self::assertSame('not_your_seat', $error['code']);
        self::assertStringContainsString('312.1', $error['message']);
    }

    /**
     * **336 — tant que la Chain existe, le tour n'a aucune tâche.**
     *
     * Le défaut que cette ligne empêche est silencieux : `outstanding()` lisait « un item est
     * Pending » là où la règle dit « une Chain existe », et les deux réponses ne divergent qu'avec
     * un sort, qui reste Finalized sur la Chain pendant la fenêtre. Un tour qui avancerait là
     * franchirait une phase en plein état Closed sans que rien ne plante.
     *
     * <a id="smart-pass"></a>
     * **Ce test asserait `advance === false`, et le Smart Pass l'a rendu faux sans rien casser.**
     * Depuis la task-12, un pas RESTE au moteur ici — mais ce n'est pas une tâche du tour, c'est la
     * passe que la 338.1.b fait à la place d'un siège qui n'a rien à répondre : les quatre runes de
     * seat 0 sont épuisées par le sort qu'il vient de jouer, et sa seule carte en main
     * (`Abandon`) n'est de toute façon pas exécutable. Le test vérifie donc ce qu'il a toujours
     * voulu vérifier, et le vérifie **mieux** : le pas qui revient est la 338.1.b et non une tâche
     * de tour, et la phase n'a pas bougé. Un moteur qui franchirait une phase en état Closed
     * rendrait ici `ending:effects` au lieu de `chain:pass_priority`.
     */
    public function test_the_turn_takes_no_task_while_a_spell_waits_on_the_chain(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $projection = $this->projection($client, $sessionId);
        self::assertSame('main', $projection['turn']['phase'], 'la phase n’a pas bougé');
        self::assertTrue($projection['advance'], 'le Smart Pass, et pas une tâche de tour');

        $step = $this->advance($client, $sessionId);

        self::assertSame(ChainProcess::PASS_PRIORITY, $step['actionId'], 'rule 338.1.b, pas la 315-317');
        self::assertSame('338.1.b', $step['rule']);
        self::assertNull($step['decidedBy'], 'aucune stratégie n’a répondu : le moteur a passé');
        self::assertSame(
            'main',
            $this->projection($client, $sessionId)['turn']['phase'],
            'rule 336 : aucune phase n’est franchie en état Closed',
        );
    }

    /**
     * **§45-46 — le Smart Pass ne s'applique QUE si le siège n'a aucune réponse.**
     *
     * Le contre-épreuve du test précédent, et la moitié qui empêche le Smart Pass de dévorer la
     * fenêtre : seat 0 garde ici une rune de plus qu'il ne lui en faut, donc `Consult the Past` (la
     * seconde copie, `[Reaction]`) est payable pendant la fenêtre. Le moteur n'a alors **rien** à
     * faire seul — l'arrêt est total dès qu'une réponse existe (RFT-UX-007/008).
     */
    public function test_a_seat_with_a_payable_reaction_still_gets_its_window(): void
    {
        [$client, $sessionId] = $this->game(runes: 8, spare: true);
        $client->loginUser($this->users[0]);
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $projection = $this->projection($client, $sessionId);

        self::assertSame(AwaitingKind::Reaction->value, $projection['awaiting']['kind']);
        self::assertFalse($projection['advance'], 'une réponse existe : le moteur ne décide pas');
        self::assertNull(
            $this->verdictOn($projection, 'p0:' . self::SPELL . ':1'),
            'rule 338.1 / 813.1.c.1 : la Reaction payable est offerte DANS la fenêtre',
        );
    }

    /**
     * **338.1.a / 813.1.c.1 — une Reaction jouée dans la fenêtre, et la FEPR reprend au début.**
     *
     * C'est le comportement que la task-12 devait débloquer, et il tient en une phrase de la
     * 338.1.a.7 : « *Playing a Card or Activated Ability will create one or more Pending Items.
     * **Return to Step 1: Finalize.*** » La Chain porte donc deux items, une **seconde** fenêtre
     * s'ouvre au-dessus de la première, et le compteur de passes de la 339.1 est reparti de zéro —
     * sans quoi le premier sort résoudrait alors que personne n'a répondu à la Reaction.
     *
     * Les deux résolutions sont **LIFO** (340.1) : la Reaction résout avant le sort qu'elle a
     * interrompu, ce que les comptes de main disent sans ambiguïté (2 puis 2 encore).
     */
    public function test_a_reaction_played_in_the_window_opens_a_second_one_and_resolves_first(): void
    {
        [$client, $sessionId] = $this->game(runes: 8, spare: true);
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');
        // 338.1.a — la seconde copie, jouée depuis un état Closed parce qu'elle porte `[Reaction]`.
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':1');

        $projection = $this->projection($client, $sessionId);
        self::assertCount(2, $projection['chain']['items'], 'rule 338.1.a.4 : un item de plus');
        self::assertSame(AwaitingKind::Reaction->value, $projection['awaiting']['kind'], 'rule 338.1.a.7');
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 337.4 : le contrôleur du nouvel item');

        // 339.1 — les deux sièges passent, et le compteur repart bien de zéro : deux passes de plus
        // sont nécessaires, pas une.
        $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);
        $client->loginUser($this->users[1]);
        $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);

        // 340.1 — LIFO : la Reaction résout la première.
        $step = $this->advance($client, $sessionId);
        self::assertSame('359.3.d', $step['rule']);
        self::assertSame(['draw'], $step['detail']['steps']);

        $projection = $this->projection($client, $sessionId);
        self::assertCount(1, $projection['chain']['items'], 'le premier sort attend toujours');
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 340.4 : au contrôleur du suivant');

        $client->loginUser($this->users[0]);
        $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);
        $client->loginUser($this->users[1]);
        $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);
        $this->advance($client, $sessionId);

        $client->loginUser($this->users[0]);
        $projection = $this->projection($client, $sessionId);

        self::assertSame([], $projection['chain']['items'], 'rule 340.2 : la Chain est vide');
        self::assertSame(2, $this->seat($projection, 0)['trashCount'], 'rule 359.3.d : les deux au Trash');
        // Trois cartes en main au départ, deux jouées, deux fois « Draw 2 ».
        self::assertCount(5, $projection['seats'][0]['hand'], 'rule 414, deux fois');
    }

    /**
     * **Les deux natures de passe dans la même partie, et le journal les distingue.**
     *
     * Le siège 0 (humain) joue son sort et n'a plus rien : le moteur passe **pour** lui, sans ligne
     * de journal — des alternatives vides ne sont pas une décision. Le siège 1 (CPU) tient au
     * contraire une Reaction parfaitement payable, et il passe quand même : là, c'est une décision,
     * `pass_always` l'a prise, et `alternatives` porte ce qu'il a décliné.
     *
     * <a id="deux-moities"></a>
     * **C'est la deuxième moitié qui compte pour la roadmap** : « une machine ne joue pas de carte,
     * mais elle répond à celles qu'on lui joue ». Tant que la fenêtre n'offrait que le Pass, ce
     * journal ne pouvait pas faire la différence entre « il n'avait pas le choix » et « il a choisi
     * de ne rien faire ». Il le peut maintenant, et c'est ce qui rendra la première mesure de
     * comportement CPU lisible.
     */
    public function test_the_engine_passes_for_a_human_with_nothing_and_the_cpu_declines_out_loud(): void
    {
        [$client, $sessionId] = $this->game(cpuOpponent: true);
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        // §45-46 — le Smart Pass : seat 0 a dépensé ses quatre runes, rien n'est payable.
        $smart = $this->advance($client, $sessionId);
        self::assertSame(ChainProcess::PASS_PRIORITY, $smart['actionId']);
        self::assertNull($smart['decidedBy'], 'personne n’a décidé : le moteur a passé');

        // 338.1.b — seat 1 tient Priority, et lui a le choix.
        $cpu = $this->advance($client, $sessionId);
        self::assertSame(ChainProcess::PASS_PRIORITY, $cpu['actionId']);
        self::assertSame('pass_always', $cpu['decidedBy'], 'une politique nommée a répondu');

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();
        $journal = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];

        // Deux lignes seulement : le jeu du sort, et la passe du CPU. Le Smart Pass n'en laisse
        // aucune, exactement comme une tâche imposée (`.agent/database.md`).
        self::assertSame(
            ['play:p0:' . self::SPELL . ':0', ChainProcess::PASS_PRIORITY],
            array_column($journal, 'actionId'),
        );
        // 430.2.a — `alternatives` porte TOUT ce qui était ouvert, les `add:` du plateau compris
        // (task-178, entrée 4) ; les RÉPONSES que la machine a déclinées sont celles-ci.
        /** @var list<array{id: string}> $alternatives */
        $alternatives = $journal[1]['alternatives'];
        self::assertSame(
            [ChainProcess::PASS_PRIORITY, 'play:p1:' . self::SPELL . ':0'],
            array_column(RiftboundTurnActions::answersIn($alternatives), 'id'),
            'rule 338.1 : ce que la machine a décliné, et non « il n’y avait que ça »',
        );
    }

    /**
     * **338.1.a.2 — une carte SANS `[Reaction]` reste refusée, et par son nom.**
     *
     * `Progress Day` est un sort du corpus que ce moteur sait parfaitement jouer et qui ne porte
     * aucun mot-clef : en Main Phase il est offert, en Closed State il ne l'est plus. Le refus est
     * `action_not_offered` parce que c'est la liste qui l'écarte en premier — et
     * `PlayCard::assertTiming()` tient le second verrou (`not_a_reaction`) pour qui la contournerait.
     */
    public function test_a_card_without_reaction_cannot_be_played_in_the_window(): void
    {
        [$client, $sessionId] = $this->game(runes: 12, spare: true, vanillaSpell: true);
        $client->loginUser($this->users[0]);

        $projection = $this->projection($client, $sessionId);
        self::assertNull(
            $this->verdictOn($projection, 'p0:' . self::VANILLA_SPELL . ':0'),
            'rule 353 : elle est bien jouable en Main Phase',
        );

        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $projection = $this->projection($client, $sessionId);
        // « Elle n'est plus dans la liste » est devenu « elle dit pourquoi » : le refus de MOMENT
        // est nommé (`not_a_reaction`, couche `not_now` — ça se rouvrira au pas suivant), là où une
        // absence d'entrée ne distinguait pas ce cas d'une carte impayable.
        $moment = $this->verdictOn($projection, 'p0:' . self::VANILLA_SPELL . ':0');
        self::assertNotNull($moment, 'rule 309.1.a : elle n’est plus offerte');
        self::assertSame('not_a_reaction', $moment['reason'], 'rule 309.1.a : sans `[Reaction]`, pas en état Closed');
        self::assertSame('not_now', $moment['layer'], 'la couche dit « attends », pas « renonce »');

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $projection['seq'],
            'actionId' => 'play:p0:' . self::VANILLA_SPELL . ':0',
        ]);

        self::assertResponseStatusCodeSame(422);
        $error = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['error'];
        self::assertSame('action_not_offered', $error['code']);
        // `rule` et non le message : le code dit CE QUI n'allait pas, la règle dit QUI a refusé
        // (`RefusalCode` `#codes`), et c'est la 338.1 — pas la 316.5.a de la Main Phase.
        self::assertSame('338.1', $error['rule']);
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
        $this->users = [];

        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>
     */
    private function seat(array $projection, int $index): array
    {
        return $projection['seats'][$index];
    }

    /**
     * Le verdict du moteur sur une carte de la main du siège 0 — `null` quand il l'offre.
     *
     * <a id="offert-se-lit-ici"></a>
     * **C'est l'accès qui a remplacé `legalActions`** (sous-tranche 5.5, 2026-08-20) : « cette carte
     * est-elle jouable **maintenant** ? » se lisait dans une énumération, elle se lit sur la carte
     * elle-même — et la réponse y est plus riche, puisqu'un refus de MOMENT (`not_a_reaction`,
     * 338.1.a.2) ne se confond plus avec un refus de coût ni avec une absence muette.
     *
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>|null
     */
    private function verdictOn(array $projection, string $instanceId): ?array
    {
        foreach ($this->seat($projection, 0)['hand'] as $card) {
            if ($card['instanceId'] === $instanceId) {
                return $card['unplayable'];
            }
        }

        self::fail(sprintf('"%s" n’est pas dans la main décrite.', $instanceId));
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);
        self::assertResponseIsSuccessful();
    }

    /**
     * Un pas du moteur — `seq` compris, le garde de concurrence valant pour `/advance` comme pour
     * `/action`.
     *
     * @return array<string, mixed>
     */
    private function advance(KernelBrowser $client, int $sessionId): array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful();

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertNotNull($body['data']['step'], 'un pas était annoncé');

        return $body['data']['step'];
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)
            ['data']['projection'];
    }

    /**
     * @param int  $runes        combien de runes Fury la Base de seat 0 porte, prêtes
     * @param bool $spare        une **seconde** copie de `Consult the Past` en main, la Reaction
     *                           que la fenêtre offrira
     * @param bool $vanillaSpell `Progress Day` en main, plus une rune Mind pour son Power
     * @param bool $cpuOpponent  le siège 1 est tenu par une machine, qui répondra sans qu'on le lui
     *                           demande — sinon les deux sièges sont humains (voir `#corpus`)
     *
     * @return array{KernelBrowser, int}
     */
    private function game(
        int $runes = 4,
        bool $spare = false,
        bool $vanillaSpell = false,
        bool $cpuOpponent = false,
    ): array {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('spell-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('spell-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
            $this->users[] = $user;
        }

        $board = $this->board($runes, $spare, $vanillaSpell, $cpuOpponent);

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position);
            if ($position === 1 && $cpuOpponent) {
                // `.agent/database.md` — un siège CPU nomme toujours la stratégie qui répondra.
                $seat->setController(SeatController::Cpu)->setBehaviour('deck_plan');
                $session->addSeat($seat);

                continue;
            }

            $seat->setController(SeatController::Human);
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
     * Un plateau à sa Main Phase ouverte : des sorts en main, des runes Fury prêtes, et de quoi
     * piocher.
     *
     * **Quatre runes par défaut, exactement**, parce que `Consult the Past` coûte 4 Energy : il n'y
     * a alors qu'une façon de payer (les épuiser toutes), donc la 445 ne pose aucune question et le
     * jeu du sort reste **un** pas. Ce fichier éprouve la fenêtre de la 359.3.c, pas la Decision
     * Request du paiement, qui a ses propres tests.
     *
     * <a id="runes"></a>
     * **Et c'est aussi ce qui rend le Smart Pass observable par défaut** : les quatre runes parties,
     * plus rien n'est payable, la fenêtre s'ouvre sur rien et le moteur passe. Les tests qui veulent
     * voir la fenêtre demandent donc explicitement de quoi la nourrir — une rune de plus et une
     * seconde copie du sort. C'est le même plateau vu par ses deux bouts, et c'est ce qui prouve que
     * le Smart Pass dépend de la **main** et pas de l'état de la Chain.
     */
    private function board(int $runes, bool $spare, bool $vanillaSpell, bool $cpuOpponent = false): Boardgame
    {
        $board = Boardgame::newDuel('m-spell-http', 'Seat zero', 'Seat one', rngSeed: 909);

        // Le rang de copie est **par carte** et non par position en main : `p0:{cardId}:{copie}`
        // est l'identifiant que les tests citent, et l'indexer sur la main le ferait bouger dès
        // qu'une carte s'ajoute avant.
        $hand = [[self::SPELL, 0], [self::UNPLAYABLE_SPELL, 0]];
        if ($spare) {
            // La Reaction que la fenêtre offrira — même carte, seconde copie.
            $hand[] = [self::SPELL, 1];
        }
        if ($vanillaSpell) {
            $hand[] = [self::VANILLA_SPELL, 0];
        }

        foreach ($hand as [$cardId, $copy]) {
            $board->player(0)->hand->add($this->instance(0, $cardId, ZoneId::Hand, $copy));
        }

        // **Une seule couleur de rune**, et `Progress Day` demande 1 Power **Mind** (164.2.b),
        // donc son scénario passe tout le plateau en Mind.
        $rune = $vanillaSpell ? self::MIND_RUNE : self::FURY_RUNE;
        for ($i = 0; $i < $runes; $i++) {
            $board->player(0)->base->add($this->instance(0, $rune, ZoneId::Base, $i));
        }

        // 414.1.a — piocher prend du dessus du Main Deck : sans cartes dedans, « Draw 2 » ferait
        // un Burn Out (414.4) et ce test mesurerait autre chose que ce qu'il annonce.
        for ($i = 0; $i < 6; $i++) {
            $board->player(0)->mainDeck->add($this->instance(0, self::SPELL, ZoneId::MainDeck, 10 + $i));
        }

        if ($cpuOpponent) {
            // Le siège d'en face tient une Reaction PAYABLE — c'est tout l'objet du test qui le
            // demande : une machine qui passe sans avoir le choix ne prouve rien.
            $board->player(1)->hand->add($this->instance(1, self::SPELL, ZoneId::Hand));
            for ($i = 0; $i < 4; $i++) {
                $board->player(1)->base->add($this->instance(1, self::FURY_RUNE, ZoneId::Base, $i));
            }
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        // <a id="deja-tape"></a>
        // **Le siège a DÉJÀ tapé ses runes**, et ces trois lignes sont ce que la sous-tranche 5.1.3
        // de la task-19 rend nécessaire : une carte posée sur un Rune Pool qui ne couvre pas son
        // coût reste **Pending** (445), alors que ces tests-ci mesurent la fenêtre de la 359.3.c et
        // pas le paiement. C'est le VRAI geste — `AddAbilities`, le service que `POST /action`
        // traverse (445.2.c) — et jamais un pool posé à la main : un fixture qui fabriquerait des
        // ressources sans épuiser de rune décrirait un plateau impossible.
        $this->tapEverything($board, 0, $vanillaSpell ? self::MIND_DOMAIN : null);

        return $board;
    }

    /**
     * **164.2 — toutes les runes de ce siège sont activées**, voir `#deja-tape`.
     *
     * Une par une, dans l'ordre de la Base : la première est **recyclée** quand un Power est
     * demandé (164.2.b, elle quitte le plateau par la 417.1.b), les autres sont **épuisées** pour
     * 1 Energy chacune (164.2.a). Le pool couvre alors largement ce que les tests jouent, ce qui
     * est le point — ils ne mesurent pas le paiement.
     */
    private function tapEverything(Boardgame $board, int $seat, ?string $powerDomain): void
    {
        // Construit à la main plutôt que pris au conteneur : ce montage court **avant**
        // `createClient()`, et amorcer le noyau plus tôt le ferait lever. Le `Cleanup` qu'il
        // demande est inerte ici — la Base ne porte que des runes, qu'aucune règle ne condamne.
        $adds = new AddAbilities(new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer())));

        foreach ($board->player($seat)->base->cards() as $index => $rune) {
            if ($index === 0 && $powerDomain !== null) {
                $adds->recycle($board, $seat, $rune->instanceId, $powerDomain);

                continue;
            }

            $adds->exhaust($board, $seat, $rune->instanceId, AddAbility::ruleGrantedRuneEnergy());
        }
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $found = $entityManager->getRepository(CardRiftbound::class)
            ->findBy(['originId' => [self::SPELL, self::UNPLAYABLE_SPELL, self::FURY_RUNE]]);

        if (count($found) !== 3) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('Jeu riftbound absent de la base — `make db-test` d’abord.');
        }

        return $game;
    }
}
