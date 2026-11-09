<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\Classification\ResourceSource;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceSourceReader;
use App\Plugin\Riftbound\Ast\Index\EffectZoneMap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Le lecteur rend, depuis les artefacts CardAst des cartes d'oracle copiés en fixtures (`fixtures/`, régénérés par
 * `riftbound:ast:generate` le 2026-11-09), **exactement** les sources que `ResourceSourceTest::oracles()` écrit à la
 * main (E2 1.2, `ResourceSource#oracles`) — comparées aux objets de ce test, jamais à une copie.
 */
final class ResourceSourceReaderTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Resources/Knowledge';

    private const FIXTURES = __DIR__ . '/fixtures';

    /** La carte de chaque oracle de `ResourceSourceTest::oracles()`, clefée comme lui. */
    private const ORACLE_CARDS = [
        'OGN-137 Stormclaw Ursine' => 'ogn-137-298',
        'RAD-086 K\'Sante, Courageous' => 'rad-086-167',
        'UNL-049 Honeyfruit' => 'unl-049-219',
        'OGN-081 Seal of Focus' => 'ogn-081-298',
        'SFD-189 Ornn, Fire Below the Mountain' => 'sfd-189-221',
    ];

    /** @return array<string, array{string, list<ResourceSource>}> */
    public static function oracles(): array
    {
        $cases = [];
        foreach (ResourceSourceTest::oracles() as $name => [$rows]) {
            $cases[$name] = [
                self::ORACLE_CARDS[$name],
                array_map(static fn (array $row): ResourceSource => ResourceSource::fromArray($row), $rows),
            ];
        }

        return $cases;
    }

    /** @param list<ResourceSource> $expected */
    #[DataProvider('oracles')]
    public function testEachOracleCardRendersExactlyItsSources(string $cardId, array $expected): void
    {
        $reading = self::reader()->read(self::fixture($cardId));

        self::assertEquals($expected, $reading->sources);
        self::assertSame(0, $reading->unreadNodes());
    }

    public function testEveryOracleOfTheContractHasItsFixture(): void
    {
        self::assertSame(array_keys(ResourceSourceTest::oracles()), array_keys(self::ORACLE_CARDS));
    }

    public function testACardWithoutSourceRendersNothingAndCountsNothing(): void
    {
        $reading = self::reader()->read(self::fixture('ogn-001-298'));

        self::assertSame([], $reading->sources);
        self::assertSame(0, $reading->unreadNodes());
    }

    /** OGN-155 : « *When I conquer, draw 1 or channel 1 rune exhausted.* » — un mode n'est pas une source acquise. */
    public function testAnUnreadableNodeIsCountedAndProducesNothing(): void
    {
        $reading = self::reader()->read(self::fixture('ogn-155-298'));

        self::assertSame([], $reading->sources);
        self::assertSame(1, $reading->unreadNodes());
        self::assertSame([['pointer' => '/abilities/1/effect/modes/1', 'motive' => 'choice.modes']], $reading->unread);
    }

    /** `ResourceRestriction#cas` : une restriction à une fenêtre n'est pas un type, et ne devient pas `none`. */
    public function testARestrictionToAWindowIsCountedRatherThanReadAsNone(): void
    {
        $artifact = self::fixture('sfd-189-221');
        self::assertIsArray($artifact['abilities'][0]['useRestriction']);
        $artifact['abilities'][0]['useRestriction']['purposes'] = [
            ['action' => null, 'cardTypeIds' => null, 'window' => 'showdown'],
        ];

        $reading = self::reader()->read($artifact);

        self::assertSame([], $reading->sources);
        self::assertSame([['pointer' => '/abilities/0/effect', 'motive' => 'restriction:window']], $reading->unread);
    }

    /** Par nœud, jamais par section : la même capacité sous `effectTextAbilities` (136) se lit pareil. */
    public function testTheEffectTextSectionIsReadWithoutBeingNamed(): void
    {
        $artifact = self::fixture('ogn-081-298');
        $artifact['effectTextAbilities'] = $artifact['abilities'];
        $artifact['abilities'] = [];

        $reading = self::reader()->read($artifact);

        self::assertEquals(self::reader()->read(self::fixture('ogn-081-298'))->sources, $reading->sources);
    }

    /** Un joueur autre que le contrôleur reçoit la ressource : aucun axe ne dit pour qui, le nœud n'est pas lu. */
    public function testAResourceAddedForAnotherPlayerIsCountedUnread(): void
    {
        $artifact = self::fixture('ogn-081-298');
        self::assertIsArray($artifact['abilities'][0]['effect']);
        $artifact['abilities'][0]['effect']['source'] = ['role' => 'each_player'];

        $reading = self::reader()->read($artifact);

        self::assertSame([], $reading->sources);
        self::assertSame([['pointer' => '/abilities/0/effect', 'motive' => 'actor:each_player']], $reading->unread);
    }

    private static function reader(): ResourceSourceReader
    {
        return new ResourceSourceReader(
            self::KNOWLEDGE . '/EffectDictionary.json',
            new EffectZoneMap(self::KNOWLEDGE . '/EffectZoneMap.json'),
        );
    }

    /** @return array<string, mixed> */
    private static function fixture(string $cardId): array
    {
        $artifact = json_decode((string) file_get_contents(self::FIXTURES . '/' . $cardId . '.json'), true);
        self::assertIsArray($artifact);
        /** @var array<string, mixed> $artifact */

        return $artifact;
    }
}
