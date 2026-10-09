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
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Le Move ACCOMPLI, dans une vraie partie** (144, 455) — et ce que ce moteur en crie.
 *
 * <a id="il-a-change-de-sens"></a>
 * ## Ce fichier s'appelait `GameSessionWithheldMoveTest` jusqu'au 2026-08-25 (task-37)
 *
 * Il éprouvait la **retenue** du Standard Move — le cas 2 de `EventProducer` `#grain` : la carte
 * était jouable *parce que* son Move était refusé, faute d'un émetteur pour `move_completed`. Son
 * docblock disait ceci, et il est gardé parce que le raisonnement est ce qui a fondé la doctrine du
 * grain :
 *
 * > **Le Move retenu, dans une vraie partie** — la contrepartie de la décision du 2026-08-16
 * > (`EventProducer` `#grain`) : un refus se pose sur la plus petite action qui mentirait.
 *
 * `StandardMove` crie l'événement (455, `GameEvent::MoveCompleted` `#le-cas-2`), donc la retenue,
 * son code de refus (`listener_event_unemitted`) et le verdict qui la portait ont disparu ensemble.
 * **Le montage n'a pas bougé d'une ligne** et les assertions se sont retournées : c'est la seule
 * forme qui distingue « la retenue est levée » de « le Move est cassé pour tout le monde ».
 *
 * <a id="rien-ne-part"></a>
 * ## Et il mesure une SECONDE chose, qui est le résultat honnête de la tranche
 *
 * Le Move crie, et **aucune capacité ne part** : les 44 écoutantes de `move_completed` du corpus
 * sont toutes refusées à la compilation (`.agent/mesures.md#move-completed-remesure`), `Traveling
 * Merchant` la première — sur son `reference.role` puis sur son effet `cost_gated`. C'est un
 * **émetteur écrit et sans auditeur**, exactement comme `became_mighty` depuis la task-25.
 *
 * La vacuité est donc **affirmée** plutôt que supposée : la Chain reste vide et la main ne bouge
 * pas après le Move. Le jour où une carte atteindra ce cri, ces deux assertions rougiront — ce qui
 * est précisément ce qu'on attend d'elles.
 *
 * <a id="pourquoi-ici"></a>
 * ## Pourquoi ce fichier et pas un scénario rejouable
 *
 * La famille `tests/Plugin/Riftbound/Scenario/` court **sans base de données** par construction
 * (`GameScenarioRunner` `#cout-declare`) et appelle `StandardMove` directement — elle ne traverse
 * donc ni `RiftboundMoveView`, qui décide de l'offre, ni `RiftboundDiscretionaryAction`, qui exécute
 * l'identifiant. Y faire passer ce geste aurait demandé de lui donner un lecteur d'artefacts,
 * c'est-à-dire de lui retirer la propriété qui la rend utile.
 *
 * Le geste est donc éprouvé là où il se produit vraiment : une session, `GET /state` pour lire, et
 * `POST /action` pour bouger.
 *
 * <a id="le-couple"></a>
 * ## Deux unités et pas une, toujours
 *
 * `Traveling Merchant` (ogn-185-298, « *When I move, discard 1, then draw 1* ») et `Shipyard
 * Skulker` (ogn-175-298, aucune capacité) sont sur **le même plateau**, et le couple a changé de
 * rôle sans changer de forme : il mesurait leur **différence** — l'une bouge, l'autre pas — et il
 * mesure désormais leur **égalité**. Une retenue qui reviendrait, par le compilateur ou par une
 * garde ailleurs, se lirait immédiatement.
 */
