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
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Le Chosen Champion joué depuis sa zone, de bout en bout sur le chemin HTTP** — la seconde
 * origine du Process of Play (sous-tranche 5.1.4 de la task-19).
 *
 * ```
 * 420.1.a. By default, a player can only Play cards from their hand or their Chosen Champion zone.
 * 108.3.d. The Chosen Champion can be played from here as normal, following the rules of Playing a
 *          Card.
 * ```
 *
 * <a id="pourquoi-http"></a>
 * **Ce que ce fichier tient et qu'aucun test unitaire ne tient** : la chaîne entière — l'offre
 * (`RiftboundPlayableCards` balaie les deux zones), la projection (le champion est une carte
 * décrite, donc son `instanceId` existe pour composer l'action), le Process of Play, et le
 * **journal**, qui est le seul endroit où « il a joué son champion » se distingue après coup de
 * « il a joué une copie de son champion » — la 103.3.a.3 faisant de toute copie au main deck un
 * Chosen Champion elle aussi, le nom de la carte ne le dit pas.
 *
 * <a id="corpus"></a>
 * **La carte est celle du corpus, et c'est la moitié du test** : `Nocturne, Horrifying` est l'un des
 * **deux** noms de Champion que le compilateur accepte, son coût (4 Energy, 1 Power Chaos) vient de
 * l'entité, et son unique capacité écoute `card_seen_while_looking`, que rien n'émet — un
 * déclencheur inerte, donc « exécutable sans rien exécuter » (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`,
 * cas 1 : la capacité est inerte et la carte redevient jouable, son `[Ganking]` étant une pure
 * permission de Move).
 *
 * <a id="pas-jinx"></a>
 * **C'était `Jinx, Rebel` (ogn-202-298) jusqu'au 2026-08-24**, et le remplacement est le résultat de
 * la tranche 7b : Jinx écoutait `card_discarded`, la 7b a écrit le handler `discard` (423) et son
 * émetteur, donc son déclencheur n'est plus inerte et son effet n'est pas exécutable — la carte est
 * retournée au refus. Le compte de Champions exécutables passe de **8 / 4 noms** à **6 / 3**.
 *
 * <a id="pas-hwei"></a>
 * **Et c'était `Hwei, Brooding Painter` (unl-080-219) jusqu'au 2026-08-25**, sorti par le MÊME
 * mouvement une task plus loin : la task-37 donne son émetteur à `move_completed` (455), donc le
 * « *When I move…* » de Hwei cesse d'être inerte et son effet n'est pas exécutable. C'est la
 * seconde fois que ce fichier change de champion pour la raison qu'`EventProducer` `#vacuite`
 * annonce — une carte exécutable *par vacuité* le reste jusqu'au jour où l'événement qu'elle écoute
 * gagne un producteur. Les Champions exécutables passent de **3 cartes / 3 noms** à **2 / 2**
 * (`Nocturne, Horrifying`, chaos ; `Garen, Rugged`, body).
 */
final class GameSessionChosenChampionTest extends WebTestCase
{
    /** `Nocturne, Horrifying` — 4 Energy + 1 Power Chaos, exécutable. Voir `#corpus` et `#pas-hwei`. */
    private const CHAMPION = 'ogn-194-298';

    /** Le domaine du Power ci-dessus : un Recycle ne donne du Power que de sa couleur (164.2.b). */
    private const CHAOS = 'chaos';

    /** @var list<int> */
    private array $userIds = [];

    private ?User $seatZero = null;

    /**
     * **108.3.e — le champion est servi comme une carte, aux deux sièges, et le sien seul dit
     * s'il est jouable.**
     *
     * C'est ce qui rend le geste possible, et c'est **tout** ce qui le rend possible depuis la
     * sous-tranche 5.5 : sans `instanceId`, le navigateur n'a rien à mettre dans l'identifiant
     * qu'il **compose** (`play:{instance}:{location}`, 355.2), et plus aucune liste ne le lui
     * souffle.
     *
     * <a id="offert-par-unplayable"></a>
     * La dernière assertion cherchait `play:p0:…:0:base` dans `legalActions` ; le champ n'est plus
     * servi, et la même vérité se lit une ligne plus haut, sur le champ qui reste :
     * `unplayable: null` **est** la façon dont la réponse dit « le moteur l'offre » (`champion`
     * `#champion-unplayable`). Que l'identifiant composé soit celui que le moteur accepte est
     * éprouvé par le test suivant, qui le poste — la preuve est un geste plutôt qu'une lecture,
     * ce qui est exactement le déplacement que 5.5 opère. La forme de l'offre elle-même
     * (`play:` avec sa Location pour une unité) est descendue en test unitaire,
     * `RiftboundSeatOfferTest`.
     */
    public function test_the_champion_is_served_as_a_card_and_offered_to_its_seat(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        $projection = $this->projection($client, $sessionId);

        self::assertSame(
            'p0:'.self::CHAMPION.':0',
            $projection['seats'][0]['champion']['instanceId'],
            '108.3.e — l’instance que l’action nommera',
        );
        self::assertNull(
            $projection['seats'][0]['champion']['unplayable'],
            'le moteur l’offre, donc `unplayable` vaut null et jamais un objet',
        );
        self::assertArrayNotHasKey(
            'unplayable',
            $projection['seats'][1]['champion'],
            'la question n’a pas été posée pour l’autre siège',
        );

        self::assertArrayNotHasKey(
            'legalActions',
            $projection,
            'sous-tranche 5.5 : `unplayable: null` est la seule façon dont la réponse dise « offert »',
        );
    }

    /**
     * **Le geste entier : `POST /action`, puis ce que la partie en garde.**
     *
     * Trois constats, et le troisième est celui que 5.1.4 existe pour écrire :
     *
     * 1. la Champion Zone est **vide** — la carte l'a bien quittée (354) ;
     * 2. l'unité est sur le Board, **épuisée** (359.2.c) : le même processus, à la lettre ;
     * 3. le journal porte `detail.origin = champion_zone`, ce qu'aucun autre champ ne dit.
     */
    public function test_playing_it_empties_the_zone_and_the_journal_says_where_it_came_from(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        $seq = $this->projection($client, $sessionId)['seq'];
        $this->act($client, $sessionId, $seq, 'play:p0:'.self::CHAMPION.':0:base');

        $projection = $this->projection($client, $sessionId);

        self::assertNull($projection['seats'][0]['champion'], 'rule 354 : la zone est vide');
        self::assertSame([], $projection['chain']['items'], 'rules 337.2 / 340.1 : l’item a résolu');

        $unit = null;
        foreach ($projection['seats'][0]['permanents'] as $permanent) {
            if ($permanent['cardId'] === self::CHAMPION) {
                $unit = $permanent;
            }
        }

        self::assertNotNull($unit, 'rule 359.2.c : le champion est entré sur le plateau');
        self::assertTrue($unit['exhausted'], 'rule 359.2.c : il entre ÉPUISÉ, comme n’importe quelle unité');

        $journal = $this->journal($client, $sessionId);
        $play = null;
        foreach ($journal as $row) {
            if (str_starts_with((string) $row['actionId'], 'play:')) {
                $play = $row;
            }
        }

        self::assertNotNull($play, 'le pas de jeu est consigné');
        self::assertSame(
            ZoneId::ChampionZone->value,
            $play['detail']['origin'],
            '420.1.a — d’où la carte est partie, ce que la 103.3.a.3 empêche de lire dans son nom',
        );
        self::assertSame('base', $play['detail']['location'], 'rule 355.2 — et où elle est entrée');
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->userIds = [];
        $this->seatZero = null;
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        /** @var array{data: array{projection: array<string, mixed>}} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data']['projection'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function journal(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/journal', $sessionId));

        /** @var array{data: list<array<string, mixed>>} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data'];
    }

    private function act(KernelBrowser $client, int $sessionId, int $seq, string $actionId): void
    {
        $client->request(
            'POST',
            sprintf('/api/sessions/%d/action', $sessionId),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['seq' => $seq, 'actionId' => $actionId], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful((string) $client->getResponse()->getContent());
    }

    private function human(): User
    {
        \assert($this->seatZero instanceof User);

        return $this->seatZero;
    }

    /**
     * Une partie en Main Phase ouverte dont **le siège 0 n'a rien en main** et son Chosen Champion
     * en zone, avec un Rune Pool qui couvre déjà son coût.
     *
     * <a id="pool-rempli"></a>
     * **Le pool est rempli à la main plutôt que tapé** : ce fichier éprouve l'origine, et la 445 a
     * ses propres tests (`GameSessionPaymentTapTest`). Il est rempli **après** `openMainPhase()`,
     * la 316.3 vidant les pools à l'entrée en Main Phase.
     *
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('champion-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('champion-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
            if ($position === 0) {
                $this->seatZero = $user;
            }
        }

        $board = $this->board();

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

        return [$client, (int) $session->getId()];
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-champion-http', 'Seat zero', 'Seat one', rngSeed: 4242);

        // 108.3.b — la seule carte que ce siège puisse jouer, et elle n'est pas en main : c'est ce
        // qui rend le test incapable de réussir par accident.
        $board->player(0)->championZone->add(new CardInstance(
            'p0:'.self::CHAMPION.':0',
            self::CHAMPION,
            0,
            0,
            ZoneId::ChampionZone,
        ));
        $board->player(1)->championZone->add(new CardInstance(
            'p1:'.self::CHAMPION.':0',
            self::CHAMPION,
            1,
            1,
            ZoneId::ChampionZone,
        ));

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        // Voir `#pool-rempli` — après l'ouverture de la phase, jamais avant (316.3).
        $board->player(0)->setEnergy(4);
        $board->player(0)->addPower(self::CHAOS);

        return $board;
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $card = $entityManager->getRepository(CardRiftbound::class)->findOneBy(['originId' => self::CHAMPION]);

        if ($card === null) {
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
