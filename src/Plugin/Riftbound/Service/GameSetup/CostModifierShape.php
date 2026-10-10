<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\ItIsYourTurn;
use App\Plugin\Riftbound\Game\Effect\Condition\Not;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceIsAtABattlefield;
use App\Plugin\Riftbound\Game\Effect\DerivedAmount;
use App\Plugin\Riftbound\Game\Effect\DerivedStat;
use App\Plugin\Riftbound\Game\Layers\AlternateCostKeyword;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\CostDirection;
use App\Plugin\Riftbound\Game\Play\CostModifier;
use App\Plugin\Riftbound\Game\Play\PlayOriginRequirement;
use App\Plugin\Riftbound\Game\Play\StepDesignation;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **356.3 / 356.4 — lire une passive de COÛT, ou refuser par son nom.**
 *
 * Le pendant de `ContinuousGrantShape` pour l'autre famille de `static` : celle-là compile ce
 * qu'une passive **accorde** (479), celle-ci ce qu'elle **coûte** (356). Les deux vivent dans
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

    /** `#la-carte-jouee` — la famille de refus d'une remise écrite dans le TEXTE d'un sort. */
    public const SPELL_PREFIX = 'cost_modifier';

    /** 356.4.a — la portée qui désigne la carte jouée elle-même. */
    private const OWN_SCOPE = 'own_play_cost';

    private const KIND = 'cost_modifier';

    /** 356.4.a — la portée qui désigne une AUTRE carte jouée (« *any other card* »). */
    private const MATCHING_SCOPE = 'matching_play_cost';

    /** 356.4.a — les deux moitiés que ce moteur sait lire (`CostModifier` `#deux-sources`). */
    private const READ_SCOPES = [
        'own_play_cost',
        self::MATCHING_SCOPE,
        self::OPTIONAL_COSTS_SCOPE,
        self::KEYWORD_COST_SCOPE,
        self::ACTIVATION_SCOPE,
    ];

    /** 206.1 / 400 (task-201) — le coût d'une capacité ACTIVÉE (`CostModifier` `#le-cout-dune-activation`). */
    private const ACTIVATION_SCOPE = 'ability_activation_cost';

    /** 827.1.c.3 (task-201) — « *[Empower] costs* », la seule capacité de mot-clef qu'une remise d'activation nomme. */
    private const EMPOWER = 'empower';

    /** 190.6 / 359.3.f.1 (task-201) — « *here* » sur le filtre d'une passive : le lieu de sa source. */
    private const HERE = 'is_at_my_battlefield';

    /** 356.4.c / 820.1.c.1 (task-171) — « *friendly [Repeat] costs* » (`CostModifier` `#un-seul-mot-clef`). */
    private const KEYWORD_COST_SCOPE = 'matching_keyword_additional_cost';

    /** 356.4.c (task-168) — « *Optional additional costs you pay* » (`CostModifier` `#les-couts-optionnels`). */
    private const OPTIONAL_COSTS_SCOPE = 'optional_additional_costs_paid';

    /** 355.6 / 383.4.b.3 (task-168) — « *that choose me* » (`CostModifier` `#qui-me-choisit`). */
    private const TARGETS_ME = 'targets_me';

    /** 420.1.a — le nom que la grammaire donne à l'origine d'un jeu (`#lorigine-nest-pas-un-predicat`). */
    private const FROM_HAND = 'was_played_from_hand';

    /** Les seuls champs de filtre que la cible d'un modificateur peut porter (`#le-filtre`). */
    private const READ_FILTERS = ['cardTypeIds', 'controller', 'tags'];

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
    public static function modifiersIn(array $ability, PrintedCharacteristics $printed, ?int $abilityIndex = null): array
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

                if ($condition !== null) {
                    throw self::refuse('condition:doubled');
                }

                $origin = self::originIn($node);
                $own = $origin === null ? self::predicateFor($node, $printed) : null;

                if ($replaces) {
                    // <a id="au-lieu-de"></a>
                    // 356.5 / 369.1 (task-195) — « *Opponents' spells cost [1] more. If this is
                    // [Empowered], they cost [1][A] more INSTEAD* » (`Helm of Suppression`) : un seul
                    // des deux tarifs s'applique, donc le pas d'avant prend la NÉGATION de la condition
                    // et celui-ci la condition (`CostModifier` `#au-lieu-de`). Un « *instead* » sans
                    // tarif d'avant, ou sur une origine de jeu, n'a aucun occupant et garde son refus.
                    $previous = array_key_last($modifiers);

                    if ($own === null || $previous === null || $modifiers[$previous]->condition !== null) {
                        throw self::refuse('condition:instead');
                    }

                    $modifiers[$previous] = $modifiers[$previous]->underCondition(new Not($own));
                }
            }

            if (!is_array($step) || ($step['kind'] ?? null) !== self::KIND) {
                $kind = is_array($step) ? ($step['kind'] ?? null) : null;

                throw self::refuse('step:'.(is_string($kind) ? $kind : 'shape'));
            }

            // 190.6.c (task-215) — « *For each player, …* » (`CostModifier` `#pour-chaque-joueur`).
            $modifiers[] = self::modifierOf(
                $step,
                $own ?? $condition,
                $origin,
                eachPlayer: ($ability['forEachPlayer'] ?? false) === true,
                // 383.3.e (task-219) — le rang de la passive, la clef d'une remise offerte une fois par tour.
                abilityIndex: $abilityIndex,
            );
        }

        return $modifiers;
    }

    /**
     * <a id="une-remise-qui-se-paie"></a>
     * **204.2 / 356.2.b.1 / 356.4.f — la remise qu'un coût additionnel OFFERT à d'autres cartes déclenche**
     * (task-219, `Starry-Eyed Songstress` : « *As an additional cost to play a spell, you may exhaust me and three
     * friendly units to reduce the cost of that spell by [2]* »), lue comme une remise OFFERTE
     * (`#une-remise-offerte`) que sa déclaration fait payer ({@see CostModifier} `#une-remise-qui-se-paie`). « *you
     * may* » nomme le contrôleur de la source : la carte taxée est AMIE.
     *
     * @param array<string, mixed> $consequence le `cost_modifier` de la conséquence
     * @param array<string, mixed> $filter      le filtre de la carte taxée
     *
     * @throws EffectNotCompilable
     */
    public static function offeredDiscountOf(array $consequence, array $filter, int $abilityIndex, int $exhausting, bool $exhaustsSource): CostModifier
    {
        return self::modifierOf(
            [...$consequence, 'appliesToFilter' => [...$filter, 'controller' => 'friendly'], 'optional' => true],
            null,
            abilityIndex: $abilityIndex,
            exhausting: $exhausting,
            exhaustsSource: $exhaustsSource,
        );
    }

    /**
     * <a id="la-carte-jouee"></a>
     * **356.4.a — « *the card being played* » écrit dans le TEXTE d'un sort** (task-140).
     *
     * ```
     * 356.4.a. Discounts may be applied by the card being played or by any other card or effect.
     * ```
     *
     * « *This costs [2] less if you control a Mech* » (`Production Surge`), « *If an opponent's score
     * is within 3 points of the Victory Score, this costs [2] less* » (`Find Your Center`), « *This
     * spell's Energy cost is reduced by the highest Might among units you control* » (`Sky
     * Splitter`) : la grammaire les écrit comme un PAS du sort — nu ou sous un `conditional` —, et
     * non comme une passive. Ce n'est pourtant pas une instruction : rien ne s'exécute à la
     * résolution (359.3), la phrase change ce que la carte **coûte** à l'étape 3 du Process of Play
     * (356), avant que le sort n'existe sur la Chain. Elle se lit donc par le **même** code qu'une
     * passive de coût `own_play_cost` et entre au site unique du Total Cost par la source « *the
     * card being played* » ({@see \App\Plugin\Riftbound\Game\Play\CostResolver} `#deux-sources`).
     *
     * **Le refus change de famille, pas de lecteur** : un sort n'a pas de capacité `static`, donc
     * `static:cost_modifier:*` y mentirait — la ligne devient `unsupported_node: cost_modifier:*`,
     * le détail restant celui que le lecteur partagé nomme.
     *
     * <a id="la-condition-perdue"></a>
     * **Une remise de la carte jouée SANS condition et à montant ÉCRIT est une condition PERDUE** :
     * une carte qui se remiserait toujours imprimerait un coût plus bas. Le refus nomme ce que
     * l'artefact montre (`condition:unrecorded`) ; il n'a plus d'occupant depuis la task-205 —
     * `Undying Loyalty` (« *if you choose a Bird, Cat, Dog, or Poro* ») écrit sa condition, liée EN
     * AVANT à la cible que le sort désigne (`#la-condition-liee-en-avant`).
     */
    public static function isOwnCostStep(mixed $node): bool
    {
        if (!is_array($node)) {
            return false;
        }

        if (($node['kind'] ?? null) === 'conditional' && ($node['else'] ?? null) === null
            && ($node['replacesPrevious'] ?? null) !== true
        ) {
            $node = is_array($node['then'] ?? null) ? $node['then'] : [];
        }

        return ($node['kind'] ?? null) === self::KIND && ($node['appliesTo'] ?? null) === self::OWN_SCOPE
            && ($node['duration'] ?? null) === null;
    }

    /**
     * `#la-carte-jouee` — le modificateur qu'un pas de sort écrit sur la carte elle-même, ou un
     * refus `unsupported_node: cost_modifier:*`.
     *
     * @param array<string, mixed> $node un pas pour lequel `isOwnCostStep()` répond vrai
     * @param array<string, int>   $forwardRanks `#la-condition-liee-en-avant` — le rang compilé de chaque
     *                                           instruction du sort qui porte une liaison ({@see forwardRanks()})
     *
     * @throws EffectNotCompilable
     */
    public static function ownCostOf(array $node, PrintedCharacteristics $printed, array $forwardRanks = []): CostModifier
    {
        try {
            $condition = null;
            $origin = null;
            $designated = null;
            $step = $node;

            if (($node['kind'] ?? null) === 'conditional') {
                $raw = is_array($node['condition'] ?? null) ? $node['condition'] : [];
                $step = is_array($node['then'] ?? null) ? $node['then'] : [];
                $designated = self::forwardDesignation($raw, $forwardRanks);
                $origin = $designated === null ? self::originIn($raw) : null;
                $condition = $designated === null && $origin === null ? self::predicateFor($raw, $printed) : null;
            }

            if ($condition === null && $origin === null && $designated === null && self::writtenAmount($step)) {
                throw self::refuse('condition:unrecorded');
            }

            return self::modifierOf($step, $condition, $origin, $designated);
        } catch (EffectNotCompilable $refusal) {
            $detail = str_starts_with($refusal->detail, self::PREFIX)
                ? self::SPELL_PREFIX . substr($refusal->detail, strlen(self::PREFIX))
                : self::SPELL_PREFIX . ':' . $refusal->detail;

            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $detail);
        }
    }

    /**
     * <a id="la-condition-liee-en-avant"></a>
     * **356.4.b / 355.5 — « *This costs [2] less IF YOU CHOOSE a Bird, Cat, Dog, or Poro* »** (`Undying Loyalty`,
     * task-205) : la condition de la remise lit la cible qu'une instruction POSTÉRIEURE du sort désigne — la
     * grammaire la lie en avant (`matches_filter` sur la liaison `forward_choice_1`). Les remises s'appliquent à
     * l'étape 3, après les choix de l'étape 2 : la remise est lue AVEC l'item, sur la désignation de ce rang
     * ({@see StepDesignation}, `CostResolver` `#la-cible-dun-rang`), la stance de `CostModifier` `#selon-ses-cibles`.
     *
     * Le filtre ne lit que ce qui se lit sur une carte d'une zone quelconque — ses types et ses tags imprimés
     * (133.8) ; tout autre champ refuse par son nom. Un rang inconnu refuse
     * (`condition:matches_filter:forward_rank`). `null` quand la condition n'est pas une liaison en avant.
     *
     * @param array<string, mixed> $condition
     * @param array<string, int>   $forwardRanks
     *
     * @throws EffectNotCompilable
     */
    private static function forwardDesignation(array $condition, array $forwardRanks): ?StepDesignation
    {
        $binding = $condition['of']['targetBindingId'] ?? null;

        if (($condition['kind'] ?? null) !== 'matches_filter' || ($condition['of']['role'] ?? null) !== 'target_binding'
            || !is_string($binding)
        ) {
            return null;
        }

        $rank = $forwardRanks[$binding] ?? throw self::refuse('condition:matches_filter:forward_rank');
        $filter = is_array($condition['filter'] ?? null) ? $condition['filter'] : [];

        foreach ($filter as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'tags'], true) && $value !== null && $value !== []) {
                throw self::refuse('condition:matches_filter:' . (is_string($field) ? $field : 'malformed'));
            }
        }

        $tags = [];

        foreach (is_array($filter['tags'] ?? null) ? $filter['tags'] : [] as $label) {
            $tags[] = (is_string($label) ? TagVocabulary::originIdOf($label) : null)
                ?? throw self::refuse('condition:matches_filter:tag:' . (is_string($label) ? $label : 'shape'));
        }

        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));

        return new StepDesignation($rank, new TargetRequirement(
            $types,
            tags: count($tags) === 1 ? $tags : [],
            anyTags: count($tags) > 1 ? $tags : [],
        ));
    }

    /**
     * `#la-condition-liee-en-avant` — le rang COMPILÉ de chaque instruction d'un sort qui porte une liaison :
     * l'index parmi les pas qui résolvent, la remise sur soi et l'ignorance d'un `[Deflect]` en paiement étant
     * retirées (`RiftboundEffectCompiler` `#la-remise-de-la-carte-jouee`). Le compilateur vérifie que ce rang
     * désigne bien (`RiftboundEffectCompiler` `#le-rang-lie-en-avant`).
     *
     * @return array<string, int>
     */
    public static function forwardRanks(mixed $effect): array
    {
        $steps = is_array($effect) && ($effect['kind'] ?? null) === 'sequence' && is_array($effect['steps'] ?? null)
            ? array_values($effect['steps'])
            : [];
        $ranks = [];
        $rank = 0;

        foreach ($steps as $step) {
            if (self::isOwnCostStep($step) || (is_array($step) && RiftboundDeflectCost::isIgnoredWhilePaying($step))) {
                continue;
            }

            $binding = is_array($step) ? ($step['target']['bindingId'] ?? null) : null;

            if (is_string($binding)) {
                $ranks[$binding] = $rank;
            }

            ++$rank;
        }

        return $ranks;
    }

    /**
     * `#la-condition-perdue` — le montant est-il un nombre imprimé plutôt qu'une recette ?
     *
     * @param array<string, mixed> $step
     */
    private static function writtenAmount(array $step): bool
    {
        $amount = $step['reductionPerMatch'] ?? null;

        return is_array($amount) && ($amount['kind'] ?? null) === 'resource' && is_int($amount['amount'] ?? null)
            && ($step['countedBy'] ?? null) === null;
    }

    /**
     * <a id="la-remise-dune-fenetre"></a>
     * **La remise qu'une capacité RETARDÉE crée** (391.4, task-86), lue par le **même** code que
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
     * **420.1.a — « *to play from anywhere other than your hand* »**, la seule condition de cette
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
        // `#la-condition-liee-en-avant` (task-205).
        ?StepDesignation $designated = null,
        bool $eachPlayer = false,
        ?int $abilityIndex = null,
        int $exhausting = 0,
        bool $exhaustsSource = false,
    ): CostModifier {
        $scope = $step['appliesTo'] ?? null;

        if (!is_string($scope) || !in_array($scope, self::READ_SCOPES, true)) {
            // 356.4.c (les coûts additionnels remisés), 820 (le coût d'un mot-clef) et le coût
            // d'ACTIVATION d'un autre objet : trois familles dont le montant ne porte pas sur le
            // coût de la carte jouée, donc trois chemins de plus et pas une branche.
            throw self::refuse('appliesTo:'.(is_string($scope) ? $scope : 'none'));
        }

        // <a id="une-remise-offerte"></a>
        // 356.4.a / 383.3.e (task-211, lue par la task-219) — « *Once each turn, while I'm at a battlefield, you MAY
        // pay [1][A] less to play a gear* » (`Orianna, Mechanical Marvel`) : une remise OFFERTE et non imposée.
        // La lire comme une remise ordinaire l'appliquerait à CHAQUE gear et sans que le joueur la choisisse — plus
        // que la carte. Elle se lit donc `offered` (`CostModifier` `#une-remise-offerte`) : elle ouvre une seconde
        // forme du geste de jeu (`AdditionalCost::Discount`) et ne s'applique qu'à la carte qui l'a déclarée. Une
        // remise offerte n'existe que sur le coût d'une AUTRE carte jouée, lue sur une passive dont on connaît le
        // rang (la clef du registre) ; « *once each turn* » est la seule borne d'usage lue — toute autre garde son
        // refus.
        $offered = ($step['optional'] ?? null) === true;

        if ($offered && ($scope !== self::MATCHING_SCOPE || $abilityIndex === null)) {
            throw self::refuse('optional');
        }

        $restriction = $step['useRestriction'] ?? null;
        $once = $offered && is_array($restriction) && ($restriction['frequency'] ?? null) === 'once_per_turn'
            && ($restriction['purposes'] ?? null) === null && ($restriction['condition'] ?? null) === null;

        if ($restriction !== null && !$once) {
            throw self::refuse('use_restriction');
        }

        // Une condition posée sur le pas lui-même (schéma 2.x, `Baccai Sandspinner`) doublerait
        // celle de la capacité : elle est refusée par son nom plutôt qu'ignorée.
        if (($step['condition'] ?? null) !== null) {
            throw self::refuse('step_condition');
        }

        if (($step['duration'] ?? null) !== null) {
            // <a id="la-duree"></a>
            // 391.4 — un surcoût « *this turn* » qu'une DÉCLENCHÉE pose (`Vaults of Helia`) est la
            // passive RETARDÉE de la task-86 : le compilateur l'inscrit en `delayedAbilities`
            // (`each`, `ThisTurn`) et ce lecteur la relit par `delayedModifierOf()`, qui reçoit le
            // nœud SANS sa durée — la fenêtre la porte (task-140). Ce refus ne vaut plus que pour une
            // durée écrite sur une PASSIVE, que rien ne borne : une passive dure tant que sa source
            // est sur le Board (363), et une seconde durée n'a aucun occupant au corpus.
            throw self::refuse('duration');
        }

        // <a id="le-premier-du-tour"></a>
        // 420.4.b (task-171) — « *the FIRST friendly non-token gear played each turn* » (`Ornn's
        // Forge`) : le rang 1 d'un fait `card_played` du tour, relu au registre à chaque calcul
        // (`CostModifier` `#le-premier-du-tour`). Rien n'est stocké — `Boardgame::turnLedger()`
        // porte les finalisations du tour depuis la task-75. Toute autre forme garde son refus.
        $activation = $scope === self::ACTIVATION_SCOPE;
        // 206.1 (task-201) — « *the first friendly gear ACTIVATED ability played each turn* » (`Piltovan
        // Forge`) : le même rang 1 du tour, sur le fait `ability_activated` (377.2.a) au lieu de `card_played`.
        $first = self::isFirstEachTurn($step['appliesToOrdinal'] ?? null, $activation ? 'ability_activated' : 'card_played');

        if (($step['appliesToOrdinal'] ?? null) !== null
            && (!$first || ($scope !== 'matching_play_cost' && !$activation))
        ) {
            throw self::refuse('ordinal');
        }

        $empower = $activation ? self::activationKeywordOf($step) : false;

        if (($step['linkedCostBinding'] ?? null) !== null) {
            throw self::refuse('linked_cost_binding');
        }

        // <a id="un-ou-l-autre"></a>
        // 356.4 (task-168) — « *cost [1] or [A] less* » : c'est le joueur qui tranche quelle composante
        // baisse, et il le fait en PAYANT (`CardCost` `#un-ou-l-autre-en-moins`). Seule la forme du
        // corpus est lue — une Energy contre un Power sans domaine, une fois chacun ; toute autre
        // paire garde son refus.
        $either = ($step['reductionIsChoice'] ?? null) === true;

        if ($either && !self::isOneEnergyOrOnePower($step['reductionPerMatch'] ?? null)) {
            throw self::refuse('reduction:choice');
        }

        $direction = CostDirection::tryFrom(is_string($step['direction'] ?? null) ? $step['direction'] : '');

        if ($direction === null) {
            throw self::refuse('direction:'.(is_string($step['direction'] ?? null) ? $step['direction'] : 'none'));
        }

        // `#une-remise-offerte` — « *you may pay … LESS* » : seule une remise s'offre ; une surtaxe que le joueur
        // choisirait n'a aucun occupant.
        if ($offered && $direction !== CostDirection::Decrease) {
            throw self::refuse('optional:increase');
        }

        [$energy, $power, $domain, $derived] = self::amountOf($step['reductionPerMatch'] ?? null);

        if ($derived !== null && ($scope !== self::OWN_SCOPE || ($step['countedBy'] ?? null) !== null)) {
            // `#le-montant-derive` — la seule remise dérivée du corpus porte sur la carte jouée, et
            // un compte par-dessus la multiplierait par une population qu'elle n'écrit pas. Zéro
            // occupant chacune.
            throw self::refuse('amount:stat_ref:'.(($step['countedBy'] ?? null) !== null ? 'counted' : $scope));
        }

        // 355.6 / 383.4.b.3 (task-168) — « *that choose me* » est une condition sur l'ITEM et non une
        // description de la carte jouée : elle est retirée du filtre et portée à part
        // (`CostModifier` `#qui-me-choisit`).
        $filter = $step['appliesToFilter'] ?? null;
        $choosesMe = is_array($filter) && ($filter['namedConditions'] ?? null) === [self::TARGETS_ME];

        if ($choosesMe) {
            $filter['namedConditions'] = [];
        }

        $keyword = $scope === self::KEYWORD_COST_SCOPE ? self::keywordCostOf($step) : null;

        if ($keyword !== null) {
            // `CostModifier` `#un-seul-mot-clef` — « *friendly* » est le seul mot du filtre, et il
            // est déjà dit par la collecte : seules les sources du siège qui PAIE remisent ses
            // coûts optionnels (`CostResolver` `#les-couts-optionnels`).
            $filter = self::friendlyOnly($filter);
        }

        // 185.1 — « *non-token* » (`Ornn's Forge`) : retiré du filtre et porté à part, la carte
        // jouée disant elle-même si elle est un jeton (`CostModifier::$excludesTokens`).
        $excludesTokens = is_array($filter) && ($filter['lacksNamedConditions'] ?? null) === ['is_token'];

        if ($excludesTokens) {
            $filter['lacksNamedConditions'] = [];
        }

        $optional = $scope === self::OPTIONAL_COSTS_SCOPE || $keyword !== null;

        if ($optional && ($filter !== null || ($step['countedBy'] ?? null) !== null)) {
            throw self::refuse('appliesTo:'.$scope.':shape');
        }

        // task-201 — les trois champs du filtre qu'une passive de lieu écrit et que `appliesTo()` ne lit
        // pas : le mot-clef porté, « *here* » et les cibles choisies (`#les-champs-dun-lieu`).
        [$filter, $carries, $here, $chooses] = self::extrasOf($filter);
        $origin = self::playedFromOf($step['appliesToZone'] ?? null, $origin);

        return new CostModifier(
            $direction,
            $energy,
            $power,
            $domain,
            self::minimumOf($step['minimumCost'] ?? null, $direction),
            $scope === self::OWN_SCOPE || $optional ? null : self::appliesTo($filter, $here, $carries),
            self::countedEvent($step['countedBy'] ?? null) === null ? self::countedBy($step['countedBy'] ?? null) : null,
            $condition,
            $origin,
            $derived,
            self::countedEvent($step['countedBy'] ?? null),
            eitherEnergyOrPower: $either,
            onlyIfItChoosesTheSource: $choosesMe,
            onOptionalAdditionalCosts: $optional,
            onlyOnAdditionalCost: $keyword,
            firstEachTurn: $first,
            excludesTokens: $excludesTokens,
            coveredTags: self::coveredTags($step['countedBy'] ?? null),
            onActivationCost: $activation,
            onlyOnEmpower: $empower,
            carriesKeyword: $carries,
            choosesOneOf: $chooses,
            designatedAtStep: $designated,
            forEachPlayer: $eachPlayer,
            offered: $offered,
            oncePerTurn: $once,
            abilityIndex: $offered ? $abilityIndex : null,
            paidByExhausting: $exhausting,
            exhaustsItsSource: $exhaustsSource,
        );
    }

    /**
     * 827.1.c.3 (task-201) — `true` quand la remise d'activation ne vaut que pour l'`[Empower]`, `false`
     * quand elle vaut pour toute capacité activée de la source ; tout autre mot-clef refuse par son nom.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function activationKeywordOf(array $step): bool
    {
        $id = $step['appliesToKeywordId'] ?? null;

        if ($id !== null && $id !== self::EMPOWER) {
            throw self::refuse('appliesTo:'.self::ACTIVATION_SCOPE.':keyword:'.(is_string($id) ? $id : 'shape'));
        }

        return $id === self::EMPOWER;
    }

    /**
     * <a id="les-champs-dun-lieu"></a>
     * **Les champs du filtre qu'une passive de lieu écrit** (task-201) — retirés du filtre et portés à part :
     *
     * | Champ | Ce qu'il dit | Où il se lit |
     * |---|---|---|
     * | `hasKeywordIds` (un seul) | « *cards with [Reaction]* », « *Spells with [Flow]* » | `CostModifier::$carriesKeyword` |
     * | `namedConditions: [is_at_my_battlefield]` | « *your units HERE* » (190.6, 359.3.f.1) | `TargetRequirement::$atSourceLocation` |
     * | `targetsFilter` | « *that chooses one or more units here that are friendly to it* » (355.9) | `CostModifier::$choosesOneOf` |
     *
     * Un mot-clef que ni `PrintedOnlyKeyword` ni `AlternateCostKeyword` ne nomment refuse par son nom ; deux
     * mots-clefs aussi (aucun occupant).
     *
     * @return array{0: mixed, 1: PrintedOnlyKeyword|AlternateCostKeyword|null, 2: bool, 3: TargetRequirement|null}
     *
     * @throws EffectNotCompilable
     */
    private static function extrasOf(mixed $filter): array
    {
        if (!is_array($filter)) {
            return [$filter, null, false, null];
        }

        $carries = null;
        $ids = is_array($filter['hasKeywordIds'] ?? null) ? array_values($filter['hasKeywordIds']) : [];

        if ($ids !== []) {
            $id = count($ids) === 1 && is_string($ids[0]) ? $ids[0] : 'several';
            $carries = PrintedOnlyKeyword::tryFrom($id) ?? AlternateCostKeyword::tryFrom($id)
                ?? throw self::refuse('filter:hasKeywordIds:'.$id);
            $filter['hasKeywordIds'] = [];
        }

        $here = ($filter['namedConditions'] ?? null) === [self::HERE];

        if ($here) {
            $filter['namedConditions'] = [];
        }

        $chooses = is_array($filter['targetsFilter'] ?? null) ? self::chosenOf($filter['targetsFilter']) : null;
        unset($filter['targetsFilter']);

        return [$filter, $carries, $here, $chooses];
    }

    /**
     * `#les-champs-dun-lieu` — « *one or more units here that are friendly to it* » : des types, « *here* »,
     * et « *friendly to it* » (`controllerRef: controller_of_filtered_object`, 359.3.f.4) lu en `Friendly`
     * relativement au contrôleur de la CARTE JOUÉE (`CostModifier` `#selon-ses-cibles`).
     *
     * @param array<string, mixed> $targets
     *
     * @throws EffectNotCompilable
     */
    private static function chosenOf(array $targets): TargetRequirement
    {
        $types = array_values(array_map(strval(...), is_array($targets['cardTypeIds'] ?? null) ? $targets['cardTypeIds'] : []));
        $here = ($targets['namedConditions'] ?? null) === [self::HERE];
        $friendlyToIt = ($targets['controllerRef'] ?? null) === ['role' => 'controller_of_filtered_object'];

        foreach ($targets as $field => $value) {
            if (in_array($field, ['cardTypeIds', 'controllerRef'], true) || ($field === 'namedConditions' && $here)) {
                continue;
            }

            if ($value !== null && $value !== []) {
                throw self::refuse('filter:targetsFilter:'.$field);
            }
        }

        if ($types === [] || !$friendlyToIt) {
            throw self::refuse('filter:targetsFilter:'.($types === [] ? 'no_type' : 'controller'));
        }

        return new TargetRequirement($types, TargetController::Friendly, atSourceLocation: $here);
    }

    /**
     * 420.1.a / 829.1.b (task-201) — « *you play FROM YOUR TRASH* » (CardAst 2.176 `appliesToZone`) : la zone
     * d'où la carte doit partir. Seul le Trash du joueur qui joue est lu ; une seconde origine refuse.
     *
     * @throws EffectNotCompilable
     */
    private static function playedFromOf(mixed $zone, ?PlayOriginRequirement $origin): ?PlayOriginRequirement
    {
        if ($zone === null) {
            return $origin;
        }

        $zoneId = is_array($zone) && is_string($zone['zoneId'] ?? null) ? $zone['zoneId'] : 'shape';

        if ($origin !== null || $zoneId !== 'trash' || ($zone['owner'] ?? null) !== ['role' => 'controller']) {
            throw self::refuse('appliesToZone:'.$zoneId);
        }

        return PlayOriginRequirement::FromTrash;
    }

    /**
     * <a id="la-couverture-des-tags"></a>
     * **356.4.b / 133.8.a — les tags que la couverture compte** (`Daisy!`, task-186), lus au vocabulaire
     * fermé (`TagVocabulary`), ou `[]` quand le multiplicateur n'est pas une couverture. La population
     * se lit par `countedBy()` comme tout « *among your units* ».
     *
     * @return list<string>
     *
     * @throws EffectNotCompilable
     */
    private static function coveredTags(mixed $counted): array
    {
        if (!is_array($counted) || ($counted['kind'] ?? null) !== self::TAG_COVERAGE) {
            return [];
        }

        $tags = [];

        foreach (is_array($counted['tags'] ?? null) ? $counted['tags'] : [] as $printed) {
            $tags[] = (is_string($printed) ? TagVocabulary::originIdOf($printed) : null)
                ?? throw self::refuse('countedBy:tag_coverage_count:tag');
        }

        return $tags === [] ? throw self::refuse('countedBy:tag_coverage_count:tags') : $tags;
    }

    /** 133.8.a — « *for each of the following tags among …* » (`#la-couverture-des-tags`). */
    private const TAG_COVERAGE = 'tag_coverage_count';

    /** `#le-premier-du-tour` — « *the first … each turn* », sur ce fait-là et aucune autre forme d'ordinal. */
    private static function isFirstEachTurn(mixed $ordinal, string $eventId): bool
    {
        return is_array($ordinal) && ($ordinal['kind'] ?? null) === 'ordinal_occurrence'
            && ($ordinal['ordinal'] ?? null) === 1 && ($ordinal['scope'] ?? null) === 'this_turn'
            && ($ordinal['eventId'] ?? null) === $eventId && ($ordinal['phase'] ?? null) === null;
    }

    /**
     * `CostModifier` `#un-seul-mot-clef` — le coût additionnel que la remise vise, ou un refus qui
     * nomme le mot-clef. Seul `[Repeat]` (820.1) est un coût additionnel optionnel que ce moteur
     * déclare et que la grammaire nomme ici ; `[Accelerate]` n'a aucun occupant.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function keywordCostOf(array $step): AdditionalCost
    {
        $id = $step['appliesToKeywordId'] ?? null;
        $cost = is_string($id) ? AdditionalCost::tryFrom($id) : null;

        if ($cost !== AdditionalCost::Repeat) {
            throw self::refuse('appliesTo:'.self::KEYWORD_COST_SCOPE.':'.(is_string($id) ? $id : 'none'));
        }

        return $cost;
    }

    /**
     * `#un-seul-mot-clef` — un filtre qui ne dit que « *friendly* », rendu `null` ; tout autre champ
     * renseigné refuse par son nom.
     *
     * @throws EffectNotCompilable
     */
    private static function friendlyOnly(mixed $filter): null
    {
        foreach (is_array($filter) ? $filter : [] as $field => $value) {
            if ($field === 'controller' ? $value !== 'friendly' && $value !== null : ($value !== null && $value !== [])) {
                throw self::refuse('appliesTo:'.self::KEYWORD_COST_SCOPE.':filter:'.(is_string($field) ? $field : 'shape'));
            }
        }

        return null;
    }

    /** `#un-ou-l-autre` — « [1] or [A] » : une Energy et un Power sans domaine, et rien d'autre. */
    private static function isOneEnergyOrOnePower(mixed $parts): bool
    {
        if (!is_array($parts) || count($parts) !== 2) {
            return false;
        }

        [$first, $second] = array_values($parts);

        return is_array($first) && is_array($second)
            && ($first['resource'] ?? null) === 'energy' && ($first['amount'] ?? null) === 1
            && ($second['resource'] ?? null) === 'power' && ($second['amount'] ?? null) === 1
            && ($second['domain'] ?? null) === null;
    }

    /**
     * Le montant par occurrence, en composantes.
     *
     * @return array{0: int, 1: int, 2: string|null, 3: DerivedAmount|null}
     *
     * @throws EffectNotCompilable
     */
    private static function amountOf(mixed $amount): array
    {
        $derived = null;
        $parts = is_array($amount) && ($amount['kind'] ?? null) === null ? array_values($amount) : [$amount];
        $energy = 0;
        $power = 0;
        $domain = null;

        foreach ($parts as $part) {
            if (!is_array($part) || ($part['kind'] ?? null) !== 'resource') {
                $kind = is_array($part) ? ($part['kind'] ?? null) : null;

                throw self::refuse('amount:'.(is_string($kind) ? $kind : 'shape'));
            }

            $resource = $part['resource'] ?? null;
            $partDomain = is_string($part['domain'] ?? null) ? $part['domain'] : null;

            if (is_array($part['amount'] ?? null)) {
                // <a id="le-montant-derive"></a>
                // 359.3.f.4 — « *reduced by the highest Might among units you control* » (`Sky
                // Splitter`). La recette se lit au site du COÛT, à l'annonce (356) et donc HORS du
                // point fixe de la 478 : la dépendance de la 480 borne une PASSIVE qui se relit
                // pendant que les couches se résolvent, jamais un coût — c'est ce qui laisse la 106
                // lire la Might d'une cible au même site ({@see DerivedAmount} `#la-plus-haute`).
                if ($resource !== 'energy' || $derived !== null || $energy !== 0) {
                    throw self::refuse('amount:stat_ref:resource:'.(is_string($resource) ? $resource : 'none'));
                }

                $derived = self::highestStatOf($part['amount']);

                continue;
            }

            $value = is_int($part['amount'] ?? null) ? $part['amount'] : 0;

            if ($resource === 'energy') {
                if ($derived !== null) {
                    throw self::refuse('amount:stat_ref:resource:energy');
                }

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

        return [$energy, $power, $domain, $derived];
    }

    /**
     * `#le-montant-derive` — la plus haute stat d'une population, ou un refus qui nomme la forme.
     *
     * @param array<string, mixed> $amount
     *
     * @throws EffectNotCompilable
     */
    private static function highestStatOf(array $amount): DerivedAmount
    {
        if (($amount['kind'] ?? null) !== 'stat_ref') {
            throw self::refuse('amount:'.(is_string($amount['kind'] ?? null) ? $amount['kind'] : 'shape'));
        }

        $written = is_string($amount['stat'] ?? null) ? $amount['stat'] : 'shape';
        $stat = DerivedStat::tryFrom($written);

        // {@see DerivedStat} `#une-seule-valeur` — `energy_cost` ne se lit qu'en résolution.
        if ($stat !== DerivedStat::Might) {
            throw self::refuse('amount:stat_ref:'.$written);
        }

        // 355.13 — une AGRÉGATION parle d'une sélection ; « la plus haute » est la seule que le
        // corpus écrit sur un coût, et « le total » serait une somme que rien ne borne ici.
        if (($amount['aggregation'] ?? null) !== 'highest') {
            $aggregation = $amount['aggregation'] ?? null;

            throw self::refuse('amount:stat_ref:aggregation:'.(is_string($aggregation) ? $aggregation : 'none'));
        }

        $of = is_array($amount['of'] ?? null) ? $amount['of'] : [];

        if (($of['determiner'] ?? null) !== 'each' || ($of['reference'] ?? null) !== null || ($of['zone'] ?? null) !== null) {
            throw self::refuse('amount:stat_ref:determiner');
        }

        try {
            // 708 / 478 — la population ne lit AUCUNE Might : le montant en lit déjà une.
            return DerivedAmount::ofHighestStat($stat, DerivedAmountShape::populationIn($of, false));
        } catch (UnreadableDerivedAmount $refusal) {
            throw self::refuse('amount:stat_ref:'.$refusal->detail);
        }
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
     * **Trois champs lus et pas davantage**, la stance de `RiftboundEffectCompiler::targetTypes()` :
     * un `hasKeywordIds` ou un `namedConditions` qu'on ignorerait ferait remiser des cartes que la
     * passive ne nomme pas — donc **plus** que ce que la carte dit, le sens qui n'est jamais sûr.
     *
     * <a id="le-tag"></a>
     * **150.2 — le TAG est le troisième** (task-151, ⚖️ n°1) : « *Your **Dragons'** Energy costs are
     * reduced by [2], to a minimum of [1]* » (`Herald of Scales`). Il est lu par `TagVocabulary`, en
     * `originId`, dans le champ `tags` du `TargetRequirement` rendu ({@see TargetRequirement}
     * `#le-onzieme`) — celui que le ciblage lit déjà —, et un tag BORNE la population aussi bien
     * qu'un type : la liste de types peut donc être vide quand un tag est écrit. **Un tag hors du
     * dictionnaire fermé LÈVE** (`filter:tag:{étiquette}`) : le slugifier ferait une population vide,
     * donc une remise qui ne s'appliquerait jamais, sans erreur.
     *
     * @throws EffectNotCompilable
     */
    private static function appliesTo(
        mixed $filter,
        bool $here = false,
        PrintedOnlyKeyword|AlternateCostKeyword|null $keywordBound = null,
    ): TargetRequirement {
        if (!is_array($filter)) {
            throw self::refuse('filter:none');
        }

        foreach ($filter as $field => $value) {
            if (!in_array($field, self::READ_FILTERS, true) && ($value ?? []) !== [] && $value !== null) {
                throw self::refuse('filter:'.$field);
            }
        }

        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));
        $tags = self::tagsOf($filter['tags'] ?? null);

        // task-201 — « *cards with [Reaction]* » : le mot-clef porté borne la population (`#les-champs-dun-lieu`).
        if ($types === [] && $tags === [] && $keywordBound === null) {
            throw self::refuse('filter:no_type');
        }

        $controller = $filter['controller'] ?? null;

        if ($controller !== null && TargetController::tryFrom(is_string($controller) ? $controller : '') === null) {
            throw self::refuse('filter:controller:'.(is_string($controller) ? $controller : 'shape'));
        }

        return new TargetRequirement(
            $types,
            is_string($controller) ? TargetController::from($controller) : null,
            // 190.6 / 359.3.f.1 (task-201) — « *your units HERE* » (`#les-champs-dun-lieu`).
            atSourceLocation: $here,
            keyword: $keywordBound instanceof PrintedOnlyKeyword ? $keywordBound : null,
            tags: $tags,
        );
    }

    /**
     * `#le-tag` — les tags d'un filtre en `originId`, ou un refus qui nomme l'étiquette inconnue.
     *
     * @return list<string>
     *
     * @throws EffectNotCompilable
     */
    private static function tagsOf(mixed $printed): array
    {
        $tags = [];

        foreach (is_array($printed) ? $printed : [] as $label) {
            $originId = is_string($label) ? TagVocabulary::originIdOf($label) : null;

            $tags[] = $originId ?? throw self::refuse('filter:tag:'.(is_string($label) ? $label : 'shape'));
        }

        return $tags;
    }

    /**
     * <a id="compter-des-faits"></a>
     * **356.4 / 420.4.b — un multiplicateur qui compte des FAITS du tour** (`Battering Ram`,
     * `Needlessly Large Yordle`, task-164), ou `null` quand le nœud compte autre chose.
     *
     * La forme est exacte : `event_count`, `scope: this_turn`, le contrôleur (« *you've* », 740.1.a).
     * L'événement compté est un PARAMÈTRE, lu dans une table fermée :
     *
     * | `eventId` | Le fait compté | Règle |
     * |---|---|---|
     * | `card_played` | `card_finalized` — une capacité non déclenchée regarde la FINALISATION, un sort contré compte | 420.4.b |
     * | `held` | `held` | 471.2 |
     *
     * Tout autre événement, portée ou joueur refuse par son nom (`countedBy:event_count:…`).
     *
     * @throws EffectNotCompilable
     */
    private static function countedEvent(mixed $counted): ?GameEvent
    {
        if (!is_array($counted) || ($counted['kind'] ?? null) !== 'event_count') {
            return null;
        }

        $eventId = is_string($counted['eventId'] ?? null) ? $counted['eventId'] : 'malformed';
        $event = match ($eventId) {
            'card_played' => GameEvent::CardFinalized,
            GameEvent::Held->value => GameEvent::Held,
            default => throw self::refuse('countedBy:event_count:' . $eventId),
        };

        if (($counted['scope'] ?? null) !== 'this_turn' || ($counted['of'] ?? null) !== ['role' => 'controller']) {
            throw self::refuse('countedBy:event_count:' . $eventId . ':scope');
        }

        return $event;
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

        // `#la-couverture-des-tags` (task-186) — la population est `among`, comptée par ses tags.
        if ($kind === self::TAG_COVERAGE) {
            $counted = ['kind' => 'count', 'of' => $counted['among'] ?? null];
            $kind = 'count';
        }

        if ($kind !== 'count') {
            // `event_count` est lu par `countedEvent()` (`#compter-des-faits`).
            throw self::refuse('countedBy:'.(is_string($kind) ? $kind : 'shape'));
        }

        $of = is_array($counted['of'] ?? null) ? $counted['of'] : [];

        if (($of['determiner'] ?? null) !== 'each' || ($of['reference'] ?? null) !== null) {
            throw self::refuse('countedBy:determiner');
        }

        if (($of['zone'] ?? null) !== null) {
            return self::countedInTrash($of);
        }

        if (($of['filter']['namedConditions'] ?? []) !== []) {
            return self::countedByName($of);
        }

        return self::appliesTo($of['filter'] ?? null);
    }

    /**
     * <a id="compter-les-mighty"></a>
     * **356.4.a / 708 / 710 — « *I cost [2] less for each of your [Mighty] units* »** (`Jaull-Fish`,
     * task-167) : une population bornée par un prédicat NOMMÉ, que `appliesTo()` refuse par
     * construction (`#le-filtre` : une remise qui ignorerait la borne remiserait PLUS que la carte).
     *
     * La population est lue par `DerivedAmountShape` `#la-borne-de-la-476` — le lecteur de tout
     * « *for each* » du moteur —, Might permise : « *Mighty* » est la Might COURANTE sur le Board
     * (710), relue à chaque calcul du coût par le balayage qui compte déjà les autres remises
     * ({@see \App\Plugin\Riftbound\Game\Play\CostResolver}), donc une unité qui cesse d'être Mighty
     * cesse de remiser. Tout autre nom lève sous le motif que ce lecteur lui donne.
     *
     * @param array<string, mixed> $of
     *
     * @throws EffectNotCompilable
     */
    private static function countedByName(array $of): TargetRequirement
    {
        try {
            // `countsAZone` ouvre la seule porte `count` du lecteur ; la zone est nulle ici, donc c'est le
            // Board qui est balayé.
            return DerivedAmountShape::read(
                ['kind' => 'count', 'of' => $of],
                allowsMight: true,
                countsAZone: true,
            )->population
                ?? throw self::refuse('countedBy:filter:namedConditions');
        } catch (UnreadableDerivedAmount $refusal) {
            throw self::refuse('countedBy:' . $refusal->detail);
        }
    }

    /**
     * <a id="compter-le-trash"></a>
     * **356.4 / 108.2.d — « *I cost [1] less for each card in your trash* »** (`Rhasa the Sunderer`,
     * task-155).
     *
     * La population est le Trash du CONTRÔLEUR (« *your* », 740.1.a), public (108.2.d) et compté au
     * calcul du coût comme n'importe quelle remise relue (358.2). La lecture est celle de
     * `DerivedAmountShape` `#le-trash-du-controleur` — la seule zone hors Board qu'un compte lise —,
     * donc toute autre zone, un autre propriétaire ou un filtre qu'une carte au Trash ne porte pas
     * refusent par leur nom.
     *
     * @param array<string, mixed> $of
     *
     * @throws EffectNotCompilable
     */
    private static function countedInTrash(array $of): TargetRequirement
    {
        try {
            return DerivedAmountShape::read(
                ['kind' => 'count', 'of' => $of],
                allowsMight: false,
                countsAZone: true,
            )->population ?? throw self::refuse('countedBy:zone');
        } catch (UnreadableDerivedAmount $refusal) {
            throw self::refuse('countedBy:' . $refusal->detail);
        }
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
        // 424.1.a / 415.1 — « *If an opponent controls a stunned unit, I cost 2 less* » (`Monch`,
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
        // 190.6.a / 190.6.d (task-171) — « *While you control this battlefield* » (`Marai Spire`,
        // `Ornn's Forge`) : la condition que la règle porte déjà ({@see ControlledBattlefieldShape}
        // `#while-you-control-this-battlefield`). Lue AVANT l'existence générale, qui la refuserait.
        if (ControlledBattlefieldShape::reads(is_array($condition) ? $condition : null)) {
            return ControlledBattlefieldShape::read();
        }

        // 304 (task-215) — « *on their turn* » (`Hunters' Circle`) : le Turn Player, relu sur le siège que la
        // remise sert ({@see CostModifier} `#pour-chaque-joueur`) ; le référent est le contrôleur, seul occupant.
        if (is_array($condition) && ($condition['kind'] ?? null) === 'named' && ($condition['conditionId'] ?? null) === 'is_your_turn'
            && ($condition['of']['reference']['role'] ?? null) === 'controller'
        ) {
            return new ItIsYourTurn();
        }

        if (ExistenceConditionShape::reads(is_array($condition) ? $condition : null)) {
            try {
                return ExistenceConditionShape::read(is_array($condition) ? $condition : [], $printed);
            } catch (UnreadableExistence $refusal) {
                throw self::refuse('condition:existence:'.$refusal->detail);
            }
        }

        // 471.1 — « *If an opponent's score is within 3 points of the Victory Score* » (`Find Your
        // Center`, task-140). Le lecteur est celui du `conditional` d'effet
        // ({@see NearVictoryShape} `#deux-appelants`) : une question du plateau, relue au calcul.
        if (is_array($condition) && ($condition['kind'] ?? null) === NearVictoryShape::KIND) {
            try {
                return NearVictoryShape::read($condition, $printed);
            } catch (UnreadableExistence $refusal) {
                throw self::refuse('condition:within_range:'.$refusal->detail);
            }
        }

        // 383.1.b — « *If an enemy unit has died this turn, this costs [2] less* » (`Spoils of War`,
        // task-151) : un fait du REGISTRE du tour, filtré sur son objet
        // ({@see EventOccurredConditionShape} `#une-valeur-par-occupant`), relu au calcul du coût.
        if (is_array($condition) && EventOccurredConditionShape::reads($condition)) {
            try {
                return EventOccurredConditionShape::read($condition, $printed);
            } catch (UnreadableExistence $refusal) {
                throw self::refuse('condition:'.$refusal->detail);
            }
        }

        if (!is_array($condition) || ($condition['kind'] ?? null) !== 'named') {
            $kind = is_array($condition) ? ($condition['kind'] ?? null) : null;

            throw self::refuse('condition:'.(is_string($kind) ? $kind : 'shape'));
        }

        // 812.1.c — « *[Legion] — I cost [2] less* » (`Noxus Hopeful`, task-144). La condition
        // interroge le REGISTRE du tour du contrôleur, ni la source ni le Board
        // ({@see TurnHistoryConditionShape} `#deux-appelants`), et elle est relue au calcul du
        // coût comme toute remise (131.4, `#derive-jamais-stocke`).
        if (TurnHistoryConditionShape::reads($condition)) {
            try {
                return TurnHistoryConditionShape::read($condition);
            } catch (UnreadableExistence $refusal) {
                throw self::refuse('condition:'.$refusal->detail);
            }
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
