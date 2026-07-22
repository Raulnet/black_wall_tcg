<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\AstAssemblerFactory;
use App\Plugin\Riftbound\Ast\Grammar\AstAssembler;
use PHPUnit\Framework\TestCase;

/**
 * Regression guard for the play-time-vs-resolution PHASE of a spell's optional
 * additional cost.
 *
 * Meditation, Heedless Resurrection and Sacrifice all lead with "As an
 * additional cost to play this, <cost>." - a cost paid at PLAY time (rule 349 /
 * rule 356). Before this was fixed, the parser stripped that marker and folded
 * the cost into the spell's RESOLUTION effect (a cost_gated node, or a plain
 * kill action step), leaving additionalCost null. Every one of those cards
 * still resolved with ZERO diagnostics - a "silent-but-wrong" result the
 * report-unresolved / diagnostics safety net can NEVER catch. These assertions
 * on the AST shape itself are therefore the only thing standing between a
 * future grammar change and a silent re-regression.
 *
 * The AST is (re)generated here from each card's real corpus rules text through
 * the SAME AstAssemblerFactory the production command uses - not read back from
 * a committed artifact - so the test exercises the live pipeline.
 */
final class AdditionalCostPhaseTest extends TestCase
{
    private static ?AstAssembler $assembler = null;
    /** @var array<string, array{rulesText: string, isSpell: bool}> */
    private static array $cards = [];

    public static function setUpBeforeClass(): void
    {
        $root = \dirname(__DIR__, 4);
        self::$assembler = AstAssemblerFactory::create($root . '/src/Plugin/Riftbound/Resources/Knowledge');

        $raw = json_decode((string) file_get_contents($root . '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'), true);
        foreach ($raw['cards'] ?? $raw as $card) {
            $id = $card['id'] ?? null;
            if ($id === null) {
                continue;
            }
            $cardTypeIds = array_column($card['classification']['cardTypes'] ?? [], 'id');
            self::$cards[$id] = [
                'rulesText' => $card['rules']['text'] ?? '',
                'isSpell' => \in_array('spell', $cardTypeIds, true),
            ];
        }
    }

    /** @return array<string, mixed> */
    private function assemble(string $cardId): array
    {
        self::assertArrayHasKey($cardId, self::$cards, "Card {$cardId} not found in normalized corpus.");
        $card = self::$cards[$cardId];

        return self::$assembler->assemble($cardId, $card['rulesText'], $card['isSpell']);
    }

    /**
     * @param array<string, mixed> $ast
     * @return array<string, mixed>
     */
    private function firstAbilityOfKind(array $ast, string $kind): array
    {
        foreach ($ast['abilities'] ?? [] as $ability) {
            if (($ability['kind'] ?? null) === $kind) {
                return $ability;
            }
        }
        self::fail("No '{$kind}' ability found in the assembled AST.");
    }

    /**
     * Meditation: "As an additional cost to play this, you may exhaust a
     * friendly unit. If you do, draw 2. Otherwise, draw 1." - the OPTIONAL
     * leading form. The cost belongs on additionalCost (optional=true); the
     * "If you do / Otherwise" is the spell's own effect, a conditional on the
     * paid_additional_cost predicate - NOT a cost_gated in the effect.
     */
    public function testMeditationOptionalCostIsPlayPhaseAndEffectBranchesOnPaid(): void
    {
        $spell = $this->firstAbilityOfKind($this->assemble('ogn-048-298'), 'spell_effect');

        $cost = $spell['additionalCost'];
        self::assertNotNull($cost, 'Meditation must carry a play-time additionalCost, not a null one.');
        self::assertSame('additional_cost', $cost['kind']);
        self::assertTrue($cost['optional'], 'Meditation\'s "you may exhaust" is an OPTIONAL additional cost.');
        self::assertSame('exhaust', $cost['costChoices'][0]['kind']);
        self::assertNull($cost['consequence'], 'The draw branch is the spell effect, not a cost-local consequence.');

        $effect = $spell['effect'];
        self::assertSame('conditional', $effect['kind'], 'Meditation\'s effect must branch, not be a cost_gated.');
        self::assertSame('named', $effect['condition']['kind']);
        self::assertSame('paid_additional_cost', $effect['condition']['conditionId']);
        self::assertSame('draw', $effect['then']['effectId']);
        self::assertSame(2, $effect['then']['amount']['amount']);
        self::assertSame('draw', $effect['else']['effectId']);
        self::assertSame(1, $effect['else']['amount']['amount']);
    }

