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
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Le COÛT DE BASE d'une capacité déclenchée, de bout en bout** (383.3.b, 383.3.b.1) — et c'est le
 * cycle entier de `Traveling Merchant`, la carte qui a fait naître la doctrine du grain.
 *
 * ```
 * 383.3.b.   If a Triggered Ability contains a cost within instructions at the beginning of the
 *            effect …, that cost is treated as the base cost of the Triggered Ability.
 * 383.3.b.1. The cost must be paid in order to finalize the Triggered Ability to the Chain.
 * 423.1.a.   The player who is performing the action chooses which cards to send to their Trash.
 * ```
 *
 * <a id="le-cycle"></a>
 * ## Sept pas, et chacun est une règle
 *
 * | # | Ce qui se produit | Règle |
 * |---|---|---|
 * | 1 | le siège déplace le marchand (`move:`) | 144.4.a |
 * | 2 | le Move accompli est **crié** et le Cleanup pose l'item | 455, 383.3 |
 * | 3 | le moteur **ouvre** le coût de base — l'item reste Pending | 383.3.b.1 |
 * | 4 | le siège désigne une carte de sa main (`choice:`) | 423.1.a |
 * | 5 | le moteur **finalise** la capacité | 337.1 |
 * | 6 | la fenêtre de Reactions s'ouvre, les deux sièges passent | 359.3.c, 338.1.b |
 * | 7 | la capacité résout : `draw 1` | 340.1, 414 |
 *
 * **C'est la première fois qu'une carte du corpus atteint le producteur du coût de base**, et la
 * troisième fois qu'un « écrit et inatteignable » de ce dépôt trouve son entrée — après `discard`
 * (7b → `Chemtech Enforcer`) et `attach` (task-30). Le mur qui la retenait était **double**, et les
 * deux moitiés sont tombées dans le même commit : le rôle **niché** du déclenchement, et la lecture
 * de son `cost_gated` comme un coût de base plutôt que comme un nœud refusé.
 *
 * <a id="pourquoi-ici"></a>
 * ## Pourquoi ce fichier et pas un scénario rejouable
 *
 * Même raison que `GameSessionMoveCompletedTest` `#pourquoi-ici` : la famille
 * `tests/Plugin/Riftbound/Scenario/` court **sans base de données** et appelle `StandardMove`
 * directement, donc elle ne traverse ni l'offre, ni le détecteur de déclenchements, ni la boucle de
 * `POST /advance` qui rythme les pas. Or c'est précisément la boucle qui est éprouvée ici — deux
 * défauts de la 7b n'étaient atteignables que par elle (`docs/tasks/task-23-layers-resolver-la-might-derivee.md#7b-atteint`).
 *
 * <a id="la-boucle-du-navigateur"></a>
 * ## La boucle est celle du NAVIGATEUR, jamais une rafale
 *
 * `advance()` est appelé **tant que `projection.advance` le dit**, comme `loop.js` le fait, et pas
 * en rafale. C'est la leçon du Showdown qui ne se refermait pas
 * (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#showdown-ne-se-refermait-pas`) : deux tests d'API avaient été verts sur un
 * défaut que seul ce champ voyait.
 */
final class GameSessionBaseCostTest extends WebTestCase
{
    /**
     * `Traveling Merchant` (ogn-185-298) — « *When I move, discard 1, then draw 1* », 2 Energy.
     *
     * Le `discard 1` est son **coût de base** (383.3.b) et le `draw 1` son effet, ce que la task-37
     * lisait à l'envers : elle y voyait une `sequence` que la grammaire aurait mal écrite. La
     * 383.3.b donne `Ekko, Recurrent` en exemple de la même forme.
     */
    private const MERCHANT = 'ogn-185-298';

    /** Une unité sans aucune capacité — elle bouge sans rien crier, et sert de témoin. */
    private const PLAIN_UNIT = 'ogn-175-298';

    /** Ce que la main tient : deux cartes, donc une à défausser et une qui reste. */
    private const IN_HAND = 'ogn-114-298';

    private const RUNE = 'ogn-007-298';

    /** @var list<int> */
    private array $userIds = [];

    /**
     * **Le cycle ENTIER, pas à pas** — `#le-cycle`.
     *
     * Ce test est la recette de la task-39 : il lit ce que chaque pas produit plutôt que de
     * constater seulement l'état final, parce que trois des sept pas sont des états intermédiaires
     * qu'aucune lecture d'après-coup ne distinguerait (l'item Pending, la question ouverte, la
     * fenêtre de Reactions).
     */
    public function test_the_merchant_pays_its_base_cost_then_draws(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        $handBefore = $this->projection($client, $sessionId)['seats'][0]['hand'];
        self::assertCount(2, $handBefore, 'le montage tient bien deux cartes en main');

        // 1 — 144.4.a : le marchand marche.
        $this->act($client, $sessionId, 'move:p0:'.self::MERCHANT.':0:battlefield:0');

        // 2 — 455 / 383.3 : le cri a réveillé la capacité, et son item attend sur la Chain.
        $projection = $this->projection($client, $sessionId);
        self::assertCount(1, $projection['chain']['items'], '383.3 — la capacité est sur la Chain');
        self::assertSame('pending', $projection['chain']['items'][0]['status'], '329 — et elle est Pending');

        // 3 — 383.3.b.1 : le moteur ouvre le coût de base. C'est un pas IMPOSÉ, donc `advance`.
        self::assertTrue($projection['advance'], 'il reste un pas que le moteur fait seul');
        $step = $this->advance($client, $sessionId);
        self::assertSame('chain:await_base_cost', $step['actionId']);
        self::assertSame('383.3.b.1', $step['rule']);
        self::assertSame(1, $step['detail']['due'], '423.5 — le nombre vient de l’instruction');

        // 4 — 423.1.a : la question est posée au CONTRÔLEUR, et à lui seul.
        $projection = $this->projection($client, $sessionId);
        self::assertSame('choice', $projection['awaiting']['kind']);
        self::assertSame(0, $projection['awaiting']['seat']);
        self::assertSame('423.1.a', $projection['awaiting']['rule']);
        self::assertSame(1, $projection['awaiting']['detail']['remaining']);
        self::assertCount(
            2,
            $projection['awaiting']['detail']['candidates'],
            '423.1.a — la main entière est désignable',
        );
        self::assertFalse($projection['advance'], 'le SIÈGE est attendu, pas le moteur');

        // La capacité n'est toujours pas finalisée : c'est ce que la 383.3.b.1 exige.
        self::assertSame('pending', $projection['chain']['items'][0]['status']);

        $discarded = $projection['awaiting']['detail']['candidates'][0]['instanceId'];
        $this->act($client, $sessionId, 'choice:0:'.$discarded);

        // La carte est partie au Trash (423), et la main est descendue à une.
        $projection = $this->projection($client, $sessionId);
        self::assertCount(1, $projection['seats'][0]['hand'], '423 — une carte de moins');

        // 5 à 7 — le moteur finalise, la fenêtre s'ouvre, les deux sièges passent, ça résout.
        $steps = $this->drain($client, $sessionId);

        self::assertContains('chain:finalize_ability', $steps, '337.1 — le coût payé, elle se finalise');
        self::assertContains('chain:resolve_ability', $steps, '340.1 — et elle résout');

        // 414 — le `then` s'exécute : la main remonte à deux (une défaussée, une piochée).
        $projection = $this->projection($client, $sessionId);
        self::assertCount(2, $projection['seats'][0]['hand'], '414 — le `draw 1` a eu lieu');
        self::assertSame([], $projection['chain']['items'], '340.2 — la Chain est vide');
    }

    /**
     * <a id="impayable"></a>
     * **383.3.b.1 — une main VIDE ne paie pas, donc la capacité quitte la Chain sans résoudre.**
     *
     * C'est la seule chose que ce coût fait autrement qu'une défausse de résolution, et l'écart est
     * une règle : la 423.4 fait **ignorer** une instruction qu'une main ne peut pas honorer — donc
     * la suite s'exécuterait —, la 383.3.b.1 fait **échouer la finalisation**. Un marchand qui bouge
     * la main vide ne pioche donc pas.
     *
     * Sans ce test, la 423.4 et la 383.3.b.1 rendraient le même plateau dans le cas courant et se
     * distingueraient **uniquement ici**.
     */
    public function test_an_unpayable_base_cost_removes_the_ability_without_drawing(): void
    {
        [$client, $sessionId] = $this->game(handSize: 0);
        $client->loginUser($this->human());

        self::assertCount(0, $this->projection($client, $sessionId)['seats'][0]['hand']);

        $this->act($client, $sessionId, 'move:p0:'.self::MERCHANT.':0:battlefield:0');

        $step = $this->advance($client, $sessionId);
        self::assertSame('chain:base_cost_unpaid', $step['actionId'], '383.3.b.1 — le coût est impayable');
        self::assertSame('383.3.b.1', $step['rule']);

        $projection = $this->projection($client, $sessionId);
        self::assertSame([], $projection['chain']['items'], 'la capacité a quitté la Chain');
        self::assertCount(0, $projection['seats'][0]['hand'], '414 — et RIEN n’a été pioché');

        // 411.1 — le siège retrouve sa Main Phase : aucune question n'a été posée, et surtout
        // aucune n'est restée ouverte. C'est ce qui distingue « le coût est impayable » de « le
        // moteur s'est arrêté sur une question à laquelle rien ne sait répondre ».
        self::assertSame('discretionary', $projection['awaiting']['kind'], 'aucune question ne reste ouverte');
    }

    /**
     * **Le témoin** : l'unité sans capacité bouge et ne pose aucune question.
     *
     * Il se lit avec le premier ou pas du tout, exactement comme le couple de
     * `GameSessionMoveCompletedTest` `#le-couple` : sans lui, un défaut qui ouvrirait une question
     * sur n'importe quel Move passerait pour le comportement du marchand.
     */
    public function test_a_unit_without_an_ability_moves_without_asking_anything(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        $this->act($client, $sessionId, 'move:p0:'.self::PLAIN_UNIT.':0:battlefield:0');

        $projection = $this->projection($client, $sessionId);

        self::assertSame([], $projection['chain']['items'], '383.3 — rien n’écoute ce Move');
        self::assertCount(2, $projection['seats'][0]['hand'], 'ni défausse ni pioche');
    }

    /**
     * **Le siège d'en face voit l'attente et PAS ce qu'elle porte** — le ⚖️ n°1 de la 7b, vérifié
     * sur le second producteur de cette question.
     *
     * « Il doit défausser » est public : l'item attend sur la Chain, où le carton est posé face
     * visible (328). *Ce qu'il tient* ne l'est pas (108.7, et la 423.1.a dit « *may use **Private
     * Information*** »). C'est le même contrat que pour une résolution suspendue, et il tient ici
     * **sans une ligne de plus** — la projection ne lit pas le `stage`.
     */
    public function test_the_other_seat_sees_the_question_but_not_the_hand(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        $this->act($client, $sessionId, 'move:p0:'.self::MERCHANT.':0:battlefield:0');
        $this->advance($client, $sessionId);

        $client->loginUser($this->opponent());
        $awaiting = $this->projection($client, $sessionId)['awaiting'];

        self::assertSame('choice', $awaiting['kind'], '328 — la question elle-même est publique');
        self::assertSame(0, $awaiting['seat']);
        self::assertSame('423.1.a', $awaiting['rule']);
        self::assertArrayNotHasKey('detail', $awaiting, '108.7 — et sa main ne l’est pas');
    }

    /**
     * **Le SMART PASS ne passe pas pour un coût de base**, et c'est `#ni-la-419-3` vérifié sur le
     * second genre de suspension.
     *
     * `RiftboundSeatOffer::smartPasses()` refuse toute suspension **et** tout item Pending : les
     * deux gardes couvrent ce cas, chacune seule suffirait. Sans elles, le moteur « passerait pour »
     * un siège à qui personne n'a offert de fenêtre — 312.1.b n'accorde Priority à personne pendant
     * une finalisation — et la question de la 423.1.a disparaîtrait sans avoir été posée.
     */
    public function test_the_smart_pass_does_not_answer_a_base_cost(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        $this->act($client, $sessionId, 'move:p0:'.self::MERCHANT.':0:battlefield:0');
        $this->advance($client, $sessionId);

        $projection = $this->projection($client, $sessionId);

        self::assertFalse($projection['advance'], 'le moteur ne répond pas à la place du siège');
        self::assertSame('choice', $projection['awaiting']['kind'], 'la question reste posée');
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->userIds = [];
    }

    /**
     * @return array<string, mixed>
     */
    private function act(KernelBrowser $client, int $sessionId, string $actionId): array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => $actionId,
        ]);

        self::assertResponseIsSuccessful($actionId);

        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        return $payload;
    }

    /**
     * UN pas, et le pas qu'il a produit — jamais une rafale (`#la-boucle-du-navigateur`).
     *
     * @return array<string, mixed>
     */
    private function advance(KernelBrowser $client, int $sessionId): array
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
        ]);

        self::assertResponseIsSuccessful('POST /advance');

        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        /** @var array<string, mixed> $step */
        $step = $payload['data']['step'] ?? [];

        return $step;
    }

    /**
     * La boucle de `loop.js` : tant que `projection.advance` le dit, et pas au-delà.
     *
     * @return list<string> les identifiants des pas produits, dans l'ordre
     */
    private function drain(KernelBrowser $client, int $sessionId, int $ceiling = 30): array
    {
        $steps = [];

        while ($this->projection($client, $sessionId)['advance'] === true) {
            $step = $this->advance($client, $sessionId);
            $steps[] = (string) ($step['actionId'] ?? '');

            if (count($steps) > $ceiling) {
                self::fail('la boucle du navigateur ne se referme pas : ' . implode(', ', $steps));
            }
        }

        return $steps;
    }

    /**
     * @return array<string, mixed>
     */
    private function projection(KernelBrowser $client, int $sessionId): array
    {
        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));

        self::assertResponseIsSuccessful();

        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        /** @var array<string, mixed> $projection */
        $projection = $payload['data']['projection'];

        return $projection;
    }

    private function human(): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $user = $entityManager->find(User::class, $this->userIds[0]);
        \assert($user instanceof User);

        return $user;
    }

    private function opponent(): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $user = $entityManager->find(User::class, $this->userIds[1]);
        \assert($user instanceof User);

        return $user;
    }

    /**
     * @return array{0: KernelBrowser, 1: int}
     */
    private function game(int $handSize = 2): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $this->skipWithoutCorpus($entityManager);

        foreach ([0, 1] as $position) {
            $user = (new User())
                ->setEmail(sprintf('basecost-%d-%d@example.test', $position, random_int(1, 999999999)))
                ->setUsername(sprintf('basecost-%d-%d', $position, random_int(1, 999999999)))
                ->setPassword('x')
            ;
            $entityManager->persist($user);
            $entityManager->flush();
            $this->userIds[] = (int) $user->getId();
        }

        $board = $this->board($handSize);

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

        return [$client, (int) $session->getId()];
    }

    /**
     * Les deux unités sont **à la Base** (l'origine dont un Standard Move a besoin) et la main porte
     * ce que le coût de base ira chercher. Un seul Battlefield, contrôlé par personne : la 144.4.a
     * n'en demande pas plus.
     */
    private function board(int $handSize): Boardgame
    {
        $board = Boardgame::newDuel('m-base-cost', 'Seat zero', 'Seat one', rngSeed: 4242);

        foreach ([self::MERCHANT, self::PLAIN_UNIT] as $cardId) {
            $board->player(0)->base->add($this->instance(0, $cardId, ZoneId::Base));
        }

        for ($copy = 0; $copy < $handSize; $copy++) {
            $board->player(0)->hand->add($this->instance(0, self::IN_HAND, ZoneId::Hand, $copy));
        }

        $board->setBattlefields([new Battlefield($this->instance(0, 'a-battlefield', ZoneId::Battlefield))]);

        for ($copy = 0; $copy < 6; $copy++) {
            $board->player(0)->base->add($this->instance(0, self::RUNE, ZoneId::Base, $copy));
        }

        // 414 — le `then` du marchand pioche, donc le Main Deck ne doit pas être vide : un Burn Out
        // (432) répondrait à la place du tirage et brouillerait ce que ce fichier mesure.
        for ($copy = 0; $copy < 4; $copy++) {
            $board->player(0)->mainDeck->add($this->instance(0, self::IN_HAND, ZoneId::MainDeck, 10 + $copy));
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
            ->findBy(['originId' => [self::MERCHANT, self::PLAIN_UNIT, self::IN_HAND, self::RUNE]]);

        if (count($found) !== 4) {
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
