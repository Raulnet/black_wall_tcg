<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Visibility;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\TestCase;

/**
 * Each area cites its rule, and the rule says what the area answers — read in the rulebook, never copied by hand.
 */
final class ZoneKindTest extends TestCase
{
    private const string RULEBOOK
        = __DIR__ . '/../../../../../src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md';

    public function test_each_area_cites_a_numbered_subtitle_of_chapter_05(): void
    {
        $document = $this->rulebook();
        foreach (ZoneKind::cases() as $zone) {
            self::assertMatchesRegularExpression(
                sprintf('/^##### %s [A-Z ]+$/m', preg_quote($zone->rule(), '/')),
                $document,
                $zone->value,
            );
        }
    }

    public function test_the_visibility_of_each_area_is_what_its_rule_prints(): void
    {
        $document = $this->rulebook();
        foreach (ZoneKind::cases() as $zone) {
            $word = Visibility::Hidden === $zone->visibility() ? 'hidden' : 'public';
            self::assertMatchesRegularExpression(
                sprintf('/^%s .*\b%s\b/m', preg_quote($zone->visibilityRule(), '/'), $word),
                $document,
                $zone->value,
            );
        }
    }

    public function test_the_hand_and_the_deck_are_the_only_hidden_areas(): void
    {
        $hidden = array_filter(
            ZoneKind::cases(),
            static fn (ZoneKind $zone): bool => Visibility::Hidden === $zone->visibility(),
        );

        self::assertSame([ZoneKind::Hand, ZoneKind::Deck], array_values($hidden));
    }

    public function test_the_controlled_areas_are_those_of_rule_1_7_2(): void
    {
        $line = $this->line('1.7.2');
        foreach (ZoneKind::cases() as $zone) {
            $named = match ($zone) {
                ZoneKind::Gig => str_contains($line, 'friendly Gig area'),
                ZoneKind::Legends => str_contains($line, 'Legends area'),
                ZoneKind::Eddies => str_contains($line, 'Eddies area'),
                ZoneKind::Field => str_contains($line, 'field'),
                default => false,
            };
            self::assertSame($named, $zone->isControlled(), $zone->value);
        }
    }

    public function test_the_oriented_areas_are_those_rule_8_6_3_readies(): void
    {
        $line = $this->line('8.6.3');
        $oriented = array_values(array_filter(ZoneKind::cases(), static fn (ZoneKind $zone): bool => $zone
            ->isOriented()));

        self::assertSame([ZoneKind::Field, ZoneKind::Legends, ZoneKind::Eddies], $oriented);
        self::assertStringContainsString('Legends area, Field, and Eddies area', $line);
    }

    /** The two phases of 8.1, then the End of Turn check 8.1.1 names, which the state calls `end` (E8/1.4). */
    public function test_the_two_phases_of_a_turn_and_its_end_of_turn_check(): void
    {
        $phases = array_map(
            static fn (Phase $phase): string => ucfirst($phase->value) . ' Phase',
            [Phase::Start, Phase::Main],
        );
        self::assertStringContainsString('in order: ' . implode(', ', $phases) . '.', $this->line('8.1'));
        self::assertStringContainsString('“End of Turn” check after your Main Phase', $this->line('8.1.1'));
        foreach (Phase::cases() as $phase) {
            self::assertNotSame('', $this->line($phase->rule()));
        }
    }

    private function rulebook(): string
    {
        $document = file_get_contents(self::RULEBOOK);
        self::assertIsString($document);

        return $document;
    }

    private function line(string $rule): string
    {
        preg_match(sprintf('/^%s (.*)$/m', preg_quote($rule, '/')), $this->rulebook(), $match);

        return $match[1] ?? '';
    }
}
