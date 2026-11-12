<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;
use App\Plugin\Riftbound\Scenario\Scenario;
use App\Plugin\Riftbound\Scenario\ScenarioPosition;
use App\Plugin\Riftbound\Scenario\ScenarioPositionKind;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.18 — `Scenario.schema.json` 1 → 2 (ADR 0172) : un v1 se relit EXACTEMENT, un v2 porte `from_state`,
 * `reference_band`, `clock` et `draft`, une clef de la v2 est refusée dans un v1, et un état gelé sous une autre
 * `schemaVersion` que celle du moteur est refusé.
 */
final class ScenarioFormatVersionTest extends TestCase
{
    private const V1_FILE = __DIR__
        . '/../../../../src/Plugin/Riftbound/Resources/Scenarios/lux-garen-opening-placement.json';

    /** L'objet lu depuis le fichier v1, mis à plat AVANT la montée du format (`ObjectNormalizer`). */
    private const V1_GOLDEN = __DIR__ . '/fixtures/lux-garen-opening-placement.v1-object.json';

    private const V2_FILE = __DIR__ . '/../Fixtures/Scenarios/lux-garen-frozen-after-mulligans.json';
    private const DRAFT_FILE = __DIR__ . '/../Fixtures/Scenarios/lux-garen-frozen-draft.json';

    /**
     * Les propriétés que la v2 ajoute, et la valeur neutre qu'un v1 leur donne : retirées, l'objet doit être
     * l'empreinte d'avant, propriété par propriété.
     */
    private const NEW_PROPERTIES = [
        'formatVersion' => 1,
        'referenceBand' => null,
        'clock' => null,
        'draft' => false,
    ];

    private const NEW_POSITION_PROPERTIES = ['state' => null, 'seat' => null, 'frozenFrom' => null];

    public function testAVersionOneFileIsReadExactlyAsBefore(): void
    {
        $after = ObjectNormalizer::normalize((new ScenarioReader())->read(self::V1_FILE));
        self::assertIsArray($after);
        $golden = json_decode((string) file_get_contents(self::V1_GOLDEN), true, 512, JSON_THROW_ON_ERROR);

        foreach (self::NEW_PROPERTIES as $property => $neutral) {
            self::assertArrayHasKey($property, $after);
            self::assertSame($neutral, $after[$property], $property);
            unset($after[$property]);
        }
        self::assertIsArray($after['position']);
        foreach (self::NEW_POSITION_PROPERTIES as $property => $neutral) {
            self::assertSame($neutral, $after['position'][$property], 'position.' . $property);
            unset($after['position'][$property]);
        }

        self::assertSame($golden, $after);
    }

    public function testAVersionTwoFrozenStateIsRead(): void
    {
        $scenario = (new ScenarioReader())->read(self::V2_FILE);

        self::assertSame(2, $scenario->formatVersion);
        self::assertSame(ScenarioPositionKind::FromState, $scenario->position->kind);
        self::assertSame(Boardgame::SCHEMA_VERSION, $scenario->position->state()['schemaVersion']);
        self::assertSame(38, $scenario->position->state()['rngSeed']);
        self::assertSame(0, $scenario->position->seat());
        self::assertSame('fixture:played-session-seed-38', $scenario->position->frozenFrom()->session);
        self::assertSame(2, $scenario->position->frozenFrom()->rank);
        self::assertSame('2026-11-10T12:00:00+01:00', $scenario->position->frozenFrom()->frozenAt->format(DATE_ATOM));
        // E3/4.2 — les deux decks par slug, une provenance lisible que rien ne relit pour monter la position.
        self::assertSame(['lux_proving_grounds', 'garen_proving_grounds'], $scenario->position->frozenFrom()->decks);
        self::assertFalse($scenario->draft);
        self::assertTrue($scenario->isPlayable());
    }

    public function testAReferenceBandCarriesBothReadings(): void
    {
        $band = (new ScenarioReader())->read(self::V2_FILE)->referenceBand;

        self::assertNotNull($band);
        self::assertSame(PertinenceBand::Relevant, $band->band);
        self::assertSame('Lecteur de fixture', $band->reader);
        self::assertSame('2026-11-10', $band->readAt->format('Y-m-d'));
        self::assertTrue($band->isReviewed());
        self::assertNotNull($band->secondReader);
        self::assertSame('Second lecteur de fixture', $band->secondReader->name);
        self::assertSame(PertinenceBand::Marginal, $band->secondReader->band);
    }

