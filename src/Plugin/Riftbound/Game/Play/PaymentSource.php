<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Action\AddAbility;

/**
 * Une carte du plateau qu'on peut activer **pour payer** — l'autorisation de la 357.1.a, appliquée
 * à une instance précise.
 *
 * ```
 * 357.1.a. During this step, the card's controller can use activated abilities with the Reaction
 *          tag that Add resources to add Energy and Power to pay the card's costs.
 * ```
 *
 * <a id="deux-par-rune"></a>
 * **Une rune donne DEUX sources et non une**, et c'est ce qui rend le solveur juste : la 164.2 lui
 * accorde deux capacités aux coûts distincts, et rien n'interdit d'exercer les deux à la suite —
 * `AddAbilities` le dit et la note de `CardRiftbound::getConvertedCost()` en tire toute la courbe
 * du corpus. Une rune prête offre donc `exhaust → 1 Energy` **et** `recycle → 1 Power de son
 * domaine` ; une rune déjà épuisée n'offre plus que la seconde.
 *
 * <a id="interchangeables"></a>
 * **`groupKey()` est la moitié utile de cette classe.** Deux runes Fury prêtes paient exactement de
 * la même façon : les offrir comme deux options distinctes ferait une liste de choix qui grossit
 * en `C(runes, coût)` et dont aucune entrée ne dirait quelque chose de différent d'une autre. Le
 * groupe est donc « ce que ça coûte, ce que ça rend » — et le choix réel qui subsiste, celui que
 * `AwaitingKind::Pay` pose au joueur, est **combien de chaque domaine** on veut dépenser.
 */
final readonly class PaymentSource
{
    public function __construct(
        public string $instanceId,
        public string $cardId,
        public PaymentMode $mode,
        /** Ce que l'activation met dans le Rune Pool (430.1). */
        public AddAbility $adds,
        /** Le domaine de la carte, dont un Recycle tire la couleur de son Power (164.2.b.1). */
        public ?string $domain = null,
    ) {
    }

    /** Voir `#interchangeables` — deux sources de même clef sont indiscernables pour un paiement. */
    public function groupKey(): string
    {
        return sprintf(
            '%s:%s:%s:%d',
            $this->mode->value,
            $this->domain ?? '-',
            $this->adds->resource,
            $this->adds->amount,
        );
    }

    /** Le domaine du Rune Pool que cette source alimente, ou `null` pour de l'Energy. */
    public function poolKey(): ?string
    {
        return $this->adds->isEnergy() ? null : $this->adds->poolKey();
    }
}
