<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **355.9.b — l'objet qu'une clause de ciblage met HORS de sa population** : « *another* ».
 *
 * ```
 * 355.9.b.    Restrictions on targets are additional requirements that a target must fulfill…
 * 359.3.e.14. Some instructions reference a target chosen by a previous instruction…
 * 740.1.a.    "Friendly" and "my" are relative to the source of the ability.
 * ```
 *
 * <a id="deux-formes-un-champ"></a>
 * ## Deux formes et UN champ, parce qu'une exclusion est une
 *
 * Le corpus écrit « *another* » de deux façons, et la règle qui les distingue n'est pas la même :
 *
 * | Ce que l'artefact porte | La carte | Ce que ça exclut |
 * |---|---|---|
 * | `{role: self}` | `Ribbon Dancer`, `Undertitan`, `Yuumi` — « *another friendly unit* » | la **SOURCE** de la capacité (740.1.a lue à l'envers) |
 * | `{role: target_binding, targetBindingId: X}` | `Defiant Dance` — « *and **another** unit* » | l'objet que le pas X a **désigné** (359.3.e.14) |
 *
 * Deux champs booléens auraient dit la même chose en laissant un troisième cas — « *another
 * Dragon* », une exclusion par caractéristique — en ajouter un quatrième. Un vocabulaire fermé de
 * deux formes dit ce que le corpus écrit, et un cas de plus s'y ajoute sans champ de plus.
 *
 * <a id="un-rang-jamais-une-instance"></a>
 * **La seconde forme porte un RANG et jamais une instance**, la stance de `$boundToStep`
 * ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep} `#la-troisieme`) et de `MightBound` : une
 * contrainte est une valeur de **compilation** (`TargetRequirement` `#pourquoi-pas-l-instance`), et
 * l'objet désigné est un fait de **partie** que la 355.15 fige dans les `choices` de l'item. Y
 * mettre l'instance aurait fait d'un cache de corpus un état de partie.
 *
 * <a id="rien-nest-stocke"></a>
 * **Rien n'est stocké et aucun schéma ne monte** : l'exclusion se recompile avec le reste de la
 * contrainte, et ce qu'elle lit — la source de l'item, ou la table de la 355.15 — est déjà porté
 * par le plateau.
 */
final readonly class TargetExclusion
{
    /**
     * @param int|null $ofStep 359.3.e.14 — le rang du pas dont la cible est exclue, `null` quand
     *                         c'est la SOURCE de la capacité qui l'est (740.1.a)
     */
    private function __construct(public ?int $ofStep)
    {
    }

    /** 740.1.a — « *another friendly unit* » : la source de la capacité n'est pas une candidate. */
    public static function source(): self
    {
        return new self(null);
    }

    /** 359.3.e.14 — « *and **another** unit* » : l'objet désigné au rang cité n'en est pas une. */
    public static function ofStep(int $rank): self
    {
        return new self($rank);
    }

    /** `true` quand l'objet exclu est la source de la capacité et non une cible antérieure. */
    public function isSource(): bool
    {
        return $this->ofStep === null;
    }

    /**
     * **L'instance que cette exclusion écarte**, ou `null` quand elle n'en désigne aucune.
     *
     * `null` est un **aveu sans conséquence** : une liaison morte (le pas cité n'a rien désigné)
     * n'écarte personne, ce qui offre MOINS de restriction que la carte — donc plus, en candidates.
     * Elle ne peut pas se produire ici : le compilateur refuse une liaison qu'aucun rang ne résout,
     * exactement comme il le fait pour une borne de Might.
     *
     * @param array<int, string> $chosen 355.15 — les cibles figées, clefées par le rang du pas
     */
    public function excluded(?string $sourceInstanceId, array $chosen): ?string
    {
        return $this->ofStep === null ? $sourceInstanceId : ($chosen[$this->ofStep] ?? null);
    }

    /** Ce que la contrainte dit d'elle-même, pour un journal et un écran. */
    public function describe(): string
    {
        return $this->ofStep === null ? 'source' : 'step:' . $this->ofStep;
    }
}
