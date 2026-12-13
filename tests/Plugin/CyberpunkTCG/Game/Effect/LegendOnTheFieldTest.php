<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Seen;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\TestCase;

/**
 * A Legend on the field is also a Unit — cyberpunk E8/2.23.9, 4.2.1 (« Legends on the field are both Units and
 * Legends »), ADR 0802: for every card text, on the CardAst of the corpus. A Legend of the Legends area is not one,
 * and a Legend of the field still is a Legend (FAQ A13).
 */
final class LegendOnTheFieldTest extends TestCase
{
    private const string BIG = 'rockn-rockerboy'; // power 8

    private const string SMALL = 'emergency-atlus'; // cost 3

    private const string SOLO = 'goro-takemura-hands-unclean'; // {Go Solo}, {Blocker}, power 7

    private const string BODYGUARD = 'goro-takemura-vengeful-bodyguard';

    /** ADR 0802: « When a friendly Unit uses {Blocker} » (Goro, #1) hears a Legend on {Go Solo} that blocks. */
    public function test_a_go_solo_legend_that_blocks_triggers_goro(): void
    {
        $state = self::state([self::piece('s0-a', self::BIG)], [self::piece('s1-g', self::SOLO)]);
        $state = $state->withSeat($state->seat(1)
            ->withCards(ZoneKind::Legends, [self::piece('s1-b', self::BODYGUARD)])
            ->withCards(ZoneKind::Hand, [new CardInstance('s1-h', self::SMALL, 1)]));
        $state = $state->withAttack(new Attack('s0-a', null, AttackStep::React))
            ->withRequest(new PendingRequest(1, RequestKind::React));
        $referee = self::referee($state);

        self::assertContains('block:s1-g', self::offered($referee, $state), '9.9: a ready Unit with {Blocker}');
        $blocked = $referee->answer($state, 1, 'block:s1-g')->state;

        self::assertCount(1, $blocked->effects->pending, 'Goro\'s line is pending');
        self::assertSame('s1-b', $blocked->effects->pending[0]->source->id);
    }

    /** 4.2.1: the same event, by a Legend of the Legends area, is not heard as a Unit's; on the field, it is. */
    public function test_a_legend_of_the_legends_area_is_not_heard_as_a_unit(): void
    {
        $engine = new EffectEngine(self::cards(), self::abilities());
        $legends = self::state([], [self::piece('s1-u', self::BIG)]);
        $legends = $legends->withSeat($legends->seat(1)->withCards(ZoneKind::Legends, [
            self::piece('s1-b', self::BODYGUARD),
            self::piece('s1-g', self::SOLO),
        ]));
        $hidden = $legends->withSeat($legends->seat(1)->withCards(ZoneKind::Legends, [
            self::piece('s1-b', self::BODYGUARD),
            new CardInstance('s1-g', self::SOLO, 1, false, Readiness::Ready),
        ]));
        $field = $legends->withSeat($legends->seat(1)
            ->withCards(ZoneKind::Legends, [self::piece('s1-b', self::BODYGUARD)])
            ->withCards(ZoneKind::Field, [self::piece('s1-u', self::BIG), self::piece('s1-g', self::SOLO)]));
        $uses = static fn (GameState $state, string $id): Occurrence => new Occurrence(
            'use',
            1,
            Seen::of($state, self::cards(), $id),
            keyword: 'blocker',
        );

        self::assertSame(0, $engine->heard($legends, $uses($legends, 's1-g'))[1], 'a face-up Legend of its area');
        self::assertSame(0, $engine->heard($hidden, $uses($hidden, 's1-g'))[1], 'a face-down Legend of its area');
        self::assertSame(1, $engine->heard($field, $uses($field, 's1-g'))[1], 'a Legend of the field');
        self::assertSame(1, $engine->heard($legends, $uses($legends, 's1-u'))[1], 'a Unit, as before');
    }

