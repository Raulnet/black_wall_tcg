<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Le contrat de `GET /api/{gameSlug}/cards`, vu du client.
 *
 * **Ces tests ont besoin de la base de test**, `black_wall_tcg_test`, que Doctrine dérive du
 * suffixe `_test` en environnement de test. Elle n'existe pas sur un clone frais : c'est
 * `make db-test` qui la reconstruit — schéma par les migrations, comptes locaux par les
 * fixtures, puis le corpus de cartes (~2 s, les images étant déjà sur disque).
 *
 * Le conteneur exportant `APP_ENV=dev`, le `force="true"` de `phpunit.dist.xml` ne suffit
 * pas : la commande doit passer `APP_ENV=test`, ce que fait `make test`. Lancer `php
 * bin/phpunit` à la main depuis le conteneur donne sinon une `LogicException` sur
 * `framework.test`, qui ne dit pas du tout ce qui manque.
 *
 * Chaque test **saute explicitement** plutôt qu'échouer quand le corpus n'est pas chargé,
 * comme `CardAstSchemaContractTest` le fait pour les artefacts : un clone frais n'a ni
 * cartes ni jeu, et un échec y dirait « le code est cassé » alors qu'il dit « la base est
 * vide ». Une exécution verte sur un clone frais ne prouve donc pas que ces garde-fous ont
 * tourné.
 */
final class CardCatalogControllerTest extends WebTestCase
{
    public function test_it_returns_the_first_page_under_the_project_envelope(): void
    {
        $client = $this->clientWithCorpus();

        $client->request('GET', '/api/riftbound/cards?per=30');
        $body = $this->successBody($client);

        self::assertSame(1, $body['data']['page']);
        self::assertSame(30, $body['data']['perPage']);
        self::assertCount(30, $body['data']['items']);
        self::assertSame('riftbound', $body['meta']['game']);

        // `filtered` et `total` sont deux chiffres distincts : sans le second, un compteur
        // seul ne dit pas si la liste est filtrée.
        self::assertSame($body['data']['total'], $body['data']['filtered']);
        self::assertGreaterThan(0, $body['data']['total']);
    }

    public function test_a_card_carries_everything_the_catalogue_prints(): void
    {
        $client = $this->clientWithCorpus();

        $client->request('GET', '/api/riftbound/cards?per=1');
        $card = $this->successBody($client)['data']['items'][0];

        foreach (['id', 'cardId', 'name', 'cost', 'banned', 'domains', 'types', 'image'] as $key) {
            self::assertArrayHasKey($key, $card, sprintf('The catalogue must send "%s".', $key));
        }

        self::assertIsInt($card['cost']);
        self::assertArrayHasKey('thumb', $card['image']);
        self::assertArrayHasKey('full', $card['image']);
    }

    /**
     * Le filtre de domaine est un OU dans le critère : « Fury ou Order » est ce que deux
     * boutons enfoncés veulent dire, et c'est ce qu'un `select` ne sait pas exprimer.
     */
    public function test_several_domains_are_or_ed_together(): void
    {
        $client = $this->clientWithCorpus();

        $client->request('GET', '/api/riftbound/cards?per=1&domain[]=6');
        $fury = $this->successBody($client)['data']['filtered'];

        $client->request('GET', '/api/riftbound/cards?per=1&domain[]=6&domain[]=7');
        $both = $this->successBody($client)['data']['filtered'];

        self::assertGreaterThan(0, $fury);
        self::assertGreaterThanOrEqual($fury, $both, 'Adding a domain can only widen an OR.');
    }

    /** Le dernier bouton de coût est un plafond : il sélectionne « 6 ou plus ». */
    public function test_the_top_cost_button_is_a_ceiling(): void
    {
        $client = $this->clientWithCorpus();

        $client->request('GET', '/api/riftbound/cards?per=60&cost[]=6&sort=cost');
        $items = $this->successBody($client)['data']['items'];

        self::assertNotEmpty($items);
        foreach ($items as $card) {
            self::assertGreaterThanOrEqual(6, $card['cost']);
        }
    }

