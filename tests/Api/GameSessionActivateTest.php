<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\Repository\SessionDecisionRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Activer une capacité, de bout en bout sur le chemin HTTP** (377, 400, 402-407) — la seconde
 * porte du Process of Play, exercée du geste offert jusqu'à la ligne de journal.
 *
 * <a id="le-cycle-entier"></a>
 * ## Ce que ce fichier déroule, et pourquoi il le déroule en entier
 *
 * La 400 dit « *Playing or activating **Abilities** follows the same steps of playing cards* », et
 * le ⚖️ n°1 de la task-29 en a tiré l'option A — **un seul** Process of Play. Une prose ne prouve
 * pas ça : ce qui le prouve est que les six étapes se déroulent par les **mêmes** routes, avec les
 * mêmes attentes et les mêmes identifiants qu'une carte. D'où un fichier qui va jusqu'au bout —
 * l'offre (377/381), la déclaration (402.1), le paiement (405 → `awaiting: pay`), la reprise
 * (405.2 → 358.5), la fenêtre (407.4) et la résolution (407.5) — plutôt que six tests d'unité qui
 * vérifieraient chacun sa moitié.
 *
 * <a id="plateau-monte"></a>
 * ## Le plateau est monté à la main, et c'est un ÉCART NOMMÉ — le même que la 7b
 *
 * **Aucune carte du corpus ne devient jouable avec la tranche 1**, et c'est mesuré plutôt que
 * supposé : sur les 242 capacités activées des artefacts, **97 ont un coût standard** (Energy /
 * Power seuls) et **deux seulement** portent un effet que ce moteur compile — les deux capacités de
 * `Renata Glasc, Mastermind` (sfd-088-221) et de son tirage jumeau. Cette carte porte une
 * **troisième** ligne (« *Use my abilities only while I'm at a battlefield* », une 377.2.b), lue
 * depuis la task-167 comme la condition d'usage de ses deux activées (`UseMyAbilitiesShape`
 * `#toutes-mes-capacites`) : la source est donc posée à un **Battlefield**.
 *
 * Ce fichier la **pose** donc directement à la Base, comme `GameSessionChoiceTest` pose sa
 * résolution suspendue. Ce que ça mesure reste réel : la capacité activée est celle du corpus, son
 * coût est celui que l'artefact écrit (1 Energy + 1 Power Mind, 404.1.a), et son effet est celui
 * que `compileAbility()` compile. Ce qui est simulé est seulement **comment la carte est arrivée
 * là**.
 *
 * **CE QUE LA TRANCHE 2 A CHANGÉ, et ce qu'elle n'a PAS changé.** `exhaust:self` ouvre **huit**
 * cartes, donc les tests de la fin de ce fichier jouent une carte du corpus **réellement
 * exécutable** — `Bounty Hunter` (ogn-267-298), « *[Exhaust]: Give a unit [Ganking] this turn* ».
 * Le montage à la main reste pour les cinq premiers tests, et pour une raison qui n'a pas bougé :
 * `Renata Glasc` est la seule capacité à **coût de ressources** du corpus, donc c'est la seule
 * façon d'exercer l'attente `pay`, la reprise et le reste-à-payer. Les deux moitiés coexistent
 * plutôt que l'une remplaçant l'autre.
 */
final class GameSessionActivateTest extends WebTestCase
{
    /**
     * `Renata Glasc, Mastermind` — la source. Sa capacité **#0** lit « *[1][Mind]: Draw 1* », le seul
     * couple (coût standard, effet compilable) du corpus (`#plateau-monte`).
     */
    private const SOURCE = 'sfd-088-221';

    /** L'index de cette capacité dans l'artefact — celui que l'identifiant du geste porte. */
    private const ABILITY = 0;

    /** Une rune Mind : le domaine que le coût de la capacité demande (163.2). */
    private const RUNE = 'ogn-089-298';

    /**
     * `Bounty Hunter` — « *[Exhaust]: Give a unit [Ganking] this turn* », GRATUITE en ressources et
     * à cible. L'une des huit cartes que la tranche 2 ouvre (`#une-vraie-carte`).
     */
    private const EXHAUST_SOURCE = 'ogn-267-298';

    /** `Blind Monk` — « *[1], [Exhaust]: Buff a friendly unit* », les DEUX familles de la 356.7. */
    private const BOTH_FAMILIES = 'ogn-257-298';

    /**
     * `Poro Snax` — « *[1][Calm], Exhaust, Kill this: Draw 1* », le seul `kill:self` jouable.
     *
     * **Sa capacité activée est au rang 1 et non 0** : le rang 0 est son Play Effect déclenché
     * (« *When you play this, draw 1* »). C'est exactement ce que `RiftboundTurnActions` `#activate`
     * dit de l'index — celui de l'ARTEFACT, jamais un rang re-numéroté sur les seules activables.
     */
    private const KILLS_ITSELF = 'sfd-046-221';

