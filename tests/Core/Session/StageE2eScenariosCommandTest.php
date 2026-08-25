<?php

declare(strict_types=1);

namespace App\Tests\Core\Session;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Repository\GameRepository;
use App\Repository\GameSessionRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `app:e2e:stage` — la production des plateaux pré-montés (task-22).
 *
 * Ce que ces tests gardent n'est pas « la commande tourne » : c'est que ses **trois issues** sont
 * distinctes et qu'aucune ne se transforme en une autre en silence. Un scénario déjà monté est
 * sauté, un scénario modifié est refusé, un `expect` faux fait échouer la production **au moment
 * où il devient faux** — c'est le point du mécanisme (⚖️ de la task-22), pas une précaution.
 *
 * <a id="ses-decks"></a>
 * **Ils créent leurs propres listes**, comme tous les tests de partie de ce dépôt : `make db-test`
 * n'importe pas les decks (`Makefile`, « la seule différence de contenu entre les deux bases »),
 * et un scénario résout ses listes par leur NOM. Chaque test écrit donc son scénario dans un
 * dossier temporaire, en nommant les listes qu'il vient de créer — ce qui est aussi ce qui rend
 * ces tests indépendants du corpus de scénarios suivis.
 *
 * <a id="son-slug"></a>
 * **Chaque test tire un slug**, et ce n'est pas une coquetterie : l'idempotence de la commande se
 * lit sur l'étiquette du siège en base (`StagedScenario` `#etiquette`), donc deux tests qui
 * partageraient un slug se verraient l'un l'autre — le second refuserait « une partie porte déjà
 * cette étiquette » sans que rien de ce qu'il éprouve n'ait été exercé.
 */
final class StageE2eScenariosCommandTest extends KernelTestCase
{
    /** @var list<int> */
    private array $deckIds = [];

    /** @var list<string> */
    private array $slugs = [];

    private string $directory = '';

    private string $manifest = '';

    protected function setUp(): void
    {
        $root = sys_get_temp_dir() . '/e2e-stage-' . bin2hex(random_bytes(6));
        $this->directory = $root . '/scenarios';
        mkdir($this->directory, 0o775, true);
        // **Le manifeste vit à CÔTÉ du dossier de scénarios, jamais dedans**, et ce n'est pas du
        // rangement : le premier montage l'a écrit dans le même dossier et le second passage l'a
        // lu comme un scénario de plus (« "seed" entier obligatoire »). Les défauts de la commande
        // les séparent déjà (`tests/js/e2e/scenarios/` et `var/`) ; le test doit les séparer aussi.
        $this->manifest = $root . '/manifest.json';
    }

    protected function tearDown(): void
    {
        if (static::$kernel !== null) {
            $this->purge();
        }

        $root = \dirname($this->directory);
        foreach ([$this->directory . '/*', $root . '/*.json'] as $pattern) {
            foreach (glob($pattern) ?: [] as $file) {
                unlink($file);
            }
        }
        @rmdir($this->directory);
        @rmdir($root);

        $this->deckIds = [];
        $this->slugs = [];

        parent::tearDown();
    }

