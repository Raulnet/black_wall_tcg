<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Card\Entity\Card;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The rule of a checklist line became a per-game fragment in cyberpunk E4/5.1 (`deck/<slug>/_legality_rule.html.twig`):
 * Cyberpunk TCG links it to `/rules`, and every other game must render the page as before. This test holds the bytes
 * the inline `<span class="rb-legality__rule">{{ check.rule ?? '§20' }}</span>` of `show.html.twig` produced — the
 * same indentation before it, the same line break after it, no link — on a Riftbound deck and on a One Piece deck.
 *
 * The whole-page comparison, before and after the change, is a measurement of the task (5.1, `## Mesures`).
 */
final class DeckLegalityRuleOtherGamesTest extends WebTestCase
{
    use CardListOnePieceFixture;

    /** The bytes `show.html.twig` rendered around a rule before cyberpunk E4/5.1. */
    private const string RULE_BYTES = '#\n {40}<span class="rb-legality__rule">([^<]*)</span>\n {36}</div>#';

    protected function setUp(): void
    {
        $this->startOnePiece();
    }

    protected function tearDown(): void
    {
        $this->rollBackOnePiece();

        parent::tearDown();
    }

    public function test_a_one_piece_deck_renders_its_rules_as_before(): void
    {
        $game = $this->onePieceGame();
        $lines = [['leader', $this->card($game, 'OP16-001'), 1], ['main', $this->card($game, 'OP99-001'), 4]];

        $this->assertRulesAsBefore($this->persistDeck($game, $lines), '5.1.2');
    }

    public function test_a_riftbound_deck_renders_its_rules_as_before(): void
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $game = $games->findOneBy(['slug' => 'riftbound']);
        $cards = $this->entityManager()->getRepository(Card::class);
        $card = $game === null ? null : $cards->findOneBy(['game' => $game]);
        if ($game === null || $card === null) {
            self::markTestSkipped('Corpus absent — lancer `make db-test`.');
        }

        $this->assertRulesAsBefore($this->persistDeck($game, [['main', $card, 1]]), null);
    }

    private function assertRulesAsBefore(int $deckId, ?string $expectedRule): void
    {
        $crawler = $this->client->request('GET', sprintf('/decks/%d', $deckId));
        self::assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();

        $rows = $crawler->filter('.rb-legality .rb-legality__row')->count();
        self::assertGreaterThan(0, $rows);
        self::assertSame($rows, preg_match_all(self::RULE_BYTES, $html, $rules), 'One rule per row, byte for byte.');
        self::assertCount(0, $crawler->filter('.rb-legality a'), 'No rule is a link outside Cyberpunk TCG.');
        if ($expectedRule !== null) {
            self::assertContains($expectedRule, $rules[1]);
        }
    }

    /** @param list<array{string, Card, int}> $lines */
    private function persistDeck(Game $game, array $lines): int
    {
        $entityManager = $this->entityManager();
        $deck = (new Deck())->setName('E4 5.1 other game deck')->setImported(true)
            ->setGame($entityManager->find(Game::class, $game->getId()));
        foreach ($lines as [$section, $card, $quantity]) {
            $line = (new DeckCard())->setCard($card)->setSection($section)->setQuantity($quantity);
            $deck->addDeckCard($line);
            $entityManager->persist($line);
        }
        $entityManager->persist($deck);
        $entityManager->flush();

        return (int) $deck->getId();
    }

    private function card(Game $game, string $number): Card
    {
        $card = $this->entityManager()->find(Card::class, $this->onePieceCardId($game, $number));
        self::assertInstanceOf(Card::class, $card);

        return $card;
    }
}
