<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePowerReader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Le lecteur rend, depuis les artefacts CardAst copiés en fixtures (`fixtures/`, régénérés par
 * `riftbound:ast:generate` le 2026-11-09), le cas de `08-6-3` de chaque carte, avec les caractéristiques imprimées
 * de `cards.normalized.json` recopiées ici. La borne est **4**, la médiane du coût en énergie des 736 unités du
 * corpus mesurée le même jour (fiche E2 2.2, `#mesures-2-2`) — un paramètre du test, jamais une constante du lecteur.
 *
 * Un artefact illisible (un nœud inconnu) rend `none` et ne lève jamais : `ReplaceablePowerReader#illisible`.
 */
final class ReplaceablePowerReaderTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/fixtures';

    private const MEDIAN = 4;

    /** @return array<string, array{string, int, ?int, ?int, ReplaceablePower}> */
    public static function cards(): array
    {
        return [
            // « When you play a card on an opponent's turn, play a 1 Might Recruit unit token » — recurring (382).
            'OGN-117 Viktor, Innovator' => ['ogn-117-298', 4, 1, 3, ReplaceablePower::RepeatableTokens],
            // « When I move to a battlefield, play a 1 Might Recruit » : bon marché ET répétable — `#priorite`.
            'OGN-222 Noxian Drummer' => ['ogn-222-298', 3, null, 3, ReplaceablePower::RepeatableTokens],
            // « When you play me, play a 1 Might Recruit » : une fois pour l'objet (124), reste un corps à 3.
            'OGN-211 Faithful Manufactor' => ['ogn-211-298', 3, null, 2, ReplaceablePower::CheapBody],
            // Une unité à 5 : à la médiane ou au-dessus, rien de remplaçable.
            'OGN-001 Blazing Scorcher' => ['ogn-001-298', 5, null, 5, ReplaceablePower::None],
            // Un équipement à 0 : sans Might imprimée, ce n'est pas une unité.
            'OGN-081 Seal of Focus' => ['ogn-081-298', 0, 1, null, ReplaceablePower::None],
        ];
    }

    #[DataProvider('cards')]
    public function testEachCardRendersItsCase(
        string $cardId,
        int $energy,
        ?int $power,
        ?int $might,
        ReplaceablePower $expected,
    ): void {
        self::assertSame($expected, (new ReplaceablePowerReader())->read(
            self::fixture($cardId),
            $energy,
            $power,
            $might,
            self::MEDIAN,
        ));
    }

    /** La borne décide seule : le même artefact bascule, et l'égalité n'est pas « sous » la médiane. */
    public function testTheBoundIsAParameterThatFlipsTheSameArtifact(): void
    {
        $reader = new ReplaceablePowerReader();
        $manufactor = self::fixture('ogn-211-298');

        self::assertSame(ReplaceablePower::CheapBody, $reader->read($manufactor, 3, null, 2, 4));
        self::assertSame(ReplaceablePower::None, $reader->read($manufactor, 3, null, 2, 3));
        self::assertSame(ReplaceablePower::CheapBody, $reader->read(self::fixture('ogn-001-298'), 5, null, 5, 6));
    }

    /** Une production répétée ne dépend pas de la borne. */
    public function testRepeatableTokensIgnoreTheBound(): void
    {
        $reader = new ReplaceablePowerReader();

        self::assertSame(ReplaceablePower::RepeatableTokens, $reader->read(self::fixture('ogn-117-298'), 4, 1, 3, 0));
        self::assertSame(ReplaceablePower::RepeatableTokens, $reader->read(self::fixture('ogn-117-298'), 4, 1, 3, 99));
    }

    /** `#illisible` — un nœud inconnu entre la capacité et la création, ou en tête : `none`, jamais une levée. */
    public function testAnUnreadableArtifactRendersNoneWithoutThrowing(): void
    {
        $viktor = self::fixture('ogn-117-298');
        /** @var array<string, mixed> $ability */
        $ability = $viktor['abilities'][0];
        $wrapped = $viktor;
        $wrapped['abilities'][0]['effect'] = ['kind' => 'mystery', 'inner' => $ability['effect']];
        $unknownHead = $viktor;
        $unknownHead['abilities'][0]['kind'] = 'mystery';

        $reader = new ReplaceablePowerReader();
        self::assertSame(ReplaceablePower::None, $reader->read($wrapped, 4, 1, 3, self::MEDIAN));
        self::assertSame(ReplaceablePower::None, $reader->read($unknownHead, 4, 1, 3, self::MEDIAN));
        self::assertSame(ReplaceablePower::None, $reader->read(['abilities' => [['kind' => 'mystery']]], 9, null, 1, 4));
    }

    /** Un jeton qui n'est pas une unité (un équipement) n'est pas de la puissance. */
    public function testATokenThatIsNotAUnitIsNotPower(): void
    {
        $viktor = self::fixture('ogn-117-298');
        $viktor['abilities'][0]['effect']['token']['cardTypeIds'] = ['gear'];

        self::assertSame(ReplaceablePower::None, (new ReplaceablePowerReader())->read($viktor, 4, 1, 3, self::MEDIAN));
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
