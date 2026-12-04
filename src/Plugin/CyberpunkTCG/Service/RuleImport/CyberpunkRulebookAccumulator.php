<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\ParsedRule;
use App\Core\Rule\Import\RulebookParseResult;

/**
 * The state of one pass of `CyberpunkRulebookParser` — rows, traces and counts, filled line by line.
 *
 * Not a service: the parser makes a new one per document, so that two parses never share a row.
 */
final class CyberpunkRulebookAccumulator
{
    /** @var list<ParsedRule> */
    private array $rules = [];

    /** @var array<string, true> */
    private array $known = [];

    /** @var list<array{line: int, content: string}> */
    private array $unrecognised = [];

    private CyberpunkSubtitleOutline $outline;

    /** @var array<string, int> */
    private array $forms;

    private int $prose = 0;

    private ?string $version = null;

    /** Whether the last non-blank line was a rule, which an `EXAMPLE:` or `TIP:` may then join. */
    private bool $afterRule = false;

    public function __construct()
    {
        $this->outline = new CyberpunkSubtitleOutline();
        $this->forms = array_fill_keys(array_map(
            static fn (CyberpunkLineForm $form): string => $form->value,
            CyberpunkLineForm::cases(),
        ), 0);
    }

    public function count(CyberpunkLineForm $form): void
    {
        ++$this->forms[$form->value];

        if ($form !== CyberpunkLineForm::Blank && $form !== CyberpunkLineForm::Annotation) {
            $this->afterRule = $form === CyberpunkLineForm::Rule;
        }
    }

    /** The unnumbered subtitle the next row is printed under — see `CyberpunkSubtitleOutline::heading()`. */
    public function heading(): ?string
    {
        return $this->outline->heading();
    }

    public function position(): int
    {
        return count($this->rules);
    }

    /**
     * A row, in document order. One whose number was already printed, or whose parent was not printed above it, is
     * kept — its text is not lost — and ALSO listed with its line, its place in the hierarchy being what could not
     * be read.
     */
    public function add(ParsedRule $entry, string $line): void
    {
        $problem = match (true) {
            isset($this->known[$entry->ruleIndex]) => sprintf(
                'duplicate %s: already printed above',
                $entry->ruleIndex,
            ),
            $entry->parentIndex !== null && !isset($this->known[$entry->parentIndex]) => sprintf(
                'orphan %s: parent %s is not printed above it',
                $entry->ruleIndex,
                $entry->parentIndex,
            ),
            default => null,
        };

        if ($problem !== null) {
            $this->unclassified($entry->sourceLine, $problem . ' — ' . $line);
        }

        $this->known[$entry->ruleIndex] = true;
        $this->rules[] = $entry;
        $this->outline($entry);
    }

    /**
     * A subtitle with no number is not a row — the Core keys a row by its number, and none is printed. It is counted
     * as prose for the Core, and it is an entry of the outline: the rules that follow it are listed under it, and
     * carry its title as their `heading` (ADR 0531).
     */
    public function bareSubtitle(int $line, string $title): void
    {
        ++$this->prose;
        $this->outline->group($line, $title);
    }

    public function prose(): void
    {
        ++$this->prose;
    }

    /** The revision, as written; a second one is not a revision of the same document and is reported. */
    public function revision(string $version, int $line, string $content): void
    {
        if ($this->version !== null) {
            $this->unclassified($line, 'second revision — ' . $content);

            return;
        }

        $this->version = $version;
    }

    /**
     * The `EXAMPLE:` or `TIP:` line joins the rule printed just above it; with no rule there, it is reported.
     */
    public function annotate(CyberpunkRuleEntries $entries, string $annotation, int $line): void
    {
        $last = array_key_last($this->rules);

        if (!$this->afterRule || $last === null || $this->rules[$last]->kind !== RuleKind::Rule) {
            $this->unclassified($line, $annotation);

            return;
        }

        $this->rules[$last] = $entries->annotated($this->rules[$last], $annotation);
    }

    public function unclassified(int $line, string $content): void
    {
        $this->unrecognised[] = ['line' => $line, 'content' => $content];
    }

    public function reading(): CyberpunkRulebookReading
    {
        return new CyberpunkRulebookReading(
            new RulebookParseResult($this->rules, $this->unrecognised, $this->prose, $this->version),
            $this->forms,
            $this->outline->subtitles(),
            $this->outline->subtitleOf(),
        );
    }

    private function outline(ParsedRule $entry): void
    {
        match (true) {
            $entry->kind === RuleKind::Section => $this->outline->chapter($entry->ruleIndex),
            $entry->title !== null => $this->outline->entry($entry->sourceLine, $entry->ruleIndex, $entry->title),
            default => $this->outline->rule($entry->ruleIndex),
        };
    }
}
