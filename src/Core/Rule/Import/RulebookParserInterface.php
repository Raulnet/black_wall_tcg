<?php

declare(strict_types=1);

namespace App\Core\Rule\Import;

/**
 * Turns one game's rulebook document into flat `ParsedRule` entries.
 *
 * **The contract that matters is not "parse the rules" but "account for every line."** A
 * rulebook is written outside this project and replaced wholesale at each revision, so the
 * failure mode of an implementation is never a crash — it is reading 2 300 lines out of
 * 2 484 and reporting success, leaving a browser that looks complete and has holes in it.
 * An implementation therefore reports what it could not classify (`RulebookParseResult`)
 * rather than skipping it.
 *
 * **One implementation per GAME, each in its own plugin — the Core holds this interface and
 * no parser** (ADR 0064: a plugin shares no tool with another, only the Core's contracts).
 * Four rulebooks, four formats, four implementations:
 *
 * | Document | Format | Implementation |
 * |---|---|---|
 * | Riftbound Core Rules | `## NNN.` headings, `NNN.x.y.` rules | `Plugin\Riftbound\…\RiftboundRulebookParser` |
 * | Cyberpunk TCG Comprehensive Rules | `## 01` chapters, `1.4.1 ` rules — a number then a SPACE | `Plugin\CyberpunkTCG\…\CyberpunkRulebookParser` |
 * | Magic Comprehensive Rules | plain text, `NNN.Ma` subrules, glossary | `Plugin\Magic\…\MagicRulebookParser` |
 * | One Piece Card Game Règles complètes (French) | `## N. Titre` chapters, `N.N.N. ` entries — dotted, though the PDF prints dashes | `Plugin\OnePieceCardGame\…\OnePieceRulebookParser` |
 *
 * Each row names its game and not a format: a parser named after a format is what invites a second
 * game to share it. All four are loaded by `make db`. A document whose subtitles carry no number
 * files a rule under its table-of-contents title (`ParsedRule::$heading`, ADR 0531) — Cyberpunk's
 * alone does today; the three others leave it null.
 *
 * Everything downstream — `RulebookImporter`, the entities, the browser — consumes
 * `ParsedRule` and knows nothing of any of this.
 */
interface RulebookParserInterface
{
    public function parse(string $contents): RulebookParseResult;
}
