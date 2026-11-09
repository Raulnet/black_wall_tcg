<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassifiedEffect;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\Side;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `ClassificationVersion` (⚖️ E2-2) : la même section, quelle que soit son écriture, a la même version ; un contenu
 * qui bouge la change ; la chaîne fait l'aller-retour et refuse toute autre forme ; et rien du chemin de décision
 * ne la nomme en E2.
 */
final class ClassificationVersionTest extends TestCase
{
    public function testTheSameContentWithKeysInAnotherOrderHasTheSameVersion(): void
    {
        $objects = ['ogn-001-298' => self::card([EffectFamily::Draw]), 'ogn-002-298' => self::card([])];
        $arrays = self::asArrays($objects);
        $reversed = array_reverse(array_map(
            static fn (array $card): array => array_reverse($card, true),
            $arrays,
        ), true);

        $version = ClassificationVersion::fromSection('1.3', $objects);

        self::assertNotSame(array_keys($arrays), array_keys($reversed));
        self::assertTrue($version->equals(ClassificationVersion::fromSection('1.3', $arrays)));
        self::assertTrue($version->equals(ClassificationVersion::fromSection('1.3', $reversed)));
        self::assertSame(
            ClassificationVersion::canonicalJson($objects),
            ClassificationVersion::canonicalJson($reversed),
        );
    }

    public function testTheCanonicalJsonHasSortedKeysNoSpaceAndListsInTheirOrder(): void
    {
        $json = ClassificationVersion::canonicalJson(['b' => [3, 1, 2], 'a' => ['y' => 'é/x', 'x' => 1.0]]);

        self::assertSame('{"a":{"x":1.0,"y":"é/x"},"b":[3,1,2]}', $json);
        self::assertSame(
            'sha256:' . hash('sha256', $json),
            ClassificationVersion::fromSection('1.3', ['b' => [3, 1, 2], 'a' => ['y' => 'é/x', 'x' => 1.0]])
                ->fingerprint,
        );
    }

    public function testOneMoreFamilyOnACardChangesTheVersion(): void
    {
        $before = ClassificationVersion::fromSection('1.3', ['ogn-001-298' => self::card([EffectFamily::Draw])]);
        $after = ClassificationVersion::fromSection(
            '1.3',
            ['ogn-001-298' => self::card([EffectFamily::Draw, EffectFamily::Removal])],
        );

        self::assertFalse($before->equals($after));
        self::assertSame($before->schemaVersion, $after->schemaVersion);
    }

    public function testTheSchemaVersionIsHalfOfTheVersion(): void
    {
        $section = ['ogn-001-298' => self::card([EffectFamily::Draw])];

        self::assertFalse(
            ClassificationVersion::fromSection('1.3', $section)
                ->equals(ClassificationVersion::fromSection('1.4', $section)),
        );
    }

    public function testTheStringMakesTheRoundTrip(): void
    {
        $version = ClassificationVersion::fromSection('1.3', ['ogn-001-298' => self::card([EffectFamily::Ramp])]);
        $written = (string) $version;

        self::assertMatchesRegularExpression('/^1\.3:sha256:[0-9a-f]{64}$/', $written);
        self::assertTrue($version->equals(ClassificationVersion::fromString($written)));
        self::assertSame($written, (string) ClassificationVersion::fromString($written));
    }

    /** @return iterable<string, array{string, string}> */
    public static function refusedStrings(): iterable
    {
        $hex = str_repeat('a', 64);

        yield 'empty' => ['', 'is empty'];
        yield 'no separator' => ['1.3', 'has no ":"'];
        yield 'schema without minor' => ['1:sha256:' . $hex, 'is not "major.minor"'];
        yield 'schema empty' => [':sha256:' . $hex, 'is not "major.minor"'];
        yield 'schema with a letter' => ['v1.3:sha256:' . $hex, 'is not "major.minor"'];
        yield 'no fingerprint' => ['1.3:', 'is not "sha256:"'];
        yield 'another algorithm' => ['1.3:md5:' . $hex, 'is not "sha256:"'];
        yield 'bare hex, no prefix' => ['1.3:' . $hex, 'is not "sha256:"'];
        yield 'short hex' => ['1.3:sha256:' . str_repeat('a', 63), 'is not "sha256:"'];
        yield 'long hex' => ['1.3:sha256:' . str_repeat('a', 65), 'is not "sha256:"'];
        yield 'uppercase hex' => ['1.3:sha256:' . str_repeat('A', 64), 'is not "sha256:"'];
        yield 'not hex' => ['1.3:sha256:' . str_repeat('g', 64), 'is not "sha256:"'];
        yield 'trailing space' => ['1.3:sha256:' . $hex . ' ', 'is not "sha256:"'];
    }

    #[DataProvider('refusedStrings')]
    public function testFromStringRefusesAnyOtherForm(string $version, string $reason): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($reason);

        ClassificationVersion::fromString($version);
    }

    public function testFromSectionRefusesASchemaOutOfForm(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('is not "major.minor"');

        ClassificationVersion::fromSection('1.3.0', []);
    }

    /**
     * ⚖️ E2-2 — enregistrée nulle part en E2 : aucun fichier du chemin de décision ne la nomme.
     *
     * **Une exception, et une seule** : `Game/Decision/Playbook/Index/`, l'index du deck en objets (task 1.14), dont
     * `DeckIndexVersion` PORTE la version de la classification qu'il compile (la fiche le demande). Porter n'est pas
     * enregistrer : aucune décision, aucun snapshot, aucun journal ne l'écrit, et E3 l'écrira dans
     * `session_decisions.detail`. Tout autre fichier de `Game/` ou de `Service/GameSetup/` qui la nomme rougit ici.
     */
    public function testNothingOnTheDecisionPathNamesIt(): void
    {
        $root = \dirname(__DIR__, 6) . '/src/Plugin/Riftbound/';
        $carrier = $root . 'Game/Decision/Playbook/Index/';
        self::assertDirectoryExists($carrier);
        $naming = [];
        foreach (['Game', 'Service/GameSetup'] as $directory) {
            self::assertDirectoryExists($root . $directory);
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
                $root . $directory,
                \FilesystemIterator::SKIP_DOTS,
            ));
            foreach ($files as $file) {
                $path = $file instanceof \SplFileInfo ? $file->getPathname() : (string) $file;
                if (str_starts_with($path, $carrier)) {
                    continue;
                }
                if (str_contains((string) file_get_contents($path), 'ClassificationVersion')) {
                    $naming[] = $path;
                }
            }
        }

        self::assertSame([], $naming);
    }

    /** @param list<EffectFamily> $families */
    private static function card(array $families): CardClassification
    {
        return new CardClassification(
            'fixture-card',
            'FIX-001/001',
            2,
            null,
            3,
            array_map(
                static fn (EffectFamily $family): ClassifiedEffect => new ClassifiedEffect(
                    $family,
                    Cadence::OneShot,
                    Side::Own,
                    Speed::Action,
                ),
                $families,
            ),
            [],
            ReplaceablePower::None,
            null,
        );
    }

    /**
     * @param array<string, CardClassification> $section
     *
     * @return array<string, array<string, mixed>>
     */
    private static function asArrays(array $section): array
    {
        /** @var array<string, array<string, mixed>> $arrays */
        $arrays = json_decode((string) json_encode($section), true);

        return $arrays;
    }
}
