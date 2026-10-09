<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * <a id="une-relation"></a>
 * **355.9.b (task-208) — une RELATION que la candidate doit entretenir avec un autre objet**, et l'objet qu'elle
 * décrit : « *a friendly unit that's IN COMBAT WITH an enemy Fury unit or that's BEING CHOSEN BY an enemy Fury
 * spell* » (`Decree of Focus`).
 *
 * ```
 * 355.9.b. It meets all targeting restrictions.
 * ```
 *
 * Une relation n'est pas un critère de la candidate seule (un état, un type, un domaine) : elle se lit sur le plateau
 * entre la candidate et un AUTRE objet, que la relation décrit par sa classification, son camp (relatif au siège qui
 * choisit, 740.1.a) et ses domaines (au moins un, la stance de `TargetRequirement` `#lun-de-ces-domaines`). La
 * clause les porte en DISJONCTION ({@see TargetRequirement::$anyOfRelations}) : la candidate est admise quand AU MOINS
 * UNE tient, pour N relations.
 */
final readonly class TargetRelation
{
    /**
     * @param list<string> $cardTypeIds la classification de l'autre objet (`unit`, `spell`)
     * @param list<string> $anyDomains  ses domaines, au moins un — `[]` n'écarte personne
     */
    public function __construct(
        public TargetRelationKind $kind,
        public ?TargetController $controller,
        public array $cardTypeIds,
        public array $anyDomains = [],
    ) {
        if ($cardTypeIds === []) {
            throw new \LogicException('Rule 355.9.b: a relation names the kind of object it relates the candidate to.');
        }
    }

    /**
     * L'autre objet, décrit par ce que la relation en dit : sa classification (au moins une), son camp relatif au
     * siège qui choisit, ses domaines (au moins un).
     *
     * @param list<string> $types   les classifications imprimées de l'autre objet
     * @param list<string> $domains ses domaines imprimés
     */
    public function admitsOther(int $chooserIndex, int $controllerIndex, array $types, array $domains): bool
    {
        return array_intersect($this->cardTypeIds, $types) !== []
            && $this->controller?->admits($chooserIndex, $controllerIndex) !== false
            && ($this->anyDomains === [] || array_intersect($this->anyDomains, $domains) !== []);
    }

    /** Ce que `TargetRequirement::jsonSerialize()` publie de la relation. */
    public function describe(): string
    {
        return sprintf(
            '%s:%s:%s:%s',
            $this->kind->value,
            $this->controller === null ? 'any' : $this->controller->value,
            implode('+', $this->cardTypeIds),
            implode('+', $this->anyDomains),
        );
    }
}
