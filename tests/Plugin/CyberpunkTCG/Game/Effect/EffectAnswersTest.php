<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\CompareCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Adjustment;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\EffectAsk;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\EffectStates;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use PHPUnit\Framework\TestCase;

/**
 * What an answer to an effect request keeps, and how a `compare` condition reads the game — cyberpunk E8/2.12.
 */
final class EffectAnswersTest extends TestCase
{
    private const string AT = 'effects.0.target';

    public function test_each_answer_closes_the_request_and_writes_where_it_was_asked(): void
    {
        $die = new DieIdentity(1, DieShape::D4);
        $cases = [
            'choose_targets:s1-m1,s1-d4,s1-gig' => [
                RequestKind::ChooseTargets,
                new Binding(self::AT, ['s1-m1'], [$die], [1]),
            ],
            'choose_no_target' => [RequestKind::ChooseTargets, new Binding(self::AT)],
            'choose_option:o1' => [RequestKind::ChooseOption, new Binding(self::AT, option: 1)],
            'choose_option:program' => [RequestKind::ChooseOption, new Binding(self::AT, option: 3)],
            'choose_number:n2' => [RequestKind::ChooseNumber, new Binding(self::AT, amount: 2)],
            'apply_effect' => [RequestKind::OptionalEffect, new Binding(self::AT)],
        ];
        foreach ($cases as $id => [$kind, $binding]) {
            $after = self::answer($kind, $id);
            self::assertNull($after->request, $id);
            $resolving = $after->effects->resolving;
            self::assertNotNull($resolving, $id);
            self::assertEquals([$binding], $resolving->done, $id);
            self::assertSame('effects.0', $resolving->next, $id);
        }

        $declined = self::answer(RequestKind::OptionalEffect, 'decline_effect');
        $resolving = $declined->effects->resolving;
        self::assertNotNull($resolving);
        self::assertSame([], $resolving->done);
        self::assertSame('effects.1', $resolving->next, 'the instruction did nothing');
    }

    /** E8/2.16, 10.31.3: `n-1` of an adjustment is the number 1 and the direction « decrease », never a negative. */
    public function test_a_negative_number_is_a_decrease_by_its_absolute_value(): void
    {
        $after = self::answer(RequestKind::ChooseNumber, 'choose_number:n-1');

        self::assertEquals(
            [new Binding(self::AT, amount: 1, option: Adjustment::DECREASE)],
            $after->effects->resolving?->done,
        );
    }

    public function test_compare_reads_the_street_cred_and_the_power_null_being_no_number(): void
    {
        $compare = new CompareCondition();
        $rival = ['property' => 'street_cred', 'of' => ['players' => ['rival'], 'quantifier' => 'a']];
        $you = ['property' => 'street_cred', 'of' => ['ref' => 'you']];
        $more = ['kind' => 'condition', 'test' => 'compare', 'left' => $you, 'right' => $rival, 'comparison' => 'gt'];
        $less = ['comparison' => 'lt'] + $more;
        $power = ['kind' => 'condition', 'test' => 'compare', 'comparison' => 'ge', 'value' => 3,
            'left' => ['property' => 'power', 'of' => ['ref' => 'this']]];

        self::assertNull($compare->unread($more));
        self::assertNull($compare->unread($power));
        $null = self::context(EffectStates::resolving(RequestKind::ChooseTargets));
        self::assertFalse($compare->holds($null, $more), '11.2.3: seat 0 has no Gig — Null is not less than 3');
        self::assertFalse($compare->holds($null, $less));
        $gigs = $null->state->seat(0)->withDice(ZoneKind::Gig, [new GigDie(0, DieShape::D6, 4)]);
        $four = $null->state->withSeat($gigs);
        self::assertTrue($compare->holds(self::context($four), $more), '4 against seat 1\'s 3');
        self::assertFalse($compare->holds($null, $power), 's0-m5 (unit-3, equipped with gear-2) has a power of 0');
        self::assertTrue($compare->holds($null, ['value' => 0] + $power));
    }

    private static function answer(RequestKind $kind, string $id): GameState
    {
        $state = EffectStates::resolving($kind);
        $fact = new Fact(0, $kind, LegalAction::parse($id) ?? throw new \LogicException($id));
        $ask = new EffectAsk(1, 's0-m5', 'unit-3', 0, self::AT, 'it', '10.31');

        return self::engine()->answer($state, $fact, $ask);
    }

    private static function engine(): EffectEngine
    {
        return new EffectEngine(new SlugCharacteristics(), self::abilities());
    }

    private static function abilities(): Abilities
    {
        return new LineAbilities(['unit-3' => [LineAbilities::play(0, [LineAbilities::draw(1)])]]);
    }

    private static function context(GameState $state): Resolving
    {
        return Resolving::of($state, self::abilities(), new SlugCharacteristics());
    }
}
