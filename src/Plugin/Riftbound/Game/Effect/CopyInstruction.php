<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **477.1.b — « *They become copies of me* »** (`Keeper of Masks`, task-181) : les objets qu'un rang
 * antérieur a CRÉÉS deviennent des copies de la source de l'effet.
 *
 * ```
 * 477.1.b.1. When one Game Object becomes a copy of another, all copyable traits replace or are added
 *            to those of the original Game Object as specified by the Game Effect directing the Copy.
 * ```
 *
 * Ce n'est pas un effet de couche stocké (`ActiveEffect`) : la copie est PERMANENTE (« *become* »,
 * sans durée) et sa caractéristique est portée par l'instance elle-même
 * ({@see \App\Plugin\Riftbound\Game\Layers\CopyOf} `#la-copie-est-une-caracteristique-derivee`). Le pas
 * agit sur les objets de son rang lié (`EffectStep::$boundToStep`), tous — « *they* » —, et lit la
 * source au moment où il s'exécute (359.3.e). **Une seule forme est lue** : la source copiée est la
 * source de l'effet (« *of me* »), la cible est ce qu'un `create_token` de la même résolution a créé.
 * Toute autre forme garde un refus nommé (`RiftboundEffectCompiler` `#devenir-une-copie`).
 */
final readonly class CopyInstruction implements CompiledInstruction
{
    /**
     * @param list<int> $ofSteps 135.2.b — les rangs dont les objets créés deviennent des copies :
     *                           « *play TWO Reflection tokens … THEY become copies* » est déroulé
     *                           en deux créations (`RiftboundEffectCompiler` `#repeat-se-deroule`),
     *                           et « *they* » les nomme toutes les deux
     */
    public function __construct(
        public array $ofSteps,
        /**
         * <a id="une-autre-source"></a>
         * **477.1.b — « *It becomes a copy of THAT UNIT* »** (`Mirror Image`, task-186) : le rang dont la
         * cible figée (355.15) est l'objet copié, `null` quand c'est la source de l'effet (« *of me* »).
         */
        public ?int $sourceStep = null,
    ) {
        if ($ofSteps === []) {
            throw new \LogicException('Rule 477.1.b: a copy effect names the objects that become copies.');
        }
    }

    public function rule(): string
    {
        return '477.1.b';
    }

    public function label(): string
    {
        return 'become_copy_of';
    }

    /**
     * `true` — le pas AGIT sur des objets, ceux de son rang lié (`EffectStep::$boundToStep`) : rien
     * n'est demandé à l'étape 2, la liaison les nomme déjà (359.3.e.14).
     */
    public function needsTarget(): bool
    {
        return true;
    }

    public function choosesFromHand(): bool
    {
        return false;
    }

    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    public function mayNameItsSource(): bool
    {
        return false;
    }

    public function takesAmount(): bool
    {
        return false;
    }

    public function needsAmount(): bool
    {
        return false;
    }
}
