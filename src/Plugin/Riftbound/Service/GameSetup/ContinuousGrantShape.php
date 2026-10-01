<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\GrantableKeyword;
use App\Plugin\Riftbound\Game\Layers\GrantableKeywords;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;

/**
 * **La forme d'un accord CONTINU, lue une seule fois pour les deux familles qui en portent un**
 * (363, 477).
 *
 * ```
 * 363.       Passive Abilities are Abilities that apply as long as their source is on the board.
 * 477.2.     Ability-Altering Effects … grant, remove, or replace the abilities of Game Objects.
 * 477.3.     Arithmetic … the mathematics of increasing and decreasing the numeric values.
 * 828.1.b.1. [Empowered] > [Text] is functionally short for "While I have the Empowered status,
 *            this card gains '[Text]'."
 * ```
 *
 * <a id="deux-familles-un-lecteur"></a>
 * ## Pourquoi elle a été EXTRAITE d'`EmpoweredAbility` (task-43, tranche 2)
 *
 * Elle vivait en privé dans `EmpoweredAbility` tant qu'une seule famille posait la question. Il y
 * en a deux depuis que les passives de la 363 ont un lecteur, et **elles lisent le même nœud** :
 * une durée qui doit être `permanent` (une passive n'a pas de durée, elle a une condition), une
 * couche, une opération, et un montant **constant**. La seconde l'aurait recopiée, ce que
 * `#jamais-deux-listes` refuse — et une copie qui dérive ici ferait qu'un `[Empowered] > +1 [M]`
 * et un « *Other friendly units have +1 [M]* » cesseraient d'être appliqués de la même façon.
 *
 * <a id="ce-quelle-ne-lit-pas"></a>
 * ## Ce qu'elle ne lit PAS, et c'est ce qui la garde partageable : la CIBLE
 *
 * Les deux familles ne visent pas la même chose et **la règle le dit différemment** : la 828.1.b.1
 * écrit « *this card gains* » (la source, toujours) et la 363 laisse la carte écrire qui elle veut
 * (« *Other friendly units…* »). Chaque famille lit donc son `target` elle-même, avec la clause de
 * sa règle, et n'appelle celle-ci qu'ensuite. Mettre le ciblage ici aurait demandé un paramètre
 * qui dirait laquelle des deux règles appliquer, c'est-à-dire les deux familles dans une classe
 * qui prétend n'en connaître aucune.
 *
 * <a id="le-prefixe"></a>
 * ## Le préfixe de refus est un ARGUMENT, et c'est ce qui garde le rapport lisible
 *
 * `unsupported_ability: static:empowered:duration:none` et `static:duration:none` disent la même
 * chose de deux familles, et `riftbound:effects:coverage` doit pouvoir les compter séparément :
 * l'une est la task-41, l'autre la task-43. Le motif porte donc la famille en tête, comme
 * `AdditionalCostShape` `#ce-quon-nomme` le fait pour les deux sites de la 356.2.
 *
 * @see EmpoweredAbility 828 — la famille conditionnée au statut
 * @see PassiveAbility   363 — la famille qui s'applique tant que la source est sur le Board
 * @see ContinuousGrant  ce qu'elle rend
 */
final class ContinuousGrantShape
{
    /** 363 — une passive n'a pas de durée, elle a une condition. Toute autre est refusée. */
    private const PERMANENT = 'permanent';

    private const MIGHT = 'might';

