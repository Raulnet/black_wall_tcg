<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Resources;

use App\Plugin\CyberpunkTCG\Query\CyberpunkFacetDictionary;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use PHPUnit\Framework\TestCase;

/**
 * **The effect groups of « what the card does »** (cyberpunk E2/5.3, ADR 0550): a tracked dictionary of the plugin,
 * validated by its schema, that ranges every value of the verb vocabulary — the 43 verbs of `verbs.json` and the
 * effect on each braced keyword (ADR 0549) — in one group and one only. The vocabulary is read through
 * {@see CyberpunkFacetDictionary}, never from a list copied here.
 */
final class EffectGroupsTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';
    private const SCHEMA = '/src/Plugin/CyberpunkTCG/Resources/Schema/EffectGroups.schema.json';
    private const FILE = '/src/Plugin/CyberpunkTCG/Resources/Dictionary/effect-groups.json';

    public function testTheSchemaUsesOnlyTheKeywordsItsValidatorChecks(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::json(self::SCHEMA)));
    }

    public function testTheFileValidatesItsSchemaAndTheSchemaRefusesWhatItCloses(): void
    {
        $groups = self::json(self::FILE);
        self::assertSame([], CyberpunkJsonSchema::validate($groups, self::json(self::SCHEMA)));

        $broken = $groups;
        $broken['groups'][0]['note'] = 'x';
        self::assertNotSame([], CyberpunkJsonSchema::validate($broken, self::json(self::SCHEMA)), 'extra property');
        $broken = $groups;
        $broken['groups'][0]['members'] = [];
        self::assertNotSame([], CyberpunkJsonSchema::validate($broken, self::json(self::SCHEMA)), 'empty group');
    }

    public function testEveryValueOfWhatTheCardDoesIsInOneGroupAndOneOnly(): void
    {
        $dictionary = new CyberpunkFacetDictionary(self::ROOT);
        $vocabulary = $dictionary->ids(CyberpunkFacetDictionary::VERB);
        $seen = [];
        foreach ($dictionary->ids(CyberpunkFacetDictionary::GROUP) as $group) {
            foreach ($dictionary->members($group) as $value) {
                self::assertContains($value, $vocabulary, $group.' ranges an unknown value');
                self::assertArrayNotHasKey($value, $seen, $value.' is in '.($seen[$value] ?? '').' and '.$group);
                $seen[$value] = $group;
            }
        }
        sort($vocabulary);
        $ranged = array_keys($seen);
        sort($ranged);

        self::assertSame($vocabulary, $ranged, 'every verb and every effect on a keyword is ranged');
        self::assertCount(9, $dictionary->ids(CyberpunkFacetDictionary::GROUP), 'the nine groups of ADR 0550');
        self::assertSame('power_keywords', $seen['on_blocker'], 'the effects on a keyword go with the keywords');
    }

    /** The decisions exist, the ranging of ADR 0550 completed by ADR 0578 among them: no member is still placed. */
    public function testTheDecisionsExistAndNoMemberIsStillPlaced(): void
    {
        $file = self::json(self::FILE);
        foreach ($file['decisions'] as $adr) {
            self::assertNotSame([], glob(self::ROOT.'/docs/adr/'.$adr.'-*.md') ?: [], 'ADR '.$adr);
        }

        self::assertContains('0578', $file['decisions'], 'the ten verbs placed by the agent, validated as they are');
        foreach ($file['groups'] as $group) {
            self::assertArrayNotHasKey('placed', $group, $group['id']);
        }
    }

    /** @return array<string, mixed> */
    private static function json(string $path): array
    {
        $document = json_decode((string) file_get_contents(self::ROOT.$path), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($document));

        return $document;
    }
}
