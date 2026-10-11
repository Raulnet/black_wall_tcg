<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\DerivedAmount;
use App\Plugin\Riftbound\Game\Effect\DerivedStat;
use App\Plugin\Riftbound\Game\Effect\PlayerStat;
use App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\MightBound;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetExclusion;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\Trigger\EventFact;

/**
 * <a id="pourquoi"></a>
 * **« *equal to my Might* », « *for each of your Mighty units* »** — la forme d'un montant DÉRIVÉ,
 * lue une fois pour ses deux appelants.
 *
 * ```
 * 359.3.f.4. Some references are to information that is dependent on the game state at the time the
 *            instruction is being executed… This information is checked on execution of the
 *            referencing instruction.
 * 479.4.a.   This layer deals with the mathematics of increasing and decreasing the numeric values…
 * 478.       The layers are applied repeatedly until all effects operating on objects have been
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
 * ## `$allowsMight` EST la borne de la 478, et rien d'autre
 *
 * Un montant de **résolution** se lit une fois, hors de toute couche : sa population peut donc
 * porter « *Mighty* » (708), que le résolveur de couches sait rendre. Un montant de **passive** est
 * relu à chaque passe du point fixe (478) : une population qui y lirait une Might relancerait le
 * point fixe sur lui-même, exactement ce que `PassiveAbility` `#la-condition-est-lue` refuse déjà
 * pour une CONDITION. Le drapeau porte donc une décision de règle, jamais une commodité — et le
 * refus qu'il produit (`count:filter:might`) nomme le seul travail qui l'ouvrirait, la dépendance
 * de la 480-481 que `LayersResolver` `#snapshotting` déclare sans producteur.
 */
final class DerivedAmountShape
{
    /** `#do-this-sur-le-brule` (task-198) — le montant synthétique d'une branche posée par un Burn. */
    public const BURNED_CARD_MIGHT = 'burned_card_might';

    /** 708 — « *Mighty* », le seul prédicat NOMMÉ d'une population qui soit une borne de Might. */
    private const MIGHTY = MightBoundShape::MIGHTY;

    /** 359.3.f.1 — « *here* », le seul `namedConditions` de Location que la grammaire écrive. */
    private const HERE = 'is_at_my_battlefield';

    /** 718 — « *attached to me* », une relation à la source ({@see TargetRequirement} `#attache-a-la-source`). */
    private const ATTACHED_TO_ME = 'is_attached_to_me';

    /** 355.2.a — un Battlefield est une CASE du Board, jamais un objet posé dessus (141.1.a.1). */
    private const BATTLEFIELD = 'battlefield';

