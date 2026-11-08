<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Step;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **`[Temporary]` (816) sur le chemin HTTP** — un permanent qui meurt au Beginning Phase de son
 * contrôleur, par le **vrai** chemin : `POST /api/sessions/{id}/advance` en boucle, un snapshot par
 * pas, exactement ce qu'un navigateur fait.
 *
 * ```
 * 816.1.b. It is functionally short for "At the start of this permanent's controller's Beginning
 *          Phase, before scoring, kill this."
 * 816.1.c. The Trigger Condition is the controller of the permanent's Beginning Phase starting.
 * 315.2.a.1. Game effects take place.
 * ```
 *
 * <a id="plateau-monte"></a>
 * ## Le plateau est monté à la main, et le motif est mesuré
 *
 * Les sept cartes du corpus qui impriment `[Temporary]` sont dans **une** liste sur 36
 * (`.agent/mesures.md#duree-cpu-57`), et aucune n'est atteignable par une suite de gestes courte :
 * il faudrait qu'un siège la joue, puis qu'un tour entier passe. Le montage pose donc l'objet là où
 * la 141.1.a.1 le met, et la boucle d'`advance()` fait le reste — c'est le précédent de
 * `GameSessionEmpowerTest` `#plateau-monte` mot pour mot.
 *
 * <a id="ce-quil-prouve"></a>
 * ## Ce qu'il prouve, et que trois tests unitaires ne prouvent pas ensemble
 *
 * Que la chaîne entière tient : la tâche `BeginningEffects` **crie** (315.2.a.1), le détecteur
 * **synthétise** la capacité que nul artefact ne porte (816.1.b), la Chain la **finalise** puis
 * ouvre sa fenêtre (383.3, 359.3.c), `EffectExecutor` la **résout** par `Game/Action/Kill`
 * (429.1.a.1), et le permanent est au Trash. Chaque maillon a son test ; celui-ci est le seul à
 * dire qu'ils sont branchés.
 */
final class GameSessionTemporaryTest extends WebTestCase
{
    /** Un Sprite : la carte token du corpus qui imprime `[Temporary]` (187, 816.1.a). */
    private const TEMPORARY = 'ogn-274-298';

    /** Une unité ordinaire, la contre-épreuve : elle survit au même début de phase. */
    private const ORDINAIRE = 'ogn-096-298';

    /** @var list<User> */
    private array $users = [];

    /**
     * **Le permanent meurt, et il meurt au Beginning Phase de SON contrôleur.**
     *
     * C'est la 816.1.b jouée de bout en bout. La contre-épreuve est dans le même test plutôt que
     * dans un second : sans elle, « le Sprite est au Trash » se lirait aussi bien « ce début de
     * phase tue tout le monde ».
     */
    public function test_a_temporary_permanent_dies_at_its_controllers_beginning_phase(): void
    {
        [$client, $sessionId] = $this->game();

        $this->advanceUntilSettled($client, $sessionId);

        $base = $this->baseCardIds($client, $sessionId, seat: 0);

        self::assertNotContains(self::TEMPORARY, $base, 'rule 816.1.b: kill this');
        self::assertContains(self::ORDINAIRE, $base, 'la contre-épreuve : elle, elle survit');
    }

    /**
     * **La 816.1.b passe par la CHAIN, jamais par un Kill direct** (816.1, ⚖️ n°2).
     *
     * « *Temporary is a **Triggered Ability** keyword* » : l'item traverse donc la 383 comme
     * n'importe quel déclenchement, et le journal de pas le montre — un pas de détection, puis la
     * fenêtre de la 359.3.c, puis la résolution. Un Kill posé par la tâche du tour aurait tué la
     * même carte **sans** que rien de tout ça n'existe, et aucun `[Deathknell]` n'aurait pu répondre.
     */
    public function test_the_kill_goes_through_the_chain_and_opens_its_window(): void
    {
        [$client, $sessionId] = $this->game();

        $vus = [];
        for ($i = 0; $i < 60; ++$i) {
            $step = $this->advanceOnce($client, $sessionId);
            if ($step === null) {
                break;
            }
            $vus[] = $step;
        }

        self::assertContains('chain:resolve', $vus, 'rule 340.1: la capacité RÉSOUT sur la Chain');
        self::assertContains(
            'chain:pass_priority',
            $vus,
            'rule 359.3.c: la fenêtre de Reactions a bien été ouverte',
        );
    }

    /**
     * **Le permanent est au TRASH, et il y est par la 429** — pas effacé.
     *
     * `Game/Action/Kill` est l'unique implémentation des deux causes de la 429.1.a, donc un
     * `[Deathknell]` de la carte tuée partirait (808.1.d.2) et un token cesserait d'exister
     * (186.1). Vérifier la zone d'arrivée est ce qui distingue « le moteur a tué » de « le moteur a
     * retiré ».
     */
    public function test_the_dead_permanent_is_in_the_trash(): void
    {
        [$client, $sessionId] = $this->game();

        $this->advanceUntilSettled($client, $sessionId);

        $state = $this->state($client, $sessionId);
        $trash = array_column($state['players'][0]['trash']['cards'] ?? [], 'cardId');

        self::assertContains(self::TEMPORARY, $trash, 'rule 429.1.a.1');
    }

