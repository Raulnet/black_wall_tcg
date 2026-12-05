<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * Reads the text of a Cyberpunk deck list — cyberpunk E4/2.1, the format written in `document/deck/README.md`.
 *
 * A pure service: a string in, a {@see CyberpunkDeckList} out, no database, no corpus, no network. Resolving a name to
 * a card, and checking a card's type against its section (rule 7.3), is the importer's job (E4/3.2).
 *
 * Each line, trimmed, is one of:
 *
 * - **blank** — ignored;
 * - **`# name`** — the title, when it is the first non-blank line; a later `#` line is refused;
 * - **`// Word (count)`** — a heading, the word one of {@see CyberpunkDeckSection::headings()} in any case, the count
 *   optional; a single unknown word is refused (`// Eddies (5)`), a known word with anything but `(integer)` after it
 *   is refused (`// Units 15`), and any other `//` line is a **comment**, ignored (`// sided in against Gigs`);
 * - **`quantity Name`** or **`quantity Name: Subtitle`** — a card line, under the heading above it; the name is split
 *   on its first colon, the corpus printing none in a name or a subtitle.
 *
 * A heading's printed count is compared with the count read under it and the gap is REPORTED, never refused
 * ({@see CyberpunkDeckList::countGaps()}).
 */
final readonly class CyberpunkDeckListParser
{
    private const string HEADING = '/^(?<word>\p{L}+)\s*(?:\((?<count>[^)]*)\))?$/u';
    private const string WORD = '/^(?<word>\p{L}+)/u';

    public function parse(string $text): CyberpunkDeckList
    {
        $lines = $this->lines($text);
        $builder = new CyberpunkDeckListBuilder();
        foreach ($lines as $index => $raw) {
            $this->read($builder, $index + 1, trim($raw));
        }

        return $builder->build(count($lines));
    }

    /**
     * @return list<string> the lines of the text, a byte-order mark dropped and a final line break not counted
     */
    private function lines(string $text): array
    {
        $text = (string) preg_replace('/^\x{FEFF}/u', '', $text);
        if ('' === $text) {
            return [];
        }
        $lines = (array) preg_split('/\R/u', $text);
        if (count($lines) > 1 && '' === end($lines)) {
            array_pop($lines);
        }

        return array_map('strval', $lines);
    }

    private function read(CyberpunkDeckListBuilder $builder, int $number, string $line): void
    {
        if ('' === $line) {
            $builder->ignore($number, 'blank');
        } elseif (str_starts_with($line, '//')) {
            $this->heading($builder, $number, $line);
        } elseif (str_starts_with($line, '#')) {
            $this->title($builder, $number, $line);
        } else {
            $this->card($builder, $number, $line);
        }
    }

    private function title(CyberpunkDeckListBuilder $builder, int $number, string $line): void
    {
        $title = trim(substr($line, 1));
        if (!$builder->awaitsTitle()) {
            $builder->refuse($number, $line, CyberpunkDeckListRefusalReason::MisplacedTitle);
        } elseif ('' === $title) {
            $builder->refuse($number, $line, CyberpunkDeckListRefusalReason::EmptyTitle);
        } else {
            $builder->title($number, $title);
        }
    }

    private function heading(CyberpunkDeckListBuilder $builder, int $number, string $line): void
    {
        $rest = trim(substr($line, 2));
        if (1 !== preg_match(self::WORD, $rest, $word)) {
            $builder->ignore($number, 'comment');

            return;
        }
        $known = $this->known($word['word']);
        if (1 !== preg_match(self::HEADING, $rest, $match)) {
            null === $known
                ? $builder->ignore($number, 'comment')
                : $builder->refuse($number, $line, CyberpunkDeckListRefusalReason::MalformedHeading);

            return;
        }
        if (null === $known) {
            $builder->refuse($number, $line, CyberpunkDeckListRefusalReason::UnknownHeading);

            return;
        }
        $count = isset($match['count']) ? trim($match['count']) : null;
        if (null !== $count && !ctype_digit($count)) {
            $builder->refuse($number, $line, CyberpunkDeckListRefusalReason::MalformedHeading);

            return;
        }
        $builder->heading($number, $known[0], $known[1], null === $count ? null : (int) $count);
    }

    /**
     * @return array{string, CyberpunkDeckSection}|null the canonical heading word and its section, case-insensitive
     */
    private function known(string $word): ?array
    {
        foreach (CyberpunkDeckSection::cases() as $section) {
            foreach ($section->headings() as $heading) {
                if (0 === strcasecmp($heading, $word)) {
                    return [$heading, $section];
                }
            }
        }

        return null;
    }

    private function card(CyberpunkDeckListBuilder $builder, int $number, string $line): void
    {
        [$quantity, $rest] = array_pad(preg_split('/\s+/u', $line, 2) ?: [], 2, '');
        $reason = match (true) {
            ctype_digit($quantity) && 0 === (int) $quantity => CyberpunkDeckListRefusalReason::ZeroQuantity,
            ctype_digit($quantity) => null,
            1 === preg_match('/^\d/', $quantity) => CyberpunkDeckListRefusalReason::QuantityNotAnInteger,
            default => CyberpunkDeckListRefusalReason::MissingQuantity,
        };
        [$name, $subtitle] = $this->name($rest);
        if (null === $reason && '' === $name) {
            $reason = CyberpunkDeckListRefusalReason::MissingName;
        }
        if (null === $reason && !$builder->card($number, (int) $quantity, $name, $subtitle)) {
            $reason = CyberpunkDeckListRefusalReason::CardBeforeHeading;
        }
        if (null !== $reason) {
            $builder->refuse($number, $line, $reason);
        }
    }

    /**
     * @return array{string, ?string} the name and the subtitle; an empty side of a colon makes the name empty
     */
    private function name(string $text): array
    {
        if (!str_contains($text, ':')) {
            return [trim($text), null];
        }
        [$name, $subtitle] = explode(':', $text, 2);
        $name = trim($name);
        $subtitle = trim($subtitle);

        return '' === $name || '' === $subtitle ? ['', null] : [$name, $subtitle];
    }
}
