<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook;

use App\Core\Evaluation\Term;
use InvalidArgumentException;

/**
 * **What a v2 playbook adds to a v1, read from its decoded file** (task E2/2.6, `$defs.PlaybookV2` of
 * `Playbook.schema.json`) — the half of {@see DeckPlaybookLoader} `#v2` that a v1 never reaches.
 *
 * Split from the loader so that the v1 path stays the code it was: nothing here runs for the 34 files
 * a match reads today.
 *
 * <a id="valeurs-structurees"></a>
 * **One deck value only can be read as a value: `rigidity`.** Its schema form is a closed class
 * (`rigid` / `supple` / `flexible`), a scalar, so it becomes a `measured` {@see Term} named after its
 * key, on the scale named after its key — E3 closes the scales, this reader names none of its own.
 * The six others are **structured** in the schema (`importanceClasses`, `costPriority` and
 * `planPrior` lists, `theta` / `epsilon` band boundaries and `riskAttitude` objects): a `Term`
 * carries one scalar, and how a structured form enters the envelope is E3's to say (gap named by
 * task E2/1.12). A value there is refused with the slug and the key, never flattened or encoded.
 */
final class PlaybookV2Parts
{
    /** The deck values whose schema form is a scalar, with the closed values the schema allows. */
    private const SCALAR_VALUES = [
        'rigidity' => ['rigid', 'supple', 'flexible'],
    ];

    /**
     * `plays` → pinned references. Required by the v2 schema, so an absent key is refused.
     *
     * @param array<string, mixed> $data
     *
     * @return list<PlayReference>
     */
    public function plays(string $slug, array $data): array
    {
        $raws = $data['plays'] ?? null;
        if (!is_array($raws) || !array_is_list($raws)) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s" is a v2 and its `plays` is not a list: the v2 requires one, empty when none.',
                $slug,
            ));
        }

        $plays = [];
        foreach ($raws as $index => $raw) {
            $plays[] = $this->play($slug, $index, $raw);
        }

        return $plays;
    }

    /**
     * `deckValues` → the seven terms: an absent or `null` key is `not_derived` (`#valeurs-structurees`).
     *
     * @param array<string, mixed> $data
     */
    public function deckValues(string $slug, array $data): DeckValues
    {
        $raw = $data['deckValues'] ?? [];
        if (!is_array($raw) || ($raw !== [] && array_is_list($raw))) {
            throw new InvalidArgumentException(sprintf('Playbook "%s": `deckValues` is not an object.', $slug));
        }
        $unknown = array_diff(array_keys($raw), DeckValues::KEYS);
        if ($unknown !== []) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s": `deckValues` carries %s, which is not one of the seven deck values.',
                $slug,
                implode(', ', $unknown),
            ));
        }

        $terms = [];
        foreach (DeckValues::KEYS as $key) {
            $terms[] = $this->term($slug, $key, $raw[$key] ?? null);
        }

        return new DeckValues(...$terms);
    }

    /**
     * A v2 entry has no `against` key at all: its presence, even `null`, is a v1 field in a v2 file.
     *
     * @param array<mixed> $raw
     */
    public function assertNoAgainst(string $slug, int|string $index, array $raw): void
    {
        if (array_key_exists('against', $raw)) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s": entry %s is a v2 entry and carries `against`. The v2 has no such key — the plan '
                . 'faced is a hypothesis of the Knowledge, not a playbook field.',
                $slug,
                $index,
            ));
        }
    }

    private function play(string $slug, int $index, mixed $raw): PlayReference
    {
        $role = is_array($raw) && is_string($raw['role'] ?? null) ? PlayRole::tryFrom($raw['role']) : null;
        if (!is_array($raw) || !is_string($raw['id'] ?? null) || !is_int($raw['version'] ?? null) || $role === null) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s": plays[%d] is not a Play reference `{id, version, role}` with a known role.',
                $slug,
                $index,
            ));
        }

        try {
            return new PlayReference($raw['id'], $raw['version'], $role);
        } catch (InvalidArgumentException $refused) {
            throw new InvalidArgumentException(sprintf('Playbook "%s": %s', $slug, $refused->getMessage()), 0, $refused);
        }
    }

    private function term(string $slug, string $key, mixed $value): Term
    {
        if ($value === null) {
            return Term::unavailable($key, DeckValues::NOT_DERIVED);
        }

        if (!array_key_exists($key, self::SCALAR_VALUES)) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s": deck value "%s" carries a value, and its schema form is structured. A Term carries '
                . 'one scalar: how a structured form enters the envelope is E3\'s to say (task E2/1.12).',
                $slug,
                $key,
            ));
        }

        if (!is_string($value) || !in_array($value, self::SCALAR_VALUES[$key], true)) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s": deck value "%s" is %s, not one of %s.',
                $slug,
                $key,
                (string) json_encode($value),
                implode(' / ', self::SCALAR_VALUES[$key]),
            ));
        }

        return Term::measured($key, $value, $key);
    }
}
