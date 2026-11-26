<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Game\Run\DraftGame;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use App\Plugin\OnePieceCardGame\Game\Run\ProtocolPairs;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceSeatMask;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.5 — what ONE seat reads of a state (`OnePieceSeatMask`), on real games of the Draft: the seven pairs,
 * three seeds each, every state after every fact, read by both seats.
 *
 * The oracle is written apart from the mask: a seat may read the identity of a card of the field, of a trash, of its
 * own hand, of a Life card face up, of a card held in no zone (10.1.5.3), of a card an effect revealed (11.2.1), of a
 * card its own request is about, of a card its own resolving effect designated (11.3.1), of the sixth Character a
 * `discard_character` of either seat is about (3.7.6.1, E5/4.31) — and of nothing else.
 */
final class OnePieceSeatMaskTest extends TestCase
{
    /** @var list<GameState>|null */
    private static ?array $states = null;

    public function test_no_seat_ever_reads_the_identity_of_a_card_it_does_not_see(): void
    {
        $faults = [];
        foreach (self::states() as $index => $state) {
            foreach ([0, 1] as $viewer) {
                $masked = OnePieceSeatMask::of($state, $viewer);
                preg_match_all('/s[01]-c\d\d/', (string) json_encode($masked), $found);
                $unseen = array_diff(array_unique($found[0]), self::readable($state, $viewer));
                if ([] !== $unseen) {
                    $faults[] = sprintf('état %d, siège %d : %s', $index, $viewer, implode(', ', $unseen));
                }
                foreach (['seed', 'draws', 'policyPicks'] as $key) {
                    self::assertArrayNotHasKey($key, $masked);
                }
            }
        }
        self::assertSame([], array_slice($faults, 0, 10));
        self::assertGreaterThan(1000, count(self::states()));
        self::measure();
    }

    /** The opponent's hand, both decks, both Lifes: their count served, nothing else of a card. */
    public function test_the_secret_zones_keep_their_count_and_lose_their_cards(): void
    {
        $state = self::states()[200];
        $masked = OnePieceSeatMask::of($state, 0);
        foreach ([[1, 'hand'], [0, 'deck'], [1, 'deck'], [0, 'life'], [1, 'life']] as [$seat, $zone]) {
            $cards = $masked['seats'][$seat]['zones'][$zone];
            self::assertCount($state->seat($seat)->zone(ZoneKind::from($zone))->count(), $cards, $zone);
            foreach ($cards as $place => $card) {
                self::assertSame(['id' => sprintf('s%d-%s-%02d', $seat, $zone, $place), 'hidden' => true], $card);
            }
        }
        self::assertSame($state->seat(0)->zone(ZoneKind::Hand)->toArray(), $masked['seats'][0]['zones']['hand']);
        self::assertSame($state->seat(1)->zone(ZoneKind::Leader)->toArray(), $masked['seats'][1]['zones']['leader']);
    }

    /**
     * A `[Déclenchement]` asked of a seat (10.1.5.1): its owner reads the Life card it is about; the other seat reads
     * no request at all, and no `battle.checked` that would say a Life card has one.
     */
    public function test_a_trigger_request_is_served_to_its_seat_only(): void
    {
        $state = self::first(static fn (GameState $one): bool => RequestKind::Trigger === $one->pending?->kind);
        $pending = $state->pending;
        self::assertNotNull($pending);
        [$asked, $card] = [$pending->seat, $pending->about[0] ?? ''];

        $owner = OnePieceSeatMask::of($state, $asked);
        self::assertSame($pending->toArray(), $owner['pending']);
        self::assertContains($card, array_column($owner['seats'][$asked]['zones']['life'], 'id'));
        self::assertArrayNotHasKey('checked', $owner['battle'] ?? []);

        $other = OnePieceSeatMask::of($state, 1 - $asked);
        self::assertNull($other['pending']);
        self::assertStringNotContainsString($card, (string) json_encode($other));
        self::assertArrayNotHasKey('checked', $other['battle'] ?? []);
    }

