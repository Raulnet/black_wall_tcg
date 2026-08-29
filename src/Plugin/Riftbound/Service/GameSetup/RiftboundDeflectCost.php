<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **809 — ce que coûte, en plus, le fait d'avoir CHOISI ces cibles-là.**
 *
 * ```
 * 356.2.a.2. The cost imposed by the Deflect keyword is a Mandatory Additional Cost.
 * 809.1.c.   "Spells and abilities an opponent controls that target [me] cost an amount of Power
 *            equal to [Deflect Value] more to play as an additional cost for each time they
 *            choose [me]."
 * 809.1.c.1. The Power used to pay this cost may always be of any Domain.
 * 809.1.d.   It is an effect that imposes a Mandatory Additional Cost on Spells and Abilities that
 *            choose the Game Object that has this ability.
 * ```
 *
 * <a id="qui"></a>
 * ## Pourquoi une classe de `Service/` et pas une méthode de `Game/`
 *
 * La Deflect Value est **imprimée sur la carte visée**, donc elle vient du corpus — et `Game/` n'en
 * lit aucun (§7.3). C'est la frontière qu'`UnitMight` a posée la première et que
 * `PrintedCharacteristics` a redite : le moteur reçoit le nombre, il ne va pas le chercher. D'où le
 * `int $deflectSurcharge` de `PlayCard::complete()`, à côté d'`$isNonUnitGear` et de `$ambushes`.
 *
 * <a id="pour-chaque-fois"></a>
 * ## « *for each time they choose [me]* » — une SOMME sur les choix, pas sur les unités
 *
 * La 809.1.c compte les **désignations** et non les objets distincts : `Icathian Rain` (six
 * `deal_damage`) qui vise six fois la même unité à `[Deflect 2]` en doit douze. La boucle porte donc
 * sur les rangs d'instruction (`RiftboundTargetChoice::chosenOn()`), jamais sur un ensemble
 * dédoublonné — et c'est le seul endroit du dossier où un identifiant d'instance répété compte deux
 * fois.
 *
 * <a id="opponent"></a>
 * ## Seulement pour un ADVERSAIRE de la source
 *
 * « *Spells and abilities an **opponent** controls* » : viser sa propre unité à Deflect est gratuit.
 * La comparaison se fait avec le **contrôleur de l'item** — celui qui paie — et non avec le joueur
 * du tour, la même relativité que `TargetController` `#relatif` : une Reaction se joue sur le tour
 * d'en face, donc lire le tour ferait payer le mauvais siège.
 *
 * <a id="la-source-a-disparu"></a>
 * **Une cible introuvable ne coûte rien**, et c'est l'aveu sûr : entre le choix (355.5) et le
 * paiement (357), une Reaction peut avoir tué l'unité visée. Compter une Deflect Value pour un
 * objet que le plateau ne porte plus ferait payer un prix que rien ne justifie ; la 359.3.e.6
 * ignorera l'instruction à la résolution, et la 405.1 relira la légalité des cibles.
 */
final readonly class RiftboundDeflectCost
{
    public function __construct(
        private RiftboundEffectCompiler $effects,
    ) {
    }

    /**
     * **809.1.c** — le surcoût que ces désignations imposent au siège `$controllerIndex`, en Power
     * de n'importe quel domaine.
     *
     * @param list<string> $instanceIds les objets choisis, **dans l'ordre et avec leurs répétitions**
     *                                  (`#pour-chaque-fois`)
     */
    public function surchargeOn(Boardgame $board, int $controllerIndex, array $instanceIds): int
    {
        $total = 0;

        foreach ($instanceIds as $instanceId) {
            $total += $this->valueOf($board, $controllerIndex, $board->findCard($instanceId));
        }

        return $total;
    }

    /**
     * **809.1.b.2 / 809.1.c** — ce que coûte de choisir CET objet-là, `0` quand il ne taxe rien.
     *
     * Les deux moitiés de la question sont ici et pas ailleurs : la valeur (le corpus) et le camp
     * (le plateau). Les séparer laisserait un appelant lire l'une sans l'autre, c'est-à-dire faire
     * payer un joueur pour sa propre unité.
     */
    public function valueOf(Boardgame $board, int $controllerIndex, ?CardInstance $card): int
    {
        if ($card === null || $card->controllerIndex() === $controllerIndex) {
            // `#la-source-a-disparu` et `#opponent` — deux raisons différentes de ne rien devoir, et
            // la même réponse.
            return 0;
        }

        return $this->effects->deflectValueOf($card->cardId);
    }
}
