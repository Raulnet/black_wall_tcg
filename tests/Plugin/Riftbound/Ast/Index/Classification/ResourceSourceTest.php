<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\Classification\ResourceDurability;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceForm;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceRestriction;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceSource;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceTrigger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Les quatre oracles de `ResourceSource#oracles`, écrits à la main depuis le texte des cartes : ce que le lecteur
 * (E2 2.1) devra rendre. Puis l'aller-retour JSON, les refus de `#incoherences` un par un, et les cas des enums.
 */
final class ResourceSourceTest extends TestCase
{
    /**
     * @return array<string, array{list<array<string, ?string>>}>
     */
    public static function oracles(): array
    {
        return [
            'OGN-137 Stormclaw Ursine' => [[
                self::row('on_play', 'rune_exhausted', 'permanent', null, 'none'),
            ]],
            'RAD-086 K\'Sante, Courageous' => [[
                self::row('on_event', 'rune_ready', 'recurring', '/abilities/2/trigger', 'none'),
            ]],
            'UNL-049 Honeyfruit' => [[
                self::row('activated', 'power_universal', 'recurring', null, 'none'),
                self::row('activated', 'energy', 'recurring', '/abilities/2/condition', 'none'),
                self::row('activated', 'power_universal', 'recurring', '/abilities/2/condition', 'none'),
            ]],
            'OGN-081 Seal of Focus' => [[
                self::row('activated', 'power_domain', 'recurring', null, 'none'),
            ]],
            'SFD-189 Ornn, Fire Below the Mountain' => [[
                self::row('activated', 'power_universal', 'recurring', null, 'named_type'),
            ]],
        ];
    }

    /**
     * @param list<array<string, ?string>> $rows
     */
    #[DataProvider('oracles')]
    public function testEachOracleIsACoherentSourceThatRoundTrips(array $rows): void
    {
        foreach ($rows as $row) {
            $source = ResourceSource::fromArray($row);
            self::assertSame($row, $source->jsonSerialize());
            $json = json_encode($source, \JSON_THROW_ON_ERROR);
            /** @var array<mixed> $decoded */
            $decoded = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
            self::assertEquals($source, ResourceSource::fromArray($decoded));
        }
    }

