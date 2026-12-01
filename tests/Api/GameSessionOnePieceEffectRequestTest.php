<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceEngine;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.23 — the requests of an effect served to a human against the CPU, through the Core's routes: what
 * `awaiting` says of the effect that asks (`source`, `upTo`, `declinable`, `zones`), nothing of it to the other seat;
 * each answer, its rank said in full (`choose`, or nothing but its effects), its line in English and in French; and
 * `idle` on every action served whose head « si » is false. The human plays the first list (Ace, red) — the second for
 * `idle`, which the first never serves it — and answers as
 * a player who plays every card and effect it can would (`next()`); the order of effects, which no game of these lists
 * plays, is proved on an arranged board (`AnswerStepsTest`).
 */
final class GameSessionOnePieceEffectRequestTest extends WebTestCase
{
    use OnePieceBattleRanks;
    use OnePieceSessions;

    /** What the human prefers, in order, when no request of an effect is asked — a player who plays everything. */
    private const array PLAYS = ['pay_cost', 'activate_effect:', 'play_card:', 'choose_target:', 'apply_effect',
        'choose_option', 'reveal_trigger', 'end_main_phase', 'no_block', 'no_counter'];

    private ?OnePieceEngine $engine = null;

    public function test_a_target_up_to_one_is_served_with_its_effect_and_a_card_chosen_is_said_in_full(): void
    {
        $projection = $this->until(2, static fn (array $one): bool => self::offers($one, 'choose_nothing'));
        $awaiting = $this->assertEffectRequest($projection, 'target', upTo: true, declinable: true);
        self::assertSame([], $awaiting['zones']);
        $answer = $this->first($projection, 'choose_target:');
        $after = $this->act((int) $projection['sequence'], $answer);
        $chosen = explode(',', substr($answer, strlen('choose_target:')));
        $this->assertAnswered((int) $after['sequence'], [['kind' => 'choose', 'seat' => 0, 'cards' => $chosen]]);
        $keys = array_column($this->journalOf((int) $after['sequence']), 'key');
        self::assertContains($keys, [['effect.choose'], ['effect.choose_count']]);
        $this->writeExample('effect-request-target.json', ['awaiting' => $awaiting, 'answer' => $answer,
            'step' => $this->step((int) $after['sequence'], null), 'journal' => $this->journalOf(
                (int) $after['sequence'],
            )]);
    }

    public function test_choosing_nothing_serves_no_move_and_its_line(): void
    {
        $projection = $this->until(2, static fn (array $one): bool => self::offers($one, 'choose_nothing'));
        $after = $this->act((int) $projection['sequence'], 'choose_nothing');
        $this->assertAnswered((int) $after['sequence'], []);
        $this->assertOneLine((int) $after['sequence'], 'effect.choose_nothing', ['subject' => 'Player 1'], [
            '%s choose nothing',
            '%s ne choisit rien',
        ]);
    }

    public function test_a_target_of_exactly_one_is_no_ceiling_and_cannot_be_declined(): void
    {
        $projection = $this->until(4, static fn (array $one): bool => 'target' === ($one['awaiting']['kind'] ?? null)
            && !self::offers($one, 'choose_nothing') && [] === $one['arrangements']);
        $this->assertEffectRequest($projection, 'target', upTo: false, declinable: false);
        $after = $this->act((int) $projection['sequence'], $this->first($projection, 'choose_target:'));
        self::assertArrayNotHasKey('partial', $this->step((int) $after['sequence'], null));
    }

    public function test_cards_placed_in_order_are_served_with_their_box_and_chosen_in_that_order(): void
    {
        $projection = $this->until(1, static fn (array $one): bool => [] !== $one['arrangements']);
        $awaiting = $this->assertEffectRequest($projection, 'target', upTo: false, declinable: false);
        $arrangement = $projection['arrangements'][0];
        $sizes = array_map('intval', (array) $arrangement['sizes']);
        [$least, $size] = [(int) min([...$sizes, PHP_INT_MAX]), (int) max([...$sizes, 0])];
        // one-piece E5/4.23.1, ADR 0485 point 3: « place the rest at the bottom of your deck in any order », the last
        // designated the bottom card — the same to the spectator, nothing to the CPU's seat
        $zones = [['key' => 'chosen', 'min' => $least, 'max' => $size, 'ranked' => true,
            'destination' => 'deck_bottom', 'order' => 'last_at_bottom']];
        self::assertSame($zones, $awaiting['zones']);
        $this->assertReaders((int) $projection['sequence'], 'zones', $zones);
        $candidates = array_slice((array) $arrangement['candidates'], 0, $size);
        $cards = array_values(array_map(strval(...), array_reverse($candidates)));
        $answer = $arrangement['kind'] . ':' . implode(',', $cards) . ($arrangement['sides'] ? '=0' : '');
        $after = $this->act((int) $projection['sequence'], $answer);
        $sequence = (int) $after['sequence'];
        $this->assertAnswered($sequence, [['kind' => 'choose', 'seat' => 0, 'cards' => $cards]]);
        $this->assertOneLine($sequence, 'effect.choose_count', ['subject' => 'Player 1', 'count' => count($cards)], [
            '%s choose ' . count($cards) . ' cards',
            '%s choisit ' . count($cards) . ' cartes',
        ]);
        $this->writeExample('effect-request-arrangement.json', ['awaiting' => $awaiting,
            'arrangements' => $projection['arrangements'], 'answer' => $answer,
            'step' => $this->step($sequence, null), 'other' => $this->step($sequence, 1)]);
    }

