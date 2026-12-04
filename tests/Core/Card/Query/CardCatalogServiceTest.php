<?php

declare(strict_types=1);

namespace App\Tests\Core\Card\Query;

use App\Core\Card\Query\CardCatalogFilterInterface;
use App\Core\Card\Query\CardCatalogService;
use App\Core\Card\Query\CardFilterChip;
use App\Core\Card\Query\CardPage;
use App\Core\Contract\CardCatalogInterface;
use App\Core\Game\Entity\Game;
use PHPUnit\Framework\TestCase;

/**
 * **« Ce jeu n'a pas de catalogue propre » et « ce catalogue n'a aucune carte » sont deux réponses
 * opposées** — le contrat de `MechanicsBacklogServiceTest` et de `PlayGameServiceTest`, porté au
 * catalogue de cartes.
 *
 * Aucun jeu n'est nommé ici : le service ne connaît que des fournisseurs taggés, donc le test
 * n'instancie aucun plugin, seulement des fournisseurs factices écrits plus bas.
 */
final class CardCatalogServiceTest extends TestCase
{
    public function test_a_supported_game_gets_its_provider(): void
    {
        $provider = $this->provider('un-jeu', 3);
        $service = new CardCatalogService([$this->provider('un-autre', 1), $provider]);

        self::assertTrue($service->supports($this->game('un-jeu')));
        self::assertSame($provider, $service->catalog($this->game('un-jeu')));
    }

    public function test_a_game_without_provider_stays_on_the_default_path(): void
    {
        $service = new CardCatalogService([$this->provider('un-autre', 1)]);

        self::assertFalse($service->supports($this->game('un-jeu-sans-catalogue')));
        self::assertNull(
            $service->catalog($this->game('un-jeu-sans-catalogue')),
            'Un catalogue vide se lirait « aucune carte » sur un jeu qui n’a pas de catalogue propre.',
        );
        self::assertNull((new CardCatalogService([]))->catalog($this->game('un-jeu')));
    }

    public function test_an_empty_page_is_the_answer_of_a_supported_game(): void
    {
        $game = $this->game('un-catalogue-vide');
        $catalog = (new CardCatalogService([$this->provider('un-catalogue-vide', 0)]))->catalog($game);

        self::assertNotNull($catalog);
        $page = $catalog->page($game, $catalog->filter([]), 1);
        self::assertSame([], $page->items);
        self::assertSame(0, $page->total);
        self::assertSame(0, $catalog->total($game, $catalog->filter([])));
    }

    /**
     * Les trois précédents (`DeckChainsService`, `MechanicsBacklogService`, `PlayGameService`)
     * laissent répondre le premier fournisseur, en silence : ce service fait comme eux, et ce test
     * le tient pour que le jour où l'on en fasse une erreur nommée, ce soit une décision visible.
     */
    public function test_the_first_provider_that_supports_the_game_answers(): void
    {
        $first = $this->provider('deux-fournisseurs', 1);
        $service = new CardCatalogService([
            $this->provider('un-autre', 7),
            $first,
            $this->provider('deux-fournisseurs', 2),
        ]);

        self::assertSame($first, $service->catalog($this->game('deux-fournisseurs')));
    }

    public function test_the_filter_round_trips_through_its_query(): void
    {
        $catalog = $this->provider('un-jeu', 0);
        $query = ['game' => 4, 'couleur' => ['bleu', 'rouge'], 'cout' => 3];

        $filter = $catalog->filter($query + ['page' => 2, 'inconnu' => 'x']);

        self::assertTrue($filter->isActive());
        self::assertSame($query, $filter->toQuery(), 'Ni `page` ni une clef inconnue ne se rejouent.');
        self::assertSame($query, $catalog->filter($filter->toQuery())->toQuery());
        self::assertFalse($catalog->filter([])->isActive());
        self::assertSame([], $catalog->filter([])->toQuery());
    }

    /**
     * Le contrat et le service ne nomment aucun jeu **dans leur code**. Les commentaires sont exclus
     * de la lecture, délibérément : le docblock du contrat doit dire que tel jeu ne l'implémente pas.
     */
    public function test_neither_the_contract_nor_the_service_names_a_game(): void
    {
        $root = dirname(__DIR__, 4) . '/src/Core/';
        $files = [
            'Contract/CardCatalogInterface.php',
            'Card/Query/CardCatalogFilterInterface.php',
            'Card/Query/CardCatalogService.php',
        ];

        foreach ($files as $file) {
            $code = '';
            foreach (token_get_all((string) file_get_contents($root . $file)) as $token) {
                if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                    continue;
                }
                $code .= is_array($token) ? $token[1] : $token;
            }

            self::assertDoesNotMatchRegularExpression(
                '/riftbound|one.?piece|magic|cyberpunk|flesh|\bfab\b/i',
                $code,
                $file . ' nomme un jeu dans son code.',
            );
        }
    }

    private function provider(string $slug, int $cards): CardCatalogInterface
    {
        return new class ($slug, $cards) implements CardCatalogInterface {
            public function __construct(private readonly string $slug, private readonly int $cards)
            {
            }

            public function supports(Game $game): bool
            {
                return $game->getSlug() === $this->slug;
            }

            /** @param array<string, mixed> $query */
            public function filter(array $query): CardCatalogFilterInterface
            {
                $known = array_intersect_key($query, ['game' => true, 'couleur' => true, 'cout' => true]);

                return new class ($known) implements CardCatalogFilterInterface {
                    /** @param array<string, int|string|list<int|string>> $query */
                    public function __construct(private readonly array $query)
                    {
                    }

                    public function toQuery(): array
                    {
                        return $this->query;
                    }

                    public function isActive(): bool
                    {
                        return $this->query !== [];
                    }
                };
            }

            public function page(Game $game, CardCatalogFilterInterface $filter, int $page): CardPage
            {
                return new CardPage([], 0, 1, 36);
            }

            public function total(Game $game, CardCatalogFilterInterface $filter): int
            {
                return $this->cards;
            }

            public function chips(Game $game, CardCatalogFilterInterface $filter): array
            {
                return array_map(
                    static fn (string $key): CardFilterChip => new CardFilterChip($key, $key, []),
                    array_keys($filter->toQuery()),
                );
            }

            public function filtersTemplate(): string
            {
                return 'card/un-jeu/_filters.html.twig';
            }

            public function filtersContext(Game $game, CardCatalogFilterInterface $filter): array
            {
                return [];
            }
        };
    }

    private function game(string $slug): Game
    {
        $game = new Game();
        $game->setName($slug);
        $game->setSlug($slug);

        return $game;
    }
}
