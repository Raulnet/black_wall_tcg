<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\CountsCompare;
use App\Plugin\Riftbound\Game\Effect\Condition\EventFactIs;
use App\Plugin\Riftbound\Game\Effect\Condition\HandSizeIs;
use App\Plugin\Riftbound\Game\Effect\Condition\PowerSpentThisTurn;
use App\Plugin\Riftbound\Game\Effect\Condition\ResourceSpentThisTurn;
use App\Plugin\Riftbound\Game\Effect\Condition\StatComparison;
use App\Plugin\Riftbound\Game\Effect\Condition\TotalMightIs;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EventFact;

/**
 * **« *if you have one or fewer cards in your hand* »** — la forme d'une condition de COMPARAISON,
 * et ce qu'elle refuse par son nom.
 *
 * <a id="un-seul-appelant"></a>
 * ## ⚠️ ELLE A DEUX APPELANTS, et le second n'entre QUE par une porte étroite
 *
 * `RiftboundEffectCompiler::predicate()` la lit en entier ; {@see PassiveAbility} ne l'appelle que
 * sous {@see self::readsResourceSpent()} (task-131), et {@see CostModifierShape} pas du tout.
 * Le motif est la **476** — `LayersResolver::friendlyGrants()` `#chaque-ami` ne demande aucune Might
 * résolue, exprès, et {@see TotalMightIs} en demande une. Une condition de passive qui lirait une
 * Might serait évaluée *pendant* le calcul d'une Might, donc elle relancerait le point fixe sur
 * lui-même.
 *
 * La porte étroite est ce qui tient les deux bouts : {@see ResourceSpentThisTurn} ne touche que le
 * **registre du tour**, qu'aucune couche n'écrit, donc elle est sûre là ; `hand_size` et la Might
 * sommée restent dehors pour une passive, la seconde par la 476 et la première faute d'occupant —
 * **aucune passive du corpus ne porte `hand_size`**, et l'ouvrir écrirait un chemin qu'aucune carte
 * n'exerce.
 *
 * <a id="deux-statistiques-et-le-reste-nomme"></a>
 * ## Deux statistiques lues, et tout le reste refusé par son nom — mesuré sur 67 nœuds
 *
 * | Forme | Nœuds | Sort |
 * |---|---|---|
 * | `stat_ref: xp` | 34 | ailleurs — {@see XpConditionShape} la lit depuis la task-64 |
 * | `stat_ref: hand_size`, portée `controller` | 4 | **LUE** (108.7) |
 * | `stat_ref: might`, `aggregation: sum` sur une population | 1 | **LUE** (142.4.b) |
 * | `resource_spent`, portée `triggering_play` | 7 | **LUE** (444.1, task-98) |
 * | `resource_spent`, portée `this_turn`, `energy` | 3 | **LUE** (task-131, {@see ResourceSpentThisTurn}) |
 * | `resource_spent`, portée `this_turn`, `power` | 2 | **LUE** (task-168, {@see PowerSpentThisTurn}, `#le-power-du-tour`) |
 * | `excess_damage_assigned` | 9 | `comparison:excess_damage_assigned` — **⚖️ n°2, hors périmètre** |
 * | `stat_ref: might` sur une **liaison** | 6 | `comparison:stat:might:binding` — un *look-back* (`#le-look-back-na-pas-de-memoire`) |
 * | `count` contre `count` | 2 | **LUE** depuis la task-118 (355.9) — deux populations, `#deux-comptes` |
 *
 * <a id="les-deux-faits-devenement"></a>
 * ## ⚖️ n°2 — `resource_spent` et `excess_damage_assigned` sont HORS PÉRIMÈTRE, et nommés
 *
 * Les deux demandent un **montant** que `EmittedEvent` ne porte pas : « *if you've spent 4 or more
 * to play a spell this turn* » veut le coût payé (que `card_played` ne dit pas), « *if you assigned
 * 3 or more excess damage* » veut ce que la 465.2 a assigné en trop. C'est la **famille F** de la
 * task-71 — une charge utile numérique dans l'événement, donc une montée du schéma du registre de
 * la task-75 — et c'est une task à part avec son propre compte de cartes (19).
 *
 * <a id="le-look-back-na-pas-de-memoire"></a>
 * ## ⚠️ `lastObservedMight` NE SUFFIT PAS, et c'est MESURÉ plutôt que supposé
 *
 * Le cadrage demandait de vérifier si le champ du schéma 1.19 pouvait répondre à « *if it **had** 3
 * [M] or less* » (`Death from Below`, unl-186-219). **Non**, et pour une raison qui n'est pas une
 * approximation : `CardInstance::moveTo()` remet `lastObservedMight` à `null` dès que l'objet quitte
 * le Board (124.1 / 709), c'est-à-dire **exactement sur la transition** que ces six nœuds lisent —
 * un `kill` met la carte au Trash, et le champ vaut `null` quand la condition l'interroge.
 *
 * Même sans ce reset il aurait été faux : il porte la Might du **dernier Cleanup**, et la 321
 * interdit un Cleanup pendant une résolution — un `+2 this turn` posé après lui ne s'y lirait pas.
 * Ce qui débloquerait ces six nœuds est un **instantané pris au moment du fait**, donc un état de
 * plus sur le plateau : le même chantier que la famille F, et le refus porte son nom.
 */
