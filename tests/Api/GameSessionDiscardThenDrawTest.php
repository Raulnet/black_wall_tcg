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
 * **« *discard 1, then draw 1* » en tête d'une déclenchée, de bout en bout** (423.4, 359.3.e.11, task-225 RUP5) —
 * le cycle entier de `Traveling Merchant`, la carte qui a fait naître la doctrine du grain.
 *
 * ```
 * 423.4.     When Discarding is part of an effect, then a player must Discard as many cards as possible from
 *            their hand. If instructed to discard more cards than they have in their hand, further discard
 *            instructions are negated. … Regardless of how many cards they discard, they then draw 2.
 * 423.1.a.   The player who is performing the action chooses which cards to send to their Trash.
 * ```
 *
 * <a id="le-cycle"></a>
 * ## Le cycle, et chaque pas est une règle
 *
 * | # | Ce qui se produit | Règle |
 * |---|---|---|
 * | 1 | le siège déplace le marchand (`move:`) | 144.4.a |
 * | 2 | le Move accompli est **crié** et le Cleanup pose l'item | 455, 383.3 |
 * | 3 | le moteur **finalise** la capacité — aucun coût de base | 337.1 |
 * | 4 | la fenêtre de Reactions s'ouvre, les deux sièges passent | 359.3.c, 338.1.b |
 * | 5 | la capacité résout et s'arrête sur la défausse : le siège désigne une carte de sa main (`choice:`) | 340.1, 423.1.a |
 * | 6 | la suite s'exécute : `draw 1` | 414 |
 *
 * **Jusqu'à RUP5 la défausse était le COÛT DE BASE de la 383.3.b** (task-39) : payée à la finalisation, et une main
 * vide retirait la capacité sans pioche. La 423.4 de la révision 2026-10-09 prend `Undercover Agent` (« *Discard 2,
 * then draw 2* ») pour exemple d'une défausse NIÉE dont la suite s'exécute quand même : c'est une instruction
 * (`RiftboundEffectCompiler` `#defausser-puis-est-une-suite`). Les coûts de base de la 383.3.b restent ceux qu'elle
 * cite — « *Recycle me TO ready your runes* » (`Ekko, Recurrent`).
 *
 * <a id="pourquoi-ici"></a>
 * ## Pourquoi ce fichier et pas un scénario rejouable
 *
 * Même raison que `GameSessionMoveCompletedTest` `#pourquoi-ici` : la famille
 * `tests/Plugin/Riftbound/Scenario/` court **sans base de données** et appelle `StandardMove`
 * directement, donc elle ne traverse ni l'offre, ni le détecteur de déclenchements, ni la boucle de
 * `POST /advance` qui rythme les pas.
 *
 * <a id="la-boucle-du-navigateur"></a>
 * ## La boucle est celle du NAVIGATEUR, jamais une rafale
 *
 * `advance()` est appelé **tant que `projection.advance` le dit**, comme `loop.js` le fait, et pas
 * en rafale. C'est la leçon du Showdown qui ne se refermait pas
 * (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#showdown-ne-se-refermait-pas`).
 */
final class GameSessionDiscardThenDrawTest extends WebTestCase
{
    /**
     * `Traveling Merchant` (ogn-185-298) — « *When I move, discard 1, then draw 1* », 2 Energy. Deux instructions
     * depuis RUP5 (423.4), et plus un coût de base suivi d'un effet.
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
     */
    public function test_the_merchant_discards_then_draws_at_resolution(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        self::assertCount(2, $this->projection($client, $sessionId)['seats'][0]['hand'], 'le montage tient deux cartes');

        // 1 — 144.4.a : le marchand marche.
        $this->act($client, $sessionId, 'move:p0:'.self::MERCHANT.':0:battlefield:0');

        // 2 — 455 / 383.3 : le cri a réveillé la capacité, et son item attend sur la Chain.
        $projection = $this->projection($client, $sessionId);
        self::assertCount(1, $projection['chain']['items'], '383.3 — la capacité est sur la Chain');
        self::assertSame('pending', $projection['chain']['items'][0]['status'], '329 — et elle est Pending');

        // 3 — 337.1 : aucun coût de base à payer, le moteur la finalise.
        $steps = $this->drain($client, $sessionId);
        self::assertContains('chain:finalize_ability', $steps, '337.1 — finalisée sans question');
        self::assertNotContains('chain:await_base_cost', $steps, '423.4 — la défausse n’est plus un coût de base');

        // 4 et 5 — la fenêtre de Reactions, puis la résolution qui s'arrête sur la défausse (423.1.a).
        $awaiting = $this->untilAwaiting($client, $sessionId, 'choice');
        self::assertSame(0, $awaiting['seat']);
        self::assertSame('423.1.a', $awaiting['rule']);
        self::assertCount(2, $awaiting['detail']['candidates'], '423.1.a — la main entière est désignable');

        $this->act($client, $sessionId, 'choice:0:'.$awaiting['detail']['candidates'][0]['instanceId']);
        $this->drain($client, $sessionId);

        // 6 — 414 : la main remonte à deux (une défaussée, une piochée).
        $projection = $this->projection($client, $sessionId);
        self::assertCount(2, $projection['seats'][0]['hand'], '414 — le `draw 1` a eu lieu');
        self::assertSame([], $projection['chain']['items'], '340.2 — la Chain est vide');
    }

    /**
     * <a id="main-vide"></a>
     * **423.4 — une main VIDE : la défausse est NIÉE, et la pioche a lieu.** C'est le test qui disait l'inverse
     * jusqu'à RUP5 (la 383.3.b.1 retirait la capacité) : la 423.4 dit maintenant, sur son propre exemple,
     * « *Regardless of how many cards they discard, they then draw 2* ».
     */
    public function test_an_empty_hand_negates_the_discard_and_still_draws(): void
    {
        [$client, $sessionId] = $this->game(handSize: 0);
        $client->loginUser($this->human());

        $this->act($client, $sessionId, 'move:p0:'.self::MERCHANT.':0:battlefield:0');
        $this->untilAwaiting($client, $sessionId, 'discretionary');

        $projection = $this->projection($client, $sessionId);
        self::assertSame([], $projection['chain']['items'], 'la capacité a résolu');
        self::assertCount(1, $projection['seats'][0]['hand'], '423.4 — la défausse niée, la pioche a lieu');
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
     * **Le siège d'en face voit l'attente et PAS ce qu'elle porte** — le ⚖️ n°1 de la 7b, sur une défausse de
     * résolution : « il doit défausser » est public (328), *ce qu'il tient* ne l'est pas (108.7, 423.1.a).
     */
    public function test_the_other_seat_sees_the_question_but_not_the_hand(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        $this->act($client, $sessionId, 'move:p0:'.self::MERCHANT.':0:battlefield:0');
        $this->untilAwaiting($client, $sessionId, 'choice');

        $client->loginUser($this->opponent());
        $awaiting = $this->projection($client, $sessionId)['awaiting'];

        self::assertSame('choice', $awaiting['kind'], '328 — la question elle-même est publique');
        self::assertSame(0, $awaiting['seat']);
        self::assertSame('423.1.a', $awaiting['rule']);
        self::assertArrayNotHasKey('detail', $awaiting, '108.7 — et sa main ne l’est pas');
    }

    /**
     * **Le SMART PASS ne répond pas à une défausse** (`#ni-la-419-3`) : `RiftboundSeatOffer::smartPasses()` refuse
     * toute suspension, et la question de la 423.1.a ne disparaît pas sans avoir été posée.
     */
    public function test_the_smart_pass_does_not_answer_a_discard(): void
    {
        [$client, $sessionId] = $this->game();
        $client->loginUser($this->human());

        $this->act($client, $sessionId, 'move:p0:'.self::MERCHANT.':0:battlefield:0');
        $this->untilAwaiting($client, $sessionId, 'choice');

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
     * La boucle du navigateur jusqu'à l'attente `$kind`, chaque siège passant sa Priority dans une fenêtre de
     * Reactions (359.3.c) — les deux sièges sont humains, donc chacun répond sous son identité.
     *
     * @return array<string, mixed>
     */
    private function untilAwaiting(KernelBrowser $client, int $sessionId, string $kind): array
    {
        for ($i = 0; $i < 20; ++$i) {
            $this->drain($client, $sessionId);
            $awaiting = $this->projection($client, $sessionId)['awaiting'];

            if ($awaiting['kind'] === $kind) {
                $client->loginUser($this->human());

                /** @var array<string, mixed> $seen */
                $seen = $this->projection($client, $sessionId)['awaiting'];

                return $seen;
            }

            if ($awaiting['kind'] !== 'reaction') {
                self::fail(sprintf('attendu « %s », le moteur attend « %s »', $kind, (string) $awaiting['kind']));
            }

            $client->loginUser($awaiting['seat'] === 0 ? $this->human() : $this->opponent());
            $this->act($client, $sessionId, 'chain:pass_priority');
        }

        self::fail(sprintf('l’attente « %s » n’a jamais été atteinte', $kind));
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
