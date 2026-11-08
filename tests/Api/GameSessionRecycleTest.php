<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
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
 * **164.2 sur le chemin HTTP** — les deux capacités d'une rune de base, et les deux annulations
 * que l'écran offre par-dessus.
 *
 * <a id="defaut"></a>
 * ## Le défaut que ce fichier verrouille
 *
 * Relevé en jouant par Raulnet le 2026-08-14, sur la session 20 : « pas moyen d'annuler un
 * recyclage » et « quand une carte est exhausted puis recyclée, le compteur de cartes exhausted
 * revient à zéro ». Les deux venaient du même endroit et d'aucune règle — la séquence qu'un joueur
 * joue vraiment est **épuiser** une rune pour 1 Energy (164.2.a) puis **recycler** la MÊME rune
 * pour 1 Power (164.2.b), et cette rune-là était la seule que rien n'enregistrait comme
 * reprenable. Son journal le montre : treize `add:exhaust` suivis chacun d'un `add:recycle` sur la
 * même instance, et pas un seul `add:takeback` offert.
 *
 * Ce qui rend l'annulation sûre est écrit dans `AddAbilities` `#exhausted` : chaque annulation
 * reprend ce que SA capacité a produit, et la rune revient **couchée**, donc l'Energy n'est jamais
 * rendue deux fois.
 *
 * **Le second défaut est le même fait vu par l'écran.** `session-play.js` compte les runes
 * couchées sur le total, flottantes comprises des deux côtés de la barre ; il lui faut donc savoir
 * qu'une flottante était épuisée, ce que l'instance ne dit pas (elle est rangée dans un deck) et
 * que la projection sert — c'est ce que le dernier test vérifie, au seul endroit où le front le
 * lit.
 *
 * Les runes sont celles du corpus : le domaine du Power ajouté vient de la carte (164.2.b.1), donc
 * une fixture inventée prouverait qu'un champ est lu, pas que la bonne carte l'est.
 */
final class GameSessionRecycleTest extends WebTestCase
{
    private const FURY_RUNE = 'ogn-007-298';

    private const CALM_RUNE = 'ogn-042-298';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    private ?User $seatZero = null;

    /**
     * **164.2.a puis 164.2.b sur la même rune, et l'annulation de la seconde.**
     *
     * L'assertion qui porte tout le défaut est la première : `add:takeback` est **ouvert** sur
     * cette rune-là, qui n'était jamais reprenable. Les suivantes disent que la reprise est
     * honnête — le Power part, l'Energy reste, et la rune revient là où elle était, couchée.
     *
     * <a id="ouvert-se-prouve"></a>
     * **« Ouvert » se lisait dans `legalActions`, il se PROUVE depuis la sous-tranche 5.5** : le
     * champ n'est plus servi, et `runes.js` compose ses quatre identifiants (`add:exhaust:`,
     * `add:recycle:` et leurs deux annulations) depuis l'instance de la rune — il ne les a jamais
     * cherchés. Le geste accepté est donc la forme exacte de ce que ce test vérifiait, et c'est
     * `act()` qui la porte : il **échoue si la réponse n'est pas un succès**. L'énumération, elle,
     * reste tenue par `RiftboundSeatOfferTest`.
     */
    public function test_a_rune_exhausted_then_recycled_can_still_be_taken_back(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        $rune = 'p0:'.self::FURY_RUNE.':0';
        $this->act($client, $sessionId, 'add:exhaust:'.$rune);
        $this->act($client, $sessionId, 'add:recycle:'.$rune);

        $seat = $this->seatOf($this->projection($client, $sessionId));
        self::assertSame(1, $seat['energy'], 'rule 164.2.a');
        self::assertSame(['fury' => 1], $seat['powerPool'], 'rule 164.2.b.1');

        // Le défaut : cette rune-là n'était jamais reprenable. L'identifiant est composé et posté
        // comme le ferait `runes.js` (`#ouvert-se-prouve`), et `act()` refuse tout ce qui n'est pas
        // un succès — donc cette ligne EST l'assertion « la reprise est ouverte ».
        $this->act($client, $sessionId, 'add:takeback:'.$rune);
        $seat = $this->seatOf($this->projection($client, $sessionId));

        // La somme et non la forme : `Player::spendPower()` laisse la colonne du domaine à zéro
        // plutôt que de la retirer, et c'est ce total-là que le plateau affiche.
        self::assertSame(0, array_sum($seat['powerPool']), 'le Power du recyclage est repris');
        self::assertSame(1, $seat['energy'], 'et l’Energy de l’épuisement ne l’est pas');
        self::assertSame([], $seat['floating'], 'elle ne flotte plus');
        self::assertTrue(
            $this->runeOf($seat, $rune)['exhausted'],
            'elle revient dans l’état où elle est partie — sinon 164.2.a se paierait deux fois',
        );

        // Et la seconde annulation reste ouverte sur la rune revenue : les deux composent. Même
        // déplacement que ci-dessus — on la joue au lieu de la chercher, et l'état d'après le dit.
        $this->act($client, $sessionId, 'add:ready:'.$rune);

        $seat = $this->seatOf($this->projection($client, $sessionId));
        self::assertFalse($this->runeOf($seat, $rune)['exhausted'], 'rule 164.2.a annulée à son tour');
        self::assertSame(0, $seat['energy'], 'et l’Energy repart avec elle');
    }

