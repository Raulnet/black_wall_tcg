<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Policy;

use PHPUnit\Framework\TestCase;

/**
 * The frontier of ADR 0065, held by a test: a policy reads a VIEW — the offer of `Game/Request/` — and nothing of the
 * engine's state, chance, decks or facts. It reads the TOKENS of `Game/Policy/`, so a docblock may still name them.
 *
 * **One exception, named** (cyberpunk E12/2.3): `random` draws from the state it is asked in, so `RandomLegalAction` and
 * the behaviour that hands it over name `GameState` — and nothing else. The first reads its seed and its whole JSON,
 * no other member.
 */
final class PolicyReadsAViewTest extends TestCase
{
    private const string POLICY = __DIR__ . '/../../../../../src/Plugin/CyberpunkTCG/Game/Policy';

    private const string ALLOWED = 'App\\Plugin\\CyberpunkTCG\\Game\\Request\\';

    /** The files that name the state, for `random` alone. */
    private const array HANDED_THE_STATE = [
        'CpuBehaviour.php App\\Plugin\\CyberpunkTCG\\Game\\State\\GameState',
        'RandomLegalAction.php App\\Plugin\\CyberpunkTCG\\Game\\State\\GameState',
    ];

    public function test_a_policy_names_nothing_of_the_engine_but_the_request(): void
    {
        $names = [];
        foreach (glob(self::POLICY . '/*.php') ?: [] as $file) {
            foreach (token_get_all((string) file_get_contents($file)) as $token) {
                if (!\is_array($token) || !\in_array($token[0], [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED], true)) {
                    continue;
                }
                $name = ltrim($token[1], '\\');
                if (str_starts_with($name, 'App\\') && !str_starts_with($name, self::ALLOWED)
                    && 'App\\Plugin\\CyberpunkTCG\\Game\\Policy' !== $name) {
                    $names[] = basename($file) . ' ' . $name;
                }
            }
        }

        self::assertSame(self::HANDED_THE_STATE, $names);
    }

    public function test_random_reads_nothing_of_the_state_but_its_seed_and_its_json(): void
    {
        $code = (string) file_get_contents(self::POLICY . '/RandomLegalAction.php');
        preg_match_all('/\$state->(\w+)/', $code, $read);

        self::assertSame(['seed', 'toArray'], $read[1]);
    }
}
