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
use App\Plugin\Riftbound\Game\Decision\Target\FirstLegalTargetPolicy;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **355.5.b — une capacité DÉCLENCHÉE demande sa cible à son contrôleur**, de bout en bout sur le
 * chemin HTTP (task-40, tranche 3).
 *
 * <a id="le-cycle-entier"></a>
 * ## Ce que ce fichier déroule, et pourquoi aucun montage plus court ne le ferait
 *
 * Le Move ouvre un Showdown (323.12), le Combat s'ouvre, le **Cleanup** pose les désignations
 * (323.2) et crie `gains_attacker_designation` (466.2.c.3), la capacité de `Crackshot Corsair`
 * part, la 383.3 la pose **Pending** — et c'est là que la 355.5.b prend la main : « *The target
 * will be chosen when the ability triggers* ». L'item reste Pending, son contrôleur désigne, puis
 * la capacité se finalise et résout.
 *
 * Aucun pas de ce trajet n'est simulé : le plateau est monté à la main **avant** le Combat, et tout
 * le reste est joué par `POST /advance` et `POST /action`.
 *
 * <a id="la-carte-est-celle-du-cadrage"></a>
 * ## `Crackshot Corsair` (ogn-130-298), et c'est celle que la task nommait
 *
 * « *When I attack, deal 1 to an enemy unit **here*** » — le cas canonique des 50 Attack Triggers
 * du corpus, et la seule carte qui exerce les **deux** moitiés de la tranche à la fois : la cible
 * d'une déclenchée (355.5.b) *et* le « *here* » (359.3.f.1), qui est une restriction de **Location**
 * relative à la source et non une propriété de la candidate.
 *
 * <a id="non-executable"></a>
 * Ce fichier ne tourne **pas** sur l'hôte : il lui faut Postgres et le corpus en base
 * (`make db-test`). Voir le `CLAUDE.md` racine.
 */
final class GameSessionTriggeredTargetTest extends WebTestCase
{
    /** `Crackshot Corsair` — « When I attack, deal 1 to an enemy unit here » (383.4.e, 359.3.f.1). */
    private const CORSAIR = 'ogn-130-298';

    /** `Recruit (DE)` — une unité 1 Might **sans aucune capacité** : elle ne peuple que le plateau. */
    private const RECRUIT = 'ogn-271-298';

    private const SMALL_SPELL = 'ogn-083-298';

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    /**
     * **Un siège HUMAIN reçoit la question, et son `detail` est celui de la 7a mot pour mot.**
     *
     * C'est le point de forme de la tranche : la 355.5.b pose exactement la question de la 355.8,
     * au même siège, avec la même forme et la même action `target:{rang}:{instance}` — donc le
     * module `target.js` y répond **sans une ligne de JS** (`AwaitingKind` `#target-a-deux-sources`).
     * Ce qui diffère est invisible du client : l'item est celui d'une capacité et non d'une carte.
     */
    public function test_a_human_seat_is_asked_for_the_trigger_target(): void
    {
        [$client, $sessionId] = $this->game($this->attackBoard(), humanSeats: [0]);

        $awaiting = $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::Target->value);

        self::assertSame(0, $awaiting['seat'], '337.1 — le contrôleur de la capacité');
        self::assertSame('355.8', $awaiting['rule']);
        self::assertSame(
            ['stepIndex', 'source', 'candidates'],
            array_keys($awaiting['detail']),
            'la forme de la 7a, et pas une seconde',
        );
        self::assertSame(self::CORSAIR, $awaiting['detail']['source']['cardId'], 'la carte qui DEMANDE');