    /**
     * La recette que ce montant décrit, ou un refus qui nomme sa forme.
     *
     * @param bool $allowsMight la population peut-elle lire une Might courante (`#la-borne-de-la-476`) ?
     * @param bool $allowsStat  la carte peut-elle lire une caractéristique de sa source ? `false`
     *                          pour une passive, dont un `stat_ref` sur la Might serait la
     *                          dépendance de la 480-481 (aucun occupant lisible du corpus)
     * @param DamageSource|null $dealtBy 418 / 359.3.f.1 — l'objet DÉSIGNÉ qui inflige les dégâts,
     *                                   sur lequel « *its* » se lit alors ({@see DamageSource}
     *                                   `#qui-frappe`). `null` renvoie « *my* » à la source de la
     *                                   capacité, qui est le défaut de la règle
     * @param array<string, int> $bindings 355.15 — `bindingId` → rang, pour la carte DÉFAUSSÉE
     *
     * @throws UnreadableDerivedAmount
     */
    public static function read(
        mixed $amount,
        bool $allowsMight,
        bool $allowsStat = true,
        ?DamageSource $dealtBy = null,
        // 355.15 — `bindingId` → rang, pour la seule stat qui se lit sur une carte DÉFAUSSÉE
        // (`#le-cout-de-la-defaussee`) ; vide chez les appelants qui ne lisent aucun pas antérieur.
        array $bindings = [],
        // <a id="un-compte-de-zone"></a>
        // 417.6 / 108.2.d (task-149) — une PASSIVE peut compter une zone hors Board : « *My Might
        // is increased by the number of cards in your trash* » (`Dr. Mundo, Expert`). Réservé à
        // l'appelant qui compte par {@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation}
        // — un pas de résolution compte par un autre énumérateur, qui ne balaie aucune zone.
        bool $countsAZone = false,
        // <a id="le-compte-dun-lot"></a>
        // 425 / 811.5 (task-150, le ⚖️ n°2 de la task-141) — la taille du LOT qu'un pas ANTÉRIEUR
        // de la même résolution a révélé du dessus du Main Deck, `null` quand aucun ne l'a fait.
        // « *Deal 1 for each card with [Hidden]* » (`Teemo, Strategist`) compte ce lot et pas le
        // Board : la grammaire écrit un compte SANS type ni zone, et c'est le pas qui précède qui
        // dit quelle population est « *card* » ({@see DerivedAmount} `#le-lot-revele`).
        ?int $revealedLot = null,
    ): DerivedAmount {
        $kind = is_array($amount) && is_string($amount['kind'] ?? null) ? $amount['kind'] : 'malformed';

        if ($kind === 'count' && $countsAZone && is_array($amount)) {
            // 355.10.d — « *the number of* » : un compte NU, dont le facteur est un.
            $of = is_array($amount['of'] ?? null) ? $amount['of'] : [];

            return DerivedAmount::ofCount(1, self::population($of, $allowsMight, true));
        }

        if ($kind === 'binary' && is_array($amount)) {
            return self::countedAmount($amount, $allowsMight, $revealedLot, $bindings);
        }

        // 467.2.c.4 (task-170) — « *deal THAT MUCH* » : l'excédent noté sur le fait déclencheur
        // ({@see DerivedAmount} `#le-nombre-du-fait`).
        if ($kind === 'excess_damage_assigned' && is_array($amount)) {
            try {
                ComparisonConditionShape::assertReadableExcess($amount);
            } catch (UnreadableExistence $refusal) {
                throw new UnreadableDerivedAmount($refusal->detail);
            }

            return DerivedAmount::ofEventFact(EventFact::ExcessDamage);
        }

        // 418.1.b / 418.1.c (task-194) — « *damage equal to the damage marked on it* » (`Morgana, Vindictive`) :
        // les dégâts marqués sur l'objet qu'un pas a désigné — le sien compris (`#les-degats-marques`).
        if ($kind === 'marked_damage' && is_array($amount)) {
            return self::markedDamageAmount($amount, $bindings);
        }

        // 441.1 / 711 (task-198) — « *+[M] equal to the burned card's Might* » (`Forgotten Relic`) : la forme
        // SYNTHÉTIQUE que le compilateur écrit dans la branche d'un Reflexive Trigger posé par un Burn
        // (`RiftboundEffectCompiler` `#do-this-sur-le-brule`) ; la Might imprimée voyage sur la charge utile.
        if ($kind === self::BURNED_CARD_MIGHT) {
            return DerivedAmount::ofEventFact(EventFact::Might);
        }

        if ($kind === 'keyword_value' && is_array($amount)) {
            return self::keywordValueAmount($amount, $bindings);
        }

        if ($kind === 'stat_ref' && is_array($amount) && PlayerStat::tryFrom((string) ($amount['stat'] ?? '')) !== null) {
            // `#une-ressource-du-joueur` — les points ne sont PAS une caractéristique d'objet :
            // aucune couche ne les calcule, donc une passive les lit sans la 480-481.
            return self::playerStatAmount($amount);
        }

        if ($kind === 'stat_ref' && is_array($amount)) {
            return $allowsStat
                ? self::statAmount($amount, $dealtBy, $bindings)
                : throw new UnreadableDerivedAmount('stat_ref:passive');
        }

        throw new UnreadableDerivedAmount($kind);
    }

    /**
     * <a id="les-degats-marques"></a>
     * **418.1.b / 418.1.c — les dégâts MARQUÉS sur un objet désigné** (task-194, `Morgana, Vindictive`) : « *on
     * it* » nomme la cible d'un pas — celui du Deal lui-même quand la carte dit « *deal damage to a unit equal
     * to the damage marked on it* » —, relue à l'exécution (359.3.f.4) sur la table figée de la 355.15. Une
     * liaison qu'aucun rang ne résout garde son refus (`marked_damage:unbound`), la source aussi.
     *
     * @param array<string, mixed> $amount
     * @param array<string, int>   $bindings
     *
     * @throws UnreadableDerivedAmount
     */
    private static function markedDamageAmount(array $amount, array $bindings): DerivedAmount
    {
        $reference = is_array($amount['of']['reference'] ?? null) ? $amount['of']['reference'] : [];

        if (($reference['role'] ?? null) !== 'target_binding') {
            throw new UnreadableDerivedAmount('marked_damage:' . (is_string($reference['role'] ?? null) ? $reference['role'] : 'none'));
        }

        $binding = is_string($reference['targetBindingId'] ?? null) ? $reference['targetBindingId'] : null;
        $rank = $binding === null ? null : ($bindings[$binding] ?? null);

        if ($rank === null) {
            throw new UnreadableDerivedAmount('marked_damage:unbound');
        }

        return DerivedAmount::ofBoundStat($rank, DerivedStat::MarkedDamage);
    }

