<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Chain;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * La Chain (règles 327-331) — **une, jamais deux, et elle n'existe que tant qu'elle porte un item**.
 *
 * ```
 * 330.   The Chain exists as long as a Chain Item is on it.
 * 330.1. Only one Chain can exist at a time.
 * 330.2. If a card or token would begin to be played while a Chain already exists, it is placed
 *        on the existing Chain.
 * ```
 *
 * <a id="unique"></a>
 * **La 330.1 est tenue par la forme et non par une garde.** Une partie porte exactement un objet
 * `Chain`, monté par le constructeur de `Boardgame` ou relu d'un snapshot, et **aucune API n'en
 * rend ni n'en accepte un second** : pas de setter, pas de fabrique publique, pas d'accesseur qui
 * lâche la référence à un appelant. « Créer une Chain » n'est donc pas une opération qui existe —
 * `push()` est la seule façon d'y mettre quelque chose, et c'est mot pour mot la 330.2. Une garde
 * qui *vérifierait* l'unicité supposerait qu'on puisse essayer ; on ne peut pas.
 *
 * **« Exister » est donc `!isEmpty()`, pas `!== null`.** La 330 attache l'existence à la présence
 * d'un item, ce qui rend `309.1` (« *if a Chain exists, the turn is in a Closed State* »)
 * directement lisible : `TurnState` se dérive de la longueur de cette liste et de rien d'autre.
 *
 * <a id="deux-collections"></a>
 * **Deux collections et une seule Chain.** La 328 fait aussi de la Chain une *Non-Board Zone* :
 * le carton d'un sort y est posé pendant qu'il est joué. La `Zone` porte donc les **cartes**, la
 * liste porte les **items**, et `instanceId` les relie (`ChainItem` docblock `#zone`). Les
 * séparer n'est pas un choix de commodité : une capacité activée est un item sans carte, et une
 * `Zone` seule ne saurait pas la représenter.
 *
 * **LIFO à la résolution, FIFO à la finalisation**, et le règlement le dit deux fois plutôt
 * qu'une parce que ce sont deux ordres opposés sur la même liste :
 *
 * | Étape | Ordre | Règle |
 * |---|---|---|
 * | Finalize | le **plus ancien** item Pending | 337.1, 337.1.b |
 * | Resolve | le **plus récent** item Finalized | 340.1 |
 *
 * @see ChainProcess pour la FEPR elle-même (337-340), qui est le seul appelant légitime de `pop()`
 */
final class Chain implements \JsonSerializable
{
    /**
     * 328 — la Non-Board Zone où les cartes attendent pendant qu'elles sont jouées.
     *
     * Publique et `readonly` comme les zones de `Player` : c'est une collection de cartes que le
     * Process of Play (349, task-03) alimentera, et la protéger derrière des délégations n'ajoute
     * rien qu'un étage.
     */
    public readonly Zone $zone;

    /** @var list<ChainItem> du plus ancien au plus récent — voir le tableau du docblock de classe. */
    private array $items = [];

    /**
     * Combien de joueurs ont passé Priority **d'affilée sans rien ajouter à la Chain** (339.1).
     *
     * <a id="passes"></a>
     * **Il est stocké parce que rien ne le dérive.** La 339.1 fait résoudre « *if all players have
     * passed Priority in sequence* » : c'est une propriété de la **suite** des passes, pas de
     * l'état. Deux plateaux où la Chain porte un item et où l'adversaire a Priority sont
     * identiques, que ce soit parce qu'on vient de finaliser (339.2 en a passé une) ou parce que
     * le contrôleur a passé le premier — et l'un doit résoudre au prochain pass, l'autre non.
     *
     * Il retombe à zéro dès qu'un item est ajouté, ce qui est le « *without adding any items to
     * the Chain* » de la 339.1 pris au mot : `push()` est le seul endroit qui le remet à zéro.
     */
    private int $passesInSequence = 0;

    public function __construct()
    {
        // `ordered: true` — GameStructure.json le déclare ainsi pour la Chain, et les deux ordres
        // du docblock de classe sont la raison : une pile dont l'ordre ne compterait pas ne
        // saurait dire ni « le plus ancien » ni « le plus récent ».
        $this->zone = new Zone(ZoneId::Chain, ordered: true);
    }

    /** 330 — la Chain « existe » tant qu'un item est dessus, et pas une seconde de plus. */
    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    /** @return list<ChainItem> */
    public function items(): array
    {
        return $this->items;
    }

