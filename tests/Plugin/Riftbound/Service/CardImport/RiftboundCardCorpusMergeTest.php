<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\CardImport;

use App\Plugin\Riftbound\Service\CardImport\RiftboundCardCorpusMerge;
use PHPUnit\Framework\TestCase;

final class RiftboundCardCorpusMergeTest extends TestCase
{
    public function testANewCardIsAppendedAndTrackedCardsKeepTheirPlace(): void
    {
        $tracked = [$this->card('unl-131-219', 'Abandon', 'UNL'), $this->card('ogn-001-298', 'Zed', 'OGN')];
        $gallery = [
            $this->card('rad-002-167', 'Ahri', 'RAD'),
            $this->card('ogn-001-298', 'Zed', 'OGN'),
            $this->card('rad-001-167', 'Agony\'s Embrace', 'RAD'),
            $this->card('unl-131-219', 'Abandon', 'UNL'),
        ];

        $result = (new RiftboundCardCorpusMerge())->merge($tracked, $gallery);

        self::assertSame(
            ['unl-131-219', 'ogn-001-298', 'rad-002-167', 'rad-001-167'],
            array_column($result->cards, 'id'),
        );
        self::assertSame(['RAD' => 2], $result->addedBySet());
        self::assertSame([], $result->changed);
        self::assertSame([], $result->missing);
        self::assertTrue($result->writesSomething());
    }

    public function testATrackedCardTheGalleryChangedIsReportedAndNotRewritten(): void
    {
        $tracked = [$this->card('ogn-066-298', 'Ahri, Alluring', 'OGN')];
        $gallery = [$this->card('ogn-066-298', 'Ahri', 'OGN') + ['subtitle' => 'Alluring']];

        $result = (new RiftboundCardCorpusMerge())->merge($tracked, $gallery);

        self::assertSame($tracked, $result->cards);
        self::assertSame(['ogn-066-298' => ['name', 'subtitle']], $result->changed);
        self::assertSame(['name' => 1, 'subtitle' => 1], $result->changedByField());
        self::assertFalse($result->existingUpdated);
        self::assertFalse($result->writesSomething());
    }

    public function testUpdateExistingRewritesTheTrackedCardInPlace(): void
    {
        $tracked = [$this->card('ogn-066-298', 'Ahri, Alluring', 'OGN'), $this->card('ogn-001-298', 'Zed', 'OGN')];
        $changed = $this->card('ogn-066-298', 'Ahri', 'OGN') + ['subtitle' => 'Alluring'];

        $result = (new RiftboundCardCorpusMerge())->merge($tracked, [$changed], true);

        self::assertSame([$changed, $tracked[1]], $result->cards);
        self::assertTrue($result->existingUpdated);
        self::assertTrue($result->writesSomething());
    }

    public function testALocalizedLabelIsNotAChange(): void
    {
        $tracked = [$this->card('unl-131-219', 'Abandon', 'UNL', 'Set de cartes', 'Unleashed')];
        $gallery = [$this->card('unl-131-219', 'Abandon', 'UNL', 'Card Set', 'Déchaînement')];

        self::assertSame([], (new RiftboundCardCorpusMerge())->merge($tracked, $gallery)->changed);
    }

    public function testAnAddedCardTakesTheLabelsTheCorpusAlreadyUses(): void
    {
        $tracked = [$this->card('sfd-001-221', 'Tracked', 'SFD', 'Set de cartes', 'Spiritforged') + [
            'domain' => ['label' => 'Domaine', 'values' => [['id' => 'colorless', 'label' => 'Neutral']]],
        ]];
        $gallery = [
            $this->card('sfd-245-221', 'New', 'SFD', 'Set de cartes', 'Armes spirituelles') + [
                'domain' => ['label' => 'Domaine', 'values' => [
                    ['id' => 'colorless', 'label' => 'Sans couleur'],
                    ['id' => 'radiant', 'label' => 'Radieux'],
                ]],
            ],
            $this->card('rad-001-167', 'Newer', 'RAD', 'Set de cartes', 'Radiance'),
        ];

        $added = (new RiftboundCardCorpusMerge())->merge($tracked, $gallery)->added;

        self::assertSame('Spiritforged', $added[0]['set']['value']['label']);
        self::assertSame('Neutral', $added[0]['domain']['values'][0]['label']);
        // Une valeur que le corpus ne connaît pas garde le libellé de la source.
        self::assertSame('Radieux', $added[0]['domain']['values'][1]['label']);
        self::assertSame('Radiance', $added[1]['set']['value']['label']);
    }

    public function testACardTheGalleryDroppedIsReportedAndKept(): void
    {
        $tracked = [$this->card('ogn-245-298', 'Gone', 'OGN'), $this->card('ogn-001-298', 'Zed', 'OGN')];

        $result = (new RiftboundCardCorpusMerge())->merge($tracked, [$this->card('ogn-001-298', 'Zed', 'OGN')], true);

        self::assertSame($tracked, $result->cards);
        self::assertSame(['ogn-245-298'], $result->missing);
    }

    public function testATrackedDuplicateIsLeftAsItIs(): void
    {
        $card = $this->card('sfd-193-221', 'Grandmaster at Arms', 'SFD');

        $result = (new RiftboundCardCorpusMerge())->merge([$card, $card], [$card]);

        self::assertSame([$card, $card], $result->cards);
        self::assertSame([], $result->added);
    }

    public function testACardWithoutAnIdIsRefused(): void
    {
        $this->expectException(\RuntimeException::class);

        (new RiftboundCardCorpusMerge())->merge([], [['name' => 'Nameless']]);
    }

    /**
     * @return array<string, mixed>
     */
    private function card(string $id, string $name, string $set, string $label = 'Set de cartes', ?string $setLabel = null): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'set' => ['label' => $label, 'value' => ['id' => $set, 'label' => $setLabel ?? $set]],
        ];
    }
}