    public function test_an_option_is_answered_without_a_move_and_its_line_says_which(): void
    {
        $projection = $this->until(1, static fn (array $one): bool => self::offers($one, 'choose_option'));
        $awaiting = $this->assertEffectRequest($projection, 'choice', upTo: false, declinable: false);
        // one-piece E5/4.23.1, ADR 0480: each option with the text of its branch, as the artefact cuts it (OP16-118)
        $options = [['id' => 'choose_option=0', 'text' => 'reveal up to 1 [Monkey.D.Luffy]'],
            ['id' => 'choose_option=1', 'text' => 'up to 1 card with a type including "Whitebeard Pirates"']];
        self::assertSame($options, $awaiting['options']);
        self::assertSame(array_column($options, 'id'), array_column($projection['legalActions'], 'id'));
        $this->assertReaders((int) $projection['sequence'], 'options', $options);
        $after = $this->act((int) $projection['sequence'], 'choose_option=1');
        $this->assertAnswered((int) $after['sequence'], []);
        $this->assertOneLine((int) $after['sequence'], 'effect.option', ['subject' => 'Player 1', 'count' => 2], [
            '%s choose option 2',
            '%s choisit l\'option 2',
        ]);
        $this->writeExample('effect-request-option.json', ['awaiting' => $awaiting,
            'legalActions' => $projection['legalActions'], 'journal' => $this->journalOf((int) $after['sequence'])]);
    }

    public function test_an_effect_declined_serves_its_effect_alone_and_the_line_of_the_refusal(): void
    {
        $projection = $this->until(6, static fn (array $one): bool => self::offers($one, 'decline_effect'));
        $awaiting = $this->assertEffectRequest($projection, 'choice', upTo: false, declinable: true);
        $after = $this->act((int) $projection['sequence'], 'decline_effect');
        $sequence = (int) $after['sequence'];
        $this->assertAnswered($sequence, []);
        $number = $this->state($sequence - 1)->seat(0)->cardsById()[$awaiting['source']['card']]->cardNumber;
        // OP16-009's « You may … : » cost declined: `effect.decline_cost` (one-piece E5/4.24), no longer `effect.decline`
        $this->assertOneLine($sequence, 'effect.decline_cost', ['subject' => 'Player 1', 'number' => $number], [
            '%s do not pay the cost of %s',
            '%s ne paie pas le coût de %s',
        ]);
    }

    /**
     * 6.13 — an action offered whose head « si » is false (`Resolve/HeadCondition`) carries `idle: true`, its
     * identifier the one the engine offers; the others carry no `idle` (`until()` checks every projection served).
     */
    public function test_an_action_whose_head_condition_is_false_is_served_idle_under_its_own_identifier(): void
    {
        $projection = $this->until(1, static fn (array $one): bool => [] !== array_filter(
            $one['legalActions'],
            static fn (array $action): bool => true === ($action['idle'] ?? null),
        ), [self::LISTS[1], self::LISTS[0]]);
        $idle = array_values(array_filter($projection['legalActions'], static fn (array $action): bool => isset(
            $action['idle'],
        )));
        $action = $idle[0];
        self::assertSame(['id', 'kind', 'label', 'designates', 'value', 'idle'], array_keys($action));
        $rebuilt = new LegalAction(ActionKind::from($action['kind']), $action['designates'], $action['value']);
        self::assertSame($rebuilt->id, $action['id']);
        $this->writeExample('effect-request-idle.json', $action);
    }

    /**
     * @param array<string, mixed> $projection the human's
     *
     * @return array<string, mixed> the `awaiting` served, checked: its effect named with its text, nothing to the CPU
     */
    private function assertEffectRequest(array $projection, string $kind, bool $upTo, bool $declinable): array
    {
        $awaiting = $projection['awaiting'];
        self::assertSame([$kind, 0, $upTo, $declinable], [$awaiting['kind'], $awaiting['seat'], $awaiting['upTo'],
            $awaiting['declinable']]);
        $current = $this->state((int) $projection['sequence'])->resolution->current?->effect;
        self::assertNotNull($current);
        $text = null;
        foreach ((new ArtefactFiles())->effects($current->number) as $effect) {
            $text = $effect->id() === $current->effect ? $effect->node->node('source')?->string('text') : $text;
        }
        self::assertSame(
            ['card' => $current->card, 'effect' => $current->effect, 'text' => $text],
            $awaiting['source'],
        );
        self::assertNotNull($text);
        $other = $this->projectionOf((int) $projection['sequence'], 1);
        self::assertSame([null, [], []], [$other['awaiting'], $other['legalActions'], $other['arrangements']]);

        return $awaiting;
    }