    /**
     * **Les pas d'un `[Text]`**, une `sequence` aplatie ou le nœud seul.
     *
     * Mesuré : douze des 44 Dependent Abilities du corpus portent une `sequence` — « *I have
     * [Deflect] and [Assault 2]* » (ven-001-166) —, et deux des passives de la 363 aussi. Rendre
     * un seul accord aurait demandé de choisir lequel, ce qu'aucune règle ne dit.
     *
     * @param array<string, mixed>|mixed $modifier
     *
     * @return list<array<string, mixed>>
     *
     * @throws EffectNotCompilable
     */
    public static function stepsOf(mixed $modifier, string $prefix): array
    {
        if (!is_array($modifier)) {
            throw self::refuse($prefix, 'shape');
        }

        $steps = ($modifier['kind'] ?? null) === 'sequence'
            ? ($modifier['steps'] ?? null)
            : [$modifier];

        if (!is_array($steps) || $steps === []) {
            throw self::refuse($prefix, 'sequence:shape');
        }

        $flattened = [];

        foreach ($steps as $step) {
            if (!is_array($step)) {
                throw self::refuse($prefix, 'shape');
            }

            $flattened[] = $step;
        }

        return $flattened;
    }

    /**
     * **Ce pas est-il un `modifier` ?** — la première question, et elle porte la SORTE dans son
     * refus.
     *
     * 828.1.b.1 comme 363 : le texte d'une passive peut être n'importe quelle capacité, et ce
     * moteur n'en applique que deux couches. Le motif nomme donc la sorte et jamais la carte, la
     * stance des onze lignes de `conditional:` de la task-35.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    public static function assertIsModifier(array $step, string $prefix): void
    {
        $kind = $step['kind'] ?? null;

        if ($kind !== 'modifier') {
            throw self::refuse($prefix, is_string($kind) ? $kind : 'shape');
        }
    }

    /**
     * **L'accord que ce pas porte**, ou un refus qui nomme ce qu'il demanderait d'autre.
     *
     * La cible a déjà été lue par la famille appelante (`#ce-quelle-ne-lit-pas`) ; ce qui reste est
     * ce que les deux partagent — la durée, la couche, l'opération et le montant.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    public static function grantOf(array $step, string $prefix): ContinuousGrant
    {
        // 363 — une passive s'applique tant que sa source est sur le Board. Une durée est donc une
        // forme que la règle ne prévoit pas ici, et l'ignorer ferait expirer à la 317.2.c un effet
        // que rien n'a posé.
        $duration = $step['duration'] ?? null;
        $durationKind = is_array($duration) ? ($duration['kind'] ?? null) : null;

        if ($durationKind !== self::PERMANENT || ($duration['condition'] ?? null) !== null) {
            throw self::refuse($prefix, 'duration:'.(is_string($durationKind) ? $durationKind : 'none'));
        }

        $layerId = is_string($step['layer'] ?? null) ? $step['layer'] : 'malformed';
        $layer = EffectLayer::tryFrom($layerId) ?? throw self::refuse($prefix, 'layer:'.$layerId);

        $operationId = is_string($step['operation'] ?? null) ? $step['operation'] : 'malformed';
        $operation = ModifierOperation::tryFrom($operationId)
            ?? throw self::refuse($prefix, 'operation:'.$operationId);

        return match ($layer) {
            EffectLayer::Ability => self::abilityGrant($step, $operation, $prefix),
            EffectLayer::Arithmetic => self::arithmeticGrant($step, $operation, $prefix),
            // 477.1 — une passive qui POSE une Might se relirait à chaque passe du point fixe, et
            // la couche Trait n'est écrite que pour un effet ARRÊTÉ (task-149, `LayersResolver`
            // `#la-couche-trait`). Zéro occupant, refusé par son nom comme avant.
            EffectLayer::Trait => throw self::refuse($prefix, 'layer:'.$layer->value),
        };
    }

    /**
     * **477.2 — « *I have [Assault 2]* »**, la couche Ability d'une passive.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function abilityGrant(
        array $step,
        ModifierOperation $operation,
        string $prefix,
    ): ContinuousGrant {
        if ($operation !== ModifierOperation::GrantKeyword) {
            throw self::refuse($prefix, 'operation:'.$operation->value);
        }

        $granted = is_string($step['grantedKeywordId'] ?? null) ? $step['grantedKeywordId'] : 'none';

        // La famille décide, comme partout (`GrantableKeyword` `#pas-de-predicat`), et le refus est
        // celui du reste du dépôt — un mot-clef qu'aucune famille n'applique se refuse sous son
        // propre nom et non sous celui de la passive qui l'accorde.
        $keyword = GrantableKeywords::tryFrom($granted)
            ?? throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedKeyword,
                'grant_keyword:'.$granted,
            );

        // 812.1.b.1 — un mot-clef dont la capacité est **sur la carte** ne s'accorde pas comme les
        // autres : accorder `[Legion]` à un objet dont le texte n'écrit aucun `[Text]` ne rendrait
        // rien Actif, donc l'accepter serait accorder un mot qui ne fait rien. Le refus garde le
        // verdict que ce dépôt rendait avant la task-111, quand `tryFrom()` ne connaissait pas
        // l'identifiant — **zéro occupant mesuré** : aucun nœud du corpus n'accorde un `[Legion]`.
        if ($keyword instanceof TriggeredKeyword && !$keyword->synthesizesItsAbility()) {
            throw self::refuse($prefix, 'grant_keyword:'.$keyword->value.':dependent');
        }

        // <a id="un-x-compte"></a>
        // 807.1.b / 807.2 (task-168) — « *I have [Assault] equal to the number of enemy units here* »
        // (`Ancient Warmonger`, `Repair Specialist`) : le X du mot-clef est un COMPTE, la réciproque
        // de la lecture d'une valeur de mot-clef (164). Il suit le régime d'un +X [M] compté
        // (`#le-montant-compte`) : le facteur reste le montant, la population part sur l'accord, et
        // le résolveur fait le produit à chaque passe (`LayersResolver` `#le-compte-dune-passive`).
        // Une passive n'est jamais « snapshottée » (477.3.b ne vaut que hors passive).
        $amount = $step['amount'] ?? null;

        if (is_array($amount) && ($amount['kind'] ?? null) !== 'constant' && GrantableKeywords::carriesAValue($keyword)) {
            try {
                $derived = DerivedAmountShape::read($amount, allowsMight: false, allowsStat: false, countsAZone: true);
            } catch (UnreadableDerivedAmount $refusal) {
                throw self::refuse($prefix, 'grant_keyword:amount:'.$refusal->detail);
            }

            return new ContinuousGrant(
                EffectLayer::Ability,
                $operation,
                $keyword,
                $derived->playerStat !== null ? 1 : (int) $derived->factor,
                $derived->population,
                $derived->playerStat,
            );
        }

        return new ContinuousGrant(
            EffectLayer::Ability,
            $operation,
            $keyword,
            self::grantedValue($step, $keyword, $prefix),
        );
    }

    /**
     * **477.3 — « *I have +1 [M]* »**, la couche Arithmetic d'une passive.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function arithmeticGrant(
        array $step,
        ModifierOperation $operation,
        string $prefix,
    ): ContinuousGrant {
        // 477.3.a nomme trois attributs et ce résolveur n'en lit qu'un — la même borne que
        // `arithmeticModifier()`, et le même motif nommé.
        if (($step['attribute'] ?? null) !== self::MIGHT) {
            $attribute = $step['attribute'] ?? null;

            throw self::refuse($prefix, 'attribute:'.(is_string($attribute) ? $attribute : 'none'));
        }

        if ($operation === ModifierOperation::GrantKeyword) {
            throw self::refuse($prefix, 'operation:'.$operation->value);
        }

        $amount = $step['amount'] ?? null;

        // <a id="le-montant-compte"></a>
        // **477.3 / 476 — « *I have +1 [M] for each friendly gear* » est LU depuis la task-101**, et
        // seulement sous la forme d'un COMPTE : le facteur reste le montant, la population part sur
        // l'accord, et le résolveur fait le produit à chaque passe du point fixe
        // ({@see \App\Plugin\Riftbound\Game\Layers\LayersResolver} `#le-compte-dune-passive`).
        //
        // **Ce qui reste refusé l'est par la 476 et non par un lecteur manquant** : une population
        // qui lirait une Might relancerait le point fixe sur lui-même
        // ({@see DerivedAmountShape} `#la-borne-de-la-476`), et un `stat_ref` serait la dépendance
        // de la 478-479 que `LayersResolver` `#snapshotting` déclare sans producteur.
        if (is_array($amount) && ($amount['kind'] ?? null) !== 'constant') {
            try {
                $derived = DerivedAmountShape::read($amount, allowsMight: false, allowsStat: false, countsAZone: true);
            } catch (UnreadableDerivedAmount $refusal) {
                throw self::refuse($prefix, 'amount:'.$refusal->detail);
            }

            return new ContinuousGrant(
                EffectLayer::Arithmetic,
                $operation,
                null,
                // 194 — une ressource du joueur a un facteur implicite de 1 (`#une-ressource-du-joueur`).
                $derived->playerStat !== null ? 1 : (int) $derived->factor,
                $derived->population,
                $derived->playerStat,
            );
        }

        if (!is_array($amount) || !is_int($amount['amount'] ?? null)) {
            $kind = is_array($amount) ? ($amount['kind'] ?? null) : null;

            throw self::refuse($prefix, 'amount:'.(is_string($kind) ? $kind : 'none'));
        }

        // 477.3.e — le signe est porté par l'opération et jamais par le montant
        // (`ModifierOperation` `#pas-un-signe`), donc un montant négatif est une forme que rien ne
        // lit plutôt qu'une baisse déguisée.
        if ($amount['amount'] < 0) {
            throw self::refuse($prefix, 'amount:negative');
        }

        return new ContinuousGrant(EffectLayer::Arithmetic, $operation, null, $amount['amount']);
    }

    /**
     * **807.1.b.3** — le X du mot-clef accordé, ou 1 quand la carte l'omet, ou 0 s'il est redondant.
     *
     * C'est la même résolution d'implicite que `grantedKeywordValue()` fait pour un pas de
     * résolution, et elle est refaite ici plutôt que partagée pour la raison d'`EmpoweredAbility`
     * `#ce-nest-pas-un-effectstep` : là-bas elle accompagne une cible et une durée, ici il n'y en a
     * pas. Ce que les deux ont en commun est la **règle**, et c'est elle qui est citée des deux
     * côtés.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function grantedValue(array $step, GrantableKeyword $keyword, string $prefix): int
    {
        $amount = $step['amount'] ?? null;

        // 810.2 / 822.2 — une famille redondante n'a pas de X, donc un `amount` y est une forme que
        // rien ne lit. Mesuré : aucun des 15 `grant_keyword` nus du corpus n'en porte. La question
        // est celle du registre depuis la task-91 (`GrantableKeywords` `#un-x-ou-pas`) : la 809.2
        // somme les Deflect Values, donc `[Deflect]` accordé passe par la branche des valeurs.
        if (!GrantableKeywords::carriesAValue($keyword)) {
            if ($amount !== null) {
                throw self::refuse($prefix, 'grant_keyword:'.$keyword->value.':valued');
            }

            return 0;
        }

        if ($amount === null) {
            // 807.1.b.3 / 809.1.b.3 — « *If no value is given for X, X is 1.* », et les deux
            // familles à X l'écrivent dans les mêmes mots.
            return 1;
        }

        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null)) {
            $kind = is_array($amount) ? ($amount['kind'] ?? null) : null;

            throw self::refuse($prefix, 'grant_keyword:amount:'.(is_string($kind) ? $kind : 'none'));
        }

        if ($amount['amount'] < 0) {
            throw self::refuse($prefix, 'grant_keyword:amount:negative');
        }

        return $amount['amount'];
    }

    /**
     * Le refus d'une passive — **le préfixe de sa famille, puis ce qu'elle demanderait**
     * (`#le-prefixe`).
     */
    private static function refuse(string $prefix, string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, $prefix.$detail);
    }
}
