<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Query\DeckListFilter;
use App\Repository\GameRepository;
use App\Repository\GameRuleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * La console vue du navigateur (`getdesign.md` §8.4).
 *
 * Ce qui est éprouvé ici n'est pas la mise en page mais **les deux règles que §8.4 pose et
 * qu'un écran d'état perd en premier** : chaque chiffre mène à sa source, et un état qui se
 * dégrade se voit sans le chercher. Les deux se cassent en silence — un lien qui manque ne
 * lève rien, un compteur qui compte la mauvaise chose non plus.
 *
 * Voir `CardCatalogControllerTest` pour la base de test et `make db-test`.
 */
final class HomeConsoleTest extends WebTestCase
{
    private ?int $deckId = null;

    protected function tearDown(): void
    {
        if ($this->deckId !== null && static::$kernel !== null) {
            $this->entityManager()
                ->createQuery('DELETE FROM App\Core\Deck\Entity\Deck d WHERE d.id = :deck')
                ->setParameter('deck', $this->deckId)->execute();
        }

        $this->deckId = null;

        parent::tearDown();
    }

    /**
     * Le règlement était la donnée la plus volumineuse du projet et la seule dont la console
     * ne disait rien — trois documents chargés, aucune trace sur l'écran qui prétend dire où
     * l'on en est.
     */
    public function test_the_rulebooks_are_counted_and_lead_to_the_reader(): void
    {
        $client = static::createClient();
        $rulesRepository = static::getContainer()->get(GameRuleRepository::class);
        self::assertInstanceOf(GameRuleRepository::class, $rulesRepository);
        $expected = array_sum($rulesRepository->countGroupedByGame());

        if ($expected === 0) {
            self::markTestSkipped('No rulebook in the database — run `make db-test` first (it imports one).');
        }

        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        $rules = $crawler->filter('.rb-metricbar__item')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Rules'),
        );

        self::assertCount(1, $rules, 'Un compteur de règles, et un seul.');
        self::assertStringContainsString((string) $expected, $rules->text());
        self::assertSame('/rules', $rules->attr('href'), 'Un chiffre qui ne mène nulle part finit ignoré.');
    }

    /**
     * **Le cas qui a motivé tout le lot.** Un deck sans analyse doit se voir depuis l'accueil
     * et son compteur doit mener à ce deck-là — pas à la liste entière, qu'il faudrait ensuite
     * trier soi-même pour retrouver ce que le chiffre désignait.
     */
    public function test_a_deck_without_analysis_is_counted_and_reachable_in_one_click(): void
    {
        $client = static::createClient();
        $this->createDeck();

        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        $metric = $crawler->filter('.rb-metricbar__item')->reduce(
            static fn ($node): bool => str_contains($node->text(), 'Analyses up to date'),
        );

        self::assertCount(1, $metric);
        $href = (string) $metric->attr('href');
        self::assertStringContainsString('analysis=' . DeckListFilter::ANALYSIS_OUTDATED, $href);

        // Et le lien tient sa promesse : la liste qu'il ouvre contient le deck non analysé.
        $list = $client->request('GET', $href);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('/decks/' . $this->deckId, $list->html());
    }

    /**
     * La ligne de santé ne se contente pas d'exister : elle doit **nommer la commande** qui
     * répare l'état qu'elle signale. Une pastille orange sans suite oblige à retrouver
     * soi-même quoi lancer, et c'est ainsi qu'un indicateur cesse d'être lu (§14.3).
     */
    public function test_the_health_panel_names_the_command_that_fixes_what_it_reports(): void
    {
        $client = static::createClient();
        $this->createDeck();

        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        $panel = $crawler->filter('.rb-frame')->last()->text();

        self::assertStringContainsString('Analyses on algorithm', $panel);
        self::assertStringContainsString('app:deck:analyse', $panel);
        self::assertStringContainsString('Corpus baseline', $panel, 'La ligne de base dérive en silence sans elle.');
    }

    /** Un deck vide suffit : ce qui est mesuré est l'absence d'analyse, pas son contenu. */
    private function createDeck(): void
    {
        $games = static::getContainer()->get(GameRepository::class);
        self::assertInstanceOf(GameRepository::class, $games);

        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        $deck = new Deck();
        $deck->setName('Console test ' . uniqid());
        $deck->setGame($game);

        $entityManager = $this->entityManager();
        $entityManager->persist($deck);
        $entityManager->flush();

        $this->deckId = $deck->getId();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }
}
