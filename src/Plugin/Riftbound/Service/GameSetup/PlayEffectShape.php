<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **419.3 / 353 — la forme d'une instruction `play`, nommée**, ce que le refus dit à la place du
 * mot `play`.
 *
 * ```
 * 353.      Playing a Card is a Discretionary Action …
 * 419.1.a.  By default, a player can only Play cards from their hand or their Chosen Champion zone.
 * 419.3.    A player may be instructed to play a card during the resolution of an effect. This is a
 *           Limited Action.
 * 419.3.a.  All normal steps of playing a card are followed.
 * 356.5.    Some effects instruct a player to play a card ignoring any and all costs.
 * ```
 *
 * <a id="pourquoi-une-classe"></a>
 * ## Pourquoi un namer, alors qu'aucune de ces formes n'est exécutée
 *
 * `unsupported_effect: play` comptait **3 cartes** sans jamais dire lesquelles des quatre questions
 * du rejeu (QUELLE carte, DEPUIS où, à QUEL prix, et à quel RANG de la résolution) restait à
 * écrire. Ce sont quatre travaux différents, et les mélanger sous un mot rendait la ligne
 * illisible — la même raison qui a fait naître {@see AdditionalCostShape} et
 * {@see CostModifierShape}, appliquée à un effet plutôt qu'à un coût.
 *
 * <a id="mesure"></a>
 * ## Ce que le corpus porte, mesuré le 2026-09-04 (task-65, T2)
 *
 * **31 artefacts portent un nœud `play`** ; **16** le portent avec `fromZone: {trash, controller}`.
 * Aucun des 16 n'est refusé **sur ce nœud** : chacun est retenu plus tôt, par un `cost_gated`, un
 * `static`, un `conditional:comparison`, un `optional` ou un sujet de déclenchement non enregistré.
 * Les **3** seules cartes que le compilateur refuse réellement ICI sont :
 *
 * | Carte | Ce qu'elle demande | Motif |
 * |---|---|---|
 * | `ogn-198-298` | jouer **une unité** du Trash en ignorant l'Energy | `play:ignores_cost:energy` |
 * | `ogn-107-298` | jouer une carte de la **main** en ignorant tout coût | `play:ignores_cost:all` |
 * | `ogn-006-298` | se jouer **elle-même**, sans zone dite | `play:from:unrecorded` |
 *
 * **Conséquence à ne pas lire de travers** : la forme que la task-65 bornait — jouer `self` depuis
 * le Trash, en DERNIÈRE instruction — a **zéro occupant** au corpus. Les trois cartes dont l'effet
 * joue `self` depuis le Trash (`ogn-037-298`, `unl-025-219`, `unl-186-219`) sont toutes refusées
 * avant d'atteindre ce nœud, et aucune n'est refusée pour un rang. Écrire l'exécuteur aurait donc
 * produit un mécanisme sans occupant — ce que `.agent/ai.md` et `ADR 0024` refusent ailleurs —, et
 * ce namer est ce qui rend ce fait **mesurable** plutôt que déclaré.
 *
 * <a id="ordre"></a>
 * ## L'ordre des quatre questions est celui du Process of Play
 *
 * `{prix}` avant `{zone}` avant `{quelle carte}` : un coût ignoré (356.5) ne s'écrit nulle part dans
 * ce moteur, quelle que soit la zone ; une zone non ouverte (419.1.a) refuse avant qu'on demande
 * quelle carte. Nommer la dernière d'abord ferait porter à une carte le travail d'une autre.
 */
final class PlayEffectShape
{
    /** Le préfixe que `riftbound:effects:coverage` groupe — l'`effectId` du nœud, comme partout. */
    private const PREFIX = 'play';

    /**
     * **Le motif de refus de CE nœud**, dans le vocabulaire d'`EffectCompilationRefusal`.
     *
     * Il ne rend jamais `null` : aucune forme de `play` n'a d'exécuteur, et un `null` ici
     * affirmerait le contraire ({@see FlowShape} `#lisible-ou-nomme` porte la stance inverse, et
     * c'est parce que `[Flow]` en a un).
     *
     * @param array<string, mixed> $node
     */
    public static function nameOf(array $node): string
    {
        // 356.5 — « *ignoring any and all costs* ». Sans lecteur de cette clause, un rejeu ferait
        // payer un prix que la carte annule : le pire des deux silences.
        $ignores = $node['ignoresCost'] ?? null;

        if (is_string($ignores)) {
            return self::PREFIX.':ignores_cost:'.$ignores;
        }

        // 419.1.a — la zone d'où la carte partirait. `null` est un AVEU de la grammaire et non une
        // absence : l'artefact n'a pas enregistré d'où, donc rien ne peut l'ouvrir.
        $zone = $node['fromZone']['zoneId'] ?? null;

        if (!is_string($zone) || ZoneId::tryFrom($zone) === null) {
            return self::PREFIX.':from:unrecorded';
        }

        if ($zone !== ZoneId::Trash->value) {
            return self::PREFIX.':from:'.$zone;
        }

        if (($node['fromZone']['owner']['role'] ?? null) !== 'controller') {
            return self::PREFIX.':from:trash:not_controller';
        }

        // 419.3 — QUELLE carte. `reference.role: self` est la seule forme que la task-65 avait
        // bornée (« *play me from your trash* ») ; toute autre demande un CHOIX dans le Trash,
        // c'est-à-dire l'attente `choice` que `.agent/plateau.md#refonte-chaine-et-trash` attend.
        if (($node['target']['reference']['role'] ?? null) !== 'self') {
            return self::PREFIX.':not_self';
        }

        return self::PREFIX.':self_from_trash';
    }
}