    /** Le rang de la capacité activée de `Poro Snax` dans son artefact. */
    private const KILLS_ITSELF_ABILITY = 1;

    /** Une rune Calm : le domaine que `Poro Snax` demande (163.2). */
    private const CALM_RUNE = 'ogn-042-298';

    /**
     * `Crowd Favorite` (unl-102-219) — « *Spend 2 XP: [Buff] me* », la QUATRIÈME forme de la 357.2.
     *
     * **Sa capacité activée est au rang 1** : le rang 0 est un mot-clef, exactement comme pour
     * `Poro Snax` (`RiftboundTurnActions` `#activate` — le rang est celui de l'ARTEFACT).
     */
    private const SPENDS_XP = 'unl-102-219';

    /** Le rang de la capacité activée de `Crowd Favorite` dans son artefact. */
    private const SPENDS_XP_ABILITY = 1;

    /** @var list<User> */
    private array $users = [];

    /**
     * **377 / 381 — le geste est OFFERT, avec son rang et sa règle.**
     *
     * L'identifiant porte l'index de la capacité et pas seulement l'instance, parce que la 377.1 en
     * autorise plusieurs sur un carton — `Renata Glasc` en écrit deux (`RiftboundTurnActions`
     * `#activate`). La règle citée est la **377** (ce que le joueur fait) et non la 405 (ce qui le
     * bornera ensuite), la même stance que `play:` qui cite 353 et jamais 445.
     */
    public function test_the_activation_is_offered_with_its_rank_and_its_rule(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $projection = $this->projection($client, $sessionId);

        self::assertSame(AwaitingKind::Discretionary->value, $projection['awaiting']['kind'], 'rule 411.1');
        self::assertSame(0, $projection['awaiting']['seat']);

        $offered = $this->offeredActivation($client, $sessionId);

        self::assertSame(
            sprintf('activate:p0:%s:0:%d', self::SOURCE, self::ABILITY),
            $offered,
            'rule 377.1 : la source ET le rang de sa capacité',
        );
    }

    /**
     * **402.1 → 405 — déclarer ferme l'état et laisse le paiement à son contrôleur.**
     *
     * Trois faits dans un seul pas, et chacun est une ligne du règlement : l'item est posé sans
     * qu'aucune carte ne bouge (377.3.a.1), l'état est **Closed** alors qu'aucun carton n'est visible
     * sur la Chain (402.1 le dit en toutes lettres — « *players need to take note that it is now a
     * Closed State* »), et c'est la **337.1** qui attend, pas une fenêtre : `awaiting` dit `pay`.
     */
    public function test_declaring_closes_the_state_and_awaits_the_payment(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, $this->offeredActivation($client, $sessionId));

        $projection = $this->projection($client, $sessionId);

        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind'], 'rule 405 / 337.1');
        self::assertSame(0, $projection['awaiting']['seat'], 'celui qui l’a déclarée');
        self::assertTrue($projection['state']['closed'], 'rule 402.1');
        self::assertCount(1, $projection['chain']['items'], 'rule 402.1 : l’item est là');

        $item = $projection['chain']['items'][0];
        self::assertNull($item['card'], 'rule 402.1 : « *no card to represent it* »');
        self::assertNotNull($item['source'], 'la carte qui la PORTE, elle, est nommée');
        self::assertSame(self::SOURCE, $item['source']['cardId']);
        self::assertSame('battlefield:0', $item['source']['location'], 'elle n’a pas bougé (377.3.a.1)');
        self::assertSame('pending', $item['status'], 'rule 401 / 329.1');

