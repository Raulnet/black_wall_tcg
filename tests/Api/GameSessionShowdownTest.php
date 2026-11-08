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
 * **Un Showdown sur le chemin HTTP** (341-348, 308.1.a) — l'attente qu'un siège humain reçoit, et
 * la façon dont un siège CPU y répond.
 *
 * <a id="deux-moities"></a>
 * ## Les deux moitiés du contrat, éprouvées sur le même plateau
 *
 * C'est ce que la task-07 demande de tout producteur d'attente, et ce fichier est ce qui le rend
 * vérifiable plutôt que promis : le **même** montage est joué une fois avec un siège humain (le
 * moteur s'arrête et offre `showdown:pass_focus`) et une fois sans (le moteur passe pour lui, sous
 * un nom de politique consigné). Deux tests séparés auraient laissé les deux montages diverger.
 *
 * <a id="pourquoi-un-move"></a>
 * ## Le Showdown n'est pas monté à la main, il est PROVOQUÉ
 *
 * Le plateau ne pose ni Showdown ni Contested : il pose une unité prête à la Base et laisse le
 * chemin réel faire son travail — `move:` (144), le Cleanup qui conteste (452) et met en Staged
 * (323.7), puis `combat:open` (323.11). C'est la seule façon d'éprouver que la chaîne tient depuis
 * une **action de joueur**, ce qu'un `beginShowdown()` posé d'autorité n'aurait jamais montré.
 *
 * Ce fichier ne tourne **pas** sur l'hôte : il lui faut Postgres et le corpus en base
 * (`make db-test`). Voir le `CLAUDE.md` racine.
 */
final class GameSessionShowdownTest extends WebTestCase
{
    /**
     * `Playful Phantom` (5 Might) — une **unité** du corpus, donc porteuse de la 144.
     *
     * Le type est ce qui compte ici et il vient du corpus : `RiftboundMoveView` n'offre un Move
     * qu'à une carte classée `unit` (140), une rune ou un Gear de la Base n'en ayant pas
     * (`StandardMove` `#pas-le-type`).
     */
    private const UNIT = 'ogn-049-298';

    private const MIND_RUNE = 'ogn-089-298';

    /**
     * `Cleave` — 1 Energy, `[Action]` **seul** (806.1), « *Give a unit [Assault 3] this turn* ».
     *
     * <a id="la-carte-qui-scinde"></a>
     * **La seule carte du corpus qui puisse tenir la moitié « il a une réponse » de ce fichier**, et
     * elle n'existe que depuis la tranche 4 de la task-23 : sa couche Ability (479.3) compile, donc
     * la carte devient exécutable, donc la 347.1 a enfin quelque chose à offrir dans un Showdown
     * (`.agent/mesures.md#une-action-enfin`). Sans elle, la task-24 n'aurait pas pu être écrite —
     * le Smart Pass aurait fait disparaître la fenêtre entière.
     */
    private const ACTION_SPELL = 'ogn-004-298';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /** @var list<User> */
    private array $users = [];

