<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkHiddenCards;
use App\Repository\SessionDecisionRepository;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The effect requests through the Core's routes — cyberpunk E8/4.8: ONE whole game, a human (seat 0, `Hanako
 * Control`) against the CPU `baseline` (seat 1, RareTotem's YYR), seed 2026, chosen because the pure engine asks the
 * human every effect request there, has it activate an effect, and shows cards to each seat alone and to both (B12).
 * The human answers each effect request and activates by `/action` from the offer it is served — masked, in its
 * served order —, the CPU resolves its queue by `/advance`; every projection carries `effects`, names no card hidden
 * to the human but those an effect shows it, and the journal carries every answer with what it was about.
 *
 * `GameSessionCyberpunkEffectsRustTest` plays every test of this class again on the Rust engine (cyberpunk E12/4.1).
 */
class GameSessionCyberpunkEffectsTest extends WebTestCase
{
    use SessionsPlayedByPhp;

    private const int MAX_CALLS = 3000;

    private const array EFFECT_KINDS = ['optional_effect', 'choose_targets', 'choose_option', 'choose_number',
        'order_effects'];

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    private User $player;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $this->player = $users->findOneBy(['username' => 'player'])
            ?? self::markTestSkipped('Fixtures absentes — `make db-test`.');
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
        gc_collect_cycles();
    }

    public function test_a_human_answers_every_effect_request_by_the_routes_to_the_end_of_a_game(): void
    {
        $id = $this->start();
        $answered = [];
        $shown = 0;
        $calls = 0;
        $projection = $this->post(sprintf('/api/sessions/%d/advance', $id), ['seq' => 0])['data']['projection'];
        while (null === $projection['state']['result']) {
            self::assertLessThan(self::MAX_CALLS, ++$calls, 'the game did not end');
            $shown += $this->assertServed($id, $projection);
            $this->forgetTheCall();
            $asked = $projection['awaiting'];
            if (0 !== ($asked['seat'] ?? null)) {
                $projection = $this->post(sprintf('/api/sessions/%d/advance', $id), [
                    'seq' => $projection['sequence'],
                ])['data']['projection'];
                continue;
            }
            $actionId = self::baseline($asked, $projection['legalActions']);
            $kind = \in_array($asked['kind'], self::EFFECT_KINDS, true) ? $asked['kind']
                : (str_starts_with($actionId, 'activate') || str_starts_with($actionId, 'react_activate')
                    ? 'activate' : null);
            if (null !== $kind) {
                $answered[$kind] = ($answered[$kind] ?? 0) + 1;
            }
            $body = $this->post(sprintf('/api/sessions/%d/action', $id), [
                'seq' => $projection['sequence'],
                'actionId' => $actionId,
            ]);
            self::assertTrue($body['success'], (string) json_encode($body['error'] ?? null));
            $projection = $body['data'];
            if (null !== $kind && 'activate' !== $kind) {
                self::assertSame('answer', $projection['step']['kind']);
                self::assertSame(LegalAction::parse($actionId)?->designates, $projection['step']['chosen']);
            }
        }
        $this->assertServed($id, $projection);

        foreach ([...self::EFFECT_KINDS, 'activate'] as $kind) {
            self::assertGreaterThan(0, $answered[$kind] ?? 0, $kind . ' answered by the human');
        }
        self::assertGreaterThan(0, $shown, 'a card an effect showed the human, served by its identity');
        self::assertSame('finished', $this->session($id)->getStatus()->value);
        $this->assertTheJournalCarriesEveryEffectAnswer($id);
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return int the cards an effect shows the human at this rank
     */
    private function assertServed(int $id, array $projection): int
    {
        $snapshot = $this->entityManager()->getRepository(GameSnapshot::class)
            ->findOneBy(['session' => $id, 'sequence' => $projection['sequence']]);
        \assert($snapshot instanceof GameSnapshot);
        $state = GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
        $sights = Sights::of($state, $this->cards()->abilities());
        $hidden = CyberpunkHiddenCards::for($state, 0, $sights);
        $served = (string) json_encode($projection);
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                if ($hidden->hides($card->id)) {
                    self::assertDoesNotMatchRegularExpression(
                        '/(?<![\w-])' . preg_quote($card->id, '/') . '(?![\w-])/',
                        $served,
                        sprintf('%s is hidden to seat 0 at rank %d', $card->id, $projection['sequence']),
                    );
                }
            }
        }
        self::assertSame(['queue', 'resolving', 'suspended', 'replaced', 'sights'], array_keys($projection['effects']));
        $mine = array_keys(array_filter($sights, static fn (array $seats): bool => \in_array(0, $seats, true)));
        self::assertSame($mine, array_column($projection['effects']['sights'], 'card'));

        return \count($mine);
    }

    private function assertTheJournalCarriesEveryEffectAnswer(int $id): void
    {
        $repository = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($repository instanceof SessionDecisionRepository);
        $effects = 0;
        foreach ($repository->journalOf($this->session($id)) as $line) {
            self::assertSame('accepted', $line->getOutcome()->value, (string) $line->getRefusedReason());
            if (!\in_array($line->getKind(), self::EFFECT_KINDS, true)) {
                self::assertArrayNotHasKey('effect', $line->getDetail());
                continue;
            }
            ++$effects;
            $about = $line->getDetail()['effect'] ?? null;
            self::assertSame('order_effects' === $line->getKind(), null === $about, $line->getActionId());
            self::assertArrayHasKey('fact', $line->getDetail());
        }
        self::assertGreaterThan(0, $effects);
    }

    /**
     * What `baseline` answers to the offer the human is served, rebuilt from its identifiers in their served order.
     *
     * @param array<string, mixed>       $asked
     * @param list<array<string, mixed>> $actions
     */
    private static function baseline(array $asked, array $actions): string
    {
        $offer = new Offer(
            new PendingRequest(0, RequestKind::from((string) $asked['kind'])),
            array_map(static fn (array $action): LegalAction => LegalAction::parse((string) $action['id'])
                ?? self::fail('unreadable ' . $action['id']), $actions),
        );

        return CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
    }

    private function start(): int
    {
        $body = $this->post('/api/sessions', ['seed' => 2026, 'seats' => [
            ['deck' => $this->copy('Hanako Control'), 'controller' => 'human'],
            ['deck' => $this->copy("RareTotem's YYR Deck Updated 12.03.26"), 'controller' => 'cpu'],
        ]]);
        self::assertResponseStatusCodeSame(201);

        return (int) $body['data']['sessionId'];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function post(string $uri, array $payload): array
    {
        $this->client->loginUser($this->player);
        $this->client->request(
            'POST',
            $uri,
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
        );

        return (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    /** The cycles each call leaves, collected one call at a time (cyberpunk E8/4.6, the correction). */
    private function forgetTheCall(): void
    {
        $this->entityManager()->clear();
        gc_collect_cycles();
    }

    private function cards(): CyberpunkCards
    {
        $cards = static::getContainer()->get(CyberpunkCards::class);
        \assert($cards instanceof CyberpunkCards);

        return $cards;
    }

    private function session(int $id): GameSession
    {
        $session = $this->entityManager()->find(GameSession::class, $id);
        \assert($session instanceof GameSession);

        return $session;
    }

    /** A copy of an imported list, rows in the same order. */
    private function copy(string $name): int
    {
        $entityManager = $this->entityManager();
        $reference = $entityManager->getRepository(Deck::class)->findOneBy(['name' => $name, 'game' => $this->game])
            ?? self::markTestSkipped(sprintf('The list « %s » is not imported (make db-test).', $name));
        $rows = $reference->getDeckCards()->toArray();
        usort($rows, static fn (DeckCard $a, DeckCard $b): int => ($a->getId() ?? 0) <=> ($b->getId() ?? 0));
        $copy = (new Deck())->setName('E8 4.8 ' . $name)->setGame($this->game)
            ->setOwner($entityManager->find(User::class, $this->player->getId()));
        foreach ($rows as $row) {
            $copy->addDeckCard((new DeckCard())->setCard($row->getCard())->setQuantity($row->getQuantity())
                ->setSection((string) $row->getSection()));
        }
        $entityManager->persist($copy);
        $entityManager->flush();

        return (int) $copy->getId();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
