<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassifiedEffect;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use PHPUnit\Framework\TestCase;

/**
 * La section `classification` de l'index général, côté LECTEUR (E2 1.5, ⚖️ E2-1, `InteractionIndex#schema-1-3`).
 *
 * Deux fixtures écrites à la main : un index 1.2 (section absente) et un index 1.3 (deux cartes, une non classée),
 * dont la version est calculée par `ClassificationVersion::fromSection()` pour que la fixture soit cohérente.
 *
 * À côté d'`InteractionIndexTest` et non dedans : celui-ci se saute entier sans artefacts (`setUpBeforeClass`), et
 * ces fixtures ne lisent aucun artefact — elles doivent tourner sur un dépôt fraîchement cloné.
 */
final class InteractionIndexClassificationTest extends TestCase
{
    /** @var list<string> */
    private array $paths = [];

    protected function tearDown(): void
    {
        foreach ($this->paths as $path) {
            @unlink($path);
        }
    }

    public function testAn12IndexIsReadWithoutRaisingAndAnswersEmpty(): void
    {
        $index = new InteractionIndex($this->write(self::index12()));

        self::assertNull($index->classificationVersion());
        self::assertNull($index->classificationOf('fixture-draw'));
        self::assertSame([], $index->unclassified());
        self::assertNull($index->medianEnergy());
        self::assertSame([], $index->byFamily());
        self::assertSame(['fixture-draw'], $index->providersOf('event:card_drawn'));
    }

    public function testAMissingFileIsReadAsAnIndexWithoutSection(): void
    {
        $index = new InteractionIndex(sys_get_temp_dir() . '/no-such-interaction-index-' . uniqid() . '.json');

        self::assertNull($index->classificationVersion());
        self::assertSame([], $index->unclassified());
    }

    public function testAn13IndexGivesItsVersionAndItsCards(): void
    {
        $section = self::section();
        $index = new InteractionIndex($this->write(self::index13($section)));

        $version = $index->classificationVersion();
        self::assertNotNull($version);
        self::assertTrue($version->equals(self::versionOf($section)));
        self::assertSame('1.3', $version->schemaVersion);

        $draw = $index->classificationOf('fixture-draw');
        self::assertNotNull($draw);
        self::assertSame(EffectFamily::Draw, $draw->effects[0]->family);
        self::assertFalse($draw->isUnclassified());

        $vanilla = $index->classificationOf('fixture-vanilla');
        self::assertNotNull($vanilla);
        self::assertTrue($vanilla->isUnclassified());

        self::assertNull($index->classificationOf('fixture-absent'));
        self::assertSame(['fixture-vanilla'], $index->unclassified());
        self::assertNull($index->medianEnergy());
        self::assertSame([], $index->byFamily());
    }

    public function testThePermittedKeysAreReadAndEnterTheVersion(): void
    {
        $section = self::section() + ['medianEnergy' => 3, 'byFamily' => ['draw' => 1]];
        $index = new InteractionIndex($this->write(self::index13($section)));

        self::assertSame(3, $index->medianEnergy());
        self::assertSame(['draw' => 1], $index->byFamily());
        self::assertTrue((string) $index->classificationVersion() !== (string) self::versionOf(self::section()));
    }

    public function testAVersionThatDoesNotMatchTheContentIsRefused(): void
    {
        $section = self::section();
        $payload = self::index13($section);
        $payload['classification']['unclassified'] = [];
        $payload['classification']['cards']['fixture-vanilla']['effects'] = [self::effect(EffectFamily::Buff)];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('does not match the content');

        new InteractionIndex($this->write($payload));
    }

    public function testAnUnknownKeyIsRefused(): void
    {
        $payload = self::index13(self::section() + ['average' => 2]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('unknown key(s) "average"');

        new InteractionIndex($this->write($payload));
    }

    public function testAnUnclassifiedListThatDisagreesWithTheCardsIsRefused(): void
    {
        $section = self::section();
        $section['unclassified'] = ['fixture-draw'];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"unclassified" disagrees with "cards"');

        new InteractionIndex($this->write(self::index13($section)));
    }

    public function testAVersionOfAnotherSchemaThanTheIndexIsRefused(): void
    {
        $payload = self::index13(self::section());
        $payload['schemaVersion'] = '1.2';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('is not the index schema "1.2"');

        new InteractionIndex($this->write($payload));
    }

    /** @param array<string, mixed> $payload */
    private function write(array $payload): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'interaction-index-');
        file_put_contents($path, json_encode($payload, \JSON_THROW_ON_ERROR));
        $this->paths[] = $path;

        return $path;
    }

    /** @return array<string, mixed> */
    private static function index12(): array
    {
        return [
            'schemaVersion' => '1.2',
            'cards' => 2,
            'provides' => ['event:card_drawn' => ['fixture-draw']],
            'requires' => ['event:card_drawn' => ['fixture-vanilla']],
            'selfReplays' => [],
            'mechanics' => ['entries' => [], 'byVerb' => []],
        ];
    }

    /**
     * Un 1.3 : le 1.2 plus la section, sa version calculée par `ClassificationVersion::fromSection()`.
     *
     * @param array<string, mixed> $section la section sans `version`
     *
     * @return array<string, mixed>
     */
    private static function index13(array $section): array
    {
        return ['schemaVersion' => '1.3'] + self::index12()
            + ['classification' => ['version' => (string) self::versionOf($section)] + $section];
    }

    /** @param array<string, mixed> $section */
    private static function versionOf(array $section): ClassificationVersion
    {
        return ClassificationVersion::fromSection('1.3', $section);
    }

    /** @return array{cards: array<string, mixed>, unclassified: list<string>} deux cartes, une non classée */
    private static function section(): array
    {
        /** @var array<string, mixed> $cards */
        $cards = json_decode((string) json_encode([
            'fixture-draw' => self::card('fixture-draw', [self::effect(EffectFamily::Draw)]),
            'fixture-vanilla' => self::card('fixture-vanilla', []),
        ]), true);

        return ['cards' => $cards, 'unclassified' => ['fixture-vanilla']];
    }

    /** @param list<ClassifiedEffect> $effects */
    private static function card(string $cardId, array $effects): CardClassification
    {
        return new CardClassification(
            $cardId,
            'FIX-001/001',
            2,
            null,
            3,
            $effects,
            [],
            [] === $effects ? ReplaceablePower::CheapBody : ReplaceablePower::None,
            null,
        );
    }

    private static function effect(EffectFamily $family): ClassifiedEffect
    {
        return new ClassifiedEffect($family, Cadence::OneShot, Side::Own, Speed::Action);
    }
}
