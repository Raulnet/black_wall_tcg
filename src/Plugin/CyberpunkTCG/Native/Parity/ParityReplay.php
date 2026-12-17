<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Parity;

use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * Where one replayed game stands (cyberpunk E11/1.6): its state and that state's JSON (encoded once), its rank — 0
 * the origin, one more per imposed step or accepted answer, the rank of a recorded point —, its facts, and the
 * fingerprint of its trace as `GameMeasure` computes it.
 */
final class ParityReplay
{
    public GameState $state;

    public string $json;

    public readonly string $origin;

    public int $rank = 0;

    public FactLog $log;

    /** @var list<string> each accepted fact, JSON */
    public array $facts = [];

    private \HashContext $hash;

    public function __construct(GameState $origin)
    {
        $this->state = $origin;
        $this->json = ParityBodies::json($origin->toArray());
        $this->origin = $this->json;
        $this->log = new FactLog($origin);
        $this->hash = hash_init('sha256');
        hash_update($this->hash, $this->json);
    }

    /** One move: the state it left, its JSON, and the entry of the trace (`{"step"|"fact": …, "state": …}`). */
    public function moved(GameState $state, string $json, string $entry, ?Fact $fact = null): void
    {
        $this->state = $state;
        $this->json = $json;
        hash_update($this->hash, $entry);
        ++$this->rank;
        if (null !== $fact) {
            $this->log = $this->log->append($fact);
            $this->facts[] = ParityBodies::json($fact->toArray());
        }
    }

    public function fingerprint(): string
    {
        return hash_final(hash_copy($this->hash));
    }
}
