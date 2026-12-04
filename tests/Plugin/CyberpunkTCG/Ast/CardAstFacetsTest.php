<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Ast;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstCorpus;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstFacets;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardFacets;
use PHPUnit\Framework\TestCase;

/**
 * The AST facets `/cards` filters on (cyberpunk E2/5.1): a pure function of the artifact, the same whether the
 * artifact is written by `ast:generate` or compiled in memory by the import, and in agreement with what the corpus
 * already reads in the English text.
 */
final class CardAstFacetsTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';

    public function testTheFacetsOfAnArtifactAreReadWhereverItNamesThem(): void
    {
        $artifact = ['lines' => [
            ['genre' => 'activated', 'status' => 'read', 'ability' => [
                'triggers' => [['kind' => 'keyword', 'keyword' => 'play']],
                'quick' => true,
                'cost' => ['eddies' => null, 'spend' => true, 'text' => '{Spend}'],
                'effects' => [
                    ['kind' => 'instruction', 'verb' => 'draw'],
                    ['kind' => 'choice', 'options' => [[['kind' => 'instruction', 'verb' => 'defeat']]]],
                    ['kind' => 'instruction', 'verb' => 'draw'],
                ],
            ]],
            ['genre' => 'keyword', 'status' => 'read', 'keywords' => ['blocker']],
            ['genre' => 'flavour', 'status' => 'not_ability'],
            ['genre' => 'equip_reminder', 'status' => 'not_ability'],
        ]];

        self::assertSame([
            'astKeywords' => ['blocker', 'play', 'quick', 'spend'],
            'astGenres' => ['activated', 'keyword'],
            'astVerbs' => ['defeat', 'draw'],
        ], CyberpunkAstFacets::of($artifact));
        self::assertSame(
            ['astKeywords' => [], 'astGenres' => [], 'astVerbs' => []],
            CyberpunkAstFacets::of(['lines' => []]),
        );
    }

    public function testTheImportDerivesTheFacetsOfTheWrittenArtifact(): void
    {
        $corpus = self::corpus();
        $imported = (new CyberpunkCardFacets(self::ROOT))->of($corpus);
        $ids = [];
        foreach ($corpus['cards'] as $card) {
            $ids[$card['slug']] = $card['id'];
        }

        $written = (new CyberpunkAstRun(self::ROOT, new CyberpunkAstCorpus()))->compile();
        self::assertCount(154, $written);
        foreach ($written as ['card' => $card, 'artifact' => $artifact]) {
            self::assertSame(CyberpunkAstFacets::of($artifact), $imported[$ids[$card->slug]], $card->slug);
        }
    }

    /**
     * The keyword facet and `text_keywords` (ADR 0503, every braced term of the English text) say the same thing on
     * every card: the AST reads the nine braced terms of its dictionary where the corpus reads them in the text.
     */
    public function testTheKeywordFacetAgreesWithTheBracedTermsOfTheText(): void
    {
        $dictionary = json_decode(
            (string) file_get_contents(self::ROOT.'/src/Plugin/CyberpunkTCG/Resources/Dictionary/keywords.json'),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
        $idOf = [];
        foreach ($dictionary['keywords'] as $entry) {
            $idOf[trim($entry['printed'], '{}')] = $entry['id'];
        }
        $corpus = self::corpus();
        $facets = (new CyberpunkCardFacets(self::ROOT))->of($corpus);
        $counts = ['keywords' => [], 'verbs' => []];
        foreach ($corpus['cards'] as $card) {
            $expected = array_map(static fn (string $term): string => $idOf[$term], $card['text_keywords']);
            sort($expected);
            self::assertSame($expected, $facets[$card['id']]['astKeywords'], $card['slug']);
            foreach ($facets[$card['id']]['astKeywords'] as $keyword) {
                $counts['keywords'][$keyword] = true;
            }
            foreach ($facets[$card['id']]['astVerbs'] as $verb) {
                $counts['verbs'][$verb] = true;
            }
        }

        self::assertCount(9, $counts['keywords']);
        self::assertCount(36, $counts['verbs']);
    }

    /** @return array{cards: list<array{id: string, slug: string, text_keywords: list<string>}>} */
    private static function corpus(): array
    {
        return json_decode(
            (string) file_get_contents(self::ROOT.'/src/Plugin/CyberpunkTCG/Cards/cards.json'),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
    }
}