    /**
     * 330.2 — un item de plus **sur la Chain existante**, qui est la seule qu'il y ait.
     *
     * Remet à zéro le compte de passes de la 339.1 : ajouter un item, c'est précisément ce qui
     * empêche que « tous les joueurs ont passé d'affilée » soit encore vrai.
     */
    public function push(ChainItem $item): void
    {
        $this->items[] = $item;
        $this->passesInSequence = 0;
    }

    /** 340.1 / 340.4 — le plus récent item : celui qui résout, et dont le contrôleur reçoit Priority. */
    public function top(): ?ChainItem
    {
        return $this->items === [] ? null : $this->items[count($this->items) - 1];
    }

    /**
     * 340.1 — le plus récent item quitte la Chain pour résoudre. LIFO, et c'est la règle qui le dit.
     *
     * **Le compte de passes repart de zéro**, pour la même raison que `push()` : les passes de la
     * 339.1 portaient sur l'item qui vient de résoudre, et la 340.4 rouvre une étape 2 neuve pour
     * l'item suivant. Les reporter ferait résoudre le second sans que personne ait pu répondre.
     */
    public function pop(): ?ChainItem
    {
        $this->passesInSequence = 0;

        return array_pop($this->items);
    }

    /**
     * 337.2 — **cet** item quitte la Chain, où qu'il soit dans la liste.
     *
     * L'exception que la règle nomme, et la seule : « *If, after finalizing the Chain Item, **that
     * item** is a Unit, Gear, or an ability that Adds resources, **it** resolves immediately* ».
     * `pop()` reste le chemin de la 340.1 et de tout le reste ; celui-ci n'existe que parce qu'un
     * déclenchement détecté pendant qu'une carte attend son paiement (445) se retrouve **au-dessus**
     * d'elle — voir `PlayCard` `#337-2`.
     *
     * Comparé par identité et non par `instanceId` : la 383.3 pose une capacité dont l'`instanceId`
     * est celui de sa **source**, donc deux items de la Chain peuvent parfaitement le partager.
     */
    public function remove(ChainItem $item): ?ChainItem
    {
        foreach ($this->items as $position => $candidate) {
            if ($candidate !== $item) {
                continue;
            }

            // `array_splice` et non unset+array_values : il retire en préservant la forme `list<>`
            // que la propriété promet, là où l'`unset` intermédiaire la casse le temps d'une ligne.
            array_splice($this->items, $position, 1);
            // Même raison que `pop()` : les passes de la 339.1 portaient sur l'item qui vient de
            // partir, et l'étape 2 de l'item suivant doit repartir neuve.
            $this->passesInSequence = 0;

            return $item;
        }

        return null;
    }

    /**
     * 337.1 / 337.1.b — le plus **ancien** item encore Pending : celui que la FEPR finalise ensuite.
     *
     * `null` répond à la fois « la Chain est vide » et « tout est finalisé » (337.4), qui sont deux
     * situations différentes pour l'appelant mais la même réponse à *cette* question.
     */
    public function oldestPending(): ?ChainItem
    {
        foreach ($this->items as $item) {
            if ($item->isPending()) {
                return $item;
            }
        }

        return null;
    }

    /** Voir `#passes` — 339.1 compte les passes consécutives, pas l'état du plateau. */
    public function passesInSequence(): int
    {
        return $this->passesInSequence;
    }

    /** 338.1.b.1 — un joueur vient de passer Priority sans rien avoir ajouté. */
    public function recordPass(): void
    {
        $this->passesInSequence++;
    }

    /**
     * @return array{zone: Zone, items: list<ChainItem>, passesInSequence: int}
     */
    public function jsonSerialize(): array
    {
        return [
            'zone' => $this->zone,
            'items' => $this->items,
            'passesInSequence' => $this->passesInSequence,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $chain = new self();

        // Un état 1.6 sérialisait `chain` comme une `Zone` nue, sans items — et il ne pouvait pas
        // en porter : rien ne posait quoi que ce soit sur cette zone en partie réelle, la Chain
        // n'ayant aucun producteur avant cette tranche. Il est donc lu comme une Chain vide plutôt
        // que migré, exactement comme le compteur `recycledRunes` d'un état 1.4.
        if (!isset($data['items'])) {
            return $chain;
        }

        foreach ($data['zone']['cards'] ?? [] as $card) {
            $chain->zone->add(CardInstance::fromArray($card));
        }
        foreach ($data['items'] as $item) {
            $chain->items[] = ChainItem::fromArray($item);
        }
        $chain->passesInSequence = (int) ($data['passesInSequence'] ?? 0);

        return $chain;
    }
}
