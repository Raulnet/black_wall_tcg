<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\DomainRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * La page `/cards` vue du navigateur, pour la seule chose qu'aucune autre couche ne garde : le
 * **câblage** du filtre de domaine — une liste déroulante à cases à cocher depuis la task-67.
 *
 * `CardListFilterTest` éprouve la lecture de la query string et `CardListDomainUnionTest` ce que
 * la requête rend. Ce qui reste est que le gabarit rende réellement les nœuds sur lesquels les
 * deux autres comptent — une case par domaine, cochée quand l'URL le dit, une puce par domaine —
 * et que les deux formes d'URL y arrivent au même endroit.
 *
 * **Il n'y a plus de troisième couche à garder** : `card-filters.js` et son test unitaire sont
 * partis avec les badges-bascules. Une case `name="domain[]"` se soumet toute seule, donc rien
 * ne s'interpose plus entre ce que le gabarit rend et ce que le formulaire envoie.
 *
 * Comme `CardCatalogControllerTest`, ces tests **sautent** plutôt qu'échouer quand le corpus
 * n'est pas chargé. Voir `make db-test`.
 */
final class CardListPageTest extends WebTestCase
{
    /**
     * Une case par domaine, dans l'ordre que le règlement énumère (164.1) — c'est ce que la
     * colonne `domain.position` écrite en T1 sert à rendre vrai sur un écran, et le seul endroit
     * où on le constate sur une page rendue plutôt que sur un tri de repository.
     *
     * Le symbole suit la règle de `card/_domains.html.twig`, qu'un second gabarit ne doit pas
     * contredire : `colorless` est « *no domain* » (163.1.a), donc **ni couleur ni symbole**, et
     * il porte son libellé seul. Il ferme la liste parce qu'il n'a pas de rang.
     */
    public function test_every_domain_is_a_checkbox_in_the_order_the_rulebook_enumerates(): void
    {
        $client = $this->clientWithCorpus();

        $crawler = $client->request('GET', '/cards');
        self::assertResponseIsSuccessful();

        $boxes = $crawler->filter('[data-domain-filter] input[type="checkbox"][name="domain[]"]');
        self::assertSame($this->domainCount(), $boxes->count());
        self::assertCount(0, $crawler->filter('[data-domain-filter] input:checked'));

        $rendered = $crawler->filter('[data-domain-filter] label .rb-domain')->each(
            static fn ($node): string => trim($node->text()),
        );
        self::assertSame(
            ['Fury', 'Calm', 'Mind', 'Body', 'Chaos', 'Order', 'Sans couleur'],
            $rendered,
            '164.1 — l’ordre du règlement, et le domaine sans rang en dernier.',
        );

        // Six symboles sur sept lignes : `colorless` n'en a pas (163.1.a). Le `reduce` remplace
        // un `:has()`, que le sélecteur CSS de Symfony ne sait pas traduire en XPath.
        self::assertCount(6, $crawler->filter('[data-domain-filter] label svg use'));
        $colorless = $crawler->filter('[data-domain-filter] label')->reduce(
            static fn ($node): bool => $node->filter('.rb-domain--colorless')->count() === 1,
        );
        self::assertCount(1, $colorless, 'Le domaine sans couleur a bien sa ligne.');
        self::assertCount(0, $colorless->filter('svg'));
    }

    /**
     * Sans domaine coché, le bouton porte son mot et rien d'autre : pas de symbole, pas de
     * compteur. Un « 0 » ou une rangée vide affirmerait un filtre là où il n'y en a pas.
     */
    public function test_the_toggle_reads_domain_when_nothing_is_checked(): void
    {
        $client = $this->clientWithCorpus();

        $crawler = $client->request('GET', '/cards');
        $toggle = $crawler->filter('#filter-domain');

        self::assertSame('Domain', trim($toggle->text()));
        self::assertCount(0, $toggle->filter('svg'));
    }

    /**
     * Deux domaines cochés : deux cases, deux symboles au bouton, deux puces. Les trois doivent
     * bouger ensemble — une case cochée sans puce filtrerait sans le dire (§10.2, « une liste
     * vide sans indication »), et un bouton muet ne dirait pas que la liste est filtrée une fois
     * la liste déroulante refermée, ce qui est précisément le prix de cette forme.
     */
    public function test_two_checked_domains_check_two_boxes_and_label_the_toggle(): void
    {
        $client = $this->clientWithCorpus();
        [$fury, $mind] = [$this->domainId('fury'), $this->domainId('mind')];

        $crawler = $client->request('GET', sprintf('/cards?domain[]=%d&domain[]=%d', $fury, $mind));
        self::assertResponseIsSuccessful();

        self::assertCount(2, $crawler->filter('[data-domain-filter] input:checked'));
        self::assertCount(
            1,
            $crawler->filter('input[data-domain-id="' . $fury . '"]:checked'),
        );

        // Le bouton porte les symboles des domaines cochés, plus leur compte pour qui lit.
        $toggle = $crawler->filter('#filter-domain');
        self::assertCount(2, $toggle->filter('svg use'));
        self::assertStringContainsString('2 domains', $toggle->text());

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
        self::assertCount(1, $array->filter('[data-domain-filter] input:checked'));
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
        self::assertCount(1, $remaining->filter('[data-domain-filter] input:checked'));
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
        self::assertCount(2, $second->filter('[data-domain-filter] input:checked'));
    }

    /**
     * **Cette page ne charge plus aucun script à elle**, et c'est ce que la tranche a rendu vrai :
     * une case à cocher se soumet seule, là où un badge-bascule demandait un module pour poser
     * l'entrée cachée. Le seul JS de l'écran est le bundle Bootstrap de `base.html.twig`, dont le
     * `dropdown` vient — un `<script src="/js/card-filters.js">` resté là pointerait sur un
     * fichier supprimé, ce qu'un navigateur avale en silence.
     */
    public function test_the_page_loads_no_script_of_its_own(): void
    {
        $client = $this->clientWithCorpus();

        $crawler = $client->request('GET', '/cards');

        self::assertCount(0, $crawler->filter('script[src="/js/card-filters.js"]'));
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
