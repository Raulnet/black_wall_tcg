<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * La vue de la bibliothèque `core-tcg` et la tuile de l'accueil qui y mène.
 *
 * Ce qui casse en silence ici est un lien : la vue ne lit aucune donnée, elle ne fait que montrer
 * deux pages recopiées sous `public/design/core-tcg/`. Le test vérifie donc que la vue les nomme,
 * que les deux fichiers existent bien là où elle les nomme, et que l'accueil mène à la vue.
 */
final class HomeConsoleCoreTcgTest extends WebTestCase
{
    public function test_the_view_frames_the_documentation_and_links_both_pages(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/core-tcg');

        self::assertResponseIsSuccessful();
        self::assertSame(
            '/design/core-tcg/core-tcg-docs.html',
            $crawler->filter('a[data-core-tcg-link="docs"]')->attr('href'),
        );
        self::assertSame(
            '/design/core-tcg/core-tcg-kit.html',
            $crawler->filter('a[data-core-tcg-link="kit"]')->attr('href'),
        );
        self::assertSame('/design/core-tcg/core-tcg-docs.html', $crawler->filter('iframe')->attr('src'));
        self::assertCount(1, $crawler->filter('nav.navbar'));

        $public = dirname(__DIR__, 2) . '/public';
        self::assertFileExists($public . '/design/core-tcg/core-tcg-docs.html');
        self::assertFileExists($public . '/design/core-tcg/core-tcg-kit.html');
    }

    public function test_the_home_page_links_to_the_view(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('a.rb-tile[href="/core-tcg"]'));
    }
}