    public function testAReferenceBandWithoutSecondReaderAwaitsTheAgreementTest(): void
    {
        $band = (new ScenarioReader())->read(self::DRAFT_FILE)->referenceBand;

        self::assertNotNull($band);
        self::assertSame(PertinenceBand::Marginal, $band->band);
        self::assertNull($band->secondReader);
        self::assertFalse($band->isReviewed());
    }

    public function testTheDeclaredClockIsCarried(): void
    {
        $clock = (new ScenarioReader())->read(self::V2_FILE)->clock;

        self::assertNotNull($clock);
        self::assertFalse($clock->isInert());
        self::assertSame(3, $clock->timeReachedTurn());
        // E3/4.2 — le Turn Player réel du tour 3 (premier joueur 0, aucun tour inséré), le relevé de la 3.3.
        self::assertSame(0, $clock->timeReachedSeat());
        self::assertNull((new ScenarioReader())->read(self::DRAFT_FILE)->clock);
    }

    public function testADraftIsReadAndNotPlayable(): void
    {
        $draft = (new ScenarioReader())->read(self::DRAFT_FILE);

        self::assertTrue($draft->draft);
        self::assertFalse($draft->isPlayable());
    }

    /**
     * @return iterable<string, array{\Closure, string, string}>
     */
    public static function refusals(): iterable
    {
        yield 'clock dans un v1' => [
            static fn (array $d): array => $d + ['clock' => ['time_reached_at_turn' => 3, 'acting_seat' => 0]],
            'clock',
            InvalidScenario::NOT_IN_FORMAT_VERSION,
        ];
        yield 'reference_band dans un v1' => [
            static fn (array $d): array => $d + [
                'reference_band' => ['band' => 'relevant', 'reader' => 'Raulnet', 'read_at' => '2026-11-10'],
            ],
            'reference_band',
            InvalidScenario::NOT_IN_FORMAT_VERSION,
        ];
        yield 'draft dans un v1' => [
            static fn (array $d): array => $d + ['draft' => false],
            'draft',
            InvalidScenario::NOT_IN_FORMAT_VERSION,
        ];
        yield 'from_state dans un v1' => [
            static function (array $d): array {
                $d['position'] = self::v2Data()['position'];

                return $d;
            },
            'position.from_state',
            InvalidScenario::NOT_IN_FORMAT_VERSION,
        ];
        yield 'formatVersion 3' => [
            static fn (array $d): array => ['formatVersion' => 3] + $d,
            'formatVersion',
            InvalidScenario::FORMAT_VERSION,
        ];
    }

    #[DataProvider('refusals')]
    public function testAVersionTwoKeyIsRefusedInAVersionOneFile(\Closure $mutate, string $path, string $refusal): void
    {
        $data = json_decode((string) file_get_contents(self::V1_FILE), true, 512, JSON_THROW_ON_ERROR);
        $this->assertRefused($mutate($data), $path, $refusal);
    }

