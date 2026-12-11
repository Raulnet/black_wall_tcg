<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\ArtifactNodes;
use App\Plugin\CyberpunkTCG\Game\Ability\Capability;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\ActivateRules;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Tests\Plugin\CyberpunkTCG\Game\Ability\HandAbilities;
use PHPUnit\Framework\TestCase;

/**
 * `activate` (cyberpunk E8/1.8, 8.14, 10.18-10.20): the activated lines of the friendly face-up cards, refused with
 * the rule that stops each; the Main Phase offers them since E8/2.19.
 */
final class ActivateRequestTest extends TestCase
{
    /**
     * E8/2.19: the engine executes activated lines (`genre:activated`) — the Main Phase offer reading the CardAst
     * offers the line executed; without the CardAst (a game of the palier B, no effect engine) it offers none.
     */
    public function test_the_main_phase_offers_an_executed_activation_only_with_the_cardast(): void
    {
        $with = LegalActions::offer(TurnStates::main(), new SlugCharacteristics(), self::abilities(['spend' => true]));
        $without = LegalActions::offer(TurnStates::main(), new SlugCharacteristics());

        self::assertNotNull($with);
        self::assertNotNull($without);
        self::assertContains('activate:s0-m5,l0', self::ids($with->actions));
        self::assertSame([], array_filter(self::ids($without->actions), static fn (string $id): bool
            => str_starts_with($id, 'activate:')));
    }

    public function test_an_executed_spend_line_is_offered_on_a_ready_unit_only(): void
    {
        $rules = self::rules(['spend' => true]);
        $state = TurnStates::main();

        self::assertSame(
            ['activate:s0-m5,l0', 'activate:s0-m6,l0', 'activate:s0-m7,l0'],
            self::ids($rules->candidates($state, 0)),
        );
        self::assertNull($rules->refusal($state, 0, new LegalAction(ActionKind::Activate, ['s0-m5', 'l0'])));
        self::assertSame('8.14.1', self::refused($rules, 's0-m6,l0'), 'lagging');
        self::assertSame('10.19.2', self::refused($rules, 's0-m7,l0'), 'spent');
        self::assertSame('10.18', self::refused($rules, 's0-m5,l1'), 'no such line');
        self::assertSame('8.14', self::refused($rules, 's1-m1,l0'), 'not friendly');
        self::assertSame('8.14', self::refused($rules, 's0-m1,l0'), 'in hand');
    }

    /**
     * 10.19.2, 11.20.1.1: `{Spend}, N €$` — the card spent pays nothing, and seat 0 has three €$ payable (a ready
     * Eddie, two Legends that pay).
     */
    public function test_an_eddies_cost_not_paid_in_full_is_refused(): void
    {
        self::assertNull(self::refusedOrNull(self::rules(['eddies' => 3]), 's0-m5,l0'));
        self::assertNotNull(self::refusedOrNull(self::rules(['spend' => true, 'eddies' => 4]), 's0-m5,l0'));
    }

    /** @param array<string, mixed> $cost */
    private static function rules(array $cost): ActivateRules
    {
        $cards = new SlugCharacteristics();

        return new ActivateRules(
            self::abilities($cost),
            $cards,
            new Payment($cards),
            new EngineCapabilities(['genre' => ['activated'], 'verb' => ['draw']]),
        );
    }

    /** @param array<string, mixed> $cost */
    private static function abilities(array $cost): HandAbilities
    {
        $ability = ArtifactNodes::ability([
            'effects' => [EffectStates::instruction('draw', ['amount' => ['value' => 1]])],
            'cost' => $cost,
        ]);
        $line = new AbilityLine(
            0,
            'line 0',
            LineGenre::Activated,
            null,
            ability: $ability,
            carries: [Capability::of('genre:activated'), Capability::of('verb:draw')],
        );
        $cards = ['unit-3' => HandAbilities::card('unit-3', [$line])];
        foreach (['gear-2', 'legend-4-sell', 'legend-2', 'unit-2', 'unit-1', 'program-3-sell', 'unit-9', 'gear-1-sell',
            'unit-1-b'] as $slug) {
            $cards[$slug] = HandAbilities::card($slug, []);
        }

        return new HandAbilities($cards);
    }

    private static function refused(ActivateRules $rules, string $designates): ?string
    {
        return self::refusedOrNull($rules, $designates);
    }

    private static function refusedOrNull(ActivateRules $rules, string $designates): ?string
    {
        $action = LegalAction::parse('activate:' . $designates);
        self::assertNotNull($action);

        return $rules->refusal(TurnStates::main(), 0, $action)?->rule;
    }

    /**
     * @param list<LegalAction> $actions
     *
     * @return list<string>
     */
    private static function ids(array $actions): array
    {
        return array_map(static fn (LegalAction $action): string => $action->id, $actions);
    }
}
