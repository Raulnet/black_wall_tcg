<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkAstKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkKpiTable;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkTextKpi;
use App\Plugin\CyberpunkTCG\Query\CyberpunkFacetDictionary;
use PHPUnit\Framework\TestCase;

/**
 * `effect_groups`, `verbs`, `keywords`, `ast_status` and `cost_changes` on a main deck written by hand — cyberpunk
 * E5/2.7. Twenty cards: 3 that draw, 2 that carry `{Blocker}`, 1 that names `{Blocker}` without carrying it, 1 whose
 * CardAst is `partial`, 2 with a cost change, a filler; a Legend that draws.
 */
final class CyberpunkTextKpiTest extends TestCase
{
    public function testThePayloadsHaveStableKeysAndAreDeterministic(): void
    {
        $payloads = self::kpi()->payloads(self::deck());

        self::assertSame(['effect_groups', 'verbs', 'keywords'], array_keys($payloads));
        foreach ($payloads as $payload) {
            $head = \array_slice(array_keys($payload), 0, 4);
            self::assertSame(['rules', 'assumptions', 'vocabulary', 'population'], $head);
            self::assertSame(['adr-0584', 'adr-0590', 'adr-0593'], $payload['assumptions']);
            self::assertSame(20, $payload['population']);
        }
        self::assertSame([], $payloads['effect_groups']['rules'], 'a group has no rule of its own (ADR 0590)');
        self::assertSame(
            json_encode($payloads, \JSON_THROW_ON_ERROR),
            json_encode(self::kpi()->payloads(self::deck()), \JSON_THROW_ON_ERROR),
        );
    }

    public function testTheGroupOfDrawCountsTheMainDeckAndNamesTheLegend(): void
    {
        $hand = self::kpi()->effectGroups(self::deck())['by_group']['hand'];

        self::assertSame('Draw and hand', $hand['label']);
        self::assertNull($hand['rule']);
        self::assertSame(3, $hand['copies']);
        self::assertSame([['card_id' => 'drawer', 'name' => 'drawer', 'copies' => 3]], $hand['cards']);
        self::assertSame([['card_id' => 'legend-draws', 'name' => 'legend-draws']], $hand['legends']);
        $expected = (new Hypergeometric())->atLeastOne(20, 3, 7);
        self::assertSame(CyberpunkKpiTable::round($expected), $hand['probability']['first']['by_turn'][1]);
        self::assertSame($hand['probability']['first'], $hand['probability']['second'], '6 + T cards for both');
    }

    public function testEachVerbCarriesItsRuleAndTheKeywordEffectsAreNotVerbs(): void
    {
        $verbs = self::kpi()->verbs(self::deck());

        self::assertSame('11.8', $verbs['by_verb']['draw']['rule']);
        self::assertSame(3, $verbs['by_verb']['draw']['copies']);
        self::assertNull($verbs['by_verb']['give']['rule'], 'give is not defined by the rules');
        self::assertSame(0, $verbs['by_verb']['defeat']['copies']);
        self::assertArrayNotHasKey('on_blocker', $verbs['by_verb']);
        $rules = $verbs['rules'];
        self::assertIsArray($rules);
        self::assertContains('11.8', $rules);
        self::assertSame(\count($rules), \count(array_unique($rules)));
    }

    public function testAKeywordIsCarriedOrNamed(): void
    {
        $blocker = self::kpi()->keywords(self::deck())['by_keyword']['blocker'];

        self::assertSame('11.28', $blocker['rule']);
        self::assertSame(2, $blocker['carried']['copies']);
        self::assertSame(1, $blocker['named']['copies']);
        self::assertSame('namer', $blocker['named']['cards'][0]['card_id']);
    }

    public function testACardNotReadWholeIsNamedInUnreadAndInAstStatus(): void
    {
        $unread = [
            ['card_id' => 'partial', 'name' => 'partial', 'copies' => 1, 'section' => 'main', 'status' => 'partial'],
        ];

        self::assertSame($unread, self::kpi()->effectGroups(self::deck())['unread']);
        $status = (new CyberpunkAstKpi())->astStatus(self::deck());
        self::assertSame(['complete' => 9, 'partial' => 1, 'unparsed' => 0, 'empty' => 10], $status['main']);
        self::assertSame(['complete' => 1, 'partial' => 0, 'unparsed' => 0, 'empty' => 2], $status['legends']);
        self::assertSame($unread, array_values(array_filter(
            $status['not_complete'],
            static fn (array $card): bool => 'partial' === $card['status'],
        )));
    }

    public function testCostChangesAreCountedByKindAndNeverApplied(): void
    {
        $payload = (new CyberpunkAstKpi())->costChanges(self::deck());

        self::assertFalse($payload['applied']);
        self::assertSame(['this_card', 'another', 'free'], array_keys($payload['by_kind']));
        self::assertSame(2, $payload['by_kind']['this_card']['copies']);
        self::assertSame(1, $payload['by_kind']['free']['copies']);
        self::assertSame(0, $payload['by_kind']['another']['copies']);
        self::assertSame(3, $payload['any']['copies']);
    }

    private static function kpi(): CyberpunkTextKpi
    {
        return new CyberpunkTextKpi(new CyberpunkFacetDictionary(\dirname(__DIR__, 6)));
    }

    private static function deck(): CyberpunkDeckPopulation
    {
        $draw = AstCardOf::effects([AstCardOf::instruction('draw', ['amount' => ['value' => 1]])]);
        $named = AstCardOf::effects([AstCardOf::instruction('ready', ['target' => [
            'quantifier' => 'all',
            'types' => ['unit'],
            'filters' => [['keyword' => 'blocker', 'text' => 'b']],
            'text' => 't',
        ]])]);
        $cheaper = AstCardOf::effects([], ['costChanges' => [
            AstCardOf::instruction('play', ['costChange' => ['value' => -1]]),
        ]]);
        $free = AstCardOf::effects([AstCardOf::instruction('play', ['free' => true])]);

        return AstCardOf::population([
            AstCardOf::card('drawer', 3, $draw),
            AstCardOf::card('blocker', 2, AstCardOf::keyword('blocker'), 'Unit', 2, 3),
            AstCardOf::card('namer', 1, $named),
            AstCardOf::card('partial', 1, ['status' => 'partial'] + AstCardOf::effects([])),
            AstCardOf::card('cheaper', 2, $cheaper),
            AstCardOf::card('free', 1, $free),
            AstCardOf::filler(10),
        ], [AstCardOf::card('legend-draws', 1, $draw, 'Legend', null)]);
    }
}
