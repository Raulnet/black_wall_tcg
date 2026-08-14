<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\CardInstance;

/**
 * Le Might **déclaré** par l'appelant, par `cardId` — l'implémentation des chemins qui n'ont pas de
 * corpus sous la main.
 *
 * C'est exactement le geste que `GameScenarioRunner` `#cout-declare` fait déjà pour le Total Cost :
 * le simulateur tourne **sans base de données**, donc ce qui vient du corpus y est déclaré par le
 * scénario, et ce que le scénario éprouve est le *processus* et non la lecture du corpus (celle-là
 * est tenue par les tests de session, qui ont une base).
 *
 * **Une map vide est une déclaration, pas un défaut** : « ce plateau ne porte aucune Unit dont je
 * connaisse le Might », donc la 323.5 ne tue rien. Un chemin qui ne connaît le Might de personne
 * ne peut pas décider qu'une Unit meurt, et le faire quand même serait tuer sur une supposition.
 */
final readonly class DeclaredMight implements UnitMight
{
    /**
     * @param array<string, int> $byCardId le Might imprimé, par `cardId` — la clef est le `cardId`
     *                                     et non l'`instanceId` parce que deux copies d'une carte
     *                                     ont le même Might imprimé (119 : deux Game Objects, une
     *                                     définition)
     */
    public function __construct(
        private array $byCardId = [],
    ) {
    }

    public function of(CardInstance $card): ?int
    {
        return $this->byCardId[$card->cardId] ?? null;
    }
}
