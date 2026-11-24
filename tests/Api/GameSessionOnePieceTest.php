<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionService;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Repository\DeckRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.3 — `POST /api/sessions` on two One Piece decks: `OnePieceSessionSetup`, through the generic route.
 *
 * The fixture — the game, the cards of the two demonstration lists and their decks, in a transaction rolled back after
 * each test — is `OnePieceSessions`, shared with the play test of E5/4.4.
 */
final class GameSessionOnePieceTest extends WebTestCase
{
    use OnePieceSessions;

    public function test_a_game_starts_on_two_decks_and_its_snapshot_0_is_the_state_before_the_setup(): void
    {
        $body = $this->post([['deck' => $this->decks[self::LISTS[0]]], [
            'deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu',
        ]], 7);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('setup', $body['data']['status']);
        self::assertSame(
            [['human', null], ['cpu', 'random_legal:kind']],
            array_map(
                static fn (array $seat): array => [$seat['controller'], $seat['behaviour']],
                $body['data']['seats'],
            ),
        );
        self::assertSame(0, $body['meta']['snapshotSequence']);
        self::assertSame(0, $body['meta']['turn']);
        self::assertSame('setup', $body['meta']['phase']);
        self::assertSame('5.2.1.2', $body['meta']['setup']['next']);

        $state = $body['data']['state'];
        self::assertSame([], JsonSchemaSubset::validate($state, self::schema()));
        $read = GameStateVersion::resume(GameStateVersion::CURRENT, $state);
        self::assertSame($body['meta']['setup']['artefacts'], $read->artefacts);
        foreach ($read->seats as $seat) {
            self::assertSame(1, $seat->zone(ZoneKind::Leader)->count());
            self::assertSame(50, $seat->zone(ZoneKind::Deck)->count());
            self::assertSame(0, $seat->zone(ZoneKind::Hand)->count() + $seat->zone(ZoneKind::Life)->count());
            self::assertCount(10, $seat->dons);
        }
        self::assertNull($read->pending);
        self::assertSame(0, $read->draws);

        [$list0, $list1] = [$this->text(self::LISTS[0]), $this->text(self::LISTS[1])];
        $draft = DraftRules::origin(new TrackedCorpus(), 7, $list0, $list1);
        self::assertSame(json_encode($draft->toArray()), json_encode($state), 'The Draft origin of the same lists.');
    }

    public function test_the_same_seed_gives_the_same_snapshot_0_to_the_byte(): void
    {
        $seats = [
            ['deck' => $this->decks[self::LISTS[0]]],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ];

        $one = $this->post($seats, 42);
        $two = $this->post($seats, 42);

        self::assertNotSame($one['data']['sessionId'], $two['data']['sessionId']);
        self::assertSame(json_encode($one['data']['state']), json_encode($two['data']['state']));
        self::assertNotSame(json_encode($one['data']['state']), json_encode($this->post($seats, 43)['data']['state']));
    }

    /**
     * Since E5/4.4 the play contract projects it; since E5/4.5 the projection of the seat the player holds (`masked`):
     * the decks hidden, nothing awaited, a step to take. The raw `state` beside it is the Core's, unmasked.
     */
    public function test_the_state_route_serves_the_snapshot_0_and_the_projection_of_the_seat(): void
    {
        $body = $this->post([['deck' => $this->decks[self::LISTS[0]]], [
            'deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu',
        ]], 7);

        $this->client->request('GET', sprintf('/api/sessions/%d/state', $body['data']['sessionId']));

        self::assertResponseIsSuccessful();
        $state = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(json_encode($body['data']['state']), json_encode($state['data']['state']));
        $projection = $state['data']['projection'];
        self::assertTrue($projection['masked']);
        self::assertSame([true], array_values(array_unique(array_column(
            $projection['state']['seats'][1]['zones']['deck'],
            'hidden',
        ))));
        self::assertArrayNotHasKey('seed', $projection['state']);
        self::assertNull($projection['awaiting']);
        self::assertTrue($projection['advance']);
    }

    public function test_an_illegal_deck_is_refused_with_its_lines(): void
    {
        $body = $this->post([['deck' => $this->decks['Illégal']], [
            'deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu',
        ]], 7);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('SETUP_REFUSED', $body['error']['code']);
        self::assertSame('5.2.1.1', $body['meta']['rule']);
        self::assertStringContainsString('un deck de 4 cartes, 50 exactement (5.1.2)', $body['error']['message']);
    }

    public function test_a_behaviour_off_the_list_and_a_human_at_seat_1_are_refused(): void
    {
        $deck0 = $this->decks[self::LISTS[0]];
        $deck1 = $this->decks[self::LISTS[1]];

        $body = $this->post([['deck' => $deck0], ['deck' => $deck1, 'controller' => 'cpu', 'behaviour' => 'keep']], 7);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('random_legal:kind', $body['error']['message']);

        $body = $this->post([['deck' => $deck0, 'controller' => 'cpu'], ['deck' => $deck1]], 7);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('SETUP_REFUSED', $body['error']['code']);
        self::assertSame('ADR 0365', $body['meta']['rule']);

        $sessions = static::getContainer()->get(GameSessionService::class);
        \assert($sessions instanceof GameSessionService);
        $decks = static::getContainer()->get(DeckRepository::class);
        \assert($decks instanceof DeckRepository);
        $game = $decks->find($deck0)?->getGame();
        \assert($game instanceof Game);
        $this->expectException(SessionSetupRefusedException::class);
        $seats = [SeatRequest::human(0, $decks->find($deck0)), SeatRequest::cpu(1, 'keep', $decks->find($deck1))];
        $sessions->start($game, $seats, 7, 'm');
    }
}
