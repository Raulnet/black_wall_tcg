<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Seeds;

use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Plugin\CyberpunkTCG\Native\NativeEngineUnavailable;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityGame;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityHarness;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityJudge;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityRegister;

/**
 * Where a game first parts between the two engines (cyberpunk E12/3.1): the harness of parity replays it, each state of
 * the PHP engine sent to the service step by step, and the first request answered otherwise — or `501` — names the
 * rank, the route, the step and the JSON path. The states before it are the same on both sides, so it is the first
 * step of the game that differs.
 *
 * Its register is its own and thrown away: the tracked one counts the games of the harness only.
 */
final readonly class FirstDifference
{
    public function __construct(private NativeEngineClient $client, private string $prefix)
    {
    }

    /** @throws NativeEngineUnavailable */
    public function of(ParityGame $game): string
    {
        $register = new ParityRegister('', '');
        $judge = new ParityJudge($this->client, $this->prefix, $register);
        $raised = '';
        try {
            (new ParityHarness($judge, $register))->play($game);
        } catch (NativeEngineUnavailable $unavailable) {
            throw $unavailable;
        } catch (\Throwable $throwable) {
            $raised = ' ; le rejeu s\'arrête où le PHP lève';
        }
        $found = array_filter([$judge->firstGap(), $judge->firstUnserved()]);
        usort($found, static fn (array $a, array $b): int => $a['rank'] <=> $b['rank']);
        if ([] === $found || 'play' === $found[0]['route']) {
            return 'aucun pas ne diffère seul : la différence est dans la partie jouée d\'une traite' . $raised;
        }

        return self::line($found[0]) . $raised;
    }

    /** @param array<string, mixed> $where */
    private static function line(array $where): string
    {
        return sprintf(
            'rang %d, %s (%s), HTTP %d, chemin %s — PHP : %s — Rust : %s',
            $where['rank'],
            $where['route'],
            implode(', ', $where['lines']),
            $where['status'],
            $where['path'],
            $where['php'],
            $where['rust'],
        );
    }
}