    /**
     * <a id="une-ressource-du-joueur"></a>
     * **194 / 740.1.a — « *My Might is increased by your points* »** (`Draven, Showboat`, task-145).
     *
     * Les points sont une ressource du JOUEUR, comme l'XP que `[Level N]` lit (824.1.b) : aucune
     * couche de la 479 ne les calcule, donc la lecture est ouverte à une PASSIVE sans relancer le
     * point fixe de la 478 — ce qui reste sous le nom de la 480-481 (`stat_ref:passive`) est un
     * montant qui lirait la Might d'un objet. Le joueur lu est le **contrôleur** (« *your* »),
     * et c'est la seule forme du corpus ; tout autre rôle, une agrégation ou une liaison sont
     * refusés par leur nom, zéro occupant chacun.
     *
     * @param array<string, mixed> $amount
     *
     * @throws UnreadableDerivedAmount
     */
    private static function playerStatAmount(array $amount): DerivedAmount
    {
        $stat = PlayerStat::from((string) $amount['stat']);

        if (($amount['aggregation'] ?? null) !== null) {
            throw new UnreadableDerivedAmount('stat_ref:' . $stat->value . ':aggregation');
        }

        $of = is_array($amount['of'] ?? null) ? $amount['of'] : [];
        $role = is_array($of['reference'] ?? null) && is_string($of['reference']['role'] ?? null)
            ? $of['reference']['role']
            : 'none';

        // `PlayerStat` `#le-compte-dempower` (task-200) — le compte d'Empower est celui de la SOURCE.
        $expected = $stat === PlayerStat::Empowerments ? 'self' : 'controller';

        if ($role !== $expected || ($of['bindingId'] ?? null) !== null) {
            throw new UnreadableDerivedAmount('stat_ref:' . $stat->value . ':' . $role);
        }

        return DerivedAmount::ofPlayerStat($stat);
    }

    /**
     * **807.1.b.2 — « *deal damage equal to my [Assault]* »** (`Lucian, Gunslinger`, task-164) : la
     * valeur d'un mot-clef SOMMÉ (807.2, 809.2, 814.2) de la source ({@see DerivedAmount}
     * `#la-valeur-dun-mot-clef`). Un mot-clef redondant (810.2 …) n'a pas de valeur, un autre
     * référent que la source n'a aucun occupant : les deux gardent un refus par leur nom.
     *
     * **355.15 / 814.2 — ou sur l'objet qu'un pas antérieur a DÉSIGNÉ** (task-214, `Ntofo Strikes` : « *give a
     * friendly unit [Shield 2] this turn, then deal damage equal to ITS [Shield]* ») : la liaison se lit dans la
     * table figée (`DerivedAmount` `#la-valeur-dune-liaison`) ; une liaison qu'aucun rang ne résout garde son refus.
     *
     * @param array<string, mixed> $amount
     * @param array<string, int>   $bindings
     *
     * @throws UnreadableDerivedAmount
     */
    private static function keywordValueAmount(array $amount, array $bindings = []): DerivedAmount
    {
        $written = is_string($amount['keywordId'] ?? null) ? $amount['keywordId'] : 'malformed';
        $keyword = MightKeyword::tryFrom($written) ?? AdditionalCostKeyword::tryFrom($written)
            ?? throw new UnreadableDerivedAmount('keyword_value:' . $written);
        $of = is_array($amount['of'] ?? null) ? $amount['of'] : [];

        if (($of['reference']['role'] ?? null) === 'target_binding') {
            $binding = is_string($of['reference']['targetBindingId'] ?? null) ? $of['reference']['targetBindingId'] : null;
            $rank = $binding === null ? null : ($bindings[$binding] ?? null);

            return $rank === null
                ? throw new UnreadableDerivedAmount('keyword_value:' . $written . ':unbound')
                : DerivedAmount::ofBoundKeywordValue($rank, $keyword);
        }

        if (($of['reference']['role'] ?? null) !== 'self' || ($of['bindingId'] ?? null) !== null) {
            throw new UnreadableDerivedAmount('keyword_value:' . $written . ':not_self');
        }

        return DerivedAmount::ofKeywordValue($keyword);
    }

