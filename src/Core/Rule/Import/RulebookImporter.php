<?php

declare(strict_types=1);

namespace App\Core\Rule\Import;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use App\Core\Rule\Entity\GameRuleText;
use App\Repository\GameRuleRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Writes a parsed rulebook into `game_rules` / `game_rule_texts`.
 *
 * Idempotent: re-running updates in place and drops what left the document, so the import
 * can be replayed after every rulebook revision without a manual cleanup — the same
 * contract as the card and deck importers.
 *
 * **One locale is the reference, the others only translate.** The reference import (English,
 * for Riftbound) owns the structure: which numbers exist, how they nest, what cites what.
 * A translation import attaches text to numbers that already exist and creates nothing —
 * an index it cannot match is reported, not invented. This is not defensive coding, it is
 * the shape of the data: the French document translates an older revision (2 045 rule lines
 * against 2 332), so letting it write structure would mean the hierarchy depends on which
 * import ran last.
 */
final class RulebookImporter
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GameRuleRepository $ruleRepository,
    ) {
    }

    /**
     * The parser is an argument and not a constructor dependency: one importer serves the
     * three rulebooks of this repository, which are two different document formats. Injecting
     * one parser would have meant one importer per format, and the importer knows nothing
     * about formats — it consumes `ParsedRule` and writes rows.
     *
     * The reference extractor is an argument for the same reason: how a rule cites another is
     * the document's grammar, so the command of the game passes it (ADR 0181).
     *
     * @param bool $reference true for the locale that owns the structure
     */
    public function import(
        RulebookParserInterface $parser,
        RuleReferenceExtractorInterface $references,
        string $contents,
        Game $game,
        string $locale,
        bool $reference,
    ): RulebookImportReport {
        $parsed = $parser->parse($contents);

        $report = new RulebookImportReport();
        $report->unrecognisedLines = $parsed->unrecognised;
        $report->proseLines = $parsed->prose;
        $report->version = $parsed->version;

        // Which revision the database serves is established by the authoritative document and
        // by nothing else — a translation of an older revision would otherwise overwrite the
        // answer with its own date, and which import ran last would decide it. The locale that
        // owns the structure is the same kind of answer, with the same single writer (ADR 0180).
        if ($reference) {
            $game->setRulesVersion($parsed->version);
            $game->setRulesLocale($locale);
        }

        $known = $this->existingRules($game);
        $seen = [];

        foreach ($parsed->rules as $entry) {
            $rule = $known[$entry->ruleIndex] ?? null;

            if ($rule === null && !$reference) {
                $report->unmatchedIndexes[] = $entry->ruleIndex;

                continue;
            }

            if ($rule === null) {
                $rule = (new GameRule())->setGame($game)->setRuleIndex($entry->ruleIndex);
                $this->entityManager->persist($rule);
                $known[$entry->ruleIndex] = $rule;
                ++$report->rulesCreated;
            } elseif ($reference) {
                ++$report->rulesUpdated;
            }

            if ($reference) {
                $this->applyStructure($rule, $entry);
            }

            $this->upsertText($rule, $entry, $locale, $report);
            $seen[$entry->ruleIndex] = true;
        }

        if ($reference) {
            $this->applyReferences($references, $parsed->rules, $known, $report);
            $this->applyHeadingReferences($references, $parsed->rules, $known, $report);
        }

        $this->prune($known, $seen, $locale, $reference, $report);

        return $report;
    }

    /**
     * @return array<string, GameRule>
     */
    private function existingRules(Game $game): array
    {
        $byIndex = [];
        foreach ($this->ruleRepository->findBy(['game' => $game]) as $rule) {
            $byIndex[(string) $rule->getRuleIndex()] = $rule;
        }

        return $byIndex;
    }

    private function applyStructure(GameRule $rule, ParsedRule $entry): void
    {
        $rule
            ->setKind($entry->kind)
            ->setDepth($entry->depth)
            ->setPosition($entry->position)
            ->setParentIndex($entry->parentIndex)
            ->setSectionIndex($entry->sectionIndex)
            ->setPartIndex($entry->partIndex)
            // Written on every reference import, null included: a heading the document no longer prints leaves.
            ->setHeading($entry->heading)
        ;
    }

    private function upsertText(
        GameRule $rule,
        ParsedRule $entry,
        string $locale,
        RulebookImportReport $report,
    ): void {
        $text = $rule->getText($locale);

        if ($text === null) {
            $text = (new GameRuleText())->setLocale($locale);
            $rule->addText($text);
            $this->entityManager->persist($text);
            ++$report->textsCreated;
        } else {
            ++$report->textsUpdated;
        }

        $text->setText($entry->text)->setTitle($entry->title);
    }

    /**
     * Resolves the cross-references both ways, once the whole corpus is known.
     *
     * A second pass and not a step of the first: a rule routinely cites one printed after
     * it, so half the targets do not exist yet while the document is being read.
     *
     * @param list<ParsedRule> $entries
     * @param array<string, GameRule> $known
     */
    private function applyReferences(
        RuleReferenceExtractorInterface $references,
        array $entries,
        array $known,
        RulebookImportReport $report,
    ): void {
        $incoming = [];

        foreach ($entries as $entry) {
            $resolved = [];

            foreach ($references->extract($entry->text) as $target) {
                // A rule restating its own number ("as described in rule 349" inside 349)
                // is not a link anywhere: rendered, it would be a citation pointing at the
                // paragraph the reader is already on.
                if ($target === $entry->ruleIndex) {
                    continue;
                }

                if (!isset($known[$target])) {
                    $report->danglingReferences[] = ['from' => $entry->ruleIndex, 'to' => $target];

                    continue;
                }

                $resolved[] = $target;
                $incoming[$target][] = $entry->ruleIndex;
                ++$report->referencesResolved;
            }

            $known[$entry->ruleIndex]->setOutgoingRefs($resolved);
        }

        foreach ($known as $index => $rule) {
            $rule->setIncomingRefs(array_values(array_unique($incoming[$index] ?? [])));
        }
    }

    /**
     * The citations of an unnumbered table-of-contents title (ADR 0535), when the extractor reads any.
     *
     * A title resolves when a row of the cited section carries it (`ParsedRule::$heading`, ADR 0531) — the pair,
     * never the title alone, since one title may open two sections. Unresolved, it is reported dangling with its
     * printed citation, like a number no row carries. Written on every reference import, an empty list included, so
     * a citation the document no longer prints leaves.
     *
     * @param list<ParsedRule> $entries
     * @param array<string, GameRule> $known
     */
    private function applyHeadingReferences(
        RuleReferenceExtractorInterface $references,
        array $entries,
        array $known,
        RulebookImportReport $report,
    ): void {
        $titles = [];
        foreach ($entries as $entry) {
            if ($entry->heading !== null && $entry->sectionIndex !== null) {
                $titles[$entry->sectionIndex][$entry->heading] = true;
            }
        }

        foreach ($entries as $entry) {
            $resolved = [];
            $cited = $references instanceof RuleHeadingReferenceExtractorInterface
                ? $references->extractHeadings($entry->text)
                : [];

            foreach ($cited as $target) {
                if (!isset($titles[$target->sectionIndex][$target->heading])) {
                    $report->danglingReferences[] = ['from' => $entry->ruleIndex, 'to' => $target->citation];

                    continue;
                }

                $resolved[] = [
                    'section' => $target->sectionIndex,
                    'heading' => $target->heading,
                    'citation' => $target->citation,
                ];
                ++$report->headingReferencesResolved;
            }

            $known[$entry->ruleIndex]->setHeadingRefs($resolved);
        }
    }

    /**
     * Drops what the document no longer prints.
     *
     * A reference import removes the whole rule — number, structure and every translation of
     * it — because the authoritative document decides what exists. A translation import only
     * removes its own language's text, leaving the rule and the other locales alone.
     *
     * @param array<string, GameRule> $known
     * @param array<string, true> $seen
     */
    private function prune(
        array $known,
        array $seen,
        string $locale,
        bool $reference,
        RulebookImportReport $report,
    ): void {
        foreach ($known as $index => $rule) {
            if (isset($seen[$index])) {
                continue;
            }

            if ($reference) {
                $this->entityManager->remove($rule);
                ++$report->removed;

                continue;
            }

            $text = $rule->getText($locale);
            if ($text !== null) {
                $rule->getTexts()->removeElement($text);
                $this->entityManager->remove($text);
                ++$report->removed;
            }
        }
    }
}
