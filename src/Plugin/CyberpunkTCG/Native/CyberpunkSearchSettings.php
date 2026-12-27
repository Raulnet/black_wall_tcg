<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

/**
 * What a search of the behaviour `mcts` is given — cyberpunk E15/3.1: the key `search` of the routes `decide`, `play` and
 * `campaign` (`document/engine/http.md#search`), read from the settings the service says it applies
 * (`document/engine/native-config.md#clefs`).
 *
 * <a id="aucun-defaut"></a>
 * **No budget is a refusal, never a default** (ADR 0913): `null` is a machine that sets none, and its caller
 * refuses `mcts` with its own words.
 *
 * <a id="budget-e2e"></a>
 * **`CYBERPUNK_E2E_PLAYOUTS` replaces the budget of the board, for the Playwright servers alone** (cyberpunk E15/4.2):
 * `make e2e-server` and `make js-e2e-cyberpunk` give it to the PHP process they start, so that a whole parcours searches
 * in milliseconds while the service and its `native_config.json` keep theirs. Unset or empty everywhere else, it says
 * nothing. The exploration stays the one the service applies.
 *
 * @phpstan-type Search array{playouts: int, exploration: float}
 */
final readonly class CyberpunkSearchSettings
{
    /** The key of `search` that holds the budget of a decision of the board, and that of a decision of a campaign. */
    public const string BOARD = 'playouts';
    public const string CAMPAIGN = 'campaignPlayouts';

    public function __construct(private NativeEngineClient $engine, private ?string $e2ePlayouts = null)
    {
    }

    /**
     * What the board searches with at this moment.
     *
     * @param float|null $timeout the silence accepted, in seconds; `null`, the client's own
     *
     * @return Search|null
     *
     * @throws NativeEngineUnavailable
     */
    public function board(?float $timeout = null): ?array
    {
        $settings = $this->engine->machine($timeout);
        if (0 < (int) $this->e2ePlayouts) {
            $settings['search'][self::BOARD] = (int) $this->e2ePlayouts;
        }

        return self::of($settings, self::BOARD);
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
