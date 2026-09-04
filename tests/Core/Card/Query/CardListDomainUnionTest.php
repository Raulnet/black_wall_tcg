<?php

declare(strict_types=1);

namespace App\Tests\Core\Card\Query;

use App\Core\Card\Entity\Card;
use App\Core\Card\Query\CardListFilter;
use App\Repository\CardRepository;
use App\Repository\DomainRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Ce que plusieurs domaines cochés VEULENT DIRE, mesuré sur le corpus (task-66, ⚖️ n°1).
 *
 * `CardListFilterTest` verrouille la lecture de la query string ; ce qui ne peut pas s'y
 * éprouver est le **résultat** : deux domaines cochés sont une UNION, et une carte
 * bi-domaine qui les satisfait tous les deux ne doit sortir qu'une fois.
 *
 * La déduplication ne vient pas d'un `DISTINCT` écrit à la main mais de la requête
 * d'identifiants de `Paginator` (`fetchJoinCollection: true`), qui en pose un elle-même.
 * C'est justement pourquoi elle a un test : c'est une propriété du **mécanisme de
 * pagination**, pas du filtre, donc rien dans `CardRepository` ne la rappellerait le jour où
 * la pagination changerait — la liste se mettrait à doubler des lignes en silence.
 *
 * Comme `CardCatalogControllerTest`, ces tests **sautent** plutôt qu'échouer quand le corpus
 * n'est pas chargé : un clone frais n'a ni carte ni domaine, et un échec y dirait « le code
 * est cassé » là où il dit « la base est vide ». Voir `make db-test`.
 */
final class CardListDomainUnionTest extends KernelTestCase
{
    /**
     * `ogn-247-298` (« Daughter of the Void ») porte Fury ET Mind : cocher les deux la fait
     * satisfaire le `IN` deux fois, et c'est le seul cas où une ligne pourrait doubler.
     */
    public function test_a_bi_domain_card_matching_both_checked_domains_comes_back_once(): void
    {
        $cards = $this->corpus();

        $page = $cards->search(CardListFilter::fromQuery([
            'origin' => 'ogn-247-298',
            'domain' => [(string) $this->domainId('fury'), (string) $this->domainId('mind')],
        ]));

        self::assertSame(1, $page->total);
        self::assertCount(1, $page->items);
        self::assertSame('ogn-247-298', $this->originIdOf($page->items[0]));
    }

    /**
     * **Union et non intersection** : cocher Fury et Mind rend les cartes qui portent AU
     * MOINS l'un des deux, donc strictement plus que chacun seul.
     *
     * Le `<` de la seconde assertion est ce qui distingue l'union d'une concaténation : la
     * somme des deux comptes surcompte exactement les bi-domaine, dont la carte du test
     * précédent prouve qu'il en existe.
     */
    public function test_two_checked_domains_read_as_or_never_as_and(): void
    {
        $cards = $this->corpus();

        $fury = $cards->search(CardListFilter::fromQuery(['domain' => [(string) $this->domainId('fury')]]))->total;
        $mind = $cards->search(CardListFilter::fromQuery(['domain' => [(string) $this->domainId('mind')]]))->total;
        $both = $cards->search(CardListFilter::fromQuery([
            'domain' => [(string) $this->domainId('fury'), (string) $this->domainId('mind')],
        ]))->total;

        self::assertGreaterThan($fury, $both);
        self::assertGreaterThan($mind, $both);
        self::assertLessThan($fury + $mind, $both);
    }

    /** L'ancienne forme `?domain=6` rend exactement ce que `?domain[]=6` rend. */
    public function test_the_scalar_form_of_the_parameter_still_selects_the_same_cards(): void
    {
        $cards = $this->corpus();
        $fury = (string) $this->domainId('fury');

        self::assertSame(
            $cards->search(CardListFilter::fromQuery(['domain' => $fury]))->total,
            $cards->search(CardListFilter::fromQuery(['domain' => [$fury]]))->total,
        );
    }

    private function corpus(): CardRepository
    {
        self::bootKernel();

        $cards = static::getContainer()->get(CardRepository::class);
        \assert($cards instanceof CardRepository);

        if ($cards->count([]) === 0) {
            self::markTestSkipped('Aucune carte en base — lancer `make db-test`.');
        }

        return $cards;
    }

    private function domainId(string $originId): int
    {
        $domains = static::getContainer()->get(DomainRepository::class);
        \assert($domains instanceof DomainRepository);

        $domain = $domains->findOneBy(['originId' => $originId]);

        if ($domain === null) {
            self::markTestSkipped(sprintf('Aucun domaine « %s » en base.', $originId));
        }

        return (int) $domain->getId();
    }

    private function originIdOf(Card $card): string
    {
        return (string) $card->getOriginId();
    }
}
