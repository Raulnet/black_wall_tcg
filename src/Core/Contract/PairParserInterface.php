<?php

declare(strict_types=1);

namespace App\Core\Contract;

/**
 * **Parser une liste de chaînes "deck1,deck2" en paires typées** — contrat générique, aucun nom de jeu.
 *
 * Le séparateur est la virgule, les espaces autour des noms sont ignorés. Une chaîne mal formée
 * lève plutôt qu'elle ne devine : `"lux"` (un seul nom), `"lux,,garen"` (nom vide), `""` (chaîne vide).
 */
interface PairParserInterface
{
    /**
     * @param list<string> $raw  ex: ["lux,garen", "lee_sin,garen"]
     * @return list<array{deck1: string, deck2: string}>
     * @throws \InvalidArgumentException si format invalide ou nom vide
     */
    public function parse(array $raw): array;
}
