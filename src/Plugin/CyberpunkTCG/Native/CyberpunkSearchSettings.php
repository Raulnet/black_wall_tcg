<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

/**
 * What a search of the behaviour `mcts` is given — cyberpunk E15/3.1: the key `search` of the routes `decide`, `play` and
 * `campaign` (`document/engine/http.md#search`), read from the settings the service says it applies
 * (`document/engine/native-config.md#clefs`).
 *
 * <a id="aucun-defaut"></a>
 * **No budget is a refusal, never a default** (ADR 0913): `null` says that none is retained on this machine, and its caller
 * refuses `mcts` with its own words.
 *
 * @phpstan-type Search array{playouts: int, exploration: float}
 */
final readonly class CyberpunkSearchSettings
{
    /** The key of `search` that holds the budget of a decision of the board, and that of a decision of a campaign. */
    public const string BOARD = 'playouts';
    public const string CAMPAIGN = 'campaignPlayouts';

    public function __construct(private NativeEngineClient $engine)
    {
    }

    /**
     * What the board searches with at this moment.
     *
     * @return Search|null
     *
     * @throws NativeEngineUnavailable
     */
    public function board(): ?array
    {
        return self::of($this->engine->machine(), self::BOARD);
    }

    /**
     * @param array<string, mixed> $settings the settings a service read, or the ones a campaign copied
     *
     * @return Search|null
     */
    public static function of(array $settings, string $budget): ?array
    {
        $playouts = $settings['search'][$budget] ?? null;

        return null === $playouts ? null : [
            'playouts' => (int) $playouts,
            'exploration' => (float) $settings['search']['exploration'],
        ];
    }
}