    /**
     * **347 / 308.1.a — un siège humain QUI A UNE RÉPONSE reçoit son attente, et l'exécution
     * s'ARRÊTE.**
     *
     * Le critère d'acceptation de la task-06 (RFT-GAME-017), et il porte sur trois choses à la
     * fois : le `kind` est `showdown` et cite la 308.1.a, le siège attendu est le bon (345) — et
     * `advance()` rend `null`, c'est-à-dire que le moteur ne décide pas à la place du joueur.
     *
     * **La troisième chose était « `legalActions` porte le geste que la 347.2 laisse »**, et la
     * sous-tranche 5.5 a retiré ce champ. L'assertion n'a pas disparu : elle est descendue dans
     * `RiftboundSeatOfferTest` `#showdown-descendu`, où elle gagne son contraste — « passer et rien
     * d'autre » vaut de la main que ce plateau tient, pas d'un Showdown en général, la 813.1 y
     * faisant entrer les `[Reaction]`. Que le geste soit réellement accepté est éprouvé par le test
     * suivant, qui le poste.
     *
     * <a id="scinde"></a>
     * ## Il porte une CONDITION depuis la task-24, et c'est ce qui le garde vrai
     *
     * Le titre disait « un siège humain », sans plus, et c'était exact tant qu'aucune carte du
     * corpus ne portait `[Action]` seul : la fenêtre s'ouvrait pour tout le monde et n'offrait que
     * la passe. Le Smart Pass du Showdown (task-24) rend ce montage-là **faux** — le moteur passe
     * désormais pour un siège qui n'a rien à jouer —, donc la main tient une `Cleave` payable et
     * le test dit ce qu'il éprouve : l'arrêt est total **dès qu'UNE réponse existe**.
     *
     * L'autre moitié est {@see self::test_the_engine_smart_passes_a_showdown_a_human_cannot_answer()},
     * sur le **même** montage à une carte près — la forme que la task-12 avait posée pour la 338.1.
     */
    public function test_a_human_seat_in_a_showdown_is_asked_and_the_engine_stops(): void
    {
        [$client, $sessionId] = $this->game($this->boardWithAReadyUnit(hand: [self::ACTION_SPELL]), humanSeats: [0]);
        $client->loginUser($this->users[0]);

        // 144 — le joueur fait marcher son unité : c'est ce geste qui ouvre tout le reste.
        $this->act($client, $sessionId, sprintf('move:p0:%s:0:battlefield:0', self::UNIT));

        // 323.11 — le Cleanup a mis un Showdown en Staged, et le moteur l'ouvre tout seul : ouvrir
        // n'est pas une décision quand un seul Battlefield est candidat.
        $step = $this->step($client, $sessionId);
        self::assertSame('combat:open', $step['actionId']);

        $projection = $this->projection($client, $sessionId);

        self::assertSame(AwaitingKind::Showdown->value, $projection['awaiting']['kind'], 'rule 308.1.a');
        self::assertSame('308.1.a', $projection['awaiting']['rule']);
        // 345 — le contestataire gagne le Focus, donc c'est bien lui qu'on attend.
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 345');
        self::assertArrayNotHasKey('legalActions', $projection, 'sous-tranche 5.5 : rien n’est énuméré');

        // 310.3 — et l'état du tour le dit, ce que la bande d'état de l'écran lit directement.
        self::assertTrue($projection['state']['showdown'], 'rule 310.3');
        self::assertFalse($projection['state']['closed']);

        // RFT-GAME-017 — le moteur n'a plus rien à faire seul : il attend une décision.
        self::assertNull($this->advance($client, $sessionId), 'l’exécution s’arrête sur le joueur');
    }

    /**
     * **347.2 — et le siège humain passe, ce qui referme la fenêtre et fait marquer le point.**
     *
     * La suite du précédent, et elle vérifie ce que la 348.2.a.1 promet : un camp seul qui tient le
     * Battlefield à la fermeture du Showdown **Conquiert**.
     *
     * <a id="advance-annonce-la-fermeture"></a>
     * **Et il vérifie que `projection.advance` l'ANNONCE**, ce qu'aucun test ne faisait : ce
     * fichier appelait `POST /advance` sans jamais consulter le champ que le navigateur consulte
     * (`loop.js` : « elle ne décide pas s'il reste un pas — `projection.advance` le dit »). Les
     * deux passes de Focus faites, le moteur a bien un pas — la fermeture de la 348.2 — mais ni
     * `RiftboundTurnEngine::outstanding()` (qui se tait tant qu'un Showdown existe, 335) ni
     * `awaitedSeat()` (personne ne tient plus le Focus après la dernière passe, 348) ne peuvent le
     * dire : seule `CombatProcess::outstanding()` le sait. Le champ valait donc `false` sur un
     * Showdown que les deux sièges venaient de passer, et l'écran s'arrêtait là — défaut trouvé en
     * partie réelle par Raulnet le 2026-08-24, à la session 2 de la base de dev.
     */
    public function test_passing_the_focus_closes_the_showdown_and_conquers(): void
    {
        // La `Cleave` est là pour la raison de `#scinde` : sans elle le moteur passerait pour ce
        // siège, et ce test ne montrerait plus un joueur qui **choisit** de passer.
        [$client, $sessionId] = $this->game($this->boardWithAReadyUnit(hand: [self::ACTION_SPELL]), humanSeats: [0]);
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, sprintf('move:p0:%s:0:battlefield:0', self::UNIT));
        $this->advance($client, $sessionId);

