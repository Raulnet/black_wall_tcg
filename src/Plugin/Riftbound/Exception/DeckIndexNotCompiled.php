<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * **Un index de deck que la compilation refuse d'écrire** (task E2/3.4) — levé par
 * `Service\Playbook\DeckIndexCompiler::compile()` quand ce dont l'index est la compilation manque. Un refus nommé,
 * jamais un index au mieux : **un index sans Playbook n'existe pas**, et un index dont une version manque ne
 * pourrait pas dire s'il est frais (`DeckIndexReader::readFresh()`, task 2.9).
 *
 * <a id="refus"></a>
 * ## La liste fermée des refus
 *
 * - `no_playbook` — le deck n'a pas de `{slug}.playbook.json` ;
 * - `no_playbook_version` — le Playbook ne porte pas de `derivedFrom.contentFingerprint` (`DeckPlaybook::$version`) ;
 * - `no_classification` — l'index général n'a pas de section `classification` (un index 1.2, ou aucun index) ;
 * - `no_deck` — aucun deck en base ne porte ce slug, alors que le Playbook existe ;
 * - `ambiguous_deck` — deux decks en base portent ce slug (`RiftboundDeckListParser::deckSlugFromName()`).
 */
final class DeckIndexNotCompiled extends RuntimeException
{
    public const NO_PLAYBOOK = 'no_playbook';
    public const NO_PLAYBOOK_VERSION = 'no_playbook_version';
    public const NO_CLASSIFICATION = 'no_classification';
    public const NO_DECK = 'no_deck';
    public const AMBIGUOUS_DECK = 'ambiguous_deck';

    private function __construct(string $message, public readonly string $refusal)
    {
        parent::__construct($message);
    }

    public static function noPlaybook(string $slug): self
    {
        return new self(sprintf(
            'Deck "%s" has no playbook: an index is never compiled without one (run riftbound:playbook:derive).',
            $slug,
        ), self::NO_PLAYBOOK);
    }

    public static function noPlaybookVersion(string $slug): self
    {
        return new self(sprintf(
            'The playbook of deck "%s" carries no derivedFrom.contentFingerprint: '
            . 'the index could not name its version.',
            $slug,
        ), self::NO_PLAYBOOK_VERSION);
    }

    public static function noClassification(string $slug): self
    {
        return new self(sprintf(
            'The interaction index has no classification section (schema 1.3) to compile deck "%s" against '
            . '(run riftbound:index:build).',
            $slug,
        ), self::NO_CLASSIFICATION);
    }

    public static function noDeck(string $slug): self
    {
        return new self(sprintf(
            'No deck in the database has the slug "%s", whose playbook exists (run make db).',
            $slug,
        ), self::NO_DECK);
    }

    /** @param list<string> $names */
    public static function ambiguousDeck(string $slug, array $names): self
    {
        return new self(sprintf(
            'Decks %s share the slug "%s": the index cannot say which list it compiles.',
            '"' . implode('", "', $names) . '"',
            $slug,
        ), self::AMBIGUOUS_DECK);
    }
}
