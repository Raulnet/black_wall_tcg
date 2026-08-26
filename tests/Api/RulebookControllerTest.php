<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Repository\GameRepository;
use App\Repository\GameRuleRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Le contrat de `GET /api/rules/{gameSlug}` — **quelle révision cette base sert** (task-46).
 *
 * Toutes les autres routes du règlement répondent à une question *dans* un document et tiennent
 * pour acquis qu'on sait lequel. C'était vrai tant qu'un règlement était chargé une fois ; un Set
 * arrive avec un nouveau PDF, l'import écrase `game_rules` sur place, et rien nulle part ne
 * disait ce qui avait été chargé.
 *
 * **Ces tests ont besoin de la base de test** (`make db-test`, qui importe le règlement de
 * Riftbound depuis la task-19). Comme `CardCatalogControllerTest`, chaque test **saute** plutôt
 * qu'échouer quand elle est vide : un clone frais n'a ni jeu ni règles, et un échec y dirait « le
 * code est cassé » là où il dit « la base est vide ».
 */
final class RulebookControllerTest extends WebTestCase
{
    public function test_it_names_the_rulebook_revision_the_database_serves(): void
    {
        $client = $this->clientWithRules();

        $client->request('GET', '/api/rules/riftbound');
        $body = $this->successBody($client);

        self::assertSame('riftbound', $body['data']['game']);
        self::assertGreaterThan(0, $body['data']['rules']);

        // La date que le document déclare, RECOPIÉE et jamais reformatée — voir
        // `RulebookParseResult::$version` pour pourquoi les trois documents chargés en écrivent
        // trois formats différents et pourquoi aucun n'est converti.
        self::assertSame('2026-07-16', $body['data']['rulesVersion']);
    }

    /**
     * La clef est TOUJOURS présente, `null` compris.
     *
     * « Ce document ne déclare pas de révision » est une réponse ; une clef absente se lirait
     * « pas ta question », ce qui est faux d'une route dont c'est le seul sujet.
     */
    public function test_the_revision_key_is_always_served(): void
    {
        $client = $this->clientWithRules();

        $client->request('GET', '/api/rules/riftbound');

        self::assertArrayHasKey('rulesVersion', $this->successBody($client)['data']);
    }

    public function test_an_unknown_game_is_refused_by_its_slug(): void
    {
        $client = static::createClient();

        $client->request('GET', '/api/rules/no_such_game');

        self::assertSame(404, $client->getResponse()->getStatusCode());
        self::assertSame('UNKNOWN_GAME', $this->body($client)['error']['code']);
    }

    /**
     * La route ne masque PAS `/{gameSlug}/{index}`, et c'est ce qu'un ajout de route doit
     * toujours vérifier : les deux vivent sous le même préfixe et se distinguent par le nombre de
     * segments. Une règle nommée continue de rendre son texte.
     */
    public function test_it_does_not_shadow_the_route_that_serves_one_rule(): void
    {
        $client = $this->clientWithRules();

        $client->request('GET', '/api/rules/riftbound/103.2.b');
        $body = $this->successBody($client);

        self::assertSame('103.2.b', $body['data']['index']);
        self::assertNotNull($body['data']['text']);
    }

    /**
     * @return array<string, mixed>
     */
    private function successBody(KernelBrowser $client): array
    {
        self::assertSame(200, $client->getResponse()->getStatusCode());
        $body = $this->body($client);
        self::assertTrue($body['success']);

        return $body;
    }

    /**
     * @return array<string, mixed>
     */
    private function body(KernelBrowser $client): array
    {
        $decoded = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertIsArray($decoded);

        return $decoded;
    }

    private function clientWithRules(): KernelBrowser
    {
        $client = static::createClient();
        $container = static::getContainer();

        // `get()` rend un `object` : les deux assertions sont ce qui le nomme, pour PHPStan comme
        // pour le lecteur. Un `@var` aurait affirmé la même chose sans que rien ne la vérifie.
        $games = $container->get(GameRepository::class);
        $rules = $container->get(GameRuleRepository::class);
        self::assertInstanceOf(GameRepository::class, $games);
        self::assertInstanceOf(GameRuleRepository::class, $rules);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null || $rules->countRules($game) === 0) {
            self::markTestSkipped('The Riftbound rulebook is not loaded — run `make db-test`.');
        }

        return $client;
    }
}
