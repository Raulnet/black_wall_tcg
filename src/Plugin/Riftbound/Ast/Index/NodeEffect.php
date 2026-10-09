<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * L'effet qu'un nœud d'artefact **désigne** — l'unique traduction `nœud → vocabulaire d'effets`,
 * partagée par les trois lecteurs de l'étape 12 (14.2).
 *
 * Elle existe parce que la traduction était écrite **trois fois** et ne disait pas la même chose
 * partout, ce qui est exactement le défaut que
 * [l'étape 12 a payé deux fois](../../document/deck-analyse/roadmap.md#etape-12-divergence) :
 * `ChainYield` traduisait le genre de nœud `create_token` en `create_object` (son seul nom dans
 * l'`EffectDictionary`), `InteractionIndexBuilder` et `ChainCeiling` non — donc le rendement
 * comptait un token créé et l'index n'en voyait aucun. **96 cartes du corpus** créent un token,
 * dont 63 ne fournissaient absolument rien.
 *
 * <a id="alias"></a>
 * **Un alias n'est pas un synonyme de confort : c'est un genre de nœud que la grammaire a nommé
 * autrement que le dictionnaire.** `create_token` est le nœud dédié que le parseur produit
 * (98 occurrences) là où `create_object` est l'entrée du vocabulaire fermé — et le corpus porte
 * les DEUX formes pour un même geste de jeu, trois cartes écrivant un `action` /
 * `effectId: create_object`. Les apparier ici est donc une lecture, pas une décision : les tables
 * de règles (`EffectEventMap`, `EffectZoneMap`) sont clefées sur le vocabulaire, et un genre de
 * nœud qui ne s'y traduit pas ne peut jamais rencontrer une règle.
 *
 * **Ce que l'alias ne dit surtout pas.** Créer un token n'est pas *jouer une carte* : la règle 185
 * l'écrit en titre — « *Tokens are not cards* » — et 185.2.a précise qu'un token « *can be played
 * … following all the applicable steps for playing a card* » sans jamais en devenir une. Un token
 * créé produit donc `entered_board` (440.1, 351.1, ce que la table dit de `create_object`) et
 * **jamais** `card_played`, dont le paramètre `card` est requis par l'`EventDictionary`. La
 * distinction porte tout le crédit de 14.2, et l'inverser relierait `Treasure Hunter` aux
 * écouteurs de « quand tu joues une carte », c'est-à-dire à un événement que sa résolution ne fait
 * pas survenir.
 */
final readonly class NodeEffect
{
    /**
     * Les genres de nœud qui **désignent** une entrée du vocabulaire fermé sous un autre nom.
     *
     * Un seul aujourd'hui, et il se lit comme une table plutôt que comme un `if` pour que le
     * second se pose à côté du premier — la même forme que les deux tables de règles de l'étape
     * 12. Y ajouter une ligne demande la même chose qu'elles : que les deux noms désignent le même
     * geste de jeu, pas qu'ils se ressemblent.
     *
     * @var array<string, string>
     */
    public const ALIASES = [
        // 440.1 (Create) + 351.1 : le nœud dédié de la grammaire, sous le nom du dictionnaire.
        'create_token' => 'create_object',
    ];

    /**
     * L'effet d'un nœud, **qu'il soit joué ou payé**.
     *
     * Un coût porte son verbe dans `kind` et non dans `effectId` — `discard` est un effet sur 14
     * cartes et un coût sur 12 autres, et les deux remplissent la même trash. C'est la lecture que
     * `InteractionIndexBuilder` et `ChainCeiling` écrivaient chacun de leur côté ; elle est ici.
     *
     * Aucun filtrage : rendre un `kind` de structure (`sequence`, `cost_gated`) est sans
     * conséquence puisque les deux tables de règles lui répondent « rien ». C'est à l'appelant qui
     * a besoin d'une **zone** de demander à `EffectZoneMap` s'il connaît ce verbe, ce que fait
     * l'index — la distinction est chez lui parce qu'elle sert son besoin, pas la traduction.
     *
     * @param array<string, mixed> $node
     */
    public function of(array $node): ?string
    {
        $effectId = $node['effectId'] ?? null;
        if (\is_string($effectId)) {
            return $effectId;
        }

        $kind = $node['kind'] ?? null;
        if (!\is_string($kind)) {
            return null;
        }

        return self::ALIASES[$kind] ?? $kind;
    }
}
