<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * <a id="ce-quon-paie"></a>
 * **CE QUE CE PAIEMENT PAIE** — le paramètre que le ⚖️ n°3 de la task-104 ajoute à toute question
 * de couverture, et la raison pour laquelle la task-102 avait écarté son ⚖️ n°4.
 *
 * ```
 * 356.7.   Costs may be Energy costs, Power costs, or non-standard costs.
 * 444.1.   … pay the Total Cost from the Rune Pool.
 * 054.     (Can't beats Can)
 * ```
 *
 * Tant que tout ce qu'un Rune Pool porte est librement dépensable, « ce pool couvre-t-il ce
 * coût ? » n'a besoin que du coût. Une **poche fléchée** (377.2.b) change la question : la même
 * Energy couvre un sort et ne couvre pas une unité, donc la couverture doit savoir **ce qu'elle
 * paie**. C'est ce que cet objet transporte, et rien d'autre.
 *
 * <a id="trois-formes"></a>
 * ## Trois formes, et la troisième est un aveu utile
 *
 * | Forme | Ce qu'on paie | Ce qu'une poche d'action admet |
 * |---|---|---|
 * | `playing()` | une CARTE qu'on joue (353) | `action: play` sur un de ses types |
 * | `activating()` | une CAPACITÉ ACTIVÉE d'une source (399) | `action: activate_ability` sur un de ses types |
 * | `other()` | tout le reste — le coût de base d'une déclenchée (383.3.b), un coût optionnel en résolution (383.3.a.3) | **aucune** |
 *
 * La troisième n'est pas un défaut : la 383.3.b fait payer une capacité que **personne n'a
 * activée**, donc « *only to play spells* » ne l'admet pas et « *only during showdowns* » peut
 * l'admettre. Une poche qui n'admet pas un paiement n'est **pas comptée** — elle n'est pas
 * refusée, elle n'existe pas pour cette question-là.
 *
 * <a id="null-est-sûr"></a>
 * ## `null` n'est pas une forme, c'est l'absence de question
 *
 * Les lecteurs qui ne paient rien — la projection, le rapport de fin de tour — passent `null` aux
 * accesseurs de pool, et ce qu'ils obtiennent est le pool **libre** seul. C'est le côté sûr : un
 * écran qui compterait une poche fléchée annoncerait une Energy que le geste ne pourra pas
 * dépenser.
 */
final readonly class Payable
{
    /**
     * @param list<string> $cardTypeIds les classifications de la carte jouée, ou de la SOURCE de
     *                                  la capacité activée (818.1 : c'est la carte qui porte la
     *                                  capacité que « *activated abilities of units* » nomme)
     */
    private function __construct(
        public ?PayableAction $action,
        public array $cardTypeIds,
        private bool $inShowdown,
    ) {
    }

    /** @param list<string> $cardTypeIds */
    public static function playing(array $cardTypeIds, bool $inShowdown = false): self
    {
        return new self(PayableAction::Play, $cardTypeIds, $inShowdown);
    }

    /** @param list<string> $cardTypeIds */
    public static function activating(array $cardTypeIds, bool $inShowdown = false): self
    {
        return new self(PayableAction::ActivateAbility, $cardTypeIds, $inShowdown);
    }

    /** `#trois-formes` — un paiement qui n'est ni un jeu ni une activation. */
    public static function other(bool $inShowdown = false): self
    {
        return new self(null, [], $inShowdown);
    }

    /** 308 — la fenêtre que ce paiement traverse est-elle celle que la borne nomme ? */
    public function inWindow(PurposeWindow $window): bool
    {
        return match ($window) {
            PurposeWindow::Showdown => $this->inShowdown,
        };
    }
}
