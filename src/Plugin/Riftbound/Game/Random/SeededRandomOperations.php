<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Random;

use App\Plugin\Riftbound\Game\Boardgame;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Le hasard d'aujourd'hui derrière le contrat {@see RandomOperations} — task 2.3,
 * `docs/tasks/phase-3/E1-etage-information/2.3-seededrandomoperations.md`.
 *
 * **Une égalité, pas une réécriture** : le `Randomizer` d'une occurrence est dérivé exactement comme
 * `Boardgame::randomizerFor()` le dérive — un `Mt19937` sur `Boardgame::deriveSeed($rngSeed,
 * $operation, $occurrence)`, l'occurrence étant le nombre de fois que ce nom a déjà servi. La
 * dérivation n'est pas recopiée : la méthode statique reste la seule définition du hasard d'une
 * partie. `pickOne` consomme `getInt(0, $count - 1)` et `shuffle` consomme `shuffleArray()`, les
 * deux consommations que les appelants font aujourd'hui ; toute autre changerait chaque partie
 * rejouée.
 *
 * **Construite depuis la graine et non depuis le `Boardgame`**, parce que le tirage de l'ordre du
 * tour (règle 115) décide d'un argument du constructeur du `Boardgame` : elle le sert avant que la
 * partie existe, et {@see operationCounts()} rend le compte à transmettre au constructeur, comme
 * `RiftboundGameSetup` le fait. Les compteurs initiaux reprennent une partie depuis le
 * `rngOperationCounts` de son snapshot (`Boardgame::fromArray()`).
 *
 * Câblée par la task 3.5 : la mise en place la construit, le `Boardgame` la porte et l'expose par
 * `random()`.
 */
final class SeededRandomOperations implements RandomOperations
{
    /**
     * @param array<string, int> $operationCounts ce que chaque opération nommée a déjà consommé —
     *                                            le `rngOperationCounts` d'un snapshot repris
     */
    public function __construct(
        private readonly int $rngSeed,
        private array $operationCounts = [],
    ) {
    }

    public function shuffle(string $operation, array $cards): array
    {
        return array_values($this->randomizer($operation)->shuffleArray($cards));
    }

    public function pickOne(string $operation, int $count): int
    {
        // Le type dit `positive-int`, mais rien ne le vérifie à l'exécution : un tirage parmi rien
        // est refusé avant de consommer une occurrence.
        if ($count < 1) { // @phpstan-ignore smaller.alwaysFalse
            throw new \InvalidArgumentException(sprintf(
                'pickOne("%s") demande au moins une possibilité, %d reçue(s).',
                $operation,
                $count,
            ));
        }

        return $this->randomizer($operation)->getInt(0, $count - 1);
    }

    /**
     * Combien de fois chaque opération nommée a consommé du hasard — la forme exacte de
     * `Boardgame::rngOperationCounts()`, à écrire dans le snapshot ou à passer au constructeur.
     *
     * @return array<string, int>
     */
    public function operationCounts(): array
    {
        return $this->operationCounts;
    }

    /**
     * Le `Randomizer` brut d'une occurrence, comptée avant de servir — ce que
     * `Boardgame::randomizerFor()` rend à qui en a besoin.
     */
    public function randomizer(string $operation): Randomizer
    {
        $occurrence = $this->operationCounts[$operation] ?? 0;
        $this->operationCounts[$operation] = $occurrence + 1;

        return new Randomizer(new Mt19937(Boardgame::deriveSeed($this->rngSeed, $operation, $occurrence)));
    }
}