    /**
     * Heedless Resurrection: "As an additional cost to play this, kill a
     * friendly unit. Play a unit from your trash..." - the MANDATORY leading
     * form (no "you may"). The kill is a play-time cost (optional=false); the
     * spell's own effect (Play a unit) must NOT contain that kill.
     */
    public function testHeedlessResurrectionMandatoryCostDoesNotLeakIntoEffect(): void
    {
        $spell = $this->firstAbilityOfKind($this->assemble('unl-142-219'), 'spell_effect');

        $cost = $spell['additionalCost'];
        self::assertNotNull($cost, 'Heedless Resurrection must carry a play-time additionalCost.');
        self::assertFalse($cost['optional'], 'A "As an additional cost..." with no "you may" is MANDATORY.');
        self::assertSame('kill', $cost['costChoices'][0]['kind']);

        // The kill is the cost, not a resolution step: the whole effect is the
        // single "Play a unit from your trash" action.
        self::assertSame('action', $spell['effect']['kind']);
        self::assertSame('play', $spell['effect']['effectId']);
        self::assertNotContains('kill', $this->collectEffectIds($spell['effect']), 'The additional-cost kill must not appear in the resolution effect.');
    }

    /**
     * Sacrifice: "As an additional cost to play this, kill a friendly [Mighty]
     * unit. Draw 2 and channel 1 rune exhausted." - MANDATORY cost whose
     * target carries the is_mighty predicate (previously the whole target was
     * dropped into _unparsedContext because a controller-then-adjective phrase
     * did not parse). The draw/channel is the spell's effect, kill-free.
     */
    public function testSacrificeMandatoryMightyCostParsesTargetAndKeepsEffect(): void
    {
        $spell = $this->firstAbilityOfKind($this->assemble('unl-173-219'), 'spell_effect');

        $cost = $spell['additionalCost'];
        self::assertNotNull($cost, 'Sacrifice must carry a play-time additionalCost.');
        self::assertFalse($cost['optional']);
        self::assertSame('kill', $cost['costChoices'][0]['kind']);
        self::assertContains(
            'is_mighty',
            $cost['costChoices'][0]['target']['filter']['namedConditions'] ?? [],
            'The "friendly Mighty unit" cost target must carry the is_mighty predicate, not drop it.',
        );

        self::assertNotContains('kill', $this->collectEffectIds($spell['effect']), 'The additional-cost kill must not appear in the resolution effect.');
        self::assertContains('draw', $this->collectEffectIds($spell['effect']), 'Sacrifice\'s own effect (draw 2) must survive.');
    }

    /**
     * Guards the UNCHANGED permanent path: Cruel Patron's "As an additional
     * cost to play me, kill a friendly unit." stays a standalone
     * AdditionalCostAbilityNode (optional=false) - the "play me" handling must
     * not have been disturbed while adding the "play this" spell handling.
     */
    public function testCruelPatronPermanentMandatoryCostUnchanged(): void
    {
        $ability = $this->firstAbilityOfKind($this->assemble('ogn-208-298'), 'additional_cost');

        self::assertFalse($ability['optional']);
        self::assertSame('kill', $ability['costChoices'][0]['kind']);
    }

    /**
     * Every AdditionalCostAbilityNode in the WHOLE corpus must carry the
     * 'optional' boolean (schema 2.109 made it required). With no real JSON
     * Schema validation wired into the pipeline, this corpus-wide walk is the
     * guard that no construction site - present or future - forgets it.
     */
    public function testEveryAdditionalCostNodeHasOptionalFlag(): void
    {
        $seen = 0;
        foreach (self::$cards as $cardId => $_) {
            $ast = $this->assemble($cardId);
            foreach ($this->collectNodesOfKind($ast, 'additional_cost') as $node) {
                $seen++;
                self::assertArrayHasKey('optional', $node, "additional_cost node in {$cardId} is missing the 'optional' flag.");
                self::assertIsBool($node['optional'], "additional_cost 'optional' in {$cardId} must be a boolean.");
            }
        }
        self::assertGreaterThan(0, $seen, 'Expected at least one additional_cost node across the corpus.');
    }

    /**
     * @param array<string, mixed> $node
     * @return list<string> every effectId appearing anywhere inside an effect subtree
     */
    private function collectEffectIds(array $node): array
    {
        $ids = [];
        if (isset($node['effectId']) && \is_string($node['effectId'])) {
            $ids[] = $node['effectId'];
        }
        foreach ($node as $value) {
            if (\is_array($value)) {
                $ids = [...$ids, ...$this->collectEffectIds($value)];
            }
        }

        return $ids;
    }

    /**
     * @param array<string, mixed> $node
     * @return list<array<string, mixed>> every subtree whose 'kind' === $kind
     */
    private function collectNodesOfKind(array $node, string $kind): array
    {
        $found = [];
        if (($node['kind'] ?? null) === $kind) {
            $found[] = $node;
        }
        foreach ($node as $value) {
            if (\is_array($value)) {
                $found = [...$found, ...$this->collectNodesOfKind($value, $kind)];
            }
        }

        return $found;
    }
}
