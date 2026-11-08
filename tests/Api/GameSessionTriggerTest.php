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
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Step;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Une capacité déclenchée, de bout en bout, sur le chemin HTTP** (§50, 383.3) — et surtout : les
 * trois cas où elle ne part **pas**.
 *
 * <a id="pourquoi-le-corpus"></a>
 * ## Les cartes sont celles du corpus, et c'est la moitié du test
 *
 * | Carte | Texte imprimé | Ce qu'elle éprouve |
 * |---|---|---|
 * | `Grove of the God-Willow` (`ogn-280-298`) | « When you hold **here**, draw 1. » | la localité de la 359.3.f.1 |
 * | `Bandle Tree` (`ogn-278-298`) | aucune capacité qui écoute un Score | qu'un lieu tenu sans écouteur ne fait rien partir |
 * | `Cloud Drake` (`ven-048-166`) | « When you play **me**, draw 1. » | la Play Effect de la 383.4.a |
 * | `Lady of Luminosity - Starter` (`ogs-021-024`) | « When you play a **spell with Energy cost 5 or more**, draw 1. » | un sujet **filtré** |
 *
 * Aucune ne se prouve sur une fixture inventée : ce qui est éprouvé ici est que le vrai artefact,
 * dans son schéma 2.150, produit le bon comportement. Les formes de sujet une à une sont éprouvées
 * en unitaire (`RiftboundTriggerDetectorTest`), sur des artefacts écrits à la main.
 *
 * <a id="rien-au-journal"></a>
 * ## Ce qui NE doit rien laisser au journal
 *
 * Un déclenchement n'est pas une décision : personne ne l'a choisi (§50), `alternatives` serait
 * vide et `controller` mentirait. Ni la détection, ni la finalisation (337.1), ni la résolution
 * (383.3) n'écrivent dans `session_decisions` — elles s'écrivent en **snapshots**, comme toute
 * tâche imposée (`.agent/database.md`). Les seules lignes que ces parties produisent sont les
 * passes de Priority, qui sont bien des décisions.
 *
 * <a id="non-executable"></a>
 * Ce fichier ne tourne **pas** sur l'hôte : il lui faut Postgres et le corpus en base
 * (`make db-test`). Voir le `CLAUDE.md` racine.
 */
final class GameSessionTriggerTest extends WebTestCase
{
    /** `Grove of the God-Willow` — battlefield, « When you hold here, draw 1 ». */
    private const GROVE = 'ogn-280-298';

    /**
     * `Bandle Tree` — un Battlefield qui n'écoute aucun Score. Le rôle était « *un effet non exécutable
     * n'écoute pas* », tenu par `Hallowed Tomb` jusqu'à la task-159, `The Academy` jusqu'à la task-166
     * et `Brush` jusqu'à la task-179, qui les font entrer : plus aucun Battlefield refusé du corpus
     * n'écoute `held` ni `conquered`, donc la moitié « non exécutable » n'a plus d'occupant et ce
     * siège garde la seule moitié qui en ait un — un lieu tenu sans écouteur.
     */
    private const TOMB = 'ogn-278-298';

    /** `Cloud Drake` — 6 Energy, « When you play me, draw 1 » (383.4.a). */
    private const DRAKE = 'ven-048-166';

    /** `Lady of Luminosity - Starter` — Legend, « when you play a spell with Energy cost 5 or more ». */
    private const LADY = 'ogs-021-024';

    /** `Progress Day` — un sort à 6 Energy + 1 Power Mind : au-dessus du seuil de la Lady. */
    private const BIG_SPELL = 'ogn-114-298';

    /** `Consult the Past` — un sort à 4 Energy : **sous** le seuil. */
    private const SMALL_SPELL = 'ogn-083-298';

