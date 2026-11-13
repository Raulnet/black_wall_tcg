<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Scoring;

use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Decision\Scoring\DesignedProfiles;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;
use PHPUnit\Framework\TestCase;

/**
 * E3/3.6.1 — `SeatWeights.php#deux-familles` : les poids que le vecteur de l'étage 4 de la chaîne lit. Une ligne par
 * lecture sert les deux familles tant qu'un profil ne les distingue pas ; rien n'est inventé.
 */
final class SeatWeightsTest extends TestCase
{
    /**
     * `uniform`, tel que `riftbound:ai:profiles:import` l'écrit (les neuf `ActionFeature` à 1) : `might` à 1 pondère
     * aussi `state:might` ; les sept autres lectures d'état n'ont aucune ligne et restent absentes.
     */
    public function testUniformWeighsTheMightOfBothFamilies(): void
    {
        $read = SeatWeights::uniform()->withArrivalReadings();

        self::assertSame(SeatWeights::UNIFORM, $read->profile);
        self::assertSame(
            [...ActionFeature::uniform(), StateReading::Might->arrivalKey() => 1.0],
            $read->weights,
        );
    }

    /** Un profil distingue les deux familles par une ligne `state:{lecture}` ; une ligne nue sert sinon les deux. */
    public function testANamedProfileDistinguishesTheFamiliesByAStateLine(): void
    {
        $weights = SeatWeights::named('probe', [
            ActionFeature::Might->value => 2.0,
            StateReading::Might->arrivalKey() => 0.5,
            StateReading::Points->value => 3.0,
        ])->withArrivalReadings()->weights;

        self::assertSame(2.0, $weights[ActionFeature::Might->value]);
        self::assertSame(0.5, $weights[StateReading::Might->arrivalKey()]);
        self::assertSame(3.0, $weights[StateReading::Points->arrivalKey()]);
        self::assertArrayNotHasKey(StateReading::Hand->arrivalKey(), $weights);
    }

    /** Les profils de conception ne pondèrent ni `might` ni aucune lecture d'état : aucune clef `state:*` n'apparaît. */
    public function testADesignedProfileWeighsNoStateReading(): void
    {
        foreach (DesignedProfiles::all() as $profile) {
            if (SeatWeights::UNIFORM === $profile['name']) {
                continue;
            }
            $weights = SeatWeights::named($profile['name'], $profile['weights']);

            self::assertSame($weights->weights, $weights->withArrivalReadings()->weights, $profile['name']);
        }
    }

    /** `StateReading.php#dans-la-chaine` — reclefer une lecture d'état ; une clef hors vocabulaire se refuse. */
    public function testTheArrivalReadingsAreRekeyed(): void
    {
        self::assertSame(
            ['state:might' => 6.0, 'state:base_units' => 1.0],
            StateReading::onArrival([StateReading::Might->value => 6.0, StateReading::BaseUnits->value => 1.0]),
        );
        $this->expectException(\InvalidArgumentException::class);
        StateReading::onArrival([ActionFeature::EnergyCost->value => 1.0]);
    }
}
