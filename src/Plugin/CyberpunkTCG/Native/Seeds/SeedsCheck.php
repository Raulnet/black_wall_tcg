<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Seeds;

use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineReply;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use App\Plugin\CyberpunkTCG\Native\Parity\JsonDivergence;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGame;

/**
 * One game of the lot played whole by both engines and compared to the byte (cyberpunk E12/3.1).
 *
 * <a id="ce-qui-est-compare"></a>
 * The service plays it by one request `play`, from the two lists, the seed and the behaviour: it receives no state of
 * the PHP engine. Its `result` is compared to the bytes PHP writes for the same game — the origin, every fact in its
 * order, the end, the fingerprint, which hashes every step and every state between them. Identical, nothing is decoded.
 * Different, each part is compared on its own and the ones that differ are named, then {@see FirstDifference} finds
 * the step.
 *
 * A game one engine does not end is a finding, never an exception: the lot goes on. Only a service that does not
 * answer stops it.
 */
final readonly class SeedsCheck
{
    public function __construct(
        private NativeEngineClient $client,
        private string $prefix,
        private int $maxRanks = PhpGame::MAX_RANKS,
    ) {
    }

    /**
     * @return array{0: PhpGame|null, 1: SeedsFinding|null} what PHP played, `null` when it raised; what sets the two
     *                                                      engines apart, `null` when nothing does
     *
     * @throws NativeEngineUnavailable
     */
    public function compare(ParityGame $game): array
    {
        $played = null;
        $raised = '';
        try {
            $played = PhpGame::play($game, $this->maxRanks);
        } catch (PhpGameRaised $exception) {
            $raised = sprintf('PHP, rang %d : %s', $exception->rank, $exception->getMessage());
        }
        $reply = $this->client->post('play', ParityBodies::play(
            $game->play ?? throw new \LogicException($game->name . ' : une partie du lot se joue de ses deux listes.'),
            $game->behaviour,
        ));
        $result = $this->result($reply);
        if (null === $played) {
            $kind = null === $result ? SeedsFinding::UNFINISHED : SeedsFinding::PHP_FAILS;
            $differs = $raised . (null === $result ? ' ; Rust : ' . self::answer($reply) : '');

            return [null, $this->finding($game, $kind, $differs)];
        }
        if (null === $result) {
            $kind = self::guarded($reply) ? SeedsFinding::NOT_SERVED : SeedsFinding::RUST_FAILS;

            return [$played, $this->finding($game, $kind, 'Rust : ' . self::answer($reply))];
        }
        $expected = $played->expected();

        return [$played, $expected === $result
            ? null
            : $this->finding($game, SeedsFinding::GAP, self::parts($expected, $result))];
    }

    private function finding(ParityGame $game, string $kind, string $differs): SeedsFinding
    {
        [$first, $second] = array_column($game->play['decks'] ?? [], 'name');

        return new SeedsFinding(
            $kind,
            [$first, $second],
            (int) $game->origin->seed,
            (string) $game->behaviour,
            $differs,
            (new FirstDifference($this->client, $this->prefix))->of($game),
        );
    }

    /** The `result` of a `200` of the contract, `null` for anything else. */
    private function result(NativeEngineReply $reply): ?string
    {
        return 200 === $reply->status
            && str_starts_with($reply->body, $this->prefix)
            && str_ends_with($reply->body, '}')
            ? substr($reply->body, \strlen($this->prefix), -1)
            : null;
    }

    /** One of the two named errors (`document/engine/http.md#erreurs-nommees`). */
    private static function guarded(NativeEngineReply $reply): bool
    {
        $error = ((array) json_decode($reply->body, true))['error'] ?? null;

        return 400 === $reply->status && \in_array($error['code'] ?? null, ['invalid_state', 'unserved_form'], true);
    }

    private static function answer(NativeEngineReply $reply): string
    {
        return sprintf('HTTP %d %s', $reply->status, mb_substr($reply->body, 0, 300));
    }

    /** The parts that differ — `facts`, `end`, `fingerprint` —, each with its first difference. */
    private static function parts(string $php, string $rust): string
    {
        $left = (array) json_decode($php, false, 512, \JSON_THROW_ON_ERROR);
        $right = (array) json_decode($rust, false);
        $parts = [];
        foreach ($left as $part => $value) {
            $gap = JsonDivergence::first(ParityBodies::json($value), ParityBodies::json($right[$part] ?? null));
            if (null !== $gap) {
                $parts[] = sprintf('%s%s (PHP %s, Rust %s)', $part, substr($gap['path'], 1), $gap['php'], $gap['rust']);
            }
        }

        return [] === $parts ? 'l\'écriture seule, aux mêmes valeurs' : implode(' ; ', $parts);
    }
}