final class ComparisonConditionShape
{
    /** Les portées de `hand_size` que le corpus écrit — « *your* hand », et rien d'autre. */
    private const CONTROLLER = 'controller';

    /** task-98 — « *if you spent [4] or more* » (356.7, 444.1). */
    private const RESOURCE_SPENT = 'resource_spent';

    /** task-98 — « *if you assigned 3 or more excess damage* » (465.2.c.4). */
    private const EXCESS_DAMAGE = 'excess_damage_assigned';

    /** task-118 — « *fewer runes than an opponent* » : une POPULATION, des deux côtés (`#deux-comptes`). */
    private const COUNT = 'count';

    /**
     * <a id="la-portee"></a>
     * **DEUX portées lues** de `resource_spent`, et deux prédicats : **ce play-ci** (444.1, le fait
     * qui a fait partir la capacité) et le **cumul du tour** (task-131, une somme sur le registre).
     */
    private const TRIGGERING_PLAY = 'triggering_play';

    /** task-131 — « *if you've spent [4] or more … **this turn*** » ({@see ResourceSpentThisTurn}). */
    private const THIS_TURN = 'this_turn';

    /** 419.4.a — la seule activité dont le cri porte une charge utile (`#un-sort-et-rien-dautre`). */
    private const SPELL = 'spell';

    /**
     * Ce lecteur a-t-il quelque chose à dire de cette condition ? — sinon, l'appelant garde son
     * refus habituel (la stance d'{@see ExistenceConditionShape::reads()}).
     *
     * @param array<string, mixed>|null $condition
     */
    public static function reads(?array $condition): bool
    {
        if (!is_array($condition) || ($condition['kind'] ?? null) !== 'comparison') {
            return false;
        }

        $left = is_array($condition['left'] ?? null) ? $condition['left'] : [];

        // L'XP a son propre lecteur depuis la task-64, et il sait des choses que celui-ci ignore
        // (les deux bornes d'une bande, `AllOf`). Le lui reprendre ferait deux grammaires.
        $kind = $left['kind'] ?? null;

        // task-98 — les deux faits d'ÉVÉNEMENT, qui ne sont pas des `stat_ref` : ce qu'ils lisent
        // n'est pas une statistique du plateau mais la charge utile du fait (`#les-deux-faits`).
        if (in_array($kind, [self::RESOURCE_SPENT, self::EXCESS_DAMAGE], true)) {
            return true;
        }

        // task-118 — « *fewer runes than an opponent* » : le côté DROIT est une population et non
        // une constante, donc le `reads()` le regarde LUI aussi (`#deux-comptes`). Un `count`
        // contre un nombre n'existe pas dans cette famille — la grammaire l'écrit en `existence`
        // avec un déterminant ({@see ExistenceConditionShape} `#deux-questions-un-lecteur`).
        if ($kind === self::COUNT) {
            return true;
        }

        return $kind === 'stat_ref'
            && in_array($left['stat'] ?? null, ['hand_size', 'might'], true);
    }

