<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

/**
 * Les profils qu'un appelant **annonce**, sans base de données — le pendant de
 * `DeclaredCharacteristics` pour {@see SeatWeightsCatalog} `#le-precedent`.
 *
 * Deux usages, et aucun n'est un raccourci :
 *
 * - les tests unitaires du résolveur, qui éprouvent le repli d'un `behaviour` et n'ont rien à dire
 *   d'un profil ;
 * - `GameScenarioRunner`, qui court **sans base** par construction (`#cout-declare`) — le jour où un
 *   scénario rejouable voudra un siège qui note, c'est cette classe qu'il lui faudra.
 *
 * **Vide par défaut**, ce qui est la réponse exacte d'un jeu dont l'import n'a pas tourné : aucun
 * profil n'est déclaré, donc `best_score:` ne résout rien et n'est offert nulle part.
 */
final readonly class DeclaredSeatWeights implements SeatWeightsCatalog
{
    /**
     * @param array<string, SeatWeights>                       $profiles
     * @param array<string, array{label: string, description: string}> $descriptions
     */
    public function __construct(
        private array $profiles = [],
        private array $descriptions = [],
    ) {
    }

    /** Le seul profil que ce chantier ait le droit d'écrire sans mesure ({@see ActionFeature} `#uniform`). */
    public static function uniformOnly(): self
    {
        $uniform = SeatWeights::uniform();

        return new self(
            [$uniform->profile => $uniform],
            [$uniform->profile => ['label' => 'Uniform', 'description' => 'Tous les poids à 1.']],
        );
    }

    public function named(string $profile): ?SeatWeights
    {
        return $this->profiles[$profile] ?? null;
    }

    public function all(): array
    {
        return $this->profiles;
    }

    public function describe(string $profile): ?array
    {
        return $this->descriptions[$profile] ?? null;
    }
}
