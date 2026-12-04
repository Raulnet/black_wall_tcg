<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

/**
 * Which subtitle each rule lives under — ADR 0530: a subtitle, numbered or not, is a table-of-contents title that
 * encompasses the list of rules following it, so that they index under it.
 *
 * **Two levels, by a rule of the document's order and nothing else**: the PDF tags every subtitle at the same level
 * (`H3`) and the conversion writes them all `#####`, so no typography tells a group from its member. The outline is
 * therefore mechanical:
 *
 * - a subtitle with no number opens a group, closing whatever was open in its chapter;
 * - a numbered subtitle opens an entry NESTED in the group open in its chapter, if any (`11.8 DRAW` in
 *   `GAME ACTIONS`, `3.9 NAME` in `CARD DATA`), closing the previous numbered one;
 * - a chapter closes both — the rules of a chapter before its first subtitle live under none;
 * - a rule lives under the innermost subtitle open, every depth included (`3.9.1.1` under `3.9`).
 */
final class CyberpunkSubtitleOutline
{
    /**
     * @var array<int, array{
     *     number: ?string,
     *     title: string,
     *     chapter: ?string,
     *     parent: ?int,
     *     rules: list<string>,
     *     children: list<int>,
     * }>
     */
    private array $subtitles = [];

    /** @var array<string, int|null> */
    private array $subtitleOf = [];

    private ?string $chapter = null;

    private ?int $group = null;

    private ?int $entry = null;

    public function chapter(string $index): void
    {
        $this->chapter = $index;
        $this->group = null;
        $this->entry = null;
    }

    public function group(int $line, string $title): void
    {
        $this->open($line, null, $title, null);
        $this->group = $line;
        $this->entry = null;
    }

    public function entry(int $line, string $number, string $title): void
    {
        $this->subtitleOf[$number] = $this->group;
        $this->open($line, $number, $title, $this->group);

        if ($this->group !== null) {
            $this->subtitles[$this->group]['children'][] = $line;
        }

        $this->entry = $line;
    }

    public function rule(string $number): void
    {
        $under = $this->entry ?? $this->group;
        $this->subtitleOf[$number] = $under;

        if ($under !== null) {
            $this->subtitles[$under]['rules'][] = $number;
        }
    }

    /**
     * The title of the subtitle with no number open in the chapter — what a row printed now is filed under in the
     * database (`ParsedRule::$heading`, ADR 0531), a numbered subtitle and its rules alike; null under none.
     */
    public function heading(): ?string
    {
        return $this->group === null ? null : $this->subtitles[$this->group]['title'];
    }

    /**
     * @return list<CyberpunkRuleSubtitle> in document order
     */
    public function subtitles(): array
    {
        $outline = [];
        foreach ($this->subtitles as $line => $subtitle) {
            $outline[] = new CyberpunkRuleSubtitle(
                $line,
                $subtitle['number'],
                $subtitle['title'],
                $subtitle['chapter'],
                $subtitle['parent'],
                $subtitle['rules'],
                $subtitle['children'],
            );
        }

        return $outline;
    }

    /**
     * Every Rule row's subtitle, by line — a numbered subtitle's own entry is the group it is nested in.
     *
     * @return array<string, int|null> rule number → subtitle line, null when it lives under none
     */
    public function subtitleOf(): array
    {
        return $this->subtitleOf;
    }

    private function open(int $line, ?string $number, string $title, ?int $parent): void
    {
        $this->subtitles[$line] = [
            'number' => $number,
            'title' => $title,
            'chapter' => $this->chapter,
            'parent' => $parent,
            'rules' => [],
            'children' => [],
        ];
    }
}