final class GameSessionMoveCompletedTest extends WebTestCase
{
    /**
     * `Traveling Merchant` — 2 Energy, et la carte qui a fait prendre la décision du 2026-08-16.
     *
     * Elle était jouable **parce que** son Move était refusé : sa capacité écoute `move_completed`
     * (455), que ce moteur ne criait pas, et son sujet est `self` — donc seul son propre Standard
     * Move (144) faisait arriver le fait. **Il le crie depuis le 2026-08-25**, donc elle bouge.
     *
     * **Le nom de la constante est GARDÉ**, et ce n'est pas une négligence : c'est la carte dont le
     * Move était retenu, trouvée injouable par Raulnet en partie 95, et tout ce fichier raconte ce
     * qui lui est arrivé. La renommer effacerait le seul fil qui relie ces assertions à leur motif.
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
     * **LA CARTE EST JOUABLE, et les DEUX murs de la task-37 sont tombés (task-39).**
     *
     * Ce test affirmait l'inverse, et il avait raison une journée. Il disait :
     *
     * > **⚠️ LA CARTE N'EST PLUS JOUABLE DEPUIS LA MAIN, et c'est l'ÉCART central de la
     * > task-37.** Le cadrage prévoyait qu'elle devienne « jouable ET mobile ». Elle est devenue
     * > **mobile et injouable** […] `unsupported_trigger: role:none` […] puis
     * > `unsupported_node: cost_gated`.
     *
     * Les deux murs sont tombés ensemble parce qu'ils devaient tomber ensemble — la sonde de la
     * task-37 l'avait chiffré : accepter le rôle **niché** seul déplaçait 28 cartes, en ouvrait
     * une, et laissait le marchand refusé sous `cost_gated`.
     *
     * | Mur | Ce qui l'a levé |
     * |---|---|
     * | `role:none` | le rôle sous `reference.reference.role` est lu comme un rôle — 179 déclenchements du corpus portent cette forme (`RiftboundEffectCompiler` `#role-niche`) |
     * | `cost_gated` | la 383.3.b en fait le **coût de base** de la capacité, et le schéma CardAst 2.152 dit enfin s'il est optionnel (`#cout-de-base`) |
     *
     * **Et la grammaire avait raison contre la task-37**, ce qui est la correction de fond : elle
     * écrivait « *le corpus imprime « discard 1, **then** draw 1 », donc la grammaire se trompe en
     * en faisant un coût* ». La 383.3.b dit le contraire — un coût écrit au début de l'effet d'une
     * capacité déclenchée **est** son coût de base — et elle donne `Ekko, Recurrent` en exemple,
     * qui est exactement la même forme.
     */
    public function test_the_merchant_is_playable_from_hand_again(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        $hand = $this->projection($client, $sessionId)['seats'][0]['hand'];
        $merchant = array_values(array_filter(
            $hand,
            static fn (array $card): bool => $card['cardId'] === self::WITHHELD_UNIT,
        ));

        self::assertCount(1, $merchant, 'le montage tient bien la carte de la partie 95');
        self::assertNull(
            $merchant[0]['unplayable'],
            'le moteur l’offre : plus aucun mur ne la retient (383.3.b, rôle niché)',
        );
    }

