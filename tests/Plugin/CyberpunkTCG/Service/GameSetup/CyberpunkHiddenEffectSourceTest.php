<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Effect\Handler\Moves;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkAwaiting;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkBoard;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkHiddenCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkOptionTexts;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionState;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepView;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * The source of an effect gone to a hidden area while its effect asks — cyberpunk E9/5.43, the position of its point 1.
 *
 * No game of the ring (`CyberpunkEffectRequestProjectionTest`, seed 2026) asks a question once the source of the
 * effect has left the field: the corpus returns a source to a hand by Modded Kusanagi alone, whose line asks nothing,
 * and its bottom-decks of a rival Unit resolve with no effect of that Unit pending (9.6: the {Attack} effects resolve
 * before the React Step). The position is therefore CONSTRUCTED from a real one: the first effect request of the
 * first pair of the ring whose source is a card of the field, that source then moved by the engine's own move to its
 * owner's hand, then to the bottom of its owner's deck (`Moves::move`), the request still open.
 *
 * The seat that does not see the source reads it by its place, `effect.card` `null`, and the answer's `about` without
 * its `printed`; `effect.text` is `null` to it unless it is the seat asked, which always reads what it is asked — under
 * the deck, the seat asked reads the text and the Rival does not (E9/5.44). The owner who holds it in its hand reads it
 * whole. No slug, printed name
 * nor printed text of a card hidden to a seat is served to it, in `awaiting` or in the step (the guard of the ring,
 * applied here).
 *
 * The source of a Power modifier gone to a deck (cyberpunk E9/5.44) is established IN THE CORPUS, outside the ring:
 * `hanako_control_bbg` against `gig_control_ggy`, seed 2026 — Pyramid Song, a Program that gives -4 « this turn » and
 * is then bottom-decked (11.15.3), turn 11. Swept over the 64 ordered pairs at seed 2026 and at the seeds of
 * `cyberpunk:game:measure`, it is Pyramid Song in ten positions and Floor It in one; no effect request of those 128
 * games has a source hidden to a seat.
 */
final class CyberpunkHiddenEffectSourceTest extends TestCase
{
    private const int SEED = 2026;

    public function test_a_source_gone_to_a_hidden_area_is_served_by_its_place_to_the_seat_that_does_not_see_it(): void
    {
        $cards = new CyberpunkCards();
        [$state, $source, $slug] = self::firstAskedFromTheField($cards);

        foreach (['hand', 'bottom'] as $to) {
            $moved = Moves::move($state, [$source], $to)[0];
            $owner = (int) $moved->controllerOf($source);
            self::assertSame(
                'hand' === $to ? ZoneKind::Hand : ZoneKind::Deck,
                $moved->seat($owner)->zoneOf($source),
                $slug . ' moved to ' . $to,
            );
            $referee = Referee::for($moved, null, $cards->reader(), $cards->abilities());
            $offer = $referee->offer($moved) ?? self::fail('the request stays open');
            foreach ([0, 1] as $viewer) {
                $sees = 'hand' === $to && $viewer === $owner;
                $hidden = CyberpunkHiddenCards::for($moved, $viewer, Sights::of($moved, $cards->abilities()));
                $awaiting = self::awaiting($offer, $moved, $viewer, $cards);
                $label = sprintf('%s in %s, seat %d', $slug, $to, $viewer);
                self::assertSame($sees ? $source : $hidden->name($source), $awaiting['effect']['source'], $label);
                self::assertSame($sees ? $slug : null, $awaiting['effect']['card'], $label);
                $text = $offer->toArray()['request']['effect']['text'];
                $asked = $viewer === $offer->request->seat; // E9/5.44: the seat asked reads what it is asked
                self::assertSame($sees || $asked ? $text : null, $awaiting['effect']['text'], $label . ': the text asked');
                if (!$sees) {
                    self::assertStringStartsWith('Carte cachée', $awaiting['effect']['name'], $label);
                }
                CyberpunkEffectRequestProjectionTest::assertNoHiddenPrint(
                    $label,
                    ['awaiting' => $awaiting],
                    [$moved],
                    $viewer,
                    $cards,
                );
                [$step, $after] = self::answered($referee, $offer, $moved, $viewer, $cards);
                self::assertSame($sees ? $slug : null, $step['about']['printed'], $label . ': the step');
                CyberpunkEffectRequestProjectionTest::assertNoHiddenPrint(
                    $label . ': the step',
                    ['step' => $step],
                    [$moved, $after],
                    $viewer,
                    $cards,
                );
            }
        }
    }

