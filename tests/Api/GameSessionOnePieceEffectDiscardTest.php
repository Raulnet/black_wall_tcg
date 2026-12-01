<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceSessionState;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.23.1, ADR 0479 — a request of an effect that discards from the hand says so: `awaiting.verb` is
 * `trash`, the verb of the instruction as its artefact writes it, on candidates of the seat's own hand; the box of the
 * cards chosen goes to the trash, the last chosen on top (3.1.7, ADR 0302). Through the Core's routes, on a real card
 * of the protocol's decks: OP17-082 « [On Play] Draw 2 cards and trash 2 cards from your hand », the request the
 * seventy games pose sixteen times (koala / robin #10, rank 72).
 *
 * The board is the human's first `main` (seat 0, the red list, seed 7) re-dealt as a new rank, as
 * `GameSessionOnePieceEffectCostTest` deals it: the card in the hand, six DON!! active.
 */
final class GameSessionOnePieceEffectDiscardTest extends WebTestCase
{
    use OnePieceBattleRanks;
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }

    private const int SEED = 7;

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_the_discard_of_an_effect_is_served_with_its_verb_and_the_trash_as_its_destination(): void
    {
        [$main, $card] = $this->arranged('OP17-082');
        $projection = $this->asked($main, $card);
        $awaiting = $projection['awaiting'];
        $sequence = (int) $projection['sequence'];
        self::assertSame(['target', 0, 'trash'], [$awaiting['kind'], $awaiting['seat'], $awaiting['verb']]);
        self::assertSame($card, $awaiting['source']['card']);
        $hand = $this->state($sequence)->seat(0)->zone(ZoneKind::Hand)->ids();
        $candidates = $projection['arrangements'][0]['candidates'] ?? array_merge([], ...array_column(
            $projection['legalActions'],
            'designates',
        ));
        self::assertNotSame([], $candidates);
        self::assertSame([], array_diff($candidates, $hand), 'every candidate is a card of the seat\'s hand');
        $boxes = array_map(static fn (array $zone): array => [$zone['destination'], $zone['order']], $awaiting['zones']);
        self::assertSame([['trash', 'last_on_top']], $boxes);

        $theirs = $this->projectionOf($sequence, 1);
        self::assertSame([null, [], []], [$theirs['awaiting'], $theirs['legalActions'], $theirs['arrangements']]);
        $spectator = $this->projectionOf($sequence, null)['awaiting'];
        self::assertSame([$awaiting['verb'], $awaiting['zones']], [$spectator['verb'], $spectator['zones']]);
        $this->example($sequence);
    }

    /**
     * The human's first `main` re-dealt as a new rank: the first card of the hand renamed `$number`, six DON!! active.
     *
     * @return array{0: array<string, mixed>, 1: string} the projection, the identity of the card
     */
    private function arranged(string $number): array
    {
        $this->humanUntil(self::SEED, 'end_main_phase');
        $states = static::getContainer()->get(OnePieceSessionState::class);
        \assert($states instanceof OnePieceSessionState);
        [, $state] = $states->latest($this->session());
        $game = CostGames::hand(new LiveGame($state), 0, [$number]);
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $active = 0;
            foreach ($data['don'] as $index => $don) {
                $active += 'active' === $don['state'] ? 1 : 0;
                if ('deck' === $don['state'] && $active < 6) {
                    $data['don'][$index]['state'] = 'active';
                    ++$active;
                }
            }

            return $data;
        });
        $states->write($this->session(), $game->state);
        $states->commit($this->session(), $game->state);
        $card = $game->state->seat(0)->zone(ZoneKind::Hand)->ids()[0];
        $this->entityManager()->clear();
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $this->id));
        $content = (string) $this->client->getResponse()->getContent();
        $projection = ((array) json_decode($content, true, flags: JSON_THROW_ON_ERROR))['data']['projection'];
        self::assertSame(['main', 0], [$projection['awaiting']['kind'], $projection['awaiting']['seat']]);

        return [$projection, $card];
    }

    /**
     * `$card` played and paid, then the game advanced until its effect asks the human a `target`.
     *
     * @param array<string, mixed> $main
     *
     * @return array<string, mixed> the projection that asks
     */
    private function asked(array $main, string $card): array
    {
        $sequence = (int) $main['sequence'];
        $opened = $this->act($sequence, 'play_card:' . $card);
        $projection = null === $opened['payment'] ? $opened : $this->act($sequence, 'pay_cost');
        for ($moves = 0; $moves < 20 && $projection['advance']; ++$moves) {
            $body = $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $projection['sequence']]);
            $projection = $body['data']['projection'];
            $this->entityManager()->clear();
        }
        self::assertSame(['target', 0], [$projection['awaiting']['kind'], $projection['awaiting']['seat']]);

        return $projection;
    }

    /** What the three readers are served at `$rank`, written only when asked (`ONEPIECE_STEP_MEASURE=1`). */
    private function example(int $rank): void
    {
        $served = [];
        foreach (['seat 0' => 0, 'seat 1' => 1, 'spectator' => null] as $reader => $seat) {
            $projection = $this->projectionOf($rank, $seat);
            $served[$reader] = ['awaiting' => $projection['awaiting'], 'arrangements' => $projection['arrangements'],
                'legalActions' => array_column($projection['legalActions'], 'id')];
        }
        $this->writeExample('effect-request-discard.json', $served);
    }
}