    /** Une url bricolée à la main retombe sur les défauts, elle ne provoque jamais de 500. */
    public function test_a_hand_edited_url_is_sanitized_rather_than_fatal(): void
    {
        $client = $this->clientWithCorpus();

        $client->request('GET', '/api/riftbound/cards?sort=drop+table&per=7&page=-3&domain[]=abc');
        $body = $this->successBody($client);

        self::assertSame(1, $body['data']['page']);
        self::assertSame(60, $body['data']['perPage']);
        // Les critères renvoyés sont ceux que le serveur a validés, pas ceux qu'on a reçus.
        self::assertSame([], $body['meta']['filter']);
    }

    /**
     * Une page hors bornes est un signet périmé, pas un résultat vide : elle est ramenée à
     * la dernière page réelle, sans quoi l'écran afficherait une liste vide inexplicable.
     */
    public function test_an_out_of_range_page_is_clamped_to_the_last_one(): void
    {
        $client = $this->clientWithCorpus();

        $client->request('GET', '/api/riftbound/cards?per=30&page=9999');
        $body = $this->successBody($client);

        self::assertSame($body['data']['pageCount'], $body['data']['page']);
        self::assertNotEmpty($body['data']['items']);
    }

    public function test_a_game_without_a_catalogue_is_a_structured_404(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/magic/cards');

        self::assertSame(404, $client->getResponse()->getStatusCode());
        $body = json_decode((string) $client->getResponse()->getContent(), true);

        self::assertFalse($body['success']);
        self::assertSame('UNSUPPORTED_GAME', $body['error']['code']);
    }

    /**
     * **Le filtre par mécanique** (task-234) : l'index répond par des identifiants de carte, la requête garde ces
     * lignes, et `meta.filter` rend les critères validés — « remet en main une unité amie, en coût additionnel »
     * rend `Ekko, Ingenious`, que le relevé fait à la main avait perdu.
     */
    public function test_a_mechanic_narrows_the_catalogue_to_what_the_index_answers(): void
    {
        $client = $this->clientWithIndex();

        $client->request('GET', '/api/riftbound/cards?per=120&mechanic=return&as=cost&whose=friendly&to=hand');
        $body = $this->successBody($client);
        $cardIds = array_column($body['data']['items'], 'cardId');

        self::assertContains('rad-061-167', $cardIds);
        self::assertSame(\count($cardIds), $body['data']['filtered']);
        self::assertSame(
            ['mechanic' => 'return', 'as' => 'cost', 'whose' => 'friendly', 'to' => 'hand', 'per' => 120],
            $body['meta']['filter'],
        );
    }

    /** Une combinaison que la liste blanche accepte et qu'aucune carte ne porte rend ZÉRO carte, jamais tout. */
    public function test_a_mechanic_no_card_carries_is_zero_cards_and_never_every_card(): void
    {
        $client = $this->clientWithIndex();

        $client->request('GET', '/api/riftbound/cards?mechanic=draw&from=banishment');
        $body = $this->successBody($client);

        self::assertSame(0, $body['data']['filtered']);
        self::assertSame(['mechanic' => 'draw', 'from' => 'banishment'], $body['meta']['filter']);
    }

    /** Un verbe qu'aucune carte ne porte n'est pas un critère : il est retiré, comme un tri inconnu. */
    public function test_an_unknown_mechanic_is_dropped_from_the_criteria(): void
    {
        $client = $this->clientWithIndex();

        $client->request('GET', '/api/riftbound/cards?mechanic=teleport');
        $body = $this->successBody($client);

        self::assertSame([], $body['meta']['filter']);
        self::assertSame($body['data']['total'], $body['data']['filtered']);
    }

    private function clientWithIndex(): KernelBrowser
    {
        $client = $this->clientWithCorpus();
        $index = static::getContainer()->get(InteractionIndex::class);
        self::assertInstanceOf(InteractionIndex::class, $index);

        if ($index->mechanicValues()['verb'] === []) {
            self::markTestSkipped('No interaction index 1.2 — run `riftbound:index:build` first.');
        }

        return $client;
    }

    private function clientWithCorpus(): KernelBrowser
    {
        $client = static::createClient();
        $games = static::getContainer()->get(GameRepository::class);

        if ($games->findOneBy(['slug' => 'riftbound']) === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db` first.');
        }

        return $client;
    }

    /**
     * @return array<string, mixed>
     */
    private function successBody(KernelBrowser $client): array
    {
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');

        $body = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertTrue($body['success']);

        return $body;
    }
}
