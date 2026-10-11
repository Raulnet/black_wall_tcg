<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Analyzer;

use App\Plugin\Riftbound\Analyzer\RiftboundCardNormalizer;
use PHPUnit\Framework\TestCase;

/**
 * **`#les-textes-corriges` (task-224, ⚖️ n°3)** — la coquille « *instead.disa* » de `Rousing Display` (rad-127-167),
 * corrigée au normaliseur par l'id ET par la faute, sur le modèle de `#les-noms-corriges`.
 */
final class RiftboundCardTextCorrectionTest extends TestCase
{
    private const CARD = 'rad-127-167';

    /**
     * **La correction est ENCORE nécessaire** : la source porte toujours la faute. Le jour où ce test rougit, la source
     * s'est corrigée — retirer l'entrée de `TEXT_CORRECTIONS`, qui ne s'applique d'ailleurs plus et ne masque rien.
     */
    public function testTheSourceStillCarriesTheTypo(): void
    {
        $source = $this->sourceCard();

        self::assertStringContainsString('instead.disa', (string) json_encode($source['text']));
        self::assertArrayHasKey(self::CARD, RiftboundCardNormalizer::TEXT_CORRECTIONS);
    }

    public function testTheTypoIsCorrectedOnThatCardAndNothingElse(): void
    {
        $normalizer = new RiftboundCardNormalizer();
        $source = $this->sourceCard();

        $text = $normalizer->normalize($source)['rules']['text'];
        self::assertStringEndsWith('play four to your base instead.', $text);
        self::assertStringNotContainsString('disa', $text);

        // Une autre carte qui porterait la même faute la garde : la correction est clefée par l'id.
        $other = $normalizer->normalize(['id' => 'rad-001-167'] + $source)['rules']['text'];
        self::assertStringEndsWith('instead.disa', $other);
    }

    /**
     * @return array<string, mixed>
     */
    private function sourceCard(): array
    {
        $data = json_decode(
            (string) file_get_contents(\dirname(__DIR__, 4) . '/src/Plugin/Riftbound/Resources/Cards/cards.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        foreach ($data['cards'] as $card) {
            if (($card['id'] ?? null) === self::CARD) {
                return $card;
            }
        }

        self::fail(self::CARD . ' is not in the source corpus.');
    }
}
