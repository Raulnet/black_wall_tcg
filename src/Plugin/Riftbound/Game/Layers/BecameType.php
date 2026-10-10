<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **479.2.a — les TYPES et la BASE MIGHT qu'un effet a posés sur un objet** (task-220, schéma 1.99,
 * `Lady of Clockwork` : « *It becomes a unit gear with Might equal to its Energy cost until you choose another gear
 * with me* »).
 *
 * ```
 * 479.2.a. This layer deals with effects that grant, remove, or replace inherent traits of Game Objects.
 *          Name Supertype Type Tags Controller Cost Domain Base Might Base Might Bonus
 * 479.2.b. Effects for this layer can be identified by the phrase "become(s)", …
 * 148.     Gear are: …   (« Unit Gear » : un objet des deux types)
 * ```
 *
 * <a id="sur-lobjet"></a>
 * ## Sur l'objet, comme les tags gagnés — et pas dans la liste des effets actifs
 *
 * Le type est lu par UN lecteur, `PrintedCharacteristics::cardTypesOf()` (`ReadsDeclaredCharacteristics`), qui ne
 * reçoit que l'instance : la question « est-ce une unité » est posée par l'offre du Move (144), la désignation
 * (355.9), le Cleanup (149.3) et une trentaine d'autres sites, dont aucun n'a le plateau sous la main pour relire
 * `Boardgame::$activeEffects`. Le trait posé vit donc là où vivent déjà les tags GAGNÉS (`CardInstance`
 * `#les-tags-gagnes`, schéma 1.82) — la même couche, la même raison —, et la Base Might avec lui : c'est le nombre
 * que `mightOf()` rend à la place de l'imprimé (un gear n'en imprime aucune), sur lequel le `LayersResolver` applique
 * ensuite les couches 2 à 4 comme sur toute Might de base.
 *
 * <a id="la-pose-suivante"></a>
 * ## « *until you choose another gear with me* » — la pose suivante de la MÊME source retire celle-ci
 *
 * Aucune règle ne nomme ce « *until* » (le seul « *until* » du règlement est la 359.3.e.16, la durée d'une
 * retardée) ; la 478.4 dit qu'un retrait est distinct d'une application. La lecture retenue est donc un INVARIANT
 * par source et non une durée que le Cleanup réévaluerait : `$sourceInstanceId` dit qui l'a posé, et la pose
 * suivante par cette source retire d'abord la précédente (`EffectExecutor` `#un-type-pose`) — un seul unit gear par
 * Lady à la fois. Re-choisir le même gear le repose. Comme tout trait modifié, il tombe aussi avec l'objet qui
 * franchit la ligne Board / hors Board (124.1, `CardInstance::moveTo()`).
 *
 * @see \App\Plugin\Riftbound\Game\CardInstance::becameType()  qui le porte
 * @see ReadsDeclaredCharacteristics                          qui le lit (types et Base Might)
 */
final readonly class BecameType implements \JsonSerializable
{
    /**
     * @param list<string> $cardTypeIds les types POSÉS — ils REMPLACENT ceux de l'objet (479.2.a « *replace* »)
     * @param int          $baseMight   la Base Might posée, arrêtée à l'application (206 : un coût imprimé)
     */
    public function __construct(
        public array $cardTypeIds,
        public int $baseMight,
        public ?string $sourceInstanceId,
    ) {
        if ($cardTypeIds === [] || $baseMight < 0) {
            throw new \LogicException('Rule 479.2.a: a posed type names at least one type and a Base Might of 0 or more.');
        }
    }

    /** @return array{cardTypeIds: list<string>, baseMight: int, source: string|null} */
    public function jsonSerialize(): array
    {
        return ['cardTypeIds' => $this->cardTypeIds, 'baseMight' => $this->baseMight, 'source' => $this->sourceInstanceId];
    }

    /**
     * Une valeur malformée LÈVE, la stance de `gainedTags` : un type posé illisible n'est pas une absence.
     *
     * @param mixed $data
     */
    public static function fromArray($data): self
    {
        $types = is_array($data) ? ($data['cardTypeIds'] ?? null) : null;

        if (!is_array($types) || !is_int($data['baseMight'] ?? null) || array_filter($types, 'is_string') !== $types
            || !(is_string($data['source'] ?? null) || ($data['source'] ?? null) === null)
        ) {
            throw new \InvalidArgumentException('Schema 1.99: "becameType" carries card types, a Base Might and a source.');
        }

        return new self(array_values($types), $data['baseMight'], $data['source'] ?? null);
    }
}
