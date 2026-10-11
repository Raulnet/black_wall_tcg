<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Damage\BonusDamageModifier;

/**
 * **Ce qu'un nœud `bonus_damage_modifier` du CardAst dit, et ce qu'il ne dit pas** (712-715) — le
 * lecteur unique, et le seul endroit qui NOMME ce que cette famille refuse.
 *
 * La forme de {@see DeathReplacementShape} `#deux-consommateurs` et de {@see CostModifierShape} :
 * une classe statique qui rend un objet du `Game/` ou lève un refus **préfixé**, de sorte que
 * `riftbound:effects:coverage` groupe les chantiers de la 713 sous un seul mot et les distingue par
 * leur détail.
 *
 * <a id="deux-consommateurs"></a>
 * ## Deux consommateurs, une lecture
 *
 * | Qui | Ce qu'il en fait |
 * |---|---|
 * | `RiftboundEffectCompiler::assertStaticAbility()` | accepte la carte, ou refuse **par le nom** |
 * | `RiftboundPrintedCharacteristics::bonusDamageModifiers()` | rend le modificateur au lecteur de Deal |
 *
 * C'est le motif de `PassiveAbility` `#un-seul-lecteur` mot pour mot : une forme qui passe le
 * compilateur est exactement une forme que {@see \App\Plugin\Riftbound\Game\Damage\BonusDamage}
 * sait appliquer.
 *
 * <a id="deux-cartes-deux-squelettes"></a>
 * ## Trois squelettes, et la grammaire ne produit rien d'autre
 *
 * `StaticAbilityParser::tryParseBonusDamageModifier()` n'écrit ce nœud que pour trois phrases, et chacune
 * remplit un champ différent :
 *
 * | Ce que la carte écrit | `sources` | Ce qui borne le Bonus |
 * |---|---|---|
 * | « *Your spells and abilities deal N* » | `spells_and_abilities` | `sourceController: friendly` — le contrôleur de l'item |
 * | « *Spells and abilities affecting units here each deal N* » | `spells_and_abilities` | `affecting` — la Location de la CIBLE |
 * | « *Abilities of friendly gear deal N* » (task-228) | `abilities` | `sourceFilter` — le type et le camp de la SOURCE de l'item |
 *
 * Chaque champ est donc lu ET refusé quand il dit autre chose — un `sourceController: enemy` (« *opponents'
 * spells deal…* »), un `sourceFilter` d'un autre camp ou de deux types, et un montant DÉRIVÉ n'ont **aucun
 * occupant** et gardent leur nom, pour qu'une quatrième forme ne puisse pas entrer en silence.
 *
 * <a id="le-tome-nest-pas-ici"></a>
 * ## `Ravenborn Tome` n'entre PAS par ce lecteur, et le schéma le dit déjà
 *
 * « *The next spell you play this turn deals 1 Bonus Damage* » s'écrit en `modifier` d'attribut sur
 * une cible ordinaire (« *ONE specific object* », dit le `$comment` du schéma), niché dans un nœud
 * `delayed` : c'est une **passive retardée** (391.4), lue par {@see DelayedAbilityShape} et portée
 * par le plateau. Les deux familles se rejoignent au seul endroit qui compte — la somme de la 714,
 * chez {@see \App\Plugin\Riftbound\Game\Damage\BonusDamage} `#trois-sources-une-somme`.
 */
final class BonusDamageShape
{
    private const PREFIX = 'bonus_damage';

    /** 713 — « *spells and abilities* », les deux catégories de sources ensemble. */
    private const SOURCES = 'spells_and_abilities';

    /** 713 (task-228) — les CAPACITÉS seules, dont `sourceFilter` décrit l'objet (`#la-source-de-litem`). */
    private const ABILITIES = 'abilities';

    /** 359.3.f.1 — « *here* », la source ÉTANT le Battlefield (`Void Gate`). */
    private const HERE = 'is_at_my_battlefield';