    /** FAQ A128: playing a Blue Legend to the field is playing a Blue Unit — Jackie Welles' first time is heard. */
    public function test_a_blue_legend_played_on_go_solo_is_a_blue_unit_played(): void
    {
        $state = self::state([], [self::piece('s1-u', self::BIG)]);
        $eddies = array_map(
            static fn (int $i): CardInstance => new CardInstance('s0-e' . $i, self::SMALL, 0, false, Readiness::Ready),
            range(1, 5),
        );
        $state = $state->withSeat($state->seat(0)
            ->withCards(ZoneKind::Legends, [
                self::piece('s0-v', 'v-corporate-exile'),
                self::piece('s0-j', 'jackie-welles-pour-one-out-for-me'),
            ])
            ->withCards(ZoneKind::Eddies, $eddies))
            ->withRequest(new PendingRequest(0, RequestKind::MainPhase));
        $referee = self::referee($state);

        self::assertContains('go_solo:s0-v', self::offered($referee, $state));
        $played = $referee->answer($state, 0, 'go_solo:s0-v')->state;

        self::assertSame(['s0-j'], array_map(
            static fn ($pending): string => $pending->source->id,
            $played->effects->pending,
        ), 'Jackie Welles\' line is pending');
    }

    /** « If a friendly Unit would be defeated » (Jackie Welles, 10.26): a Legend of the field losing a fight is one. */
    public function test_a_legend_of_the_field_about_to_be_defeated_is_a_friendly_unit_replaced(): void
    {
        $state = self::state([self::piece('s0-a', self::BIG)], [self::piece('s1-g', self::SOLO)]);
        $state = $state->withSeat($state->seat(1)
            ->withCards(ZoneKind::Legends, [self::piece('s1-j', 'jackie-welles-mama-s-favorite')])
            ->withCards(ZoneKind::Eddies, [new CardInstance('s1-e', self::SMALL, 1, false, Readiness::Ready)]))
            ->withAttack(new Attack('s0-a', 's1-g', AttackStep::Fight));
        $referee = self::referee($state);

        $settled = $referee->settle($state);
        self::assertSame('optional_effect', $settled->state->request?->kind->value, '10.26: asked');
        self::assertSame(1, $settled->state->request->seat);
    }

    /** FAQ A170, kept: a Legend played on {Go Solo} cannot attack under « Rival Units can't attack the turn … ». */
    public function test_maxtac_still_forbids_the_go_solo_legend_to_attack(): void
    {
        $state = self::state([], [self::piece('s1-m', 'maxtac-suppression-team')]);
        $eddies = array_map(
            static fn (int $i): CardInstance => new CardInstance('s0-e' . $i, self::SMALL, 0, false, Readiness::Ready),
            range(1, 5),
        );
        $state = $state->withSeat($state->seat(0)
            ->withCards(ZoneKind::Legends, [self::piece('s0-g', self::SOLO)])
            ->withCards(ZoneKind::Eddies, $eddies))
            ->withRequest(new PendingRequest(0, RequestKind::MainPhase));
        $referee = self::referee($state);

        $played = $referee->settle($referee->answer($state, 0, 'go_solo:s0-g')->state)->state;

        self::assertContains('s0-g', array_map(
            static fn (CardInstance $card): string => $card->id,
            $played->seat(0)->cards(ZoneKind::Field),
        ));
        self::assertSame([], array_values(array_filter(
            self::offered($referee, $played),
            static fn (string $id): bool => str_starts_with($id, 'attack:s0-g'),
        )), '2.6: MaxTac\'s « can\'t » beats {Go Solo}\'s « can »');
    }

    /** @return list<string> */
    private static function offered(Referee $referee, GameState $state): array
    {
        return array_map(static fn (LegalAction $action): string => $action->id, $referee->offer($state)->actions ?? []);
    }

    private static function referee(GameState $state): Referee
    {
        return Referee::for($state, null, self::cards(), self::abilities());
    }

    private static function abilities(): Abilities
    {
        return KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG');
    }

    private static function cards(): AbilityCharacteristics
    {
        return new AbilityCharacteristics(Corpus::tracked(), self::abilities());
    }

    private static function piece(string $id, string $card): CardInstance
    {
        return new CardInstance($id, $card, (int) str_starts_with($id, 's1'), true, Readiness::Ready);
    }

    /**
     * @param list<CardInstance> $zero
     * @param list<CardInstance> $one
     */
    private static function state(array $zero, array $one): GameState
    {
        $deck = static fn (int $seat): array => array_map(
            static fn (int $i): CardInstance => new CardInstance(sprintf('s%d-d%d', $seat, $i), self::SMALL, $seat),
            range(1, 5),
        );
        $seats = [
            (new SeatState(0))->withCards(ZoneKind::Field, $zero)->withCards(ZoneKind::Deck, $deck(0)),
            (new SeatState(1))->withCards(ZoneKind::Field, $one)->withCards(ZoneKind::Deck, $deck(1)),
        ];

        return (new GameState(7, $seats))->withFirstPlayer(0)->withTurn(3, 0, Phase::Main);
    }
}
