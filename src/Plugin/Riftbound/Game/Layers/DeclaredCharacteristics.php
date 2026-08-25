<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\CardInstance;

/**
 * Les caractéristiques imprimées **déclarées par l'appelant**, par `cardId` — l'implémentation des
 * chemins qui n'ont pas de corpus sous la main.
 *
 * C'est exactement le geste que `GameScenarioRunner` `#cout-declare` fait déjà pour le Total Cost :
 * le simulateur tourne **sans base de données**, donc ce qui vient du corpus y est déclaré par le
 * scénario, et ce que le scénario éprouve est le *processus* et non la lecture du corpus (celle-là
 * est tenue par les tests de session, qui ont une base).
 *
 * **Une map vide est une déclaration, pas un défaut** : « ce plateau ne porte aucune Unit dont je
 * connaisse le Might », donc la 323.5 ne tue rien. Un chemin qui ne connaît le Might de personne
 * ne peut pas décider qu'une Unit meurt, et le faire quand même serait tuer sur une supposition.
 *
 * <a id="pluriel"></a>
 * ## Elle s'appelait `DeclaredMight`, et le pluriel est la décision du ⚖️ n°4 (Raulnet, 2026-08-25)
 *
 * Ce qu'un scénario déclare a cessé d'être une seule valeur le jour où le résolveur a existé : la
 * tranche 1 de la task-23 lit des **mots-clefs imprimés** à valeur (`[Assault X]` 807,
 * `[Shield X]` 814), donc un scénario qui éprouve un Combat devra pouvoir les déclarer comme il
 * déclare une Might. L'alternative — un second runner branché sur le corpus — est refusée d'avance
 * par `.agent/moteur.md` (« la seconde façon de jouer un pas que cette famille existe pour
 * éviter »).
 *
 * Le renommage est payé **ici et une seule fois**, à la tranche qui déplace déjà tous ses
 * appelants : le faire à la tranche 1 aurait rouvert les quinze mêmes fichiers de test pour une
 * raison qui n'aurait rien à voir avec ce qu'elle livre.
 *
 * **Elle ne déclare toujours que la Might**, et c'est la discipline de `PrintedCharacteristics`
 * `#mots-clefs` : un champ que personne ne lit ne dit pas s'il est juste. La map de mots-clefs
 * arrive avec le lecteur qui l'interroge, dans le même commit.
 */
final readonly class DeclaredCharacteristics implements PrintedCharacteristics
{
    /**
     * @param array<string, int> $mightByCardId le Might imprimé, par `cardId` — la clef est le
     *                                          `cardId` et non l'`instanceId` parce que deux copies
     *                                          d'une carte ont le même Might imprimé (119 : deux
     *                                          Game Objects, une définition)
     */
    public function __construct(
        private array $mightByCardId = [],
    ) {
    }

    public function mightOf(CardInstance $card): ?int
    {
        return $this->mightByCardId[$card->cardId] ?? null;
    }
}
