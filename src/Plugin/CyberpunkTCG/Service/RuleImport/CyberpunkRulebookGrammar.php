<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

/**
 * What one line of the Cyberpunk TCG Comprehensive Rules IS — the grammar of the document, and nothing else.
 *
 * Written for this document alone (ADR 0064): every number is followed by a SPACE, never a dot, which is the
 * difference with the two numbered-markdown rulebooks of this repository. The patterns are tried in the order of
 * `FORMS`, and the first that matches decides — a revision before a chapter (both are `##`), a numbered subtitle
 * before a bare one (both are `#####`).
 */
final class CyberpunkRulebookGrammar
{
    /**
     * The revision as the document prints it, at chapter rank: `## NOV 17, 2026`. Captured AS WRITTEN and never
     * normalised into a date (⚖️ 4 of cyberpunk E0/2.1, reading A — ADR 0085).
     */
    private const REVISION = '/^## ([A-Z]{3} \d{1,2}, \d{4})$/u';

    /**
     * @var array<string, string> form value → pattern, tried in this order
     */
    private const FORMS = [
        'document_title' => '/^# (.+)$/u',
        'revision' => self::REVISION,
        'chapter' => '/^## (\d+) (.+)$/u',
        'numbered_subtitle' => '/^#{2,6} (\d+(?:\.\d+)+) (.+)$/u',
        'bare_subtitle' => '/^#{2,6} (.+)$/u',
        'rule' => '/^(\d+(?:\.\d+)+) (.+)$/u',
        'annotation' => '/^((?:EXAMPLE|TIP):\s*\S.*)$/u',
    ];

    /**
     * The form of one trimmed line, and what its pattern captured.
     *
     * @return array{CyberpunkLineForm, list<string>}
     */
    public function classify(string $line): array
    {
        if ($line === '') {
            return [CyberpunkLineForm::Blank, []];
        }

        foreach (self::FORMS as $form => $pattern) {
            if (preg_match($pattern, $line, $matches) === 1) {
                return [CyberpunkLineForm::from($form), array_slice($matches, 1)];
            }
        }

        return [CyberpunkLineForm::Unclassified, []];
    }

    /**
     * A chapter's number in the database: `01` → `1`.
     *
     * ⚖️ 1 of cyberpunk E0/2.1, reading A: the chapter is the first segment of its rules (`1.10` lives in `## 01`),
     * so its row is numbered as its rules are, without the zero the heading prints. Reading B — `01` as printed —
     * is this one line returning `$printed`.
     */
    public function chapterIndex(string $printed): string
    {
        return (string) (int) $printed;
    }
}
