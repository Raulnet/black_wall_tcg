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
use App\Plugin\Riftbound\Game\Decision\Target\FirstLegalTargetPolicy;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\Repository\SessionDecisionRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Choisir une cible, de bout en bout, sur le chemin HTTP** (355.8) — la Decision Request que la
 * task-16 a ouverte, et la première de ce chantier qui change l'**issue** d'une partie.
 *
 * <a id="ou-dans-l-ordre"></a>
 * ## Quatre pas, et le premier est nouveau
 *
 * ```
 * 354. 1. Move the card from its current zone to the Chain.
 * 355. 2. Make relevant choices.          ← le pas que ce test ajoute
 * 356. 3. Determine Total Cost.
 * 357. 4. Pay the card's costs.
 * 359. 6. Finish finalizing…
 * ```
 *
 * | Pas | Ce qui se passe | Qui agit |
 * |---|---|---|
 * | 1 | la carte quitte la main, l'item est **Pending**, l'état est Closed (354.1) | le joueur |
 * | 2 | il désigne la cible (355.5), le sort se paie et devient **Finalized** | le joueur |
 * | 3 | chaque siège passe Priority (338.1.b, 339) | les joueurs |
 * | 4 | le sort exécute et marque les dégâts sur **la** cible | le moteur (340, 359.3.d) |
 *
 * **L'ordre est celui du règlement et pas une commodité** : la 356.2.a.2 fait du surcoût de
 * `[Deflect]` un coût qui dépend de la cible, donc choisir après avoir payé le rendrait
 * inexprimable pour toujours (`RiftboundTargetChoice` `#ou-dans-l-ordre`).
 *
 * <a id="corpus"></a>
 * **Les cartes sont celles du corpus, et c'est la moitié du test.** `Final Spark` (ogs-022-024)
 * coûte 8 Energy, porte `[Action]` et son texte est « Deal 8 to a unit » — une clause **sans
 * restriction de zone**, donc la 355.9.a.1 en fait « une unité sur le Board », Bases comprises. Les
 * cibles sont deux `Mountain Drake` (10 Might), qui **survivent** aux 8 dégâts : la 323.4 les
 * emporterait sinon, et le test mesurerait un Kill au lieu d'un ciblage.
 *
 * <a id="retrait-total"></a>
 * ## Ce que la sous-tranche 5.5 a changé ici, et le coût qu'elle a accepté
 *
 * ⚖️ tranché par Raulnet le 2026-08-20 : le retrait de `legalActions` est **TOTAL**, attente
 * `target` comprise. C'est le seul genre d'attente dont les identifiants ne vivaient QUE dans ce
 * champ — le rang d'une instruction n'est pas composable sans connaître l'instruction pendante —,
 * donc entre 5.5 et la tranche 7 un humain qui joue un sort à cible tombe dans une attente à
 * laquelle **rien** ne sait plus répondre. Le coût est nommé et accepté ; le rollback la défait, et
 * la tranche 7 servira les candidates par `awaiting.detail`, la forme que le `{energy, power}` de
 * la 5.1.3 a installée.
 *
 * Ce fichier **compose** donc ses `target:{rang}:{instance}` : il connaît son montage, comme un
 * écran connaîtra l'instruction qu'on lui sert. Ce qui restait à vérifier du CONTENU de l'offre est
 * descendu dans `RiftboundPlayCardActionTest` `#cibles-descendues`, et le chemin CPU est indemne —
 * `FirstLegalTargetPolicy` lit le moteur et pas la projection.
 */
final class GameSessionTargetTest extends WebTestCase
{
    /** `Final Spark` — 8 Energy, `[Action]`, « Deal 8 to a unit ». Voir `#corpus`. */
    private const SPELL = 'ogs-022-024';

    /** `Mountain Drake` — 10 Might, aucun texte : elle encaisse 8 sans mourir. */
    private const TARGET_UNIT = 'ogn-142-298';

    /** `Vengeance` — 4 Energy + 2 Power Order, « Kill a unit » (429.1.a.1). */
    private const KILL_SPELL = 'ogn-229-298';

    /** `Watchful Sentry` — 1 Might, « [Deathknell] — Draw 1 » (808). La victime qui repond. */
    private const DEATHKNELL_UNIT = 'ogn-096-298';

    /** Une rune Order : `Vengeance` demande 2 Power de ce domaine (164.2.b). */
    private const ORDER_RUNE = 'ogn-214-298';

    /** 163.2.a — le domaine dont `Vengeance` demande ses deux Power. */
    private const ORDER_DOMAIN = 'order';

    /** `Allay, Eager Admirer` — `[Deflect]` (809), le mot-clef qui taxe le fait d'être choisi. */
    private const DEFLECT_UNIT = 'unl-041-219';

    /** Une rune Mind : `Final Spark` est un coût en Energy pure, que n'importe quelle rune paie. */
    private const RUNE = 'ogn-089-298';

