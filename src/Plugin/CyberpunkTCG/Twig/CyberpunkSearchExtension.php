<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Twig;

use App\Plugin\CyberpunkTCG\Native\CyberpunkSearchSettings;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCpuBehaviour;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * What the creation screen says of a behaviour that searches — cyberpunk E15/4.2: the budget a game created now would be
 * played with, read from the service ({@see CyberpunkSearchSettings::board()}), never a constant copied here.
 *
 * `cyberpunk_board_search(behaviour)` returns `null` for a behaviour that does not search, else a key of the domain
 * `cyberpunk_session` and its number: `search.budget` with the playouts, `search.none` when the machine sets none (a game
 * is then refused, ADR 0913), `search.unavailable` when the service does not answer within {@see PATIENCE} seconds. Read
 * once per request.
 */
final class CyberpunkSearchExtension extends AbstractExtension implements ResetInterface
{
    /** A page waits behind: a service busy with a campaign answers nothing for minutes. */
    private const float PATIENCE = 2.0;

    /** @var array{key: string, playouts: int}|null */
    private ?array $read = null;

    public function __construct(private readonly CyberpunkSearchSettings $search)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('cyberpunk_board_search', $this->boardSearch(...))];
    }

    /** @return array{key: string, playouts: int}|null */
    public function boardSearch(string $behaviour): ?array
    {
        return CyberpunkCpuBehaviour::Mcts->value === $behaviour ? $this->read ??= $this->read() : null;
    }

    public function reset(): void
    {
        $this->read = null;
    }

    /** @return array{key: string, playouts: int} */
    private function read(): array
    {
        try {
            $playouts = $this->search->board(self::PATIENCE)['playouts'] ?? 0;
        } catch (NativeEngineUnavailable) {
            return ['key' => 'search.unavailable', 'playouts' => 0];
        }

        return ['key' => 0 === $playouts ? 'search.none' : 'search.budget', 'playouts' => $playouts];
    }
}
