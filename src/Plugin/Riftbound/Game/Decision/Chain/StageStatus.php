<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Ce qu'un étage de la comparaison a fait** — guideline §7.3 « *chacun muet avant le précédent* », ⚖️ E3-2 « *un
 * étage dont la donnée est `unavailable` est muet et le dit* ». Quatre réponses, que {@see ComparisonTrace} tient
 * cohérentes d'un étage au suivant.
 *
 * | Statut | Ce qu'il dit | `remaining` |
 * |---|---|---|
 * | `decided` | l'étage a tranché | exactement une option |
 * | `narrowed` | l'étage a parlé sans trancher : plusieurs options restent, éventuellement toutes | au moins deux |
 * | `silent` | une porte ou un étage précédent a tranché : celui-ci n'a pas été consulté | inchangé |
 * | `mute_by_default` | la donnée de l'étage est un aveu ou vide en v1 ; **toujours avec une raison** | inchangé |
 */
enum StageStatus: string
{
    case Decided = 'decided';

    case Narrowed = 'narrowed';

    /** Une porte ou un étage précédent a tranché. */
    case Silent = 'silent';

    /** ⚖️ E3-2 — la donnée est un aveu (`theta`, `importance_classes`, `cost_priority`) ou vide (`deck_memory`). */
    case MuteByDefault = 'mute_by_default';
}