    /**
     * **359.3.f.1 / 710 — « *deal damage equal to my Might* »**, la Might COURANTE de CELUI QUI LA
     * PORTE : la source de la capacité, ou l'objet désigné qui frappe.
     *
     * <a id="deux-ecritures-un-referent"></a>
     * **La grammaire écrit « *its* » de DEUX façons, et les deux disent le même objet** — mesuré sur
     * les 17 nœuds `deal_damage` à `source` du corpus :
     *
     * | `of.reference.role` | Nœuds | Ce que la carte écrit |
     * |---|---|---|
     * | `target_binding`, la MÊME liaison que `source` | 13 | « *They deal damage equal to **their** Mights to each other* » |
     * | `self`, sous un `source` lié | 3 | « ***It** deals damage equal to **its** Might* » (`Last Breath`, `Strike Down`) |
     * | `self`, sans `source` lié | 1 | « ***We** deal damage equal to **our** Mights* » (`Carnivorous Snapvine`, dont la source EST l'unité) |
     *
     * La seconde ligne est la raison d'être de ce paramètre : la grammaire y laisse « *its* » sous
     * sa forme non marquée, alors que la phrase le rattache au SUJET (« *It deals* »), c'est-à-dire
     * à l'objet que `source` nomme. Suivre `role: self` à la lettre aurait lu la Might du **sort**,
     * qui n'en a aucune — `Last Breath` aurait été jouable en ne faisant jamais rien (359.3.f.2.a),
     * ce que `#grain-action` interdit. C'est donc **le frappeur qui décide du référent**, et la
     * 359.3.f.1 l'écrit en mettant « *my* » et « *its* » dans la même phrase.
     *
     * **Une liaison qui en contredirait une autre est refusée par son nom** : si le montant nomme
     * explicitement un objet et que ce n'est pas celui qui frappe, rien ne dit lequel la carte veut.
     * Zéro occupant au corpus, et c'est la garde qui le tient fermé.
     *
     * @param array<string, mixed> $amount
     * @param array<string, int>   $bindings
     *
     * @throws UnreadableDerivedAmount
     */
    private static function statAmount(array $amount, ?DamageSource $dealtBy = null, array $bindings = []): DerivedAmount
    {
        $written = is_string($amount['stat'] ?? null) ? $amount['stat'] : 'malformed';
        $stat = DerivedStat::tryFrom($written);

        if ($stat === null) {
            throw new UnreadableDerivedAmount('stat_ref:' . $written);
        }

        // 832.1.d / 832.1.d.1 (task-224) — « *equal to THAT UNIT'S Might* », « *equal to ITS Power cost* » sous un
        // « *if you showed off* » : la stat NOTÉE de l'objet montré, jamais l'objet ({@see DerivedAmount}
        // `#la-note-de-lobjet-montre`). Le rang est celui de l'instance liée (832.2.a), une seule par carte.
        $role = $amount['of']['reference']['role'] ?? null;

        if ($role === 'shown_off') {
            if ($stat === DerivedStat::MarkedDamage || ($amount['aggregation'] ?? null) !== null) {
                throw new UnreadableDerivedAmount('stat_ref:' . $written . ':shown_off');
            }

            return DerivedAmount::ofShownOffStat(0, $stat);
        }

        // 163 — le coût de Power n'est lu que sur une NOTE (`DerivedStat::PowerCost`) ; partout ailleurs il garde le
        // refus qu'il avait avant que l'énumération ne le connaisse.
        if ($stat === DerivedStat::PowerCost) {
            throw new UnreadableDerivedAmount('stat_ref:' . $written);
        }

        if ($stat === DerivedStat::EnergyCost) {
            return self::lookedBackCost($amount, $dealtBy, $bindings);
        }

        if (($amount['aggregation'] ?? null) !== null) {
            // 355.13 — une agrégation parle d'une SÉLECTION (« *total Might* »), pas d'un objet.
            throw new UnreadableDerivedAmount('stat_ref:aggregation');
        }

        $of = is_array($amount['of'] ?? null) ? $amount['of'] : [];
        $role = is_array($of['reference'] ?? null) && is_string($of['reference']['role'] ?? null)
            ? $of['reference']['role']
            : 'none';

        if ($role === 'self') {
            // 359.3.f.1 — la forme NON MARQUÉE : « *my* » quand rien d'autre ne frappe, « *its* »
            // quand un objet désigné le fait (`#deux-ecritures-un-referent`).
            return $dealtBy === null
                ? DerivedAmount::ofSourceStat($stat)
                : DerivedAmount::ofBoundStat($dealtBy->step, $stat);
        }

        if ($role !== 'target_binding') {
            throw new UnreadableDerivedAmount('stat_ref:' . $written . ':' . $role);
        }

        $of = is_array($amount['of'] ?? null) ? $amount['of'] : [];
        $reference = is_array($of['reference'] ?? null) ? $of['reference'] : [];
        $binding = is_string($reference['targetBindingId'] ?? null) ? $reference['targetBindingId'] : null;

        if ($dealtBy === null) {
            // <a id="la-might-dun-designe"></a>
            // 359.3.e.14 / 359.3.f.4 (task-157) — « *Choose a friendly unit in your base. Deal damage
            // equal to ITS Might …* » (`Stormbringer`) : aucun frappeur, et « *its* » nomme l'objet
            // qu'un pas ANTÉRIEUR a désigné (355.15), relu à l'exécution. Une liaison qu'aucun rang
            // ne résout garde son refus (`:unbound`), comme le coût d'une carte défaussée.
            $rank = $binding === null ? null : ($bindings[$binding] ?? null);

            if ($rank === null) {
                throw new UnreadableDerivedAmount('stat_ref:' . $written . ':' . $role . ':unbound');
            }

            return DerivedAmount::ofBoundStat($rank, $stat);
        }

        if ($binding !== $dealtBy->bindingId) {
            // 359.3.f.1 — « *its* » et le frappeur nomment deux objets différents : rien ne dit
            // duquel la carte lit la Might, et en choisir un serait inventer le nombre.
            throw new UnreadableDerivedAmount('stat_ref:' . $written . ':dealt_by_other');
        }

        return DerivedAmount::ofBoundStat($dealtBy->step, $stat);
    }

