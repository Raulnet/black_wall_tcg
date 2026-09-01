<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Le point de passage d'un changement de zone** — `moveTo()` puis l'insertion dans la zone
 * d'arrivée, écrits UNE fois (task-55, ⚖️ n°4).
 *
 * <a id="pourquoi-un-point-de-passage"></a>
 * ## Ce que la 124.1 avait obtenu par chance, et que la 186.1 ne pouvait pas obtenir
 *
 * ```
 * 124.1. Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
 *        Modifications of all kinds cease to be tracked on it in all capacities.
 * 186.   Tokens are Created on the board or the Chain and cannot exist elsewhere.
 * 186.1. If a token is put into any Non-Board Zone besides the chain, it ceases to exist
 *        immediately after moving to its new zone.
 * ```
 *
 * La **124.1** est gratuite depuis toujours parce qu'elle porte sur l'OBJET : `CardInstance::moveTo()`
 * l'applique, donc n'importe quel appelant l'obtient sans le savoir (`ReturnToHand`
 * `#la-124-1-est-gratuite`). La **186.1** ne peut pas l'être — elle porte sur la **zone d'arrivée**,
 * c'est-à-dire sur la ligne d'après, celle que chacun des six appelants écrivait pour son compte :
 *
 * ```php
 * $zone->remove($card->instanceId);
 * $card->moveTo(ZoneId::Trash);            // 124.1, gratuite
 * $game->player($card->ownerIndex())->trash->add($card);   // et c'est ICI que la 186.1 vit
 * ```
 *
 * Écrite dans un seul handler, elle se tairait pour les cinq autres — un token défaussé
 * disparaîtrait et un token tué resterait au Trash, **sans qu'une ligne ne plante**. C'est le
 * défaut que `#grain-action` appelle un silence, et le ⚖️ n°4 le ferme en donnant à ce dépôt le
 * point de passage que la 124.1 avait obtenu par la structure plutôt que par une décision.
 *
 * <a id="ce-quil-ne-fait-pas"></a>
 * ## Il ne retire PAS de la zone de départ, et c'est une borne
 *
 * Chaque appelant sait d'où sa carte part, et il ne le sait pas de la même façon : `Discard` la
 * tient déjà par la main du siège (422.1.a), `PlayCard` par la Zone de la Chain (330.1), `Kill` et
 * `ReturnToHand` par un balayage du plateau (428.2.a, « *any zone on the board* »). Un helper qui
 * chercherait la zone de départ à leur place ferait un balayage là où deux appelants sur quatre ont
 * la réponse sous la main, et il devrait rendre un aveu que personne n'attend.
 *
 * <a id="pas-un-cas-par-zone"></a>
 * ## La condition est la RÈGLE, jamais une liste de zones
 *
 * `ZoneId::isOnBoard()` porte la scission 106/107/108 depuis toujours, et la 186.1 nomme
 * exactement son complément **moins la Chain** — que la 108.1 range en Non-Board alors qu'un token
 * y attend légitimement sa résolution (186 l'y autorise en toutes lettres). Le prédicat s'écrit
 * donc en une ligne à partir de la règle, plutôt qu'en énumérant Trash, Main Deck, Rune Deck,
 * Champion Zone, Banishment et la main — six cases dont on oublierait la sixième.
 */
final readonly class ZoneTransfer
{
    /**
     * **Déplace la carte vers `$to` et l'ajoute à la zone d'arrivée**, puis applique la 186.1.
     *
     * @param Zone $arrival la zone qui correspond à `$to` — le couple est passé plutôt que dérivé,
     *                      parce qu'un `ZoneId` ne dit pas DE QUI est la zone (127.1 : le Trash du
     *                      propriétaire, 108.7 : la main du propriétaire) et que ce choix-là
     *                      appartient à la règle qu'applique l'appelant
     */
    public function into(CardInstance $card, ZoneId $to, Zone $arrival): void
    {
        // 124.1 — dégâts, compteur de Buff, statut Empowered, Might observée et attache tombent
        // ici, quand la ligne Board / Non-Board est franchie.
        $card->moveTo($to);
        $arrival->add($card);

        $this->applyTokenCessation($card, $to, $arrival);
    }

    /**
     * **Le même geste, sous la pile** — 416.1.b / 185.2.e, le recyclage au fond du deck.
     *
     * La seule différence est l'insertion : `Recycle` remet au **fond** (`insertAt(0)`), et la
     * 185.2.e fait qu'un token y a une destination comme une carte (« *Token units, gear, and
     * spells will be recycled to the Main Deck* ») — donc il y passe par la 186.1 et cesse
     * d'exister, ce qui est ce que cette méthode existe pour ne pas oublier.
     */
    public function underneath(CardInstance $card, ZoneId $to, Zone $arrival): void
    {
        $card->moveTo($to);
        $arrival->insertAt(0, $card);

        $this->applyTokenCessation($card, $to, $arrival);
    }

    /**
     * **186.1 — un token qui atteint une Non-Board Zone autre que la Chain cesse d'exister.**
     *
     * « *immediately after moving to its new zone* » : il est donc bel et bien **arrivé** avant de
     * disparaître, ce qui n'est pas une subtilité de rédaction — un `[Deathknell]` a été annoncé
     * avant le déplacement (808.1.d.2) et un déclenchement sur la défausse crie après (422.1.b),
     * donc les deux faits se produisent sur un objet qui a réellement changé de zone. C'est
     * seulement la **trace** qui ne reste pas, et l'écrire dans l'autre ordre — ne jamais insérer —
     * ferait mentir la 124 (« *becomes a new object* ») sur un objet qui n'aurait jamais bougé.
     */
    private function applyTokenCessation(CardInstance $card, ZoneId $to, Zone $arrival): void
    {
        if (!$card->isToken || $to->isOnBoard() || $to === ZoneId::Chain) {
            return;
        }

        $arrival->remove($card->instanceId);
    }
}
