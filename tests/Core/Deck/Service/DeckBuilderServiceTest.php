<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Service;

use App\Core\Contract\DeckBuilderInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Service\DeckBuilderService;
use App\Core\Game\Entity\Game;
use PHPUnit\Framework\TestCase;

/**
 * **« Ce jeu n'a pas de constructeur propre » est `null`, jamais un fournisseur vide** — le contrat de
 * `CardCatalogServiceTest` et de `DeckLegalityServiceTest`, porté au constructeur de deck (ADR 0197).
 *
 * Aucun jeu n'est nommé : le service ne connaît que des fournisseurs taggés, donc le test n'instancie aucun plugin.
 */
final class DeckBuilderServiceTest extends TestCase
{
    public function test_a_supported_game_gets_its_builder(): void
    {
        $builder = $this->builder('un-jeu', 'deck/un_jeu/build.html.twig');
        $service = new DeckBuilderService([$this->builder('un-autre', 'x'), $builder]);

        self::assertTrue($service->supports($this->game('un-jeu')));
        self::assertSame($builder, $service->builder($this->game('un-jeu')));
        self::assertSame('deck/un_jeu/build.html.twig', $builder->template());
    }

    public function test_a_game_without_builder_and_no_game_get_null(): void
    {
        $service = new DeckBuilderService([$this->builder('un-autre', 'x')]);

        self::assertFalse($service->supports($this->game('sans-constructeur')));
        self::assertNull($service->builder($this->game('sans-constructeur')));
        self::assertNull($service->builder(null), 'Un deck sans jeu n’a pas de constructeur.');
        self::assertNull((new DeckBuilderService([]))->builder($this->game('un-jeu')));
    }

    public function test_the_first_builder_that_supports_the_game_answers(): void
    {
        $first = $this->builder('deux', 'premier');
        $service = new DeckBuilderService([$this->builder('un-autre', 'x'), $first, $this->builder('deux', 'second')]);

        self::assertSame($first, $service->builder($this->game('deux')));
    }

    /** Le contrat et le service ne nomment aucun jeu dans leur code ; les commentaires sont exclus de la lecture. */
    public function test_neither_the_contract_nor_the_service_names_a_game(): void
    {
        $root = dirname(__DIR__, 4) . '/src/Core/';

        foreach (['Contract/DeckBuilderInterface.php', 'Deck/Service/DeckBuilderService.php'] as $file) {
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

    private function builder(string $slug, string $template): DeckBuilderInterface
    {
        return new class ($slug, $template) implements DeckBuilderInterface {
            public function __construct(private readonly string $slug, private readonly string $template)
            {
            }

            public function supports(Game $game): bool
            {
                return $game->getSlug() === $this->slug;
            }

            public function template(): string
            {
                return $this->template;
            }

            public function context(Deck $deck): array
            {
                return [];
            }
        };
    }

    private function game(string $slug): Game
    {
        return (new Game())->setName($slug)->setSlug($slug);
    }
}