    /**
     * One-piece E5/4.31 (ADR 0429) — a sixth Character paid, its discard asked (3.7.6.1): both seats read the request
     * and the card it is about by its identity, in the hand; the other cards of that hand stay hidden by their place.
     */
    public function test_the_discard_of_a_sixth_character_is_served_to_both_seats(): void
    {
        $state = self::first(static fn (GameState $one): bool => RequestKind::DiscardCharacter === $one->pending?->kind
            && null === $one->resolution->current
            && 1 < $one->seat($one->pending->seat)->zone(ZoneKind::Hand)->count());
        $pending = $state->pending;
        self::assertNotNull($pending);
        [$asked, $card] = [$pending->seat, $pending->about[0] ?? ''];
        $hand = $state->seat($asked)->zone(ZoneKind::Hand);

        $other = OnePieceSeatMask::of($state, 1 - $asked);
        self::assertSame($pending->toArray(), $other['pending']);
        foreach ($other['seats'][$asked]['zones']['hand'] as $place => $served) {
            $id = $hand->cards[$place]->id;
            self::assertSame($id === $card ? $hand->cards[$place]->toArray() : ['id' => sprintf(
                's%d-hand-%02d',
                $asked,
                $place,
            ), 'hidden' => true], $served);
        }
        self::assertSame($pending->toArray(), OnePieceSeatMask::of($state, $asked)['pending']);
    }

    /** A search in progress (11.3.1): the cards looked at are read by the seat of the effect, by no other. */
    public function test_the_cards_a_search_looks_at_are_read_by_the_seat_of_the_effect_only(): void
    {
        $state = self::first(static fn (GameState $one): bool => [] !== self::lookedAt($one));
        $seat = $state->resolution->current?->effect->seat ?? 0;
        $looked = self::lookedAt($state);

        $own = (string) json_encode(OnePieceSeatMask::of($state, $seat));
        $other = (string) json_encode(OnePieceSeatMask::of($state, 1 - $seat));
        foreach ($looked as $id) {
            self::assertStringContainsString($id, $own);
            self::assertStringNotContainsString($id, $other);
        }
    }

    /**
     * Two states that differ only by what a seat does not see give it the same projection, to the byte: the opponent's
     * hand and deck exchanged and reordered, both Lifes reversed, another seed, other draws, other counters.
     */
    public function test_what_a_seat_does_not_see_does_not_move_its_projection(): void
    {
        $state = self::first(static fn (GameState $one): bool => 0 === $one->pending?->seat && null === $one->resolution
            ->current && [] === $one->resolution->queue && 3 < $one->seat(1)->zone(ZoneKind::Hand)->count());
        $data = $state->toArray();
        $hand = $data['seats'][1]['zones']['hand'];
        $deck = $data['seats'][1]['zones']['deck'];
        $data['seats'][1]['zones']['hand'] = array_reverse(array_slice($deck, 0, count($hand)));
        $data['seats'][1]['zones']['deck'] = [...array_reverse(array_slice($deck, count($hand))), ...$hand];
        foreach ([0, 1] as $seat) {
            $data['seats'][$seat]['zones']['life'] = array_reverse($data['seats'][$seat]['zones']['life']);
        }
        $other = GameState::fromArray(['seed' => $state->seed + 1, 'draws' => $state->draws + 5,
            'policyPicks' => [9, 4]] + $data);

        self::assertSame(
            json_encode(OnePieceSeatMask::of($state, 0)),
            json_encode(OnePieceSeatMask::of($other, 0)),
        );
        self::assertNotSame(
            json_encode(OnePieceSeatMask::of($state, 1)),
            json_encode(OnePieceSeatMask::of($other, 1)),
        );
    }

    /**
     * The measures of the fiche, written only when asked (`ONEPIECE_MASK_MEASURE=1`): over the same states and both
     * seats, how often each thing the mask takes out was there to take, and one state as the three readers read it.
     */
    private static function measure(): void
    {
        if ('1' !== getenv('ONEPIECE_MASK_MEASURE')) {
            return;
        }
        $count = array_fill_keys(['views', 'pendingOfTheOther', 'triggerOfTheOther', 'checked', 'queue', 'outcomes',
            'activated', 'current', 'applying', 'revealed', 'renamedElsewhere'], 0);
        $gone = static fn (mixed $before, mixed $after): int => (int) (null !== $before && null === $after);
        foreach (self::states() as $state) {
            $whole = $state->toArray();
            foreach ([0, 1] as $viewer) {
                $masked = OnePieceSeatMask::of($state, $viewer);
                [$before, $after] = [$whole['resolution'] ?? [], $masked['resolution'] ?? []];
                ++$count['views'];
                $count['pendingOfTheOther'] += $gone($whole['pending'], $masked['pending']);
                $count['triggerOfTheOther'] += (int) (RequestKind::Trigger === $state->pending?->kind)
                    * $gone($whole['pending'], $masked['pending']);
                $count['checked'] += (int) isset($whole['battle']['checked']);
                foreach (['queue', 'outcomes', 'activated'] as $key) {
                    $count[$key] += count($before[$key] ?? []) - count($after[$key] ?? []);
                }
                $count['current'] += $gone($before['current'] ?? null, $after['current'] ?? null);
                $applying = [$before['knockOut']['applying'] ?? null, $after['knockOut']['applying'] ?? null];
                $count['applying'] += $gone(...$applying);
                $count['revealed'] += count($before['revealed'] ?? []);
                $mentions = [$masked['effects'], $masked['battle'], $after, $masked['seats'][0]['don'],
                    $masked['seats'][1]['don']];
                $count['renamedElsewhere'] += (int) preg_match_all(
                    '/"(?:holder|attacker|target|card)":"s[01]-(?:hand|deck|life)-/',
                    (string) json_encode($mentions),
                );
            }
        }
        $directory = dirname(__DIR__, 5) . '/var/onepiece/';
        file_put_contents($directory . 'mask-measure.json', json_encode($count) . "\n");
        $one = self::states()[200];
        $example = ['whole' => $one->toArray(), 0 => OnePieceSeatMask::of($one, 0), 1 => OnePieceSeatMask::of($one, 1)];
        file_put_contents($directory . 'mask-example.json', json_encode($example) . "\n");
    }