    /** 141.1 — le seul type que « *affecting units here* » nomme. */
    private const UNIT = 'unit';

    /** Les champs de `filter` que cette lecture SAIT honorer ; tout autre non vide refuse. */
    private const READ_FILTERS = ['cardTypeIds', 'namedConditions'];

    /**
     * **Cette capacité `static` accorde-t-elle du Bonus Damage ?** — l'aiguillage, posé sur le
     * premier pas du modificateur comme celui de `DeathReplacementShape::isDeathReplacement()`.
     *
     * @param array<string, mixed> $ability
     */
    public static function isBonusDamage(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        return is_array($modifier) && ($modifier['kind'] ?? null) === 'bonus_damage_modifier';
    }

    /**
     * **713 — ce que cette passive ajoute aux Deals, et auxquels**, ou un refus qui nomme ce
     * qu'elle demanderait d'autre.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<BonusDamageModifier>
     *
     * @throws EffectNotCompilable
     */
    public static function modifiersIn(array $ability): array
    {
        /** @var array<string, mixed> $modifier */
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        // 363 — une passive n'a pas de durée, elle a une condition ; et celle-ci n'en lit aucune.
        // Zéro occupant : les deux cartes du corpus accordent sans réserve.
        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('condition');
        }

        $sources = $modifier['sources'] ?? null;

        if ($sources === self::ABILITIES) {
            return [new BonusDamageModifier(
                self::amount($modifier),
                self::friendlySource($modifier),
                self::atSourceLocation($modifier),
                self::abilitySourceType($modifier),
            )];
        }

        if ($sources !== self::SOURCES) {
            throw self::refuse('sources:'.(is_string($sources) ? $sources : 'none'));
        }

        if (($modifier['sourceFilter'] ?? null) !== null) {
            // `#deux-cartes-deux-squelettes` — un filtre de source sans « *abilities* » seules n'a aucun occupant.
            throw self::refuse('sourceFilter:spells');
        }

