<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\DerivedAmount;
use App\Plugin\Riftbound\Game\Effect\DerivedStat;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\MightBound;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetState;

/**
 * <a id="pourquoi"></a>
 * **« *equal to my Might* », « *for each of your Mighty units* »** — la forme d'un montant DÉRIVÉ,
 * lue une fois pour ses deux appelants.
 *
 * ```
 * 359.3.f.4. Some references are to information that is dependent on the game state at the time the
 *            instruction is being executed… This information is checked on execution of the
 *            referencing instruction.
 * 477.3.a.   This layer deals with the mathematics of increasing and decreasing the numeric values…
 * 476.       The layers are applied repeatedly until all effects operating on objects have been
 *            applied once and no changes have been processed.
 * ```
 *
 * <a id="deux-appelants"></a>
 * ## Deux familles de refus, une seule grammaire
 *
 * | Appelant | Ce qu'il refuse sous | Carte du corpus |
 * |---|---|---|
 * | `RiftboundEffectCompiler::amount()` | `unsupported_node: {détail}` | `Kadregrin the Infernal`, `Yasuo, Remorseful` |
 * | {@see ContinuousGrantShape} `arithmeticGrant()` | `unsupported_ability: static:amount:{détail}` | `Ornn, Forge God` |
 *
 * Les deux posent la même question — « quel nombre cette carte fait-elle lire au plateau ? » — et
 * la lire deux fois aurait fait deux grammaires à tenir d'accord. Ce que le lecteur partagé ne sait
 * pas est **sous quel nom** refuser, d'où {@see UnreadableDerivedAmount}.
 *
 * <a id="la-borne-de-la-476"></a>
 * ## `$allowsMight` EST la borne de la 476, et rien d'autre
 *
 * Un montant de **résolution** se lit une fois, hors de toute couche : sa population peut donc
 * porter « *Mighty* » (708), que le résolveur de couches sait rendre. Un montant de **passive** est
 * relu à chaque passe du point fixe (476) : une population qui y lirait une Might relancerait le
 * point fixe sur lui-même, exactement ce que `PassiveAbility` `#la-condition-est-lue` refuse déjà
 * pour une CONDITION. Le drapeau porte donc une décision de règle, jamais une commodité — et le
 * refus qu'il produit (`count:filter:might`) nomme le seul travail qui l'ouvrirait, la dépendance
 * de la 478-479 que `LayersResolver` `#snapshotting` déclare sans producteur.
 */
final class DerivedAmountShape
{
    /** 708 — « *Mighty* », le seul prédicat NOMMÉ d'une population qui soit une borne de Might. */
    private const MIGHTY = MightBoundShape::MIGHTY;

    /** 359.3.f.1 — « *here* », le seul `namedConditions` de Location que la grammaire écrive. */
    private const HERE = 'is_at_my_battlefield';

    /** 355.2.a — un Battlefield est une CASE du Board, jamais un objet posé dessus (141.1.a.1). */
    private const BATTLEFIELD = 'battlefield';

    /**
     * La recette que ce montant décrit, ou un refus qui nomme sa forme.
     *
     * @param bool $allowsMight la population peut-elle lire une Might courante (`#la-borne-de-la-476`) ?
     * @param bool $allowsStat  la carte peut-elle lire une caractéristique de sa source ? `false`
     *                          pour une passive, dont un `stat_ref` sur la Might serait la
     *                          dépendance de la 478-479 (aucun occupant lisible du corpus)
     *
     * @throws UnreadableDerivedAmount
     */
    public static function read(mixed $amount, bool $allowsMight, bool $allowsStat = true): DerivedAmount
    {
        $kind = is_array($amount) && is_string($amount['kind'] ?? null) ? $amount['kind'] : 'malformed';

        if ($kind === 'binary' && is_array($amount)) {
            return self::countedAmount($amount, $allowsMight);
        }

        if ($kind === 'stat_ref' && is_array($amount)) {
            return $allowsStat
                ? self::statAmount($amount)
                : throw new UnreadableDerivedAmount('stat_ref:passive');
        }

        throw new UnreadableDerivedAmount($kind);
    }

