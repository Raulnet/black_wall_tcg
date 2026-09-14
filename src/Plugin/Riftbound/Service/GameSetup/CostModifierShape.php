<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceIsAtABattlefield;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\CostDirection;
use App\Plugin\Riftbound\Game\Play\CostModifier;
use App\Plugin\Riftbound\Game\Play\PlayOriginRequirement;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **356.3 / 356.4 — lire une passive de COÛT, ou refuser par son nom.**
 *
 * Le pendant de `ContinuousGrantShape` pour l'autre famille de `static` : celle-là compile ce
 * qu'une passive **accorde** (477), celle-ci ce qu'elle **coûte** (356). Les deux vivent dans
 * `Service/` et rendent un objet de `Game/`, parce que `Game/` ne lit jamais le corpus.
 *
 * <a id="un-seul-namer"></a>
 * ## Un refus se pose sur la première chose qui bloque, et il est NOMMÉ
 *
 * Le motif opaque `static:cost_modifier` disparaît au profit de lignes qui disent chacune leur
 * travail — `:appliesTo:{x}`, `:condition:{nom}`, `:countedBy:{kind}`, `:amount:{kind}`,
 * `:filter:{champ}`. C'est le mouvement de la task-29 (`activated`), de la task-35
 * (`conditional`), de la task-41 (`use_restriction`) et de la task-43 (`static`) : un motif qui
 * comptait des dizaines de cartes sous un mot en compte zéro, et le compte ne descend que si une
 * carte entre pour de bon.
 *
 * <a id="lordre-des-refus"></a>
 * ## L'ordre des contrôles est celui de la 356, jamais celui de l'artefact
 *
 * La **condition** de la capacité d'abord (131.4 — c'est elle qui vaut pour tous ses pas), puis,
 * par pas : la **sorte** du nœud, **ce que le modificateur vise** (356.4.a), son **montant**, son
 * **compte**, et enfin son **filtre**. C'est l'ordre de `PassiveAbility` `#lordre-des-refus`, et il
 * décide de ce qu'une carte coûte à lire : un ordre différent la compterait sous une ligne qui
 * n'est pas celle qui la débloquerait.
 */
final class CostModifierShape
{
    public const PREFIX = 'static:cost_modifier';

    private const KIND = 'cost_modifier';

    /** 356.4.a — les deux moitiés que ce moteur sait lire (`CostModifier` `#deux-sources`). */
    private const READ_SCOPES = ['own_play_cost', 'matching_play_cost'];

    /** 419.1.a — le nom que la grammaire donne à l'origine d'un jeu (`#lorigine-nest-pas-un-predicat`). */
    private const FROM_HAND = 'was_played_from_hand';

    /** Les seuls champs de filtre que la cible d'un modificateur peut porter (`#le-filtre`). */
    private const READ_FILTERS = ['cardTypeIds', 'controller'];

    /**
     * Cette capacité `static` est-elle une passive de COÛT ?
     *
     * **N'importe lequel de ses pas suffit**, et ce n'est pas une tolérance : une séquence qui mêle
     * un `cost_modifier` à autre chose doit être refusée **sous cette famille-ci**, où le lecteur
     * la cherchera, plutôt que sous le nom du premier pas venu.
     *
     * @param array<string, mixed> $ability
     */
    public static function isCostAbility(array $ability): bool
    {
        foreach (self::stepsOf($ability) as $step) {
            if (!is_array($step)) {
                continue;
            }

            // task-118 — « *I cost [2] less **to play from anywhere other than your hand*** » :
            // la grammaire enveloppe le modificateur dans un `conditional` au lieu de poser la
            // condition sur la capacité ({@see ConditionalPassiveShape} `#deux-endroits-une-condition`).
            // Sans cette lecture, l'aiguillage ne voyait pas la famille et les trois cartes
            // tombaient chez la passive amie, sous le mot `static:conditional`.
            $inner = ConditionalPassiveShape::wraps($step) && is_array($step['then'] ?? null)
                ? $step['then']
                : $step;

            if (($inner['kind'] ?? null) === self::KIND) {
                return true;
            }
        }

        return false;
    }