        // 347.2 — le siège humain passe…
        $this->act($client, $sessionId, 'showdown:pass_focus');
        // …et le siège 1, qui est CPU, passe : c'est un pas du moteur.
        $cpuPass = $this->step($client, $sessionId);
        self::assertSame('showdown:pass_focus', $cpuPass['actionId']);
        // task-115 — `only_legal_action` et non le nom de la politique : sa fenêtre n'offrait QUE la
        // passe, donc personne n'a rien décidé. La règle est celle de `reactionWindow()` `#passe`,
        // appliquée à la 347 le jour où la politique a cessé d'être binaire — avant, la ligne
        // portait `pass_focus_always` même sans alternative, ce qui comptait un aveu pour une
        // décision.
        self::assertSame(
            'only_legal_action',
            $cpuPass['decidedBy'],
            'rien n’était offert que la passe : ce n’est pas une décision',
        );

        // `#advance-annonce-la-fermeture` — l'écran ne redemande un pas QUE si ce champ le dit.
        self::assertTrue(
            $this->projection($client, $sessionId)['advance'],
            'la fermeture de la 348.2 est un pas du moteur, et la projection doit l’annoncer',
        );

        // 348.2 — tous ont passé une fois de suite : la fenêtre se ferme et le contrôle s'établit.
        $close = $this->step($client, $sessionId);
        self::assertSame('combat:close', $close['actionId']);
        self::assertSame('348.2', $close['rule']);

        $projection = $this->projection($client, $sessionId);

