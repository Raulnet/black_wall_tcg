<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Service;

use App\Core\Contract\DeckSheetInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Service\DeckSheetService;
use App\Core\Deck\Sheet\DeckSheetSlot;
use App\Core\Game\Entity\Game;
use PHPUnit\Framework\TestCase;

/**
 * **« Ce jeu ne dépose rien » est `null`, jamais des morceaux vides** — le contrat de `DeckBuilderServiceTest`, porté
 * aux morceaux de la fiche d'un deck (ADR 0634). Aucun jeu n'est nommé : le test n'instancie aucun plugin.
 */
final class DeckSheetServiceTest extends TestCase
{
    public function test_a_supported_game_gets_its_pieces_and_their_context(): void
    {
        $provider = $this->provider('un-jeu', ['aside' => 'deck/un_jeu/_aside.html.twig'], ['k' => 1]);
        $service = new DeckSheetService([$this->provider('un-autre', []), $provider]);

        self::assertTrue($service->supports($this->game('un-jeu')));
        self::assertSame($provider, $service->provider($this->game('un-jeu')));
        self::assertSame(
            ['templates' => ['aside' => 'deck/un_jeu/_aside.html.twig'], 'context' => ['k' => 1]],
            $service->pieces($this->deck('un-jeu')),
        );
    }

    public function test_a_game_without_provider_and_no_game_get_null(): void
    {
        $service = new DeckSheetService([$this->provider('un-autre', [])]);

        self::assertFalse($service->supports($this->game('sans-morceaux')));
        self::assertNull($service->provider(null), 'Un deck sans jeu ne reçoit aucun morceau.');
        self::assertNull($service->pieces($this->deck('sans-morceaux')));
        self::assertNull($service->pieces(new Deck()));
        self::assertNull((new DeckSheetService([]))->pieces($this->deck('un-jeu')));
    }

    /** Un fournisseur qui ne remplit rien est une réponse : des morceaux vides, pas `null`. */
    public function test_a_provider_that_fills_nothing_answers_empty_pieces(): void
    {
        $service = new DeckSheetService([$this->provider('vide', [])]);

        self::assertSame(['templates' => [], 'context' => []], $service->pieces($this->deck('vide')));
    }

    public function test_the_first_provider_that_supports_the_game_answers(): void
    {
        $first = $this->provider('deux', ['above_list' => 'premier']);
        $service = new DeckSheetService([$first, $this->provider('deux', ['above_list' => 'second'])]);

        self::assertSame($first, $service->provider($this->game('deux')));
    }

    public function test_every_slot_is_accepted_and_an_unknown_one_is_refused(): void
    {
        $all = [];
        foreach (DeckSheetSlot::cases() as $slot) {
            $all[$slot->value] = 'x';
        }
        $service = new DeckSheetService([$this->provider('tout', $all), $this->provider('faux', ['header' => 'x'])]);

        self::assertSame(
            ['above_list', 'below_list', 'legality', 'aside', 'stylesheets', 'javascripts'],
            array_keys($service->pieces($this->deck('tout'))['templates'] ?? []),
        );
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"header"');
        $service->pieces($this->deck('faux'));
    }

    /** Le contrat, son énumération et le service ne nomment aucun jeu dans leur code ; les commentaires sont exclus. */
    public function test_neither_the_contract_nor_the_service_names_a_game(): void
    {
        $root = dirname(__DIR__, 4) . '/src/Core/';
        $files = ['Contract/DeckSheetInterface.php', 'Deck/Sheet/DeckSheetSlot.php', 'Deck/Service/DeckSheetService.php'];

        foreach ($files as $file) {
            $code = '';
            foreach (token_get_all((string) file_get_contents($root . $file)) as $token) {
                if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                    continue;
                }
                $code .= is_array($token) ? $token[1] : $token;
            }

            self::assertDoesNotMatchRegularExpression(
                '/riftbound|one.?piece|magic|cyberpunk|flesh|\bfab\b|kpi/i',
                $code,
                $file . ' nomme un jeu ou un KPI dans son code.',
            );
        }
    }

    /**
     * @param array<string, string> $templates
     * @param array<string, mixed>  $context
     */
    private function provider(string $slug, array $templates, array $context = []): DeckSheetInterface
    {
        return new class ($slug, $templates, $context) implements DeckSheetInterface {
            /**
             * @param array<string, string> $templates
             * @param array<string, mixed>  $context
             */
            public function __construct(
                private readonly string $slug,
                private readonly array $templates,
                private readonly array $context,
            ) {
            }

            public function supports(Game $game): bool
            {
                return $game->getSlug() === $this->slug;
            }

            public function templates(): array
            {
                return $this->templates;
            }

            public function context(Deck $deck): array
            {
                return $this->context;
            }
        };
    }

    private function deck(string $slug): Deck
    {
        return (new Deck())->setName('deck')->setGame($this->game($slug));
    }

    private function game(string $slug): Game
    {
        return (new Game())->setName($slug)->setSlug($slug);
    }
}