    /**
     * Les modificateurs de coût de cette passive, ou un refus NOMMÉ.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<CostModifier>
     *
     * @throws EffectNotCompilable
     */
    public static function modifiersIn(array $ability, PrintedCharacteristics $printed): array
    {
        $condition = self::predicateFor($ability['condition'] ?? null, $printed);
        $modifiers = [];

        foreach (self::stepsOf($ability) as $step) {
            $own = null;
            $origin = null;

            if (ConditionalPassiveShape::wraps($step)) {
                // task-118 — la condition de la PHRASE (`#une-condition-par-phrase`).
                /** @var array<string, mixed> $step */
                [$step, $node, $replaces] = self::unwrap($step);

                if ($replaces) {
                    // « *… instead* » sur un coût demanderait de dire quel tarif remplace lequel,
                    // et la 356.4 additionne les remises. Zéro occupant.
                    throw self::refuse('condition:instead');
                }

                if ($condition !== null) {
                    throw self::refuse('condition:doubled');
                }

                $origin = self::originIn($node);
                $own = $origin === null ? self::predicateFor($node, $printed) : null;
            }

            if (!is_array($step) || ($step['kind'] ?? null) !== self::KIND) {
                $kind = is_array($step) ? ($step['kind'] ?? null) : null;

                throw self::refuse('step:'.(is_string($kind) ? $kind : 'shape'));
            }

            $modifiers[] = self::modifierOf($step, $own ?? $condition, $origin);
        }

        return $modifiers;
    }

    /**
     * <a id="la-remise-dune-fenetre"></a>
     * **La remise qu'une capacité RETARDÉE crée** (390.4, task-86), lue par le **même** code que
     * celle qu'une passive imprime.
     *
     * Ce qui la distingue est **d'où vient sa population** : une passive du Board dit qui elle
     * remise dans son `appliesToFilter`, une fenêtre le dit dans le `filter` du nœud `delayed`
     * (« *the next **spell** you play this turn* »). Le modificateur rendu porte donc `appliesTo`
     * NUL, et c'est {@see \App\Plugin\Riftbound\Game\Effect\DelayedInstruction}`::$applies` qui
     * décrit la carte — le lecteur de coût les rapproche, comme il rapproche déjà une passive de
     * sa source.
     *
     * **Aucune condition ne l'accompagne** : une fenêtre n'a pas de source sur le Board dont on
     * relirait un « *while …* », et sa seule borne est sa fenêtre.
     *
     * @param array<string, mixed> $step le nœud `cost_modifier` appliqué par la fenêtre
     *
     * @throws EffectNotCompilable
     */
    public static function delayedModifierOf(array $step): CostModifier
    {
        return self::modifierOf($step, null);
    }

    /**
     * Les pas d'une passive, qu'elle en porte un ou une séquence.
     *
     * La forme de `ContinuousGrantShape::stepsOf()`, recopiée plutôt que partagée pour une raison
     * de refus : là-bas un `shape` illisible est un `static:shape`, ici il doit compter dans cette
     * famille — et une fonction commune aurait dû recevoir son préfixe en argument, ce qui est la
     * même ligne écrite deux fois avec un paramètre de plus.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<mixed>
     */
    private static function stepsOf(array $ability): array
    {
        $modifier = $ability['modifier'] ?? null;

        if (!is_array($modifier)) {
            return [];
        }

        if (($modifier['kind'] ?? null) === 'sequence') {
            $steps = $modifier['steps'] ?? null;

            return is_array($steps) ? array_values($steps) : [];
        }

        return [$modifier];
    }

    /**
     * <a id="une-condition-par-phrase"></a>
     * Le pas enveloppé et sa condition, ou un refus préfixé de cette famille
     * ({@see ConditionalPassiveShape} `#deux-endroits-une-condition`).
     *
     * @param array<string, mixed> $step
     *
     * @return array{array<string, mixed>, array<string, mixed>, bool}
     *
     * @throws EffectNotCompilable
     */
    private static function unwrap(array $step): array
    {
        try {
            return ConditionalPassiveShape::unwrap($step);
        } catch (UnreadableExistence $refusal) {
            throw self::refuse($refusal->detail);
        }
    }

    /**
     * <a id="lorigine-nest-pas-un-predicat"></a>
     * **419.1.a — « *to play from anywhere other than your hand* »**, la seule condition de cette
     * famille qui n'interroge pas le plateau ({@see PlayOriginRequirement} `#pas-un-boardpredicate`).
     *
     * Elle est lue AVANT `predicateFor()`, qui la refuserait sous
     * `condition:named:was_played_from_hand` — un nom qui dit la grammaire et pas le travail.
     *
     * **La NÉGATION est la carte** : `Void Drone` écrit « *other than* », donc la grammaire pose
     * un `logical: not` autour du nom (ADR 0052). La forme NUE — « *… only from your hand* » — n'a
     * aucun occupant et reste refusée par son nom : lui donner une valeur serait un chemin
     * qu'aucune carte n'exerce (`PlayOriginRequirement` `#une-valeur-par-occupant`).
     *
     * @param array<string, mixed> $condition
     */
    private static function originIn(array $condition): ?PlayOriginRequirement
    {
        if (($condition['kind'] ?? null) !== 'logical' || ($condition['op'] ?? null) !== 'not') {
            return null;
        }

        $members = is_array($condition['conditions'] ?? null) ? array_values($condition['conditions']) : [];
        $member = count($members) === 1 && is_array($members[0]) ? $members[0] : null;

        if ($member === null || ($member['conditionId'] ?? null) !== self::FROM_HAND) {
            return null;
        }

        // 359.3.f.1 — « *I* » : la carte jouée elle-même, et jamais un autre objet.
        return ($member['of']['reference']['role'] ?? null) === 'self'
            ? PlayOriginRequirement::OtherThanHand
            : null;
    }