    /**
     * One-piece E5/4.23.1 — `awaiting.$key` at `$rank` is `$expected` to the human asked and to the spectator, and the
     * CPU's seat, which is not asked, is served no request at all.
     */
    private function assertReaders(int $rank, string $key, mixed $expected): void
    {
        self::assertSame($expected, $this->projectionOf($rank, 0)['awaiting'][$key]);
        self::assertNull($this->projectionOf($rank, 1)['awaiting']);
        self::assertSame($expected, $this->projectionOf($rank, null)['awaiting'][$key]);
    }

    /**
     * The rank of the answer: said in full, `respond_to_effect` by the human, its moves but its `effect` ones `$moves`
     * (each `choose` its cards by identity), the cards chosen by their place to the CPU's seat when it does not see
     * them.
     *
     * @param list<array{kind: string, seat: int, cards: list<string>}> $moves
     */
    private function assertAnswered(int $sequence, array $moves): void
    {
        $step = $this->step($sequence, null);
        self::assertSame(['respond_to_effect', 0, false], [$step['kind'], $step['seat'], $step['partial'] ?? false]);
        self::assertSame(array_map(static fn (array $move): array => [...$move, 'cards' => array_map(
            static fn (string $card): array => ['card' => $card],
            $move['cards'],
        )], $moves), self::others($step));
        $theirs = self::others($this->step($sequence, 1));
        $hidden = OnePieceHiddenCards::for($this->state($sequence - 1), 1);
        foreach ($moves as $index => $move) {
            self::assertSame(
                array_map(static fn (string $card): array => $hidden->hides($card)
                ? ['card' => $hidden->name($card), 'hidden' => true] : ['card' => $card], $move['cards']),
                $theirs[$index]['cards'],
            );
        }
    }

    /**
     * @param array<string, mixed> $step
     *
     * @return list<array<string, mixed>>
     */
    private static function others(array $step): array
    {
        return array_values(array_filter($step['moves'], static fn (array $move): bool => 'effect' !== $move['kind']));
    }

    /**
     * The human (seat 0, the first list unless `$lists` says) against the CPU, from `$seed`, played on by `next()`
     * until `$stop` holds for the projection it is served; every projection on the way serves `idle` exactly on
     * the actions the engine offers idle.
     *
     * @param callable(array<string, mixed>): bool $stop
     * @param array{string, string}                $lists the human's list, then the CPU's
     *
     * @return array<string, mixed>
     */
    private function until(int $seed, callable $stop, array $lists = self::LISTS): array
    {
        $body = $this->post([
            ['deck' => $this->decks[$lists[0]], 'controller' => 'human'],
            ['deck' => $this->decks[$lists[1]], 'controller' => 'cpu'],
        ], $seed);
        self::assertResponseStatusCodeSame(201);
        $this->id = (int) $body['data']['sessionId'];
        $this->client->loginUser($this->player());
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $this->id));
        $content = (string) $this->client->getResponse()->getContent();
        $projection = ((array) json_decode($content, true, flags: JSON_THROW_ON_ERROR))['data']['projection'];
        for ($moves = 0; $moves < 900 && null === $projection['outcome']; ++$moves) {
            if ($projection['advance']) {
                $body = $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $projection['sequence']]);
                $projection = $body['data']['projection'];
                $this->entityManager()->clear();
                continue;
            }
            $this->assertIdle($projection);
            if ($stop($projection)) {
                return $projection;
            }
            $projection = $this->act((int) $projection['sequence'], self::next($projection));
            $this->entityManager()->clear();
        }

        self::fail(sprintf('Seed %d: the request was never served to the human.', $seed));
    }

    /** @param array<string, mixed> $projection `idle` served exactly where the engine's offer says it */
    private function assertIdle(array $projection): void
    {
        $this->engine ??= new OnePieceEngine();
        $offer = $this->engine->referee()->offer(new LiveGame($this->state((int) $projection['sequence'])));
        $idle = [];
        foreach (null === $offer ? [] : $offer->actions as $action) {
            $idle[$action->id] = $action->idle;
        }
        foreach ($projection['legalActions'] as $action) {
            $expected = $idle[$action['id']] ?? false;
            self::assertSame($expected ? true : null, $action['idle'] ?? null, $action['id']);
        }
    }

    /** @param array<string, mixed> $projection the answer the human gives when it is not the one a test looks for */
    private static function next(array $projection): string
    {
        $actions = array_column($projection['legalActions'], 'id');
        foreach (self::PLAYS as $prefix) {
            foreach ($actions as $action) {
                if (str_starts_with($action, $prefix)) {
                    return $action;
                }
            }
        }
        $arrangement = $projection['arrangements'][0] ?? null;
        if (null !== $arrangement) {
            return $arrangement['kind'] . ':' . implode(',', array_slice(
                $arrangement['candidates'],
                0,
                $arrangement['sizes'][0],
            )) . ($arrangement['sides'] ? '=0' : '');
        }

        return $actions[0];
    }

    /** @param array<string, mixed> $projection */
    private static function offers(array $projection, string $prefix): bool
    {
        foreach (array_column($projection['legalActions'], 'id') as $action) {
            if (str_starts_with($action, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