    /**
     * **Ce que l'écran compte** — une flottante porte l'état dans lequel elle a quitté le plateau.
     *
     * `session-play.js` lit `runes[] + floating[]` des deux côtés de la barre « N/M exhausted ».
     * Sans ce champ, une rune épuisée puis recyclée sortait des DEUX termes et le compteur
     * retombait à zéro pendant que son Energy restait dans le pool — le second défaut du
     * signalement. Les trois nombres sont donc assertés ensemble : le compteur ne doit pas bouger
     * d'un recyclage, quel que soit l'état de la rune recyclée.
     */
    public function test_a_floating_rune_carries_the_state_it_left_the_board_in(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        $used = 'p0:'.self::FURY_RUNE.':0';
        $unused = 'p0:'.self::FURY_RUNE.':1';

        $this->act($client, $sessionId, 'add:exhaust:'.$used);
        self::assertSame([1, 0, 4], $this->tally($client, $sessionId), 'une couchée sur quatre');

        $this->act($client, $sessionId, 'add:recycle:'.$used);
        self::assertSame([1, 1, 4], $this->tally($client, $sessionId), 'recycler ne déplace pas le compte');

        $this->act($client, $sessionId, 'add:recycle:'.$unused);
        self::assertSame([1, 2, 4], $this->tally($client, $sessionId), 'ni pour une rune restée prête');

        $floating = $this->seatOf($this->projection($client, $sessionId))['floating'];
        self::assertSame(
            [$used => true, $unused => false],
            array_column($floating, 'exhausted', 'instanceId'),
            'l’instance, elle, est rangée dans un deck et répondrait « prête » pour les deux',
        );
    }

    /**
     * Ce que le compteur de l'écran additionne : couchées (plateau + flottantes), flottantes,
     * total du plateau + flottantes. Le troisième nombre est le dénominateur, les deux premiers
     * disent d'où vient le numérateur.
     *
     * @return array{0: int, 1: int, 2: int}
     */
    private function tally(KernelBrowser $client, int $sessionId): array
    {
        $seat = $this->seatOf($this->projection($client, $sessionId));
        $all = [...$seat['runes'], ...$seat['floating']];

        return [
            count(array_filter($all, static fn (array $rune): bool => $rune['exhausted'] === true)),
            count($seat['floating']),
            count($all),
        ];
    }

    /**
     * @param array<string, mixed> $seat
     *
     * @return array<string, mixed>
     */
    private function runeOf(array $seat, string $instanceId): array
    {
        foreach ($seat['runes'] as $rune) {
            if ($rune['instanceId'] === $instanceId) {
                return $rune;
            }
        }

        self::fail(sprintf('La rune "%s" n’est pas sur le plateau.', $instanceId));
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>
     */
    private function seatOf(array $projection): array
    {
        return $projection['seats'][0];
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

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data']['projection'];
    }

    private function human(): User
    {
        \assert($this->seatZero instanceof User);

        return $this->seatZero;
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
     * Une partie à sa Main Phase ouverte, quatre runes prêtes sur la Base du siège 0.
     *
     * Les deux sièges sont humains : ce fichier éprouve la 164.2 et ses annulations, et un siège
     * CPU ferait avancer le tour entre deux assertions.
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
                ->setEmail(sprintf('recycle-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('recycle-%d-%d', $position, random_int(1, 999999999)))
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
        $this->sessionIds[] = (int) $session->getId();

        return [$client, (int) $session->getId()];
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-recycle-http', 'Seat zero', 'Seat one', rngSeed: 4242);

        for ($copy = 0; $copy < 3; $copy++) {
            $board->player(0)->base->add($this->instance(self::FURY_RUNE, $copy));
        }
        $board->player(0)->base->add($this->instance(self::CALM_RUNE, 0));

        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function instance(string $cardId, int $copy): CardInstance
    {
        return new CardInstance(sprintf('p0:%s:%d', $cardId, $copy), $cardId, 0, 0, ZoneId::Base);
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $found = $entityManager->getRepository(\App\Plugin\Riftbound\Entity\CardRiftbound::class)
            ->findBy(['originId' => [self::FURY_RUNE, self::CALM_RUNE]]);

        if (count($found) !== 2) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        \assert($game instanceof \App\Core\Game\Entity\Game);

        return $game;
    }
}