    /**
     * <a id="la-porte-etroite"></a>
     * **La porte d'une PASSIVE** (task-131) — une comparaison de ressource DÉPENSÉE, et rien
     * d'autre.
     *
     * Elle existe parce qu'une passive ne peut pas lire tout ce que `reads()` ouvre : `hand_size`
     * n'a aucun occupant sur cette famille et la Might sommée relancerait le point fixe de la 476
     * (`#un-seul-appelant`). Un appelant qui n'a rien d'autre à lire le DIT, plutôt que de recevoir
     * un refus par un `$might` nul qui ressemblerait à un manque de résolveur.
     *
     * @param array<string, mixed>|null $condition
     */
    public static function readsResourceSpent(?array $condition): bool
    {
        if (!is_array($condition) || ($condition['kind'] ?? null) !== 'comparison') {
            return false;
        }

        $left = is_array($condition['left'] ?? null) ? $condition['left'] : [];

        return ($left['kind'] ?? null) === self::RESOURCE_SPENT;
    }

    /**
     * Le prédicat, ou un {@see UnreadableExistence} qui nomme la forme.
     *
     * @param array<string, mixed> $condition
     *
     * @throws UnreadableExistence
     */
    public static function read(
        array $condition,
        PrintedCharacteristics $printed,
        ?UnitMight $might,
    ): BoardPredicate {
        $comparison = self::operatorIn($condition);
        $left = is_array($condition['left'] ?? null) ? $condition['left'] : [];

        // task-118 — voir `#deux-comptes`. Elle est lue AVANT `constantIn()`, qui exigerait une
        // constante à droite : ici le côté droit est une seconde population.
        if (($left['kind'] ?? null) === self::COUNT) {
            return self::counts($left, $condition['right'] ?? null, $comparison, $printed);
        }

        $quantity = self::constantIn($condition['right'] ?? null);

        // task-98 — voir `#les-deux-faits`.
        if (($left['kind'] ?? null) === self::RESOURCE_SPENT) {
            return self::energySpent($left, $comparison, $quantity);
        }

        if (($left['kind'] ?? null) === self::EXCESS_DAMAGE) {
            return self::excessDamage($left, $comparison, $quantity);
        }

        return match ($left['stat'] ?? null) {
            'hand_size' => self::handSize($left, $comparison, $quantity),
            'might' => self::totalMight($left, $comparison, $quantity, $printed, $might),
            default => throw new UnreadableExistence(
                'stat:' . (is_string($left['stat'] ?? null) ? $left['stat'] : 'none'),
            ),
        };
    }

    /**
     * <a id="deux-comptes"></a>
     * **355.9 / 740.1.a — « *If you control fewer runes than an opponent* »** : deux populations
     * confrontées, jamais un compte confronté à un nombre ({@see CountsCompare} `#deux-populations`).
     *
     * ```
     * 740.1.a. Friendly and enemy are relative to the controller of the ability.
     * ```
     *
     * **Ce qu'elle refuse, et chacun par son nom** : un déterminant autre qu'`each` (355.13 — un
     * compte porte sur une population entière), une zone nommée (le balayage ne va qu'au Board),
     * un filtre que la contrainte ne porte pas, et un côté droit qui n'est pas un compte — c'est
     * alors une constante, que `constantIn()` aurait lue si le côté gauche avait été un `stat_ref`.
     *
     * @param array<string, mixed> $left
     *
     * @throws UnreadableExistence
     */
    private static function counts(
        array $left,
        mixed $right,
        StatComparison $comparison,
        PrintedCharacteristics $printed,
    ): CountsCompare {
        $rightKind = is_array($right) ? ($right['kind'] ?? null) : null;

        if ($rightKind !== self::COUNT) {
            throw new UnreadableExistence(self::COUNT.':right:'.(is_string($rightKind) ? $rightKind : 'none'));
        }

        /** @var array<string, mixed> $right un `kind` lisible l'implique */
        return new CountsCompare(
            self::countedPopulation($left, 'left'),
            self::countedPopulation($right, 'right'),
            $comparison,
            new BoardPopulation($printed),
        );
    }

