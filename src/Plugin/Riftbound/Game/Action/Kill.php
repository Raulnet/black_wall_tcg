<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **428 — Kill**, la Game Action qui emmène un permanent du plateau au Trash.
 *
 * ```
 * 428.1.   Killing is the action of a Permanent going to the trash from the board.
 * 428.1.a. This can be Active or Passive.
 * 428.2.   When a permanent is killed it is placed directly in the trash from its place of origin.
 * 428.2.a. It is only considered Killed if its origin was any zone on the board.
 * 428.2.b. This is not a subset of Move.
 * ```
 *
 * <a id="deux-appelants"></a>
 * ## Une classe, deux appelants, et c'est le point
 *
 * La 428.1.a donne au Kill **deux causes** et un seul geste :
 *
 * | | Règle | Qui l'invoque |
 * |---|---|---|
 * | **Passif** | 428.1.a.2 — les Lethal Damage constatés | la routine de fin de geste (323.4, 323.5) |
 * | **Actif** | 428.1.a.1 — une Kill Instruction d'un texte de carte | `EffectExecutor`, à la résolution |
 *
 * Les deux font exactement la même chose au plateau, et les deux doivent annoncer la mort **avant**
 * de déplacer la carte. Écrire le second en recopiant le premier aurait produit deux
 * implémentations d'une règle qui n'en a qu'une — et la seconde aurait oublié un jour l'annonce,
 * qui est justement la moitié qu'on ne voit pas quand on la perd.
 *
 * <a id="annoncer-avant"></a>
 * ## Annoncer d'abord, déplacer ensuite — et le règlement le dit deux fois
 *
 * ```
 * 428.1.a.1.b. When a unit with a Deathknell or other ability that triggers on its own death is to
 *              be put in the Trash due to a Kill Instruction, it first has any such ability added
 *              to the chain as a Pending Item. Note the unit's location, attributes, and other
 *              relevant information […] before completing this Kill Instruction.
 * 808.1.d.2.   The trigger will be added to the chain as a Pending Item before the card with an
 *              ability that triggers on its own death is moved to the trash.
 * ```
 *
 * D'où **deux méthodes et pas une** : le Kill passif annonce TOUTES les morts d'un même constat
 * avant d'en déplacer aucune (323.4 puis 323.5, deux boucles), là où une Kill Instruction n'en
 * traite qu'une et enchaîne les deux gestes. `byInstruction()` est ce raccourci, et il ne fait rien
 * de plus que les appeler dans l'ordre.
 *
 * <a id="par-evenement"></a>
 * **L'annonce est un ÉVÉNEMENT, jamais un item posé sur la Chain**, et c'est la même répartition
 * que la routine de fin de geste : *quelle* carte porte un Deathknell est une donnée du **corpus**,
 * que `Game/` ne lit jamais. `RiftboundTriggerDetector` draine la file à la fin du pas et pose
 * l'item ; ici on note la mort, et c'est tout ce que la 808.1.d.3 demande.
 */
