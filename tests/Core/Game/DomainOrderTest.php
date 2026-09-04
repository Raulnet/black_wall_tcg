<?php

declare(strict_types=1);

namespace App\Tests\Core\Game;

use App\Repository\DomainRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * L'ordre dans lequel un écran liste les domaines est celui que le JEU énumère, jamais
 * l'alphabet (task-67).
 *
 * `DomainRepository::findAllOrdered()` trie sur `domain.position`, un entier que l'importeur du
 * plugin écrit depuis sa liste fermée — le Core ne nomme donc aucun domaine, ce qui est le point
 * du ⚖️ n°2. Ce que ce test constate est le résultat de bout en bout : l'ordre **rendu** par la
 * base que `make db-test` a construite.
 *
 * Il est ici et pas dans le plugin parce que c'est le CORE qui trie. La liste fermée, elle, a son
 * propre test à côté de l'importeur qui l'écrit.
 *
 * Comme les autres tests adossés au corpus, il **saute** plutôt qu'échouer sur une base vide.
 */
final class DomainOrderTest extends KernelTestCase
{
    /**
     * Les six de la 164.1 dans l'ordre du règlement, puis `colorless`.
     *
     * `Sans couleur` ferme la liste **parce que sa position est `null`**, pas parce que son nom
     * commence par un S : le règlement l'appelle « *no domain* » (163.1.a) et la 164.1 ne
     * l'énumère nulle part, donc il n'a pas de rang — et DQL ne connaissant pas `NULLS LAST`,
     * un `ORDER BY position` naïf l'aurait mis **en tête** sur PostgreSQL.
     */
    public function testTheSixDomainsComeOutInTheOrderTheRulebookEnumeratesAndTheRanklessOneLast(): void
    {
        $domains = $this->domains()->findAllOrdered();

        if ($domains === []) {
            self::markTestSkipped('Aucun domaine en base — lancer `make db-test`.');
        }

        self::assertSame(
            ['fury', 'calm', 'mind', 'body', 'chaos', 'order', 'colorless'],
            array_map(static fn ($domain): ?string => $domain->getOriginId(), $domains),
        );
    }

    /**
     * Les rangs eux-mêmes, et le `null` qui est une réponse.
     *
     * Sans cette seconde assertion, un ordre juste obtenu par accident — six positions nulles et
     * un tri de repli sur le nom — passerait la première : `body` viendrait en tête, pas `fury`,
     * mais un jour où l'alphabet coïnciderait, personne ne le verrait.
     */
    public function testTheRankIsWrittenAndAbsentExactlyWhereTheRulebookIsSilent(): void
    {
        $ranks = [];
        foreach ($this->domains()->findAllOrdered() as $domain) {
            $ranks[(string) $domain->getOriginId()] = $domain->getPosition();
        }

        if ($ranks === []) {
            self::markTestSkipped('Aucun domaine en base — lancer `make db-test`.');
        }

        self::assertSame(
            ['fury' => 1, 'calm' => 2, 'mind' => 3, 'body' => 4, 'chaos' => 5, 'order' => 6, 'colorless' => null],
            $ranks,
        );
    }

    private function domains(): DomainRepository
    {
        self::bootKernel();
        $domains = static::getContainer()->get(DomainRepository::class);
        \assert($domains instanceof DomainRepository);

        return $domains;
    }
}