    /** @var list<User> */
    private array $users = [];

    /**
     * **355.8 / 355.5 — le chemin humain complet.**
     *
     * Deux unités sur le plateau, donc un vrai choix ; la cible est désignée, puis la fenêtre de
     * Reactions s'ouvre comme pour n'importe quel sort, puis la résolution marque les dégâts sur
     * **celle qui a été choisie et sur aucune autre**. Cette dernière assertion est le cœur du
     * test : sans elle, un moteur qui viserait toujours la première passerait.
     */
    public function test_a_seat_chooses_a_target_then_the_spell_resolves_on_it(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        // Pas 1 — 354 : la carte quitte la main et l'item reste **Pending**.
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Target->value, $projection['awaiting']['kind'], 'rule 355.8');
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 337.1 : le contrôleur de l’item');
        self::assertSame('355.8', $projection['awaiting']['rule']);
        self::assertTrue($projection['state']['closed'], 'rule 354.1 : poser l’item ferme l’état');

        // 355.9 — « les deux unités du plateau, et rien d'autre » se lisait ici sur
        // `legalActions` ; le ⚖️ de la sous-tranche 5.5 a retiré le champ **y compris sous cette
        // attente** (`#retrait-total`), et l'assertion est descendue dans
        // `RiftboundPlayCardActionTest` `#cibles-descendues`, où l'énumération existe encore.
        self::assertArrayNotHasKey('legalActions', $projection, 'sous-tranche 5.5 : le retrait est total');

        // Pas 2 — 355.5 : le siège désigne la SECONDE, celle qu'un moteur qui prendrait la tête de
        // liste ne choisirait pas. **L'identifiant est COMPOSÉ depuis ce que l'attente sert**
        // (`#compose-depuis-le-detail`) : c'est le geste que la tranche 7a a rendu au chemin humain,
        // et le test l'emprunte plutôt que d'écrire une chaîne que rien n'aurait produite.
        $this->act($client, $sessionId, $this->targetActionId($projection, 'p1:' . self::TARGET_UNIT . ':1'));

        $projection = $this->projection($client, $sessionId);
        self::assertSame(
            AwaitingKind::Reaction->value,
            $projection['awaiting']['kind'],
            'rule 359.3.c : le choix fait, le sort est payé et Finalized dans le même pas',
        );
        self::assertCount(1, $projection['chain']['items'], 'rule 359.3 : le sort LINGERS');