    /** `Watchful Sentry` — unité 1 Might, « [Deathknell] — Draw 1 » (808.1.c : « When I die »). */
    private const SENTRY = 'ogn-096-298';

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
     * **471.2 / 359.3.f.1 — le Hold déclenche, et la capacité part SEULE.**
     *
     * Le pas du Scoring Step n'a été demandé à personne : il émet un `held` par battlefield tenu, le
     * détecteur pose la capacité de `Grove of the God-Willow` sur la Chain, et la suite est de la
     * FEPR. C'est le seul fait de ce moteur qui se produise tout seul, chaque tour, ce qui en fait
     * le meilleur témoin de « le moteur détecte, personne ne décide ».
     *
     * **`Brush` est le contre-exemple dans la même partie** : elle est tenue par le même
     * siège, elle écoute le même `held`, et elle ne part pas — son effet n'est pas exécutable, donc
     * `RiftboundEffectCompiler::listeners()` ne la liste pas (`#ecoute`). Sans ce garde, elle
     * partirait et résoudrait à vide, en ouvrant une fenêtre de Reactions pour rien.
     */
    public function test_a_hold_fires_its_battlefield_ability_and_only_that_one(): void
    {
        [$client, $sessionId] = $this->game($this->holdBoard(), humanSeats: []);
        $client->loginUser($this->users[0]);

        // Aucun siège humain : la projection ne rend aucune main, seulement des comptes. C'est ce
        // qu'il faut lire ici, et c'est suffisant — « draw 1 » est un compte.
        $before = $this->projection($client, $sessionId);
        self::assertSame(1, $this->seat($before, 0)['handCount']);
        self::assertSame(0, $this->seat($before, 1)['handCount']);

        $steps = $this->drive($client, $sessionId);

        self::assertSame([
            'beginning:hold',
            'chain:finalize_ability',
            ChainProcess::PASS_PRIORITY,
            ChainProcess::PASS_PRIORITY,
            'chain:resolve_ability',
        ], array_column($steps, 'actionId'), 'un pas par ligne, et rien entre eux');

        // 471.2 — deux battlefields tenus, donc deux `held` émis ; une seule capacité part.
        $hold = $steps[0];
        self::assertArrayHasKey('triggered', $hold['detail'], 'la narration du pas dit ce qui est parti');
        self::assertCount(1, $hold['detail']['triggered'], 'rule 359.3.f.1 : « here », donc une seule');
        self::assertSame(self::GROVE, $hold['detail']['triggered'][0]['cardId']);
        self::assertSame('held', $hold['detail']['triggered'][0]['event']);
        self::assertSame([self::GROVE, self::TOMB], $hold['detail']['held'], 'les deux ont bien scoré');

        // 383.3 — la résolution exécute l'effet de la CAPACITÉ, et sa source ne bouge pas.
        $resolve = $steps[4];
        self::assertSame('383.3', $resolve['rule']);
        self::assertSame(['draw'], $resolve['detail']['steps']);
        self::assertSame(self::GROVE, $resolve['detail']['cardId']);
        self::assertSame(0, $resolve['detail']['abilityIndex']);

        $after = $this->projection($client, $sessionId);
        self::assertSame(2, $this->seat($after, 0)['handCount'], 'rule 414 : « draw 1 », une seule fois');
        self::assertSame(0, $this->seat($after, 1)['handCount'], 'l’adversaire ne pioche pas');
        self::assertSame([], $after['chain']['items'], 'rule 340.2');
    }