    /**
     * <a id="le-cout-de-la-defaussee"></a>
     * **359.3.e.13 — « *Discard 1. Deal its Energy cost as damage* »** (`Get Excited!`, task-144).
     *
     * Le coût IMPRIMÉ d'une carte qu'un pas antérieur a déplacée — la carte DÉFAUSSÉE, que la
     * réponse de la 423.1.a fige désormais dans la table de la 355.15. Trois formes n'ont aucun
     * occupant et gardent un refus par leur nom : un frappeur désigné sous ce montant
     * (`:dealt_by`, 418 — il ne déciderait rien), la source elle-même (`:self`) et une liaison en
     * avant (`:unbound`).
     *
     * @param array<string, mixed> $amount
     * @param array<string, int>   $bindings
     *
     * @throws UnreadableDerivedAmount
     */
    private static function lookedBackCost(array $amount, ?DamageSource $dealtBy, array $bindings): DerivedAmount
    {
        $written = DerivedStat::EnergyCost->value;

        if ($dealtBy !== null) {
            throw new UnreadableDerivedAmount('stat_ref:' . $written . ':dealt_by');
        }

        $of = is_array($amount['of'] ?? null) ? $amount['of'] : [];
        $reference = is_array($of['reference'] ?? null) ? $of['reference'] : [];
        $role = is_string($reference['role'] ?? null) ? $reference['role'] : 'none';

        if ($role !== 'target_binding') {
            throw new UnreadableDerivedAmount('stat_ref:' . $written . ':' . $role);
        }

        $binding = is_string($reference['targetBindingId'] ?? null) ? $reference['targetBindingId'] : null;
        $rank = $binding === null ? null : ($bindings[$binding] ?? null);

        if ($rank === null) {
            throw new UnreadableDerivedAmount('stat_ref:' . $written . ':unbound');
        }

        return DerivedAmount::ofBoundStat($rank, DerivedStat::EnergyCost);
    }

    /**
     * **« *for each …* »** — le facteur imprimé et la population comptée (`#toujours-multiply`).
     *
     * @param array<string, mixed> $amount
     * @param array<string, int>   $bindings 355.15 — `bindingId` → rang (`#la-ou-est-la-cible`)
     *
     * @throws UnreadableDerivedAmount
     */
    private static function countedAmount(
        array $amount,
        bool $allowsMight,
        ?int $revealedLot = null,
        array $bindings = [],
    ): DerivedAmount {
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

        // <a id="la-couverture-des-tags"></a>
        // 355.9 / 150.2 (task-180) — « *for each of the following tags among your units* »
        // (`Friendship`) : les tags de la liste que la population porte à elle toute
        // ({@see DerivedAmount} `#la-couverture-des-tags`). Un tag hors du dictionnaire fermé est refusé
        // par son nom, la stance de `#un-compte-par-tag`.
        if (($right['kind'] ?? null) === 'tag_coverage_count') {
            $tags = self::tagsIn(['tags' => $right['tags'] ?? []]);
            $among = is_array($right['among'] ?? null) ? $right['among'] : [];

            return $tags === []
                ? throw new UnreadableDerivedAmount('tag_coverage_count:tags')
                : DerivedAmount::ofTagCoverage($left['amount'], $tags, self::population($among, $allowsMight, bindings: $bindings));
        }

        // `PlayerStat` `#le-compte-dempower` (task-200) — « *+2 [M] for each time I'm [Empowered]* » : un
        // facteur imprimé fois une valeur qu'aucune couche ne calcule.
        if (($right['kind'] ?? null) === 'stat_ref' && PlayerStat::tryFrom((string) ($right['stat'] ?? '')) !== null) {
            $stat = self::playerStatAmount($right)->playerStat;

            return $stat === null
                ? throw new UnreadableDerivedAmount('binary:right:stat_ref')
                : DerivedAmount::ofPlayerStat($stat, $left['amount']);
        }

        if (($right['kind'] ?? null) !== 'count') {
            $kind = is_string($right['kind'] ?? null) ? $right['kind'] : 'malformed';

            throw new UnreadableDerivedAmount('binary:right:' . $kind);
        }

        $of = is_array($right['of'] ?? null) ? $right['of'] : [];
        $lotKeyword = self::lotKeywordIn($of);

        if ($lotKeyword !== null) {
            // `#le-compte-dun-lot` — sans lot révélé devant lui, « *each card with [Hidden]* »
            // n'a aucune population : le Board n'a pas de « *card* » à lire (une carte du Board est
            // un objet, 108), et deviner une zone serait inventer ce que la carte ne dit pas.
            return $revealedLot === null
                ? throw new UnreadableDerivedAmount('count:filter:no_type:keyword:no_revealed_lot')
                : DerivedAmount::ofRevealedCount($left['amount'], $revealedLot, $lotKeyword);
        }

        $controlledBattlefields = self::controlledBattlefieldsStat($of);

        if ($controlledBattlefields !== null) {
            // `PlayerStat` `#les-autres-battlefields` (task-171) et `#tous-les-battlefields`
            // (task-179) — un fait du joueur, pas une population : le facteur imprimé est un, toute
            // autre valeur garde le refus du type.
            return $left['amount'] === 1
                ? DerivedAmount::ofPlayerStat($controlledBattlefields)
                : throw new UnreadableDerivedAmount('count:filter:type:' . self::BATTLEFIELD . ':factor');
        }

        return DerivedAmount::ofCount($left['amount'], self::population($of, $allowsMight, bindings: $bindings));
    }

