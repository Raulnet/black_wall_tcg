<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * The copy rules of a Cyberpunk deck — cyberpunk E4/2.3. A pure service: entries in, breaches out, no database.
 *
 * - **7.3.3** — « *Your main deck cannot include more than three (3) copies of a card with an identical name and
 *   subtitle combination (even if they have different card numbers).* » Copies are counted by `Name: Subtitle`
 *   (3.10.2), never by printing. **The sideboard counts with the main deck** ({@see self::COUNTED_SECTIONS}):
 *   the delivered reading A of the E4/2.3 ⚖️, three in all — the rulebook names the side deck once (1.7.1) and
 *   the FAQ never; reading B (three per section) would only change that constant.
 * - **7.3.1** — « *You cannot use multiple Legends with the same name.* » Among the Legends section, by NAME: the
 *   subtitle is not part of it (3.9.4), and a name joined by an ampersand is three names (3.9.3,
 *   « *Pilar & Rebecca* » is named « Pilar », « Rebecca » and « Pilar & Rebecca »). The same Legend twice
 *   shares its name too.
 * - **7.3.5** — a card that prints a restriction or an exception to these requirements: **none in the corpus nor the
 *   FAQ** (E4/2.3's survey, held by a test that reads every card's text). When one appears, it is an entry of a
 *   tracked list of the plugin, never a case in this code.
 */
final readonly class CyberpunkCopyLimit
{
    public const string RULE_COPIES = '7.3.3';
    public const string RULE_LEGEND_NAMES = '7.3.1';
    public const int MAX_COPIES = 3;

    /** Reading A of the E4/2.3 ⚖️: the sideboard's copies add to the main deck's. */
    public const array COUNTED_SECTIONS = [CyberpunkDeckSection::Main, CyberpunkDeckSection::Sideboard];

    /**
     * @param iterable<CyberpunkCopyEntry> $entries
     *
     * @return list<CyberpunkCopyViolation> the 7.3.1 breaches, then the 7.3.3 ones, each in the order first met
     */
    public function check(iterable $entries): array
    {
        $entries = is_array($entries) ? $entries : iterator_to_array($entries, false);

        return [...$this->legendNames($entries), ...$this->copies($entries)];
    }

    /**
     * @param array<CyberpunkCopyEntry> $entries
     *
     * @return list<CyberpunkCopyViolation>
     */
    private function copies(array $entries): array
    {
        $counts = [];
        foreach ($entries as $entry) {
            if (in_array($entry->section, self::COUNTED_SECTIONS, true)) {
                $key = $entry->displayName();
                $counts[$key] = ($counts[$key] ?? 0) + $entry->quantity;
            }
        }
        $violations = [];
        foreach ($counts as $key => $count) {
            if ($count > self::MAX_COPIES) {
                $violations[] = new CyberpunkCopyViolation(self::RULE_COPIES, $key, $count, self::MAX_COPIES, [$key]);
            }
        }

        return $violations;
    }

    /**
     * @param array<CyberpunkCopyEntry> $entries
     *
     * @return list<CyberpunkCopyViolation>
     */
    private function legendNames(array $entries): array
    {
        $byName = [];
        foreach ($entries as $entry) {
            if (CyberpunkDeckSection::Legends !== $entry->section) {
                continue;
            }
            foreach ($this->names($entry->name) as $name) {
                $byName[$name]['count'] = ($byName[$name]['count'] ?? 0) + $entry->quantity;
                $byName[$name]['cards'][$entry->displayName()] = true;
            }
        }
        $violations = [];
        foreach ($byName as $name => $legends) {
            if ($legends['count'] > 1) {
                $violations[] = new CyberpunkCopyViolation(
                    self::RULE_LEGEND_NAMES,
                    (string) $name,
                    $legends['count'],
                    1,
                    array_map('strval', array_keys($legends['cards'])),
                );
            }
        }

        return $violations;
    }

    /**
     * @return list<string> the names a card carries (3.9.3): both halves of an ampersand, and the whole
     */
    private function names(string $name): array
    {
        $parts = array_map('trim', explode('&', $name));

        return count($parts) > 1 ? [...$parts, $name] : [$name];
    }
}