    /**
     * **Aucune ligne de journal pour un déclenchement** — voir `#rien-au-journal`.
     *
     * Les deux seules lignes de cette partie sont les passes de Priority : elles, quelqu'un les a
     * décidées, et `pass_always` dit qui a répondu.
     */
    public function test_a_trigger_leaves_no_decision_in_the_journal(): void
    {
        [$client, $sessionId] = $this->game($this->holdBoard(), humanSeats: []);
        $client->loginUser($this->users[0]);

        $this->drive($client, $sessionId);

        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));
        self::assertResponseIsSuccessful();
        $journal = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'];

        self::assertSame(
            [ChainProcess::PASS_PRIORITY, ChainProcess::PASS_PRIORITY],
            array_column($journal, 'actionId'),
            'ni la détection, ni la finalisation, ni la résolution ne sont des décisions',
        );
        self::assertSame(
            [AwaitingKind::Reaction->value, AwaitingKind::Reaction->value],
            array_column($journal, 'kind'),
        );
    }

    /**
     * **383.4.a — la Play Effect part une fois, en entrant, et pas une de plus.**
     *
     * <a id="anti-defaut"></a>
     * ## Le test anti-défaut de toute la tranche
     *
     * C'est le comportement que le CardAst ne permettait pas de distinguer avant le schéma 2.150 :
     * « *when you play **me*** » et « *when you play a card* » produisaient le même nœud, donc un
     * moteur qui les croyait faisait piocher `Cloud Drake` à **chaque** carte jouée par son
     * contrôleur, pour toujours. La seconde moitié du test est donc l'essentiel : une autre carte
     * est jouée par le **même siège**, et le Drake déjà sur le plateau ne repart pas.
     */
    public function test_a_play_effect_fires_on_its_own_arrival_and_never_again(): void
    {
        [$client, $sessionId] = $this->game($this->drakeBoard(), humanSeats: [0]);
        $client->loginUser($this->users[0]);

        // `Cloud Drake` est une UNITÉ : son identifiant porte sa Location (355.2.a, `#compose`).
        $steps = $this->drive($client, $sessionId, play: self::DRAKE, location: 'base');

        self::assertContains('chain:resolve_ability', array_column($steps, 'actionId'), 'rule 383.4.a');
        $resolve = $this->stepNamed($steps, 'chain:resolve_ability');
        self::assertSame(self::DRAKE, $resolve['detail']['cardId']);
        self::assertSame(['draw'], $resolve['detail']['steps']);

        $middle = $this->projection($client, $sessionId);
        // Trois cartes au départ, une jouée, une piochée.
        self::assertCount(3, $middle['seats'][0]['hand'], 'rule 414 : « draw 1 »');
        self::assertSame([], $middle['chain']['items']);

        // …et maintenant le point du test : une AUTRE carte, jouée par le MÊME siège.
        $again = $this->drive($client, $sessionId, play: self::SMALL_SPELL);

        self::assertNotContains(
            'chain:resolve_ability',
            array_column($again, 'actionId'),
            'rule 383.4.a.4 : jouer une autre carte n’est pas une Play Effect',
        );
        foreach ($again as $step) {
            self::assertArrayNotHasKey('triggered', $step['detail'], 'le Drake sur le plateau ne repart pas');
        }
    }

    /**
     * **808 / 808.1.d.2 — un Deathknell part de la carte qui vient de mourir, et il pioche.**
     *
     * Le témoin de bout en bout de la task-05, et le seul endroit du dépôt où les trois couches se
     * tiennent ensemble sur un **vrai artefact** : le Cleanup constate la mort (323.4), l'annonce
     * avant de déplacer la carte (808.1.d.2), et le détecteur retrouve une source qui n'est déjà
     * plus dans une zone qui écoute (808.1.d.3, `RiftboundTriggerDetector` `#look-back`).
     *
     * **Sans le look-back, ce test échouerait en silence** — pas en plantant : la capacité ne
     * partirait simplement jamais, ce qui est le pire comportement possible et celui que le
     * vocabulaire fermé de `GameEvent` existe pour empêcher.
     *
     * Personne ne joue rien. Le pas est la tâche de l'Awaken Phase (315.1.b), la transition de Phase
     * qui suit rend un Cleanup Outstanding (319.2), et tout le reste en découle.
     */
    public function test_a_deathknell_fires_from_the_card_that_just_died(): void
    {
        [$client, $sessionId] = $this->game($this->dyingSentryBoard(), humanSeats: [0]);
        $client->loginUser($this->users[0]);

        $steps = $this->drive($client, $sessionId);

        // Le pas de l'Awaken Phase porte la mort ET le départ : un Cleanup qui constate quelque
        // chose fait partie du pas qui l'a provoqué, il n'en est jamais un à lui seul (320).
        $ready = $this->stepNamed($steps, 'awaken:ready');
        self::assertSame(
            [self::SENTRY],
            array_column($ready['detail']['triggered'] ?? [], 'cardId'),
            'rule 808.1.d.2 : le Deathknell est parti de la carte morte',
        );

        self::assertContains('chain:resolve_ability', array_column($steps, 'actionId'), 'rule 383.3');
        $resolve = $this->stepNamed($steps, 'chain:resolve_ability');
        self::assertSame(self::SENTRY, $resolve['detail']['cardId']);
        self::assertSame(['draw'], $resolve['detail']['steps'], '808.1.b.1 : l’effet du Deathknell');

        $after = $this->projection($client, $sessionId);
        // 429.2 — la carte est au Trash de son propriétaire, et la main a gagné la carte piochée.
        self::assertSame(
            [self::SENTRY],
            array_column($this->seat($after, 0)['trash'], 'cardId'),
            'rule 429.2',
        );
        self::assertCount(1, $after['seats'][0]['hand'], 'rule 414 : « Draw 1 »');
        self::assertSame(
            [],
            $this->seat($after, 0)['base']['permanents'] ?? [],
            'l’unité a quitté le Board',
        );
    }

    /**
     * **Un sujet filtré compare le coût imprimé de ce qui a déclenché** — `Lady of Luminosity` dit
     * « a spell with Energy cost 5 or more », et deux sorts du corpus l'encadrent.
     *
     * `Progress Day` coûte 6 Energy et la fait partir ; `Consult the Past` en coûte 4 et ne la fait
     * pas partir. C'est le seul contrôle qui prouve que le filtre est **évalué** plutôt que gardé :
     * un moteur qui l'ignorerait ferait piocher sur les deux.
     */
    public function test_a_filtered_subject_fires_above_the_threshold_and_not_below(): void
    {
        [$client, $sessionId] = $this->game($this->ladyBoard(), humanSeats: [0]);
        $client->loginUser($this->users[0]);

        $below = $this->drive($client, $sessionId, play: self::SMALL_SPELL);
        self::assertNotContains(
            'chain:resolve_ability',
            array_column($below, 'actionId'),
            '4 Energy : sous le seuil de 5, la Lady ne part pas',
        );

        $above = $this->drive($client, $sessionId, play: self::BIG_SPELL);
        self::assertContains(
            'chain:resolve_ability',
            array_column($above, 'actionId'),
            '6 Energy : au-dessus du seuil, elle part',
        );
        self::assertSame(self::LADY, $this->stepNamed($above, 'chain:resolve_ability')['detail']['cardId']);
    }

    /**
     * **La fenêtre de Reactions s'ouvre sur une capacité, exactement comme sur un sort** (337.4,
     * 359.3.c).
     *
     * La 337.2 ne s'applique pas — une capacité déclenchée n'est ni un Unit, ni un Gear, ni une
     * capacité qui Add — donc elle *lingers*, et les deux sièges ont l'occasion de répondre. Ce que
     * ce test isole est le moment intermédiaire : entre la finalisation et la résolution, la partie
     * attend un **siège**, et c'est celui qui contrôle la capacité (337.4).
     */
    public function test_a_finalized_ability_opens_the_reactions_window(): void
    {
        [$client, $sessionId] = $this->game($this->holdBoard(), humanSeats: [0]);
        $client->loginUser($this->users[0]);

        // Pas 1 : le Scoring Step, qui détecte. Pas 2 : la finalisation, par le moteur.
        $this->advance($client, $sessionId);
        $pending = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::None->value, $pending['awaiting']['kind'], 'rule 383.3 : Pending, sans devoir');
        self::assertTrue($pending['advance'], 'le moteur doit finaliser');

        $this->advance($client, $sessionId);

        $window = $this->projection($client, $sessionId);
        self::assertSame(AwaitingKind::Reaction->value, $window['awaiting']['kind'], 'rules 337.4 / 359.3.c');
        self::assertSame(0, $window['awaiting']['seat'], 'le contrôleur de la capacité');
        self::assertTrue($window['state']['closed'], 'rule 310.2');

        // « Passer est le seul geste offert » se lisait sur `legalActions` ; la sous-tranche 5.5 a
        // retiré le champ, et la MAIN le dit désormais carte par carte — aucune n'est offerte, donc
        // il ne reste que la passe, que le bouton de la tranche 3 compose (338.1.b).
        self::assertArrayNotHasKey('legalActions', $window, 'sous-tranche 5.5');
        $hand = $this->seat($window, 0)['hand'];
        self::assertNotSame([], $hand, 'le montage tient bien une carte à annoter');
        foreach ($hand as $card) {
            self::assertNotNull($card['unplayable'], 'rule 338.1 : rien d’autre que passer');
        }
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
     * Joue la carte demandée s'il y en a une, puis **déroule tout ce qui suit** et rend la suite des
     * pas du moteur.
     *
     * <a id="drive"></a>
     * **Elle boucle plutôt que de compter les pas d'avance**, et c'est un choix : un `pay` (445)
     * s'insère ou non selon le nombre de façons de payer, ce qui est une propriété du plateau et
     * non de ce qu'on mesure ici. Ce que le test asserte est la **suite des identifiants**, qui est
     * plus précise qu'un compte tout en restant lisible.
     *
     * @return list<array<string, mixed>> les pas rendus par `POST /advance`, dans l'ordre
     */
    private function drive(KernelBrowser $client, int $sessionId, ?string $play = null, ?string $location = null): array
    {
        if ($play !== null) {
            // <a id="compose"></a>
            // **L'identifiant est COMPOSÉ depuis la sous-tranche 5.5**, et l'APPELANT dit la
            // Location. Il était cherché dans `legalActions` ; ce champ n'est plus servi, et
            // composer est exactement ce que fait l'écran depuis la tranche 5.2 — `drag.js` connaît
            // la case sur laquelle on lâche la carte, ce test connaît son montage. Une unité porte
            // sa Location (355.2.a), un sort n'en porte aucune (« *For Units* »), et c'est la seule
            // chose qu'il faille savoir de la carte.
            $instanceId = sprintf('p0:%s:0', $play);
            $this->act($client, $sessionId, sprintf(
                'play:%s%s',
                $instanceId,
                $location === null ? '' : ':' . $location,
            ));
        }

        $steps = [];
        $sawTheChain = false;

        for ($guard = 0; $guard < 40; $guard++) {
            $projection = $this->projection($client, $sessionId);

            if ($projection['chain']['items'] !== []) {
                $sawTheChain = true;
            } elseif ($sawTheChain) {
                // 340.2 — la Chain s'est vidée : ce qu'on mesurait est fini, et dérouler le tour
                // entier ne ferait qu'ajouter des pas sans rapport.
                break;
            }

            // <a id="viewer-et-pas-liste"></a>
            // **`viewerSeat` a remplacé `legalActions !== []`, et il dit ce que la garde disait
            // vraiment.** Une liste vide signifiait « celui qui regarde n'est pas celui qu'on
            // attend » — c'est le cas des montages sans siège humain, où le compte connecté ne
            // tient rien et où poster rendrait `403 NOT_A_PLAYER`. La sous-tranche 5.5 a retiré le
            // champ ; le test lit désormais directement la question, au lieu d'en déduire la
            // réponse d'une liste.
            if ($projection['awaiting']['kind'] === AwaitingKind::Reaction->value
                && $projection['awaiting']['seat'] === 0
                && $projection['viewerSeat'] === 0) {
                $this->act($client, $sessionId, ChainProcess::PASS_PRIORITY);
                $steps[] = ['actionId' => ChainProcess::PASS_PRIORITY, 'rule' => '338.1.b', 'detail' => []];

                continue;
            }

            if ($projection['awaiting']['kind'] === AwaitingKind::Pay->value && $projection['viewerSeat'] !== null) {
                // 445.2.c / 164.2.a — payer, c'est taper, et l'identifiant se compose depuis la
                // rune qu'on choisit : la première encore prête, comme `runes.js` le ferait au clic.
                $this->act($client, $sessionId, 'add:exhaust:' . $this->firstReadyRune($projection));

                continue;
            }

            if ($projection['advance'] !== true) {
                break;
            }

            $step = $this->advance($client, $sessionId);
            if ($step === null) {
                break;
            }
            $steps[] = $step;
        }

        return $steps;
    }

    /**
     * L'instance de la première rune encore prête du siège 0 — de quoi composer un `add:exhaust:`.
     *
     * @param array<string, mixed> $projection
     */
    private function firstReadyRune(array $projection): string
    {
        foreach ($this->seat($projection, 0)['runes'] as $rune) {
            if ($rune['exhausted'] === false) {
                return (string) $rune['instanceId'];
            }
        }

        self::fail('rule 445 : le coût attend un paiement, et plus aucune rune n’est prête.');
    }

    /**
     * @param list<array<string, mixed>> $steps
     *
     * @return array<string, mixed>
     */
    private function stepNamed(array $steps, string $actionId): array
    {
        foreach ($steps as $step) {
            if ($step['actionId'] === $actionId) {
                return $step;
            }
        }

        self::fail(sprintf('No step "%s" among [%s].', $actionId, implode(', ', array_column($steps, 'actionId'))));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function advance(KernelBrowser $client, int $sessionId): ?array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful();

        $payload = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        return $payload['data']['step'] ?? null;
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

    /**
     * **Un plateau au Scoring Step, avec deux battlefields tenus par le siège 0.**
     *
     * `RiftboundGameSetup` les pose « contrôlés par personne » (190.2.b), donc un Hold n'arrive
     * jamais dans une partie neuve : il faut le monter, et c'est exactement ce que la roadmap
     * annonce (« sans combat, aucun battlefield ne change de mains »).
     */
    private function holdBoard(): Boardgame
    {
        $board = $this->board();
        $grove = new Battlefield($this->instance(0, self::GROVE, ZoneId::Battlefield), controllerIndex: 0);
        $tomb = new Battlefield($this->instance(0, self::TOMB, ZoneId::Battlefield), controllerIndex: 0);

        // **190.4.c / 323.5 — le contrôle a désormais besoin d'une occupation, et ce plateau n'en
        // avait pas.** Tant que la 323.5 était vide, deux battlefields contrôlés par le siège 0 sans
        // la moindre unité était un état que rien ne contredisait ; depuis la task-06 le premier
        // Cleanup en retire le contrôle — « *If a player has no Units at a Battlefield and the turn
        // is in an Open state, they lose Control … in the following cleanup* » — et le Hold ne
        // scorait plus rien. Le montage était faux, pas le test : une garnison est ce qui fait tenir
        // un battlefield, et la 1.12 est ce qui permet enfin de l'écrire.
        $grove->units->add($this->instance(0, self::SENTRY, ZoneId::Battlefield));
        $tomb->units->add($this->instance(0, self::SENTRY, ZoneId::Battlefield, copy: 1));

        $board->setBattlefields([$grove, $tomb]);
        $board->player(0)->hand->add($this->instance(0, self::SMALL_SPELL, ZoneId::Hand));
        // 315.2.b.2 — la prochaine tâche du tour est le Hold.
        $board->setPhase(Phase::Beginning, Step::Scoring);

        return $board;
    }

    /** Le Drake en main, et de quoi le payer puis payer un sort derrière. */
    private function drakeBoard(): Boardgame
    {
        $board = $this->board();
        foreach ([self::DRAKE, self::SMALL_SPELL, self::BIG_SPELL] as $cardId) {
            $board->player(0)->hand->add($this->instance(0, $cardId, ZoneId::Hand));
        }
        $this->runes($board, 12);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $this->tapEverything($board);

        return $board;
    }

    /** La Lady en Legend Zone (103) et les deux sorts qui encadrent son seuil. */
    private function ladyBoard(): Boardgame
    {
        $board = $this->board();
        $board->player(0)->legendZone->add($this->instance(0, self::LADY, ZoneId::LegendZone));
        foreach ([self::SMALL_SPELL, self::BIG_SPELL] as $cardId) {
            $board->player(0)->hand->add($this->instance(0, $cardId, ZoneId::Hand));
        }
        $this->runes($board, 12);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $this->tapEverything($board);

        return $board;
    }

    /**
     * `Watchful Sentry` sur le plateau, à Lethal Damage, et le tour posé au début de l'Awaken Phase.
     *
     * **Les dégâts sont posés à la main, et il n'y a pas d'autre façon** : rien n'en inflige en
     * partie réelle tant que la 355.8 n'a pas de producteur (`deal_damage` est écrit, testé, et
     * inatteignable depuis un sort). Ce que ce plateau met en place est l'état *après* une blessure,
     * pas la blessure — et c'est bien le Cleanup qui est éprouvé, pas ce qui l'a provoqué.
     *
     * La position du tour compte : la tâche de l'Awaken Phase (315.1.b) fait passer à la Beginning
     * Phase, donc **une transition de Phase** (319.2), donc un Cleanup — sans qu'aucune carte ne
     * soit jouée et sans qu'on demande quoi que ce soit à personne.
     */
    private function dyingSentryBoard(): Boardgame
    {
        $board = $this->board();
        $sentry = $this->instance(0, self::SENTRY, ZoneId::Base);
        // 142.4.b — 1 dégât sur 1 Might : Lethal.
        $sentry->markDamage(1);
        $board->player(0)->base->add($sentry);
        $board->setPhase(Phase::Awaken);

        return $board;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-trigger-http', 'Seat zero', 'Seat one', rngSeed: 4242);
        // 414.1.a — sans Main Deck, « draw 1 » ferait un Burn Out (414.4) et le test mesurerait
        // autre chose que ce qu'il annonce.
        for ($i = 0; $i < 8; $i++) {
            $board->player(0)->mainDeck->add($this->instance(0, self::SMALL_SPELL, ZoneId::MainDeck, 30 + $i));
            $board->player(1)->mainDeck->add($this->instance(1, self::SMALL_SPELL, ZoneId::MainDeck, 40 + $i));
        }
        $board->markMulliganed(0);
        $board->markMulliganed(1);

        return $board;
    }

    private function runes(Boardgame $board, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $board->player(0)->base->add($this->instance(0, self::MIND_RUNE, ZoneId::Base, 100 + $i));
        }
    }

    /**
     * **164.2.a / 445.2.c — le siège a DÉJÀ épuisé ses runes**, comme un joueur le fait avant de
     * poser.
     *
     * <a id="deja-tape"></a>
     * Ce que la sous-tranche 5.1.3 de la task-19 rend nécessaire : une carte posée sur un Rune Pool
     * qui ne couvre pas son coût reste **Pending** (445), alors que ces tests-ci mesurent les
     * déclenchements de la 383 et pas le paiement. C'est le VRAI geste — `AddAbilities`, le service
     * que `POST /action` traverse —, jamais un pool posé à la main.
     *
     * **Après `openMainPhase()`, et jamais avant** : la 316.3 vide le Rune Pool à l'entrée en Main
     * Phase, donc taper d'abord ne laisserait rien.
     *
     * La première rune est **recyclée** (164.2.b) parce que `Progress Day` demande 1 Power Mind
     * (163.2.a) et qu'un épuisement ne rend que de l'Energy (164.2.a) ; elle quitte le plateau par
     * la 417.1.b, ce que les onze autres compensent largement.
     */
    private function tapEverything(Boardgame $board): void
    {
        // Construit à la main plutôt que pris au conteneur : ce montage court **avant**
        // `createClient()`, et amorcer le noyau plus tôt le ferait lever. Le `Cleanup` qu'il
        // demande est inerte ici — la Base ne porte que des runes, qu'aucune règle ne condamne.
        $adds = new AddAbilities(new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer())));

        foreach ($board->player(0)->base->cards() as $index => $rune) {
            if ($index === 0) {
                $adds->recycle($board, 0, $rune->instanceId, self::MIND_DOMAIN);

                continue;
            }

            $adds->exhaust($board, 0, $rune->instanceId, AddAbility::ruleGrantedRuneEnergy());
        }
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    /**
     * @param list<int> $humanSeats les sièges tenus par un compte ; les autres sont CPU
     *
     * @return array{KernelBrowser, int}
     */
    private function game(Boardgame $board, array $humanSeats): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        // Un compte est nécessaire même dans une partie tout CPU : lire est public, avancer écrit.
        $user = (new User())
            ->setEmail(sprintf('trigger-%d@example.test', random_int(1, 999999999)))
            ->setUsername(sprintf('trigger-%d', random_int(1, 999999999)))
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
                // `.agent/database.md` — un siège CPU nomme toujours la stratégie qui répondra.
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
        $wanted = [
            self::GROVE, self::TOMB, self::DRAKE, self::LADY,
            self::BIG_SPELL, self::SMALL_SPELL, self::MIND_RUNE,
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
