<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\DomainRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * La page `/cards` vue du navigateur, pour la seule chose qu'aucune autre couche ne garde : le
 * **câblage** du filtre de domaine (task-66, `getdesign.md` §10.2).
 *
 * `CardListFilterTest` éprouve la lecture de la query string, `CardListDomainUnionTest` ce que
 * la requête rend, `card-filters.test.js` la bascule d'un badge. Ce qui reste est que le gabarit
 * rende réellement les nœuds sur lesquels les trois autres comptent — un badge par domaine avec
 * son `aria-pressed`, une entrée cachée par domaine pressé, une puce par domaine — et que les
 * deux formes d'URL y arrivent au même endroit.
 *
 * Comme `CardCatalogControllerTest`, ces tests **sautent** plutôt qu'échouer quand le corpus
 * n'est pas chargé. Voir `make db-test`.
 */
final class CardListPageTest extends WebTestCase
{
    /**
     * Six badges, six symboles moins celui que le règlement n'a pas : `colorless` est « *no
     * domain* » (163.1.a), donc il n'a **ni couleur ni symbole** et porte son libellé seul —
     * exactement la règle de `card/_domains.html.twig`, qu'un second gabarit ne doit pas
     * contredire.
     */
    public function test_every_domain_is_a_toggle_badge_and_only_the_symbolised_ones_carry_a_symbol(): void
    {
        $client = $this->clientWithCorpus();

        $crawler = $client->request('GET', '/cards');
        self::assertResponseIsSuccessful();

        $badges = $crawler->filter('.rb-domain-filter button.rb-domain');
        self::assertSame($this->domainCount(), $badges->count());

        // Aucun pressé sur une liste sans critère, et aucune entrée à envoyer.
        self::assertCount(0, $crawler->filter('.rb-domain-filter button[aria-pressed="true"]'));
        self::assertCount(0, $crawler->filter('.rb-domain-filter input[name="domain[]"]'));

        $colorless = $crawler->filter('button[data-domain-id="' . $this->domainId('colorless') . '"]');
        self::assertCount(0, $colorless->filter('svg'), 'colorless n’a pas de symbole (163.1.a).');
        self::assertCount(1, $crawler->filter('button.rb-domain--fury svg use'));
    }

    /**
     * Deux domaines cochés : deux badges pressés, deux entrées cachées, deux puces. Les trois
     * doivent bouger ensemble — un badge allumé sans son entrée n'enverrait rien, une entrée
     * sans puce filtrerait sans le dire (§10.2, « une liste vide sans indication »).
     */
    public function test_two_checked_domains_press_two_badges_and_submit_two_hidden_inputs(): void
    {
        $client = $this->clientWithCorpus();
        [$fury, $mind] = [$this->domainId('fury'), $this->domainId('mind')];

        $crawler = $client->request('GET', sprintf('/cards?domain[]=%d&domain[]=%d', $fury, $mind));
        self::assertResponseIsSuccessful();

        self::assertCount(2, $crawler->filter('.rb-domain-filter button[aria-pressed="true"]'));
        self::assertCount(2, $crawler->filter('.rb-domain-filter input[name="domain[]"]'));
        self::assertSame(
            'true',
            $crawler->filter('button[data-domain-id="' . $fury . '"]')->attr('aria-pressed'),
        );

        $chips = $crawler->filter('.rb-filter-chip');
        self::assertCount(2, $chips);
        self::assertStringContainsString('Domain', $chips->eq(0)->text());

        // Le compteur d'en-tête dit que la liste est filtrée : « N of TOTAL ».
        self::assertCount(1, $crawler->filter('.rb-pagehead__count .rb-unit'));
    }

    /**
     * **L'ancienne forme reste valide**, et c'est ce qui protège les signets et les liens qu'une
     * fiche de jeu écrit (`/cards?game=1&domain=4`) : un scalaire donne exactement ce que le
     * tableau à un élément donne.
     */
    public function test_the_scalar_form_of_the_parameter_renders_the_same_page(): void
    {
        $client = $this->clientWithCorpus();
        $fury = $this->domainId('fury');

        $scalar = $client->request('GET', '/cards?domain=' . $fury);
        self::assertResponseIsSuccessful();
        $scalarCount = $scalar->filter('.rb-pagehead__count')->text();

        $array = $client->request('GET', '/cards?domain[]=' . $fury);
        self::assertResponseIsSuccessful();

        self::assertSame($scalarCount, $array->filter('.rb-pagehead__count')->text());
        self::assertCount(1, $array->filter('.rb-domain-filter button[aria-pressed="true"]'));
        self::assertCount(1, $array->filter('.rb-filter-chip'));
    }

    /**
     * La croix d'une puce de domaine ne retire QUE ce domaine — c'est la contrepartie de l'union
     * dans le gabarit, et le seul endroit où un lecteur la constate.
     */
    public function test_a_domain_chip_removes_only_its_own_domain(): void
    {
        $client = $this->clientWithCorpus();
        [$fury, $mind] = [$this->domainId('fury'), $this->domainId('mind')];

        $crawler = $client->request('GET', sprintf('/cards?domain[]=%d&domain[]=%d', $fury, $mind));
        $link = (string) $crawler->filter('.rb-filter-chip__x')->eq(0)->attr('href');

        $remaining = $client->request('GET', $link);
        self::assertResponseIsSuccessful();
        self::assertCount(1, $remaining->filter('.rb-domain-filter button[aria-pressed="true"]'));
        self::assertCount(1, $remaining->filter('.rb-filter-chip'));
    }

    /**
     * La pagination rejoue `filter.toQuery()`, donc un tableau doit y survivre : sans ça les
     * domaines cochés disparaîtraient à la page 2 — le défaut exact que
     * `CardListFilterTest::test_the_criteria_round_trip…` garde une couche plus bas, constaté
     * ici sur une URL réellement rendue.
     */
    public function test_walking_to_the_next_page_keeps_the_checked_domains(): void
    {
        $client = $this->clientWithCorpus();
        [$fury, $mind] = [$this->domainId('fury'), $this->domainId('mind')];

        $crawler = $client->request('GET', sprintf('/cards?domain[]=%d&domain[]=%d', $fury, $mind));
        $next = $crawler->filter('.pagination a[rel="next"]');

        if ($next->count() === 0) {
            self::markTestSkipped('Une seule page sur ce filtre : rien à parcourir.');
        }

        $second = $client->request('GET', (string) $next->attr('href'));
        self::assertResponseIsSuccessful();
        self::assertCount(2, $second->filter('.rb-domain-filter button[aria-pressed="true"]'));
    }

    private function clientWithCorpus(): KernelBrowser
    {
        $client = static::createClient();

        if ($this->domains()->count([]) === 0) {
            self::markTestSkipped('Aucun domaine en base — lancer `make db-test`.');
        }

        return $client;
    }

    private function domainCount(): int
    {
        return $this->domains()->count([]);
    }

    private function domainId(string $originId): int
    {
        $domain = $this->domains()->findOneBy(['originId' => $originId]);

        if ($domain === null) {
            self::markTestSkipped(sprintf('Aucun domaine « %s » en base.', $originId));
        }

        return (int) $domain->getId();
    }

    private function domains(): DomainRepository
    {
        $domains = static::getContainer()->get(DomainRepository::class);
        \assert($domains instanceof DomainRepository);

        return $domains;
    }
}