    /**
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function modifierOf(
        array $step,
        ?BoardPredicate $condition,
        ?PlayOriginRequirement $origin = null,
    ): CostModifier {
        $scope = $step['appliesTo'] ?? null;

        if (!is_string($scope) || !in_array($scope, self::READ_SCOPES, true)) {
            // 356.4.c (les coûts additionnels remisés), 820 (le coût d'un mot-clef) et le coût
            // d'ACTIVATION d'un autre objet : trois familles dont le montant ne porte pas sur le
            // coût de la carte jouée, donc trois chemins de plus et pas une branche.
            throw self::refuse('appliesTo:'.(is_string($scope) ? $scope : 'none'));
        }

        // Une condition posée sur le pas lui-même (schéma 2.x, `Baccai Sandspinner`) doublerait
        // celle de la capacité : elle est refusée par son nom plutôt qu'ignorée.
        if (($step['condition'] ?? null) !== null) {
            throw self::refuse('step_condition');
        }

        if (($step['duration'] ?? null) !== null) {
            // 473-480 — un surcoût `this turn` est un ActiveEffect de coût, une NATURE de plus que
            // rien ne stocke aujourd'hui (`Vaults of Helia`).
            throw self::refuse('duration');
        }

        if (($step['appliesToOrdinal'] ?? null) !== null) {
            // <a id="ordinal-sans-occupant"></a>
            // « *le PREMIER Gear ami joué chaque tour coûte 1 de moins* » — le compte, lui, existe
            // depuis la task-75 : `Boardgame::turnLedger()` porte les faits du tour (383.1.b), et
            // le résolveur de coût relit tout à chaque calcul (`CostModifier`
            // `#derive-jamais-stocke`), donc rien ne serait stocké de plus.
            //
            // **Ce qui manque est un OCCUPANT, et c'est mesuré** : les deux seules cartes du corpus
            // qui portent ce champ — `Ornn's Forge` (sfd-213-221) et `Piltovan Forge` (ven-161-166)
            // — sont refusées plus haut, sur la condition de leur passive
            // (`condition:existence`). Écrire ce lecteur n'ouvrirait donc **personne**, et un
            // lecteur qu'aucune carte n'exerce est ce que ce dossier refuse partout ailleurs. Le
            // refus reste, et ce qui le débloquerait est la condition, pas le compteur.
            throw self::refuse('ordinal');
        }

        if (($step['linkedCostBinding'] ?? null) !== null) {
            throw self::refuse('linked_cost_binding');
        }

        if (($step['reductionIsChoice'] ?? null) === true) {
            // « *cost [1] or [A] less* » — c'est le joueur qui tranche quelle composante baisse, et
            // aucune attente de ce moteur ne pose cette question au moment du calcul du coût.
            throw self::refuse('reduction:choice');
        }

        $direction = CostDirection::tryFrom(is_string($step['direction'] ?? null) ? $step['direction'] : '');

        if ($direction === null) {
            throw self::refuse('direction:'.(is_string($step['direction'] ?? null) ? $step['direction'] : 'none'));
        }

        [$energy, $power, $domain] = self::amountOf($step['reductionPerMatch'] ?? null);

        return new CostModifier(
            $direction,
            $energy,
            $power,
            $domain,
            self::minimumOf($step['minimumCost'] ?? null, $direction),
            $scope === 'own_play_cost' ? null : self::appliesTo($step['appliesToFilter'] ?? null),
            self::countedBy($step['countedBy'] ?? null),
            $condition,
            $origin,
        );
    }

    /**
     * Le montant par occurrence, en composantes.
     *
     * @return array{0: int, 1: int, 2: string|null}
     *
     * @throws EffectNotCompilable
     */
    private static function amountOf(mixed $amount): array
    {
        $parts = is_array($amount) && ($amount['kind'] ?? null) === null ? array_values($amount) : [$amount];
        $energy = 0;
        $power = 0;
        $domain = null;

        foreach ($parts as $part) {
            if (!is_array($part) || ($part['kind'] ?? null) !== 'resource') {
                $kind = is_array($part) ? ($part['kind'] ?? null) : null;

                // Un montant DÉRIVÉ d'une caractéristique (`stat_ref`) demanderait au résolveur de
                // coût de lire le résolveur de couches pendant un calcul de coût — la dépendance
                // de la 478 n'a aucun producteur (`LayersResolver` `#snapshotting`).
                throw self::refuse('amount:'.(is_string($kind) ? $kind : 'shape'));
            }

            $value = is_int($part['amount'] ?? null) ? $part['amount'] : 0;
            $resource = $part['resource'] ?? null;
            $partDomain = is_string($part['domain'] ?? null) ? $part['domain'] : null;

            if ($resource === 'energy') {
                $energy += $value;

                continue;
            }

            if ($resource !== 'power') {
                throw self::refuse('amount:resource:'.(is_string($resource) ? $resource : 'none'));
            }

            if ($power > 0 && $domain !== $partDomain) {
                // Deux parts de Power de domaines différents demanderaient deux composantes que
                // `CardCost` ne distingue pas (`CardCost` `#domaine`).
                throw self::refuse('amount:power:two_domains');
            }

            $power += $value;
            $domain = $partDomain;
        }

        return [$energy, $power, $domain];
    }

