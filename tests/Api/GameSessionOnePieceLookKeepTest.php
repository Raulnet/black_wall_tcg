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
 * One-piece E5/4.23.2, ADR 0485 point 1 — look, keep, place the rest: the engine keeps its two requests, and the
 * first serves the second to come (`awaiting.next`, `OnePieceNextRequest`), one entry per enumerated answer, so that a
 * screen lays the window « Hand · Top · Bottom » out at once and sends two answers in a row without deciding anything.
 * Through the Core's routes, on a real card of the protocol's decks: OP16-034 « [On Play] Look at 3 cards from the top
 * of your deck; reveal up to 1 {Impel Down} type card and add it to your hand. Then, place the rest at the bottom of
 * your deck in any order » (the seventy games pose it six times).
 *
 * The board is the human's first `main` (seat 0, the red list, seed 7) re-dealt as a new rank, as
 * `GameSessionOnePieceEffectDiscardTest` deals it: the card in the hand, two {Impel Down} cards on top of the deck,
 * six DON!! active. The cards looked at are known to the seat that looks only: the other seat is served no request,
 * the spectator (no seat, the whole state) the same as the seat asked.
 */
final class GameSessionOnePieceLookKeepTest extends WebTestCase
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

    public function test_the_first_request_serves_the_arrangement_each_answer_leads_to_and_the_game_poses_it(): void
    {
        [$main, $card] = $this->arranged('OP16-034');
        $projection = $this->asked($main, $card);
        $awaiting = $projection['awaiting'];
        $sequence = (int) $projection['sequence'];
        self::assertSame(['target', 0, 'reveal'], [$awaiting['kind'], $awaiting['seat'], $awaiting['verb']]);
        $looked = array_slice($this->state($sequence)->seat(0)->zone(ZoneKind::Deck)->ids(), 0, 3);
        $answers = array_column($projection['legalActions'], 'id');
        self::assertContains('choose_nothing', $answers);
        self::assertSame($answers, array_column($awaiting['next'], 'answer'), 'one entry per answer, in its order');
        foreach ($awaiting['next'] as $entry) {
            $kept = 'choose_nothing' === $entry['answer'] ? [] : [substr($entry['answer'], strlen('choose_target:'))];
            $rest = array_values(array_diff($looked, $kept));
            self::assertSame(['target', 0, 'place', count($rest)], [
                $entry['awaiting']['kind'],
                $entry['awaiting']['seat'],
                $entry['awaiting']['verb'],
                $entry['awaiting']['amount'],
            ], $entry['answer']);
            self::assertSame([['key' => 'chosen', 'min' => count($rest), 'max' => count($rest), 'ranked' => true,
                'destination' => 'deck_bottom', 'order' => 'last_at_bottom']], $entry['awaiting']['zones']);
            self::assertCount(1, $entry['arrangements']);
            self::assertSame('place_in_order', $entry['arrangements'][0]['kind']);
            self::assertEqualsCanonicalizing($rest, $entry['arrangements'][0]['candidates'], $entry['answer']);
        }

        $theirs = $this->projectionOf($sequence, 1);
        self::assertSame([null, [], []], [$theirs['awaiting'], $theirs['legalActions'], $theirs['arrangements']]);
        self::assertSame($awaiting['next'], $this->projectionOf($sequence, null)['awaiting']['next']);
        $this->example($sequence, 'effect-request-look-keep.json');

        // the screen sends the first answer, then — the second request served — the second: what `next` announced
        $entry = $awaiting['next'][0];
        $second = $this->rested($this->act($sequence, $entry['answer']));
        self::assertSame($entry['awaiting'], $second['awaiting']);
        self::assertSame($entry['arrangements'], $second['arrangements']);
        $this->example((int) $second['sequence'], 'effect-request-look-keep-second.json');
        $order = array_reverse($entry['arrangements'][0]['candidates']);
        $done = $this->rested($this->act((int) $second['sequence'], 'place_in_order:' . implode(',', $order)));
        $deck = $this->state((int) $done['sequence'])->seat(0)->zone(ZoneKind::Deck)->ids();
        self::assertSame($order, array_slice($deck, -count($order)), 'the last placed is the bottom card');
    }

    public function test_a_request_that_leads_to_no_arrangement_serves_next_null(): void
    {
        [$main, $card] = $this->arranged('OP17-082'); // « Draw 2 cards and trash 2 cards from your hand »
        $projection = $this->asked($main, $card);
        self::assertSame('trash', $projection['awaiting']['verb']);
        self::assertNull($projection['awaiting']['next']);
    }

    /**
     * The human's first `main` re-dealt as a new rank: the first card of the hand renamed `$number`, the two top cards
     * of the deck OP16-034 ({Impel Down}), six DON!! active.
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
            $data['zones']['deck'][0]['card'] = 'OP16-034';
            $data['zones']['deck'][1]['card'] = 'OP16-034';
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
        $projection = $this->rested(null === $opened['payment'] ? $opened : $this->act($sequence, 'pay_cost'));
        self::assertSame(['target', 0], [$projection['awaiting']['kind'], $projection['awaiting']['seat']]);

        return $projection;
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed> the projection once its imposed steps are taken (`/advance`)
     */
    private function rested(array $projection): array
    {
        $this->entityManager()->clear();
        for ($moves = 0; $moves < 20 && $projection['advance']; ++$moves) {
            $body = $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $projection['sequence']]);
            $projection = $body['data']['projection'];
            $this->entityManager()->clear();
        }

        return $projection;
    }

    /** What the three readers are served at `$rank`, written only when asked (`ONEPIECE_STEP_MEASURE=1`). */
    private function example(int $rank, string $file): void
    {
        $served = [];
        foreach (['seat 0' => 0, 'seat 1' => 1, 'spectator' => null] as $reader => $seat) {
            $projection = $this->projectionOf($rank, $seat);
            $served[$reader] = ['awaiting' => $projection['awaiting'], 'arrangements' => $projection['arrangements'],
                'legalActions' => array_column($projection['legalActions'], 'id')];
        }
        $this->writeExample($file, $served);
    }
}
