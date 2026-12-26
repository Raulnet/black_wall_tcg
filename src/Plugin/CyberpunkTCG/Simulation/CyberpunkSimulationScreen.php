<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Core\Contract\SimulationScreenInterface;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCpuBehaviour;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkPrintedCards;
use App\Repository\DeckRepository;

/**
 * What Cyberpunk TCG brings to the screens of its campaigns (cyberpunk E14/5.1): the fields of a configuration, their
 * choices, and the names of the cards and lists a synthesis designates.
 *
 * <a id="decks-et-listes"></a>
 * **A campaign plays a FILE of `Resources/Decks/`, never a deck of the database** (`document/engine/campaign.md#lancer`).
 * The form offers the imported decks through the file each one comes from — its title is the name of the deck —, then
 * apart the files that were never imported, which a signature plays too. A deck built on the site has no file and is
 * not offered.
 *
 * @phpstan-type ListChoice array{name: string, title: string, signature: string|null, deck: int|null, refusal: string|null}
 */
final readonly class CyberpunkSimulationScreen implements SimulationScreenInterface
{
    public function __construct(
        private CyberpunkCampaignLists $lists,
        private CyberpunkDeckListParser $parser,
        private CyberpunkPrintedCards $cards,
        private DeckRepository $decks,
    ) {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    public function module(): string
    {
        return '/js/simulation-cyberpunk/screen.js';
    }

    /** @return list<string> the curves of the deck analysis, then what those of the values add (cyberpunk E16/5.1) */
    public function stylesheets(): array
    {
        return ['/css/deck-analysis-cp.css', '/css/simulation-cp.css'];
    }

    public function configurationTemplate(): string
    {
        return 'simulation/cyberpunk_tcg/_configuration.html.twig';
    }

    public function settingsTemplate(): string
    {
        return 'simulation/cyberpunk_tcg/_settings.html.twig';
    }

    /**
     * @return array{lists: list<ListChoice>, signatures: array<string, int>, behaviours: list<CyberpunkCpuBehaviour>}
     */
    public function choices(Game $game): array
    {
        $lists = $this->lists($game);
        $signatures = array_count_values(array_filter(array_column($lists, 'signature')));
        ksort($signatures);

        return ['lists' => $lists, 'signatures' => $signatures, 'behaviours' => CyberpunkCpuBehaviour::cases()];
    }

    /** @return array{lists: array<string, string>, cards: array<string, string>} */
    public function names(Game $game): array
    {
        return [
            'lists' => array_column($this->lists($game), 'title', 'name'),
            'cards' => $this->cards->displayNames(),
        ];
    }

    /** @return list<ListChoice> every file, a list that cannot be played with what refuses it */
    private function lists(Game $game): array
    {
        $imported = [];
        foreach ($this->decks->findBy(['game' => $game, 'imported' => true]) as $deck) {
            $imported[(string) $deck->getName()] = (int) $deck->getId();
        }

        return array_map(function (string $name) use ($imported): array {
            try {
                $list = $this->lists->read($name);
            } catch (\InvalidArgumentException $refused) {
                return [
                    'name' => $name, 'title' => $name, 'signature' => null, 'deck' => null,
                    'refusal' => $refused->getMessage(),
                ];
            }
            $title = $this->parser->parse($list['list'])->title ?? $name;

            return [
                'name' => $name, 'title' => $title, 'signature' => $list['signature'],
                'deck' => $imported[$title] ?? null, 'refusal' => null,
            ];
        }, $this->lists->names());
    }
}
