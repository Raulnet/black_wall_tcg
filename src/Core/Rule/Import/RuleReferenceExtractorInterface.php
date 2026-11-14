<?php

declare(strict_types=1);

namespace App\Core\Rule\Import;

/**
 * Finds the rules a rule's text cites.
 *
 * **The grammar of a citation belongs to the document, therefore to the plugin** (ADR 0181).
 * One rulebook writes `See rule 197. Locations` and numbers its rules with dots, another writes
 * `(Voir 9. Traitement des règles)` and numbers them with dashes: a pattern written for the
 * first reads nothing in the second, and the miss is silent — `0 resolved, 0 dangling`.
 *
 * The Core holds this contract and ONE default, `RuleReferenceExtractor`, which
 * `AbstractImportRulesCommand::referenceExtractor()` returns unless a plugin command declares its
 * own. That default is not a shared tool between games (ADR 0064): it is what the importer
 * did before the contract existed, kept so that no existing command changes behaviour.
 *
 * An implementation returns rule numbers exactly as the parser writes `ParsedRule::$ruleIndex`
 * — the importer resolves a citation by string equality, never by normalising it.
 */
interface RuleReferenceExtractorInterface
{
    /**
     * Cited indexes, in reading order, without duplicates.
     *
     * @return list<string>
     */
    public function extract(string $text): array;
}
