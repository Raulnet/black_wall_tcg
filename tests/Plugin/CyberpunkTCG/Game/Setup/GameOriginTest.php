<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Setup;

use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The state a game starts from — cyberpunk E8/2.2: two decks read and a seed, before the setup — nothing shuffled,
 * drawn, rolled or asked, and every invariant held.
 */
final class GameOriginTest extends TestCase
{
    /** @return iterable<string, array{?int}> */
    public static function seeds(): iterable
    {
        yield 'a seeded game' => [42];
        yield 'a declared game (ADR 0665)' => [null];
    }

    #[DataProvider('seeds')]
    public function test_the_origin_holds_every_invariant_and_reads_back_as_itself(?int $seed): void
    {
        $origin = self::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', $seed);

        self::assertSame([], GameStateInvariants::violations($origin));
        self::assertSame([], GameStateInvariants::conservation($origin, $origin));
        $read = GameState::fromArray(json_decode((string) json_encode($origin->toArray()), true));
        self::assertEquals($origin, $read);
        self::assertSame($seed, $read->seed);
    }

    public function test_nothing_is_shuffled_drawn_rolled_or_asked(): void
    {
        $origin = self::origin('gig_control_ggy.txt', 'yyr.txt', 7);

        self::assertSame([0, null, null, null, null, 0], [
            $origin->turn,
            $origin->firstPlayer,
            $origin->activeSeat,
            $origin->phase,
            $origin->request,
            $origin->randomDraws,
        ]);
        foreach ($origin->seats as $seat) {
            $empty = [ZoneKind::Hand, ZoneKind::Field, ZoneKind::Eddies, ZoneKind::Trash, ZoneKind::Removed];
            foreach ($empty as $zone) {
                self::assertSame([], $seat->cards($zone));
            }
            self::assertSame([], $seat->dice(ZoneKind::Gig));
            self::assertSame(['d20:20', 'd12:12', 'd10:10', 'd8:8', 'd6:6', 'd4:4'], array_map(
                static fn (GigDie $die): string => $die->shape->value . ':' . $die->value,
                $seat->dice(ZoneKind::Fixer),
            ));
        }
    }

    public function test_each_seat_holds_its_deck_in_the_order_of_its_list(): void
    {
        $corpus = Corpus::tracked();
        $deck = (new GameDeckReader($corpus))->read(Corpus::list('gig_control_ggy.txt'));
        $seat = GameOrigin::of($deck, $deck, null)->seat(1);

        $legends = $seat->cards(ZoneKind::Legends);
        $ids = array_map(static fn (CardInstance $c): string => $c->id, $legends);
        self::assertSame(['s1-l1', 's1-l2', 's1-l3'], $ids);
        foreach ($legends as $index => $legend) {
            self::assertSame($deck->legends[$index]->slug, $legend->card);
            self::assertSame([1, false, Readiness::Ready], [$legend->owner, $legend->faceUp, $legend->readiness]);
        }
        $main = $seat->cards(ZoneKind::Deck);
        self::assertCount(40, $main);
        self::assertSame(['s1-m01', 's1-m40'], [$main[0]->id, $main[39]->id]);
        foreach ($main as $index => $card) {
            self::assertSame($deck->main[$index], $corpus->card($card->card));
            self::assertSame([1, false, null], [$card->owner, $card->faceUp, $card->readiness]);
        }
    }

    private static function origin(string $first, string $second, ?int $seed): GameState
    {
        $reader = new GameDeckReader(Corpus::tracked());

        return GameOrigin::of($reader->read(Corpus::list($first)), $reader->read(Corpus::list($second)), $seed);
    }
}