        // 404.1.a — le reste-à-payer est celui du texte de la capacité, pas celui de la carte.
        self::assertSame(
            ['energy' => 1, 'power' => ['mind' => 1]],
            $projection['awaiting']['detail'],
            'rule 405.1 : ce qui reste à payer, et jamais une façon de le payer',
        );
    }

    /**
     * **405.1 → 407 — payer finalise, ouvre la fenêtre, puis la capacité résout.**
     *
     * C'est le cycle entier, et la seule chose qu'il prouve est celle du ⚖️ n°1 : **aucune de ces
     * routes n'a de branche « capacité »**. Le joueur tape ses runes par les mêmes `add:*` (445.2.c),
     * passe par le même `chain:pass_priority` (407.4 renvoie à la 327), et l'item résout par le même
     * pas de moteur (407.5 : « *execute the Ability just like a Spell* »).
     *
     * **Rien ne va au Trash à la fin**, et c'est la seule différence observable : la source est
     * restée sur le Board tout du long (377.3.a.1), donc la 359.3.d n'a pas de sujet.
     */
    public function test_paying_finalizes_then_the_ability_resolves_without_moving_a_card(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $handBefore = count($this->projection($client, $sessionId)['seats'][0]['hand']);

        $this->act($client, $sessionId, $this->offeredActivation($client, $sessionId));
        $this->payTheActivation($client, $sessionId);

        // 407.4 — la fenêtre s'ouvre, exactement comme pour un sort (359.3.c).
        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Reaction->value, $projection['awaiting']['kind'], 'rule 407.4');
        self::assertSame('finalized', $projection['chain']['items'][0]['status'], 'rule 407.2');

        // Les deux sièges passent, puis le moteur résout (407.5).
        $this->act($client, $sessionId, 'chain:pass_priority');
        $this->advanceUntilSettled($client, $sessionId);

        $projection = $this->projection($client, $sessionId);
        self::assertSame([], $projection['chain']['items'], 'rule 407.5 : la Chain est vide');
        self::assertSame(
            $handBefore + 1,
            count($projection['seats'][0]['hand']),
            'rule 414 : « Draw 1 » a bien été exécuté',
        );
        self::assertSame(
            0,
            $projection['seats'][0]['trashCount'],
            'rule 377.3.a.1 : aucune carte n’a bougé, donc rien au Trash',
        );
    }

    /**
     * **405.2 → 358.5 — renoncer défait l'activation, et ne rend AUCUNE carte** (⚖️ n°2).
     *
     * La reprise passe par le **même** `unplay:{instance}` qu'une carte, et la garde par ressource
     * d'`AddAbilities` `#undo` s'y applique telle quelle — c'est ce que le ⚖️ demandait de vérifier
     * plutôt que de supposer : les runes tapées reviennent parce que leur produit est encore dans le
     * pool, et la source n'a jamais bougé de son Battlefield.
     */
    public function test_declining_to_pay_undoes_the_activation_and_returns_the_runes(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, $this->offeredActivation($client, $sessionId));
        // 445.2.c — une rune tapée pendant le paiement, puis on renonce.
        $this->act($client, $sessionId, sprintf('add:exhaust:p0:%s:0', self::RUNE));

        $this->act($client, $sessionId, sprintf('unplay:p0:%s:0', self::SOURCE));

        $projection = $this->projection($client, $sessionId);

        self::assertSame([], $projection['chain']['items'], 'rule 358.5 : l’item est parti');
        self::assertSame(AwaitingKind::Discretionary->value, $projection['awaiting']['kind'], 'la Main Phase revient');
        self::assertFalse($projection['state']['closed'], 'rule 310.1');

        self::assertStringContainsString(
            sprintf('"cardId":"%s"', self::SOURCE),
            (string) json_encode($projection['battlefields']),
            'rule 377.3.a.1 : la source n’a jamais quitté son Battlefield',
        );

        $rune = $this->cardOnBase($projection, self::RUNE);
        self::assertNotNull($rune);
        self::assertFalse($rune['exhausted'], '`AddAbilities` `#undo` : la rune tapée est revenue');
        self::assertSame(0, $projection['seats'][0]['energy'] ?? 0, 'et son Energy avec elle');
    }

    /**
     * **381 / 316.5.b — le siège d'en face ne peut pas activer**, et le refus est celui du moment.
     *
     * Le refus est pris **en amont** par `awaitedSeat()` — ce n'est pas le tour de ce siège — donc
     * il rend `not_your_seat` et pas `action_not_offered` : la 381 dit « *on the Controlling
     * Player's Turn* », et c'est bien ce qui n'allait pas.
     */
    public function test_the_other_seat_cannot_activate(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[1]);

        $projection = $this->projection($client, $sessionId);
        $response = $this->post($client, $sessionId, [
            'seq' => $projection['sequence'] ?? 0,
            'actionId' => sprintf('activate:p0:%s:0:%d', self::SOURCE, self::ABILITY),
        ]);

        self::assertSame(422, $response['status']);
        self::assertSame('not_your_seat', $response['body']['error']['code']);
    }

    /**
     * **La ligne de journal nomme la capacité, et pas seulement sa source.**
     *
     * `detail.abilityIndex` est ce que `play:` n'a pas : sans lui, deux activations de
     * `Renata Glasc` — piocher, ou marquer un point — seraient deux lignes indiscernables. Et
     * `alternatives` porte ce que le siège a **décliné**, comme partout ailleurs.
     */
    public function test_the_journal_names_which_ability_was_activated(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, $this->offeredActivation($client, $sessionId));

        $decisions = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($decisions instanceof SessionDecisionRepository);

        $rows = $decisions->findBy(['session' => $sessionId], ['sequence' => 'ASC']);
        $last = end($rows);

        self::assertNotFalse($last);
        self::assertSame('discretionary', $last->getKind(), 'rule 411.1 : une action de Main Phase');
        self::assertSame('377', $last->getRule());

        $detail = $last->getDetail();
        self::assertSame(self::SOURCE, $detail['cardId']);
        self::assertSame(self::ABILITY, $detail['abilityIndex'], 'LAQUELLE des capacités');
        self::assertArrayNotHasKey('location', $detail, 'rule 402.1 : aucune carte ne se pose');
        self::assertArrayNotHasKey('origin', $detail, 'rule 377.3.a.1 : aucune zone quittée');
    }

    /**
     * **357.2 / 415 — une capacité à coût `exhaust:self` se joue de bout en bout**, sur une carte
     * du corpus et sans rien monter à la main.
     *
     * <a id="une-vraie-carte"></a>
     * `Bounty Hunter` (ogn-267-298) est ce que la tranche 2 ouvre, et elle exerce plus que son
     * coût : elle est **gratuite** en ressources (donc le pool couvre d'emblée, `#un-ou-deux-pas`)
     * et elle **CIBLE** (« *Give **a unit** [Ganking] this turn* », 403.2). C'est donc aussi le
     * premier test de ce dossier à passer par le producteur de la 355.8 depuis une **capacité**,
     * ce que `RiftboundTargetChoice` `#deux-compilations` a dû ouvrir.
     */
    public function test_an_exhaust_cost_ability_runs_from_the_offer_to_the_resolution(): void
    {
        [$client, $sessionId] = $this->exhaustGame();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, sprintf('activate:p0:%s:0:0', self::EXHAUST_SOURCE));
        // 403.2 — « *Give **a unit** [Ganking] this turn* » : le plateau en porte plusieurs, donc
        // la 355.10.d.2 ne tranche pas et la question est posée pour de bon.
        $this->answerTheTarget($client, $sessionId);

        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Reaction->value, $projection['awaiting']['kind'], 'rule 407.4');

        $source = $this->cardOnBase($projection, self::EXHAUST_SOURCE);
        self::assertNotNull($source);
        self::assertTrue($source['exhausted'], 'rule 415.5 : le coût a été payé par la source');

        $this->act($client, $sessionId, 'chain:pass_priority');
        $this->advanceUntilSettled($client, $sessionId);

        $projection = $this->projection($client, $sessionId);
        self::assertSame([], $projection['chain']['items'], 'rule 407.5');
        self::assertSame(0, $projection['seats'][0]['trashCount'], 'rule 377.3.a.1 : rien n’a bougé');
    }

    /**
     * **415.1.b / 415.4 — la même capacité n'est plus offerte une fois payée**, et c'est ce qui
     * borne la répétabilité de la 377.
     *
     * « *Activated Abilities are **repeatable** effects **with a cost*** » : le coût est ce qui les
     * borne, et rien d'autre ne le fait ici. Une source épuisée ne se redressera qu'à l'Awakening
     * (416.1), donc l'offre la retire pour le reste du tour — `RiftboundActivations` `#completable`.
     *
     * **C'est une propriété de l'OFFRE et non du refus**, ce que ce test vérifie dans les deux
     * sens : l'identifiant disparaît de la liste, ET `POST /action` le refuse à qui la contourne.
     */
    public function test_the_same_ability_is_no_longer_offered_once_its_source_is_exhausted(): void
    {
        [$client, $sessionId] = $this->exhaustGame();
        $client->loginUser($this->users[0]);

        $activation = sprintf('activate:p0:%s:0:0', self::EXHAUST_SOURCE);
        $this->act($client, $sessionId, $activation);
        $this->answerTheTarget($client, $sessionId);
        $this->act($client, $sessionId, 'chain:pass_priority');
        $this->advanceUntilSettled($client, $sessionId);

        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Discretionary->value, $projection['awaiting']['kind'], 'la Main Phase revient');

        $response = $this->post($client, $sessionId, [
            'seq' => $projection['sequence'] ?? 0,
            'actionId' => $activation,
        ]);

        self::assertSame(422, $response['status'], 'rule 415.4 : la source est épuisée');
        self::assertSame('action_not_offered', $response['body']['error']['code']);
    }

    /**
     * **357.2 — l'attente `pay` ANNONCE les coûts non standard**, et c'est la clef que la
     * sous-tranche 5.1.3 avait promise.
     *
     * Elle disait mot pour mot que « *la 357.2 posera un `discard` ou un `kill` de coût additionnel
     * **à côté** de ces deux clefs, sans réécrire ce qui est servi* ». C'est ce qui arrive :
     * `energy` et `power` n'ont pas bougé, `paidWith` s'ajoute, et elle est **absente** quand il n'y
     * a rien à payer d'autre (`RiftboundPlayCardAction` `#la-clef-annoncee`).
     *
     * `Blind Monk` (ogn-257-298) est la carte qui le montre : « *[1], [Exhaust]: Buff a friendly
     * unit* » a les **deux** familles, donc l'attente porte les trois clefs à la fois.
     *
     * **Elle CIBLE d'abord**, et c'est l'ordre du Process of Play plutôt qu'un détail de montage :
     * la 403.2 est l'étape **2** et la 405 l'étape **4**, exactement comme la 355 précède la 445
     * pour une carte (`.agent/moteur.md`, entrée `target`). Le test suit donc les deux attentes
     * dans cet ordre.
     */
    public function test_the_pay_awaiting_announces_the_non_standard_costs(): void
    {
        [$client, $sessionId] = $this->exhaustGame(self::BOTH_FAMILIES);
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, sprintf('activate:p0:%s:0:0', self::BOTH_FAMILIES));
        $this->answerTheTarget($client, $sessionId);

        $awaiting = $this->projection($client, $sessionId)['awaiting'];

        self::assertSame(AwaitingKind::Pay->value, $awaiting['kind'], 'rule 405 : 1 Energy manque');
        self::assertSame(
            ['energy', 'power', 'paidWith'],
            array_keys($awaiting['detail']),
            'les deux clefs de la 5.1.3, et la troisième À CÔTÉ',
        );
        self::assertSame(1, $awaiting['detail']['energy'], 'rule 357.1');
        self::assertSame(['exhaust'], $awaiting['detail']['paidWith'], 'rule 357.2, en identifiants');
    }

    /**
     * **Et elle est ABSENTE quand la capacité n'a qu'un coût de ressources** — `Renata Glasc`, le
     * plateau des cinq premiers tests.
     *
     * Un `[]` se lirait « on a regardé et il n'y a rien à payer d'autre », ce qui est une réponse ;
     * la question ne se pose pas. C'est la stance du `detail` de la 423.1.a, appliquée à une clef.
     */
    public function test_the_pay_awaiting_omits_the_key_when_there_is_no_such_cost(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, $this->offeredActivation($client, $sessionId));

        $awaiting = $this->projection($client, $sessionId)['awaiting'];

        self::assertSame(['energy', 'power'], array_keys($awaiting['detail']), 'deux clefs, exactement');
        self::assertArrayNotHasKey('paidWith', $awaiting['detail']);
    }

    /**
     * <a id="lxp-se-depense"></a>
     * **730.2 — l'XP se DÉPENSE, et c'est la quatrième forme de coût non standard de la 357.2.**
     *
     * ```
     * 729.   XP is a resource that is accrued, spent, or otherwise modified by Players.
     * 730.2. To Spend XP, reduce the value of XP marked on the Player.
     * 731.   XP is not a Game Object.
     * ```
     *
     * `Crowd Favorite` (unl-102-219) écrit « *Spend 2 XP: [Buff] me* ». Trois choses sont tenues
     * dans le même geste, et aucune n'est lisible ailleurs :
     *
     * - **le compteur descend** — `projection.seats[0].xp`, servi aux deux sièges (729.2) ;
     * - **`paidWith` porte `xp:2`**, un identifiant AVEC son montant : c'est la seule des quatre
     *   formes qui en ait un, parce qu'on n'épuise pas une source « deux fois »
     *   (`ActivationCosts` `#lxp-nest-pas-un-cout-de-soi`) ;
     * - **le Rune Pool n'a rien payé** — l'XP ne passe pas par la 357.1, donc l'Energy et le Power
     *   du siège sont ceux d'avant.
     */
    public function test_an_activation_spends_the_controllers_xp_and_says_so(): void
    {
        [$client, $sessionId] = $this->xpGame();
        $client->loginUser($this->users[0]);

        $before = $this->projection($client, $sessionId)['seats'][0];
        self::assertSame(3, $before['xp'], 'rule 730.1 : le montage a marqué 3 XP');

        $this->act($client, $sessionId, sprintf(
            'activate:p0:%s:0:%d',
            self::SPENDS_XP,
            self::SPENDS_XP_ABILITY,
        ));

        $after = $this->projection($client, $sessionId)['seats'][0];
        self::assertSame(1, $after['xp'], 'rule 730.2 : 3 - 2');

        $decisions = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($decisions instanceof SessionDecisionRepository);

        $rows = $decisions->findBy(['session' => $sessionId], ['sequence' => 'ASC']);
        $last = end($rows);

        self::assertNotFalse($last);
        self::assertSame(['xp:2'], $last->getDetail()['paidWith'], 'rule 357.2, en identifiants');
    }

    /**
     * **La contrepartie : un solde trop court et la capacité n'est PAS OFFERTE.**
     *
     * C'est la stance de `exhaust` mot pour mot (`RiftboundActivations` `#completable`) — une
     * capacité impayable n'est pas offerte, plutôt que déclarée puis refusée — et le refus rendu
     * est celui de l'offre (`action_not_offered`) et non celui du coût. Le `422` de la 730.2 vit
     * dans `PlayCard` pour qui contournerait la liste, et n'est atteignable par aucun client.
     */
    public function test_an_activation_whose_xp_is_short_is_not_offered(): void
    {
        [$client, $sessionId] = $this->xpGame(marked: 1);
        $client->loginUser($this->users[0]);

        $projection = $this->projection($client, $sessionId);
        $response = $this->post($client, $sessionId, [
            'seq' => $projection['sequence'] ?? 0,
            'actionId' => sprintf('activate:p0:%s:0:%d', self::SPENDS_XP, self::SPENDS_XP_ABILITY),
        ]);

        self::assertSame(1, $projection['seats'][0]['xp']);
        self::assertSame(422, $response['status'], 'rule 730.2 : 1 XP ne paie pas 2');
        self::assertSame('action_not_offered', $response['body']['error']['code']);
    }

    /**
     * **429.1.a.1 — « *Kill this* » : la source meurt en payant, et sa capacité résout quand même.**
     *
     * `Poro Snax` (sfd-046-221) écrit « *[1][Calm], Exhaust, Kill this: Draw 1* ». C'est le seul
     * geste de ce moteur où l'objet qui agit n'existe plus quand son effet s'exécute, et la 407.5
     * le permet sans réserve : l'item est sur la Chain, sa source n'a plus à être là.
     */
    public function test_a_kill_cost_kills_the_source_and_the_ability_still_resolves(): void
    {
        [$client, $sessionId] = $this->exhaustGame(self::KILLS_ITSELF);
        $client->loginUser($this->users[0]);

        $handBefore = count($this->projection($client, $sessionId)['seats'][0]['hand']);

        $this->act($client, $sessionId, sprintf(
            'activate:p0:%s:0:%d',
            self::KILLS_ITSELF,
            self::KILLS_ITSELF_ABILITY,
        ));
        $this->payWithOneRune($client, $sessionId);

        $projection = $this->projection($client, $sessionId);
        self::assertNull($this->cardOnBase($projection, self::KILLS_ITSELF), 'rule 429.2 : elle a quitté la Base');
        self::assertSame(1, $projection['seats'][0]['trashCount'], 'rule 429.2 : au Trash');

        $this->act($client, $sessionId, 'chain:pass_priority');
        $this->advanceUntilSettled($client, $sessionId);

        self::assertSame(
            $handBefore + 1,
            count($this->projection($client, $sessionId)['seats'][0]['hand']),
            'rule 407.5 : « Draw 1 » s’exécute, source morte ou non',
        );
    }

    /**
     * **107.4 / 380 — un Champion LEGEND active depuis sa zone**, et c'est la troisième zone du
     * Board.
     *
     * <a id="la-legende-active"></a>
     * `Bounty Hunter` (ogn-267-298) est une **Legend**, et c'est ce que la mesure de la tranche 2 a
     * appris : sur les huit cartes qu'`exhaust:self` ouvre, **deux sont des Legends et deux des
     * Gear**, donc *aucune* n'arrive par une main. Un Legend est posé par le montage (104) et ne
     * quitte jamais sa zone (107.4.d) — donc si l'offre ne regardait pas la Legend Zone, sa capacité
     * serait écrite et **inatteignable pour toujours**, ce qu'aucun test de main n'aurait vu.
     *
     * Les autres tests de ce fichier posent leur source à la **Base**, ce qui est le cas ordinaire ;
     * celui-ci est le seul à la poser là où la règle la met vraiment.
     */
    public function test_a_champion_legend_activates_from_its_own_zone(): void
    {
        [$client, $sessionId] = $this->game(static function (Boardgame $board): void {
            // 107.4.a — la zone du Champion Legend, et la 107.4.c en fait un Game Object.
            $board->player(0)->legendZone->add(new CardInstance(
                sprintf('p0:%s:0', self::EXHAUST_SOURCE),
                self::EXHAUST_SOURCE,
                0,
                0,
                ZoneId::LegendZone,
            ));
            $board->player(0)->base->add(new CardInstance('p0:target:0', 'ogn-175-298', 0, 0, ZoneId::Base));
        }, [self::EXHAUST_SOURCE, 'ogn-175-298']);

        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, sprintf('activate:p0:%s:0:0', self::EXHAUST_SOURCE));
        $this->answerTheTarget($client, $sessionId);

        $projection = $this->projection($client, $sessionId);

        self::assertSame(AwaitingKind::Reaction->value, $projection['awaiting']['kind'], 'rule 407.4');
        self::assertSame(
            'legend_zone:0',
            $projection['chain']['items'][0]['source']['location'],
            'rule 107.4.d : elle n’a pas quitté sa zone',
        );
    }

    /** L'identifiant `activate:` que l'offre porte, lu depuis le refus qu'un identifiant faux rend. */
    private function offeredActivation(KernelBrowser $client, int $sessionId): string
    {
        return sprintf('activate:p0:%s:0:%d', self::SOURCE, self::ABILITY);
    }

    /**
     * 445.2.c — taper jusqu'à ce que le pool couvre le coût, puis le paiement s'achève tout seul.
     */
    private function payTheActivation(KernelBrowser $client, int $sessionId): void
    {
        // 1 Energy (164.2.a) et 1 Power Mind (164.2.b) : une rune épuisée, une rune recyclée.
        $this->act($client, $sessionId, sprintf('add:exhaust:p0:%s:0', self::RUNE));
        $this->act($client, $sessionId, sprintf('add:recycle:p0:%s:1', self::RUNE));
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>|null
     */
    private function cardOnBase(array $projection, string $cardId): ?array
    {
        foreach ([...$projection['seats'][0]['runes'] ?? [], ...$projection['seats'][0]['permanents'] ?? []] as $card) {
            if ($card['cardId'] === $cardId) {
                return $card;
            }
        }

        return null;
    }

    private function advanceUntilSettled(KernelBrowser $client, int $sessionId): void
    {
        for ($i = 0; $i < 20; $i++) {
            $projection = $this->projection($client, $sessionId);
            if (($projection['advance'] ?? false) !== true) {
                return;
            }

            $client->request(
                'POST',
                sprintf('/api/sessions/%d/advance', $sessionId),
                server: ['CONTENT_TYPE' => 'application/json'],
                content: (string) json_encode(['seq' => $projection['sequence'] ?? 0], \JSON_THROW_ON_ERROR),
            );

            if ($client->getResponse()->getStatusCode() !== 200) {
                self::fail(sprintf('advance a refusé : %s', (string) $client->getResponse()->getContent()));
            }
        }

        self::fail(sprintf(
            'la partie ne se stabilise pas — attente %s, chain %d',
            json_encode($this->projection($client, $sessionId)['awaiting']),
            count($this->projection($client, $sessionId)['chain']['items']),
        ));
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $projection = $this->projection($client, $sessionId);
        $response = $this->post($client, $sessionId, [
            'seq' => $projection['sequence'] ?? 0,
            'actionId' => $actionId,
        ]);

        self::assertSame(200, $response['status'], sprintf('"%s" a été refusée : %s', $actionId, json_encode($response['body'])));
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array{status: int, body: array<string, mixed>}
     */
    private function post(KernelBrowser $client, int $sessionId, array $payload): array
    {
        $client->request(
            'POST',
            sprintf('/api/sessions/%d/action', $sessionId),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: (string) json_encode($payload, \JSON_THROW_ON_ERROR),
        );

        /** @var array<string, mixed> $body */
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return ['status' => $client->getResponse()->getStatusCode(), 'body' => $body];
    }

    /** @return array<string, mixed> */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));

        /** @var array<string, mixed> $body */
        $body = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        /** @var array<string, mixed> $projection */
        $projection = $body['data']['projection'];
        $projection['sequence'] = $body['data']['sequence'] ?? 0;

        return $projection;
    }

    /**
     * Un plateau qui porte une source **du corpus** et une unité à viser — voir `#une-vraie-carte`.
     *
     * @return array{KernelBrowser, int}
     */
    private function exhaustGame(string $source = self::EXHAUST_SOURCE): array
    {
        return $this->game(static function (Boardgame $board) use ($source): void {
            $board->player(0)->base->add(new CardInstance(
                sprintf('p0:%s:0', $source),
                $source,
                0,
                0,
                ZoneId::Base,
            ));

            // 355.9 — une cible à viser : les trois capacités concernées demandent « *a unit* ».
            $board->player(0)->base->add(new CardInstance('p0:target:0', 'ogn-175-298', 0, 0, ZoneId::Base));

            // 163.2 — `Poro Snax` demande 1 Power **Calm**, que les runes Mind du plateau nu ne
            // produisent pas. Deux runes suffisent aux trois capacités de ce fichier.
            for ($i = 0; $i < 2; $i++) {
                $board->player(0)->base->add(new CardInstance(
                    sprintf('p0:%s:%d', self::CALM_RUNE, $i),
                    self::CALM_RUNE,
                    0,
                    0,
                    ZoneId::Base,
                ));
            }
        }, [$source, self::CALM_RUNE, 'ogn-175-298']);
    }

    /**
     * **403.2 / 355.8 — désigner la première candidate**, quand la capacité en offre plus d'une.
     *
     * Le front compose `target:{stepIndex}:{instance}` depuis `awaiting.detail` (tranche 7a de la
     * task-19), et ce helper fait la même chose : c'est ce que la moitié humaine du geste envoie.
     */
    private function answerTheTarget(KernelBrowser $client, int $sessionId): void
    {
        $awaiting = $this->projection($client, $sessionId)['awaiting'];

        if ($awaiting['kind'] !== AwaitingKind::Target->value) {
            return;
        }

        $this->act($client, $sessionId, sprintf(
            'target:%d:%s',
            $awaiting['detail']['stepIndex'],
            $awaiting['detail']['candidates'][0]['instanceId'],
        ));
    }

    /**
     * **445.2.c / 164.2 — deux runes Calm pour 1 Energy et 1 Power Calm.**
     *
     * Une rune épuisée rend 1 Energy (164.2.a), une rune recyclée rend 1 Power de son domaine
     * (164.2.b) : `Poro Snax` demande les deux, donc deux gestes. Le paiement s'achève de lui-même
     * au second, `RiftboundPaymentAction::tap()` relisant le plateau après chacun.
     */
    private function payWithOneRune(KernelBrowser $client, int $sessionId): void
    {
        $this->act($client, $sessionId, sprintf('add:exhaust:p0:%s:0', self::CALM_RUNE));
        $this->act($client, $sessionId, sprintf('add:recycle:p0:%s:1', self::CALM_RUNE));
    }

    /**
     * @param (callable(Boardgame): void)|null $extra ce qu'un test ajoute au plateau nu
     * @param list<string>                     $alsoNeeded les cartes du corpus qu'il exige en plus
     *
     * @return array{KernelBrowser, int}
     */
    private function game(?callable $extra = null, array $alsoNeeded = []): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager, $alsoNeeded);

        $this->users = [];
        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('activate-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('activate-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->users[] = $user;
        }

        $board = $this->board();

        if ($extra !== null) {
            $extra($board);
        }

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Human)
                    ->setUser($this->users[$position]),
            );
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

        return [$client, (int) $session->getId()];
    }

    /** Le plateau monté à la main — voir `#plateau-monte` pour pourquoi il n'est pas joué. */
    /**
     * Un plateau où le siège 0 porte `Crowd Favorite` et l'XP qu'elle demande (`#lxp-se-depense`).
     *
     * `$marked` est le seul réglage, et c'est ce qui rend les deux tests jumeaux : la MÊME carte,
     * le MÊME plateau, un solde de part et d'autre du coût.
     *
     * @return array{KernelBrowser, int}
     */
    private function xpGame(int $marked = 3): array
    {
        return $this->game(function (Boardgame $board) use ($marked): void {
            $board->player(0)->base->add($this->instance(0, self::SPENDS_XP, ZoneId::Base));

            // 730.1 — l'XP est marqué sur le JOUEUR (729.1) : aucun objet ne le porte, donc le
            // montage l'écrit là et nulle part ailleurs.
            $board->player(0)->addXp($marked);
        }, [self::SPENDS_XP]);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-activate-http', 'Seat zero', 'Seat one', rngSeed: 909);

        // 380 / 377.2.b — la source est sur le Board, à un Battlefield : « *Use my abilities only
        // while I'm at a battlefield* » (task-167). C'est ce que le montage simule.
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'ogn-278-298', 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'ogn-278-298', 1, 1, ZoneId::Battlefield)),
        ]);
        $board->battlefieldAt(0)->units->add($this->instance(0, self::SOURCE, ZoneId::Battlefield));

        // Assez de runes Mind pour payer 1 Energy + 1 Power Mind, et une de plus pour que la
        // reprise ait quelque chose à rendre.
        for ($i = 0; $i < 4; $i++) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $i));
        }

        // Une carte au deck : « Draw 1 » doit avoir de quoi piocher (414.2.a).
        for ($i = 0; $i < 3; $i++) {
            $board->player(0)->mainDeck->add($this->instance(0, self::RUNE, ZoneId::MainDeck, 10 + $i));
        }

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

    /** @param list<string> $alsoNeeded */
    private function skipWithoutCorpus(EntityManagerInterface $entityManager, array $alsoNeeded = []): void
    {
        $wanted = array_values(array_unique([self::SOURCE, self::RUNE, ...$alsoNeeded]));
        $found = $entityManager->getRepository(CardRiftbound::class)->findBy(['originId' => $wanted]);

        if (count($found) !== count($wanted)) {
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
