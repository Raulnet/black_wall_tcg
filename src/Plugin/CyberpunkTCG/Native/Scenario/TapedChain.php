<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Scenario;

/**
 * One case being taped (cyberpunk E12/2.9): the state it starts from, the gestures made on the state the last one left,
 * and what its referee read and drew from. What a gesture does not say of its referee — an offer asked without one, a
 * concession — is left unknown until another gesture says it.
 */
final class TapedChain
{
    /** @var list<array<string, mixed>> */
    public array $gestures = [];

    /** The state the next gesture is made on, encoded. */
    private string $last;

    /** The rank of the last gesture that left a state: it alone is written whole. */
    private ?int $whole = null;

    public function __construct(
        private readonly string $start,
        private readonly string $version,
        public ?TapedReaders $readers = null,
        public ?object $draws = null,
    ) {
        $this->last = $start;
    }

    /** Whether a gesture on this state, with these readers and these draws, follows. */
    public function isFollowedBy(string $state, ?TapedReaders $readers, ?object $draws): bool
    {
        return $state === $this->last
            && (null === $draws || null === $this->draws || $draws === $this->draws)
            && (null === $readers || null === $this->readers
                || $this->readers->readsAs($readers, self::slugs($state)));
    }

    /** @param array<string, mixed> $gesture its `expected` without the state, which is `$left` */
    public function add(array $gesture, ?string $left, ?TapedReaders $readers, ?object $draws): void
    {
        $this->readers ??= $readers;
        $this->draws ??= $draws;
        if (null !== $left) {
            $gesture['expected']['result']['state'] = [
                'version' => $this->version,
                'sha256' => hash('sha256', $left),
            ];
            $this->last = $left;
            $this->whole = \count($this->gestures);
        }
        $this->gestures[] = $gesture;
    }

    /**
     * @return array{declared: mixed, start: mixed, gestures: list<array<string, mixed>>,
     *     reads: array<string, mixed>}
     */
    public function written(TapedReaders $corpus): array
    {
        $gestures = $this->gestures;
        if (null !== $this->whole) {
            $gestures[$this->whole]['expected']['result']['state'] = $this->state($this->last);
        }

        return [
            'declared' => null === $this->draws ? null : TapedDeclaration::of($this->draws),
            'start' => $this->state($this->start),
            'gestures' => $gestures,
            'reads' => $this->reads($corpus),
        ];
    }

    /** @return array{mode: string, cards?: array<string, mixed>} */
    private function reads(TapedReaders $corpus): array
    {
        if (null === $this->readers) {
            return ['mode' => TapedReaders::NONE];
        }
        $slugs = array_values(array_unique([...self::slugs($this->start), ...self::slugs($this->last)]));
        if ($this->readers->readsAs($corpus, $slugs)) {
            return ['mode' => 'corpus'];
        }

        return ['mode' => $this->readers->mode(), 'cards' => $this->readers->cards($slugs)];
    }

    /** @return array{version: string, payload: mixed} */
    private function state(string $encoded): array
    {
        return ['version' => $this->version, 'payload' => json_decode($encoded, true, 512, \JSON_THROW_ON_ERROR)];
    }

    /** @return list<string> the cards of a state, by slug, sorted */
    private static function slugs(string $state): array
    {
        preg_match_all('/"(?:card|printed)":"([^"]+)"/', $state, $named);
        $slugs = array_filter(array_unique($named[1]), static fn (string $name): bool
            => 1 !== preg_match('/^s[01]-/', $name)); // an instance, `s0-m12`, is no card
        sort($slugs);

        return $slugs;
    }
}