    /**
     * 356.4.e — le plancher de CETTE remise, en Energy.
     *
     * @throws EffectNotCompilable
     */
    private static function minimumOf(mixed $minimum, CostDirection $direction): ?int
    {
        if ($minimum === null) {
            return null;
        }

        if ($direction === CostDirection::Increase) {
            throw self::refuse('minimum:on_increase');
        }

        if (!is_array($minimum) || ($minimum['resource'] ?? null) !== 'energy') {
            $resource = is_array($minimum) ? ($minimum['resource'] ?? null) : null;

            throw self::refuse('minimum:'.(is_string($resource) ? $resource : 'shape'));
        }

        return is_int($minimum['amount'] ?? null) ? $minimum['amount'] : 0;
    }

    /**
     * <a id="le-filtre"></a>
     * 356.4.a — quelles cartes ce modificateur touche.
     *
     * **Deux champs lus et pas trois**, la stance de `RiftboundEffectCompiler::targetTypes()` : un
     * `tags`, un `hasKeywordIds` ou un `namedConditions` qu'on ignorerait ferait remiser des cartes
     * que la passive ne nomme pas — donc **plus** que ce que la carte dit, le sens qui n'est jamais
     * sûr.
     *
     * @throws EffectNotCompilable
     */
    private static function appliesTo(mixed $filter): TargetRequirement
    {
        if (!is_array($filter)) {
            throw self::refuse('filter:none');
        }

        foreach ($filter as $field => $value) {
            if (!in_array($field, self::READ_FILTERS, true) && ($value ?? []) !== [] && $value !== null) {
                throw self::refuse('filter:'.$field);
            }
        }

        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));

        if ($types === []) {
            throw self::refuse('filter:no_type');
        }

        $controller = $filter['controller'] ?? null;

        if ($controller !== null && TargetController::tryFrom(is_string($controller) ? $controller : '') === null) {
            throw self::refuse('filter:controller:'.(is_string($controller) ? $controller : 'shape'));
        }

        return new TargetRequirement(
            $types,
            is_string($controller) ? TargetController::from($controller) : null,
        );
    }

    /**
     * Le multiplicateur d'un montant DÉRIVÉ — « *pour chaque …* », compté à la résolution.
     *
     * @throws EffectNotCompilable
     */
    private static function countedBy(mixed $counted): ?TargetRequirement
    {
        if ($counted === null) {
            return null;
        }

        $kind = is_array($counted) ? ($counted['kind'] ?? null) : null;

        if ($kind !== 'count') {
            // `event_count` demande un compteur par tour que `Boardgame` ne porte pas ;
            // `tag_coverage_count` demande de compter des TAGS distincts, que `AffectedObjects`
            // ne sait pas décrire.
            throw self::refuse('countedBy:'.(is_string($kind) ? $kind : 'shape'));
        }

        $of = is_array($counted['of'] ?? null) ? $counted['of'] : [];

        if (($of['zone'] ?? null) !== null) {
            // Compter au Trash ou au Deck : `AffectedObjects` n'énumère que le Board (107.1.d).
            throw self::refuse('countedBy:zone');
        }

        if (($of['determiner'] ?? null) !== 'each' || ($of['reference'] ?? null) !== null) {
            throw self::refuse('countedBy:determiner');
        }

        return self::appliesTo($of['filter'] ?? null);
    }

    /**
     * 131.4 — ce que la passive exige de sa SOURCE **ou de son contrôleur**, réévalué à chaque
     * calcul.
     *
     * Le dictionnaire est **fermé** (`BoardPredicate` `#ferme`) : trois conditions nommées que le
     * plateau sait honorer sans rien stocker, l'XP du contrôleur depuis la task-64, et tout le
     * reste refusé par son nom.
     *
     * <a id="lxp-est-lue-avant-le-nom"></a>
     * ## L'XP est lue AVANT les conditions nommées, et ce n'est pas un ordre de préférence
     *
     * Un `[Level N]` n'est pas une condition `named` : la grammaire l'a **désucré** en comparaison
     * (`XpConditionShape` `#la-grammaire-a-desucre`), donc il n'a aucun `conditionId` sous lequel se
     * ranger. Le tester en premier lui donne son propre préfixe de refus (`condition:xp:*`) plutôt
     * que de le laisser tomber dans `condition:{kind}`, où trois formes très différentes se
     * confondaient.
     *
     * **Le prédicat est le MÊME objet que celui de la passive de Level** (`XpConditionShape`
     * `#deux-lecteurs`) : une carte dont le niveau baisse le prix et monte la Might ne peut pas
     * appliquer ses deux moitiés à deux seuils différents.
     *
     * @throws EffectNotCompilable
     */
    private static function predicateFor(mixed $condition, PrintedCharacteristics $printed): ?BoardPredicate
    {
        if ($condition === null) {
            return null;
        }

        // 824.1.c — `#lxp-est-lue-avant-le-nom`. La portée est vérifiée par le lecteur partagé, qui
        // exige le CONTRÔLEUR (824.1.b.1, « *while **you** have* ») là où les trois conditions
        // nommées ci-dessous interrogent la SOURCE : ce sont deux sujets et non deux écritures du
        // même, d'où le `return` avant le contrôle de `of.reference.role`.
        if (XpConditionShape::isXpCondition($condition)) {
            return XpConditionShape::predicateFor($condition, self::PREFIX.':condition:xp:');
        }

        // <a id="lexistence-est-lue-avant-le-nom"></a>
        // 423.1.a / 414.1 — « *If an opponent controls a stunned unit, I cost 2 less* » (`Monch`,
        // unl-035-219). Comme l'XP juste au-dessus, elle passe AVANT le contrôle de `of.reference`
        // et pour la même raison : les trois conditions nommées plus bas (`SourceIsAtABattlefield`
        // et ses deux voisines) interrogent la **SOURCE**, celle-ci interroge le **Board** — deux
        // sujets, et non deux écritures du même.
        //
        // **C'est licite pour un COÛT**, ce qui mérite un mot : la 356.4.a nomme « *the card being
        // played* » comme l'une des sources de remise, et `CostModifier` `#derive-jamais-stocke`
        // fait relire toute remise **au moment du coût** — donc une condition qui regarde le
        // plateau y est évaluée quand la question se pose, jamais figée à la compilation.
        // **Et depuis la task-84 elle porte aussi un COMPTE** — `Keeper of Law` (ven-119-166) lit
        // « *I cost 2 less if you control a battlefield with exactly two units there* ». C'est la
        // propriété du site unique qui joue : le lecteur a appris à compter pour le `conditional`,
        // et ce modificateur de coût en hérite sans une ligne (`ExistenceConditionShape`
        // `#deux-questions-un-lecteur`).
        if (ExistenceConditionShape::reads(is_array($condition) ? $condition : null)) {
            try {
                return ExistenceConditionShape::read(is_array($condition) ? $condition : [], $printed);
            } catch (UnreadableExistence $refusal) {
                throw self::refuse('condition:existence:'.$refusal->detail);
            }
        }

        if (!is_array($condition) || ($condition['kind'] ?? null) !== 'named') {
            $kind = is_array($condition) ? ($condition['kind'] ?? null) : null;

            throw self::refuse('condition:'.(is_string($kind) ? $kind : 'shape'));
        }

        // 131.4 / 359.3.f.1 — le dictionnaire des conditions qui interrogent la SOURCE vivait ici ;
        // la task-84 l'a extrait, parce qu'un `conditional` d'effet et une passive posent la même
        // question ({@see SourceConditionShape} `#trois-appelants`).
        try {
            return SourceConditionShape::read($condition);
        } catch (UnreadableExistence $refusal) {
            throw self::refuse('condition:'.$refusal->detail);
        }
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX.':'.$detail);
    }
}
