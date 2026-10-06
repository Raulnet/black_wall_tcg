<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Analyzer;

use App\Plugin\Riftbound\Analyzer\RiftboundCardNormalizer;
use PHPUnit\Framework\TestCase;

/**
 * **La Might d'une unité, et de rien d'autre** — `RiftboundCardNormalizer#la-might-dune-unite`
 * (task-188 ; règles 137, 137.3, 142).
 *
 * ```
 * 137.3.  The Might Bonus modulates the Might of the card to which the card that has the Might
 *         Bonus is Attached.
 * ```
 *
 * La galerie recopie le Might Bonus d'un Equipment dans `might` (`B.F. Sword` : 3). Ce test tourne
 * sur le **corpus réel**, la forme de `RiftboundCardTypeRepairTest`, et tient les deux sens : aucun
 * gear ne gagne une Might, aucune unité n'en perd une — et un nombre écarté n'est jamais perdu, il
 * est le `mightBonus` de la carte.
 */
final class RiftboundCardMightTest extends TestCase
{
    public function testAGearDoesNotTakeItsMightBonusForAMight(): void
    {
        $gear = $this->card('gear', might: 3, mightBonus: 3);
        $normalized = (new RiftboundCardNormalizer())->normalize($gear);

        self::assertNull($normalized['might']);
        self::assertSame(3, $normalized['mightBonus']);
    }

    public function testAUnitKeepsItsMight(): void
    {
        self::assertSame(4, (new RiftboundCardNormalizer())->normalize($this->card('unit', might: 4))['might']);
    }

    public function testOnTheWholeCorpusNoGearGainsAMightAndNoUnitLosesOne(): void
    {
        $normalizer = new RiftboundCardNormalizer();
        $gained = [];
        $lost = [];
        $dropped = [];

        foreach ($this->corpus() as $card) {
            $normalized = $normalizer->normalize($card);
            $isUnit = \in_array('unit', array_column($normalized['classification']['cardTypes'], 'id'), true);
            $source = $card['might']['value']['id'] ?? null;

            if (!$isUnit && $normalized['might'] !== null) {
                $gained[] = $card['id'];
            }
            if ($isUnit && $source !== null && $normalized['might'] !== (int) $source) {
                $lost[] = $card['id'];
            }
            if (!$isUnit && $source !== null && (int) $source !== $normalized['mightBonus']) {
                $dropped[] = $card['id'];
            }
        }

        self::assertSame([], $gained, 'Des cartes qui ne sont pas des unités ont une Might.');
        self::assertSame([], $lost, 'Des unités ont perdu leur Might imprimée.');
        self::assertSame([], $dropped, 'Un nombre écarté de `might` qui n’est pas le Might Bonus de la carte.');
    }

    /**
     * @return array<string, mixed>
     */
    private function card(string $type, ?int $might = null, ?int $mightBonus = null): array
    {
        $value = static fn (?int $n): ?array => $n === null ? null : ['value' => ['id' => $n, 'label' => (string) $n]];

        return [
            'id' => 'rad-100-167',
            'name' => 'Probe',
            'cardType' => ['type' => [['id' => $type, 'label' => ucfirst($type)]], 'superType' => []],
            'might' => $value($might),
            'mightBonus' => $value($mightBonus),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function corpus(): array
    {
        $path = \dirname(__DIR__, 4) . '/src/Plugin/Riftbound/Resources/Cards/cards.json';
        $data = json_decode((string) file_get_contents($path), true, flags: \JSON_THROW_ON_ERROR);
        $normalizer = new RiftboundCardNormalizer();

        return array_values(array_filter(
            $data['cards'] ?? [],
            static fn (mixed $card): bool => $normalizer->isCorpusCard($card),
        ));
    }
}