    public function testTheStormclawOracleIsBuiltFromItsEnums(): void
    {
        $source = new ResourceSource(
            ResourceTrigger::OnPlay,
            ResourceForm::RuneExhausted,
            ResourceDurability::Permanent,
            null,
            ResourceRestriction::None,
        );

        self::assertSame(self::row('on_play', 'rune_exhausted', 'permanent', null, 'none'), $source->jsonSerialize());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusals(): array
    {
        return [
            'activated one_shot (376)' => [
                self::row('activated', 'energy', 'one_shot', null, 'none'), 'trigger "activated"',
            ],
            'on_awaken permanent (315)' => [
                self::row('on_awaken', 'rune_ready', 'permanent', null, 'none'), 'trigger "on_awaken"',
            ],
            'static recurring (363)' => [
                self::row('static', 'rune_ready', 'recurring', null, 'none'), 'trigger "static"',
            ],
            'on_play recurring' => [
                self::row('on_play', 'rune_ready', 'recurring', null, 'none'), 'trigger "on_play"',
            ],
            'pooled energy permanent (316.3)' => [
                self::row('on_play', 'energy', 'permanent', null, 'none'), 'form "energy"',
            ],
            'static energy (430.2)' => [
                self::row('static', 'energy', 'permanent', null, 'none'), 'form "energy"',
            ],
            'rune one_shot (161.1.a)' => [
                self::row('on_play', 'rune_exhausted', 'one_shot', null, 'none'), 'form "rune_exhausted"',
            ],
            'xp one_shot (729.1)' => [
                self::row('on_event', 'xp', 'one_shot', '/abilities/0/trigger', 'none'), 'form "xp"',
            ],
            'on_event without condition (382)' => [
                self::row('on_event', 'rune_ready', 'recurring', null, 'none'), 'needs the condition',
            ],
            'restricted rune' => [
                self::row('on_play', 'rune_ready', 'permanent', null, 'spells_only'), 'cannot be restricted',
            ],
            'condition not a pointer' => [
                self::row('activated', 'energy', 'recurring', 'xp >= 6', 'none'), 'not a JSON pointer',
            ],
            'empty condition' => [
                self::row('activated', 'energy', 'recurring', '', 'none'), 'not a JSON pointer',
            ],
            'unknown key' => [
                self::row('activated', 'energy', 'recurring', null, 'none') + ['amount' => '1'], 'Unknown',
            ],
            'missing key' => [
                ['trigger' => 'activated', 'form' => 'energy', 'durability' => 'recurring', 'restriction' => 'none'],
                'Missing',
            ],
            'unknown trigger' => [self::row('at_dawn', 'energy', 'recurring', null, 'none'), 'at_dawn'],
            'unknown form' => [self::row('activated', 'rune_in_deck', 'recurring', null, 'none'), 'rune_in_deck'],
            'non-string form' => [
                ['trigger' => 'activated', 'form' => 1, 'durability' => 'recurring', 'condition' => null,
                    'restriction' => 'none'],
                '"form" must be a string',
            ],
            'non-string condition' => [
                ['trigger' => 'activated', 'form' => 'energy', 'durability' => 'recurring', 'condition' => 6,
                    'restriction' => 'none'],
                'JSON pointer or null',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('refusals')]
    public function testAnIncoherentOrMalformedSourceIsRefused(array $data, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        ResourceSource::fromArray($data);
    }

    public function testEachVocabularyHasItsNamedCases(): void
    {
        self::assertSame(
            ['on_play', 'on_awaken', 'activated', 'static', 'on_event'],
            CaseValues::of(ResourceTrigger::class),
        );
        self::assertSame(
            ['energy', 'power_domain', 'power_universal', 'rune_ready', 'rune_exhausted', 'xp'],
            CaseValues::of(ResourceForm::class),
        );
        self::assertSame(['one_shot', 'recurring', 'permanent'], CaseValues::of(ResourceDurability::class));
        self::assertSame(
            ['none', 'spells_only', 'units_only', 'named_type'],
            CaseValues::of(ResourceRestriction::class),
        );
    }

    public function testEveryTriggerAndFormCitesARuleOfTheDocument(): void
    {
        foreach (ResourceTrigger::cases() as $trigger) {
            self::assertContains($trigger->rule(), RulebookNumbers::indexed(), $trigger->value);
        }
        foreach (ResourceForm::cases() as $form) {
            self::assertTrue(RulebookNumbers::existsInRulebook($form->rule()), $form->value);
        }
    }

    public function testEveryTriggerAdmitsAtLeastOneFormAndEveryDurabilityIsReachable(): void
    {
        $reached = [];
        foreach (ResourceTrigger::cases() as $trigger) {
            $admitted = 0;
            foreach (ResourceForm::cases() as $form) {
                $both = array_intersect(
                    array_map(static fn (ResourceDurability $d): string => $d->value, $trigger->durabilities()),
                    array_map(static fn (ResourceDurability $d): string => $d->value, $form->durabilities()),
                );
                $admitted += \count($both);
                $reached = array_merge($reached, $both);
            }
            self::assertGreaterThan(0, $admitted, $trigger->value);
        }

        $reached = array_values(array_unique($reached));
        sort($reached);
        self::assertSame(['one_shot', 'permanent', 'recurring'], $reached);
    }

    /** @return array<string, ?string> */
    private static function row(
        string $trigger,
        string $form,
        string $durability,
        ?string $condition,
        string $restriction,
    ): array {
        return [
            'trigger' => $trigger,
            'form' => $form,
            'durability' => $durability,
            'condition' => $condition,
            'restriction' => $restriction,
        ];
    }
}
