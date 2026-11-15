<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Query;

/**
 * Reads the raw query bag of `/cards` for {@see OnePieceCardFilter}, and keeps what it set aside — one-piece E1/2.4.
 *
 * **It never throws**: a hand-edited url is input, not a defect. Each parameter is read through an `$accept`
 * closure that returns the typed value or `null`; a `null` is a **discarded** value, recorded under its parameter
 * (`discarded()`), so the page can say why a criterion it was given is not applied.
 *
 * What is NOT discarded, because it says nothing wrong: an absent parameter, and an empty string (`cost_min=`, what an
 * untouched form field submits). Parameters this filter does not read (`page`, `sort`, a Riftbound `domain`) are not
 * looked at.
 *
 * **What a query string can carry, and how each is met**: a string (trimmed, then accepted or discarded), an int
 * (what `toQuery()` hands back on a round trip), an array — a list where a list is read, its nested arrays
 * discarded one by one; anywhere else the whole array is discarded. A list longer than {@see self::MAX_VALUES} is
 * discarded whole: no vocabulary of this game is that long (24 keywords), and the cap bounds the work a hostile url
 * can ask for.
 */
final class OnePieceQueryReader
{
    /** More values than any closed vocabulary of the game holds. */
    public const MAX_VALUES = 64;

    /** How much of a discarded value is kept to be shown: enough to recognise it, never a page of it. */
    private const SHOWN_LENGTH = 64;

    /** What `trim()` removes by default, LESS the NUL byte: a NUL is discarded, never silently cut. */
    private const BLANKS = " \t\n\r\v";

    /** @var array<string, list<string>> */
    private array $discarded = [];

    /** @param array<string, mixed> $query */
    public function __construct(private readonly array $query)
    {
    }

    /**
     * One value. A list given where one value is read is discarded whole.
     *
     * @template T
     * @param \Closure(string): (T|null) $accept
     * @return T|null
     */
    public function one(string $parameter, \Closure $accept): mixed
    {
        $raw = $this->query[$parameter] ?? null;
        if ($raw === null) {
            return null;
        }

        return $this->accept($parameter, $raw, $accept);
    }

    /**
     * Several values — a scalar is read as a list of one (`?color=…` beside `?color[]=…`). Duplicates are kept
     * here and removed by the caller, which knows the order its list is written in.
     *
     * @template T
     * @param \Closure(string): (T|null) $accept
     * @return list<T>
     */
    public function many(string $parameter, \Closure $accept): array
    {
        $raw = $this->query[$parameter] ?? null;
        if ($raw === null) {
            return [];
        }
        if (\is_array($raw) && \count($raw) > self::MAX_VALUES) {
            $this->discard($parameter, $raw);

            return [];
        }

        $values = [];
        foreach (\is_array($raw) ? $raw : [$raw] as $candidate) {
            $value = $this->accept($parameter, $candidate, $accept);
            if ($value !== null) {
                $values[] = $value;
            }
        }

        return $values;
    }

    /**
     * Parameter => the values set aside, each shown as text (scrubbed to UTF-8, control characters replaced, cut to
     * {@see self::SHOWN_LENGTH} characters, an array shown as `[…]`).
     *
     * @return array<string, list<string>>
     */
    public function discarded(): array
    {
        return $this->discarded;
    }

    /**
     * @template T
     * @param \Closure(string): (T|null) $accept
     * @return T|null
     */
    private function accept(string $parameter, mixed $raw, \Closure $accept): mixed
    {
        $text = match (true) {
            \is_string($raw) => trim($raw, self::BLANKS),
            \is_int($raw) => (string) $raw,
            default => null,
        };
        if ($text === '') {
            return null;
        }
        $value = $text === null ? null : $accept($text);
        if ($value === null) {
            $this->discard($parameter, $raw);
        }

        return $value;
    }

    private function discard(string $parameter, mixed $raw): void
    {
        $this->discarded[$parameter][] = self::shown($raw);
    }

    private static function shown(mixed $raw): string
    {
        if (!\is_string($raw) && !\is_int($raw)) {
            return '[…]';
        }
        $text = (string) preg_replace('/\p{Cc}/u', '?', mb_scrub((string) $raw, 'UTF-8'));

        return mb_strlen($text) > self::SHOWN_LENGTH ? mb_substr($text, 0, self::SHOWN_LENGTH) . '…' : $text;
    }
}