        return [new BonusDamageModifier(
            self::amount($modifier),
            self::friendlySource($modifier),
            self::atSourceLocation($modifier),
        )];
    }

    /**
     * <a id="la-source-de-litem"></a>
     * **713 / 740.1.a — « *Abilities of **friendly gear*** » : UN type, et le camp ami**, lus sur la SOURCE de
     * l'item ({@see BonusDamageModifier} `#la-source-de-litem`).
     *
     * Un autre camp ou plusieurs types n'ont aucun occupant et refusent par leur nom : « *abilities of enemy
     * gear* » demanderait de dire ce qu'un Bonus posé par un joueur fait des Deals de l'autre.
     *
     * @param array<string, mixed> $modifier
     *
     * @throws EffectNotCompilable
     */
    private static function abilitySourceType(array $modifier): string
    {
        $filter = $modifier['sourceFilter'] ?? null;

        if (!is_array($filter)) {
            throw self::refuse('sourceFilter:none');
        }

        if (($filter['controller'] ?? null) !== 'friendly') {
            $controller = $filter['controller'] ?? null;

            throw self::refuse('sourceFilter:controller:'.(is_string($controller) ? $controller : 'none'));
        }

        $types = is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [];

        if (count($types) !== 1 || !is_string($types[0])) {
            throw self::refuse('sourceFilter:type');
        }

        return $types[0];
    }

    /**
     * **714.1 — le nombre IMPRIMÉ, qui doit être une constante positive.**
     *
     * Un montant DÉRIVÉ du plateau (« *deal Bonus Damage equal to…* ») se lirait à l'instant du
     * Deal (359.3.f.4) alors que ce modificateur est relu par une passive : ce serait la lecture
     * de Might que la 478 interdit à une passive ({@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation}
     * `#la-might-est-optionnelle-et-son-absence-leve`). **Zéro occupant**, et le refus le dit.
     *
     * @param array<string, mixed> $modifier
     *
     * @throws EffectNotCompilable
     */
    private static function amount(array $modifier): int
    {
        $amount = $modifier['amount'] ?? null;
        $kind = is_array($amount) ? ($amount['kind'] ?? null) : null;

        if ($kind !== 'constant' || !is_int($amount['amount'] ?? null)) {
            throw self::refuse('amount:'.(is_string($kind) ? $kind : 'none'));
        }

        if ($amount['amount'] < 1) {
            // 714.1 / 714.2 — un zéro n'ajouterait rien et un négatif n'est pas appliqué.
            throw self::refuse('amount:quantity');
        }

        return $amount['amount'];
    }

    /**
     * **740.1.a — « *YOUR* spells and abilities », ou ceux de tout le monde.**
     *
     * `enemy` (« *opponents' spells deal…* ») n'a **aucun occupant** et refuse par son nom : le
     * lire comme « pas ami » demanderait de décider ce qu'un Bonus posé sur l'adversaire fait d'un
     * Deal de la source elle-même, ce qu'aucune carte n'écrit.
     *
     * @param array<string, mixed> $modifier
     *
     * @throws EffectNotCompilable
     */
    private static function friendlySource(array $modifier): bool
    {
        $controller = $modifier['sourceController'] ?? null;

        return match ($controller) {
            null => false,
            'friendly' => true,
            default => throw self::refuse(
                'sourceController:'.(is_string($controller) ? $controller : 'shape'),
            ),
        };
    }

    /**
     * **359.3.f.1 — « *affecting units **here*** »**, la seule population que cette famille décrive.
     *
     * `null` veut dire « aucune restriction » (`Annie, Fiery`) ; toute autre description que « les
     * unités au lieu de la source » refuse par son nom, parce qu'elle demanderait au lecteur de
     * Deal un critère de cible qu'il ne porte pas.
     *
     * @param array<string, mixed> $modifier
     *
     * @throws EffectNotCompilable
     */
    private static function atSourceLocation(array $modifier): bool
    {
        $affecting = $modifier['affecting'] ?? null;

        if ($affecting === null) {
            return false;
        }

        if (!is_array($affecting)) {
            throw self::refuse('affecting:shape');
        }

        // 355.10.d — « *units here **each*** » décrit une population programmatique et n'en désigne
        // aucune : un déterminant qui ferait choisir n'aurait personne pour poser la question, un
        // Deal n'étant pas une étape 2.
        if (($affecting['determiner'] ?? null) !== 'each') {
            $determiner = $affecting['determiner'] ?? null;

            throw self::refuse('affecting:determiner:'.(is_string($determiner) ? $determiner : 'none'));
        }

        if (($affecting['zone'] ?? null) !== null || ($affecting['reference'] ?? null) !== null
            || ($affecting['bindingId'] ?? null) !== null || ($affecting['quantity'] ?? null) !== null
        ) {
            throw self::refuse('affecting:target');
        }

        return self::hereIn(is_array($affecting['filter'] ?? null) ? $affecting['filter'] : []);
    }

    /**
     * Le filtre dit-il « les unités à la Location de la source », et rien d'autre ?
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function hereIn(array $filter): bool
    {
        foreach ($filter as $field => $value) {
            if (!in_array($field, self::READ_FILTERS, true) && ($value ?? []) !== [] && $value !== null) {
                throw self::refuse('affecting:filter:'.$field);
            }
        }

        $types = is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [];

        if ($types !== [self::UNIT]) {
            throw self::refuse(
                'affecting:filter:type:'.(count($types) === 1 && is_string($types[0]) ? $types[0] : 'none'),
            );
        }

        $named = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];

        if ($named !== [self::HERE]) {
            throw self::refuse(
                'affecting:filter:named:'.(count($named) === 1 && is_string($named[0]) ? $named[0] : 'none'),
            );
        }

        return true;
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX.':'.$detail);
    }
}