    /**
     * La population d'un côté d'une comparaison de comptes, ou un refus qui nomme le côté.
     *
     * Le côté est dans le nom du refus parce que les deux ne se débloquent pas ensemble : « *fewer
     * runes than an opponent controls GEAR* » n'est pas la même carte que son miroir.
     *
     * @param array<string, mixed> $side
     *
     * @throws UnreadableExistence
     */
    private static function countedPopulation(array $side, string $which): TargetRequirement
    {
        $of = is_array($side['of'] ?? null) ? $side['of'] : [];
        $detail = self::COUNT.':'.$which;

        if (($of['determiner'] ?? null) !== 'each') {
            // 355.13 — un compte porte sur une population entière, jamais sur une présence.
            throw new UnreadableExistence($detail.':determiner:'
                .(is_string($of['determiner'] ?? null) ? $of['determiner'] : 'none'));
        }

        if (($of['zone'] ?? null) !== null || ($of['reference'] ?? null) !== null) {
            // 108 — le balayage ne va qu'au Board, et un référent nommerait un objet que ce
            // prédicat ne reçoit pas.
            throw new UnreadableExistence($detail.':scope');
        }

        $filter = is_array($of['filter'] ?? null) ? $of['filter'] : [];

        foreach (['tags', 'lacksTags', 'namedConditions', 'lacksNamedConditions', 'hasKeywordIds', 'statComparisons', 'excludes'] as $f) {
            if (($filter[$f] ?? null) !== null && ($filter[$f] ?? []) !== []) {
                throw new UnreadableExistence($detail.':filter:'.$f);
            }
        }

        $types = array_values(array_map(
            strval(...),
            is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [],
        ));

        if ($types === []) {
            throw new UnreadableExistence($detail.':filter:no_type');
        }

        $rawController = $filter['controller'] ?? null;
        $controller = $rawController === null
            ? null
            : ((is_string($rawController) ? TargetController::tryFrom($rawController) : null)
                ?? throw new UnreadableExistence($detail.':controller:'
                    .(is_string($rawController) ? $rawController : 'malformed')));

        return new TargetRequirement($types, $controller);
    }

    /**
     * **108.7 — « *your hand* »**, et aucune autre portée (`HandSizeIs` `#le-siege-est-le-controleur`).
     *
     * @param array<string, mixed> $left
     *
     * @throws UnreadableExistence
     */
    private static function handSize(array $left, StatComparison $comparison, int $quantity): HandSizeIs
    {
        $of = is_array($left['of'] ?? null) ? $left['of'] : [];
        $role = (($of['reference'] ?? null) === null || !is_array($of['reference']))
            ? null
            : ($of['reference']['role'] ?? null);

        if ($role !== self::CONTROLLER) {
            throw new UnreadableExistence('stat:hand_size:' . (is_string($role) ? $role : 'none'));
        }

        if (($left['aggregation'] ?? null) !== null) {
            // Une main est déjà un compte : l'agréger demanderait de dire de quoi.
            throw new UnreadableExistence('stat:hand_size:aggregated');
        }

        return new HandSizeIs($comparison, $quantity);
    }

