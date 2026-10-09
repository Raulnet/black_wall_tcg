<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * Priority et Focus (règle **311**, « Priority and Focus ») — **deux droits distincts, et quatre
 * lois qui vivent dans les mutateurs plutôt que chez les appelants**.
 *
 * La 311 est un titre : ce qu'elle recouvre est écrit en 312 (Priority) et 313 (Focus), et les
 * quatre lois que cette classe encode sont numérotées 313.2 à 313.5.
 *
 * | Loi | Règle | Où elle est tenue |
 * |---|---|---|
 * | gagner Focus donne aussi Priority | 313.2 | `gainFocus()` |
 * | passer Priority ne fait pas perdre Focus | 313.3 | `grantPriorityTo()`, qui ne touche pas au Focus |
 * | Focus sans Priority n'autorise aucune Discretionary Action | 313.4 | `mayTakeDiscretionaryActions()` |
 * | en Neutral State, personne n'a Focus | 313.5 | `Boardgame::grantFocus()` refuse, `Boardgame::focusIndex()` rend `null` |
 *
 * La quatrième est la seule qui ne soit pas tenue ici, et elle ne peut pas l'être : « Neutral
 * State » est une propriété du **plateau** (308.2), que cet objet ne connaît pas. Elle est donc
 * tenue deux fois là où l'information existe — en écriture (on refuse d'accorder un Focus qu'aucun
 * état ne permet) et en lecture (un Focus qui aurait survécu à un changement d'état ne serait
 * jamais rendu).
 *
 * <a id="mutateurs"></a>
 * **Pourquoi dans les mutateurs et pas chez l'appelant.** La 313.2 est une conséquence
 * automatique : un appelant qui écrirait `gainFocus(1)` puis `grantPriorityTo(1)` tiendrait la
 * règle une fois et l'oublierait au deuxième site. Une loi tenue par convention est une loi qu'on
 * finit par ne plus tenir — c'est le même raisonnement qui met la 430.2 dans `AddAbilities` plutôt
 * que dans ses appelants.
 *
 * <a id="deux-champs"></a>
 * **Deux champs et non un état combiné**, parce que les deux droits se déplacent séparément : la
 * 313.3 les sépare explicitement (on passe l'un en gardant l'autre), et la 312.2.b ne les
 * réunit que dans un sens. Un unique champ « qui joue » ne pourrait pas représenter le joueur qui
 * a le Focus pendant que son adversaire a Priority — soit exactement l'état d'un Showdown en
 * cours de résolution.
 *
 * <a id="focus-producteur"></a>
 * **Le Focus a son producteur depuis la task-06**, et l'anticipation a payé exactement comme elle
 * l'annonçait : les quatre lois étaient écrites et testées sur cet objet avant qu'un seul Showdown
 * n'existe, donc le Combat les a **trouvées tenues** au lieu d'avoir à les redécouvrir. La 345 et la
 * 466.2.c.1.a l'accordent au joueur qui a appliqué Contested, `Boardgame::grantFocus()` ne refuse plus
 * dès qu'un Showdown est ouvert, et `Boardgame::clearFocus()` le retire quand la 348 ferme la
 * fenêtre.
 *
 * La loi 4 (313.5) cesse donc d'être vraie par vacuité et devient une vraie garde : elle sépare deux
 * états que le moteur atteint tous les deux.
 */
final class PriorityAndFocus implements \JsonSerializable
{
    public function __construct(
        private ?int $priorityIndex = null,
        private ?int $focusIndex = null,
    ) {
    }

    /**
     * 312 — le siège qui détient Priority, ou `null` si personne ne l'a.
     *
     * La 312.1.b fait de `null` une réponse complète et non une absence : « *if no player has
     * Priority, no player can take Discretionary Actions* ». C'est l'état pendant qu'un item de
     * la Chain est en cours de finalisation (337.1.a : finaliser ne passe pas Priority).
     */
    public function priorityIndex(): ?int
    {
        return $this->priorityIndex;
    }

    /** 313 — le siège qui détient le Focus. `null` hors Showdown, ce que la 313.5 impose. */
    public function focusIndex(): ?int
    {
        return $this->focusIndex;
    }

    /**
     * 312.3 — Priority est créée si personne ne l'a, sinon prise à celui qui l'avait.
     *
     * **Et le Focus n'est pas touché : c'est la 313.3 elle-même** (« *a player who passes Priority
     * retains Focus* »), tenue en ne faisant rien plutôt qu'en écrivant une ligne. C'est pour ça
     * qu'il n'y a pas de `passPriorityTo()` en plus de celle-ci : passer et accorder déplacent le
     * même droit sous deux règles, et deux méthodes identiques inviteraient à en corriger une
     * seule.
     *
     * `null` retire Priority à tout le monde — l'état de la 312.1.b, et celui où la Chain se vide.
     */
    public function grantPriorityTo(?int $seatIndex): void
    {
        $this->priorityIndex = $seatIndex;
    }

    /**
     * 313.2 — « *a player who gains Focus also gains Priority* ».
     *
     * L'ordre compte à la lecture : le Focus est le droit accordé, Priority en est la conséquence
     * automatique, et 312.2.b le redit dans l'autre sens (on reçoit Priority *parce qu'*on gagne
     * le Focus). Un appelant n'a donc jamais à accorder les deux.
     */
    public function gainFocus(int $seatIndex): void
    {
        $this->focusIndex = $seatIndex;
        $this->grantPriorityTo($seatIndex);
    }

    /**
     * 313.5 — plus personne n'a le Focus, parce que le tour vient de redevenir Neutral.
     *
     * **Elle ne touche pas à Priority, et c'est la 313.3 en miroir** : perdre le Focus n'est pas
     * perdre Priority. La 348 ferme le Showdown alors que le joueur qui vient de passer garde
     * parfaitement le droit d'agir en Main Phase — c'est la 312.2.a qui décidera, et elle est
     * dérivée (`Boardgame::priorityIndex()`), donc rien n'est à effacer ici.
     */
    public function loseFocus(): void
    {
        $this->focusIndex = null;
    }

    /**
     * 313.4 / 312.1.a — ce siège peut-il prendre une Discretionary Action **en ce qui concerne ces
     * deux droits** ?
     *
     * La réponse est « il a Priority », et le Focus n'y ajoute rien : la 313.4 dit qu'un joueur ne
     * peut pas agir avec le Focus sans avoir Priority, donc le Focus n'est jamais une permission à
     * lui seul. Ce qu'il fait, la 313.1 le dit ailleurs — il *ouvre* la fenêtre du Showdown Open,
     * et c'est 312.2.b qui transforme cette ouverture en Priority.
     *
     * **Ce n'est pas toute la question de la légalité** : le timing (309.1.a, 313.1.a) et le coût
     * (445) sont d'autres refus, ailleurs. Celui-ci ne répond que du droit d'agir.
     */
    public function mayTakeDiscretionaryActions(int $seatIndex): bool
    {
        return $this->priorityIndex === $seatIndex;
    }

    /**
     * @return array{priority: int|null, focus: int|null}
     */
    public function jsonSerialize(): array
    {
        return [
            'priority' => $this->priorityIndex,
            'focus' => $this->focusIndex,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            priorityIndex: isset($data['priority']) ? (int) $data['priority'] : null,
            focusIndex: isset($data['focus']) ? (int) $data['focus'] : null,
        );
    }
}
