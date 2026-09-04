<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\CardImport;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Service\CardImport\RiftboundCardImporter;
use App\Repository\DomainRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `domain.position` est une donnée **DÉRIVÉE**, réécrite à chaque import — l'inverse exact de
 * `cards.banned`, que la donnée source ne porte pas et qu'aucun importeur ne doit toucher
 * (`.agent/database.md`). C'est ce qui rend l'ordre de la 164.1 vrai après n'importe quel
 * `make db`, sans qu'on ait à se souvenir de le reposer.
 *
 * Le test le prouve dans le sens qui compte : il **abîme** un rang en base, rejoue l'import, et
 * constate que le rang est revenu. Un `setPosition()` posé seulement à la création — le défaut
 * facile, puisque `resolveDomain()` réutilise une entité existante quand elle est déjà là —
 * laisserait la valeur abîmée et rougirait ici.
 *
 * Il rejoue l'import sur **deux cartes** et non sur le corpus : c'est le vocabulaire qu'on
 * mesure, pas les 1 181 cartes, et l'importeur amorce ses domaines depuis la base de toute façon.
 * Les images ne sont pas téléchargées (`downloadImages: false`) — un test ne sort pas sur le
 * réseau.
 */
final class RiftboundDomainPositionTest extends KernelTestCase
{
    public function testAReimportRewritesTheRankAndLeavesTheUnlistedDomainWithout(): void
    {
        self::bootKernel();
        $entityManager = $this->service(EntityManagerInterface::class);
        $domains = $this->service(DomainRepository::class);

        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => 'riftbound']);
        if ($game === null || $domains->findOneBy(['originId' => 'fury']) === null) {
            self::markTestSkipped('Corpus Riftbound absent — lancer `make db-test`.');
        }

        // On abîme le rang de `fury` : c'est l'état qu'un import doit corriger de lui-même.
        $fury = $domains->findOneBy(['originId' => 'fury']);
        \assert($fury !== null);
        $fury->setPosition(99);
        $entityManager->flush();

        $cardSets = [];
        foreach ($entityManager->getRepository(CardSet::class)->findBy(['game' => $game]) as $cardSet) {
            $cardSets[(string) $cardSet->getOriginId()] = $cardSet;
        }

        $importer = $this->service(RiftboundCardImporter::class);
        $importer->import($this->twoRawCards(), $game, $cardSets, downloadImages: false);
        $entityManager->flush();
        $entityManager->clear();

        $ranks = [];
        foreach ($this->service(DomainRepository::class)->findAllOrdered() as $domain) {
            $ranks[(string) $domain->getOriginId()] = $domain->getPosition();
        }

        self::assertArrayHasKey('fury', $ranks);
        self::assertArrayHasKey('colorless', $ranks);

        self::assertSame(1, $ranks['fury'], 'La 164.1 met Fury en tête, et l’import le repose.');

        // `assertArrayHasKey` d'abord, et jamais un `?? défaut` : `??` confond « la clef manque »
        // avec « la valeur est `null` », or c'est exactement ce `null` qu'on affirme ici.
        self::assertNull(
            $ranks['colorless'],
            'La 164.1 n’énumère pas « no domain » (163.1.a) : son rang reste absent.',
        );
    }

    /**
     * Deux cartes réelles du corpus, choisies pour ce qu’elles portent comme domaines (`domain.values`
     * dans la donnée brute) : une au moins avec `fury`, une au moins avec `colorless`. Les prendre
     * dans `cards.json` plutôt que de les fabriquer garde le test adossé à ce que l’import lit.
     *
     * @return list<array<string, mixed>>
     */
    private function twoRawCards(): array
    {
        $path = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Cards/cards.json';
        $decoded = json_decode((string) file_get_contents($path), true);
        \assert(\is_array($decoded) && \is_array($decoded['cards'] ?? null));

        $picked = [];
        foreach ($decoded['cards'] as $raw) {
            \assert(\is_array($raw));
            $values = $raw['domain']['values'] ?? null;
            $ids = array_column(\is_array($values) ? $values : [], 'id');

            foreach (['fury', 'colorless'] as $wanted) {
                if (!isset($picked[$wanted]) && \in_array($wanted, $ids, true)) {
                    $picked[$wanted] = $raw;
                }
            }

            if (\count($picked) === 2) {
                break;
            }
        }

        if (\count($picked) !== 2) {
            self::fail('cards.json ne porte pas à la fois une carte `fury` et une carte `colorless`.');
        }

        return array_values($picked);
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    private function service(string $id): object
    {
        $service = static::getContainer()->get($id);
        \assert($service instanceof $id);

        return $service;
    }
}
