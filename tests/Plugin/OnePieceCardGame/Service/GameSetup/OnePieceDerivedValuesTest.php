<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceDerivedValues;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\DraftRanks;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.22.1 (ADR 0490 point 1) — the threshold `[DON!! xX]` of a card of the field, served by `derived`
 * (`OnePieceDerivedValues#seuil`): its `x` and whether it is `reached` (8.3.2.3, 10.2.9.1), the same to a seat, its
 * opponent and the spectator; nothing of a card a reader does not see. On the first real rank of the seventy games
 * where OP16-027 (« [DON!! x1] This Character gains +2000 power. ») stands in a Character area, its DON!! arranged.
 */
final class OnePieceDerivedValuesTest extends TestCase
{
    /** @var array{GameState, int, string}|null the rank, found once for the class */
    private static ?array $rank = null;

    /** Threshold 1: under it, at it, above it, and under it again when the DON!! leave (6.5.5.1). */
    public function test_a_threshold_of_one_is_reached_and_lost_with_the_don_given(): void
    {
        [$state, $seat, $card] = self::rank('OP16-027');
        $expected = static fn (bool $reached): array => [['effect' => 't0', 'x' => 1, 'reached' => $reached]];

        foreach ([0 => false, 1 => true, 2 => true, 3 => true] as $count => $reached) {
            self::assertThresholds($expected($reached), self::given($state, $seat, $card, $count), $card, $count);
        }
        $back = self::given(self::given($state, $seat, $card, 2), $seat, $card, 0);
        self::assertThresholds($expected(false), $back, $card, 0);
    }

    /** Threshold 2, a real card no game plays (OP14-011 « [DON!! x2] This Character gains [Blocker]. ») put there. */
    public function test_a_threshold_of_two_is_reached_at_two_don_only(): void
    {
        [$state, $seat, $card] = self::rank('OP16-027');
        $state = self::numbered($state, $seat, ZoneKind::Character, $card, 'OP14-011');
        $expected = static fn (bool $reached): array => [['effect' => 't0', 'x' => 2, 'reached' => $reached]];

        foreach ([0 => false, 1 => false, 2 => true, 3 => true] as $count => $reached) {
            self::assertThresholds($expected($reached), self::given($state, $seat, $card, $count), $card, $count);
        }
        $back = self::given(self::given($state, $seat, $card, 2), $seat, $card, 1);
        self::assertThresholds($expected(false), $back, $card, 1);
    }

    /**
     * The masking: a card with no `[DON!! xX]` has no key; a card of a hand none (a DON!! is given on the field only),
     * and no entry at all for the opponent.
     */
    public function test_no_threshold_is_served_of_a_card_without_one_or_in_a_hand(): void
    {
        [$state, $seat] = self::rank('OP16-027');
        $leader = $state->seat($seat)->zone(ZoneKind::Leader)->ids()[0];
        $hand = $state->seat($seat)->zone(ZoneKind::Hand)->ids()[0];
        $state = self::numbered($state, $seat, ZoneKind::Hand, $hand, 'OP16-027');

        foreach ([$seat, 1 - $seat, null] as $viewer) {
            $derived = self::derived()->of($state, $viewer);
            self::assertArrayHasKey('don', $derived[$leader]);
            self::assertArrayNotHasKey('donX', $derived[$leader], 'OP16-022 prints no [DON!! xX]');
            if ($viewer === 1 - $seat) {
                self::assertArrayNotHasKey($hand, $derived, 'a card of a hand the reader does not see');
            } else {
                self::assertArrayNotHasKey('donX', $derived[$hand], 'no threshold in a hand');
            }
        }
    }

    /** @param list<array<string, mixed>> $expected the same to the seat, its opponent and the spectator */
    private static function assertThresholds(array $expected, GameState $state, string $card, int $count): void
    {
        foreach ([0, 1, null] as $viewer) {
            $served = self::derived()->of($state, $viewer)[$card];
            self::assertSame($count, $served['don'], 'reader ' . var_export($viewer, true));
            $reader = sprintf('%d DON!!, reader %s', $count, var_export($viewer, true));
            self::assertSame($expected, $served['donX'], $reader);
        }
    }

    /**
     * The first real rank where `$number` stands in a Character area, said after its fact.
     *
     * @return array{GameState, int, string}
     */
    private static function rank(string $number): array
    {
        return self::$rank ??= self::found($number);
    }

    /** @return array{GameState, int, string} `rank()`, played until it comes */
    private static function found(string $number): array
    {
        foreach (DraftRanks::all() as [, , , $after]) {
            foreach ($after->seats as $seat) {
                foreach ($seat->zone(ZoneKind::Character)->cards as $card) {
                    if ($number === $card->cardNumber && $seat->zone(ZoneKind::Hand)->count() > 0
                        && count($seat->dons) - count($seat->donsIn(DonState::Deck)) >= 3) {
                        return [$after, $seat->seat, $card->id];
                    }
                }
            }
        }
        self::fail('No rank with ' . $number);
    }

    /** `$state`, `$count` DON!! given to `$card` — out of the DON!! deck, given to no other —, no other. */
    private static function given(GameState $state, int $seat, string $card, int $count): GameState
    {
        $dons = [];
        foreach ($state->seat($seat)->dons as $don) {
            $dons[] = $card === $don->holder ? new DonCard($don->id, DonState::Active) : $don;
        }
        foreach ($dons as $index => $don) {
            if ($count > 0 && DonState::Deck !== $don->state && null === $don->holder) {
                $dons[$index] = new DonCard($don->id, DonState::Given, $card);
                --$count;
            }
        }
        self::assertSame(0, $count, 'enough DON!! out of the DON!! deck');

        return $state->withSeat($state->seat($seat)->withDons($dons));
    }

    /** `$state`, the card `$id` of `$kind` printed as `$number` — a real card arranged. */
    private static function numbered(GameState $state, int $seat, ZoneKind $kind, string $id, string $number): GameState
    {
        $zone = $state->seat($seat)->zone($kind);
        $cards = array_map(static fn (CardInstance $card): CardInstance => $id !== $card->id ? $card : new CardInstance(
            $card->id,
            $number,
            $card->orientation,
            $card->faceUp,
            $card->arrivedOnTurn,
        ), $zone->cards);

        return $state->withSeat($state->seat($seat)->withZone($zone->with($cards)));
    }

    private static function derived(): OnePieceDerivedValues
    {
        $texts = new ArtefactFiles();

        return new OnePieceDerivedValues(Readers::of(SetupGames::corpus(), $texts), $texts);
    }
}