    /**
     * **142.4.b — la SOMME des Might courantes d'une population** ({@see TotalMightIs}).
     *
     * @param array<string, mixed> $left
     *
     * @throws UnreadableExistence
     */
    private static function totalMight(
        array $left,
        StatComparison $comparison,
        int $quantity,
        PrintedCharacteristics $printed,
        ?UnitMight $might,
    ): TotalMightIs {
        // <a id="sans-resolveur"></a>
        // **Un appelant qui n'a PAS de résolveur de Might refuse ici, par son nom.** Ce n'est pas
        // un manque de lecteur mais une borne de structure : la couche 0 ne peut pas dépendre du
        // `LayersResolver` sans refermer un cycle sur le conteneur ({@see EntryStateShape}
        // `#la-condition`), donc elle ne peut pas répondre à « combien de Might ». Zéro occupant
        // aujourd'hui — les six nœuds de cette forme sont tous dans un `conditional` d'effet, que
        // le compilateur lit avec son résolveur.
        if ($might === null) {
            throw new UnreadableExistence('stat:might:no_resolver');
        }

        $of = is_array($left['of'] ?? null) ? $left['of'] : [];

        if (($left['aggregation'] ?? null) !== 'sum') {
            // La Might d'UN objet lié est un *look-back* (`#le-look-back-na-pas-de-memoire`), et la
            // Might d'un objet nommé sans agrégation ne dit pas comment plusieurs se combineraient.
            $role = is_array($of['reference'] ?? null) ? ($of['reference']['role'] ?? null) : null;

            throw new UnreadableExistence('stat:might:' . (is_string($role) ? $role : 'unaggregated'));
        }

        if (($of['determiner'] ?? null) !== 'each') {
            // 355.13 — une somme porte sur une population entière, jamais sur une présence.
            throw new UnreadableExistence('stat:might:determiner:'
                . (is_string($of['determiner'] ?? null) ? $of['determiner'] : 'none'));
        }

        $filter = is_array($of['filter'] ?? null) ? $of['filter'] : [];

        foreach (['tags', 'lacksTags', 'namedConditions', 'lacksNamedConditions', 'hasKeywordIds', 'statComparisons'] as $f) {
            if (($filter[$f] ?? []) !== []) {
                throw new UnreadableExistence('stat:might:filter:' . $f);
            }
        }

        if (($of['zone'] ?? null) !== null) {
            throw new UnreadableExistence('stat:might:zone');
        }

        return new TotalMightIs(
            new TargetRequirement(self::typesIn($filter), self::controllerIn($filter)),
            self::excludesSubjectIn($filter),
            $comparison,
            $quantity,
            new BoardPopulation($printed),
            $might,
        );
    }

    /**
     * **356.7 / 444.1 — « *if you('ve) spent [4] or more* »**, l'Energy retirée du Rune Pool.
     *
     * L'aiguillage se fait sur la **PORTÉE** (`#la-portee`), et les deux branches ne lisent pas la
     * même chose : `triggering_play` interroge le FAIT qui a fait partir la capacité (444.1, la
     * charge utile de la 1.42), `this_turn` SOMME le registre du tour (1.35). Ce qui leur est
     * commun est lu ici, une fois :
     *
     * - la **ressource** — l'Energy seule (`#le-power-nest-pas-mesure`) ;
     * - la **portée du joueur** — « *YOU spent* » (740.1.a), jamais un adversaire.
     *
     * @param array<string, mixed> $left
     *
     * @throws UnreadableExistence
     */
    private static function energySpent(array $left, StatComparison $comparison, int $quantity): BoardPredicate
    {
        // <a id="le-power-nest-pas-mesure"></a>
        // **MESURÉ avant d'être tranché** (task-131) : la charge utile de la 1.42 ne porte que
        // l'Energy — `PlayCard` note `$total->energy` et rien d'autre —, donc « *if you've spent at
        // least [Power][Power] this turn* » (`Sivir, Mercenary` ×2) n'a rien à sommer. Une clef
        // `power_spent` de plus ferait monter le schéma, et elle ne suffirait PAS : la carte écrit
        // `activityCardTypeIds: null`, c'est-à-dire TOUT ce qui a été payé, permanents compris — or
        // le cri d'un permanent part à la POSE (419.4.a) et ne porte aucune charge utile. Il
        // faudrait donc une clef ET un second site d'émission. Refusé par son nom, avec ces deux
        // travaux nommés.
        $role = is_array($left['of'] ?? null) ? ($left['of']['role'] ?? null) : null;

        // <a id="le-power-du-tour"></a>
        // **444.1 (task-168, schéma 1.72)** — « *If you've spent at least [A][A] this turn* » (`Sivir,
        // Mercenary` ×2) : le Power retiré du Rune Pool depuis le début du tour, tous domaines et
        // toutes activités, que le joueur tient au geste qui paie ({@see PowerSpentThisTurn}). Ce que
        // le paragraphe ci-dessus nommait — une clef et un site — est le compteur du joueur ; le
        // Power d'UN play (`triggering_play`) et un domaine nommé restent refusés par leur nom.
        if (($left['resource'] ?? null) === 'power' && ($left['domain'] ?? null) === null
            && ($left['scope'] ?? null) === self::THIS_TURN && ($left['activityCardTypeIds'] ?? null) === null
            && $role === self::CONTROLLER
        ) {
            return new PowerSpentThisTurn($comparison, $quantity);
        }

        if (($left['resource'] ?? null) !== 'energy' || ($left['domain'] ?? null) !== null) {
            throw new UnreadableExistence(self::RESOURCE_SPENT . ':'
                . (is_string($left['resource'] ?? null) ? $left['resource'] : 'none'));
        }

        if ($role !== self::CONTROLLER) {
            throw new UnreadableExistence(self::RESOURCE_SPENT . ':of:' . (is_string($role) ? $role : 'none'));
        }

        $scope = $left['scope'] ?? null;

        return match ($scope) {
            self::TRIGGERING_PLAY => self::spentOnThisPlay($left, $comparison, $quantity),
            self::THIS_TURN => self::spentThisTurn($left, $comparison, $quantity),
            default => throw new UnreadableExistence(self::RESOURCE_SPENT . ':scope:'
                . (is_string($scope) ? $scope : 'none')),
        };
    }