final readonly class Kill
{
    public function __construct(
        // 186.1 (task-55) — le point de passage d'un changement de zone : il porte le `moveTo()`
        // que `toTrash()` écrivait, plus la cessation d'un token que la 186.1 impose.
        private ZoneTransfer $zones,
    ) {
    }

    /**
     * **323.4 / 428.1.a.1.b / 808.1.d.2** — noter la mort **avant** que la carte ne bouge.
     *
     * L'événement porte l'objet mort (`sourceInstanceId`), ce que la 808.1.d.3 appelle prendre note
     * de sa localisation et de ses attributs : c'est ce que le détecteur relit ensuite par son
     * *look-back*, la carte étant déjà au Trash quand il regarde.
     */
    public function announce(Boardgame $game, CardInstance $card, ?ChainItemKind $cause = null): void
    {
        $game->emit(new EmittedEvent(
            GameEvent::PermanentKilled,
            $card->controllerIndex(),
            $card->instanceId,
            facts: $cause === null
                ? EventFacts::none()
                : EventFacts::none()->with(EventFact::CauseKind, $cause->value),
        ));
    }

    /**
     * **428.2 / 428.2.a** — la carte va **directement** au Trash de son **propriétaire**.
     *
     * « Directement », donc aucun Move (428.2.b) : la 319.8 ne s'applique pas, et ce qui rend le
     * ménage suivant nécessaire est la 319.6 — des Game Objects ont quitté le Board.
     *
     * Le propriétaire et non le contrôleur, 127.1 en faisant le Trash de celui-là. La distinction
     * est vide tant que rien ne change de contrôleur (189), et l'écrire juste coûte un appel.
     *
     * `CardInstance::moveTo()` efface les dégâts au passage (124.1), ce qui est la règle et non un
     * ménage : la carte au Trash est un **nouvel** objet.
     *
     * @return bool `false` quand la carte n'était sur aucune zone du plateau — 428.2.a en fait
     *              alors autre chose qu'un Kill. Le cas est réel : une cible peut avoir quitté le
     *              plateau entre le choix (355.5) et la résolution (359.3.e.2)
     */
    public function toTrash(Boardgame $game, CardInstance $card): bool
    {
        $zone = $this->zoneHolding($game, $card);

        if ($zone === null) {
            return false;
        }

        $zone->remove($card->instanceId);
        // 124.1 (les dégâts tombent ici) et 186.1 (un token cesse d'exister au Trash), les deux
        // portées par le point de passage unique ({@see ZoneTransfer}).
        $this->zones->into($card, ZoneId::Trash, $game->player($card->ownerIndex())->trash);

        return true;
    }

    /**
     * **428.1.a.1 — l'Active Kill**, c'est-à-dire les deux gestes dans l'ordre que la 428.1.a.1.b
     * impose (`#annoncer-avant`).
     *
     * **L'annonce a lieu même si le déplacement échoue**, et c'est délibéré : les deux réponses
     * viennent de règles différentes. `toTrash()` rend `false` quand la carte n'est plus sur le
     * Board, ce que la 359.3.e.2 traite comme une instruction qu'on ne peut pas suivre ; mais une
     * carte qui vient d'être annoncée morte et qu'on ne trouve plus est un état que rien de ce
     * moteur ne produit — l'atomicité de la 340.1 interdit qu'autre chose se glisse entre les deux
     * lignes. Inverser l'ordre pour « ne pas annoncer pour rien » ferait perdre l'annonce dans le
     * seul cas où elle compte.
     */
    public function byInstruction(Boardgame $game, CardInstance $card): bool
    {
        // <a id="avec-un-sort"></a>
        // **355.9.a.2 — « *When you kill a unit WITH A SPELL* »**, et ce que la charge utile
        // nomme est la SORTE de l'item qui résout (task-98, ⚖️ n°4).
        //
        // ```
        // 340.1.  Resolve the most recently placed Chain Item.
        // 355.9.a.2 "Spell" and "ability" refer to objects on the Chain unless specified otherwise.
        // ```
        //
        // **La cause se LIT sur la Chain plutôt que de descendre en argument**, et la 340.1 la
        // désigne sans ambiguïté : une instruction ne s'exécute que pendant la résolution d'un
        // item, et cet item est celui du dessus. C'est la stance d'`atABattlefield()` — le lieu
        // se lit après coup sur le plateau plutôt que dans un champ de plus — et elle évite de
        // traverser `EffectExecutor::perform()` avec un paramètre dont un seul handler a l'usage.
        //
        // **Ce n'est PAS `announce()` qui le fait**, et c'est ce qui rend la lettre vraie : un Kill
        // par dégâts LÉTAUX (323.5) passe par `announce()` sans item du tout, donc la clef est
        // ABSENTE et « *with a spell* » ne part pas — le sort a infligé des dégâts, il n'a pas tué
        // ({@see \App\Plugin\Riftbound\Game\Trigger\EventFacts} `#absente`).
        $this->announce($game, $card, $game->topChainItem()?->kind);

        return $this->toTrash($game, $card);
    }

    /**
     * La zone qui tient cette carte, ou `null` si aucune.
     *
     * `allZones()` balaie le plateau entier, ce qui est ce que la 428.2.a demande — « *any zone on
     * the board* » — plutôt qu'une liste de zones que chaque appelant devrait tenir à jour.
     */
    private function zoneHolding(Boardgame $game, CardInstance $card): ?Zone
    {
        foreach ($game->allZones() as $zone) {
            if ($zone->contains($card->instanceId)) {
                return $zone;
            }
        }

        return null;
    }
}
