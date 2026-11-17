<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\PaymentMode;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\CitesRule;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use PHPUnit\Framework\TestCase;

/**
 * Every rule number the closed vocabularies cite exists in the Règles complètes, read through the plugin's own parser
 * — never through a pattern written here.
 */
final class RuleCitationTest extends TestCase
{
    private const string DOCUMENT = '/src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md';

    /** @var list<class-string<CitesRule>> */
    private const array VOCABULARIES = [
        ZoneKind::class,
        Phase::class,
        BattleStep::class,
        DonState::class,
        Orientation::class,
        EndCause::class,
        FactKind::class,
        PaymentMode::class,
        RequestKind::class,
        ActionKind::class,
    ];

    public function test_every_case_cites_an_existing_rule(): void
    {
        $rules = $this->rules();
        foreach (self::VOCABULARIES as $enum) {
            self::assertTrue(enum_exists($enum));
            foreach ($enum::cases() as $case) {
                self::assertArrayHasKey($case->rule(), $rules, $enum . '::' . $case->name);
            }
        }
    }

    public function test_the_zone_sub_rules_exist_and_are_those_the_zones_are_numbered_by(): void
    {
        $rules = $this->rules();
        foreach (ZoneKind::cases() as $zone) {
            self::assertArrayHasKey($zone->visibilityRule(), $rules, $zone->name);
            self::assertStringStartsWith($zone->rule() . '.', $zone->visibilityRule());
            $capacity = $zone->capacityRule();
            if (null !== $capacity) {
                self::assertArrayHasKey($capacity, $rules, $zone->name);
            }
        }
    }

    /** The rules a request answers to, beyond the one that gives it its choice, exist too. */
    public function test_the_related_rules_of_every_request_exist(): void
    {
        $rules = $this->rules();
        foreach (RequestKind::cases() as $kind) {
            foreach ($kind->relatedRules() as $rule) {
                self::assertArrayHasKey($rule, $rules, $kind->name . ' → ' . $rule);
            }
        }
    }

    /** The nine zones of 3.1.1, numbered 3.2 → 3.10 in that order: no zone missing, none added. */
    public function test_the_nine_zones_are_those_of_chapter_three(): void
    {
        self::assertSame(
            ['3.2', '3.3', '3.4', '3.5', '3.6', '3.7', '3.8', '3.9', '3.10'],
            array_map(static fn (ZoneKind $zone): string => $zone->rule(), ZoneKind::cases()),
        );
        self::assertSame(
            ['deck', 'hand', 'trash', 'leader', 'character', 'stage', 'life'],
            array_map(static fn (ZoneKind $zone): string => $zone->value, ZoneKind::cardZones()),
        );
    }

    /** @return array<string, true> */
    private function rules(): array
    {
        $contents = file_get_contents(dirname(__DIR__, 5) . self::DOCUMENT);
        self::assertIsString($contents);
        $rules = [];
        foreach ((new OnePieceRulebookParser())->parse($contents)->rules as $rule) {
            $rules[$rule->ruleIndex] = true;
        }

        return $rules;
    }
}