        // Pas 3 — 338.1.b puis 339.2.
        $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);
        $client->loginUser($this->users[1]);
        $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);

        // Pas 4 — 340 / 359.3.d : les dégâts sont marqués.
        $step = $this->advance($client, $sessionId);
        self::assertSame('359.3.d', $step['rule']);
        self::assertSame(['deal_damage'], $step['detail']['steps']);
        self::assertSame(
            [0 => 'p1:' . self::TARGET_UNIT . ':1'],
            $step['detail']['targets'],
            'rule 355.15 : la cible figée à l’étape 2 est celle qui résout',
        );

        // 418.1.b — et c'est bien CELLE-LÀ qui les porte.
        self::assertSame(
            ['p1:' . self::TARGET_UNIT . ':0' => 0, 'p1:' . self::TARGET_UNIT . ':1' => 8],
            $this->damageOnSeatOneBase($client, $sessionId),
            'rule 418.1.b : « mark the specified amount of Damage on the Unit », et sur elle seule',
        );
    }

    /**
     * <a id="detail-verrouille"></a>
     * **355.8 — l'attente `target` sert la QUESTION, et exactement ces clefs-là** (tranche 7a de la
     * task-19, ⚖️ n°1 tranché par Raulnet le 2026-08-21).
     *
     * C'est le pendant du test qui verrouille `{energy, power}` sous l'attente `pay` (5.1.3), et il
     * verrouille la même chose dans les **deux** sens :
     *
     * - **ce qui est là** — `stepIndex` (à quelle instruction on répond), `source` (quelle carte
     *   demande) et `candidates` (parmi quels objets on choisit), chacune avec ses clefs exactes ;
     * - **ce qui n'est PAS là** — aucune clef `id` dans une candidate. C'est la moitié qui compte :
     *   servir l'identifiant d'action remettrait la liste globale que la 5.5 a retirée, sous un
     *   autre nom et pour un seul genre d'attente. Le navigateur COMPOSE, ici comme partout ailleurs
     *   dans ce dossier (`RiftboundSessionProjection` `#detail-de-cible`).
     *
     * **Deux candidates au moins**, et l'écran peut compter dessus : la 355.10.d.2 fait poser une
     * cible unique sans insérer de pas — le test voisin le montre — et la 355.8 rend la carte
     * injouable quand il n'y en a aucune.
     */
    public function test_the_target_awaiting_serves_the_question_and_nothing_that_answers_it(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $awaiting = $this->projection($client, $sessionId)['awaiting'];
        self::assertSame(AwaitingKind::Target->value, $awaiting['kind']);

        $detail = $awaiting['detail'];
        self::assertSame(['stepIndex', 'source', 'candidates'], array_keys($detail), 'les trois clefs, et pas une de plus');
        self::assertSame(0, $detail['stepIndex'], 'rule 359.3.d : le rang de l’instruction, dans l’ordre du texte');

        // La source est la carte de l'item Pending, DÉCRITE — trois clefs, parce que l'écran la
        // nomme et ne la redessine pas (`projection.chain` la sert déjà en entier).
        self::assertSame(
            ['instanceId' => 'p0:' . self::SPELL . ':0', 'cardId' => self::SPELL, 'name' => 'Final Spark'],
            $detail['source'],
            'rule 328 : le carton qui demande attend sur la Chain, face visible',
        );

        self::assertGreaterThanOrEqual(2, \count($detail['candidates']), 'rule 355.10.d.2 : sinon rien n’est demandé');
        foreach ($detail['candidates'] as $candidate) {
            self::assertSame(['instanceId', 'cardId', 'name', 'location'], array_keys($candidate));
            self::assertArrayNotHasKey('id', $candidate, '⚖️ n°1 : le front compose, le serveur décrit');
        }

        // 355.9 — les deux unités du Board, et rien d'autre : ni le sort lui-même, ni une rune.
        self::assertSame(
            ['p1:' . self::TARGET_UNIT . ':0', 'p1:' . self::TARGET_UNIT . ':1'],
            array_column($detail['candidates'], 'instanceId'),
        );
        self::assertSame('base:1', $detail['candidates'][0]['location'], 'rule 355.10.b : la Location se voit');
    }

    /**
     * **355.10.d.2 — une seule cible légale n'est pas une décision.**
     *
     * ```
     * 355.10.d.2. This exception does not apply to objects that are the only valid choice at the
     *             moment a spell or ability is placed on the chain […]
     * ```
     *
     * La cible **reste** une cible — elle est choisie et consignée — mais personne n'est interrogé :
     * le pas va directement à la fenêtre de Reactions. C'est l'arbitrage que la 445 applique déjà à
     * un paiement à solution unique (`PlayCard` `#un-pas`), et ne pas le tenir ici ferait payer un
     * aller-retour au joueur pour une question à une seule réponse.
     */
    public function test_a_single_legal_target_is_chosen_without_asking(): void
    {
        [$client, $sessionId] = $this->game(targets: 1);
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $projection = $this->projection($client, $sessionId);
        self::assertSame(
            AwaitingKind::Reaction->value,
            $projection['awaiting']['kind'],
            'rule 355.10.d.2 : la cible est posée sans qu’un pas s’insère',
        );

        $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);
        $client->loginUser($this->users[1]);
        $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);

        $step = $this->advance($client, $sessionId);
        self::assertSame(
            [0 => 'p1:' . self::TARGET_UNIT . ':0'],
            $step['detail']['targets'],
            'elle a bien été choisie, simplement pas demandée',
        );
    }

    /**
     * **355.8 — sans cible légale, la carte n'est pas offerte du tout.**
     *
     * « *In order to put a spell or ability on the chain, valid choices **must** be made for all
     * targets.* » Le refus est pris **en amont** plutôt qu'à mi-parcours, parce que la 358.5 dit
     * « défaire » et que ce moteur préfère ne pas faire (`PlayCard` `#avant`).
     *
     * **Les deux moitiés sont vérifiées** : la carte n'est pas offerte — et depuis la sous-tranche
     * 5.5 elle **dit pourquoi**, ce qu'une absence dans une liste ne pouvait pas faire —, et la
     * jouer quand même est refusé en citant la 355.8, pas le coût, qui est parfaitement payé.
     *
     * La couche vaut `no_legal_choice` et c'est la moitié utile du verdict : elle dit que la carte
     * se rouvrira **dès qu'une unité arrivera**, là où `not_executable` enverrait y renoncer pour
     * toute la partie.
     */
    public function test_a_spell_with_no_legal_target_is_neither_offered_nor_playable(): void
    {
        [$client, $sessionId] = $this->game(targets: 0);
        $client->loginUser($this->users[0]);

        $projection = $this->projection($client, $sessionId);
        $verdict = $this->verdictOn($projection, 'p0:' . self::SPELL . ':0');
        self::assertNotNull($verdict, 'rule 355.8 : rien à viser, donc rien à offrir');
        self::assertSame('no_legal_choice', $verdict['layer'], 'rule 355.8 : ça se rouvrira, et par le plateau');

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $projection['seq'],
            'actionId' => 'play:p0:' . self::SPELL . ':0',
        ]);

        self::assertResponseStatusCodeSame(422);
        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(RefusalCode::ActionNotOffered->value, $body['error']['code']);
    }

    /**
     * **809 / 356.2.a.2 — une unité adverse à `[Deflect]` est OFFERTE, et elle coûte un Power de
     * plus.**
     *
     * ```
     * 356.2.a.2. The cost imposed by the Deflect keyword is a Mandatory Additional Cost.
     * 809.1.c.   "Spells and abilities an opponent controls that target [me] cost an amount of
     *            Power equal to [Deflect Value] more to play as an additional cost for each time
     *            they choose [me]."
     * 809.1.c.1. The Power used to pay this cost may always be of any Domain.
     * ```
     *
     * <a id="elle-etait-ecartee"></a>
     * ## Ce test disait l'INVERSE jusqu'au 2026-08-29, et c'est ce que la tranche livre
     *
     * Il s'appelait `test_an_enemy_unit_with_deflect_is_not_offered_as_a_target` et vérifiait que la
     * Deflect **n'était pas** une cible : ce moteur ne savait pas augmenter un Total Cost, donc il
     * offrait *moins* que la règle plutôt que de jouer une carte au mauvais prix
     * (`RiftboundTargetView` `#deflect`). Le prix se calcule, donc l'aveu tombe — et le test **change
     * de sens** plutôt que de disparaître, ce qui est la seule façon de mesurer qu'il a bien changé.
     *
     * <a id="le-cycle-entier"></a>
     * ## Il tient le cycle ENTIER, parce que c'est là que le surcoût peut mentir
     *
     * Choisir (355.5), voir le reste dû (445), payer (357), résoudre (359.3.d). Chaque pas est un
     * endroit où le surcoût pourrait disparaître en silence : une offre qui ne le compte pas, un
     * `detail` qui ne le dit pas, un paiement qui ne le retire pas. Le montage y est fait pour —
     * `Final Spark` coûte 8 Energy, les huit runes sont **déjà tapées** pour l'Energy, donc le pool
     * couvre l'imprimé et ne porte **aucun** Power. Le seul Power de la partie sera celui que le
     * joueur recycle pour la 809, et il est **Mind** là où le sort n'a aucun domaine : c'est la
     * 809.1.c.1 vérifiée par la couleur et pas seulement par le compte.
     */
    public function test_an_enemy_unit_with_deflect_is_offered_and_costs_one_power_more(): void
    {
        [$client, $sessionId] = $this->game(targets: 1, deflect: true);
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        // 355.8 — DEUX candidates : la Drake, et la Deflect que ce moteur écartait hier.
        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Target->value, $projection['awaiting']['kind']);
        self::assertSame(
            ['p1:' . self::TARGET_UNIT . ':0', 'p1:' . self::DEFLECT_UNIT . ':0'],
            array_map(
                static fn (array $candidate): string => (string) $candidate['instanceId'],
                $projection['awaiting']['detail']['candidates'],
            ),
            'rule 809.1.c : la cible est plus chère, pas interdite',
        );

        $this->act($client, $sessionId, 'target:0:p1:' . self::DEFLECT_UNIT . ':0');

        // 445 / 809.1.c.1 — le reste dû, et la QUATRIÈME clef : un Power sans domaine.
        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Pay->value, $projection['awaiting']['kind']);
        self::assertSame(
            ['energy' => 0, 'power' => [], 'anyPower' => 1],
            $projection['awaiting']['detail'],
            'rule 809.1.c.1 : le surcoût ne nomme AUCUN domaine, donc il ne peut pas vivre dans `power`',
        );

        // 445.2.c / 164.2.b — le joueur recycle une rune, et n'importe quelle couleur paie.
        $this->act($client, $sessionId, 'add:recycle:p0:' . self::RUNE . ':0');

        $projection = $this->projection($client, $sessionId);
        self::assertSame(
            AwaitingKind::Reaction->value,
            $projection['awaiting']['kind'],
            'rule 359.3.c : le surcoût est payé, donc le sort est finalisé et la fenêtre s\'ouvre',
        );

        $step = $this->resolveTheSpell($client, $sessionId);

        self::assertSame(
            [0 => 'p1:' . self::DEFLECT_UNIT . ':0'],
            $step['detail']['targets'],
            'rule 359.3.d : c\'est bien la Deflect qui a été visée, et elle a été payée',
        );
    }

    /**
     * **⚖️ n°2 (option A) — une cible que le pool ne peut PAS payer n'est pas offerte.**
     *
     * <a id="loffre-est-vraie"></a>
     * L'autre issue — l'offrir et refuser ensuite — donnerait un `422` là où l'offre aurait dû se
     * taire, et laisserait un joueur reprendre (445.2.a) une carte qu'on l'a laissé poser. C'est
     * `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource` appliqué à un **ciblage** : une offre doit
     * être vraie, donc elle pose la même question que le paiement (`DeflectBudget` `#pourquoi`).
     *
     * <a id="pourquoi-une-base-vide"></a>
     * **Le montage est une Base VIDE et de l'Energy flottante**, et c'est le seul plateau où un
     * Power soit hors d'atteinte : une rune posée en offre toujours un (164.2.b), et
     * `PaymentSource` `#deux-par-rune` dit qu'une rune **déjà épuisée** se recycle encore. L'état
     * est réel et non fabriqué — c'est celui d'un siège qui a recyclé toutes ses runes plus tôt
     * dans le tour et dont l'Energy flotte encore, la 316.3 ne la vidant qu'à l'entrée en Main
     * Phase.
     *
     * **La Drake reste visée au même instant**, et c'est la moitié qui rend le test lisible :
     * l'écart vient du surcoût et non d'un balayage qui aurait raté une zone. Elle reste d'ailleurs
     * la SEULE candidate, donc la 355.10.d.2 la choisit sans demander — la carte va jusqu'au bout
     * dans le pas qui la joue, ce qu'une attente `target` aurait interdit.
     */
    public function test_a_deflect_target_the_pool_cannot_pay_is_not_offered(): void
    {
        [$client, $sessionId] = $this->game(targets: 1, deflect: true, withoutRunes: true);
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $projection = $this->projection($client, $sessionId);

        self::assertSame(
            AwaitingKind::Reaction->value,
            $projection['awaiting']['kind'],
            'rule 358.2 : la Deflect n\'est pas une candidate, donc il n\'y avait rien à demander',
        );

        $step = $this->resolveTheSpell($client, $sessionId);

        self::assertSame(
            [0 => 'p1:' . self::TARGET_UNIT . ':0'],
            $step['detail']['targets'],
            'rule 355.10.d.2 : une seule candidate reste, et c\'est celle qu\'on peut payer',
        );
    }

    /**
     * **Le contrat des deux moitiés — un siège CPU répond, et il se nomme.**
     *
     * `first_legal_target` est un **aveu** et pas une stratégie
     * (`FirstLegalTargetPolicy` `#aveu`) : elle prend la tête d'une liste dont l'ordre est celui du
     * plateau. Ce que le test vérifie n'est donc pas qu'elle choisit *bien*, mais qu'elle choisit,
     * qu'elle se nomme, et que le journal porte **ce qu'elle a écarté** — sans quoi rien ne
     * distinguerait « il avait deux unités devant lui » de « il n'avait pas le choix ».
     */
    public function test_a_cpu_seat_answers_the_target_request_and_names_itself(): void
    {
        [$client, $sessionId] = $this->game(cpuSeatZero: true);
        // Faire avancer une partie demande un compte : c'est le siège humain d'en face qui rythme.
        $client->loginUser($this->users[1]);

        // Le siège 0 est une machine : elle joue le sort, puis choisit sa cible, en deux pas.
        // Le siège 0 est une machine : `advance()` fait UN pas par appel, et la partie en compte
        // plusieurs avant celui qui nous intéresse (les tâches du tour, puis le jeu de la carte).
        // On avance donc jusqu'au choix de cible, et on affirme qu'il ARRIVE — un moteur qui
        // sauterait l'étape 2 ferait tourner cette boucle jusqu'à sa borne.
        $chosen = null;
        for ($step = 0; $step < 12 && $chosen === null; $step++) {
            $advanced = $this->advance($client, $sessionId);
            if ($advanced['rule'] === '355.8') {
                $chosen = $advanced;
            }
        }

        self::assertNotNull($chosen, 'rule 355.8 : la machine doit passer par le choix de cible');
        self::assertSame(FirstLegalTargetPolicy::NAME, $chosen['decidedBy']);
        self::assertSame(
            'target:0:p1:' . self::TARGET_UNIT . ':0',
            $chosen['actionId'],
            'la PREMIÈRE de la liste, ce que le nom avoue',
        );

        $decisions = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($decisions instanceof SessionDecisionRepository);

        $rows = array_values(array_filter(
            $decisions->findBy(['session' => $sessionId], ['id' => 'ASC']),
            static fn (object $row): bool => $row->getKind() === AwaitingKind::Target->value,
        ));

        self::assertCount(1, $rows, 'un choix de cible, une ligne de journal');
        self::assertSame(FirstLegalTargetPolicy::NAME, $rows[0]->getDecidedBy());
        self::assertCount(2, $rows[0]->getAlternatives(), 'les deux cibles offertes, dont celle déclinée');
    }

    /**
     * **429.1.a.1.b / 808 — un Kill actif fait partir un Deathknell**, et c'est le critère que la
     * task-05 avait nommé sans pouvoir l'éprouver.
     *
     * <a id="cascade"></a>
     * ## Ce que la task-05 ne pouvait pas écrire, et pourquoi
     *
     * Le Kill **passif** (323.4) annonçait déjà les morts, mais rien n'en provoquait : aucun effet
     * n'infligeait de dégâts en partie réelle tant que la 355.8 n'avait pas de producteur. Le seul
     * Deathknell exécutable du corpus (`Watchful Sentry`) ne pouvait donc mourir que d'un état
     * monté à la main.
     *
     * `Vengeance` change ça : c'est un **texte de carte** qui ordonne le Kill (429.1.a.1), et la
     * chaîne complète devient observable — le sort résout, la 429.1.a.1.b annonce la mort **avant**
     * de déplacer la carte, le détecteur pose la capacité sur la Chain, elle traverse la FEPR, et
     * son contrôleur pioche.
     *
     * **Le siège qui pioche est celui de la VICTIME**, et c'est ce qui rend l'assertion probante :
     * une capacité déclenchée appartient à sa source (383.3), pas à qui l'a provoquée. Un moteur
     * qui ferait piocher le lanceur passerait tous les autres tests de ce fichier.
     *
     * <a id="pas-le-second-cleanup"></a>
     * **Ce que ce test NE montre pas, nommé** : le second ménage du point fixe de la 322, qui
     * demanderait un Deathknell dont l'effet **tue** à son tour. Aucune carte exécutable du corpus
     * n'en porte — les cinq écoutantes piochent, tiennent ou entrent — donc la moitié « en
     * cascade » du critère reste sans producteur. Ce qui la débloquerait est un Deathknell dont
     * l'effet compile *et* cible, c'est-à-dire la 355.5.b (`RiftboundEffectCompiler`
     * `#cible-capacite`).
     */
    public function test_an_active_kill_fires_the_victims_deathknell(): void
    {
        [$client, $sessionId] = $this->game(killSpell: true);
        $client->loginUser($this->users[0]);

        $before = $this->seat($this->projection($client, $sessionId), 1)['handCount'];

        // Une seule unité sur le plateau : la 355.10.d.2 la choisit sans demander (`#une-reponse`).
        $this->act($client, $sessionId, 'play:p0:' . self::KILL_SPELL . ':0');

        $rules = $this->playOutTheChain($client, $sessionId);

        self::assertContains('359.3.d', $rules, 'rule 429.1.a.1 : le sort a résolu et tué');
        self::assertContains('383.3', $rules, 'rule 808 : le Deathknell a résolu à son tour');

        $client->loginUser($this->users[1]);
        $projection = $this->projection($client, $sessionId);

        self::assertSame(1, $this->seat($projection, 1)['trashCount'], 'rule 429.2 : au Trash du propriétaire');
        self::assertSame(
            $before + 1,
            $this->seat($projection, 1)['handCount'],
            'rule 383.3 : c’est la VICTIME qui pioche, pas le lanceur',
        );
    }

    /**
     * Déroule tout ce qui suit le jeu d'un sort jusqu'à ce que la Chain soit vide, et rend les
     * règles traversées.
     *
     * Les deux sièges sont humains, donc chaque passe est un `POST /action` ; les résolutions et
     * les finalisations sont des pas du moteur. La boucle est bornée, et sa borne est une
     * assertion : une Chain qui ne se viderait pas est exactement le défaut qu'on cherche.
     *
     * @return list<string>
     */
    private function playOutTheChain(KernelBrowser $client, int $sessionId): array
    {
        $rules = [];

        for ($guard = 0; $guard < 20; $guard++) {
            $client->loginUser($this->users[0]);
            $projection = $this->projection($client, $sessionId);

            if ($projection['chain']['items'] === []) {
                return $rules;
            }

            $seat = $projection['awaiting']['seat'];
            if ($seat !== null) {
                $client->loginUser($this->users[$seat]);
                // Une Chain qui existe et qu'on attend, c'est la fenêtre de la 359.3.c : la seule
                // réponse d'un siège sans Reaction payable est la passe, et elle se **compose**
                // (338.1.b). La boucle piochait `legalActions[0]` ; la sous-tranche 5.5 a retiré le
                // champ, et un identifiant composé est ce que le front envoie de toute façon.
                $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);

                continue;
            }

            $rules[] = $this->advance($client, $sessionId)['rule'];
        }

        self::fail('La Chain ne s’est pas vidée en 20 pas.');
    }

    /**
     * Les dégâts marqués sur chaque unité de la Base du siège 1, lus dans l'état **brut**.
     *
     * La projection ne décrit pas les dégâts (`RiftboundBaseView`), et c'est le seul endroit de ces
     * tests où le snapshot est lu directement — pour la raison que `.agent/roadmap.md` autorise :
     * on lit `state` quand `projection` ne sait pas encore répondre, et on le note.
     *
     * @return array<string, int>
     */
    private function damageOnSeatOneBase(KernelBrowser $client, int $sessionId): array
    {
        $state = $this->projection($client, $sessionId, raw: true);

        $damage = [];
        foreach ($state['players'][1]['base']['cards'] as $card) {
            if ($card['cardId'] === self::TARGET_UNIT) {
                $damage[$card['instanceId']] = $card['damage'];
            }
        }
        ksort($damage);

        return $damage;
    }

    /**
     * Les deux passes puis la résolution, quand ce n'est pas ce que le test mesure.
     *
     * @return array<string, mixed>
     */
    private function resolveTheSpell(KernelBrowser $client, int $sessionId): array
    {
        $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);
        $client->loginUser($this->users[1]);
        $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);

        return $this->advance($client, $sessionId);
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
     * L'accès qui a remplacé `legalActions` depuis la sous-tranche 5.5 (`#retrait-total`) : « cette
     * carte est-elle offerte ? » se lit sur la carte, avec sa couche et son motif.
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

    /**
     * <a id="compose-depuis-le-detail"></a>
     * `target:{stepIndex}:{instance}` — **composé depuis ce que l'attente sert**, jamais écrit.
     *
     * C'est le geste que la tranche 7a rend au chemin humain, et l'écrire ici en toutes lettres
     * ferait passer le test là où un écran échouerait : il vérifierait la grammaire du moteur
     * (`RiftboundTargetActions::actionId()`) contre elle-même, sans jamais toucher au `detail`
     * qui la rend composable. Le rang vient de `detail.stepIndex` — un rang n'est pas devinable
     * sans connaître l'instruction pendante, ce qui est exactement ce que la 5.5 avait fermé.
     *
     * Il **affirme** au passage que l'instance visée fait bien partie des candidates servies : une
     * cible qu'on composerait hors de la liste est un test qui mesure un `422`, pas un choix.
     *
     * @param array<string, mixed> $projection
     */
    private function targetActionId(array $projection, string $instanceId): string
    {
        $detail = $projection['awaiting']['detail'];

        self::assertContains(
            $instanceId,
            array_column($detail['candidates'], 'instanceId'),
            'rule 355.9 : on ne compose que parmi ce que l’attente a servi',
        );

        return sprintf('target:%d:%s', $detail['stepIndex'], $instanceId);
    }

    private function act(KernelBrowser $client, int $sessionId, string $actionId): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);

        self::assertResponseIsSuccessful($actionId);
    }

    /**
     * @return array<string, mixed>
     */
    private function advance(KernelBrowser $client, int $sessionId): array
    {
        // `seq` comme sur `/action` : le garde de concurrence est du HTTP et vaut pour les deux.
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful();

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertNotNull($body['data']['step'], 'un pas était attendu');

        return $body['data']['step'];
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId, bool $raw = false): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        $body = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        return $raw
            ? $body['data']['state']
            : array_merge($body['data']['projection'], ['seq' => $body['data']['sequence']]);
    }

    /**
     * @return array{0: KernelBrowser, 1: int}
     */
    /**
     * @param int  $targets      combien de `Mountain Drake` la Base du siège 1 porte
     * @param bool $deflect      une unité à `[Deflect]` en plus, que la 809 renchérit
     * @param bool $cpuSeatZero  le siège 0 est tenu par une machine, qui jouera et visera seule
     * @param bool $killSpell    `Vengeance` en main et un `Watchful Sentry` comme unique victime :
     *                           le montage de la cascade Kill → Deathknell (`#cascade`)
     * @param bool $withoutRunes 8 Energy flottante et **aucune rune** à la Base : le seul plateau
     *                           d'où un Power soit hors d'atteinte (`#pourquoi-une-base-vide`)
     *
     * @return array{KernelBrowser, int}
     */
    private function game(
        int $targets = 2,
        bool $deflect = false,
        bool $cpuSeatZero = false,
        bool $killSpell = false,
        bool $withoutRunes = false,
    ): array {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        $this->users = [];
        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('target-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('target-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->users[] = $user;
        }

        $board = $this->board($targets, $deflect, $killSpell, $withoutRunes);

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position);

            // Le siège 1 reste humain dans tous les cas, sans quoi la fenêtre de Reactions se
            // refermerait toute seule et le pas de cible ne serait pas isolable.
            if ($position === 0 && $cpuSeatZero) {
                // `.agent/database.md` — un siège CPU nomme toujours la stratégie qui répondra.
                $seat->setController(SeatController::Cpu)->setBehaviour('deck_plan');
                $session->addSeat($seat);

                continue;
            }

            $seat->setController(SeatController::Human)->setUser($this->users[$position]);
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

        return [$client, (int) $session->getId()];
    }

    private function board(
        int $targets,
        bool $deflect,
        bool $killSpell = false,
        bool $withoutRunes = false,
    ): Boardgame {
        $board = Boardgame::newDuel('m-target-http', 'Seat zero', 'Seat one', rngSeed: 404);

        if ($killSpell) {
            return $this->killBoard($board);
        }

        $board->player(0)->hand->add($this->instance(0, self::SPELL, ZoneId::Hand));

        // 8 Energy, une rune par point (164.2.a). Une seule couleur : les huit sont tapées au
        // montage (`#deja-tape`), donc le Rune Pool couvre et ces tests-ci mesurent la 355.8.
        //
        // **Sauf pour `$withoutRunes`** : l'Energy est posée directement et la Base reste vide, le
        // seul plateau d'où un Power soit hors d'atteinte (`#pourquoi-une-base-vide`). C'est un
        // état de partie et non une fabrication — une rune recyclée quitte le plateau (417.1.b) et
        // l'Energy tapée avant elle flotte jusqu'à la 317.2.d.
        for ($i = 0; $i < ($withoutRunes ? 0 : 8); $i++) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $i));
        }

        // Les cibles, à la Base du siège 1 : « Deal 8 to a unit » ne porte aucune restriction de
        // zone, donc la 355.9.a.1 en fait « une unité sur le Board » — les deux Bases comprises.
        for ($i = 0; $i < $targets; $i++) {
            $board->player(1)->base->add($this->instance(1, self::TARGET_UNIT, ZoneId::Base, $i));
        }

        if ($deflect) {
            $board->player(1)->base->add($this->instance(1, self::DEFLECT_UNIT, ZoneId::Base));
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $this->tapEverything($board, 0);

        if ($withoutRunes) {
            // 164.2.a — les huit points d'Energy que les runes auraient donnés, sans les runes.
            // Posé APRÈS `openMainPhase()`, que la 316.3 fait vider le pool.
            $board->player(0)->setEnergy(8);
        }

        return $board;
    }

    /**
     * Le montage de la cascade (`#cascade`) : `Vengeance` en main, un `Watchful Sentry` en face, et
     * de quoi piocher — sans cartes au Main Deck, « Draw 1 » ferait un Burn Out (414.4) et le test
     * mesurerait autre chose que ce qu'il annonce.
     */
    private function killBoard(Boardgame $board): Boardgame
    {
        $board->player(0)->hand->add($this->instance(0, self::KILL_SPELL, ZoneId::Hand));

        // 4 Energy + 2 Power Order : six runes Order, dont deux se recyclent pour le Power
        // (164.2.b) et quatre s'épuisent pour l'Energy (164.2.a).
        for ($i = 0; $i < 6; $i++) {
            $board->player(0)->base->add($this->instance(0, self::ORDER_RUNE, ZoneId::Base, $i));
        }

        // 1 Might, un Deathknell, et la SEULE unité du plateau : la 355.10.d.2 la choisit sans
        // demander, donc ce test mesure la cascade et pas le choix.
        $board->player(1)->base->add($this->instance(1, self::DEATHKNELL_UNIT, ZoneId::Base));

        for ($i = 0; $i < 4; $i++) {
            $board->player(1)->mainDeck->add($this->instance(1, self::TARGET_UNIT, ZoneId::MainDeck, 10 + $i));
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        // 163.2 — deux des six runes Order se recyclent pour le Power de `Vengeance` (`#deja-tape`).
        $this->tapEverything($board, 0, self::ORDER_DOMAIN, power: 2);

        return $board;
    }

    /**
     * **164.2 / 445.2.c — le siège a DÉJÀ tapé ses runes**, comme un joueur le fait avant de poser.
     *
     * <a id="deja-tape"></a>
     * Ce que la sous-tranche 5.1.3 de la task-19 rend nécessaire : une carte posée sur un Rune Pool
     * qui ne couvre pas son coût reste **Pending** (445), alors que ces tests-ci mesurent la 355.8
     * et pas le paiement. C'est le VRAI geste — `AddAbilities`, le service que `POST /action`
     * traverse — et jamais un pool posé à la main : un montage qui fabriquerait des ressources sans
     * épuiser de rune décrirait un plateau impossible.
     *
     * **Après `openMainPhase()`, et jamais avant** : la 316.3 vide le Rune Pool à l'entrée en Main
     * Phase, donc taper d'abord ne laisserait rien.
     *
     * Les `$power` premières runes sont **recyclées** (164.2.b, elles quittent le plateau par la
     * 417.1.b), les autres **épuisées** pour 1 Energy chacune (164.2.a).
     */
    private function tapEverything(Boardgame $board, int $seat, ?string $powerDomain = null, int $power = 0): void
    {
        // Construit à la main plutôt que pris au conteneur : ce montage court **avant**
        // `createClient()`, et amorcer le noyau plus tôt le ferait lever. Le `Cleanup` qu'il
        // demande est inerte ici — la Base ne porte que des runes, qu'aucune règle ne condamne.
        $adds = new AddAbilities(new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer())));

        foreach ($board->player($seat)->base->cards() as $rune) {
            if ($power > 0 && $powerDomain !== null) {
                $adds->recycle($board, $seat, $rune->instanceId, $powerDomain);
                $power--;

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
        $wanted = [
            self::SPELL, self::TARGET_UNIT, self::DEFLECT_UNIT, self::RUNE,
            self::KILL_SPELL, self::DEATHKNELL_UNIT, self::ORDER_RUNE,
        ];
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
