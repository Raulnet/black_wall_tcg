<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Identities;

/**
 * What became of ONE effect whose window opened (E5-8): executed in full, skipped, or not activated.
 *
 * <a id="l-issue-d-un-effet"></a>
 * - **`executed`** — the executor knew everything the effect names and ran it to its end, by the rules: a condition
 *   that fails (4.10.1) or an impossible action (1.3.2) is part of an execution, never a skip;
 * - **`skipped`** — the effect was NOT run, not one instruction of it: `cause` says whose gap it is (`ast`: the
 *   artefact is not read, or lacks what an executor needs; `moteur`: the engine does not execute it yet) and `missing`
 *   names what is missing at the grain of the capability (« verbe `ko` », « coût d'effet »), `node` the artefact node
 *   it was found on when there is one;
 * - **`not_activated`** — the rules themselves keep it from activating (a condition of the effect unmet, 8.3.2; its
 *   card moved before it activated, 8.1.3.1.3): `missing` then names the rule, `cause` is null.
 *
 * Identity of the card and its number both: the identity says WHICH copy, the number lets a report group by card.
 */
#[Draft]
final readonly class EffectOutcome
{
    public const string EXECUTED = 'executed';
    public const string SKIPPED = 'skipped';
    public const string NOT_ACTIVATED = 'not_activated';

    public const string CAUSE_AST = 'ast';
    public const string CAUSE_ENGINE = 'moteur';

    public function __construct(
        public int $seat,
        public string $card,
        public string $number,
        public string $effect,
        public string $window,
        public string $status,
        public ?string $cause = null,
        public ?string $missing = null,
        public ?string $node = null,
    ) {
        Identities::check([$card], 'The card of an effect outcome');
        if (!in_array($status, [self::EXECUTED, self::SKIPPED, self::NOT_ACTIVATED], true)) {
            throw new \InvalidArgumentException(sprintf('No effect outcome "%s".', $status));
        }
        $skipped = self::SKIPPED === $status;
        if ($skipped !== in_array($cause, [self::CAUSE_AST, self::CAUSE_ENGINE], true)) {
            throw new \InvalidArgumentException('A skip, and only a skip, has a cause: `ast` or `moteur` (E5-8).');
        }
        if ((self::EXECUTED === $status) !== (null === $missing)) {
            throw new \InvalidArgumentException('An effect not executed says what it misses or which rule kept it.');
        }
    }

    public static function executed(QueuedEffect $effect): self
    {
        return new self(
            $effect->seat,
            $effect->card,
            $effect->number,
            $effect->effect,
            $effect->window,
            self::EXECUTED,
        );
    }

    public static function skipped(QueuedEffect $effect, string $cause, string $missing, ?string $node = null): self
    {
        return new self(
            $effect->seat,
            $effect->card,
            $effect->number,
            $effect->effect,
            $effect->window,
            self::SKIPPED,
            $cause,
            $missing,
            $node,
        );
    }

    public static function notActivated(QueuedEffect $effect, string $rule): self
    {
        return new self(
            $effect->seat,
            $effect->card,
            $effect->number,
            $effect->effect,
            $effect->window,
            self::NOT_ACTIVATED,
            null,
            $rule,
        );
    }

    /** @return array<string, int|string> the keys that say something, in a fixed order */
    public function toArray(): array
    {
        return array_filter([
            'seat' => $this->seat,
            'card' => $this->card,
            'number' => $this->number,
            'effect' => $this->effect,
            'window' => $this->window,
            'status' => $this->status,
            'cause' => $this->cause,
            'missing' => $this->missing,
            'node' => $this->node,
        ], static fn (int|string|null $value): bool => null !== $value);
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $optional = static fn (string $key): ?string => array_key_exists($key, $data)
            ? ArrayReader::string($data, $key)
            : null;

        return new self(
            ArrayReader::int($data, 'seat'),
            ArrayReader::string($data, 'card'),
            ArrayReader::string($data, 'number'),
            ArrayReader::string($data, 'effect'),
            ArrayReader::string($data, 'window'),
            ArrayReader::string($data, 'status'),
            $optional('cause'),
            $optional('missing'),
            $optional('node'),
        );
    }
}