    /**
     * @return iterable<string, array{\Closure, string, string}>
     */
    public static function versionTwoRefusals(): iterable
    {
        yield 'schemaVersion étrangère' => [
            static function (array $d): array {
                $d['position']['from_state']['state']['schemaVersion'] = '1.106';

                return $d;
            },
            'position.from_state.state.schemaVersion',
            InvalidScenario::STATE_SCHEMA_VERSION,
        ];
        yield 'schemaVersion absente' => [
            static function (array $d): array {
                unset($d['position']['from_state']['state']['schemaVersion']);

                return $d;
            },
            'position.from_state.state.schemaVersion',
            InvalidScenario::STATE_SCHEMA_VERSION,
        ];
        yield 'second relecteur qui est le premier' => [
            static function (array $d): array {
                $d['reference_band']['second_reader']['name'] = $d['reference_band']['reader'];

                return $d;
            },
            'reference_band.second_reader.name',
            InvalidScenario::SAME_READER,
        ];
        yield 'bande hors de PertinenceBand' => [
            static function (array $d): array {
                $d['reference_band']['band'] = 'decisive';

                return $d;
            },
            'reference_band.band',
            InvalidScenario::UNKNOWN_VALUE,
        ];
        yield 'clock à un siège 2' => [
            static function (array $d): array {
                $d['clock']['acting_seat'] = 2;

                return $d;
            },
            'clock.acting_seat',
            InvalidScenario::SEAT_INDEX,
        ];
        yield 'clock au tour 0' => [
            static function (array $d): array {
                $d['clock']['time_reached_at_turn'] = 0;

                return $d;
            },
            'clock.time_reached_at_turn',
            InvalidScenario::OUT_OF_RANGE,
        ];
        yield 'un seul deck dans la source (E3/4.2)' => [
            static function (array $d): array {
                $d['position']['from_state']['source']['decks'] = ['lux_proving_grounds'];

                return $d;
            },
            'position.from_state.source.decks',
            InvalidScenario::DECK_COUNT,
        ];
        yield 'un deck nommé et non par son slug (E3/4.2)' => [
            static function (array $d): array {
                $d['position']['from_state']['source']['decks'][0] = 'Lux Proving Grounds';

                return $d;
            },
            'position.from_state.source.decks[0]',
            InvalidScenario::PATTERN,
        ];
        yield 'frozen_at sans décalage' => [
            static function (array $d): array {
                $d['position']['from_state']['source']['frozen_at'] = '2026-11-10T12:00:00';

                return $d;
            },
            'position.from_state.source.frozen_at',
            InvalidScenario::INVALID_DATE,
        ];
        // E3/4.2 : `decks` est entré dans la source (`FrozenStateSource#les-deux-decks`) ; une graine ne l'est pas,
        // elle est dans l'état.
        yield 'clef inconnue dans la source' => [
            static function (array $d): array {
                $d['position']['from_state']['source']['seed'] = 38;

                return $d;
            },
            'position.from_state.source.seed',
            InvalidScenario::UNKNOWN_KEY,
        ];
        yield 'draft qui n\'est pas un booléen' => [
            static fn (array $d): array => ['draft' => 'yes'] + $d,
            'draft',
            InvalidScenario::TYPE,
        ];
    }

    #[DataProvider('versionTwoRefusals')]
    public function testAVersionTwoFileIsRefusedWhereItDoesNotHold(
        \Closure $mutate,
        string $path,
        string $refusal,
    ): void {
        $this->assertRefused($mutate(self::v2Data()), $path, $refusal);
    }

    /** L'objet refuse lui aussi un champ de la v2 sous la v1 — construit sans lecteur. */
    public function testTheValueObjectRefusesAVersionTwoFieldUnderVersionOne(): void
    {
        $read = (new ScenarioReader())->read(self::V2_FILE);
        $this->expectException(InvalidScenario::class);

        new Scenario(
            $read->slug,
            $read->title,
            $read->source,
            ScenarioPosition::fromSnapshot(1, 0),
            $read->seatUnderTest,
            $read->opponentAnswers,
            $read->lines,
            $read->expectedProfile,
            $read->decisiveHypothesis,
            $read->reversalCondition,
            $read->verdict,
            $read->revisions,
            formatVersion: 1,
            clock: $read->clock,
        );
    }

    /** @return array<string, mixed> */
    private static function v2Data(): array
    {
        return json_decode((string) file_get_contents(self::V2_FILE), true, 512, JSON_THROW_ON_ERROR);
    }

    /** @param array<string, mixed> $data */
    private function assertRefused(array $data, string $path, string $refusal): void
    {
        $slug = \is_string($data['slug'] ?? null) ? $data['slug'] : 'scenario';
        $dir = sys_get_temp_dir() . '/scenario-version-' . bin2hex(random_bytes(4));
        mkdir($dir);
        $file = $dir . '/' . $slug . '.json';
        if (isset($data['opponent_answers']) && $data['opponent_answers'] === []) {
            $data['opponent_answers'] = new \stdClass();
        }
        file_put_contents($file, json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        try {
            (new ScenarioReader())->read($file);
            self::fail('The file should have been refused.');
        } catch (InvalidScenario $refused) {
            self::assertSame($refusal, $refused->refusal, $refused->getMessage());
            self::assertSame($path, $refused->path);
        } finally {
            @unlink($file);
            @rmdir($dir);
        }
    }
}
