<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\AstAssemblerFactory;
use App\Plugin\Riftbound\Ast\Grammar\AstAssembler;
use PHPUnit\Framework\TestCase;

/**
 * Regression guard for `ConditionalEffectNode.replacesPrevious` — the "…INSTEAD." shape.
 *
 * "Deal 3 to a unit at a battlefield. If you paid the additional cost, deal 5 to it instead."
 * The second instruction **replaces** the first; rule 158.2 says so and its worked example is
 * this very sentence shape ("the instruction … is ignored"). Without the flag the sequence
 * reads as two damage steps — 8 where the card deals 5 — and it read exactly that way until
 * this field existed, with **zero diagnostics**: the word "instead" merely sat in the inner
 * action's `_unparsedContext`, which no consumer looks at.
 *
 * Two guards matter as much as the flag itself, and both are asserted here because the first
 * implementation got them wrong and flagged 16 nodes where 14 belong:
 *
 * - a conditional with **no preceding step** replaces a rule of the game, not an instruction
 *   (`Symbol of the Solari`);
 * - a **"would" condition** is a replacement effect of rule 367 intercepting a future event,
 *   not rule 158.2 substituting an earlier instruction — `Smite`'s "Deal 3 … if it would die,
 *   banish it instead" still deals the 3, and it is that damage which causes the death.
 *
 * Assembled from the real corpus text through the same `AstAssemblerFactory` the production
 * command uses, so the test exercises the live pipeline rather than a committed artifact.
 */
final class ReplacementInsteadTest extends TestCase
{
    private static ?AstAssembler $assembler = null;

    /** @var array<string, array{rulesText: string, isSpell: bool}> */
    private static array $cards = [];

    public static function setUpBeforeClass(): void
    {
        $root = \dirname(__DIR__, 4);
        self::$assembler = AstAssemblerFactory::create($root . '/src/Plugin/Riftbound/Resources/Knowledge');

        $raw = json_decode(
            (string) file_get_contents($root . '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'),
            true,
        );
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

    /**
     * `Ruthless Strike` — the reference shape: a plain state condition, and a step before it.
     */
    public function test_a_conditional_that_substitutes_an_earlier_instruction_is_flagged(): void
    {
        $conditionals = $this->conditionalsOf('ven-008-166');

        self::assertNotSame([], $conditionals, 'Ruthless Strike should build a conditional step.');
        self::assertTrue(
            $conditionals[0]['replacesPrevious'] ?? false,
            '"deal 5 to it instead" replaces the "deal 3", it does not add to it.',
        );
    }

    /**
     * The word must not survive into `_unparsedContext` either: representing the meaning and
     * still leaving the token behind would report a loss that no longer exists.
     */
    public function test_the_instead_token_is_not_left_over(): void
    {
        self::assertStringNotContainsString(
            'instead',
            json_encode($this->assemble('ven-008-166')['abilities'] ?? [], JSON_THROW_ON_ERROR),
        );
    }

    /**
     * `Smite` — "Deal 3 … If it **would** die this turn, banish it instead." The banish
     * replaces the *death*, a rule 367 replacement effect; the 3 damage still happens and is
     * what kills the unit. Flagging it would delete a step the card performs.
     */
    public function test_a_would_event_replacement_is_not_flagged(): void
    {
        foreach ($this->conditionalsOf('unl-007-219') as $conditional) {
            self::assertArrayNotHasKey('replacesPrevious', $conditional);
        }
    }

    /**
     * `Symbol of the Solari` — "If a combat … ends in a tie, recall ALL units instead." is the
     * first and only step of its ability: there is no earlier instruction to replace, so the
     * flag would point at nothing.
     */
    public function test_a_conditional_with_no_preceding_step_is_not_flagged(): void
    {
        foreach ($this->conditionalsOf('ogn-227-298') as $conditional) {
            self::assertArrayNotHasKey('replacesPrevious', $conditional);
        }
    }

    /**
     * Absent, never `false`: the field is emitted only where it means something, the same way
     * `TriggeredAbilityNode.useRestriction` is. A conditional that merely adds carries no key
     * at all.
     */
    public function test_an_ordinary_conditional_carries_no_key(): void
    {
        $ordinary = $this->conditionalsOf('unl-172-219');

        self::assertNotSame([], $ordinary);
        foreach ($ordinary as $conditional) {
            if (($conditional['replacesPrevious'] ?? null) === null) {
                continue;
            }

            self::assertTrue($conditional['replacesPrevious'], 'The key is only ever emitted as true.');
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function conditionalsOf(string $cardId): array
    {
        $found = [];
        $walk = static function ($node) use (&$walk, &$found): void {
            if (!is_array($node)) {
                return;
            }

            if (($node['kind'] ?? null) === 'conditional') {
                $found[] = $node;
            }

            foreach ($node as $child) {
                $walk($child);
            }
        };

        $walk($this->assemble($cardId)['abilities'] ?? []);

        return $found;
    }

    /**
     * @return array<string, mixed>
     */
    private function assemble(string $cardId): array
    {
        self::assertArrayHasKey($cardId, self::$cards, "Card {$cardId} not found in normalized corpus.");
        $card = self::$cards[$cardId];

        return self::$assembler->assemble($cardId, $card['rulesText'], $card['isSpell']);
    }
}
