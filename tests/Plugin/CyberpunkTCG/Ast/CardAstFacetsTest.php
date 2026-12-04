<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Ast;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstCorpus;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstFacets;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardFacets;
use PHPUnit\Framework\TestCase;

/**
 * The AST facets `/cards` filters on (cyberpunk E2/5.1, E2/5.3): a pure function of the artifact, the same whether the
 * artifact is written by `ast:generate` or compiled in memory by the import, and in agreement with what the corpus
 * already reads in the English text — every braced term is either a keyword the card CARRIES or an effect on a
 * keyword (ADR 0549).
 */
final class CardAstFacetsTest extends TestCase
{
    private const ROOT = __DIR__.'/../../../..';

    /**
     * The (card, keyword) pairs the keyword filter no longer returns since ADR 0549: the card names the keyword without
     * carrying it, and finds it in « what the card does » instead. Published in the task's measurements (5.3).
     */
    private const NAMED_NOT_CARRIED = [
        'arasaka-emergency-radioport' => ['go_solo'],
        'goro-takemura-vengeful-bodyguard' => ['blocker'],
        'nocturne-op55-n1' => ['go_solo'],
        'riot-shield' => ['go_solo'],
        'valentino-guerrera' => ['blocker'],
        'valentino-street-racer' => ['adrenaline'],
    ];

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

    /**
     * ADR 0549: a card carries a keyword it has at the head of a line or gives itself (« this Unit has {Adrenaline} »,
     * even under a condition); every other mention — given to another, targeted, tested, its cost changed, its use
     * awaited — is an effect on that keyword, among the verbs. Both at once when the card does both.
     */
    public function testACardCarriesAKeywordItHasAtTheHeadOfALineOrGivesItself(): void
    {
        $this_ = ['ref' => 'this', 'types' => ['unit']];
        $line = static fn (array ...$effects): array => ['genre' => 'persistent', 'status' => 'read', 'ability' => [
            'triggers' => [], 'quick' => false, 'cost' => null, 'effects' => $effects,
        ]];
        $facets = static fn (array ...$lines): array => CyberpunkAstFacets::of(['lines' => $lines]);

        $selfHas = ['kind' => 'instruction', 'verb' => 'have', 'actor' => $this_, 'keyword' => 'adrenaline',
            'condition' => ['kind' => 'condition', 'test' => 'control_more']];
        self::assertSame(['adrenaline'], $facets($line($selfHas))['astKeywords'], 'it gives itself, conditionally');
        self::assertSame(['have'], $facets($line($selfHas))['astVerbs']);

        $giveOther = ['kind' => 'instruction', 'verb' => 'give', 'target' => ['quantifier' => 'a'],
            'keyword' => 'blocker'];
        self::assertSame([], $facets($line($giveOther))['astKeywords']);
        self::assertSame(['give', 'on_blocker'], $facets($line($giveOther))['astVerbs']);

        $giveSelf = ['kind' => 'instruction', 'verb' => 'give', 'target' => $this_, 'keyword' => 'go_solo'];
        self::assertSame(['go_solo'], $facets($line($giveSelf))['astKeywords']);

        $filter = ['kind' => 'instruction', 'verb' => 'attack', 'target' => ['filters' => [['keyword' => 'blocker']]]];
        $cost = ['kind' => 'instruction', 'verb' => 'use', 'keyword' => 'go_solo', 'costChange' => ['value' => 2]];
        self::assertSame([], $facets($line($filter, $cost))['astKeywords']);
        self::assertSame(['attack', 'on_blocker', 'on_go_solo', 'use'], $facets($line($filter, $cost))['astVerbs']);

        $carriesAndReacts = [
            ['genre' => 'keyword', 'status' => 'read', 'keywords' => ['blocker']],
            ['genre' => 'triggered', 'status' => 'read', 'ability' => ['triggers' => [
                ['kind' => 'text', 'event' => ['kind' => 'event', 'verbs' => ['use'], 'keyword' => 'blocker']],
            ], 'effects' => [['kind' => 'instruction', 'verb' => 'discard']]]],
        ];
        self::assertSame(['blocker'], $facets(...$carriesAndReacts)['astKeywords']);
        self::assertSame(['discard', 'on_blocker'], $facets(...$carriesAndReacts)['astVerbs'], 'in both filters');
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
     * Every braced term of the English text (`text_keywords`, ADR 0503) is, on every card, a keyword the card carries
     * or an effect on that keyword — nothing the text prints is lost, nothing is invented; and the pairs that moved
     * from the first to the second are exactly the ones the task publishes.
     */
    public function testEveryBracedTermIsCarriedOrAnEffectOnAKeyword(): void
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
        $verbs = [];
        $namedNotCarried = [];
        foreach ($corpus['cards'] as $card) {
            $expected = array_map(static fn (string $term): string => $idOf[$term], $card['text_keywords']);
            sort($expected);
            $carried = $facets[$card['id']]['astKeywords'];
            $effects = array_values(array_filter(array_map(
                CyberpunkAstFacets::keywordOf(...),
                $facets[$card['id']]['astVerbs'],
            )));
            $named = array_values(array_unique([...$carried, ...$effects]));
            sort($named);
            self::assertSame($expected, $named, $card['slug']);
            $notCarried = array_values(array_diff($effects, $carried));
            if ($notCarried !== []) {
                $namedNotCarried[$card['slug']] = $notCarried;
            }
            foreach ($facets[$card['id']]['astVerbs'] as $verb) {
                if (CyberpunkAstFacets::keywordOf($verb) === null) {
                    $verbs[$verb] = true;
                }
            }
        }
        ksort($namedNotCarried);

        self::assertSame(self::NAMED_NOT_CARRIED, $namedNotCarried);
        self::assertCount(36, $verbs);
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
