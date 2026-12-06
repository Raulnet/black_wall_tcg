<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkGigReader;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkGigReading;
use App\Tests\Plugin\CyberpunkTCG\Deck\Interaction\CorpusOf;
use PHPUnit\Framework\TestCase;

/**
 * **A Gig read through a pronoun** (cyberpunk E2/2.8, ADR 0603): the three cards the Gig KPI named with
 * `reads_a_gig_designated_by_reference` (E5/2.8) read the Gig of their pronoun's antecedent, compiled from the tracked
 * corpus — the stolen Gig a rival's, the rolled Gig the order's die, the decreased Gig a change never applied.
 */
final class CyberpunkDesignatedGigTest extends TestCase
{
    public function testTheStolenGigIsTheRivals(): void
    {
        $readings = $this->readings('rogue-amendiares-preem-solo');

        self::assertSame(['rival_gig', 'rival_gig'], array_map(static fn ($r) => $r->form, $readings));
        self::assertSame([['comparison' => 'even'], ['comparison' => 'odd']], array_map(static fn ($r) => $r->params, $readings));
        self::assertSame(CyberpunkGigReading::RIVAL_GIGS, $readings[0]->reason);
    }

    /** « When you roll a min or max value on a Gig, draw 1. If it's a d20, draw 3 instead. » */
    public function testTheRolledGigIsTheDieOfTheTurn(): void
    {
        $readings = $this->readings('kerry-eurodyne-axe-attitude-audience');
        $die = array_values(array_filter($readings, static fn ($r) => 'rolled_die' === $r->form))[0];

        self::assertSame(['dice' => ['d20']], $die->params);
        self::assertNotNull($die->law);
        self::assertSame(1.0, ($die->law)([4, 6, 8, 10, 12], 20));
        self::assertSame(0.0, ($die->law)([4], 4));
        self::assertSame(0.0, ($die->law)([4, 6, 8, 10, 12, 20], null));
    }

    /** « you may decrease a friendly Gig by up to 2. If it becomes a min Gig, draw 1. » */
    public function testTheChangedGigDependsOnTheChange(): void
    {
        $readings = $this->readings('jackie-welles-pour-one-out-for-me');

        self::assertSame(['changed_gig'], array_map(static fn ($r) => $r->form, $readings));
        self::assertSame(['states' => ['min']], $readings[0]->params);
        self::assertSame(CyberpunkGigReading::CHANGED, $readings[0]->reason);
    }

    public function testNoCardOfTheCorpusReadsAGigByAnUnresolvedPronoun(): void
    {
        $corpus = new CorpusOf();
        $reader = new CyberpunkGigReader();
        foreach ($corpus->populations()->cards() as $card) {
            foreach ($reader->read($card->ast) as $reading) {
                self::assertNotSame(CyberpunkGigReading::REFERENCE, $reading->reason, $card->name);
            }
        }
    }

    /** @return list<CyberpunkGigReading> */
    private function readings(string $slug): array
    {
        $readings = (new CyberpunkGigReader())->read((new CorpusOf())->card($slug)->ast);

        return array_values(array_filter($readings, static fn ($r) => CyberpunkGigReading::GIG === $r->family));
    }
}