        foreach ($awaiting['detail']['candidates'] as $candidate) {
            self::assertArrayNotHasKey('id', $candidate, 'le navigateur compose `target:{rang}:{instance}`');
        }
    }

    /**
     * <a id="le-here-restreint"></a>
     * **359.3.f.1 — « *here* » ne propose QUE la Location de la source**, et c'est la moitié de la
     * tranche qu'aucune autre assertion n'atteindrait.
     *
     * Le plateau porte **trois** unités ennemies : deux au Battlefield où le Corsair se bat, une
     * troisième à un **autre** Battlefield. Sans la restriction, la troisième serait une candidate
     * parfaitement valide — même type, même contrôleur, sur le Board (355.9.a.1) — et le moteur
     * ferait viser une unité que la carte ne désigne pas.
     *
     * **L'assertion qui compte est donc l'ABSENCE**, et pas le compte : c'est elle qui distingue
     * « le filtre est appliqué » de « il se trouve qu'il n'y avait que deux unités ».
     */
    public function test_here_offers_only_the_units_at_the_source_location(): void
    {
        [$client, $sessionId] = $this->game($this->attackBoard(elsewhere: true), humanSeats: [0]);

        $awaiting = $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::Target->value);

        $locations = array_column($awaiting['detail']['candidates'], 'location');

        self::assertCount(2, $locations, 'les deux ennemis du MÊME Battlefield');
        self::assertSame(['battlefield:0', 'battlefield:0'], $locations);
        self::assertNotContains(
            'battlefield:1',
            $locations,
            '359.3.f.1 — l’ennemi d’un AUTRE lieu n’est pas « ici »',
        );
    }

    /**
     * **Le plateau porte l'arrêt, et il dit LEQUEL des trois** (schéma 1.25).
     *
     * L'item reste **Pending** (329) et `awaitsController` reste `false` : personne n'a *joué* cette
     * capacité, donc il n'y a rien à reprendre par la 358.5 — c'est le ⚖️ n°3 de la task-40 (option
     * A) lu depuis le snapshot.
     */
    public function test_the_board_carries_a_target_suspension_on_a_pending_item(): void
    {
        [$client, $sessionId] = $this->game($this->attackBoard(), humanSeats: [0]);

        $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::Target->value);

        $state = $this->state($client, $sessionId);

        // Schéma 1.49 — une PILE, dont la tête est l'arrêt ouvert.
        self::assertIsArray($state['continuations']);
        self::assertCount(1, $state['continuations']);
        $head = $state['continuations'][0];
        self::assertIsArray($head);
        self::assertSame(SuspensionStage::Target->value, $head['stage']);
        self::assertSame(0, $head['seatIndex']);
        self::assertSame(1, $head['remaining'], 'une désignation à la fois');

        /** @var list<array<string, mixed>> $items */
        $items = $state['chain']['items'];
        self::assertCount(1, $items);
        self::assertSame('pending', $items[0]['status'], '329 — rien n’est finalisé');
        self::assertFalse($items[0]['awaitsController'], '358.5 — personne ne l’a jouée');
    }

    /**
     * **Le chemin HUMAIN répond, la capacité se finalise, et le dégât atterrit SUR CELLE-LÀ.**
     *
     * Trois pas s'enchaînent après la réponse et ils sont tous des pas de **moteur** : finaliser
     * (337.1), ouvrir la fenêtre de la 359.3.c, résoudre (340.1).
     *
     * <a id="un-degat-tue-un-recruit"></a>
     * **Ce que le plateau montre au bout est un KILL et non un compteur**, et c'est mesuré plutôt
     * qu'attendu : `Recruit (DE)` a **1** de Might, donc 1 dégât est Lethal (143.2) et le Cleanup
     * qui suit la résolution l'emporte (323.4). Lire `damage` après coup rendrait donc `null` sur
     * une unité qui n'est plus là — c'est ce que la première rédaction de ce test a fait, et le
     * plateau avait raison contre elle.
     *
     * **L'assertion garde ce qu'elle voulait dire, et elle le dit mieux** : la désignée a quitté le
     * Battlefield, et l'AUTRE ennemie y est toujours, intacte. Une résolution qui viserait `null`
     * (359.3.e.6) ou qui balaierait (355.10.d) échouerait sur l'une ou sur l'autre.
     */
    public function test_answering_finalises_the_ability_and_the_damage_lands(): void
    {
        [$client, $sessionId] = $this->game($this->attackBoard(), humanSeats: [0]);

        $awaiting = $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::Target->value);
        $candidates = array_column($awaiting['detail']['candidates'], 'instanceId');
        $chosen = (string) $candidates[0];
        $spared = (string) $candidates[1];

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => sprintf('target:%d:%s', $awaiting['detail']['stepIndex'], $chosen),
        ]);
        self::assertResponseIsSuccessful();

        for ($i = 0; $i < 6 && $this->state($client, $sessionId)['chain']['items'] !== []; $i++) {
            $this->advance($client, $sessionId);
        }

        $units = [];
        foreach ($this->state($client, $sessionId)['battlefields'][0]['units']['cards'] as $card) {
            $units[(string) $card['instanceId']] = $card;
        }

        self::assertArrayNotHasKey($chosen, $units, '418 puis 323.4 — la cible DÉSIGNÉE est morte');
        self::assertArrayHasKey($spared, $units, 'la seconde ennemie est intacte — rien n’a balayé');
        self::assertSame(0, $units[$spared]['damage']);
    }

    /**
     * **Un siège CPU répond seul, et l'aveu est nommé** — `first_legal_target`, la politique que la
     * task-16 avait écrite pour une carte et qui sert ici une capacité sans une ligne de plus.
     *
     * C'est la seconde moitié du contrat des deux chemins : la question a une porte humaine *et* un
     * répondeur automatique, sinon une partie CPU contre CPU se figerait sur la première unité qui
     * attaque.
     */
    public function test_a_cpu_seat_answers_the_trigger_target_by_itself(): void
    {
        [$client, $sessionId] = $this->game($this->attackBoard(), humanSeats: []);

        $step = $this->advanceUntil($client, $sessionId, AwaitingKind::Target->value);

        self::assertNotNull($step, '355.5.b — le pas de désignation a bien eu lieu');
        self::assertSame(0, $step['seat']);
        self::assertSame(FirstLegalTargetPolicy::NAME, $step['decidedBy'], 'l’aveu, nommé');
        self::assertStringStartsWith('target:', (string) $step['actionId']);
    }

    /**
     * **355.10.d.2 — une seule cible légale ne pose AUCUNE question**, et la capacité traverse la
     * Chain sans qu'un siège soit consulté.
     *
     * Même arbitrage que la 445 quand le pool couvre et que la Location de la 355.2 : la cible
     * *reste* une cible — la règle prend soin de le préciser —, elle n'est simplement demandée à
     * personne.
     *
     * **Les deux assertions ne disent pas la même chose, et il faut les deux** : « aucune attente
     * `target` » dirait aussi bien « la capacité n'est jamais partie », donc le test constate
     * d'abord qu'elle **a bien atteint la Chain**. C'est la différence entre « posée sans demander »
     * et « rien ne s'est produit ».
     */
    public function test_a_single_legal_target_is_never_asked(): void
    {
        [$client, $sessionId] = $this->game($this->attackBoard(enemies: 1), humanSeats: [0]);

        $reachedTheChain = false;

        for ($i = 0; $i < 30; $i++) {
            $projection = $this->projection($client, $sessionId);

            self::assertNotSame(
                AwaitingKind::Target->value,
                $projection['awaiting']['kind'],
                '355.10.d.2 — une cible unique n’est pas un choix',
            );
            self::assertSame(
                [],
                $this->state($client, $sessionId)['continuations'],
                'aucun arrêt n’a été ouvert pour une question qui ne se pose pas',
            );

            foreach ($projection['chain']['items'] as $item) {
                if (($item['source']['cardId'] ?? null) === self::CORSAIR) {
                    $reachedTheChain = true;
                }
            }

            if ($this->advance($client, $sessionId) === null) {
                break;
            }
        }

        self::assertTrue($reachedTheChain, '383.3 — la capacité EST partie, et sans rien demander');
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

        parent::tearDown();
    }

    /**
     * **Un Combat sur le point de s'ouvrir, avec le Corsair du côté qui ATTAQUE.**
     *
     * `applyContested(0)` est ce qui fait de lui l'Attacker (466.2.c.1), et la 323.8 stage le Combat
     * parce que les deux sièges ont des unités au même Battlefield. Le Cleanup pose alors les
     * désignations et le cri part — sans qu'aucun geste de joueur n'ait été nécessaire.
     *
     * @param int  $enemies   combien d'unités ennemies au Battlefield contesté (355.10.d.2 se lit
     *                        sur ce nombre)
     * @param bool $elsewhere pose une unité ennemie de plus à un AUTRE Battlefield, celle que
     *                        `#le-here-restreint` demande de ne PAS voir offerte
     */
    private function attackBoard(int $enemies = 2, bool $elsewhere = false): Boardgame
    {
        $board = $this->board();

        $contested = new Battlefield($this->instance(1, self::RECRUIT, ZoneId::Battlefield, 90), controllerIndex: 1);
        $contested->units->add($this->instance(0, self::CORSAIR, ZoneId::Battlefield, 91));
        for ($i = 0; $i < $enemies; $i++) {
            $contested->units->add($this->instance(1, self::RECRUIT, ZoneId::Battlefield, 100 + $i));
        }
        $contested->applyContested(0);

        $far = new Battlefield($this->instance(1, self::RECRUIT, ZoneId::Battlefield, 93), controllerIndex: 1);
        if ($elsewhere) {
            $far->units->add($this->instance(1, self::RECRUIT, ZoneId::Battlefield, 110));
        }

        $board->setBattlefields([$contested, $far]);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-trigger-target', 'Seat zero', 'Seat one', rngSeed: 4242);
        // 414.1.a — sans Main Deck, la moindre pioche ferait un Burn Out (414.4) et le test
        // mesurerait autre chose que ce qu'il annonce.
        for ($i = 0; $i < 8; $i++) {
            $board->player(0)->mainDeck->add($this->instance(0, self::SMALL_SPELL, ZoneId::MainDeck, 30 + $i));
            $board->player(1)->mainDeck->add($this->instance(1, self::SMALL_SPELL, ZoneId::MainDeck, 40 + $i));
        }
        $board->markMulliganed(0);
        $board->markMulliganed(1);

        return $board;
    }

    private function instance(int $seat, string $cardId, ZoneId $zone, int $copy = 0): CardInstance
    {
        return new CardInstance(sprintf('p%d:%s:%d', $seat, $cardId, $copy), $cardId, $seat, $seat, $zone);
    }

    /**
     * Avance jusqu'au pas de ce genre, ou `null` si la partie s'arrête avant.
     *
     * @return array<string, mixed>|null
     */
    private function advanceUntil(KernelBrowser $client, int $sessionId, string $kind): ?array
    {
        for ($i = 0; $i < 40; $i++) {
            $step = $this->advance($client, $sessionId);
            if ($step === null) {
                return null;
            }
            if ($step['kind'] === $kind) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Avance jusqu'à ce que la projection annonce cette attente.
     *
     * @return array<string, mixed>
     */
    private function advanceUntilAwaiting(KernelBrowser $client, int $sessionId, string $kind): array
    {
        for ($i = 0; $i < 40; $i++) {
            $projection = $this->projection($client, $sessionId);
            if ($projection['awaiting']['kind'] === $kind) {
                /** @var array<string, mixed> $awaiting */
                $awaiting = $projection['awaiting'];

                return $awaiting;
            }

            $this->advance($client, $sessionId);
        }

        self::fail(sprintf('L’attente « %s » n’a jamais été atteinte.', $kind));
    }

    /**
     * Un pas du moteur, ou `null` quand il n'y a plus rien à faire seul.
     *
     * @return array<string, mixed>|null
     */
    private function advance(KernelBrowser $client, int $sessionId): ?array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);
        self::assertResponseIsSuccessful();

        /** @var array{data: array{step: array<string, mixed>|null}} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data']['step'];
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        /** @var array{projection: array<string, mixed>} $data */
        $data = $this->stateAndProjection($client, $sessionId);

        return $data['projection'];
    }

    /**
     * Le snapshot BRUT — la seule façon de lire `suspended`, que la projection ne sert pas.
     *
     * @return array<string, mixed>
     */
    private function state(KernelBrowser $client, int $sessionId): array
    {
        /** @var array{state: array<string, mixed>} $data */
        $data = $this->stateAndProjection($client, $sessionId);

        return $data['state'];
    }

    /**
     * @return array<string, mixed>
     */
    private function stateAndProjection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();

        /** @var array{data: array<string, mixed>} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload['data'];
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

        $user = (new User())
            ->setEmail(sprintf('trigtarget-%d@example.test', random_int(1, 999999999)))
            ->setUsername(sprintf('trigtarget-%d', random_int(1, 999999999)))
            ->setPassword('x')
        ;
        $entityManager->persist($user);
        $entityManager->flush();
        $this->userIds[] = (int) $user->getId();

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

        $client->loginUser($user);

        return [$client, (int) $session->getId()];
    }

    private function skipWithoutCorpus(EntityManagerInterface $entityManager): void
    {
        $wanted = [self::CORSAIR, self::RECRUIT, self::SMALL_SPELL];
        $found = $entityManager->getRepository(CardRiftbound::class)->findBy(['originId' => $wanted]);

        if (count($found) !== count($wanted)) {
            self::markTestSkipped('Corpus Riftbound absent de la base — `make db-test` d’abord.');
        }
    }

    private function riftbound(): \App\Core\Game\Entity\Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        return $games->findOneBy(['slug' => 'riftbound'])
            ?? self::markTestSkipped('Jeu Riftbound absent de la base.');
    }
}
