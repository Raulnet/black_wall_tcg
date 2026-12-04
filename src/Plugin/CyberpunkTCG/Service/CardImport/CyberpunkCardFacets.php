<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstCorpus;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstFacets;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkCardAstCompiler;

/**
 * The AST facets of every card of the corpus being imported (cyberpunk E2/5.1): each card's English text compiled by
 * the very compiler `cyberpunk:ast:generate` runs — the same pure function of the text and the dictionaries, so the
 * same artifact, built in memory rather than read from the gitignored `Resources/Knowledge/CardAst/`. The import
 * writes the result on every printing of the card, next to its other characteristics: derived, never typed in,
 * rewritten by each import, and loaded by `make db`, `make db-test` and `make db-e2e` without network or prior
 * `ast:generate`.
 */
final readonly class CyberpunkCardFacets
{
    public function __construct(private string $projectDir)
    {
    }

    /**
     * @param array<mixed> $corpus the corpus the importer reads (`cards`, each with its source `id`)
     * @return array<string, array{astKeywords: list<string>, astGenres: list<string>, astVerbs: list<string>}>
     *         keyed by the source card id
     */
    public function of(array $corpus): array
    {
        $directory = $this->projectDir.'/'.CyberpunkAstVocabulary::DIRECTORY;
        $verbs = json_decode((string) file_get_contents($directory.'/verbs.json'), true, 512, \JSON_THROW_ON_ERROR);
        $revision = \is_array($verbs) ? ($verbs['source']['revision'] ?? '?') : '?';
        $compiler = new CyberpunkCardAstCompiler(
            CyberpunkAstVocabulary::fromDirectory($directory),
            \is_string($revision) ? $revision : '?',
        );
        $facets = [];
        foreach (\is_array($corpus['cards'] ?? null) ? $corpus['cards'] : [] as $card) {
            if (\is_array($card) && \is_string($card['id'] ?? null)) {
                $facets[$card['id']] = CyberpunkAstFacets::of($compiler->compile(CyberpunkAstCorpus::card($card)));
            }
        }

        return $facets;
    }
}