    /**
     * **359.3.f.1 / 710 — « *deal damage equal to my Might* »**, la Might COURANTE de la source.
     *
     * @param array<string, mixed> $amount
     *
     * @throws UnreadableDerivedAmount
     */
    private static function statAmount(array $amount): DerivedAmount
    {
        $written = is_string($amount['stat'] ?? null) ? $amount['stat'] : 'malformed';
        $stat = DerivedStat::tryFrom($written);

        if ($stat === null) {
            throw new UnreadableDerivedAmount('stat_ref:' . $written);
        }

        if (($amount['aggregation'] ?? null) !== null) {
            // 355.13 — une agrégation parle d'une SÉLECTION (« *total Might* »), pas d'un objet.
            throw new UnreadableDerivedAmount('stat_ref:aggregation');
        }

        $of = is_array($amount['of'] ?? null) ? $amount['of'] : [];
        $role = is_array($of['reference'] ?? null) && is_string($of['reference']['role'] ?? null)
            ? $of['reference']['role']
            : 'none';

        if ($role !== 'self') {
            // {@see DerivedAmount} `#le-referent-doit-etre-designe` — un `target_binding` nomme un
            // objet qu'un pas antérieur a désigné, et le seul du corpus est une carte DÉFAUSSÉE,
            // que la table de la 355.15 ne porte pas.
            throw new UnreadableDerivedAmount('stat_ref:' . $written . ':' . $role);
        }

        return DerivedAmount::ofSourceStat($stat);
    }

    /**
     * **« *for each …* »** — le facteur imprimé et la population comptée (`#toujours-multiply`).
     *
     * @param array<string, mixed> $amount
     *
     * @throws UnreadableDerivedAmount
     */
    private static function countedAmount(array $amount, bool $allowsMight): DerivedAmount
    {
        $op = is_string($amount['op'] ?? null) ? $amount['op'] : 'malformed';

        if ($op !== 'multiply') {
            // Mesuré : les 15 nœuds `binary` du corpus écrivent tous `multiply`. Un `add`
            // demanderait deux montants dérivés dans une même recette, forme sans occupant.
            throw new UnreadableDerivedAmount('binary:' . $op);
        }

        $left = is_array($amount['left'] ?? null) ? $amount['left'] : [];

        if (($left['kind'] ?? null) !== 'constant' || !is_int($left['amount'] ?? null) || $left['amount'] < 0) {
            $kind = is_string($left['kind'] ?? null) ? $left['kind'] : 'malformed';

            throw new UnreadableDerivedAmount('binary:left:' . $kind);
        }

        $right = is_array($amount['right'] ?? null) ? $amount['right'] : [];

        if (($right['kind'] ?? null) !== 'count') {
            $kind = is_string($right['kind'] ?? null) ? $right['kind'] : 'malformed';

            throw new UnreadableDerivedAmount('binary:right:' . $kind);
        }

        $of = is_array($right['of'] ?? null) ? $right['of'] : [];

        return DerivedAmount::ofCount($left['amount'], self::population($of, $allowsMight));
    }

    /**
     * <a id="un-troisieme-appelant"></a>
     * **La population d'un `count` écrit AILLEURS que dans un `binary`** — la remise d'une capacité
     * activée (356.4, task-106), dont le nœud porte son `countedBy` à part de son montant.
     *
     * C'est le TROISIÈME appelant de cette grammaire et le premier qui ne lise pas un montant : il
     * demande « quelle population ce `for each` décrit », que `countedAmount()` demandait déjà une
     * ligne plus bas. Le multiplicateur, lui, est écrit dans le nœud de coût et non dans un `left`.
     *
     * @param array<string, mixed> $of
     *
     * @throws UnreadableDerivedAmount
     */
    public static function populationIn(array $of, bool $allowsMight): TargetRequirement
    {
        return self::population($of, $allowsMight);
    }

    /**
     * **355.9 — la population que le `count` balaie**, réduite à ce que le Board sait trancher.
     *
     * La discipline d'{@see ExistenceConditionShape} `#borne` mot pour mot : un type, un contrôleur
     * (740.1.a), un état (423.1.a / 414.1 / 415.2 / 704), le « *here* » de la 359.3.f.1, un mot-clef
     * imprimé et la borne « *Mighty* » (708). Tout le reste est refusé **par son nom** plutôt
     * qu'ignoré — un champ qu'on ne lit pas est un montant plus GRAND que la carte.
     *
     * @param array<string, mixed> $of
     *
     * @throws UnreadableDerivedAmount
     */
    private static function population(array $of, bool $allowsMight): TargetRequirement
    {
        // 355.10.d — « *for each* » décrit un ENSEMBLE que personne ne choisit ; tout autre
        // déterminant demanderait une désignation, qu'un montant ne fait pas.
        $determiner = $of['determiner'] ?? null;

        if ($determiner !== 'each') {
            throw new UnreadableDerivedAmount('count:determiner:' . (is_string($determiner) ? $determiner : 'none'));
        }

        foreach (['bindingId', 'quantity', 'zone', 'reference'] as $field) {
            if (($of[$field] ?? null) !== null) {
                throw new UnreadableDerivedAmount('count:' . $field);
            }
        }

        $filter = is_array($of['filter'] ?? null) ? $of['filter'] : [];
        $types = self::typesIn($filter);
        [$state, $here, $mighty] = self::namedIn($filter, $allowsMight);

        foreach (['tags', 'lacksTags', 'lacksNamedConditions', 'statComparisons', 'excludes', 'hasNamedTag'] as $field) {
            $value = $filter[$field] ?? null;

            if ($value !== null && $value !== []) {
                throw new UnreadableDerivedAmount('count:filter:' . $field);
            }
        }

        return new TargetRequirement(
            $types,
            self::controllerIn($filter),
            atSourceLocation: $here,
            state: $state,
            mightBound: $mighty ? MightBound::mighty() : null,
            keyword: self::keywordIn($filter),
        );
    }

