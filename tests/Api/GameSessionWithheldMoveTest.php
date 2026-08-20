<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Le Move retenu, dans une vraie partie** — la contrepartie de la décision du 2026-08-16
 * (`EventProducer` `#grain`) : un refus se pose sur la plus petite action qui mentirait.
 *
 * <a id="pourquoi-ici"></a>
 * ## Pourquoi ce fichier et pas un scénario rejouable
 *
 * La famille `tests/Plugin/Riftbound/Scenario/` court **sans base de données** par construction
 * (`GameScenarioRunner` `#cout-declare`) et appelle `StandardMove` directement — elle ne traverse
 * donc ni `RiftboundMoveView`, qui décide de l'offre, ni `RiftboundMoveAction`, qui porte le refus
 * nommé. Y faire passer la retenue aurait demandé de lui donner un lecteur d'artefacts, c'est-à-dire
 * de lui retirer la propriété qui la rend utile.
 *
 * Le geste est donc éprouvé là où il se produit vraiment : une session, `GET /state` pour l'offre,
 * `POST /action` pour le refus. C'est **plus** que ce qu'un scénario prouverait, puisque les deux
 * moitiés (ne pas offrir, refuser quand même) y sont mesurées sur le même plateau.
 *
 * <a id="compose"></a>
 * ## Une des deux moitiés a changé d'étage le 2026-08-20, et c'est un coût nommé
 *
 * La sous-tranche 5.5 a retiré `legalActions` de la projection, et **rien ne le remplace pour un
 * Move** : `unplayable` ne décrit que la MAIN, jamais les unités du Board. « Elle n'est offerte à
 * aucun Move » est donc descendu dans `RiftboundMoveViewTest`, sur le service qui décide de
 * l'offre ; ce fichier garde le **refus**, qu'il obtient en composant le `move:` que la vue
 * n'offre pas, et la contre-épreuve — l'autre unité marche vraiment sur le chemin HTTP.
 *
 * Le cadrage de la tranche 6 le dit d'avance : le Move retenu n'aura plus aucune trace à l'écran
 * *avant* le geste, et `listener_event_unemitted` en toast deviendra sa seule voix, jusqu'à un
 * `unplayable` des unités du Board que la projection ne porte pas encore.
 *
 * <a id="le-couple"></a>
 * ## Deux unités et pas une, toujours
 *
 * `Traveling Merchant` (ogn-185-298, « *When I move, discard 1, then draw 1* ») et `Shipyard
 * Skulker` (ogn-175-298, aucune capacité) sont sur **le même plateau**, et l'essentiel du test est
 * leur différence : sans la seconde, « aucune unité ne bouge » et « cette unité-ci ne bouge pas » se
 * liraient pareil, et un défaut qui aurait supprimé le Standard Move pour tout le monde serait
 * passé. Les quatre derniers cas sont donc écrits en couple, y compris celui du siège CPU.
 */
final class GameSessionWithheldMoveTest extends WebTestCase
{
    /**
     * `Traveling Merchant` — 2 Energy, et la carte qui a fait prendre la décision.
     *
     * Elle est jouable **parce que** son Move est refusé : sa capacité écoute `move_completed`
     * (453), que ce moteur ne crie pas, et son sujet est `self` — donc seul son propre Standard
     * Move (144) ferait arriver le fait.
     */
    private const WITHHELD_UNIT = 'ogn-185-298';

    /** `Shipyard Skulker` — 3 Energy, aucune capacité : le témoin de `#le-couple`. */
    private const FREE_UNIT = 'ogn-175-298';

    /** Une rune de base : la 164.2.a en tire 1 Energy quel que soit son domaine, et les deux
     * unités ne coûtent que de l'Energy. */
    private const RUNE = 'ogn-007-298';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    private ?User $seatZero = null;