    public function test_the_source_of_a_power_modifier_gone_to_a_deck_is_served_by_its_place_and_its_power_stays(): void
    {
        $cards = new CyberpunkCards();
        $abilities = $cards->abilities();
        $state = Setups::origin('hanako_control_bbg.txt', 'gig_control_ggy.txt', self::SEED);
        $referee = Referee::for($state, null, $cards->reader(), $abilities);
        $profile = CpuBehaviour::Baseline->profile();
        $found = 0;
        while (null === $state->result) {
            $board = CyberpunkBoard::of($state, $cards->reader(), $abilities);
            foreach ([0, 1] as $viewer) {
                $found += self::assertModifiersMasked($board, $state, $viewer, $cards);
            }
            if (0 !== $found) {
                break;
            }
            $step = $referee->advance($state);
            if (null !== $step) {
                $state = $step->state;
                continue;
            }
            $offer = $referee->offer($state) ?? self::fail('nothing is asked');
            $state = $referee->answer($state, $offer->request->seat, $profile->answer($offer)->actionId)->state;
        }

        self::assertSame(2, $found, 'Pyramid Song bottom-decked, read by both seats');
        self::assertSame(11, $state->turn);
    }

    /**
     * Each modifier whose source the seat does not see: served by its place, `card` `null`, its amount and the power of
     * its body unchanged; no slug, printed name nor printed text of a hidden card in the board served.
     *
     * @param array<string, mixed> $board
     *
     * @return int the modifiers with a hidden source
     */
    private static function assertModifiersMasked(array $board, GameState $state, int $viewer, CyberpunkCards $cards): int
    {
        $abilities = $cards->abilities();
        $hidden = CyberpunkHiddenCards::for($state, $viewer, Sights::of($state, $abilities));
        $masked = CyberpunkSeatMask::board($board, $state, $viewer, $abilities);
        $found = 0;
        foreach ($board['seats'] as $index => $seat) {
            foreach ($seat['bodies'] as $rank => $body) {
                $served = $masked['seats'][$index]['bodies'][$rank];
                self::assertSame($body['power'], $served['power'], 'the power stays');
                foreach ($body['modifiers'] as $at => $modifier) {
                    $one = $served['modifiers'][$at];
                    self::assertSame($modifier['amount'], $one['amount'], 'the amount stays');
                    if (!$hidden->hides($modifier['source'])) {
                        self::assertSame($modifier, $one, 'a source the seat sees is served whole');
                        continue;
                    }
                    ++$found;
                    self::assertSame('pyramid-song', $modifier['card']);
                    self::assertSame($hidden->name($modifier['source']), $one['source'], 'by its place');
                    self::assertNull($one['card'], 'seat ' . $viewer . ': its card is not served');
                }
            }
        }
        CyberpunkEffectRequestProjectionTest::assertNoHiddenPrint(
            'hanako_control_bbg against gig_control_ggy: the board',
            ['board' => $masked],
            [$state],
            $viewer,
            $cards,
        );

        return $found;
    }

    /** @return array<string, mixed> `awaiting` as the projection serves it to `$viewer` */
    private static function awaiting(Offer $offer, GameState $state, int $viewer, CyberpunkCards $cards): array
    {
        $request = $offer->toArray()['request'];
        $abilities = $cards->abilities();

        return (array) CyberpunkEffectRequestProjectionTest::named(CyberpunkOptionTexts::of(
            CyberpunkAwaiting::of($request, $state, $viewer, $cards->corpus(), $offer, $abilities),
            CyberpunkSessionState::payload($state),
            $cards->printed(),
        ), $state, $viewer, $cards);
    }

    /** @return array{0: array<string, mixed>, 1: GameState} the step of the baseline's answer masked for `$viewer`, and the state it left */
    private static function answered(
        Referee $referee,
        Offer $offer,
        GameState $state,
        int $viewer,
        CyberpunkCards $cards,
    ): array {
        $actionId = CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
        $answer = $referee->answer($state, $offer->request->seat, $actionId);
        $fact = $answer->fact ?? self::fail('the baseline answers off its offer');
        $view = CyberpunkStepView::answer($fact, 'baseline', $state, $answer->state, $answer->paid, $answer->skipped);
        $masked = CyberpunkSeatMask::step($view, $state, $answer->state, $viewer, $cards->abilities());

        return [$masked, $answer->state];
    }

    /** @return array{0: GameState, 1: string, 2: string} the state, the source's identity and its corpus card */
    private static function firstAskedFromTheField(CyberpunkCards $cards): array
    {
        $lists = Corpus::lists();
        $state = Setups::origin($lists[0], $lists[1], self::SEED);
        $referee = Referee::for($state, null, $cards->reader(), $cards->abilities());
        $profile = CpuBehaviour::Baseline->profile();
        while (null === $state->result) {
            $step = $referee->advance($state);
            if (null !== $step) {
                $state = $step->state;
                continue;
            }
            $offer = $referee->offer($state) ?? self::fail('nothing is asked');
            $source = $state->effects->resolving?->effect->source;
            if ($offer->request->kind->isEffect() && RequestKind::OrderEffects !== $offer->request->kind
                && null !== $source && ZoneKind::Field === $state->seat($source->owner)->zoneOf($source->id)) {
                return [$state, $source->id, $source->card];
            }
            $state = $referee->answer($state, $offer->request->seat, $profile->answer($offer)->actionId)->state;
        }

        self::fail('no effect of a card of the field asks in the first pair of the ring');
    }
}