    /**
     * **LE MARCHAND BOUGE** (144.4.a), et c'est le geste que toute cette task existe pour rendre.
     *
     * Ce test s'appelait `test_posting_the_withheld_move_is_refused_by_a_named_code` et attendait un
     * `422` portant `listener_event_unemitted` :
     *
     * > **Le refus nommé** — `listener_event_unemitted`, avec la règle du fait qui n'est pas crié.
     * > C'est ce que la décision exigeait : un `ActionNotOffered` ne dirait que « elle n'y était
     * > pas », là où le joueur qui poste l'action sur une unité parfaitement prête mérite de savoir
     * > que c'est le **moteur** qui ne suit pas, et lequel de ses faits n'a pas d'émetteur.
     *
     * Le fait a son émetteur, donc le refus n'a plus de site et le code n'existe plus. La même
     * requête, sur le même plateau, rend un `200` et l'unité arrive au Battlefield.
     */
    public function test_the_merchant_now_completes_its_move(): void
    {
        [$client, $sessionId] = $this->game(unitsAreOnTheBoard: true);
        $client->loginUser($this->human());

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'move:p0:'.self::WITHHELD_UNIT.':0:battlefield:0',
        ]);

        self::assertResponseIsSuccessful('453 — le Move est crié, donc plus rien ne le retient');

        $state = $this->state($client, $sessionId);

        self::assertSame(
            [self::WITHHELD_UNIT],
            array_column($state['battlefields'][0]['units']['cards'], 'cardId'),
            '144.4.a — la carte de la partie 95 est arrivée au Battlefield',
        );
    }

    /**
     * **LE CRI RÉVEILLE LE MARCHAND** (455 → 383.3), et cette assertion s'est retournée en un jour.
     *
     * Elle affirmait une **vacuité**, et elle annonçait elle-même sa propre péremption :
     *
     * > **Le cri ne réveille RIEN, et c'est le résultat honnête de la tranche.** […] aucune
     * > capacité ne part, parce qu'aucune des 44 écoutantes du corpus ne compile. […] C'est une
     * > affirmation de **vacuité**, donc elle se re-mesure — `EventProducer` `#vacuite`. **Le jour
     * > où une carte atteindra ce cri, ce test rougira, et ce sera la bonne nouvelle.**
     *
     * Ce jour est le lendemain, et le test a rougi exactement comme annoncé. C'est la meilleure
     * illustration du contrat de `#vacuite` qu'ait ce dépôt : la vacuité était **vraie**, elle était
     * **datée**, et sa levée a été constatée par un test plutôt que par une relecture.
     *
     * <a id="deux-choses-a-la-fois"></a>
     * **Le montage de ce fichier a la main VIDE**, ce qui en fait le cas limite de la 383.3.b.1 :
     * la capacité part, son coût de base est **impayable**, donc elle quitte la Chain sans résoudre
     * et rien n'est pioché. Les deux moitiés se lisent ensemble ici — le cri a bien réveillé
     * quelque chose (l'item est là), et ce quelque chose n'a rien produit (la main ne bouge pas).
     *
     * Le cycle **payé** est éprouvé ailleurs, sur un plateau qui tient des cartes en main :
     * {@see GameSessionBaseCostTest} `#le-cycle`.
     */
    public function test_the_cry_now_wakes_the_merchant(): void
    {
        [$client, $sessionId] = $this->game(unitsAreOnTheBoard: true);
        $client->loginUser($this->human());

        $before = $this->projection($client, $sessionId)['seats'][0]['hand'];
        self::assertCount(0, $before, 'ce montage a la main vide — voir `#deux-choses-a-la-fois`');

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'move:p0:'.self::WITHHELD_UNIT.':0:battlefield:0',
        ]);
        self::assertResponseIsSuccessful();

        $projection = $this->projection($client, $sessionId);

        self::assertCount(
            1,
            $projection['chain']['items'],
            '383.3 — la capacité du marchand est partie, et c’est le cri qui l’a réveillée',
        );
        self::assertCount(
            count($before),
            $projection['seats'][0]['hand'],
            '383.3.b.1 — main vide, donc coût impayable : ni défausse ni pioche',
        );
    }

    /**
     * **L'autre unité bouge aussi**, et c'est la moitié qu'il ne faut pas croire sur parole.
     *
     * Ce test mesurait un écart — « elle seule est arrivée » — et mesure désormais une **égalité**.
     * Sans lui, un défaut qui aurait cassé le Move pour tout le monde laisserait le test ci-dessus
     * rouge pour une raison qu'on attribuerait au marchand ; sans le précédent, une retenue revenue
     * ne se verrait pas ici. Les deux se lisent ensemble ou pas du tout (`#le-couple`).
     */
    public function test_the_other_unit_completes_its_move_too(): void
    {
        [$client, $sessionId] = $this->game(unitsAreOnTheBoard: true);
        $client->loginUser($this->human());

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'move:p0:'.self::FREE_UNIT.':0:battlefield:0',
        ]);

        self::assertResponseIsSuccessful();

        $state = $this->state($client, $sessionId);

        self::assertSame(
            [self::FREE_UNIT],
            array_column($state['battlefields'][0]['units']['cards'], 'cardId'),
            '144.4.a — celle-ci aussi, et un Move par pas (144.3 est écartée)',
        );
        self::assertContains(
            self::WITHHELD_UNIT,
            array_column($state['players'][0]['base']['cards'], 'cardId'),
            'et l’autre est restée où elle était : personne ne l’a bougée à sa place',
        );
    }

    /**
     * **Un siège CPU ne tente jamais le Move retenu**, et il n'a rien à savoir pour ça.
     *
     * `FirstPlayThenFirstMovePolicy` prend « la première unité offerte » dans la vue que
     * `RiftboundSeatOffer` construit — donc dans la même liste que l'écran. Ce test disait ceci :
     *
     * > **Un siège CPU ne tente jamais le Move retenu**, et il n'a rien à savoir pour ça. La
     * > retenue tient parce qu'elle est posée à **l'offre** et non chez chaque décideur : ajouter
     * > une politique demain ne demandera pas d'y repenser, ce qui est exactement pourquoi elle est
     * > là et pas ailleurs. L'ordre du plateau met l'unité retenue **en premier** sur la Base :
     * > sans ça, « la première offerte » serait l'autre de toute façon et le test ne mesurerait
     * > rien.
     *
     * **Le montage n'a pas bougé et l'issue s'est inversée** : le marchand est toujours en premier
     * sur la Base, il est désormais offert, donc c'est **lui** que la machine bouge. La phrase sur
     * l'offre reste vraie et devient plus forte — la politique n'a pas eu à apprendre que la retenue
     * avait disparu, elle lit la même liste et la liste a changé. **Zéro ligne de politique n'a été
     * touchée par cette task.**
     */
    public function test_a_cpu_seat_now_moves_the_merchant_because_it_is_offered_first(): void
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

        self::assertSame(
            ['move:p0:'.self::WITHHELD_UNIT.':0:battlefield:0'],
            $moves,
            'la machine bouge la PREMIÈRE offerte, et le marchand l’est enfin',
        );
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
                ->setEmail(sprintf('movecompleted-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('movecompleted-%d-%d', $position, random_int(1, 999999999)))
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
