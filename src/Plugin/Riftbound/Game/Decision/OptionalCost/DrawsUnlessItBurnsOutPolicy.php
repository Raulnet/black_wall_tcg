<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\OptionalCost;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * **383.3.a.3 / 414.4.b / 432 — un siège CPU accepte un « *you may draw N* », SAUF si la pioche ferait un Burn Out**
 * (task-232, ⚖️ n°2 en C précisé ; [ADR 0158](../../../../../../docs/adr/0158-le-cpu-refuse-par-defaut-une-reponse-optionnelle-au-resultat-negatif.md)).
 *
 * ```
 * 414.4.   If a player attempts to draw more cards than are available in their Main Deck, they do the following:
 * 414.4.b. Perform a Burn Out.
 * 432.2.c. Chooses an opponent to gain 1 point.
 * ```
 *
 * <a id="le-premier-cas-de-ladr-0158"></a>
 * ## Le premier cas de l'ADR 0158, et un fait de la règle — jamais une pondération
 *
 * « *Par défaut, s'il le peut, le CPU refuse une action qui donne un résultat négatif.* » Piocher une carte sans
 * coût ne se pèse pas (414) ; piocher dans un Main Deck qui ne la porte pas donne un point à l'adversaire (432.2.c) —
 * un résultat négatif que la règle écrit, lisible sans rien peser. La politique ne lit donc que deux nombres
 * ({@see OptionalDrawView}) : accepter quand le Main Deck couvre la pioche, décliner sinon.
 *
 * **La carte qui recycle n'est PAS une condition du refus** (Raulnet, 2026-10-15) : remplir son deck
 * (`fills:recycle:self`) est ce que le CPU joue ENSUITE, une affaire de sa politique de jeu et pas de cette réponse.
 * **Générique à tout « *you may draw N* »** optionnel nu, jamais à `Seraphine, Inspiring` : le site
 * (`RiftboundAdvanceSession` `#une-pioche-optionnelle`) l'appelle dès que le pas en attente est une pioche du siège
 * qui répond, et `decided_by` porte ce nom ; `alternatives` montre que l'autre réponse était offerte.
 */
final readonly class DrawsUnlessItBurnsOutPolicy implements NamedPolicy
{
    public const NAME = 'draws_unless_burn_out';

    public function name(): string
    {
        return self::NAME;
    }

    public function draws(OptionalDrawView $view): bool
    {
        return !$view->burnsOut();
    }
}
