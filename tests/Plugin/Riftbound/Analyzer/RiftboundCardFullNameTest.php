<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Analyzer;

use App\Plugin\Riftbound\Analyzer\RiftboundCardNormalizer;
use PHPUnit\Framework\TestCase;

/**
 * Le nom complet d'une carte — `RiftboundCardNormalizer` `#le-nom-complet`.
 *
 * La galerie coupe désormais le nom d'une unité Champion en `name` + `subtitle` ; le normaliseur le
 * recompose pour que « Akali, Brash » reste le nom que les listes de decks écrivent.
 */
final class RiftboundCardFullNameTest extends TestCase
{
    public function testAChampionUnitGetsItsSubtitleBack(): void
    {
        $normalized = (new RiftboundCardNormalizer())->normalize(
            $this->card('Akali', 'Brash', ['unit'], ['champion']),
        );

        self::assertSame('Akali, Brash', $normalized['name']);
    }

    public function testACardOfTheFormerShapeIsUnchanged(): void
    {
        $normalized = (new RiftboundCardNormalizer())->normalize(
            $this->card('Ahri, Alluring', null, ['unit'], ['champion']),
        );

        self::assertSame('Ahri, Alluring', $normalized['name']);
    }

    public function testTheSubtitleOfASignatureCardIsItsChampionAndNotItsName(): void
    {
        $normalizer = new RiftboundCardNormalizer();

        self::assertSame(
            'Final Spark',
            $normalizer->normalize($this->card('Final Spark', 'Lux', ['spell'], ['signature']))['name'],
        );
        self::assertSame(
            'Tibbers',
            $normalizer->normalize($this->card('Tibbers', 'Annie', ['unit'], ['signature']))['name'],
        );
    }

    /**
     * Task-188, ⚖️ n°2 tranché en A : une Legend de démarrage garde le nom que les listes portent,
     * « nom - Starter », recomposé depuis son `subtitle` — pas « Court, Sous-titre ».
     */
    public function testTheStarterSubtitleOfALegendKeepsTheTrackedStarterName(): void
    {
        $normalized = (new RiftboundCardNormalizer())->normalize(
            $this->card('Lady of Luminosity', 'Starter', ['legend'], ['champion']),
        );

        self::assertSame('Lady of Luminosity - Starter', $normalized['name']);
    }

    /**
     * `#les-noms-corriges` — la faute de la source (« Sky Crusier ») est corrigée par l'id ET par la
     * faute : la même carte bien écrite passe telle quelle, et la faute sur une autre carte aussi.
     */
    public function testANamedSourceTypoIsCorrectedAndNothingElse(): void
    {
        $normalizer = new RiftboundCardNormalizer();
        $sky = fn (string $name, string $id): array => ['id' => $id] + $this->card($name, null, ['unit'], []);

        self::assertSame('Sky Cruiser', $normalizer->normalize($sky('Sky Crusier', 'ven-060-166'))['name']);
        self::assertSame('Sky Cruiser', $normalizer->normalize($sky('Sky Cruiser', 'ven-060-166'))['name']);
        self::assertSame('Sky Crusier', $normalizer->normalize($sky('Sky Crusier', 'rad-001-167'))['name']);
    }

    public function testAnEmptySubtitleAddsNothing(): void
    {
        $normalized = (new RiftboundCardNormalizer())->normalize(
            $this->card('Akali', '  ', ['unit'], ['champion']),
        );

        self::assertSame('Akali', $normalized['name']);
    }

    /**
     * @param list<string> $types
     * @param list<string> $superTypes
     *
     * @return array<string, mixed>
     */
    private function card(string $name, ?string $subtitle, array $types, array $superTypes): array
    {
        $values = static fn (array $ids): array => array_map(
            static fn (string $id): array => ['id' => $id, 'label' => ucfirst($id)],
            $ids,
        );

        $card = [
            'id' => 'rad-015-167',
            'name' => $name,
            'cardType' => ['label' => 'Type de carte', 'type' => $values($types), 'superType' => $values($superTypes)],
        ];

        return $subtitle === null ? $card : $card + ['subtitle' => $subtitle];
    }
}
