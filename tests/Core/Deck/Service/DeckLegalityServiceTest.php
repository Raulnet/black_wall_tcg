<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Service;

use App\Core\Contract\DeckLegalityInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Deck\Service\DeckLegalityService;
use App\Core\Game\Entity\Game;
use PHPUnit\Framework\TestCase;

/**
 * **« Ce jeu ne sait pas juger un deck » et « ce deck ne viole rien » sont deux réponses opposées**
 * — le contrat de `CardCatalogServiceTest`, porté à la légalité d'un deck (ADR 0194).
 *
 * Aucun jeu n'est nommé : le service ne connaît que des fournisseurs taggés, donc le test
 * n'instancie aucun plugin, seulement des fournisseurs factices écrits plus bas.
 */
final class DeckLegalityServiceTest extends TestCase
{
    public function test_a_supported_game_gets_its_provider(): void
    {
        $provider = $this->provider('un-jeu');
        $service = new DeckLegalityService([$this->provider('un-autre'), $provider]);

        self::assertTrue($service->supports($this->game('un-jeu')));
        self::assertSame($provider, $service->provider($this->game('un-jeu')));
    }

    public function test_a_game_without_provider_gets_null(): void
    {
        $service = new DeckLegalityService([$this->provider('un-autre')]);

        self::assertFalse($service->supports($this->game('un-jeu-sans-legalite')));
        self::assertNull(
            $service->provider($this->game('un-jeu-sans-legalite')),
            'Une checklist vide se lirait « ce deck est légal » sur un jeu qui ne sait pas répondre.',
        );
        self::assertNull((new DeckLegalityService([]))->provider($this->game('un-jeu')));
        self::assertNull($service->provider(null), 'Un deck sans jeu n’a aucun fournisseur.');
    }

    public function test_an_empty_checklist_is_the_answer_of_a_supported_game(): void
    {
        $provider = (new DeckLegalityService([$this->provider('un-jeu')]))->provider($this->game('un-jeu'));

        self::assertNotNull($provider);
        self::assertSame([], $provider->checks(new Deck(), []));
    }

    public function test_the_first_provider_that_supports_the_game_answers(): void
    {
        $first = $this->provider('deux-fournisseurs');
        $service = new DeckLegalityService([
            $this->provider('un-autre'),
            $first,
            $this->provider('deux-fournisseurs'),
        ]);

        self::assertSame($first, $service->provider($this->game('deux-fournisseurs')));
    }

    private function game(string $slug): Game
    {
        $game = new Game();
        $game->setName($slug);
        $game->setSlug($slug);

        return $game;
    }

    private function provider(string $slug): DeckLegalityInterface
    {
        return new class ($slug) implements DeckLegalityInterface {
            public function __construct(private readonly string $slug)
            {
            }

            public function supports(Game $game): bool
            {
                return $game->getSlug() === $this->slug;
            }

            /** @return LegalityCheck[] */
            public function checks(Deck $deck, array $sections, ?string $format = null): array
            {
                return [];
            }
        };
    }
}
