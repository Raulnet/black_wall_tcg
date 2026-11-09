<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index;

use App\Plugin\Riftbound\Ast\Index\CardTypes;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassifier;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\NormalizedCards;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePowerReader;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceSourceReader;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\EffectZoneMap;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Ast\Index\InteractionIndexBuilder;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use App\Plugin\Riftbound\Ast\Index\ReplayRoute;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundGroupResolver;
use PHPUnit\Framework\TestCase;

/**
 * **La section `classification` du schéma 1.3, écrite par le builder et relue par `InteractionIndex`** (E2 3.1,
 * `InteractionIndexBuilder#schema-1-3`).
 *
 * Le pool est celui des fixtures de la classification (vingt artefacts CardAst copiés du corpus), le corpus normalisé
 * une copie de leurs dix-neuf enregistrements : `Honeyfruit` (`unl-049-219`) en est retiré exprès, pour qu'une carte
 * du pool que le corpus ne porte pas soit observée. Aucune base, aucun artefact régénéré : le test tourne sur un
 * clone frais.
 */
final class InteractionIndexBuilderTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge';

    private const POOL = __DIR__ . '/Classification/fixtures';

    private const CORPUS = __DIR__ . '/fixtures/cards.normalized.json';

    /** Une carte du pool que le corpus de fixtures ne porte pas. */
    private const NOT_IN_CORPUS = 'unl-049-219';

    /** @var array<string, mixed> */
    private static array $index;

    private static string $path;

    private static InteractionIndex $reader;

    public static function setUpBeforeClass(): void
    {
        self::$index = self::builder()->build();
        self::$path = (string) tempnam(sys_get_temp_dir(), 'interaction-index-1-3-');
        file_put_contents(self::$path, json_encode(
            self::$index,
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES,
        ));
        self::$reader = new InteractionIndex(self::$path);
    }

    public static function tearDownAfterClass(): void
    {
        if (isset(self::$path) && is_file(self::$path)) {
            unlink(self::$path);
        }
    }

    public function test_the_schema_is_1_3_and_classification_is_the_only_added_section(): void
    {
        self::assertSame('1.3', self::$index['schemaVersion']);
        self::assertSame(
            [
                'schemaVersion', 'generatedAt', 'cards',
                'provides', 'requires', 'selfReplays', 'mechanics', 'classification',
            ],
            array_keys(self::$index),
        );
        self::assertSame(
            ['version', 'cards', 'unclassified', 'byFamily', 'medianEnergy'],
            array_keys(self::section()),
        );
    }

    public function test_the_version_read_back_is_the_one_recomputed_from_the_section(): void
    {
        $section = self::section();
        $content = $section;
        unset($content['version']);
        $recomputed = ClassificationVersion::fromSection('1.3', $content);

        $version = self::$reader->classificationVersion();
        self::assertNotNull($version);
        self::assertTrue($recomputed->equals($version));
        self::assertSame((string) $recomputed, $section['version']);
        self::assertSame('1.3', $version->schemaVersion);
    }

    public function test_a_classified_card_reads_back_with_its_family_and_its_legend_tag(): void
    {
        $hextechRay = self::$reader->classificationOf('ogn-009-298');
        self::assertNotNull($hextechRay);
        self::assertFalse($hextechRay->isUnclassified());
        self::assertContains(
            EffectFamily::Removal,
            array_map(static fn ($effect) => $effect->family, $hextechRay->effects),
        );

        // Le tag passe par la carte fabriquée du corpus (`NormalizedCards#sans-base`), slugifié comme l'importeur.
        self::assertSame('kai_sa', self::$reader->classificationOf('ogn-247-298')?->championTag);
        self::assertNull(self::$reader->classificationOf('ven-155-166')?->championTag);
    }

    public function test_an_unclassified_card_is_in_cards_and_in_the_sorted_unclassified_list(): void
    {
        $unclassified = self::$reader->unclassified();
        self::assertContains('ogn-001-298', $unclassified);
        $sorted = $unclassified;
        sort($sorted, \SORT_STRING);
        self::assertSame($sorted, $unclassified);

        $blazingScorcher = self::$reader->classificationOf('ogn-001-298');
        self::assertNotNull($blazingScorcher);
        self::assertTrue($blazingScorcher->isUnclassified());
    }

    public function test_a_card_the_corpus_does_not_carry_has_no_entry(): void
    {
        self::assertNull(self::$reader->classificationOf(self::NOT_IN_CORPUS));
        self::assertNotContains(self::NOT_IN_CORPUS, self::$reader->unclassified());
        self::assertSame(20, self::$index['cards']);
        self::assertCount(19, self::section()['cards']);
        $keys = array_keys(self::section()['cards']);
        $sorted = $keys;
        sort($sorted, \SORT_STRING);
        self::assertSame($sorted, $keys);
    }

    /**
     * Huit unités à Might et énergie imprimées : 3, 3, 4, 4, 5, 5, 5, 7. La médiane basse (rang 4) vaut 4, là où la
     * haute vaudrait 5 et la moyenne 4,5 — `NormalizedCards#mediane`.
     */
    public function test_the_median_energy_is_the_lower_median_of_the_corpus_units(): void
    {
        self::assertSame(4, self::$reader->medianEnergy());
        self::assertSame(4, (new NormalizedCards(self::CORPUS))->medianEnergy());
    }

    public function test_by_family_counts_cards_over_every_ranked_family(): void
    {
        $byFamily = self::$reader->byFamily();
        $ranked = array_filter(
            array_map(static fn (EffectFamily $family): string => $family->value, EffectFamily::cases()),
            static fn (string $family): bool => EffectFamily::Unclassified->value !== $family,
        );
        sort($ranked, \SORT_STRING);
        self::assertSame($ranked, array_keys($byFamily));

        $expected = array_fill_keys($ranked, 0);
        foreach (array_keys(self::section()['cards']) as $cardId) {
            $card = self::$reader->classificationOf((string) $cardId);
            self::assertNotNull($card);
            $families = array_unique(array_map(static fn ($effect): string => $effect->family->value, $card->effects));
            foreach ($families as $family) {
                ++$expected[$family];
            }
        }
        self::assertSame($expected, $byFamily);
        self::assertGreaterThan(0, $byFamily['removal']);
    }

    public function test_two_builds_write_the_same_section_and_the_file_keeps_its_canonical_form(): void
    {
        $again = self::builder()->build();
        self::assertSame(self::$index['classification']['version'], $again['classification']['version']);
        self::assertSame(json_encode(self::$index['classification']), json_encode($again['classification']));

        $decoded = json_decode((string) file_get_contents(self::$path), true);
        self::assertIsArray($decoded);
        self::assertSame(
            ClassificationVersion::canonicalJson(self::section()),
            ClassificationVersion::canonicalJson($decoded['classification']),
        );
    }

    /** @return array<string, mixed> */
    private static function section(): array
    {
        $section = self::$index['classification'];
        self::assertIsArray($section);

        return $section;
    }

    private static function builder(): InteractionIndexBuilder
    {
        return new InteractionIndexBuilder(
            self::POOL,
            new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'),
            new EffectZoneMap(self::KNOWLEDGE . '/EffectZoneMap.json'),
            new NodeEffect(),
            new CardTypes(self::CORPUS),
            new ReplayRoute(new NodeEffect()),
            new CardClassifier(
                self::KNOWLEDGE . '/EffectDictionary.json',
                new ResourceSourceReader(
                    self::KNOWLEDGE . '/EffectDictionary.json',
                    new EffectZoneMap(self::KNOWLEDGE . '/EffectZoneMap.json'),
                ),
                new ReplaceablePowerReader(),
                new RiftboundGroupResolver(),
            ),
            new NormalizedCards(self::CORPUS),
        );
    }
}