    /**
     * Les classifications comptées — **jamais un Battlefield**, qui est une CASE du Board et non un
     * objet posé dessus (141.1.a.1) : le balayage ne le trouverait pas et le compte vaudrait zéro
     * en silence, c'est-à-dire moins que la carte, sans une erreur.
     *
     * @param array<string, mixed> $filter
     *
     * @return non-empty-list<string>
     *
     * @throws UnreadableDerivedAmount
     */
    private static function typesIn(array $filter): array
    {
        $types = array_values(array_map(
            strval(...),
            is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [],
        ));

        if ($types === []) {
            throw new UnreadableDerivedAmount('count:filter:no_type');
        }

        if (in_array(self::BATTLEFIELD, $types, true)) {
            throw new UnreadableDerivedAmount('count:filter:type:' . self::BATTLEFIELD);
        }

        return $types;
    }

    /**
     * Les prédicats NOMMÉS de la population — un état, le « *here* » et « *Mighty* ».
     *
     * @param array<string, mixed> $filter
     *
     * @return array{0: TargetState|null, 1: bool, 2: bool}
     *
     * @throws UnreadableDerivedAmount
     */
    private static function namedIn(array $filter, bool $allowsMight): array
    {
        $named = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];
        $state = null;
        $here = false;
        $mighty = false;

        foreach ($named as $condition) {
            $condition = is_string($condition) ? $condition : 'malformed';
            $candidate = TargetState::tryFrom($condition);

            if ($candidate !== null) {
                if ($state !== null) {
                    throw new UnreadableDerivedAmount('count:filter:state:' . $condition);
                }

                $state = $candidate;

                continue;
            }

            if ($condition === self::HERE) {
                $here = true;

                continue;
            }

            if ($condition === self::MIGHTY) {
                // 708 / 476 — la seule lecture de ce filtre qui traverse les couches
                // (`#la-borne-de-la-476`).
                $mighty = $allowsMight
                    ? true
                    : throw new UnreadableDerivedAmount('count:filter:might');

                continue;
            }

            throw new UnreadableDerivedAmount('count:filter:named:' . $condition);
        }

        return [$state, $here, $mighty];
    }

    /**
     * **811 / 807** — le mot-clef IMPRIMÉ qu'une population exige, ou `null`.
     *
     * Un seul, et un seul identifiant : `[Temporary]` (`Petal Pixie`). Les autres que le corpus
     * écrit dans un filtre (`hidden`, `tank`, `reaction`, `flow`) n'apparaissent dans aucun `count`
     * et gardent leur refus par leur nom.
     *
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableDerivedAmount
     */
    private static function keywordIn(array $filter): ?TriggeredKeyword
    {
        $keywords = is_array($filter['hasKeywordIds'] ?? null) ? $filter['hasKeywordIds'] : [];

        if ($keywords === []) {
            return null;
        }

        if (count($keywords) !== 1) {
            throw new UnreadableDerivedAmount('count:filter:keywords:multiple');
        }

        $written = $keywords[array_key_first($keywords)];
        $written = is_string($written) ? $written : 'malformed';
        $keyword = TriggeredKeyword::tryFrom($written);

        if ($keyword !== TriggeredKeyword::Temporary) {
            throw new UnreadableDerivedAmount('count:filter:keyword:' . $written);
        }

        return $keyword;
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableDerivedAmount
     */
    private static function controllerIn(array $filter): ?TargetController
    {
        $raw = $filter['controller'] ?? null;

        if ($raw === null) {
            return null;
        }

        return (is_string($raw) ? TargetController::tryFrom($raw) : null)
            ?? throw new UnreadableDerivedAmount('count:filter:controller:' . (is_string($raw) ? $raw : 'malformed'));
    }
}
