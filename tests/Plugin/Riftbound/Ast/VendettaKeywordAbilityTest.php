<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\AstAssemblerFactory;
use App\Plugin\Riftbound\Ast\Grammar\AstAssembler;
use PHPUnit\Framework\TestCase;

/**
 * Regression guard for the three keywords the Vendetta set brought into the
 * corpus: Empower (rule 827), Empowered (rule 828) and Flow (rule 829).
 *
 * Two of the three are "silent-but-wrong" risks the diagnostics safety net can
 * never catch, which is why the assertions are on AST SHAPE rather than on the
 * absence of an unresolved node:
 *
 *   - Empower's use restriction is not printed on most cards - it comes from
 *     rule 827's own "short for" expansion. A future change that drops it would
 *     still resolve with zero diagnostics, and would silently make every
 *     Empower ability infinitely repeatable.
 *   - Flow's whole reason for having its own node kind is that it CARRIES the
 *     keywordId. RiftboundCardProfile::hasFlow() reads exactly that, so a
 *     regression to any keywordId-less representation (e.g. a bare play-from-
 *     trash effect, which encodes the same rules semantics) would silently zero
 *     out the selfReplayable branch of the deck usage bound - the exact failure
 *     mode src/Plugin/Riftbound/document/deck-analyse/usage-bound.md#flow was blocked on for the whole life of that
 *     document. The corpus-wide count assertion below is the real guard.
 *
 * The AST is (re)generated from each card's real corpus rules text through the
 * SAME AstAssemblerFactory the production command uses - not read back from a
 * committed artifact - so the test exercises the live pipeline.
 */