    /**
     * **444.1 — l'Energy de CE play**, celle que le fait qui a fait partir la capacité porte.
     *
     * @param array<string, mixed> $left
     *
     * @throws UnreadableExistence
     */
    private static function spentOnThisPlay(array $left, StatComparison $comparison, int $quantity): EventFactIs
    {
        if (($left['activityCardTypeIds'] ?? null) !== null) {
            // « *spent to play a SPELL* » : le fait dit ce qui a été joué par son sujet, pas la
            // condition — la redire ici demanderait de confronter deux lectures du même play.
            throw new UnreadableExistence(self::RESOURCE_SPENT . ':activity');
        }

        return new EventFactIs(EventFact::EnergySpent, $comparison, $quantity);
    }

    /**
     * **task-131 — le CUMUL du tour**, une somme sur le registre ({@see ResourceSpentThisTurn}).
     *
     * `activityCardTypeIds: ['spell']` est la SEULE activité acceptée, et ce n'est pas un choix :
     * seul le cri d'un sort porte une charge utile (419.4.a, `ResourceSpentThisTurn`
     * `#un-sort-et-rien-dautre`). Un `null` compterait TOUT ce qui a été payé, permanents compris,
     * et la somme du registre répondrait **moins** que la carte sans que rien ne le dise.
     *
     * @param array<string, mixed> $left
     *
     * @throws UnreadableExistence
     */
    private static function spentThisTurn(array $left, StatComparison $comparison, int $quantity): ResourceSpentThisTurn
    {
        $activity = $left['activityCardTypeIds'] ?? null;

        if ($activity !== [self::SPELL]) {
            throw new UnreadableExistence(self::RESOURCE_SPENT . ':' . self::THIS_TURN . ':activity:'
                . (is_array($activity) ? implode(',', array_map(strval(...), $activity)) : 'any'));
        }

        return new ResourceSpentThisTurn($comparison, $quantity);
    }

    /**
     * **465.2.c.4 — « *if you assigned 3 or more excess damage* »**, le reliquat au-delà du létal.
     *
     * <a id="a-des-unites-ennemies"></a>
     * **Le `to` est accepté quand il REDIT la règle, refusé sinon** — la stance du `matches_filter`
     * de la task-80 (« *contrôle l'égalité plutôt que de la supposer* »). La 465.2.c fait assigner
     * « *among the OTHER's Units* » : « *excess damage **to enemy units*** » ne restreint donc rien
     * que l'assignation n'ait déjà fait, et le nombre mesuré est le même. Toute autre population
     * (une unité nommée, un lieu) est refusée par son nom — elle demanderait une assignation
     * ventilée par cible, que la charge utile ne porte pas.
     *
     * @param array<string, mixed> $left
     *
     * @throws UnreadableExistence
     */
    private static function excessDamage(array $left, StatComparison $comparison, int $quantity): EventFactIs
    {
        self::assertReadableExcess($left);

        return new EventFactIs(EventFact::ExcessDamage, $comparison, $quantity);
    }

