<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Simulation;

use App\Plugin\Riftbound\Game\Decision\Scoring\DeclaredSeatWeights;
use App\Plugin\Riftbound\Game\Decision\Scoring\DesignedProfiles;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Service\Simulation\RiftboundCandidateWeights;
use PHPUnit\Framework\TestCase;

/**
 * **Le catalogue qui porte un candidat** — ce qu'il ajoute, ce qu'il ne cache pas, et ce qu'il
 * oublie.
 *
 * C'est la seule mutabilité de ce dossier ({@see RiftboundCandidateWeights}
 * `#pourquoi-il-est-mutable`), donc les trois propriétés qui la rendent tenable sont tenues ici
 * plutôt que promises.
 */
final class RiftboundCandidateWeightsTest extends TestCase
{
    /**
     * **Il AJOUTE devant la base** : un run garde `uniform` et les profils de conception lisibles,
     * sans se recâbler.
     */
    public function test_it_serves_the_base_catalogue_through(): void
    {
        $catalogue = new RiftboundCandidateWeights(DeclaredSeatWeights::uniformOnly());

        self::assertNotNull($catalogue->named(SeatWeights::UNIFORM));
        self::assertArrayHasKey(SeatWeights::UNIFORM, $catalogue->all());
    }

    /**
     * **Le candidat n'existe que quand on l'offre**, et il est servi sous un nom réservé.
     *
     * Un catalogue qui rendrait un vecteur sous `__candidate__` sans qu'aucun run ne tourne ferait
     * résoudre `best_score:__candidate__` sur un plateau que personne ne mesure.
     */
    public function test_the_candidate_appears_only_once_offered(): void
    {
        $catalogue = new RiftboundCandidateWeights(DeclaredSeatWeights::uniformOnly());

        self::assertNull($catalogue->named(RiftboundCandidateWeights::CANDIDATE));

        $catalogue->offer(SeatWeights::named(RiftboundCandidateWeights::CANDIDATE, ['might' => -2.0]));

        $offered = $catalogue->named(RiftboundCandidateWeights::CANDIDATE);
        self::assertNotNull($offered);
        self::assertSame(['might' => -2.0], $offered->weights);
        self::assertArrayHasKey(RiftboundCandidateWeights::CANDIDATE, $catalogue->all());
    }

    /**
     * **`forget()` le retire**, ce que l'évaluateur appelle dans un `finally` : une partie qui lève
     * ne doit pas laisser un candidat derrière elle
     * ({@see \App\Plugin\Riftbound\Service\Simulation\RiftboundCandidateEvaluator}
     * `#il-noffre-quun-vecteur-a-la-fois`).
     */
    public function test_forgetting_removes_it_and_leaves_the_base_alone(): void
    {
        $catalogue = new RiftboundCandidateWeights(DeclaredSeatWeights::uniformOnly());
        $catalogue->offer(SeatWeights::named(RiftboundCandidateWeights::CANDIDATE, ['might' => 3.0]));

        $catalogue->forget();

        self::assertNull($catalogue->named(RiftboundCandidateWeights::CANDIDATE));
        self::assertArrayNotHasKey(RiftboundCandidateWeights::CANDIDATE, $catalogue->all());
        self::assertNotNull($catalogue->named(SeatWeights::UNIFORM), 'la base n’a pas bougé');
    }

    /**
     * **Le nom réservé ne peut masquer aucun profil réel**, et c'est ce qui rend l'ajout sûr : un
     * run qui s'appellerait `uniform` ferait jouer autre chose que `uniform` sous son nom, le
     * mensonge exact que `session_decisions.decided_by` existe pour empêcher.
     */
    public function test_the_reserved_name_cannot_collide_with_a_real_profile(): void
    {
        self::assertStringStartsWith('__', RiftboundCandidateWeights::CANDIDATE);
        // Aucun profil DÉCLARÉ ne peut porter ce nom — la garde qui compte, plutôt qu'une
        // comparaison à une constante que l'analyse statique sait déjà vraie.
        self::assertArrayNotHasKey(
            RiftboundCandidateWeights::CANDIDATE,
            DeclaredSeatWeights::uniformOnly()->all(),
        );
        foreach (DesignedProfiles::all() as $declared) {
            self::assertNotSame(RiftboundCandidateWeights::CANDIDATE, $declared['name']);
        }
    }
}