    /**
     * **Le cas nominal, et il affirme quatre choses en une** : la commande monte, le manifeste
     * nomme l'état, le rang qu'il porte est un snapshot que le moteur a écrit, et le siège humain
     * tient le compte des fixtures.
     *
     * Ce dernier point est la décision de la task-22 : `.agent/routing.md` écrit « le joueur ne
     * s'envoie pas », mais cette règle garde le chemin HTTP. Sans compte sur le siège, le plateau
     * pré-monté serait regardable et jamais jouable — le `POST /rollback` d'un parcours exige un
     * compte **et** un siège.
     */
    public function test_it_stages_a_scenario_and_writes_the_manifest(): void
    {
        $slug = $this->scenario();

        $tester = $this->stage();

        self::assertSame(0, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('monté', $tester->getDisplay());

        $manifest = $this->readManifest();
        self::assertArrayHasKey($slug, $manifest['states']);

        $state = $manifest['states'][$slug];
        self::assertSame(0, $state['seatIndex']);
        self::assertGreaterThan(0, $state['sequence'], 'un état nommé au rang 0 serait le montage, pas un pas joué');

        // Le rang du manifeste désigne un snapshot RÉEL : c'est ce qui distingue un état produit en
        // jouant d'un état qu'on aurait fabriqué.
        $session = $this->session($state['sessionId']);
        self::assertNotNull(
            $this->entityManager()->getRepository(GameSnapshot::class)
                ->findOneBy(['session' => $session, 'sequence' => $state['sequence']]),
        );

        $seats = $session->getSeats()->toArray();
        usort($seats, static fn (GameSessionSeat $a, GameSessionSeat $b): int => $a->getPosition() <=> $b->getPosition());

        self::assertSame(SeatController::Human, $seats[0]->getController());
        self::assertSame('player', $seats[0]->getUser()?->getUsername());
        self::assertNull($seats[1]->getUser(), 'un siège CPU n’a pas la question');
    }

    /**
     * **Un second passage saute**, et ne monte pas une seconde partie.
     *
     * C'est l'idempotence, et la seconde assertion compte autant que la première : un « sauté »
     * affiché au-dessus d'une partie de plus serait pire qu'un rejeu franc.
     */
    public function test_a_second_pass_skips_without_playing_again(): void
    {
        $slug = $this->scenario();

        $first = $this->stage();
        self::assertSame(0, $first->getStatusCode(), $first->getDisplay());

        $second = $this->stage();

        self::assertSame(0, $second->getStatusCode(), $second->getDisplay());
        self::assertStringContainsString('sauté', $second->getDisplay());
        self::assertCount(1, $this->sessionsLabelled($slug));
    }

    /**
     * **Un scénario modifié est refusé, et le message dit quoi faire.**
     *
     * Une partie jouée ne se rejoue pas par-dessus : le refus renvoie à `make db-e2e`, qui est un
     * geste explicite, plutôt que d'écraser en silence l'état qu'un parcours reprend peut-être.
     */
    public function test_a_changed_scenario_is_refused_and_names_the_rebuild(): void
    {
        $slug = $this->scenario();

        self::assertSame(0, $this->stage()->getStatusCode());

        $this->scenario($slug, ['seed' => 999]);
        $tester = $this->stage();

        self::assertSame(1, $tester->getStatusCode());
        self::assertStringContainsString('make db-e2e', $tester->getDisplay());
        self::assertCount(1, $this->sessionsLabelled($slug), 'le refus a quand même monté une partie');
    }

    /**
     * **Un `expect` faux fait échouer la production**, en nommant le checkpoint, l'attendu et le
     * constaté.
     *
     * C'est la raison d'être des checkpoints : un moteur qui déplace la partie doit faire rougir
     * `make db-e2e` au moment où il la déplace, et non laisser un parcours rougir une semaine plus
     * tard sur un état qui n'est plus celui que son nom promet.
     */
    public function test_a_false_expectation_stops_the_production(): void
    {
        $slug = $this->scenario(null, ['expect' => ['awaiting.seat' => 7]]);

        $tester = $this->stage();

        self::assertSame(1, $tester->getStatusCode());
        $display = $tester->getDisplay();
        self::assertStringContainsString($slug, $display);
        self::assertStringContainsString('awaiting.seat', $display);
        self::assertStringContainsString('attendu 7', $display);
        self::assertFileDoesNotExist($this->manifest, 'un manifeste écrit après un refus nommerait un état non produit');
    }

    /**
     * Écrit (ou réécrit) le scénario du test et rend son slug.
     *
     * @param array<string, mixed> $overrides `seed`, ou `expect` pour remplacer le bloc d'attentes
     */
    private function scenario(?string $slug = null, array $overrides = []): string
    {
        $slug ??= 'stage-' . bin2hex(random_bytes(5));
        if (!\in_array($slug, $this->slugs, true)) {
            $this->slugs[] = $slug;
        }

        $decks = $this->decks();

        $payload = [
            'seed' => $overrides['seed'] ?? 22001,
            'decks' => $decks,
            'seats' => [
                ['controller' => 'human', 'user' => 'player'],
                ['controller' => 'cpu'],
            ],
            'script' => [
                ['advance' => 40],
                ['act' => ['seat' => 0, 'action' => 'declared:none']],
                ['advance' => 400],
                ['checkpoint' => [
                    'name' => $slug,
                    'seat' => 0,
                    // **Ce que ces tests éprouvent est le MÉCANISME, pas la partie** : ils
                    // affirment donc ce qui tient quelle que soit la liste — la projection est
                    // celle du siège nommé, et `advance: 400` s'est arrêté parce que le moteur
                    // n'a plus rien à faire seul.
                    //
                    // **Il affirmait `awaiting.seat => 0` jusqu'à la task-24**, sur le motif
                    // « `advance` s'arrête parce qu'on attend le siège 0, et c'est vrai des deux
                    // issues » — un renseignement payé le jour où le checkpoint avait refusé : sur
                    // ces listes minuscules, le tour du siège humain s'ouvre sur un **Showdown** et
                    // non sur une Main Phase nue. Le Smart Pass du Showdown a rendu ce motif faux
                    // le 2026-08-25 : le moteur passe désormais pour un siège qui n'a rien à jouer,
                    // donc la partie roule jusqu'au bout (`lifecycle: finished`, ces decks font
                    // quatre cartes) et plus personne n'est attendu. Le checkpoint l'a dit en
                    // refusant, ce qui est exactement l'ordre dans lequel on veut l'apprendre.
                    'expect' => $overrides['expect'] ?? ['viewerSeat' => 0, 'advance' => false],
                ]],
            ],
        ];

        file_put_contents(
            $this->directory . '/' . $slug . '.json',
            (string) json_encode($payload, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES),
        );

        return $slug;
    }

    private function stage(): CommandTester
    {
        $application = new Application(static::bootKernel());
        $tester = new CommandTester($application->find('app:e2e:stage'));
        $tester->execute([
            '--scenarios' => $this->directory,
            '--manifest' => $this->manifest,
        ]);

        return $tester;
    }

    /** @return array{scenarios: array<string, mixed>, states: array<string, array{sessionId: int, sequence: int, seatIndex: int}>} */
    private function readManifest(): array
    {
        self::assertFileExists($this->manifest);

        /** @var array{scenarios: array<string, mixed>, states: array<string, array{sessionId: int, sequence: int, seatIndex: int}>} $payload */
        $payload = json_decode((string) file_get_contents($this->manifest), true);

        return $payload;
    }

    /**
     * Deux listes minimales, créées une fois par test et réutilisées — voir « [ses decks](#ses-decks) ».
     *
     * @return list<string>
     */
    private function decks(): array
    {
        if ($this->deckIds !== []) {
            return array_map(
                fn (int $id): string => (string) $this->entityManager()->getRepository(Deck::class)->find($id)?->getName(),
                $this->deckIds,
            );
        }

        $entityManager = $this->entityManager();
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        $cards = $entityManager->createQueryBuilder()
            ->select('c')->from(CardRiftbound::class, 'c')
            ->orderBy('c.originId', 'ASC')->setMaxResults(12)
            ->getQuery()->getResult()
        ;

        if (\count($cards) < 12) {
            self::markTestSkipped('Not enough Riftbound cards in the database — run `make db-test` first.');
        }

        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        if ($users->findOneBy(['username' => 'player']) === null) {
            self::markTestSkipped('No `player` account — run `make db-test` first.');
        }

        $names = [];
        foreach ([0, 1] as $seat) {
            $deck = (new Deck())
                ->setName(sprintf('Stage test %d %s', $seat, uniqid()))
                ->setGame($game)
            ;

            $sections = [
                'legend' => [$cards[0]],
                'champion' => [$cards[1]],
                'battlefield' => [$cards[2], $cards[3], $cards[4]],
                'main' => [$cards[5], $cards[6], $cards[7], $cards[8]],
                'rune' => [$cards[9], $cards[10], $cards[11]],
            ];

            foreach ($sections as $section => $sectionCards) {
                foreach ($sectionCards as $card) {
                    $line = (new DeckCard())->setCard($card)->setSection($section)->setQuantity(1);
                    $deck->addDeckCard($line);
                    $entityManager->persist($line);
                }
            }

            $entityManager->persist($deck);
            $entityManager->flush();

            $this->deckIds[] = (int) $deck->getId();
            $names[] = (string) $deck->getName();
        }

        return $names;
    }

    /** @return list<GameSession> */
    private function sessionsLabelled(string $slug): array
    {
        return $this->entityManager()->createQuery(
            'SELECT s FROM ' . GameSession::class . ' s JOIN s.seats seat WHERE seat.displayName = :name',
        )->setParameter('name', sprintf('e2e:stage:%s 0', $slug))->getResult();
    }

    private function session(int $id): GameSession
    {
        $sessions = static::getContainer()->get(GameSessionRepository::class);
        \assert($sessions instanceof GameSessionRepository);

        $session = $sessions->find($id);
        self::assertNotNull($session);

        return $session;
    }

    /**
     * Le ménage du test, et il n'est pas une entorse à « ne rien élaguer » : ces lignes-ci sont
     * celles que le test vient d'écrire dans la base de TEST, et la même discipline vaut pour
     * `GameSessionControllerTest`. Ce que la task-22 interdit est qu'une **production** supprime,
     * et elle n'en supprime aucune.
     */
    private function purge(): void
    {
        $entityManager = $this->entityManager();

        foreach ($this->slugs as $slug) {
            foreach ($this->sessionsLabelled($slug) as $session) {
                $id = $session->getId();
                foreach (['GameSnapshot s WHERE s.session', 'GameSessionSeat s WHERE s.session'] as $target) {
                    $entityManager->createQuery(sprintf('DELETE FROM App\Core\Session\Entity\%s = :id', $target))
                        ->setParameter('id', $id)->execute();
                }
                $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\SessionDecision d WHERE d.session = :id')
                    ->setParameter('id', $id)->execute();
                $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSession s WHERE s.id = :id')
                    ->setParameter('id', $id)->execute();
            }
        }

        foreach ($this->deckIds as $deckId) {
            $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\DeckCard dc WHERE dc.deck = :id')
                ->setParameter('id', $deckId)->execute();
            $entityManager->createQuery('DELETE FROM App\Core\Deck\Entity\Deck d WHERE d.id = :id')
                ->setParameter('id', $deckId)->execute();
        }
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
