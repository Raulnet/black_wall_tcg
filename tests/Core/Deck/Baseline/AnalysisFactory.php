<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Baseline;

use App\Core\Deck\Analysis\DeckAnalyseResult;

/**
 * Un `DeckAnalyseResult` à trente et un payloads (`payloads` compris) dont le test ne remplit que ceux qui l'intéressent.
 *
 * Écrit ici plutôt que dans chaque test : la couche générique de la ligne de base ne connaît
 * aucun jeu, donc ses tests n'ont aucune raison de passer par l'analyseur Riftbound — un
 * payload construit à la main dit exactement ce que la règle testée doit voir, et rien de plus.
 */
final class AnalysisFactory
{
    /**
     * @param array<string, array<string, mixed>> $payloads propriété de `DeckAnalyseResult` =>
     *                                                      son contenu
     * @param array<string, array<string, int>>   $cards    l'instantané de composition, dont
     *                                                      le marcheur tire les clefs de carte
     */
    public static function of(array $payloads, array $cards = []): DeckAnalyseResult
    {
        $arguments = [];
        foreach (self::properties() as $property) {
            $arguments[$property] = $payloads[$property] ?? [];
        }

        $arguments['cards'] = $cards;

        return new DeckAnalyseResult(...$arguments);
    }

    /**
     * @return list<string>
     */
    public static function properties(): array
    {
        $constructor = (new \ReflectionClass(DeckAnalyseResult::class))->getConstructor();
        \assert($constructor !== null);

        return array_map(
            static fn (\ReflectionParameter $parameter): string => $parameter->getName(),
            $constructor->getParameters(),
        );
    }
}
