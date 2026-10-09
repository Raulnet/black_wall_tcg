<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Showdown;

/**
 * **La première réponse offerte** — le premier aveu de la fenêtre d'un Showdown qui JOUE (347.1).
 *
 * <a id="aveu"></a>
 * ## Ce n'est pas une stratégie, et son nom le dit
 *
 * Elle prend le premier geste que l'offre énumère, dans l'ordre de
 * `RiftboundTurnActions::forShowdown()` — une carte avant une capacité —, **sans rien juger**. Elle
 * ne lit donc ni le lieu du Showdown ni les garnisons que {@see ShowdownView}
 * `#la-fenetre-est-un-lieu` lui sert : c'est le jumeau exact de
 * {@see \App\Plugin\Riftbound\Game\Decision\Reaction\FirstReactionPolicy} `#aveu` pour la 338.1 et
 * de {@see \App\Plugin\Riftbound\Game\Decision\Target\FirstLegalTargetPolicy} `#aveu` pour la
 * 355.8 : un choix déterministe et arbitraire, nommé pour ce qu'il est.
 *
 * <a id="le-mecanisme-et-pas-la-decision"></a>
 * ## Pourquoi elle est le SEUL voisin que la task-115 écrit
 *
 * Le cadrage initial prévoyait aussi une politique qui **note** (`best_score`) et un défaut décidé
 * sur une mesure ; Raulnet les a sortis du périmètre le 2026-09-14 et en a tiré une règle générale,
 * l'[ADR 0065](../../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md) :
 * *« mécaniquement un CPU doit pouvoir réagir en `[Reaction]` ou `[Action]`, ensuite quelle décision
 * il prend se fera avec le plan de jeu et les différentes simulations »*. Cette classe est donc le
 * **mécanisme** et rien d'autre : elle démontre qu'un siège CPU peut jouer dans un Showdown, par le
 * chemin de l'humain et avec une ligne de journal qui le nomme. Ce qu'il *devrait* jouer n'est pas
 * une question qu'on répond ici.
 *
 * <a id="elle-ne-choisit-pas-sa-cible"></a>
 * **Elle ne choisit ni la Location, ni la cible, ni le paiement**, et c'est une propriété du moteur
 * et non une limite de cette classe : la 347.1.a met la carte sur la Chain « *as normal* », donc la
 * 355.2, la 355.8 et la 445 s'ouvrent **après**, comme des attentes à part, et les politiques du
 * profil y répondent (`first_location`, `first_legal_target`, `most_runes_ready`). Un siège qui joue
 * `Falling Comet` sous cette politique vise donc la première unité légale, ce qui est un second
 * aveu et non celui-ci.
 */
final readonly class FirstShowdownPlayPolicy implements ShowdownPolicy
{
    public const NAME = 'first_showdown_play';

    public function name(): string
    {
        return self::NAME;
    }

    /**
     * Le premier geste qui ne soit pas la passe, ou `null` quand la fenêtre n'offre qu'elle.
     *
     * **`null` quand il n'y a rien à jouer n'est pas une décision de passer**, et la nuance se lit
     * dans le journal plutôt qu'ici : l'appelant consigne `only_legal_action` quand l'offre n'avait
     * qu'une entrée (`RiftboundAdvanceSession` `#passe`), donc cette politique ne peut pas se voir
     * créditer d'un choix qu'elle n'a pas eu à faire.
     */
    public function choose(ShowdownView $view): ?string
    {
        return $view->firstAnswer();
    }
}
