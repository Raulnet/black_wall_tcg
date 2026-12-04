<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;

/**
 * What a « See … » of the Cyberpunk TCG Comprehensive Rules can designate — the chapters and the subtitles,
 * numbered or not, with their titles — and how a target is resolved against them, WITHOUT any leniency.
 *
 * ```
 * 11.8 Draw                          a numbered target: the number designates, the name must be its title
 * 10 EFFECTS > Activated Effects     a chapter, then subtitles of THAT chapter
 * Ending an Attack                   a name alone: a chapter, or the one subtitle carrying it
 * ```
 *
 * The same reading as the « Renvois » table of `document/RULES_INDEX.md` (`tools/rules/cyberpunk/index-rulebook.py`,
 * `resolve()`), written again in PHP for the import — a test holds both to the same 70 targets. Titles compare
 * upper-cased with punctuation flattened — `Sell` is `SELL`, `Pending Resolution}` is `PENDING RESOLUTION` — and
 * nothing else is forgiven, neither a plural nor `&` for `and`. A number
 * and a name that disagree do not resolve, since choosing either would be guessing.
 *
 * **A subtitle with no number is found but designates no row** (ADR 0530): the reference comes back with
 * `SUBTITLE_WITH_NO_NUMBER`, no number, and the chapter and printed title it leads to (ADR 0535).
 */
final class CyberpunkRuleTargets
{
    private const NUMBERED = '/^(\d+(?:\.\d+)*)\s+(.+)$/u';
    private const PATH = '/\s*>\s*/u';

    /**
     * @param array<string, array{title: string, chapter: bool}> $numbers row number → normalised title
     * @param array<string, string> $chapters normalised title → chapter row number
     * @param array<string, array<string, string|null>> $subtitles chapter → title → number, first wins
     * @param array<string, array<string, string>> $printed chapter → title → the title as printed, first wins
     */
    private function __construct(
        private readonly array $numbers,
        private readonly array $chapters,
        private readonly array $subtitles,
        private readonly array $printed,
    ) {
    }

    public static function fromReading(CyberpunkRulebookReading $reading): self
    {
        $numbers = [];
        $chapters = [];
        foreach ($reading->result->rules as $rule) {
            if ($rule->kind === RuleKind::Section) {
                $numbers[$rule->ruleIndex] = ['title' => self::normalise((string) $rule->title), 'chapter' => true];
                $chapters[self::normalise((string) $rule->title)] = $rule->ruleIndex;
            }
        }

        $subtitles = [];
        $printed = [];
        foreach ($reading->subtitles as $subtitle) {
            $title = self::normalise($subtitle->title);
            if ($subtitle->number !== null) {
                $numbers[$subtitle->number] = ['title' => $title, 'chapter' => false];
            }
            if ($subtitle->chapter !== null && !array_key_exists($title, $subtitles[$subtitle->chapter] ?? [])) {
                $subtitles[$subtitle->chapter][$title] = $subtitle->number;
                $printed[$subtitle->chapter][$title] = $subtitle->title;
            }
        }

        return new self($numbers, $chapters, $subtitles, $printed);
    }

    /**
     * @param string $target one citation, whitespace collapsed, without `See` nor its final dot
     */
    public function resolve(string $target): CyberpunkRuleReference
    {
        if (preg_match(self::NUMBERED, $target, $numbered) === 1) {
            return $this->numbered($target, $numbered[1], $this->segments($numbered[2]));
        }

        $segments = $this->segments($target);
        if (count($segments) === 1) {
            return $this->named($target, $segments[0]);
        }

        $chapter = $this->chapters[$segments[0]] ?? null;

        return $chapter === null
            ? new CyberpunkRuleReference($target, null, CyberpunkRuleReference::NO_SUCH_CHAPTER)
            : $this->within($target, $chapter, array_slice($segments, 1));
    }

    /**
     * `11.8 Draw`, `10 EFFECTS > Pending Resolution`: the number designates, the name confirms.
     *
     * @param list<string> $segments
     */
    private function numbered(string $target, string $number, array $segments): CyberpunkRuleReference
    {
        $node = $this->numbers[$number] ?? null;

        return match (true) {
            $node === null => new CyberpunkRuleReference($target, null, CyberpunkRuleReference::NO_SUCH_NUMBER),
            $node['title'] !== $segments[0] => new CyberpunkRuleReference(
                $target,
                null,
                CyberpunkRuleReference::NAME_DISAGREES,
            ),
            count($segments) === 1 => new CyberpunkRuleReference($target, $number),
            !$node['chapter'] => new CyberpunkRuleReference(
                $target,
                null,
                CyberpunkRuleReference::PATH_UNDER_SUBTITLE,
            ),
            default => $this->within($target, $number, array_slice($segments, 1)),
        };
    }

    /**
     * A name alone: a chapter, or the ONE subtitle carrying it across the document.
     */
    private function named(string $target, string $name): CyberpunkRuleReference
    {
        if (isset($this->chapters[$name])) {
            return new CyberpunkRuleReference($target, $this->chapters[$name]);
        }

        $found = [];
        foreach ($this->subtitles as $chapter => $titles) {
            if (array_key_exists($name, $titles)) {
                $found[] = (string) $chapter;
            }
        }

        return match (count($found)) {
            0 => new CyberpunkRuleReference($target, null, CyberpunkRuleReference::NO_SUCH_TITLE),
            1 => $this->subtitle($target, $found[0], $name),
            default => new CyberpunkRuleReference($target, null, CyberpunkRuleReference::SEVERAL_TITLES),
        };
    }

    /**
     * The last segment of a path `CHAPTER > Subtitle`, each segment looked up in THAT chapter.
     *
     * @param list<string> $segments
     */
    private function within(string $target, string $chapter, array $segments): CyberpunkRuleReference
    {
        $title = null;
        foreach ($segments as $segment) {
            if (!array_key_exists($segment, $this->subtitles[$chapter] ?? [])) {
                return new CyberpunkRuleReference($target, null, CyberpunkRuleReference::NO_SUCH_SUBTITLE);
            }
            $title = $segment;
        }

        return $this->subtitle($target, $chapter, (string) $title);
    }

    /**
     * A subtitle found in its chapter: its row when it is numbered, otherwise the table-of-contents title itself —
     * its chapter and its title as printed (ADR 0535), never a row chosen in its place.
     */
    private function subtitle(string $target, string $chapter, string $title): CyberpunkRuleReference
    {
        $number = $this->subtitles[$chapter][$title] ?? null;

        return $number === null
            ? new CyberpunkRuleReference(
                $target,
                null,
                CyberpunkRuleReference::SUBTITLE_WITH_NO_NUMBER,
                $chapter,
                $this->printed[$chapter][$title] ?? $title,
            )
            : new CyberpunkRuleReference($target, $number);
    }

    /**
     * @return list<string>
     */
    private function segments(string $path): array
    {
        return array_map(self::normalise(...), preg_split(self::PATH, $path) ?: [$path]);
    }

    /**
     * Upper-cased, every run of characters other than a letter or a digit flattened to one space: case and
     * punctuation carry no information in a citation of this document, the rest does.
     */
    private static function normalise(string $title): string
    {
        return trim((string) preg_replace('/[^A-Z0-9]+/', ' ', mb_strtoupper($title)));
    }
}
