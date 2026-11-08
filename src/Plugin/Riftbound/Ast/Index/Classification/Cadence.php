<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **La cadence d'une capacité** — combien de fois elle agit : le vocabulaire fermé que `docs/etude/variables.md`
 * (ch. 5) nomme « *one_shot / repeatable / recurring / static* ». Il nomme ; il ne classe aucune carte (E2 2.3).
 *
 * <a id="genre"></a>
 * ## Chaque cadence est produite par un genre de capacité de l'AST
 *
 * Le genre est le `kind` d'un `AbilityNode` de `Resources/Schema/CardAst.schema.json`, et chaque genre cite la
 * famille d'abilities que la 361.1 énumère :
 *
 * - `one_shot` ← `spell_effect` : l'effet d'un sort (153), joué une fois puis résolu ;
 * - `repeatable` ← `activated` : « *repeatable effects with a cost* » (376, 377), à chaque paiement ;
 * - `recurring` ← `triggered` : « *repeatable effects that happen when a Condition is met* » (382, 383), à chaque
 *   condition remplie, sans que personne ne paie ;
 * - `static` ← `static` (363, 364 : « *statements of fact* ») et `replacement` (367 ; 368.1 : « *Passive
 *   Abilities can be Replacement Effects* ») — en vigueur tant que la source l'est, sans aller sur la chaîne.
 *
 * <a id="sans-cadence"></a>
 * ## Les genres sans cadence propre
 *
 * {@see self::ofAbilityKind()} leur répond `null`, jamais une cadence par défaut :
 *
 * - `keyword` — un mot-clé est un *Passive*, *Triggered* ou *Activated Ability keyword* selon sa règle (806 à
 *   832) : sa cadence est celle du genre que sa règle nomme, que 2.3 lit sur le mot-clé ;
 * - `additional_cost`, `alternate_play_cost` — un coût du jeu de la carte, pas une capacité qui agit ;
 * - `unresolved` — une capacité que le compilateur n'a pas lue.
 *
 * Une capacité différée (`delayed_ability`, 390) n'est pas un genre de tête : c'est un nœud d'effet, et la 391.1
 * lui donne le type de la capacité qu'elle porte.
 *
 * <a id="ferme"></a>
 * ## Fermé
 *
 * Ajouter un cas, ou rattacher un genre à une autre cadence, est une **montée de version de l'index général**
 * (section `classification`, E2 1.5). Un genre que le schéma ajoute sans être rangé ici fait lever
 * {@see self::ofAbilityKind()}.
 */
enum Cadence: string
{
    /** `spell_effect` — 153, l'effet d'un sort. */
    case OneShot = 'one_shot';

    /** `activated` — 376, à chaque activation payée. */
    case Repeatable = 'repeatable';

    /** `triggered` — 382, à chaque condition remplie. */
    case Recurring = 'recurring';

    /** `static`, `replacement` — 363 et 367, en vigueur sans aller sur la chaîne. */
    case Static = 'static';

    /**
     * Les genres de tête qui ne produisent aucune cadence par eux-mêmes — `#sans-cadence`.
     *
     * @var list<string>
     */
    public const WITHOUT_CADENCE = ['keyword', 'additional_cost', 'alternate_play_cost', 'unresolved'];

    /**
     * Le genre de capacité → la cadence, clefé par la valeur du cas.
     *
     * @var array<string, list<string>>
     */
    private const KINDS = [
        'one_shot' => ['spell_effect'],
        'repeatable' => ['activated'],
        'recurring' => ['triggered'],
        'static' => ['static', 'replacement'],
    ];

    /**
     * La cadence d'un `kind` d'`AbilityNode` ; `null` pour un genre de `#sans-cadence`.
     *
     * @throws \InvalidArgumentException un genre que la table ne range pas
     */
    public static function ofAbilityKind(string $kind): ?self
    {
        foreach (self::KINDS as $cadence => $kinds) {
            if (\in_array($kind, $kinds, true)) {
                return self::from($cadence);
            }
        }

        if (\in_array($kind, self::WITHOUT_CADENCE, true)) {
            return null;
        }

        throw new \InvalidArgumentException(sprintf(
            'Ability kind "%s" has no Cadence: rank it, or name it without one (an index version bump).',
            $kind,
        ));
    }

    /**
     * Les genres d'`AbilityNode` qui produisent cette cadence.
     *
     * @return list<string>
     */
    public function abilityKinds(): array
    {
        return self::KINDS[$this->value];
    }

    /** La règle qui définit le genre — un numéro de `document/RULES_INDEX.md`. */
    public function rule(): string
    {
        return match ($this) {
            self::OneShot => '153',
            self::Repeatable => '376',
            self::Recurring => '382',
            self::Static => '363',
        };
    }
}
