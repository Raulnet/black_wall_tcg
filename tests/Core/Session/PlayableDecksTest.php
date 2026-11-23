<?php

declare(strict_types=1);

namespace App\Tests\Core\Session;

use App\Core\Contract\DeckLegalityInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Deck\Service\DeckLegalityService;
use App\Core\Game\Entity\Game;
use App\Core\Session\Service\PlayableDecks;
use App\Repository\DeckCardRepository;
use App\Repository\DeckRepository;
use App\User\Entity\User;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E6/4.1 — the decks a creation screen may offer: the viewer's or imported ones, whose checklist has no
 * `fail`. No game is named: the legality provider is a fake written below, judging by deck name.
 */
final class PlayableDecksTest extends TestCase
{
    public function test_only_imported_or_own_decks_without_a_failing_line_are_offered(): void
    {
        $viewer = $this->user(1);
        $decks = [
            'imported' => (new Deck())->setName('imported')->setImported(true),
            'imported-illegal' => (new Deck())->setName('imported-illegal')->setImported(true),
            'mine' => (new Deck())->setName('mine')->setOwner($viewer),
            'mine-open' => (new Deck())->setName('mine-open')->setOwner($viewer),
            'theirs' => (new Deck())->setName('theirs')->setOwner($this->user(2)),
            'nobody' => (new Deck())->setName('nobody'),
        ];

        $offered = $this->service(array_values($decks), true)->of($this->game(), $viewer);

        self::assertNotNull($offered);
        self::assertSame(['imported', 'mine', 'mine-open'], array_map(
            static fn (Deck $deck): ?string => $deck->getName(),
            $offered,
        ), 'an `open` line is not a violation; another account\'s draft is not offered');
        self::assertSame(['imported'], array_map(
            static fn (Deck $deck): ?string => $deck->getName(),
            (array) $this->service(array_values($decks), true)->of($this->game(), null),
        ), 'without an account, only the imported lists');
    }

    public function test_a_game_that_cannot_judge_a_deck_answers_null_never_an_empty_list(): void
    {
        self::assertNull($this->service([(new Deck())->setName('imported')->setImported(true)], false)
            ->of($this->game(), null));
    }

    /** @param list<Deck> $decks */
    private function service(array $decks, bool $judges): PlayableDecks
    {
        $repository = $this->createStub(DeckRepository::class);
        $repository->method('findByGameOrderedByName')->willReturn($decks);
        $deckCards = $this->createStub(DeckCardRepository::class);
        $deckCards->method('findByDeckGroupedBySection')->willReturn([]);

        return new PlayableDecks($repository, $deckCards, new DeckLegalityService($judges ? [$this->judge()] : []));
    }

    private function judge(): DeckLegalityInterface
    {
        return new class () implements DeckLegalityInterface {
            public function supports(Game $game): bool
            {
                return true;
            }

            public function checks(Deck $deck, array $sections, ?string $format = null): array
            {
                $status = match (true) {
                    str_ends_with((string) $deck->getName(), 'illegal') => LegalityCheck::FAIL,
                    str_ends_with((string) $deck->getName(), 'open') => LegalityCheck::OPEN,
                    default => LegalityCheck::PASS,
                };

                return [new LegalityCheck('a line', $status)];
            }
        };
    }

    private function user(int $id): User
    {
        $user = new User();
        (new \ReflectionProperty(User::class, 'id'))->setValue($user, $id);

        return $user;
    }

    private function game(): Game
    {
        return (new Game())->setName('Un jeu')->setSlug('un-jeu');
    }
}
