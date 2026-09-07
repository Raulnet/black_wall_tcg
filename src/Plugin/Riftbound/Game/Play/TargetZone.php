<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **355.9.a / 419.3 — la ZONE où l'on cherche la carte que la 419.3 fait jouer.**
 *
 * ```
 * 355.9.a.   It is a permanent or rune on the board, a spell or ability on the Chain, a player or
 *            zone, or A CARD IN A ZONE OTHER THAN THE BOARD.
 * 355.9.a.1. "Unit," "gear," and "rune" refer to objects on the Board unless specified otherwise.
 * 419.1.a.   By default, a player can only Play cards from their hand or their Chosen Champion zone.
 * ```
 *
 * <a id="pourquoi-ici"></a>
 * ## Le SECOND champ de {@see TargetRequirement} qui change la zone balayée, après `onChain`
 *
 * Les cinq autres critères se lisent **sur une candidate** ; celui-ci dit qu'il n'y a aucune
 * candidate du Board du tout. C'est la stance d'`onChain` (355.9.a.2) poussée à une troisième
 * famille de la 355.9.a — « *a card in a zone other than the Board* » —, et la règle en donne
 * l'exemple : la 355.9.a écrit « *"Recycle a unit from your trash" targets a unit card in your
 * trash* ». Une carte qu'un effet fait jouer se DÉSIGNE, à l'étape 2 du Process of Play et non en
 * résolution (355.12).
 *
 * <a id="le-controleur"></a>
 * ## Toujours celle du CHOISISSEUR, jamais une zone nommée d'un autre siège
 *
 * Les deux valeurs sont lues relativement au contrôleur de l'item (740.1.a), comme
 * {@see TargetController} : le corpus n'écrit que « *from your trash* » et « *from hand* », et un
 * « *from an opponent's hand* » serait une forme que le compilateur refuse par son nom plutôt
 * qu'une valeur de plus posée d'avance.
 *
 * <a id="linformation"></a>
 * ## Les deux zones n'ont PAS le même statut d'information, et ça se voit dans la projection
 *
 * Le Trash est public (108.2.d) : ses candidates voyagent comme celles du Board. Une main ne l'est
 * pas (108.7), donc le `detail` de l'attente est **masqué** pour l'autre siège — la forme de la
 * 422.1.a mot pour mot (`.agent/routing.md`). C'est la seule conséquence que ce champ ait hors du
 * balayage.
 */
enum TargetZone: string
{
    /** 108.2.d — le Trash du contrôleur, une zone PUBLIQUE. */
    case Trash = 'trash';

    /** 108.7 — la main du contrôleur, une zone PRIVÉE. */
    case Hand = 'hand';

    /** 108.7 — les candidates de cette zone sont-elles de l'Information Privée ? */
    public function isPrivate(): bool
    {
        return $this === self::Hand;
    }
}
