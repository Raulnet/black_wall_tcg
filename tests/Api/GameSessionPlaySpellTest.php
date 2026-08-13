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
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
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

    /** `Abandon` — un sort que ce moteur ne sait PAS exécuter : il contre, et il Predict. */
    private const UNPLAYABLE_SPELL = 'unl-131-219';

    private const FURY_RUNE = 'ogn-007-298';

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
     * de Chain Item, la fenêtre de la 359.3.c, l'exécution de la 413, et le Trash de la 359.3.d.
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
        self::assertSame(
            [ChainProcess::PASS_PRIORITY],
            array_column($projection['legalActions'], 'id'),
            'rule 338.1 : passer est le seul geste que ce moteur offre ici',
        );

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
        // Deux cartes en main au départ, une jouée, deux piochées : la 413 a bien fait « Draw 2 »,
        // et le compte le dit sans ambiguïté puisque la carte jouée, elle, est au Trash.
        self::assertCount(3, $projection['seats'][0]['hand'], 'rule 413 : « Draw 2 »');
        self::assertSame(4, $this->seat($projection, 0)['mainDeckCount'], 'six moins les deux piochées');
        self::assertSame(
            AwaitingKind::Discretionary->value,
            $projection['awaiting']['kind'],
            'rule 410.1 : la Main Phase reprend',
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
        self::assertSame(
            ['play:p0:' . self::SPELL . ':0'],
            array_values(array_filter(
                array_column($projection['legalActions'], 'id'),
                static fn (string $id): bool => str_starts_with($id, 'play:'),
            )),
            'un seul des deux sorts en main est offert',
        );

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
     */
    public function test_the_turn_takes_no_task_while_a_spell_waits_on_the_chain(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->users[0]);
        $this->act($client, $sessionId, 'play:p0:' . self::SPELL . ':0');

        $projection = $this->projection($client, $sessionId);

        self::assertFalse($projection['advance'], 'rule 336 : le moteur n’a rien à faire, on attend un siège');
        self::assertSame('main', $projection['turn']['phase'], 'la phase n’a pas bougé');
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
     * @return array{KernelBrowser, int}
     */
    private function game(): array
    {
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

        $board = $this->board();

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->rngSeed)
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
     * Un plateau à sa Main Phase ouverte : deux sorts en main, quatre runes Fury prêtes, et de quoi
     * piocher.
     *
     * **Quatre runes exactement**, parce que `Consult the Past` coûte 4 Energy : il n'y a alors
     * qu'une façon de payer (les épuiser toutes), donc la 444 ne pose aucune question et le jeu du
     * sort reste **un** pas. Ce fichier éprouve la fenêtre de la 359.3.c, pas la Decision Request
     * du paiement, qui a ses propres tests.
     */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-spell-http', 'Seat zero', 'Seat one', rngSeed: 909);

        foreach ([self::SPELL, self::UNPLAYABLE_SPELL] as $cardId) {
            $board->player(0)->hand->add($this->instance(0, $cardId, ZoneId::Hand));
        }

        for ($i = 0; $i < 4; $i++) {
            $board->player(0)->base->add($this->instance(0, self::FURY_RUNE, ZoneId::Base, $i));
        }

        // 413.1.a — piocher prend du dessus du Main Deck : sans cartes dedans, « Draw 2 » ferait
        // un Burn Out (413.4) et ce test mesurerait autre chose que ce qu'il annonce.
        for ($i = 0; $i < 6; $i++) {
            $board->player(0)->mainDeck->add($this->instance(0, self::SPELL, ZoneId::MainDeck, 10 + $i));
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
