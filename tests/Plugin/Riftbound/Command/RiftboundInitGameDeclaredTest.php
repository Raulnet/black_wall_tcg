<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\DeclaredBehaviourOnSessionPath;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Garde (c) de la task 3.6 sur `riftbound:game:init` — un siège `cpu:declared:…` est refusé en le nommant,
 * `--dry-run` compris, et aucune session n'est écrite (`DeclaredBehaviourGuard` `#jamais-sur-le-chemin-de-session`).
 * Les deux decks sont posés dans une transaction annulée à la fin.
 */
final class RiftboundInitGameDeclaredTest extends KernelTestCase
{
    /** @return iterable<string, array{string, bool}> */
    public static function declaredSeats(): iterable
    {
        yield 'declared answers' => ['cpu:declared:pass', false];
        yield 'declared mulligan, canonical name' => ['cpu:declared:0,2', false];
        yield 'behind the plan prefix' => ['cpu:deck_plan:declared:pass', false];
        yield 'dry run' => ['cpu:declared:0,2', true];
    }

    #[DataProvider('declaredSeats')]
    public function test_a_declared_seat_is_refused(string $seat, bool $dryRun): void
    {
        $kernel = self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $entityManager->beginTransaction();

        try {
            [$deckOne, $deckTwo] = $this->decks($entityManager);
            $sessions = $entityManager->getRepository(GameSession::class)->count([]);

            $tester = new CommandTester((new Application($kernel))->find('riftbound:game:init'));
            $status = $tester->execute([
                '--deck1' => $deckOne,
                '--deck2' => $deckTwo,
                '--seat1' => 'human',
                '--seat2' => $seat,
                '--seed' => '5',
                '--dry-run' => $dryRun,
            ]);

            self::assertSame(Command::FAILURE, $status);
            $display = preg_replace('/\s+/', ' ', $tester->getDisplay()) ?? '';
            self::assertStringContainsString('declared behaviour', $display);
            self::assertSame($sessions, $entityManager->getRepository(GameSession::class)->count([]));
        } finally {
            $entityManager->rollback();
        }
    }

    /** Le nom du refus est celui que `POST /api/sessions` recopierait dans `meta.rule`. */
    public function test_the_refusal_names_its_requirement(): void
    {
        self::assertSame('RFT-IA-011', DeclaredBehaviourOnSessionPath::forSeat(1, 'declared:pass')->rule);
    }

    /**
     * Deux decks jouables au sens de `assertPlayable` — la forme de `GameSessionControllerTest::clientWithDecks()`.
     *
     * @return array{string, string}
     */
    private function decks(EntityManagerInterface $entityManager): array
    {
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => 'riftbound']);
        $cards = $entityManager->createQueryBuilder()
            ->select('c')->from(CardRiftbound::class, 'c')
            ->orderBy('c.originId', 'ASC')->setMaxResults(12)
            ->getQuery()->getResult();
        if (!$game instanceof Game || count($cards) < 12) {
            self::markTestSkipped('No Riftbound corpus in the database — run `make db-test` first.');
        }

        $names = [];
        foreach ([0, 1] as $seat) {
            $deck = (new Deck())->setName(sprintf('Init declared %d %s', $seat, uniqid()))->setGame($game);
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
            $names[] = (string) $deck->getName();
        }
        $entityManager->flush();

        return [$names[0], $names[1]];
    }
}
