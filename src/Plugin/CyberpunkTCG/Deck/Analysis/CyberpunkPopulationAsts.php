<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstCorpus;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkCardAstCompiler;
use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * The CardAst of the cards of a deck, compiled IN MEMORY — cyberpunk E5/2.1, ADR 0584.
 *
 * The same way the import compiles them (`Service/CardImport/CyberpunkCardFacets`): each card's entry of the tracked
 * corpus `Cards/cards.json`, found by its source id (`CardCyberpunk::$sourceCardId`), read by
 * {@see CyberpunkAstCorpus::card()} and compiled by the plugin's compiler with the dictionaries of
 * `Resources/Dictionary/` — the same pure function, so the same artifact `cyberpunk:ast:generate` writes, without
 * reading it: no file of the gitignored `Resources/Knowledge/CardAst/` is opened. A card is compiled once, whatever
 * its printings, and only the cards asked for.
 */
final readonly class CyberpunkPopulationAsts
{
    public function __construct(private string $projectDir)
    {
    }

    /**
     * @param list<string> $cardIds source card ids
     *
     * @return array<string, array<string, mixed>> source card id => its CardAst
     *
     * @throws \RuntimeException when a card is not in the tracked corpus: the base no longer is its import
     */
    public function compile(array $cardIds): array
    {
        $entries = $this->entries();
        $compiler = $this->compiler();
        $asts = [];
        foreach (array_unique($cardIds) as $cardId) {
            if (!isset($entries[$cardId])) {
                throw new \RuntimeException(\sprintf(
                    'La carte « %s » n\'est pas dans le corpus suivi %s : la base n\'est plus son import.',
                    $cardId,
                    CyberpunkGame::CORPUS_PATH,
                ));
            }
            $asts[$cardId] = $compiler->compile(CyberpunkAstCorpus::card($entries[$cardId]));
        }

        return $asts;
    }

    /** @return array<string, array<mixed>> the corpus's cards by their source id */
    private function entries(): array
    {
        $path = $this->projectDir.'/'.CyberpunkGame::CORPUS_PATH;
        $corpus = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        $entries = [];
        foreach (\is_array($corpus) && \is_array($corpus['cards'] ?? null) ? $corpus['cards'] : [] as $card) {
            if (\is_array($card) && \is_string($card['id'] ?? null)) {
                $entries[$card['id']] = $card;
            }
        }

        return $entries;
    }

    /** The compiler as `CyberpunkCardFacets` builds it: the dictionaries and the revision `verbs.json` cites. */
    private function compiler(): CyberpunkCardAstCompiler
    {
        $directory = $this->projectDir.'/'.CyberpunkAstVocabulary::DIRECTORY;
        $verbs = json_decode((string) file_get_contents($directory.'/verbs.json'), true, 512, \JSON_THROW_ON_ERROR);
        $revision = \is_array($verbs) ? ($verbs['source']['revision'] ?? '?') : '?';

        return new CyberpunkCardAstCompiler(
            CyberpunkAstVocabulary::fromDirectory($directory),
            \is_string($revision) ? $revision : '?',
        );
    }
}
