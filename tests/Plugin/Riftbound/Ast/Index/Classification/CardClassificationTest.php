<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassifiedEffect;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceDurability;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceForm;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceRestriction;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceSource;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceTrigger;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `CardClassification` construite à la main — aucun classement réel (c'est E2 2.3) : une carte classée, une
 * légende et son tag, une carte non classée, l'aller-retour JSON, les refus, et les cas de `ReplaceablePower`.
 */
final class CardClassificationTest extends TestCase
{
    public function testAClassifiedCardCarriesItsEffectAndItsSource(): void
    {
        $card = self::stormclawUrsine();

        self::assertFalse($card->isUnclassified());
        self::assertCount(1, $card->effects);
        self::assertSame(EffectFamily::Ramp, $card->effects[0]->family);
        self::assertSame(Cadence::Recurring, $card->effects[0]->cadence);
        self::assertCount(1, $card->resources);
        self::assertSame(ResourceForm::RuneExhausted, $card->resources[0]->form);
        self::assertSame([7, null, 6], [$card->energy, $card->power, $card->might]);
        self::assertNull($card->championTag);
    }

    public function testALegendCarriesItsChampionTag(): void
    {
        $legend = self::looseCannon();

        self::assertSame('Jinx', $legend->championTag);
        self::assertSame([null, null, null], [$legend->energy, $legend->power, $legend->might]);
        self::assertFalse($legend->isUnclassified());
    }

    public function testAnUnclassifiedCardIsBuiltAndSaysSo(): void
    {
        $card = new CardClassification(
            'fixture-vanilla',
            'FIX-001/001',
            2,
            null,
            3,
            [],
            [],
            ReplaceablePower::CheapBody,
            null,
        );

        self::assertTrue($card->isUnclassified());
        self::assertSame([], $card->effects);
        self::assertSame(ReplaceablePower::CheapBody, $card->replaceablePower);
    }

    public function testASourceAloneIsEnoughToBeClassified(): void
    {
        $card = new CardClassification(
            'fixture-seal',
            'FIX-002/001',
            2,
            null,
            null,
            [],
            [self::exhaustedRune()],
            ReplaceablePower::None,
            null,
        );

        self::assertFalse($card->isUnclassified());
    }

    public function testEachCardRoundTripsThroughJson(): void
    {
        foreach ([self::stormclawUrsine(), self::looseCannon(), self::unclassified()] as $card) {
            $json = json_encode($card, \JSON_THROW_ON_ERROR);
            /** @var array<mixed> $decoded */
            $decoded = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);

            self::assertSame(CardClassification::KEYS, array_keys($decoded));
            self::assertEquals($card, CardClassification::fromArray($decoded));
            self::assertSame($json, json_encode(CardClassification::fromArray($decoded), \JSON_THROW_ON_ERROR));
        }
    }

    /**
     * @return array<string, array{array<mixed>}>
     */
    public static function refusedRows(): array
    {
        $row = self::row();
        $effect = ['family' => 'draw', 'cadence' => 'recurring', 'side' => 'either', 'speed' => 'neutral_open'];

        return [
            'unknown key' => [['name' => 'Stormclaw Ursine'] + $row],
            'missing key' => [array_diff_key($row, ['championTag' => true])],
            'empty cardId' => [['cardId' => ''] + $row],
            'empty publicCode' => [['publicCode' => ' '] + $row],
            'energy as a string' => [['energy' => '7'] + $row],
            'negative might' => [['might' => -1] + $row],
            'effects not a list' => [['effects' => ['a' => $effect]] + $row],
            'effect not an object' => [['effects' => ['draw']] + $row],
            'unclassified effect entry' => [['effects' => [['family' => 'unclassified'] + $effect]] + $row],
            'effect with an unknown key' => [['effects' => [['zone' => 'hand'] + $effect]] + $row],
            'effect with a missing key' => [['effects' => [array_diff_key($effect, ['speed' => true])]] + $row],
            'effect off vocabulary' => [['effects' => [['side' => 'mine'] + $effect]] + $row],
            'resources not a list' => [['resources' => 'none'] + $row],
            'incoherent resource' => [['resources' => [[
                'trigger' => 'static', 'form' => 'energy', 'durability' => 'permanent',
                'condition' => null, 'restriction' => 'none',
            ]]] + $row],
            'replaceablePower off vocabulary' => [['replaceablePower' => 'cheap'] + $row],
            'empty championTag' => [['championTag' => ''] + $row],
            'championTag not a string' => [['championTag' => ['Jinx']] + $row],
        ];
    }

    /**
     * @param array<mixed> $row
     */
    #[DataProvider('refusedRows')]
    public function testFromArrayRefuses(array $row): void
    {
        $this->expectException(\InvalidArgumentException::class);

        CardClassification::fromArray($row);
    }

    public function testAnUnclassifiedEffectIsRefusedAtConstruction(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('an unclassified effect has no entry');

        new ClassifiedEffect(EffectFamily::Unclassified, Cadence::OneShot, Side::Either, Speed::NeutralOpen);
    }

    public function testReplaceablePowerHasTheThreeCasesOfItsStudySheet(): void
    {
        self::assertSame(['none', 'cheap_body', 'repeatable_tokens'], CaseValues::of(ReplaceablePower::class));
        self::assertFileExists(
            \dirname(__DIR__, 6) . '/docs/etude/fiches/08-6-3-moteurs-de-conquete-et-puissance-remplacable.md',
        );
        foreach ((new \ReflectionEnum(ReplaceablePower::class))->getCases() as $case) {
            self::assertStringContainsString('`08-6-3`', (string) $case->getDocComment(), $case->getName());
        }
    }

    /** OGN-137 — « *[Tank] … When you play me, channel 1 rune exhausted.* » (le mot-clé n'est pas un effet). */
    private static function stormclawUrsine(): CardClassification
    {
        return new CardClassification(
            'ogn-137-298',
            'OGN-137/298',
            7,
            null,
            6,
            [new ClassifiedEffect(EffectFamily::Ramp, Cadence::Recurring, Side::Either, Speed::NeutralOpen)],
            [self::exhaustedRune()],
            ReplaceablePower::None,
            null,
        );
    }

    /** OGN-251 Loose Cannon, légende au tag `Jinx` — « *At start of your Beginning Phase, draw 1 …* ». */
    private static function looseCannon(): CardClassification
    {
        return new CardClassification(
            'ogn-251-298',
            'OGN-251/298',
            null,
            null,
            null,
            [new ClassifiedEffect(EffectFamily::Draw, Cadence::Recurring, Side::Either, Speed::NeutralOpen)],
            [],
            ReplaceablePower::None,
            'Jinx',
        );
    }

    private static function unclassified(): CardClassification
    {
        return new CardClassification(
            'fixture-vanilla',
            'FIX-001/001',
            2,
            null,
            3,
            [],
            [],
            ReplaceablePower::CheapBody,
            null,
        );
    }

    private static function exhaustedRune(): ResourceSource
    {
        return new ResourceSource(
            ResourceTrigger::OnPlay,
            ResourceForm::RuneExhausted,
            ResourceDurability::Permanent,
            null,
            ResourceRestriction::None,
        );
    }

    /** @return array<string, mixed> */
    private static function row(): array
    {
        /** @var array<string, mixed> $row */
        $row = json_decode(json_encode(self::stormclawUrsine(), \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        return $row;
    }
}