        self::assertSame(1, $this->seat($projection, 0)['points'], 'rules 348.2.a.1 et 471.1');
        self::assertFalse($projection['state']['showdown'], 'rule 468.7 — le Showdown est fini');
    }

    /**
     * **§45-46 / 347.2 — le SMART PASS du Showdown : le moteur passe pour un humain qui n'a rien à
     * jouer.**
     *
     * <a id="smart-pass-showdown"></a>
     * La seconde moitié de `#scinde`, sur le **même** montage à une carte près : la main est vide,
     * donc la 347 ne lui laisse que la 347.2, donc lui poser la question serait lui demander de
     * choisir dans un ensemble à un élément. Quatre choses que ce test tient et qu'aucun autre ne
     * peut :
     *
     * - **`projection.advance` l'ANNONCE avant que le pas soit demandé.** C'est ce que le navigateur
     *   lit (`loop.js`), et le champ n'a pas été touché par cette tranche : il interroge le même
     *   `smartPasses()` (`RiftboundSessionProjection` `#jamais-deux-listes`). Un `false` ici voudrait
     *   dire que les deux lectures ont divergé, ce que `#advance-annonce-la-fermeture` a déjà coûté
     *   une fois ;
     * - **le pas existe, daté, avec sa règle** — ce qui disparaît est l'*attente*, jamais
     *   l'*événement* (`RiftboundSeatOffer` `#pas-la-fenetre`), sans quoi la 347.2.a ne pourrait plus
     *   compter les passes et le Showdown ne se fermerait jamais ;
     * - **`decidedBy` est `null`** : personne n'a décidé. C'est la distinction que `AdvancedStep`
     *   porte, et la seule qu'un appelant ait à faire ;
     * - **aucune ligne de `session_decisions` pour ce siège.** Il y en a **une** de
     *   `showdown:pass_focus` dans toute la partie, celle du siège CPU — pas deux. Compter une passe
     *   que le joueur n'a pas choisie fausserait toute mesure de comportement de siège
     *   (`.agent/database.md` : « une tâche imposée par les règles n'y figure pas »).
     */
    public function test_the_engine_smart_passes_a_showdown_a_human_cannot_answer(): void
    {
        [$client, $sessionId] = $this->game($this->boardWithAReadyUnit(), humanSeats: [0]);
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, sprintf('move:p0:%s:0:battlefield:0', self::UNIT));
        self::assertSame('combat:open', $this->step($client, $sessionId)['actionId']);

        // Le Showdown est ouvert sur le siège humain, et le moteur a pourtant un pas.
        $projection = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Showdown->value, $projection['awaiting']['kind'], 'rule 308.1.a');
        self::assertSame(0, $projection['awaiting']['seat'], 'rule 345');
        self::assertTrue($projection['advance'], '§45-46 — le Smart Pass est un pas du moteur');

        $smart = $this->step($client, $sessionId);
        self::assertSame('showdown:pass_focus', $smart['actionId'], 'rule 347.2');
        self::assertSame('347.2', $smart['rule']);
        self::assertSame(0, $smart['seat'], 'le siège pour qui le moteur a passé');
        self::assertNull($smart['decidedBy'], 'personne n’a décidé');

        // …et la fenêtre se referme toute seule derrière lui : le siège CPU passe, puis 348.2.
        self::assertSame('showdown:pass_focus', $this->step($client, $sessionId)['actionId']);
        self::assertSame('combat:close', $this->step($client, $sessionId)['actionId'], 'rule 348.2');

        self::assertSame(
            [[1, 'showdown:pass_focus', 'only_legal_action']],
            $this->focusPasses($sessionId),
            'une seule passe consignée, celle du siège CPU (348.2 en a pourtant compté deux)',
        );
        self::assertSame(1, $this->seat($this->projection($client, $sessionId), 0)['points'], 'rule 348.2.a.1');
    }

    /**
     * **⚖️ n°1 de la task-24 (option A, Raulnet) — un COMBAT Showdown est dans la fenêtre.**
     *
     * <a id="combat-aussi"></a>
     * La 343.1 met « *a Showdown **or Combat** in progress* » en Showdown State, et la 348.1 fait
     * reprendre les Steps après les passes : le Step 1 d'un Combat (465) est donc une fenêtre de la
     * 347 comme les autres, et « rien à jouer » n'y dépend d'aucun Step. C'est même là que le clic
     * inutile est le plus fréquent — deux passes par Combat, 60 Combats sur 30 parties CPU vs CPU.
     *
     * **Ce que ce test prouve que le précédent ne peut pas** : la nature du Showdown. Elle se lit à
     * ce qui suit les deux passes — un `combat:damage` (467.1) là où un Showdown sans Step se ferme
     * par `combat:close` (348.2). Deux camps au même Battlefield sont la seule chose qui fasse la
     * différence (`#deux-camps`, 463).
     *
     * **Les Steps 2 et 3 ne sont PAS une fenêtre et n'atteignent jamais le Smart Pass** : la 467.1
     * et la 468.2 en font des Tasks, donc `CombatProcess::outstanding()` les rend au moteur avant
     * qu'aucun siège ne soit consulté. Ce test le montre par sa suite de pas, qui n'y demande rien.
     */
    public function test_the_smart_pass_also_covers_a_combat_showdown(): void
    {
        [$client, $sessionId] = $this->game($this->boardWithTwoCampsAtOneBattlefield(), humanSeats: [0]);
        $client->loginUser($this->users[0]);

        $this->act($client, $sessionId, sprintf('move:p0:%s:0:battlefield:0', self::UNIT));

        $steps = [];
        for ($guard = 0; $guard < 8; $guard++) {
            if ($this->projection($client, $sessionId)['advance'] !== true) {
                break;
            }
            $step = $this->advance($client, $sessionId);
            if ($step === null) {
                break;
            }
            $steps[] = $step['actionId'];
        }

        self::assertSame(
            ['combat:open', 'showdown:pass_focus', 'showdown:pass_focus', 'combat:damage', 'combat:resolve'],
            $steps,
            'rules 348.1 / 465 — un Combat enchaîne sur ses Steps, et personne n’a été interrogé',
        );

        // La même mesure que le test précédent : une seule passe consignée, celle du siège CPU.
        self::assertSame([[1, 'showdown:pass_focus', 'only_legal_action']], $this->focusPasses($sessionId));
    }

    /**
     * **La moitié CPU : personne n'est humain, et la partie se déroule seule jusqu'au point.**
     *
     * C'est ce que le contrat des deux moitiés protège — une fenêtre sans répondeur bloquerait
     * définitivement toute partie de mesure.
     *
     * <a id="apres-le-move"></a>
     * **Le plateau part d'APRÈS le Move, et ce n'est pas un raccourci de confort** : dans une
     * partie sans siège humain, `POST /action` répond `403 NOT_A_PLAYER` — personne ne tient de
     * siège — et **aucune politique CPU ne déplace d'unité** (task-07). Un Move ne peut donc pas
     * s'y produire, ce qui est précisément le manque que la mesure de durée a chiffré. Ce test
     * éprouve ce qu'il annonce : la **réponse** de la machine à une fenêtre, pas son ouverture.
     *
     * <a id="la-boucle-du-navigateur"></a>
     * **La boucle est celle du NAVIGATEUR et non `advance()` en rafale**, depuis le 2026-08-24 :
     * elle lit `projection.advance` avant chaque pas, exactement comme `loop.js`. Marteler
     * `POST /advance` était une boucle qu'aucun client ne joue, et c'est ce qui a laissé passer le
     * défaut de `#advance-annonce-la-fermeture` — les quatre pas revenaient, et personne ne
     * demandait au serveur s'il fallait les demander.
     */
    public function test_a_cpu_showdown_runs_to_the_conquer_on_its_own(): void
    {
        [$client, $sessionId] = $this->game($this->boardAfterAMove(), humanSeats: []);
        $client->loginUser($this->users[0]);

        $steps = [];
        for ($guard = 0; $guard < 8; $guard++) {
            if ($this->projection($client, $sessionId)['advance'] !== true) {
                break;
            }
            $step = $this->advance($client, $sessionId);
            if ($step === null) {
                break;
            }
            $steps[] = $step['actionId'];
            if ($step['actionId'] === 'combat:close') {
                break;
            }
        }

        self::assertSame(
            ['combat:open', 'showdown:pass_focus', 'showdown:pass_focus', 'combat:close'],
            $steps,
            'quatre pas, et aucun n’a demandé quoi que ce soit à personne',
        );
        self::assertSame(1, $this->seat($this->projection($client, $sessionId), 0)['points']);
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
     * Une Main Phase ouverte, une unité **prête** à la Base du siège 0, deux Battlefields libres.
     *
     * L'unité est posée prête (`exhausted: false`) là où la 143.4 la ferait entrer épuisée : elle
     * n'est pas *jouée* ici, elle est *déjà là* — l'équivalent d'un tour précédent, sans lequel il
     * faudrait trois tours de mise en place pour éprouver une règle qui n'en dépend pas.
     *
     * <a id="une-main-declaree"></a>
     * **`$hand` est ce qui scinde les deux moitiés du Smart Pass** (`#scinde`) : le défaut vide est
     * le montage d'avant la task-24, celui d'un siège qui n'a rien à jouer dans un Showdown. Les
     * deux runes, elles, sont posées **toujours** — sans elles une `Cleave` en main serait refusée
     * pour son coût (445) et le test mesurerait le paiement au lieu de la permission.
     *
     * @param list<string> $hand les cartes que le siège 0 tient (108.7)
     */
    private function boardWithAReadyUnit(array $hand = []): Boardgame
    {
        $board = Boardgame::newDuel('m-showdown-http', 'Seat zero', 'Seat one', rngSeed: 909);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setBattlefields([
            new Battlefield($this->instance(0, self::MIND_RUNE, ZoneId::Battlefield, 200)),
            new Battlefield($this->instance(1, self::MIND_RUNE, ZoneId::Battlefield, 201)),
        ]);

        // 414.1.a — de quoi piocher : sans Main Deck, la fin de tour ferait un Burn Out (414.4).
        for ($i = 0; $i < 8; $i++) {
            $board->player(0)->mainDeck->add($this->instance(0, self::UNIT, ZoneId::MainDeck, 30 + $i));
            $board->player(1)->mainDeck->add($this->instance(1, self::UNIT, ZoneId::MainDeck, 40 + $i));
        }

        // 164.2.a — deux runes prêtes, pour que ce que la main tient soit PAYABLE. Elles ne
        // changent rien aux montages à main vide : rien ne les tape, et la 316.3 vide le pool.
        for ($i = 0; $i < 2; $i++) {
            $board->player(0)->base->add($this->instance(0, self::MIND_RUNE, ZoneId::Base, 50 + $i));
        }
        foreach ($hand as $position => $cardId) {
            $board->player(0)->hand->add($this->instance(0, $cardId, ZoneId::Hand, 60 + $position));
        }

        $board->player(0)->base->add($this->instance(0, self::UNIT, ZoneId::Base));
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    /**
     * Le plateau ci-dessus, **plus une unité du siège 1 déjà au Battlefield 0** (141.1.a.1).
     *
     * <a id="deux-camps"></a>
     * C'est la seule différence qui fasse d'un Showdown un **Combat** : la 463 dit que le Combat est
     * Staged dès que deux joueurs opposés ont des unités au même Battlefield, et il n'existe aucune
     * déclaration d'attaque distincte du Move (`Battlefield::combatIsStaged()`). Le Move du siège 0
     * ouvre donc `combat:open` avec son Step 1 (465) au lieu d'un Showdown sans Step.
     *
     * @param list<string> $hand ce que le siège 0 tient, comme ci-dessus
     */
    private function boardWithTwoCampsAtOneBattlefield(array $hand = []): Boardgame
    {
        $board = $this->boardWithAReadyUnit($hand);

        $enemy = $this->instance(1, self::UNIT, ZoneId::Battlefield, 70);
        $board->battlefieldAt(0)->units->add($enemy);

        return $board;
    }

    /**
     * Le même plateau, **une fois le Move fait** : l'unité est au Battlefield 0 et le siège 0 l'a
     * contesté (452). Voir `#apres-le-move` pour pourquoi une partie tout-CPU doit partir de là.
     *
     * Ce que ce montage reproduit est exactement ce que `StandardMove::perform()` laisse derrière
     * lui, à l'épuisement près (144.2) — que le Combat ne lit pas.
     */
    private function boardAfterAMove(): Boardgame
    {
        $board = $this->boardWithAReadyUnit();
        $unit = $board->player(0)->base->remove(sprintf('p0:%s:0', self::UNIT));
        self::assertNotNull($unit);

        $unit->moveTo(ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($unit);
        $board->battlefieldAt(0)->applyContested(0);

        return $board;
    }

    /**
     * Les passes de Focus que le journal a réellement consignées : `[siège, action, politique]`.
     *
     * <a id="ce-qui-nest-pas-la"></a>
     * **Elle mesure une ABSENCE**, ce qu'un `assertCount(0)` sur la table entière ne saurait pas
     * faire : le `move:` du joueur y laisse déjà sa ligne, donc « aucune décision » serait faux.
     * Filtrer sur l'identifiant d'action est ce qui rend la question posable — « qui a choisi de
     * passer le Focus ? » —, et la réponse doit tenir le siège CPU et lui seul.
     *
     * @return list<array{0: int, 1: string, 2: string|null}>
     */
    private function focusPasses(int $sessionId): array
    {
        $repository = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($repository instanceof SessionDecisionRepository);

        $rows = $repository->findBy(
            ['session' => $sessionId, 'actionId' => 'showdown:pass_focus'],
            ['id' => 'ASC'],
        );

        return array_map(
            static fn (\App\Core\Session\Entity\SessionDecision $row): array => [
                $row->getSeatIndex(),
                (string) $row->getActionId(),
                $row->getDecidedBy(),
            ],
            $rows,
        );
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
     * Un pas que le moteur **doit** avoir accompli — `advance()` avec l'assertion qui va avec.
     *
     * Elle existe pour que les tests lisent `['actionId']` sans garde : un `null` ici n'est jamais
     * un cas à traiter mais un moteur qui s'est arrêté là où il ne devait pas, et l'échec doit le
     * dire à cet endroit plutôt qu'en cascade trois lignes plus bas.
     *
     * @return array<string, mixed>
     */
    private function step(KernelBrowser $client, int $sessionId): array
    {
        $step = $this->advance($client, $sessionId);
        self::assertNotNull($step, 'le moteur devait accomplir un pas');

        return $step;
    }

    /**
     * @return array<string, mixed>|null le pas accompli, ou `null` si le moteur n'a rien à faire
     */
    private function advance(KernelBrowser $client, int $sessionId): ?array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful();

        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        /** @var array<string, mixed>|null $step */
        $step = $payload['data']['step'] ?? null;

        return $step;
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
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)
            ['data']['projection'];
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    /**
     * @param list<int> $humanSeats
     *
     * @return array{KernelBrowser, int}
     */
    private function game(Boardgame $board, array $humanSeats): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        $user = (new User())
            ->setEmail(sprintf('showdown-%d@example.test', random_int(1, 999999999)))
            ->setUsername(sprintf('showdown-%d', random_int(1, 999999999)))
            ->setPassword('x')
        ;
        $entityManager->persist($user);
        $entityManager->flush();
        $this->userIds[] = (int) $user->getId();
        $this->users[] = $user;

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position);
            if (in_array($position, $humanSeats, true)) {
                $seat->setController(SeatController::Human)->setUser($user);
            } else {
                $seat->setController(SeatController::Cpu)->setBehaviour('deck_plan');
            }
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

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $wanted = [self::UNIT, self::MIND_RUNE];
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
