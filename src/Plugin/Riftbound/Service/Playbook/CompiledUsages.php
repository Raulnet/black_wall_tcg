<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Game\Decision\Playbook\Index\CardUsage;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\RefusedUsage;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;

/**
 * **Ce que {@see UsageCompiler} rend** (task E2/2.8) : les usages servis par carte, les usages refusés, les cartes
 * non classées, et les Plays épinglés que les Plays fournis ne servent pas.
 *
 * Ce n'est **pas** un `DeckIndex` : l'index porte un nom de deck et une `DeckIndexVersion` (empreinte du Playbook,
 * version de classification) que la task 3.4 pose en compilant le fichier ; ce résultat-ci n'en sait rien et se
 * construit sans fichier.
 *
 * <a id="unservable"></a>
 * ## Un Play non servable est un refus de Play, pas un refus de carte
 *
 * `RefusedUsage` exige une carte (`$defs.Refusal.cardId`, task 1.14) ; un Play absent des Plays fournis, ou présent
 * à une autre version, n'en a pas. Il est donc rendu ici, une `PlayReference` par référence du Playbook ; la 3.4
 * l'écrit dans `unservable[]` de l'index, avec le statut que le magasin lui connaît (`UnservablePlay`,
 * `DeckIndexCompiler#non-servis`).
 */
final readonly class CompiledUsages
{
    /**
     * @param array<string, list<CardUsage>> $usages       par `cardId` trié, chaque liste triée par Play puis étape ;
     *                                                     une carte sans usage n'a pas de clef
     * @param list<RefusedUsage>             $refused      triés par `cardId`, Play, étape, variable, motif
     * @param list<string>                   $unclassified les `cardId` non classés, triés
     * @param list<PlayReference>            $unservable   les références épinglées sans Play, triées par identifiant
     */
    public function __construct(
        public array $usages,
        public array $refused,
        public array $unclassified,
        public array $unservable,
    ) {
    }
}
