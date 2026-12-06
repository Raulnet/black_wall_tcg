<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;

/**
 * Cards with a CardAst written by hand, for the KPIs that read the compiled text — cyberpunk E5/2.7, 2.8. Each CardAst
 * is the smallest the schema allows for what the test reads: a status, and lines whose nodes carry the field the KPI
 * walks (`keywords`, an `instruction` and its `verb`, a `condition`…).
 */
final class AstCardOf
{
    /**
     * @param array<string, mixed> $ast
     */
    public static function card(
        string $id,
        int $copies,
        array $ast,
        string $type = 'Program',
        ?int $cost = 1,
        ?int $power = null,
    ): CyberpunkPopulationCard {
        return new CyberpunkPopulationCard($id, $id, $copies, $type, null, $cost, $power, null, true, $ast);
    }

    /**
     * A CardAst with one line whose ability resolves these nodes.
     *
     * @param list<array<string, mixed>> $effects
     * @param array<string, mixed>       $ability what else the ability carries (`costChanges`, `condition`…)
     *
     * @return array<string, mixed>
     */
    public static function effects(array $effects, array $ability = [], string $status = 'complete'): array
    {
        return ['status' => $status, 'lines' => [[
            'genre' => 'program_effect',
            'status' => 'parsed',
            'ability' => ['effects' => $effects] + $ability,
        ]]];
    }

    /**
     * A CardAst with one keyword line (`{Blocker}`, `{Adrenaline}`).
     *
     * @return array<string, mixed>
     */
    public static function keyword(string $keyword): array
    {
        $line = ['genre' => 'keyword', 'status' => 'parsed', 'keywords' => [$keyword]];

        return ['status' => 'complete', 'lines' => [$line]];
    }

    /**
     * @param array<string, mixed> $more
     *
     * @return array<string, mixed> an instruction node
     */
    public static function instruction(string $verb, array $more = []): array
    {
        return ['kind' => 'instruction', 'verb' => $verb, 'text' => $verb] + $more;
    }

    /**
     * Three Legends of these CardAst (none: an empty CardAst) and this main deck.
     *
     * @param list<CyberpunkPopulationCard> $main
     * @param list<CyberpunkPopulationCard> $legends
     */
    public static function population(array $main, array $legends = []): CyberpunkDeckPopulation
    {
        $all = $legends;
        for ($index = \count($legends); $index < 3; ++$index) {
            $all[] = self::card('legend-'.$index, 1, ['status' => 'empty', 'lines' => []], 'Legend', null);
        }

        return new CyberpunkDeckPopulation($all, $main);
    }

    /** A main deck filler of `$copies` cards without text, so that the population has a known size. */
    public static function filler(int $copies): CyberpunkPopulationCard
    {
        return self::card('filler', $copies, ['status' => 'empty', 'lines' => []]);
    }
}
