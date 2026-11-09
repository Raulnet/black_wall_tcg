<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use InvalidArgumentException;

/**
 * **What {@see RiftboundPlaybookWriter} refuses to write**, before it writes anything (task E2/2.7,
 * `$defs.PlaybookV2` of `Playbook.schema.json`).
 *
 * <a id="aucune-valeur"></a>
 * **The writer decides no value** (guideline §5.2 : « chaque valeur du Playbook se trace à une mesure
 * (`derivedFrom.values`) ; aucun seuil choisi »). It writes what the deriver hands it, so a deck value
 * without its `derivedFrom.values` entry, or `plays` without its own, is refused rather than completed:
 * an avowal sentence written here would be a value nobody derived. The pairing the schema states with
 * one `if` per key is held too — `null` requires `measure: none`, a value refuses it (⚖️ E2-7) — and
 * the same for `plays`, empty or not.
 *
 * <a id="structure-pas-vocabulaire"></a>
 * **The STRUCTURE is refused here, the VOCABULARY is left to the reader.** A Play reference must be an
 * object `{id, version, role}` with a string, an integer and a string; whether the role is one of the
 * closed five, or the id a known slug, is {@see \App\Plugin\Riftbound\Game\Decision\Playbook\PlaybookV2Parts}'s
 * to say when the file is read back, and the writer ↔ reader test proves the two agree. Repeating the
 * enum here would give it two owners.
 *
 * A v1 payload passes with its `formatVersion` checked and nothing else: the v1 is written exactly as
 * before, its 34 files are the proof.
 */
final readonly class RiftboundPlaybookV2Guard
{
    public const FORMAT_V1 = 1;

    public const FORMAT_V2 = 2;

    private const AVEU = 'none';

    /** @param array<string, mixed> $payload */
    public function assertWritable(string $slug, array $payload): void
    {
        $format = $payload['formatVersion'] ?? null;
        if ($format !== self::FORMAT_V1 && $format !== self::FORMAT_V2) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s": formatVersion %s is neither 1 nor 2; the writer writes those two only.',
                $slug,
                (string) json_encode($format),
            ));
        }
        if ($format === self::FORMAT_V1) {
            return;
        }

        $values = $payload['derivedFrom']['values'] ?? null;
        if (!\is_array($values)) {
            throw new InvalidArgumentException(sprintf('Playbook "%s": a v2 needs `derivedFrom.values`.', $slug));
        }

        $this->assertEntries($slug, $payload['entries'] ?? null);
        $this->assertDeckValues($slug, $payload['deckValues'] ?? null, $values);
        $this->assertPlays($slug, $payload['plays'] ?? null, $values);
    }

    private function assertEntries(string $slug, mixed $entries): void
    {
        if (!\is_array($entries) || !array_is_list($entries) || $entries === []) {
            throw new InvalidArgumentException(sprintf('Playbook "%s": a v2 needs a non-empty `entries` list.', $slug));
        }

        foreach ($entries as $index => $entry) {
            if (!\is_array($entry) || \array_key_exists('against', $entry)) {
                throw new InvalidArgumentException(sprintf(
                    'Playbook "%s": entries[%d] is a v2 entry and carries `against` (or is not an object). The v2 '
                    . 'has no such key — the plan faced is a hypothesis of the Knowledge, not a playbook field.',
                    $slug,
                    $index,
                ));
            }
        }
    }

    /** @param array<mixed> $values */
    private function assertDeckValues(string $slug, mixed $deckValues, array $values): void
    {
        if (!\is_array($deckValues) || ($deckValues !== [] && array_is_list($deckValues))) {
            throw new InvalidArgumentException(sprintf('Playbook "%s": a v2 needs a `deckValues` object.', $slug));
        }

        $unknown = array_diff(array_keys($deckValues), DeckValues::KEYS);
        $missing = array_diff(DeckValues::KEYS, array_keys($deckValues));
        if ($unknown !== [] || $missing !== []) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s": `deckValues` must carry the seven deck values and nothing else (unknown: %s; '
                . 'missing: %s). An unmeasured value is written `null`, never left out.',
                $slug,
                implode(', ', $unknown) ?: '—',
                implode(', ', $missing) ?: '—',
            ));
        }

        foreach (DeckValues::KEYS as $key) {
            $this->assertProvenance($slug, $key, $values[$key] ?? null, $deckValues[$key] === null);
        }
    }

    /** @param array<mixed> $values */
    private function assertPlays(string $slug, mixed $plays, array $values): void
    {
        if (!\is_array($plays) || !array_is_list($plays)) {
            throw new InvalidArgumentException(sprintf('Playbook "%s": a v2 needs a `plays` list.', $slug));
        }

        foreach ($plays as $index => $play) {
            $shaped = \is_array($play) && \count($play) === 3
                && \is_string($play['id'] ?? null) && \is_int($play['version'] ?? null) && \is_string($play['role'] ?? null);
            if (!$shaped) {
                throw new InvalidArgumentException(sprintf(
                    'Playbook "%s": plays[%d] is not a Play reference `{id, version, role}`.',
                    $slug,
                    $index,
                ));
            }
        }

        $this->assertProvenance($slug, 'plays', $values['plays'] ?? null, $plays === []);
    }

    /**
     * The `derivedFrom.values.<key>` entry of a deck value or of `plays`: `{measure, derivation}`, and
     * `measure: none` exactly when the value is an avowal (`#aucune-valeur`).
     */
    private function assertProvenance(string $slug, string $key, mixed $entry, bool $avowed): void
    {
        $shaped = \is_array($entry) && \count($entry) === 2
            && \is_string($entry['measure'] ?? null) && $entry['measure'] !== ''
            && \is_string($entry['derivation'] ?? null) && $entry['derivation'] !== '';
        if (!$shaped) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s": `%s` has no `derivedFrom.values.%s` entry `{measure, derivation}`. The writer '
                . 'decides no value: the deriver states what founds it, or avows that nothing does.',
                $slug,
                $key,
                $key,
            ));
        }

        if (($entry['measure'] === self::AVEU) !== $avowed) {
            throw new InvalidArgumentException(sprintf(
                'Playbook "%s": `%s` is %s and its provenance says `measure: %s` — an avowal (`null`, or no Play) '
                . 'goes with `measure: none`, a value never does.',
                $slug,
                $key,
                $avowed ? 'an avowal' : 'a value',
                $entry['measure'],
            ));
        }
    }
}