    /**
     * **353 — la carte est jouable, et c'est le point de départ de tout le reste.**
     *
     * Avant le 2026-08-16, `unemitted_event` refusait la carte entière et cette action n'existait
     * pas : `Traveling Merchant` était injouable en partie 95. Jouer une unité ne ment pourtant sur
     * rien — elle entre sur le Board, ce que la 359.2.c décrit et que ce moteur fait.
     */
    public function test_a_unit_whose_trigger_listens_for_its_own_move_is_playable(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        // « Elle est dans la liste » se lisait sur `legalActions` ; depuis la sous-tranche 5.5 la
        // carte le dit elle-même — `unplayable: null` **est** l'affirmation d'offre (`#compose`).
        $hand = $this->projection($client, $sessionId)['seats'][0]['hand'];
        $withheld = array_values(array_filter(
            $hand,
            static fn (array $card): bool => $card['cardId'] === self::WITHHELD_UNIT,
        ));

        self::assertCount(1, $withheld, 'le montage tient bien la carte de la partie 95');
        self::assertNull($withheld[0]['unplayable'], 'rule 353 : jouer cette unité ne ment sur rien');
    }

    /**
     * **Le refus nommé** — `listener_event_unemitted`, avec la règle du fait qui n'est pas crié.
     *
     * C'est ce que la décision exigeait : un `ActionNotOffered` ne dirait que « elle n'y était
     * pas », là où le joueur qui poste l'action sur une unité parfaitement prête mérite de savoir
     * que c'est le **moteur** qui ne suit pas, et lequel de ses faits n'a pas d'émetteur.
     */
    public function test_posting_the_withheld_move_is_refused_by_a_named_code(): void
    {
        [$client, $sessionId] = $this->game(unitsAreOnTheBoard: true);
        $client->loginUser($this->human());

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'move:p0:'.self::WITHHELD_UNIT.':0:battlefield:0',
        ]);

        self::assertResponseStatusCodeSame(422);
        $payload = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        self::assertFalse($payload['success']);
        self::assertSame(RefusalCode::ListenerEventUnemitted->value, $payload['error']['code']);
        self::assertStringContainsString(self::WITHHELD_UNIT, $payload['error']['message'], 'le message dit la carte');
        self::assertStringContainsString('move_completed', $payload['error']['message'], 'et l’événement');
    }

    /**
     * **L'autre unité bouge vraiment**, et c'est la moitié qu'il ne faut pas croire sur parole.
     *
     * Le refus ci-dessus porte sur une propriété de **carte** ; si la retenue avait été écrite un
     * cran trop haut — sur le siège, sur la phase — ce Move-ci échouerait aussi et les trois autres
     * tests resteraient verts.
     */
    public function test_the_other_unit_still_completes_its_move(): void
    {
        [$client, $sessionId] = $this->game(unitsAreOnTheBoard: true);
        $client->loginUser($this->human());

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'move:p0:'.self::FREE_UNIT.':0:battlefield:0',
        ]);

        self::assertResponseIsSuccessful();

        $state = $this->state($client, $sessionId);
        $units = array_column($state['battlefields'][0]['units']['cards'], 'cardId');

        self::assertSame([self::FREE_UNIT], $units, '144.4.a — elle seule est arrivée au Battlefield');
        self::assertContains(
            self::WITHHELD_UNIT,
            array_column($state['players'][0]['base']['cards'], 'cardId'),
            'et l’autre n’a pas bougé de sa Base',
        );
    }

    /**
     * **Un siège CPU ne tente jamais le Move retenu**, et il n'a rien à savoir pour ça.
     *
     * `FirstPlayThenFirstMovePolicy` prend « la première unité offerte » dans la vue que
     * `RiftboundSeatOffer` construit — donc dans la même liste que l'écran. La retenue tient parce
     * qu'elle est posée à **l'offre** et non chez chaque décideur : ajouter une politique demain ne
     * demandera pas d'y repenser, ce qui est exactement pourquoi elle est là et pas ailleurs.
     *
     * L'ordre du plateau met l'unité retenue **en premier** sur la Base : sans ça, « la première
     * offerte » serait l'autre de toute façon et le test ne mesurerait rien.
     */
    public function test_a_cpu_seat_never_attempts_the_withheld_move(): void
    {
        [$client, $sessionId] = $this->game(unitsAreOnTheBoard: true, cpuSeatZero: true);
        // Faire avancer une partie écrit, donc un compte est exigé et l'appelant doit tenir un
        // siège : c'est celui d'en face, resté humain (`.agent/routing.md`).
        $client->loginUser($this->opponent());

        $moves = [];
        $seq = 0;

        for ($guard = 0; $guard < 40; $guard++) {
            $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), ['seq' => $seq]);
            self::assertResponseIsSuccessful();

            $step = json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data']['step'];
            if ($step === null) {
                break;
            }

            $seq = (int) $step['sequence'];
            if (str_starts_with((string) $step['actionId'], 'move:')) {
                $moves[] = (string) $step['actionId'];

                break;
            }
        }

        self::assertSame(['move:p0:'.self::FREE_UNIT.':0:battlefield:0'], $moves, 'la machine bouge l’autre');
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

    /**
     * Le snapshot brut : la projection ne décrit pas les battlefields, donc « où l'unité a-t-elle
     * atterri » n'a pas d'autre source (`.agent/roadmap.md`).
     *
     * @return array<string, mixed>
     */
    private function state(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        return json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)['data']['state'];
    }

    private function human(): User
    {
        \assert($this->seatZero instanceof User);

        return $this->seatZero;
    }

    /** Le joueur du siège 1, celui qui reste humain quand le siège 0 est tenu par la machine. */
    private function opponent(): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $user = $entityManager->find(User::class, $this->userIds[1]);
        \assert($user instanceof User);

        return $user;
    }

    /**
     * Une partie à sa Main Phase ouverte, avec un Battlefield vers lequel bouger (144.4.a).
     *
     * <a id="deux-montages"></a>
     * **Les deux unités sont en main OU déjà sur la Base, et jamais les deux à la fois** — parce
     * qu'une unité **entre épuisée** (`PlayCard`) et que la 144.2 fait de l'épuisement le coût du
     * Standard Move : une unité jouée ce tour-ci n'a donc *aucune* destination, et un test qui
     * enchaînerait les deux gestes mesurerait ce coût-là au lieu de la retenue. Les poser prêtes,
     * c'est jouer le tour suivant sans le dérouler.
     *
     * @param bool $unitsAreOnTheBoard `false` : les deux unités sont en main, pour la 353 ;
     *                                 `true` : elles sont sur la Base et prêtes, pour la 144
     * @param bool $cpuSeatZero        le siège 0 décide seul, avec le profil par défaut du plugin
     *
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(bool $unitsAreOnTheBoard = false, bool $cpuSeatZero = false): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('withheld-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('withheld-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
            if ($position === 0) {
                $this->seatZero = $user;
            }
        }

        $board = $this->board($unitsAreOnTheBoard);

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->rngSeed)
            ->setStatus(SessionStatus::InProgress)
        ;

        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position);

            if ($cpuSeatZero && $position === 0) {
                $seat->setController(SeatController::Cpu)->setBehaviour(RiftboundSeatPolicyResolver::DEFAULT);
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

    private function board(bool $unitsAreOnTheBoard): Boardgame
    {
        $board = Boardgame::newDuel('m-withheld-move', 'Seat zero', 'Seat one', rngSeed: 4242);

        foreach ([self::WITHHELD_UNIT, self::FREE_UNIT] as $cardId) {
            $zone = $unitsAreOnTheBoard ? ZoneId::Base : ZoneId::Hand;
            $card = $this->instance(0, $cardId, $zone);

            if ($unitsAreOnTheBoard) {
                $board->player(0)->base->add($card);

                continue;
            }

            $board->player(0)->hand->add($card);
        }

        // Un seul Battlefield, contrôlé par personne : la 144.4.a n'en demande pas plus, et la
        // 355.2.a n'en offre donc aucun comme Location de jeu — les deux unités entrent à la Base,
        // ce qui est exactement l'origine dont un Standard Move a besoin.
        $board->setBattlefields([new Battlefield($this->instance(0, 'a-battlefield', ZoneId::Battlefield))]);

        for ($copy = 0; $copy < 6; $copy++) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $copy));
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
        $found = $entityManager->getRepository(\App\Plugin\Riftbound\Entity\CardRiftbound::class)
            ->findBy(['originId' => [self::WITHHELD_UNIT, self::FREE_UNIT, self::RUNE]]);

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
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        return $game;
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
}