    /** @return list<string> the identities `$viewer` may read — the oracle, [above](#) */
    private static function readable(GameState $state, int $viewer): array
    {
        $ids = [];
        foreach ($state->seats as $seat) {
            foreach (ZoneKind::cardZones() as $kind) {
                foreach ($seat->zone($kind)->cards as $card) {
                    $open = !in_array($kind, [ZoneKind::Deck, ZoneKind::Hand, ZoneKind::Life], true);
                    if ($open || (ZoneKind::Hand === $kind && $seat->seat === $viewer) || $card->faceUp) {
                        $ids[] = $card->id;
                    }
                }
            }
        }
        foreach ($state->resolution->outside as $card) {
            $ids[] = $card->id;
        }
        $asked = [];
        $owner = $viewer;
        if ($viewer === $state->pending?->seat) {
            $asked = $state->pending->about;
        } elseif (RequestKind::DiscardCharacter === $state->pending?->kind && null === $state->resolution->current) {
            // E5/4.31, ADR 0429: the sixth Character paid and revealed (3.7.6.1), read by both seats.
            [$asked, $owner] = [$state->pending->about, $state->pending->seat];
        }
        if ($viewer === $state->resolution->current?->effect->seat) {
            $asked = [...$asked, ...array_merge(...array_values($state->resolution->current->designated))];
        }
        $own = array_filter($asked, static fn (string $id): bool => str_starts_with($id, sprintf('s%d-', $owner)));

        return [...$ids, ...$state->resolution->revealed, ...$own];
    }

    /** @return list<string> the cards of a deck the resolving effect designated */
    private static function lookedAt(GameState $state): array
    {
        $current = $state->resolution->current;
        if (null === $current) {
            return [];
        }
        $decks = [...$state->seat(0)->zone(ZoneKind::Deck)->ids(), ...$state->seat(1)->zone(ZoneKind::Deck)->ids()];

        return array_values(array_intersect(array_merge(...array_values($current->designated)), $decks));
    }

    /** @param callable(GameState): bool $wanted */
    private static function first(callable $wanted): GameState
    {
        foreach (self::states() as $state) {
            if ($wanted($state)) {
                return $state;
            }
        }
        self::fail('No state of the games played is the one this test needs.');
    }

    /** @return list<GameState> every state after every fact of the seven pairs, three seeds each */
    private static function states(): array
    {
        if (null !== self::$states) {
            return self::$states;
        }
        $cards = SetupGames::corpus();
        $lists = new DeckLists();
        $draft = DraftGame::create($cards, new ArtefactFiles());
        $referee = DraftRules::referee($cards, new ArtefactFiles());
        $policy = PolicyName::default()->policy();
        $states = [];
        foreach (ProtocolPairs::of($lists) as $pair) {
            for ($seed = 1; $seed <= 3; ++$seed) {
                $origin = DraftRules::origin($cards, $seed, $lists->text($pair[0]), $lists->text($pair[1]));
                $log = $draft->play($origin, [$policy, $policy], new GameLimits(200))->game->log;
                $state = $referee->start($log->origin)->state;
                foreach ($log->facts as $fact) {
                    $states[] = $state = $referee->rules()->apply($state, $fact);
                }
            }
        }

        return self::$states = $states;
    }
}