    /**
     * `PlayerStat` `#les-autres-battlefields` / `#tous-les-battlefields` — « *each (other)
     * battlefield you control* » : `each`, le seul type `battlefield`, le contrôleur ami, la source
     * exclue ou rien, et rien d'autre. Toute autre population de Battlefields reste au lecteur de
     * population, qui la refuse par son nom.
     *
     * @param array<string, mixed> $of
     */
    private static function controlledBattlefieldsStat(array $of): ?PlayerStat
    {
        $filter = is_array($of['filter'] ?? null) ? $of['filter'] : [];
        $excludes = $filter['excludes'] ?? null;

        if (($of['determiner'] ?? null) !== 'each' || ($filter['cardTypeIds'] ?? null) !== [self::BATTLEFIELD]
            || ($filter['controller'] ?? null) !== 'friendly' || ($excludes !== null && $excludes !== ['role' => 'self'])
        ) {
            return null;
        }

        foreach (['bindingId', 'quantity', 'zone', 'reference'] as $field) {
            if (($of[$field] ?? null) !== null) {
                return null;
            }
        }

        foreach ($filter as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'controller', 'excludes'], true) && $value !== null && $value !== []) {
                return null;
            }
        }

        return $excludes === null ? PlayerStat::BattlefieldsControlled : PlayerStat::OtherBattlefieldsControlled;
    }

    /**
     * **`#le-compte-dun-lot` — le mot-clef IMPRIMÉ d'un compte qui ne nomme QUE lui**, ou `null`.
     *
     * La forme est exacte : `each`, aucun type, aucun tag, aucune zone ni référence, et UN
     * identifiant que {@see PrintedOnlyKeyword} connaît. Toute autre forme reste au lecteur de
     * population, qui la refuse par son nom.
     *
     * @param array<string, mixed> $of
     */
    private static function lotKeywordIn(array $of): ?PrintedOnlyKeyword
    {
        $filter = is_array($of['filter'] ?? null) ? $of['filter'] : [];
        $keywords = is_array($filter['hasKeywordIds'] ?? null) ? $filter['hasKeywordIds'] : [];

        if (($of['determiner'] ?? null) !== 'each' || count($keywords) !== 1) {
            return null;
        }

        foreach (['bindingId', 'quantity', 'zone', 'reference'] as $field) {
            if (($of[$field] ?? null) !== null) {
                return null;
            }
        }

        foreach ($filter as $field => $value) {
            if ($field !== 'hasKeywordIds' && $value !== null && $value !== []) {
                return null;
            }
        }

        $written = $keywords[array_key_first($keywords)];

        return is_string($written) ? PrintedOnlyKeyword::tryFrom($written) : null;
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
     * (740.1.a), un état (424.1.a / 415.1 / 416.2 / 704), le « *here* » de la 359.3.f.1, un mot-clef
     * imprimé et la borne « *Mighty* » (708). Tout le reste est refusé **par son nom** plutôt
     * qu'ignoré — un champ qu'on ne lit pas est un montant plus GRAND que la carte.
     *
     * @param array<string, mixed> $of
     * @param array<string, int>   $bindings 355.15 — `bindingId` → rang (`#la-ou-est-la-cible`)
     *
     * @throws UnreadableDerivedAmount
     */
    private static function population(
        array $of,
        bool $allowsMight,
        bool $countsAZone = false,
        array $bindings = [],
    ): TargetRequirement {
        // 355.10.d — « *for each* » décrit un ENSEMBLE que personne ne choisit ; tout autre
        // déterminant demanderait une désignation, qu'un montant ne fait pas.
        $determiner = $of['determiner'] ?? null;

        if ($determiner !== 'each') {
            throw new UnreadableDerivedAmount('count:determiner:' . (is_string($determiner) ? $determiner : 'none'));
        }

        if ($countsAZone && ($of['zone'] ?? null) !== null) {
            return self::zonePopulation($of);
        }

        $there = self::thereIn($of, $bindings);

        if ($there !== null) {
            unset($of['zone']);
        }

        foreach (['bindingId', 'quantity', 'zone', 'reference'] as $field) {
            if (($of[$field] ?? null) !== null) {
                throw new UnreadableDerivedAmount('count:' . $field);
            }
        }

        $filter = is_array($of['filter'] ?? null) ? $of['filter'] : [];
        $tags = self::tagsIn($filter);
        $types = $tags === [] ? self::typesIn($filter) : self::optionalTypesIn($filter);
        [$state, $here, $mighty, $attached] = self::namedIn($filter, $allowsMight);

        foreach (['lacksTags', 'lacksNamedConditions', 'statComparisons', 'hasNamedTag'] as $field) {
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
            tags: $tags,
            // 718 — « *attached to me* » (`Riven, Shattered`, task-150 — {@see TargetRequirement}
            // `#attache-a-la-source`).
            attachedToSource: $attached,
            // `#la-ou-est-la-cible` (task-164) — « *for each enemy unit THERE* ».
            atLocationOfStep: $there,
            // `#lautre-du-meme-nom` (task-197) — « *each OTHER unit … with my name* ».
            excludes: self::sourceExclusionIn($filter),
            sharesNameWithSource: ($filter['sharesNameWithSource'] ?? false) === true,
        );
    }

    /**
     * <a id="lautre-du-meme-nom"></a>
     * **740.1.a / 132.1 — « *+1 [M] for each OTHER unit you control here WITH MY NAME* »** (`Spiderling`,
     * task-197) : deux RELATIONS à la source posées sur un compte de Board, que le balayage lit
     * ({@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation} `#deux-relations`) — « *other* » retire
     * la source de la population, « *with my name* » ne garde que les objets du même nom (`TargetRequirement`
     * `#du-nom-de-la-source`, le compte par nom de la task-194 au Trash, ici sur le Board). Seule l'exclusion
     * de la SOURCE est lue : celle d'une cible désignée (359.3.e.14) demanderait une table que le compte n'a
     * pas, et garde son refus par son nom.
     *
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableDerivedAmount
     */
    private static function sourceExclusionIn(array $filter): ?TargetExclusion
    {
        $excludes = $filter['excludes'] ?? null;

        if ($excludes === null || $excludes === []) {
            return null;
        }

        if ($excludes !== ['role' => 'self']) {
            throw new UnreadableDerivedAmount('count:filter:excludes');
        }

        return TargetExclusion::source();
    }

    /**
     * <a id="la-ou-est-la-cible"></a>
     * **198.2 / 359.3.e.14 — « *+2 [M] for each enemy unit THERE* »** (`Against the Odds`, task-164)
     * : la population est bornée à la Location de l'objet qu'un pas a désigné, relue à l'exécution
     * (359.3.f.4), la borne `atLocationOfStep` d'une cible ({@see TargetRequirement}
     * `#au-lieu-dun-designe`) posée sur un compte. La grammaire écrit « *there* » comme une référence
     * à la liaison du Battlefield de la cible ; l'appelant la fait pointer sur le RANG de ce pas, dont
     * la cible est à ce Battlefield. Une liaison qu'aucun rang ne résout garde son refus
     * (`count:zone`), comme toute autre zone.
     *
     * @param array<string, mixed> $of
     * @param array<string, int>   $bindings
     */
    private static function thereIn(array $of, array $bindings): ?int
    {
        $zone = is_array($of['zone'] ?? null) ? $of['zone'] : null;

        if ($zone === null || ($zone['zoneId'] ?? null) !== self::BATTLEFIELD || ($zone['owner'] ?? null) !== null) {
            return null;
        }

        $location = is_array($zone['location'] ?? null) ? $zone['location'] : [];
        $reference = is_array($location['reference'] ?? null) ? $location['reference'] : [];
        $binding = ($reference['role'] ?? null) === 'target_binding' && is_string($reference['targetBindingId'] ?? null)
            ? $reference['targetBindingId']
            : null;

        return $binding === null ? null : ($bindings[$binding] ?? null);
    }

    /**
     * <a id="un-compte-par-tag"></a>
     * **150.2 — les TAGS d'une population comptée**, en `originId` (`TagVocabulary`), ou `[]`.
     *
     * « *for each Equipment attached to me* » (`Riven, Shattered`, task-150, le ⚖️ n°2 de la
     * task-141) : un tag BORNE une population comme une classification (`#le-tag-dune-population`,
     * task-113), donc un compte sans type mais tagué est lisible. Un tag hors du dictionnaire fermé
     * est refusé par son nom — le slugifier donnerait une population VIDE, sans erreur.
     *
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     *
     * @throws UnreadableDerivedAmount
     */
    private static function tagsIn(array $filter): array
    {
        $tags = [];

        foreach (is_array($filter['tags'] ?? null) ? $filter['tags'] : [] as $printed) {
            $originId = is_string($printed) ? TagVocabulary::originIdOf($printed) : null;

            $tags[] = $originId ?? throw new UnreadableDerivedAmount(
                'count:filter:tag:' . (is_string($printed) ? $printed : 'malformed'),
            );
        }

        return $tags;
    }

    /**
     * Les types d'une population que ses TAGS bornent déjà (`#un-compte-par-tag`) — vides admis.
     *
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     */
    private static function optionalTypesIn(array $filter): array
    {
        return array_values(array_map(
            strval(...),
            is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [],
        ));
    }

    /**
     * <a id="le-trash-du-controleur"></a>
     * **108.2.d — les cartes du Trash du CONTRÔLEUR** (`#un-compte-de-zone`), la seule zone hors
     * Board qu'une passive compte.
     *
     * Le Trash est public (108.2.d) et appartient au joueur que la clause nomme — « *your* », le
     * contrôleur de la source (740.1.a). Rien de ce que la 478 calcule n'y entre : compter des
     * cartes ne lit aucune Might, donc le point fixe n'est pas relancé (`#la-borne-de-la-476`).
     * **Toute autre forme refuse par son nom** — une autre zone, un autre propriétaire, un filtre
     * qu'une carte au Trash ne saurait porter (un état, un « *here* »), zéro occupant chacune.
     *
     * @param array<string, mixed> $of
     *
     * @throws UnreadableDerivedAmount
     */
    private static function zonePopulation(array $of): TargetRequirement
    {
        $zone = is_array($of['zone'] ?? null) ? $of['zone'] : [];

        if (($zone['zoneId'] ?? null) !== TargetZone::Trash->value) {
            throw new UnreadableDerivedAmount('count:zone:' . (is_string($zone['zoneId'] ?? null) ? $zone['zoneId'] : 'malformed'));
        }

        if ((($zone['owner'] ?? [])['role'] ?? null) !== 'controller') {
            throw new UnreadableDerivedAmount('count:zone:trash:owner');
        }

        foreach (['bindingId', 'quantity', 'reference'] as $field) {
            if (($of[$field] ?? null) !== null) {
                throw new UnreadableDerivedAmount('count:' . $field);
            }
        }

        $filter = is_array($of['filter'] ?? null) ? $of['filter'] : [];

        // Une LISTE BLANCHE et non une liste noire (task-155) : `sharesNameWithSource` (« *each card
        // with my name in your trash* », `Shadowblade Lurker`) n'était dans aucune des deux, donc
        // il passait sans être lu — un compte de tout le Trash, PLUS que la carte, sans une erreur.
        foreach ($filter as $field => $value) {
            // 132.1 (task-194) — `sharesNameWithSource` est LU désormais (`TargetRequirement` `#du-nom-de-la-source`),
            // par les trois balayages du Trash : `BoardPopulation`, `CostResolver::countedInTrash()` et la vue.
            if (!in_array($field, ['cardTypeIds', 'controller', 'sharesNameWithSource'], true)
                && $value !== null && $value !== [] && $value !== false
            ) {
                throw new UnreadableDerivedAmount('count:zone:filter:' . (is_string($field) ? $field : 'malformed'));
            }
        }

        if (!in_array($filter['controller'] ?? null, [null, 'friendly'], true)) {
            throw new UnreadableDerivedAmount('count:zone:filter:controller');
        }

        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));

        // 740.1.a — « *your* » est dit par la ZONE, donc le contrôleur du filtre n'ajoute rien : une
        // carte au Trash n'est contrôlée par personne (108.2.d), et la comparer à un siège ne dirait
        // rien que le propriétaire de la zone ne dise déjà.
        return new TargetRequirement(
            $types,
            zone: TargetZone::Trash,
            sharesNameWithSource: ($filter['sharesNameWithSource'] ?? false) === true,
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
     * @return array{0: TargetState|null, 1: bool, 2: bool, 3: bool}
     *
     * @throws UnreadableDerivedAmount
     */
    private static function namedIn(array $filter, bool $allowsMight): array
    {
        $named = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];
        $state = null;
        $here = false;
        $mighty = false;
        $attached = false;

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

            if ($condition === self::ATTACHED_TO_ME) {
                // 718 — une RELATION à la source (`#un-compte-par-tag`).
                $attached = true;

                continue;
            }

            if ($condition === self::MIGHTY) {
                // 708 / 478 — la seule lecture de ce filtre qui traverse les couches
                // (`#la-borne-de-la-476`).
                $mighty = $allowsMight
                    ? true
                    : throw new UnreadableDerivedAmount('count:filter:might');

                continue;
            }

            throw new UnreadableDerivedAmount('count:filter:named:' . $condition);
        }

        return [$state, $here, $mighty, $attached];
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
