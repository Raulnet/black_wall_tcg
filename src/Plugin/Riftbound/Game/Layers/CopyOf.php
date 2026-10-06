<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **477.1.b — un objet DEVENU la copie d'un autre**, et ce qu'il garde de lui-même (task-181, schéma
 * 1.79, ⚖️ n°1 en A).
 *
 * ```
 * 477.1.b.     Copy effects are applied in this layer.
 * 477.1.b.1.   When one Game Object becomes a copy of another, all copyable traits replace or are
 *              added to those of the original Game Object as specified by the Game Effect directing
 *              the Copy.
 * 477.1.b.1.a. Copyable traits are: Name Super Type Type Tags Cost Domain Rules Text
 * 477.1.b.1.b. … By default, those are the printed traits of the Game Object. When a Game Object
 *              becomes a copy of something, its copyable traits are updated to the new traits it
 *              has received.
 * ```
 *
 * <a id="la-copie-est-une-caracteristique-derivee"></a>
 * ## La copie est une caractéristique DÉRIVÉE de l'instance, lue par tout lecteur sans en changer un
 *
 * Les traits copiables sont exactement ceux qu'un `cardId` porte au corpus — nom, types, tags, coût,
 * domaines et Rules Text. L'objet devenu copie porte donc le `cardId` de ce qu'il copie
 * ({@see \App\Plugin\Riftbound\Game\CardInstance::becomingACopyOf()}), et TOUT lecteur des
 * caractéristiques imprimées (`RiftboundPrintedCharacteristics`, la source unique du texte
 * {@see TextCopies} et ses vingt et un lecteurs, la projection) lit la copie par le chemin qu'il
 * lisait déjà : aucun texte n'est dupliqué, aucun lecteur n'apprend un second chemin.
 *
 * Ce que cette marque porte est ce que la 477.1.b.1.a ne COPIE PAS et que l'objet garde de lui-même :
 * sa Might imprimée (une `Reflection` copie de `Keeper of Masks` a 0 Might, 187.6, et non 1) et
 * l'identifiant de ce qu'il était, que rien ne relit mais qu'un payload doit pouvoir dire. Une copie
 * de copie copie les traits REÇUS (477.1.b.1.b) — le `cardId` déjà réécrit — et garde la marque
 * d'origine de l'objet.
 */
final readonly class CopyOf implements \JsonSerializable
{
    public function __construct(
        /** l'identifiant de ce que l'objet était avant de devenir une copie */
        public string $ownCardId,
        /** 477.1.b.1.a — la Might imprimée de l'objet lui-même, que la copie ne remplace pas */
        public ?int $ownMight,
    ) {
        if ($ownCardId === '') {
            throw new \LogicException('Rule 477.1.b: a copy remembers what the object was.');
        }
    }

    /** @return array{ownCardId: string, ownMight: int|null} */
    public function jsonSerialize(): array
    {
        return ['ownCardId' => $this->ownCardId, 'ownMight' => $this->ownMight];
    }

    /**
     * **La relecture LÈVE** sur une marque qui ne dit pas ce que l'objet était, ou dont la Might n'est
     * pas un entier : un payload d'un moteur plus récent ne se lit pas à moitié.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $own = $data['ownCardId'] ?? null;
        $might = $data['ownMight'] ?? null;

        if (!is_string($own) || ($might !== null && !is_int($might))) {
            throw new \InvalidArgumentException('Schema 1.79: "copyOf" names the object and its own Might.');
        }

        return new self($own, $might);
    }
}
