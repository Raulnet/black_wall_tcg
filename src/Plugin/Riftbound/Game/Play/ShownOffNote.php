<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Effect\DerivedStat;

/**
 * **832.1.d.1 — la NOTE prise sur l'objet montré, à l'instant où il est montré** (task-224, schéma 1.102,
 * [ADR 0147](../../../../../docs/adr/0147-schema-1-102-et-cardast-2-188-show-off-la-note-de-lobjet-montre.md)).
 *
 * ```
 * 832.1.d.   Linked abilities and instructions can reference information about the shown off object/s.
 * 832.1.d.1. The information referenced in this way is checked when the card/s in question are shown off
 *            during finalization. Any later changes to the shown off objects will not be considered.
 * ```
 *
 * <a id="ce-qui-se-note"></a>
 * ## Ce qui se note, et rien de plus (⚖️ n°2 de la task-224)
 *
 * Ce qu'une instruction liée du corpus relit : la **Might courante** (710 — `Primordial Roar`, l'exemple même
 * de la règle), le **coût de Power** (`The Empyrean`), le **coût d'Energy** (l'« *[Object]* » de `Rousing
 * Display` en parle) et les **types de carte** (« *if you showed off A UNIT* » se lit sans l'objet). « *On ne
 * stocke que ce que rien ne redérive* » : trois réactions plus tard, l'objet peut avoir changé de Might, de
 * zone ou de contrôleur, et la règle dit précisément que ces changements ne comptent pas — donc la note se
 * STOCKE, sur le modèle de `DepartureNote` (808.1.d.3) et de `ChainItem` `#la-might-notee`. Une
 * caractéristique de plus se rajouterait à la clef sans en changer la forme.
 *
 * **Le moteur ne la calcule pas** : `Game/` ne lit aucun corpus (§7.3). Le service qui énumère l'offre
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundShowOffChoice}) la prend au moment de la réponse et
 * la passe à `PlayCard`, qui l'applique — ADR 0065.
 */
final readonly class ShownOffNote implements \JsonSerializable
{
    /**
     * @param int|null     $might      710 — la Might courante, `null` pour un objet qui n'est pas une Unit
     * @param list<string> $cardTypes  133.3 — les types imprimés (`unit`, `gear`, `spell`…)
     */
    public function __construct(
        public string $instanceId,
        public ?int $might,
        public int $energyCost,
        public int $powerCost,
        public array $cardTypes,
    ) {
    }

    /**
     * **832.1.d — la caractéristique NOTÉE que lit un montant lié**, ou `null` quand la note n'en porte
     * pas (la Might d'une carte qui n'est pas une Unit) : l'instruction est alors ignorée (359.3.e.6).
     */
    public function stat(DerivedStat $stat): ?int
    {
        return match ($stat) {
            DerivedStat::Might => $this->might,
            DerivedStat::EnergyCost => $this->energyCost,
            DerivedStat::PowerCost => $this->powerCost,
            DerivedStat::MarkedDamage => null,
        };
    }

    /**
     * « *If you showed off A UNIT* » — l'objet noté était-il de l'un de ces types ? `[]` n'exige rien
     * (« *If you showed off* », « *a card* »).
     *
     * @param list<string> $cardTypes
     */
    public function isOfType(array $cardTypes): bool
    {
        return $cardTypes === [] || array_intersect($cardTypes, $this->cardTypes) !== [];
    }

    /**
     * @return array{instanceId: string, might: int|null, energyCost: int, powerCost: int, cardTypes: list<string>}
     */
    public function jsonSerialize(): array
    {
        return [
            'instanceId' => $this->instanceId,
            'might' => $this->might,
            'energyCost' => $this->energyCost,
            'powerCost' => $this->powerCost,
            'cardTypes' => $this->cardTypes,
        ];
    }

    /**
     * La relecture LÈVE sur une note malformée : une note perdue à moitié ferait répondre « non » à une
     * condition que la carte remplit, sans erreur et sans trace.
     *
     * @throws \UnexpectedValueException
     */
    public static function fromArray(mixed $data): self
    {
        $types = is_array($data) ? ($data['cardTypes'] ?? null) : null;

        if (!is_array($data) || !is_string($data['instanceId'] ?? null)
            || !(is_int($data['might'] ?? null) || ($data['might'] ?? null) === null)
            || !is_int($data['energyCost'] ?? null) || !is_int($data['powerCost'] ?? null)
            || !is_array($types) || !array_is_list($types) || array_filter($types, is_string(...)) !== $types
        ) {
            throw new \UnexpectedValueException('Rule 832.1.d.1: a shown off note is malformed.');
        }

        return new self($data['instanceId'], $data['might'], $data['energyCost'], $data['powerCost'], $types);
    }
}