    /**
     * **DEUX Temporary du même siège ouvrent `order_triggers`** (383.3.d) — et c'est le premier
     * occupant RÉEL de cette attente depuis qu'elle a un producteur (task-40, tranche 2b).
     *
     * `src/Plugin/Riftbound/.agent/plateau.md#ordonner-des-declenchements` mesurait **210 parties sur six appariements,
     * ZÉRO `order_triggers`** : aucun deck du corpus n'amène deux déclenchements d'un même siège sur
     * un même fait. `[Temporary]` en amène deux dès qu'un siège contrôle deux permanents temporaires,
     * ce qui est exactement ce que la 383.3.d décrit — « *the player that controls the Abilities
     * selects the order to place them on the Chain* ».
     */
    public function test_two_temporary_permanents_of_one_seat_ask_for_their_order(): void
    {
        [$client, $sessionId] = $this->game(static function (Boardgame $board): void {
            $board->player(0)->base->add(new CardInstance(
                'p0:' . self::TEMPORARY . ':1',
                self::TEMPORARY,
                0,
                0,
                ZoneId::Base,
            ));
        });

        $awaiting = null;
        for ($i = 0; $i < 60; ++$i) {
            $projection = $this->projection($client, $sessionId);
            if (($projection['awaiting']['kind'] ?? null) === 'order_triggers') {
                $awaiting = $projection['awaiting'];
                break;
            }
            if ($this->advanceOnce($client, $sessionId) === null) {
                break;
            }
        }

        self::assertNotNull($awaiting, 'rule 383.3.d: deux capacités d’un même siège, un ordre à choisir');
        self::assertSame(0, $awaiting['seat'], '383.3.d.1 — le contrôleur des deux');
        self::assertCount(2, $awaiting['detail']['triggers'] ?? [], 'le lot, et rien d’autre');
    }

    private function advanceUntilSettled(KernelBrowser $client, int $sessionId): void
    {
        for ($i = 0; $i < 60; ++$i) {
            if ($this->advanceOnce($client, $sessionId) === null) {
                return;
            }
        }

        self::fail('la partie n’a pas fini de s’avancer en 60 pas — un gel ?');
    }

    /** Un pas, et son identifiant — `null` quand le moteur n'a plus rien à faire seul. */
    private function advanceOnce(KernelBrowser $client, int $sessionId): ?string
    {
        $projection = $this->projection($client, $sessionId);
        if (($projection['advance'] ?? false) !== true) {
            return null;
        }

        $client->loginUser($this->users[0]);
        $client->request(
            'POST',
            sprintf('/api/sessions/%d/advance', $sessionId),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['seq' => $this->sequence($client, $sessionId)], \JSON_THROW_ON_ERROR),
        );

        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        \assert(is_array($payload));

        // `actionId` — un pas de moteur est NARRÉ, jamais rejouable (`RiftboundAdvanceSession`).
        return is_array($payload['data'] ?? null) && is_string($payload['data']['step']['actionId'] ?? null)
            ? $payload['data']['step']['actionId']
            : null;
    }

    /** @return list<string> */
    private function baseCardIds(KernelBrowser $client, int $sessionId, int $seat): array
    {
        $state = $this->state($client, $sessionId);

        return array_column($state['players'][$seat]['base']['cards'] ?? [], 'cardId');
    }

    /** @return array<string, mixed> */
    private function state(KernelBrowser $client, int $sessionId): array
    {
        $data = $this->read($client, $sessionId);
        \assert(is_array($data['state']));

        return $data['state'];
    }

    /** @return array<string, mixed> */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $data = $this->read($client, $sessionId);
        \assert(is_array($data['projection']));

        return $data['projection'];
    }

    private function sequence(KernelBrowser $client, int $sessionId): int
    {
        return (int) ($this->projection($client, $sessionId)['seq'] ?? 0);
    }

    /** @return array<string, mixed> */
    private function read(KernelBrowser $client, int $sessionId): array
    {
        $client->loginUser($this->users[0]);
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));

        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        \assert(is_array($payload) && is_array($payload['data']));

        return $payload['data'];
    }

    /**
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(?callable $extra = null): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        $this->users = [];
        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('temporary-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('temporary-%d-%d', $position, random_int(1, 999999999)))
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

    /**
     * Le plateau monté à la main — voir `#plateau-monte`.
     *
     * Il est posé **au Beginning Step** du siège 0, c'est-à-dire juste avant la tâche que la
     * 315.2.a.1 rend Outstanding : le premier `advance()` la joue, donc le cri part au pas suivant
     * le montage plutôt qu'après un tour entier.
     */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-temporary-http', 'Seat zero', 'Seat one', rngSeed: 57);

        $board->player(0)->base->add(new CardInstance(
            'p0:' . self::TEMPORARY . ':0',
            self::TEMPORARY,
            0,
            0,
            ZoneId::Base,
        ));
        $board->player(0)->base->add(new CardInstance(
            'p0:' . self::ORDINAIRE . ':0',
            self::ORDINAIRE,
            0,
            0,
            ZoneId::Base,
        ));

        // 432 — un Main Deck NON VIDE, et ce n'est pas du décor : la Draw Phase de ce tour vide un
        // deck de zéro carte, ce qui déclenche un **Burn Out** (432.2) dont la 432.1.b recycle le
        // Trash dans le Main Deck. Le Sprite tué y repartait donc, puis revenait EN MAIN au tirage
        // suivant — le test lisait « il n'est pas au Trash » et avait raison, pour une raison qui
        // n'a rien à voir avec la 816.
        for ($i = 0; $i < 4; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance(
                sprintf('p0:%s:deck%d', self::ORDINAIRE, $i),
                self::ORDINAIRE,
                0,
                0,
                ZoneId::MainDeck,
            ));
        }

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Beginning, Step::Beginning);

        return $board;
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $wanted = [self::TEMPORARY, self::ORDINAIRE];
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
