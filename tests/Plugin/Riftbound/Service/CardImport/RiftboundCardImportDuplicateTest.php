<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\CardImport;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Un id que la source liste deux fois est UNE carte en base** (task-188, T1).
 *
 * `cards.json` porte `sfd-193-221` (Grandmaster at Arms) deux fois, à l'octet près. Le normaliseur
 * le réduisait déjà ; l'import créait deux lignes — 289 lignes SFD pour 288 cartes. Le compte tient
 * la base entière contre le corpus normalisé : une ligne par id, ni plus ni moins.
 */
final class RiftboundCardImportDuplicateTest extends KernelTestCase
{
    public function testTheDuplicatedSourceIdIsImportedOnce(): void
    {
        self::assertSame(1, $this->rows("c.originId = 'sfd-193-221'"));
    }

    public function testTheBaseHoldsOneRowPerNormalizedId(): void
    {
        $path = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';
        $normalized = json_decode((string) file_get_contents($path), true, flags: \JSON_THROW_ON_ERROR);

        self::assertSame(\count(array_unique(array_column($normalized, 'id'))), $this->rows('1 = 1'));
    }

    private function rows(string $where): int
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return (int) $entityManager->createQuery(
            'SELECT COUNT(c.id) FROM ' . CardRiftbound::class . ' c WHERE ' . $where,
        )->getSingleScalarResult();
    }
}