final class VendettaKeywordAbilityTest extends TestCase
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
     * Ashe, Frostcaller (ven-021-166): "[Empower] [E]2[Fury]" - rule 827's
     * "[Cost]: Empower this. Use only if not Empowered.", so an Activated
     * ability whose trailer is entirely the cost, whose effect is fixed by the
     * keyword, and whose use restriction is NOT printed on the card at all.
     */
    public function testEmpowerBuildsActivatedAbilityWithRule827UseRestriction(): void
    {
        $ability = $this->firstAbilityOfKind($this->assemble('ven-021-166'), 'activated');

        self::assertSame(
            [
                ['kind' => 'resource', 'resource' => 'energy', 'amount' => 2, 'domain' => null],
                ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => 'fury'],
            ],
            $ability['costs'],
            'The whole Empower trailer is the cost - a symbol RUN is an AND of resource costs.',
        );

        self::assertSame('empower', $ability['effect']['effectId']);
        self::assertSame(
            'self',
            $ability['effect']['target']['reference']['role'],
            'Rule 827: the source is named by the keyword, never chosen - so a reference, not a binding.',
        );
        self::assertNull($ability['effect']['target']['bindingId']);

        $restriction = $ability['useRestriction'];
        self::assertNotNull($restriction, 'Rule 827\'s "Use only if not Empowered" is part of the keyword, not the card text.');
        self::assertSame('logical', $restriction['condition']['kind']);
        self::assertSame('not', $restriction['condition']['op']);
        self::assertSame('is_empowered', $restriction['condition']['conditions'][0]['conditionId']);
    }

    /**
     * Kayle, Justified (ven-134-166) shortens its reminder text to "([E]3:
     * Empower me.)", omitting the "Use only if not Empowered" clause the other
     * 49 Empower cards print - because a SEPARATE printed line ("I can be
     * [Empowered] up to three times") relaxes the default at the rules layer.
     *
     * The restriction must still be built here: reminder text is display-only
     * (KeywordAbilityNode.reminderText: "never parsed for meaning"), and
     * reconciling the keyword default with the relaxing ability belongs to the
     * runtime LayersResolver, not to this offline stage.
     */
    public function testEmpowerKeepsRule827RestrictionEvenWhenReminderTextOmitsIt(): void
    {
        $ability = $this->firstAbilityOfKind($this->assemble('ven-134-166'), 'activated');

        self::assertSame('empower', $ability['effect']['effectId']);
        self::assertSame('not', $ability['useRestriction']['condition']['op']);
        self::assertSame('is_empowered', $ability['useRestriction']['condition']['conditions'][0]['conditionId']);
    }

    /**
     * Ashe, Frostcaller (ven-021-166): "[Empowered][>] I have +1 [Might]." -
     * grammatically the same dependent-keyword shape as Legion/Level, so it
     * must reuse that machinery: a Static ability gated on the is_empowered
     * status (rule 828), whose grant is dispatched on the trailer's own shape.
     */
    public function testEmpoweredBuildsStaticAbilityGatedOnStatus(): void
    {
        $ability = $this->firstAbilityOfKind($this->assemble('ven-021-166'), 'static');

        self::assertSame('named', $ability['condition']['kind']);
        self::assertSame('is_empowered', $ability['condition']['conditionId']);
        self::assertSame('self', $ability['condition']['of']['reference']['role']);

        self::assertSame('modifier', $ability['modifier']['kind'], 'The "I have +1 Might" trailer is a modifier grant.');
        self::assertSame('might', $ability['modifier']['attribute']);
        self::assertSame(1, $ability['modifier']['amount']['amount']);
    }

    /**
     * Boneyard Beckoning (ven-003-166): "[Flow] [E]4[Fury]" - rule 829's "You
     * may play this from your trash for its Flow cost. Then banish it."
     */
    public function testFlowBuildsAlternatePlayCostAbility(): void
    {
        $ability = $this->firstAbilityOfKind($this->assemble('ven-003-166'), 'alternate_play_cost');

        self::assertSame('flow', $ability['keywordId']);
        self::assertSame(
            [
                ['kind' => 'resource', 'resource' => 'energy', 'amount' => 4, 'domain' => null],
                ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => 'fury'],
            ],
            $ability['costs'],
            'A Flow cost is a symbol RUN paid together (AND), not a choice between alternatives.',
        );
        self::assertSame(['zoneId' => 'trash', 'owner' => ['role' => 'controller']], $ability['fromZone']);
        self::assertTrue($ability['thenBanish'], 'Rule 829.1.b - banishment is what makes Flow a one-shot, not a loop.');

        // The spell's own printed effect must be untouched by the keyword line.
        $spell = $this->firstAbilityOfKind($this->assemble('ven-003-166'), 'spell_effect');
        self::assertSame('kill', $spell['effect']['effectId']);
    }

    /**
     * The three Vendetta action verbs as LEAF effects (rules 440/441/442),
     * distinct from the Empower KEYWORD above: 'burn' takes an amount and no
     * target, 'empower'/'disempower' a target and no amount.
     *
     * 'burn' must never collapse into the pre-existing 'burn_out' EffectId -
     * rule 431's Burn Out is the replacement effect for drawing from an empty
     * deck, rule 440's Burn is a deliberate mill, and nothing but this
     * assertion distinguishes them once both are in the same enum.
     *
     * @return list<array{0: string, 1: string, 2: bool}>
     */
    public static function actionVerbProvider(): array
    {
        return [
            'burn takes an amount' => ['ven-165-166', 'burn', true],
            'empower takes a target' => ['ven-143-166', 'empower', false],
            'disempower takes a target' => ['ven-037-166', 'disempower', false],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('actionVerbProvider')]
    public function testVendettaActionVerbsResolveAsLeafEffects(
        string $cardId,
        string $effectId,
        bool $expectsAmount,
    ): void {
        $node = $this->findEffectNode($this->assemble($cardId), $effectId);
        self::assertNotSame(
            [],
            $node,
            "Card {$cardId} must produce an '{$effectId}' leaf effect, not an unresolved node.",
        );

        if ($expectsAmount) {
            self::assertSame('constant', $node['amount']['kind'] ?? null, "'{$effectId}' carries a numeric amount.");
            self::assertNull($node['target'], "'{$effectId}' has no target (EffectDictionary: targeting not required).");
        } else {
            self::assertNull($node['amount'], "'{$effectId}' carries no amount.");
            self::assertNotNull($node['target'], "'{$effectId}' targets an object (EffectDictionary: targeting required).");
        }
    }

    /**
     * @param array<string, mixed> $node
     * @return array<string, mixed>
     */
    private function findEffectNode(array $node, string $effectId): array
    {
        if (($node['effectId'] ?? null) === $effectId) {
            return $node;
        }
        foreach ($node as $child) {
            if (\is_array($child)) {
                $found = $this->findEffectNode($child, $effectId);
                if ($found !== []) {
                    return $found;
                }
            }
        }

        return [];
    }

    /**
     * "This can't be countered." (Decree of Rage, ven-015-166) - a permission
     * restriction with an OBJECT subject sitting in effect position, the one
     * shape neither of the permission family's two existing routes could
     * reach (see EffectWrapperParser::tryObjectSubjectPermission).
     */
    public function testObjectSubjectPermissionInEffectPositionResolves(): void
    {
        $spell = $this->firstAbilityOfKind($this->assemble('ven-015-166'), 'spell_effect');
        $step = $spell['effect']['steps'][0];

        self::assertSame('modifier', $step['kind'], 'The sentence must not fall through to an unresolved leaf.');
        self::assertSame('restrict_permission', $step['operation']);
        self::assertSame('be_countered', $step['permissionId']);
        self::assertSame('self', $step['target']['reference']['role'], '"This" is the spell itself.');
    }

    /**
     * The guard that actually protects src/Plugin/Riftbound/document/deck-analyse/usage-bound.md#max-uses's usage bound:
     * every corpus card printing "[Flow]" as its own ability line must expose a
     * reachable keywordId='flow', because RiftboundCardProfile::hasFlow() finds
     * Flow cards by walking for that key and nothing else.
     *
     * Excludes the three cards that only MENTION Flow in effect/filter text
     * ("give a spell in your trash [Flow] equal to its cost" - ven-113-166;
     * "Spells with [Flow] you play from your trash cost [E]2 less" -
     * ven-098-166): those never reach KeywordAbilityResolver, which only ever
     * sees a printed keyword segment.
     */
    public function testEveryPrintedFlowCardExposesTheKeywordId(): void
    {
        $printed = [];
        foreach (self::$cards as $cardId => $card) {
            foreach (preg_split('/\R/u', $card['rulesText']) ?: [] as $line) {
                if (str_starts_with(trim($line), '[Flow]')) {
                    $printed[] = $cardId;
                    break;
                }
            }
        }

        self::assertCount(15, $printed, 'The Vendetta set prints Flow on 15 cards; adjust this count when a set adds more.');

        foreach ($printed as $cardId) {
            $ability = $this->firstAbilityOfKind($this->assemble($cardId), 'alternate_play_cost');
            self::assertSame('flow', $ability['keywordId'], "Card {$cardId} must expose keywordId='flow' for hasFlow().");
        }
    }
}