    /**
     * 465.2.c.4 — « *the excess damage YOU assigned TO ENEMY UNITS* » : la seule forme que le fait note
     * (`CombatProcess` `#lexcedent-du-siege`). Partagé avec `DerivedAmountShape` (task-170, « *that
     * much* ») : la valeur se lit sous les mêmes deux clauses que la comparaison.
     *
     * @param array<string, mixed> $left
     *
     * @throws UnreadableExistence
     */
    public static function assertReadableExcess(array $left): void
    {
        $role = is_array($left['by'] ?? null) ? ($left['by']['role'] ?? null) : null;
        if ($role !== self::CONTROLLER) {
            throw new UnreadableExistence(self::EXCESS_DAMAGE . ':by:' . (is_string($role) ? $role : 'none'));
        }

        self::assertRedundantTarget($left['to'] ?? null);
    }

    /**
     * 465.2.c — « *each enemy unit* » ne dit rien de plus que la règle (`#a-des-unites-ennemies`).
     *
     * @throws UnreadableExistence
     */
    private static function assertRedundantTarget(mixed $to): void
    {
        if ($to === null) {
            return;
        }

        $filter = is_array($to) && is_array($to['filter'] ?? null) ? $to['filter'] : [];
        $redundant = is_array($to)
            && ($to['determiner'] ?? null) === 'each'
            && ($to['zone'] ?? null) === null
            && ($filter['cardTypeIds'] ?? null) === ['unit']
            && ($filter['controller'] ?? null) === 'enemy';

        foreach (['tags', 'lacksTags', 'namedConditions', 'lacksNamedConditions', 'hasKeywordIds', 'statComparisons'] as $f) {
            $redundant = $redundant && ($filter[$f] ?? []) === [];
        }

        if (!$redundant) {
            throw new UnreadableExistence(self::EXCESS_DAMAGE . ':to');
        }
    }

    /**
     * @param array<string, mixed> $condition
     *
     * @throws UnreadableExistence
     */
    private static function operatorIn(array $condition): StatComparison
    {
        $raw = $condition['operator'] ?? null;

        return (is_string($raw) ? StatComparison::tryFrom($raw) : null)
            ?? throw new UnreadableExistence('operator:' . (is_string($raw) ? $raw : 'none'));
    }

    /**
     * Le nombre que la carte IMPRIME — une constante, jamais une seconde statistique.
     *
     * Un `right` dérivé compare deux lectures du plateau (« *less Might than the enemy unit* »), ce
     * qui est une autre question : elle demande de dire sur quel objet lire la seconde.
     *
     * @throws UnreadableExistence
     */
    private static function constantIn(mixed $right): int
    {
        $kind = is_array($right) ? ($right['kind'] ?? null) : null;

        if ($kind !== 'constant' || !is_int($right['amount'] ?? null)) {
            throw new UnreadableExistence('right:' . (is_string($kind) ? $kind : 'none'));
        }

        return $right['amount'];
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function excludesSubjectIn(array $filter): bool
    {
        $excludes = $filter['excludes'] ?? null;

        if ($excludes === null) {
            return false;
        }

        $role = is_array($excludes) ? ($excludes['role'] ?? null) : null;

        if ($role !== 'self') {
            throw new UnreadableExistence('stat:might:excludes:' . (is_string($role) ? $role : 'shape'));
        }

        return true;
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return non-empty-list<string>
     *
     * @throws UnreadableExistence
     */
    private static function typesIn(array $filter): array
    {
        $types = array_values(array_map(
            strval(...),
            is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [],
        ));

        if ($types === []) {
            throw new UnreadableExistence('stat:might:filter:no_type');
        }

        return $types;
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function controllerIn(array $filter): ?TargetController
    {
        $raw = $filter['controller'] ?? null;

        if ($raw === null) {
            return null;
        }

        return (is_string($raw) ? TargetController::tryFrom($raw) : null)
            ?? throw new UnreadableExistence('stat:might:controller:' . (is_string($raw) ? $raw : 'malformed'));
    }
}
