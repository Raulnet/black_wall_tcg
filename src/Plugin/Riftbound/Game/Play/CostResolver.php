<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbility;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\NextPlayedCard;
use App\Plugin\Riftbound\Game\Effect\AffectedObjects;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\DerivedAmount;
use App\Plugin\Riftbound\Game\Layers\AlternateCostKeyword;
use App\Plugin\Riftbound\Game\Layers\PlayKeyword;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword;
use App\Plugin\Riftbound\Game\Layers\TextCopies;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **356 — l'étape 3 du Process of Play, en un seul endroit.**
 *
 * ```
 * 356.   3. Determine Total Cost.
 * 356.1. Apply base cost modifications in any order.
 * 356.1.b. If an ability or instruction allows you to "ignore" one or more of a card's costs, set
 *          the appropriate Base Cost(s) of the card to zero.
 * 356.2. Apply additional costs in any order.
 * 356.3. Apply cost increases.
 * 356.4. Apply discounts.
 * 356.6. Energy and Power costs can't be reduced below 0.
 * ```
 *
 * Le pendant du `LayersResolver` pour le coût : celui-là recalcule une Might à chaque lecture
 * depuis ce que le plateau porte, celui-ci recalcule un **Total Cost** de la même façon — rien
 * n'est stocké, tout est relu (`CostModifier` `#derive-jamais-stocke`, 131.4).
 *
 * <a id="un-seul-site"></a>
 * ## Un seul calcul, parce que trois lecteurs le veulent identique
 *
 * L'**offre** (`RiftboundPlayableCards::costOf()`), le **Process of Play** qui paie
 * (`PlayCard::complete()`) et l'attente **`pay`** qui publie le reste dû lisent tous ce résolveur.
 * Une remise vue par l'un et pas par l'autre offrirait une carte que le paiement refuserait, ou
 * l'inverse — c'est `#jamais-deux-listes` posé sur un nombre plutôt que sur une liste, et
 * `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource` dit ce que coûte une offre qui n'est pas vraie.
 *
 * <a id="lordre-est-celui-de-la-356"></a>
 * ## L'ordre est celui du règlement, et il change le résultat
 *
 * Les surcoûts (356.3) **avant** les remises (356.4), et parmi les remises celles qui portent un
 * plancher **avant** celles qui n'en portent pas. La 356.4.c.1 laisse l'ordre libre à l'intérieur
 * d'une composante, donc les deux sont légaux — mais ils ne rendent pas le même nombre, et
 * l'exemple de la 356.4.e le dit lui-même (8 → 7 → 0 dans un sens, 8 → 0 → 1 dans l'autre). Celui
 * retenu est le **moins cher pour le joueur**, c'est-à-dire celui que l'exemple du règlement
 * choisit ; il est déterministe, ce qu'un ordre laissé au hasard des zones ne serait pas.
 *
 * <a id="deux-sources"></a>
 * ## Deux sources, et le balayage porte sur les DEUX Boards
 *
 * La 356.4.a nomme « *the card being played* » **et** « *any other card or effect* », donc deux
 * lectures : la carte jouée elle-même — qui est encore en main ou sur la Chain, là où aucun
 * balayage de Board ne va — et chaque objet posé. Le balayage ne filtre PAS par siège, à la
 * différence de `LayersResolver::friendlyGrants()` `#chaque-ami` : une **surtaxe** est écrite par
 * l'adversaire (356.3), donc s'arrêter au Board du joueur qui paie ferait disparaître exactement
 * la moitié que la 356.3 existe pour appliquer. Ce qui borne un modificateur est son
 * `appliesTo`, lu **relativement à sa source** (740.1.a).
 */
final readonly class CostResolver
{
    public function __construct(
        private PrintedCharacteristics $printed,
        private AffectedObjects $affected,
        // 391.4 — la TROISIÈME source de la 356.4, et la seule qui ne se lise sur aucune carte du
        // Board : une FENÊTRE (`#la-remise-dune-fenetre`).
        private DelayedAbilityReader $delayed,
        // 359.3.f.4 — la Might COURANTE qu'un montant dérivé lit (`#la-plus-haute-might`).
        private UnitMight $might,
    ) {
    }

    /**
     * Le Total Cost de la 356 pour cette carte sur ce plateau.
     *
     * `$item` porte les coûts additionnels DÉCLARÉS à l'étape 2 (356.2, `AdditionalCost`
     * `#un-seul-calcul`) et vaut `null` avant qu'un item existe — c'est le cas de l'offre, qui
     * chiffre une carte qu'on n'a pas encore annoncée. `$anyPower` est le surcoût de `[Deflect]`
     * (356.2.a.2, 809.1.c), déjà un nombre quand il arrive ici parce qu'il se lit sur la CIBLE.
     *
     * `$played` est la carte dont on chiffre le coût, `null` quand rien ne la représente sur le
     * plateau (une capacité activée, dont le coût est écrit dans son texte) : le balayage rend
     * alors le coût inchangé plutôt que d'appliquer des remises à un objet qu'il ne sait pas
     * décrire — le côté sûr, celui de `PrintedCharacteristics` `#null`.
     *
     * `$limited` porte ce qu'une instruction de la 420.3 change au prix de la carte qu'elle fait jouer
     * — le coût de base ignoré (356.1.b) et la remise écrite (356.4.a) —, `null` partout ailleurs.
     * Il arrive par la même porte que la Deflect Value : `Game/` ne lit aucun corpus (§7.3), et rien
     * n'en est stocké ({@see LimitedPlayCost} `#jamais-stocke`).
     *
     * `$writtenAdditional` est le montant qu'un coût additionnel écrit sur SA CARTE (820.1.c,
     * `AdditionalCost` `#qui-ecrit-le-montant`), `null` quand aucun de ceux que l'item a déclarés
     * n'en écrit — c'est le cas d'`[Accelerate]`, dont la 805.1.b donne le montant. Il arrive par
     * la même porte que la Deflect Value : `Game/` ne lit aucun corpus (§7.3).
     */
    public function totalFor(
        Boardgame $game,
        int $seatIndex,
        CardCost $printedCost,
        ?CardInstance $played,
        ?ChainItem $item = null,
        int $anyPower = 0,
        ?CardCost $writtenAdditional = null,
        ?LimitedPlayCost $limited = null,
        ?ZoneId $playedFrom = null,
        ?CardAdditionalCost $cardAdditional = null,
        // 356.4.a (task-219) — la source dont l'OFFRE chiffre la remise déclarable (`#la-remise-declaree`) ; un item
        // qui l'a déclarée la porte lui-même dans ses provenances.
        ?string $discountFrom = null,
    ): CardCost {
        // <a id="la-356-1"></a>
        // 356.1.b — **la première étape de la chaîne**, et la seule qui ÉCRASE une composante au
        // lieu de l'additionner : « *set the appropriate Base Cost(s) of the card to zero* ». Elle
        // précède les coûts additionnels parce que le règlement la numérote ainsi, et l'ordre se
        // voit — un « *ignoring its Energy cost* » suivi d'un surcoût de la 356.3 laisse le surcoût
        // dû ({@see BaseCostWaiver} `#pas-une-remise`).
        $base = $limited?->baseOf($printedCost) ?? $printedCost;

        // <a id="le-cout-dune-cachee"></a>
        // 811.1.b — « *you may play this, **ignoring its base cost*** ». La remise n'est PAS un
        // argument que trois couches se passeraient : elle se DÉRIVE de l'origine, qui est déjà
        // portée par l'item (420.1.a, schéma 1.51) et que les trois lecteurs de ce nombre ont
        // tous sous la main — l'offre, la reprise d'un item Pending (`RiftboundPlayableCards::
        // pending()` rebâtit le prix depuis la CARTE) et le paiement. C'est exactement le trou que
        // {@see LimitedPlay} `#le-perimetre` nomme pour la 420.3.b, et l'origine le referme ici.
        //
        // **Zéro n'est pas « moins beaucoup »** ({@see BaseCostWaiver} `#pas-une-remise`) : elle
        // écrase la composante de base EN TÊTE, donc un surcoût de la 356.3 reste dû et la 809.1.c
        // se paie par-dessus.
        if ($playedFrom === ZoneId::FacedownZone) {
            $base = BaseCostWaiver::All->applyTo($base);
        }

        // <a id="jouer-sans-lenergie"></a>
        // 356.1.b.2 / 391.4 (task-166) — « *you may play a gear … from hand this turn, ignoring its
        // Energy cost* » (`Jayce, Man of Progress`) : une fenêtre du tour met à zéro l'Énergie de
        // BASE de la carte qu'elle admet, jouée depuis la main ; la Power reste due, et un surcoût
        // de la 356.3 s'ajoute encore (356.1.b.3). Consommée par `consumeDelayedDiscounts()`.
        if ($played !== null && $playedFrom === ZoneId::Hand && $this->energyWaivers($game, $seatIndex, $played) !== []) {
            $base = BaseCostWaiver::Energy->applyTo($base);
        }

        // <a id="le-cout-additionnel-dune-carte"></a>
        // 356.1.b / 356.2 / 356.4.f — le coût additionnel que la CARTE écrit (task-143), appliqué
        // **en entier ici** parce que ses trois parts ne se rangent pas au même étage de la chaîne :
        // « *ignore this spell's cost* » écrase la composante de base EN TÊTE (356.1.b), ce qu'il
        // faut payer s'AJOUTE (356.2), et la remise qu'il déclenche se retranche avec les autres
        // (356.4.f) sous le plancher de la 356.6.
        //
        // **L'appelant décide de l'applicabilité et jamais ce site** : un coût OBLIGATOIRE
        // (356.2.a.1) est toujours passé, un OPTIONNEL seulement quand l'item l'a déclaré ou quand
        // l'offre chiffre sa forme déclarée ({@see AdditionalCost::Card}).
        if ($cardAdditional !== null) {
            if ($cardAdditional->waivesBaseCost) {
                $base = BaseCostWaiver::All->applyTo($base);
            }

            $base = $base->plus($cardAdditional->costs->resources);
        }

        // 356.2 — l'existant, inchangé : les coûts additionnels déclarés puis le surcoût de la
        // cible. Les deux commutent (`CardCost::withAnyPower()` `#any-power`), et ils précèdent la
        // 356.3 parce que le règlement les numérote ainsi.
        $total = $item === null
            ? $base
            : AdditionalCost::totalOn($base, $item, $writtenAdditional);
        $total = $total->withAnyPower($anyPower);

        // 356.4.a — la remise que l'instruction qui JOUE écrit (« *reducing its cost by [3]* »).
        // Elle rejoint les autres modificateurs plutôt que d'être retranchée ici, pour que l'ordre
        // de `#lordre-est-celui-de-la-356` la place après les surcoûts et que la 356.6 la borne
        // comme les autres.
        $discount = $limited?->discount();

        // 356.4.c (task-168) — les remises de COMPOSANTE d'abord (`#les-couts-optionnels`).
        $total = $this->optionalCostDiscounts($game, $seatIndex, $total, $base, $item, $writtenAdditional, $cardAdditional);

        $modifiers = $played === null ? [] : $this->modifiersReaching($game, $seatIndex, $played, $playedFrom, $item, discountFrom: $discountFrom);

        if ($discount !== null) {
            $modifiers[] = [$discount, 1];
        }

        // 356.4.f — « *Discounts can reduce additional costs, including to 0* », lue dans l'autre
        // sens : payer le coût additionnel REMISE la carte. Elle rejoint les autres modificateurs
        // plutôt que d'être retranchée plus haut, pour que la 356.6 la borne comme les autres.
        $reduction = $cardAdditional?->reduction;
        // 356.4.f (task-156) — « *for each killed this way* » : autant de fois que l'item a tué pour
        // payer (`ChainItem` `#tues-pour-payer`). Sans item — l'offre chiffre une carte en main —,
        // personne n'est encore mort : la forme déclarée se chiffre alors au prix de la forme nue.
        // 356.4.f / 702.2.b (task-160) — « *for each buff you spend* » : la même multiplication, sur
        // les buffs que l'item a dépensés (`ChainItem` `#buffs-depenses-pour-payer`).
        $times = match (true) {
            $cardAdditional?->reducesPerKill === true => $item?->killedForAdditionalCost() ?? 0,
            $cardAdditional?->reducesPerSpentBuff === true => $item?->buffsSpentForAdditionalCost() ?? 0,
            default => 1,
        };

        // 356.4.b / 206 (task-185) — « *for each Energy IT costs and … for each Power it costs* »
        // (`CardAdditionalCost` `#le-cout-de-lobjet-tue`) : deux composantes, deux multiplicateurs.
        if ($reduction !== null && $cardAdditional->reducesByKilledCost) {
            $killed = $item?->firstKilledForAdditionalCost();
            $card = $killed === null ? null : $game->findCard($killed);
            $printed = $card === null ? null : $this->printed->printedCostOf($card);

            if ($printed !== null && $printed->energy > 0 && $reduction->energy > 0) {
                $modifiers[] = [new CostModifier(CostDirection::Decrease, $reduction->energy, 0), $printed->energy];
            }

            if ($printed !== null && $printed->power + $printed->anyPower > 0 && $reduction->power > 0) {
                $modifiers[] = [
                    new CostModifier(CostDirection::Decrease, 0, $reduction->power, $reduction->domains[0] ?? null),
                    $printed->power + $printed->anyPower,
                ];
            }

            $reduction = null;
        }

        if ($reduction !== null && $times > 0) {
            $modifiers[] = [new CostModifier(
                CostDirection::Decrease,
                $reduction->energy,
                $reduction->power,
                $reduction->domains[0] ?? null,
            ), $times];
        }

        if ($modifiers === []) {
            return $total;
        }

        return $this->apply($game, $total, $modifiers);
    }

    /**
     * <a id="le-cout-dune-capacite"></a>
     * **Le Total Cost d'une CAPACITÉ, la même chaîne 356.3 → 356.4 → 356.6 sur un autre coût.**
     *
     * ```
     * 821.1.c.2. The cost of the Equip ability is determined as though that Equip ability was
     *            being activated choosing the unit with the Weaponmaster ability, as modulated
     *            by any abilities that alter Equip costs.
     * ```
     *
     * ## Le SECOND appelant du site unique, et il fallait qu'il en soit un
     *
     * `totalFor()` chiffre une carte qu'on JOUE ; celui-ci chiffre une capacité qu'on paie sans
     * l'activer (821.1.c.6). Ce qui les sépare est ce qui entre — un coût imprimé contre un
     * `ActivationCosts` — et rien d'autre : la 821.1.c.2 dit « *as modulated by any abilities that
     * alter Equip costs* », donc c'est la MÊME 356.4, et une seconde arithmétique aurait fait deux
     * prix pour un seul règlement (`src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost`).
     *
     * **`$source` est l'Equipment et jamais l'unité** : la 356.4 filtre sur ce qu'on paie, et
     * « *any abilities that alter **Equip** costs* » décrit la carte dont l'`[Equip]` est lu. Le
     * balayage est identique, y compris sur le Board adverse (une surtaxe est écrite par l'autre).
     *
     * **⚠️ `modifiersReaching()` rend VIDE pour tous les `[Equip]` du corpus** (mesuré le
     * 2026-09-04) : aucune passive du Board ne vise un coût d'Equip. Ce qui traverse ce chemin est
     * la remise passée en `$extra` — le `[A]` de la 821.1.c — et, depuis la task-106, la remise que
     * la capacité **imprime sur son propre coût** (`$printedDiscount`, `#la-remise-imprimee`).
     *
     * <a id="la-remise-imprimee"></a>
     * ## 356.4.a, première moitié, sur une CAPACITÉ
     *
     * « *This ability costs [1] less for each rune you control* » (`Grumpy Rockbear`) est la même
     * ligne de la 356.4 que « *the card being played* », écrite sur une capacité au lieu d'une
     * carte : le modificateur est lu du corpus par {@see \App\Plugin\Riftbound\Service\GameSetup\
     * ActivationDiscountShape} et traverse **`reaches()`**, donc sa condition (131.4) et son compte
     * (« *for each …* ») sont relus **ici**, à chaque question.
     *
     * **RIEN N'EST STOCKÉ** : les quatre lecteurs de ce nombre — l'offre, le paiement, l'attente
     * `pay` et l'`[Equip]` d'un Weaponmaster — le redemandent au plateau **courant**, donc une
     * rune dépensée entre l'offre et le paiement fait **remonter** le prix (358.2), exactement
     * comme une source qui meurt le fait pour une carte jouée.
     *
     * @param list<array{0: CostModifier, 1: int}> $extra les remises que la RÈGLE pose et qu'aucune
     *                                                    carte n'écrit — le [A] de la 821.1.c
     * @param CostModifier|null $printedDiscount 356.4.a — ce que la capacité écrit sur SON coût
     *                                           (`#la-remise-imprimee`), `null` quand elle n'écrit
     *                                           rien
     * @param bool $empower 827.1.c.1 — la capacité est l'`[Empower]` de la source (`CostModifier::$onlyOnEmpower`)
     *
     * <a id="les-remises-dactivation"></a>
     * **206.1 / 356.4 (task-201) — seules les remises d'ACTIVATION du Board atteignent ce coût**
     * (`CostModifier` `#le-cout-dune-activation`) : « *the first friendly gear activated ability* »
     * (`Piltovan Forge`), « *[Empower] costs of your units here* » (`Risen Altar`). Une remise de carte
     * jouée — la sienne (« *I cost less* ») ou celle d'une autre source — ne touche plus aucune capacité
     * (356.4.a : « *the card being played* ») ; elle les atteignait par ce balayage partagé.
     *
     * @return CardCost le reste dû en ressources ; les coûts NON STANDARD de la 357.2 ne passent
     *                  pas par ici (`ActivationCosts` les garde à part) et c'est l'appelant qui
     *                  refuse de couvrir ce qu'il ne sait pas payer
     */
    public function totalForAbility(
        Boardgame $game,
        int $seatIndex,
        ActivationCosts $costs,
        CardInstance $source,
        array $extra = [],
        ?CostModifier $printedDiscount = null,
        bool $empower = false,
    ): CardCost {
        $modifiers = [
            ...$this->modifiersReaching($game, $seatIndex, $source, activation: true, empower: $empower),
            ...$extra,
        ];

        if ($printedDiscount !== null) {
            // 356.4.a — la MÊME porte que celle d'une passive du Board : `reaches()` relit la
            // condition sur la source (131.4) et compte la population du « *for each* » (355.10.d).
            // La remise vise le coût de sa propre capacité, donc `appliesTo` est nul et rien n'est
            // confronté à une « carte jouée » — la source est passée des deux côtés.
            $entry = $this->reaches($game, $printedDiscount, $source, $source, $seatIndex);

            if ($entry !== null) {
                $modifiers[] = $entry;
            }
        }

        if ($modifiers === []) {
            return $costs->resources;
        }

        return $this->apply($game, $costs->resources, $modifiers);
    }

    /**
     * <a id="le-cout-dun-hide"></a>
     * **422.2.a / 811.1.b — le coût d'un HIDE, et le TROISIÈME appelant du site unique.**
     *
     * ```
     * 811.1.b.   … you may pay [A] to hide this facedown at a battlefield you control …
     * 135.2.e.5. [A] — Power of any Domain.
     * 811.1.c.1. Hide is not a subset of Play.
     * ```
     *
     * ## Ce que ce site ajoute, et ce qu'il REFUSE d'ajouter
     *
     * Le `[A]` de la 811.1.b est écrit dans la **RÈGLE** et sur aucune carte, donc rien ne le lit
     * du corpus — c'est le seul coût de ce moteur dont la valeur par défaut soit un littéral de
     * règlement, et il vit ici pour que ses **trois** lecteurs (l'offre, l'exécution, le journal)
     * lisent le même nombre ({@see \App\Plugin\Riftbound\Game\Action\Hide}).
     *
     * <a id="aucun-modificateur-natteint-un-hide"></a>
     * **AUCUN modificateur de la 356.4 n'est balayé, et c'est la 811.1.c.1 qui le dit** : les
     * remises et surcoûts du corpus s'écrivent tous « *… to **play*** » (356.4.a nomme « *the card
     * being played* »), or « *Hide is not a subset of Play* ». Appeler `modifiersReaching()` ici
     * ferait donc appliquer à un Hide une remise que la carte réserve à un acte de jeu — **plus**
     * que ce qu'elle écrit, ce que ce dossier refuse partout. Mesuré : zéro `CostModifier` du
     * corpus ne nomme le Hide.
     *
     * **Ce qui REMPLACE le `[A]` est un coût ALTERNATIF**, la forme du `[Flow]` (829.1.c.1) et non
     * une remise : « *You may pay [1] to hide a card with [Hidden] **instead of [A]*** »
     * (`Swift Scout`) change DEUX composantes en sens opposés — l'Energy monte, le Power universel
     * tombe —, et un `CostModifier` porte **une** direction (356.3 ou 356.4, jamais les deux). Il
     * arrive donc en argument, lu du corpus hors de cette couche
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\HideCostShape}), et la 356.6 le borne
     * comme le reste.
     *
     * <a id="cacher-sans-payer"></a>
     * **356.1.b — « *You can hide cards ignoring costs this turn* »** (`Guerilla Warfare`, task-161) :
     * une fenêtre du tour posée au siège qui cache met la composante de base à ZÉRO. Elle se lit
     * AVANT le coût alternatif et le remplace : la 356.1 applique les modifications du coût de base
     * « *in any order* », et le contrôleur n'a aucune raison de préférer un `[1]` à rien — l'ordre
     * qui ignore en dernier est donc le seul que la carte laisse à désirer. Aucun surcoût de la 356.3
     * n'atteint un Hide (`#aucun-modificateur-natteint-un-hide`), donc zéro reste zéro.
     *
     * @param CardCost|null $alternate le coût qu'une carte du Board écrit à la place du `[A]`,
     *                                 `null` quand aucune ne l'écrit
     * @param Boardgame|null $game     le plateau dont on lit les fenêtres (`#cacher-sans-payer`) ;
     *                                 `null` pour la valeur de règle seule
     */
    public function totalForHide(?CardCost $alternate = null, ?Boardgame $game = null, int $seatIndex = 0): CardCost
    {
        if ($game !== null && $this->hidesIgnoringCosts($game, $seatIndex)) {
            return new CardCost(0, 0);
        }

        // 135.2.e.5 — « *[A]* », un Power de n'importe quel domaine. Ce n'est PAS un Power de
        // domaine (`CardCost` `#any-power`) : le pool y répond par sa colonne universelle en
        // dernier, et par n'importe quelle couleur avant ({@see RunePoolPayment} `#apres-le-domaine`).
        return $alternate ?? new CardCost(0, 0, [], 1);
    }

    /**
     * <a id="un-repeat-accorde"></a>
     * **820.1.c / 206 — le coût du `[Repeat]` qu'une fenêtre ACCORDE à cette carte**, ou `null`
     * (`Temporal Portal`, task-166, {@see \App\Plugin\Riftbound\Game\Effect\DelayedInstruction}
     * `#un-repeat-a-son-cout`) : « *equal to its cost* » est le coût IMPRIMÉ de la carte (206), ses
     * deux composantes. Lu par l'offre à côté du `[Repeat]` que la carte imprime, et seulement quand
     * elle n'en imprime aucun — l'offre ne sait énumérer qu'une instance (820.1.c.2, écart nommé).
     */
    public function grantedRepeatCost(Boardgame $game, int $seatIndex, ?CardInstance $played): ?CardCost
    {
        if ($played === null || $this->repeatGrants($game, $seatIndex, $played) === []) {
            return null;
        }

        return $this->printed->printedCostOf($played);
    }

    /**
     * <a id="un-accelerate-accorde"></a>
     * **805 / 391.4 — une fenêtre de ce siège accorde-t-elle `[Accelerate]` à CETTE unité ?** (`Firelights'
     * Hideout`, task-215, {@see \App\Plugin\Riftbound\Game\Effect\DelayedInstruction}
     * `#un-accelerate-a-la-prochaine`) : « *the next unit you play this turn has [Accelerate]* ». Lu par l'offre à
     * côté de l'`[Accelerate]` imprimé ou accordé par une passive ; l'entrée est consommée par la première unité
     * admise jouée (`#consommer-une-fenetre`).
     */
    public function grantsDelayedAccelerate(Boardgame $game, int $seatIndex, ?CardInstance $played): bool
    {
        return $played !== null && $this->accelerateGrants($game, $seatIndex, $played) !== [];
    }

    /**
     * `#un-accelerate-accorde` — les fenêtres de ce siège qui accordent `[Accelerate]` à CETTE carte.
     *
     * @return list<DelayedAbility>
     */
    private function accelerateGrants(Boardgame $game, int $seatIndex, CardInstance $played): array
    {
        return array_column(NextPlayedCard::windows(
            $game,
            $this->delayed,
            $seatIndex,
            $this->printed->cardTypesOf($played),
            static fn (DelayedInstruction $instruction): bool => $instruction->grantsAccelerate,
        ), 0);
    }

    /**
     * `#un-repeat-accorde` — les fenêtres de ce siège qui accordent un `[Repeat]` à CETTE carte.
     *
     * @return list<DelayedAbility>
     */
    private function repeatGrants(Boardgame $game, int $seatIndex, CardInstance $played): array
    {
        return array_column(NextPlayedCard::windows(
            $game,
            $this->delayed,
            $seatIndex,
            $this->printed->cardTypesOf($played),
            static fn (DelayedInstruction $instruction): bool => $instruction->grantsRepeatAtItsCost,
        ), 0);
    }

    /**
     * `#jouer-sans-lenergie` — les fenêtres de ce siège qui laissent jouer CETTE carte sans son
     * Énergie de base : son type et son coût IMPRIMÉ (206) admis par la description de l'entrée.
     *
     * @return list<DelayedAbility>
     */
    private function energyWaivers(Boardgame $game, int $seatIndex, CardInstance $played): array
    {
        $found = [];

        foreach ($game->delayedAbilities() as $entry) {
            $instruction = $entry->controllerIndex === $seatIndex ? $this->delayed->read($entry) : null;
            $applies = $instruction?->waivesEnergyCost === true ? $instruction->applies : null;

            if ($applies === null || !$applies->admitsTypes($this->printed->cardTypesOf($played))) {
                continue;
            }

            $printed = $this->printed->printedCostOf($played);

            if ($applies->admitsPrintedCost($printed->energy, $printed->power)) {
                $found[] = $entry;
            }
        }

        return $found;
    }

    /** `#cacher-sans-payer` — une fenêtre du tour laisse-t-elle ce siège cacher sans rien payer ? */
    private function hidesIgnoringCosts(Boardgame $game, int $seatIndex): bool
    {
        foreach ($game->delayedAbilities() as $entry) {
            if ($entry->controllerIndex === $seatIndex && $this->delayed->read($entry)?->hidesIgnoringCosts === true) {
                return true;
            }
        }

        return false;
    }

    /**
     * 356.3 puis 356.4, dans l'ordre de `#lordre-est-celui-de-la-356`.
     *
     * @param list<array{0: CostModifier, 1: int}> $modifiers le modificateur et son multiplicateur
     */
    private function apply(Boardgame $game, CardCost $cost, array $modifiers): CardCost
    {
        $energy = $cost->energy;
        $power = $cost->power;
        // 135.2.e.5 — la composante `[A]` du coût, qu'une remise de Power atteint comme l'autre :
        // les deux sont du Power (« *Power of any Domain* »), et la 821.1.c dit « *reduced by [A]*
        // », c'est-à-dire un Power **de n'importe quel domaine** en moins. Elle est retirée APRÈS
        // la composante de couleur, pour la raison qui fait déjà payer dans cet ordre
        // ({@see PlayCard} `#apres-le-domaine`) : ce qui nomme un domaine se sert d'abord.
        //
        // **Zéro occupant avant la task-102**, qui a fait entrer `[A]` dans un coût d'ACTIVATION
        // (135.2.e.5.a) : jusque-là ce champ ne portait que le surcoût de la 809.1.c.1, posé APRÈS
        // cette méthode ({@see self::totalFor()}) et donc jamais visible ici. Aucun nombre déjà
        // publié ne bouge — c'est ce que la remesure de la task-102 vérifie.
        $anyPower = $cost->anyPower;
        $either = 0;

        foreach ($this->inRuleOrder($modifiers) as [$modifier, $times]) {
            // 356.4 (task-168) — « *cost [1] or [A] less* » : un choix que le paiement tranche
            // (`CardCost` `#un-ou-l-autre-en-moins`), jamais une somme des deux branches.
            if ($modifier->eitherEnergyOrPower && $modifier->direction === CostDirection::Decrease) {
                $either += $times;

                continue;
            }

            $energyPart = $modifier->energy * $times;
            $powerPart = $this->powerPartOf($modifier, $cost) * $times;

            if ($modifier->direction === CostDirection::Increase) {
                $energy += $energyPart;

                // 135.2.e.5 (task-195) — un surcoût de `[A]` (« *cost [1][A] more* », `Helm of
                // Suppression`) est un Power de N'IMPORTE QUEL domaine : il rejoint la composante
                // `[A]` et non celle de la couleur de la carte, que rien ne nomme.
                if ($modifier->powerDomain === null) {
                    $anyPower += $powerPart;
                } else {
                    $power += $powerPart;
                }

                continue;
            }

            // La part de la remise que la composante de couleur n'a pas absorbée retombe sur `[A]`.
            $onAnyPower = max(0, $powerPart - $power);

            // 356.4.e — le plancher ne borne QUE cette remise ; 356.6 — sinon, jamais sous zéro.
            $floor = $modifier->minimumEnergy;
            $energy = $floor === null
                ? max(0, $energy - $energyPart)
                : max(min($energy, $floor), $energy - $energyPart);
            $power = max(0, $power - $powerPart);
            $anyPower = max(0, $anyPower - $onAnyPower);
        }

        return $cost->withAmounts($energy, $power, $anyPower)->withEitherDiscount($either);
    }

    /**
     * <a id="les-couts-optionnels"></a>
     * **356.4.c / 356.4.f / 356.4.f.1 — « *Optional additional costs you pay cost [1] or [A] less* »**
     * (`Ezreal, Prodigy`, task-168).
     *
     * ```
     * 356.4.c.   Discounts that only apply to a component of the cost will be applied when that
     *            component is added to the cost of the spell and before any other discounts.
     * 356.4.f.   Discounts can reduce additional costs, including to 0.
     * 356.4.f.1. An optional additional cost was "paid" if the player made the decision to pay it.
     * ```
     *
     * Chaque coût additionnel OPTIONNEL que l'item a déclaré est une composante, remisée par chaque
     * source du siège qui l'écrit, avant toute remise du total. Une composante qui ne porte qu'une
     * ressource perd une unité de celle-là ; une composante qui porte les deux laisse le choix au
     * paiement (`CardCost` `#un-ou-l-autre-en-moins`). **Sans item, rien n'est déclaré** : l'offre
     * d'une carte en main ne remise rien, ce qui chiffre au plus cher et jamais en dessous.
     */
    private function optionalCostDiscounts(
        Boardgame $game,
        int $seatIndex,
        CardCost $total,
        CardCost $base,
        ?ChainItem $item,
        ?CardCost $written,
        ?CardAdditionalCost $cardAdditional,
    ): CardCost {
        $sources = $item === null ? [] : $this->optionalCostSources($game, $seatIndex);

        if ($sources === []) {
            return $total;
        }

        $zero = new CardCost(0, 0, $base->domains, 0, $base->anyOfDomains);
        $components = [];

        foreach (AdditionalCost::declaredOn($item) as $declared) {
            if ($declared !== AdditionalCost::Card) {
                $components[] = [$declared, $declared->appliedTo($zero, $declared->writtenOnTheCard() ? $written : null)];
            }
        }

        if ($cardAdditional !== null && $cardAdditional->optional) {
            $components[] = [AdditionalCost::Card, $cardAdditional->costs->resources];
        }

        [$energyCut, $powerCut, $either] = [0, 0, 0];

        foreach ($components as [$kind, $component]) {
            // `CostModifier` `#un-seul-mot-clef` (task-171) — les remises d'UN mot-clef d'abord, en
            // ressources écrites ; la 356.4.c.1 laisse l'ordre libre entre remises d'une composante.
            [$energy, $power, $cut] = $this->keywordCuts($sources, $kind, $component);
            $energyCut += $cut[0];
            $powerCut += $cut[1];
            $general = count(array_filter(
                $sources,
                static fn (CostModifier $modifier): bool => $modifier->onlyOnAdditionalCost === null,
            ));

            if ($general === 0) {
                continue;
            }

            if ($energy === 0 || $power === 0 || $general >= $energy + $power) {
                $onEnergy = min($general, $energy);
                $energyCut += $onEnergy;
                $powerCut += min($general - $onEnergy, $power);

                continue;
            }

            // Les deux ressources, et moins de remises que d'unités : la première se choisit au
            // paiement ; les suivantes retirent de l'Energy tant qu'il en reste à retirer.
            ++$either;
            $energyCut += min($general - 1, $energy - 1);
        }

        $onAnyPower = max(0, $powerCut - $total->power);

        return $total->withAmounts(
            max(0, $total->energy - $energyCut),
            max(0, $total->power - $powerCut),
            max(0, $total->anyPower - $onAnyPower),
        )->withEitherDiscount($either);
    }

    /**
     * `CostModifier` `#un-seul-mot-clef` — ce que les remises de CE mot-clef retirent de sa
     * composante, et ce qu'il en reste pour les remises générales.
     *
     * @param list<CostModifier> $sources
     *
     * @return array{0: int, 1: int, 2: array{0: int, 1: int}} l'Energy et le Power restants, puis
     *                                                          les deux parts retirées
     */
    private function keywordCuts(array $sources, AdditionalCost $kind, CardCost $component): array
    {
        $energy = $component->energy;
        $power = $component->power + $component->anyPower;
        [$energyCut, $powerCut] = [0, 0];

        foreach ($sources as $modifier) {
            if ($modifier->onlyOnAdditionalCost !== $kind) {
                continue;
            }

            $onEnergy = min($modifier->energy, $energy - $energyCut);
            $energyCut += $onEnergy;
            $powerCut += min($modifier->power, $power - $powerCut);
        }

        return [$energy - $energyCut, $power - $powerCut, [$energyCut, $powerCut]];
    }

    /**
     * `#les-couts-optionnels` — les remises de composante que les objets du siège écrivent, condition
     * relue (131.4). Un carton de Battlefield en est une source pour son CONTRÔLEUR
     * (`#le-carton-dun-lieu`).
     *
     * @return list<CostModifier>
     */
    private function optionalCostSources(Boardgame $game, int $seatIndex): array
    {
        $found = [];

        foreach ($this->boardObjects($game) as $source) {
            if ($this->controllerOf($game, $source) !== $seatIndex) {
                continue;
            }

            // 136.2.c (task-190) — `TextCopies` `#la-source-unique` : N exemplaires, N remises.
            $copies = TextCopies::of($game, $source, $this->printed);

            foreach (TextCopies::repeat($this->printed->costModifiers($source), $copies) as $modifier) {
                if ($modifier->onOptionalAdditionalCosts
                    && ($modifier->condition === null
                        || $modifier->condition->isSatisfiedBy($game, $seatIndex, $source->instanceId, EventFacts::none()))
                ) {
                    $found[] = $modifier;
                }
            }
        }

        return $found;
    }

    /**
     * Les surcoûts d'abord, puis les remises à plancher, puis les remises sans plancher.
     *
     * @param list<array{0: CostModifier, 1: int}> $modifiers
     *
     * @return list<array{0: CostModifier, 1: int}>
     */
    private function inRuleOrder(array $modifiers): array
    {
        $increases = [];
        $floored = [];
        $plain = [];

        foreach ($modifiers as $entry) {
            $modifier = $entry[0];

            if ($modifier->direction === CostDirection::Increase) {
                $increases[] = $entry;
            } elseif ($modifier->minimumEnergy !== null) {
                $floored[] = $entry;
            } else {
                $plain[] = $entry;
            }
        }

        return [...$increases, ...$floored, ...$plain];
    }

    /**
     * La part de Power qu'un modificateur applique à CE coût (`CostModifier` `#le-montant`).
     *
     * Un domaine nommé qui n'est pas celui de la carte ne s'applique pas : la 356.4 remise ce que
     * la carte demande, et retrancher un Power Calm d'un coût en Power Fury rendrait gratuit ce
     * qu'aucune carte n'a remisé.
     */
    private function powerPartOf(CostModifier $modifier, CardCost $cost): int
    {
        if ($modifier->powerDomain === null) {
            return $modifier->power;
        }

        return in_array($modifier->powerDomain, $cost->domains, true) ? $modifier->power : 0;
    }

    /**
     * Tout ce qui modifie le coût de CETTE carte, avec le nombre d'occurrences de chacun.
     *
     * @return list<array{0: CostModifier, 1: int}>
     */
    private function modifiersReaching(
        Boardgame $game,
        int $seatIndex,
        CardInstance $played,
        ?ZoneId $playedFrom = null,
        ?ChainItem $item = null,
        bool $activation = false,
        bool $empower = false,
        ?string $discountFrom = null,
    ): array {
        $reaching = [];

        // 356.4.a, première moitié — « the card being played ». Elle est en main ou sur la Chain,
        // donc le balayage ci-dessous ne la voit pas : c'est une lecture à part (`#deux-sources`).
        // Une capacité n'est pas une carte jouée (`#les-remises-dactivation`, task-201).
        foreach ($activation ? [] : $this->printed->costModifiers($played) as $modifier) {
            if (!$modifier->isOwnCost()) {
                continue;
            }

            $entry = $this->reaches($game, $modifier, $played, $played, $seatIndex, $playedFrom, $item);

            if ($entry !== null) {
                $reaching[] = $entry;
            }
        }

        // <a id="la-remise-dune-fenetre"></a>
        // 356.4.a, « *any other card or **effect*** » — et une capacité RETARDÉE est exactement cet
        // « effet » : « *the next spell you play this turn costs [5] less* » n'est écrite sur aucune
        // carte du Board (le sort qui l'a posée est au Trash), donc les deux balayages ci-dessous ne
        // la trouveraient jamais. Le plateau la porte ({@see DelayedAbility} `#pourquoi-stocke`) et
        // sa valeur se **relit** ici, la stance de `CostModifier` `#derive-jamais-stocke`.
        //
        // **Rien n'est consommé ICI** : `totalFor()` a trois lecteurs dont l'OFFRE, qui chiffre sans
        // jouer — dépenser une fenêtre `first` en affichant un prix la ferait disparaître pour une
        // carte qu'on n'a pas jouée. La consommation vit dans `consumeDelayedDiscounts()`, appelée
        // par le seul chemin qui paie vraiment.
        foreach ($activation ? [] : $this->delayedDiscounts($game, $seatIndex, $played) as $entry) {
            $reaching[] = [$entry[1], 1];
        }

        // 356.4.a, seconde moitié — « any other card or effect », sur les DEUX Boards — et le carton d'un
        // lieu NON contrôlé (190.6.b, task-201, `#le-lieu-sans-controleur`).
        foreach ($this->boardObjects($game, withUncontrolled: true) as $source) {
            // 356.4.a / 136.2.c (task-190) — une source dont le texte est présent N fois remet ou
            // surcoûte N fois (`TextCopies` `#la-source-unique`).
            $copies = TextCopies::of($game, $source, $this->printed);

            foreach (TextCopies::repeat($this->printed->costModifiers($source), $copies) as $modifier) {
                if ($modifier->isOwnCost() || $modifier->onOptionalAdditionalCosts
                    || $source->instanceId === $played->instanceId
                    // `#les-remises-dactivation` — une remise d'activation n'atteint qu'une capacité, et
                    // réciproquement.
                    || $modifier->onActivationCost !== $activation
                    // `#la-remise-declaree` (task-219) — une remise OFFERTE n'atteint que la carte qui l'a déclarée
                    // depuis cette source, tant que son usage du tour n'est pas noté.
                    || ($modifier->offered && (!$this->declaresDiscountFrom($source, $item, $discountFrom)
                        || $this->discountUsed($game, $source, $modifier)))
                ) {
                    continue;
                }

                $entry = $this->reaches($game, $modifier, $source, $played, $seatIndex, $playedFrom, $item, $empower);

                if ($entry !== null) {
                    $reaching[] = $entry;
                }
            }
        }

        return $reaching;
    }

    /**
     * **391.4 — les fenêtres qui remisent CETTE carte**, avec leur entrée pour qui doit la
     * consommer.
     *
     * Le filtre est lu sur l'instruction (`$applies`, 355.9.b) et le contrôleur sur l'**entrée** :
     * une fenêtre n'a pas de source dont on lirait un `controllerIndex()`, donc « *you* » est le
     * siège recopié à la pose (740.1.a). C'est la seule différence avec `reaches()`, et elle est
     * assez petite pour ne pas justifier une seconde définition de « la carte jouée correspond ».
     *
     * @return list<array{0: DelayedAbility, 1: CostModifier}>
     */
    private function delayedDiscounts(Boardgame $game, int $seatIndex, CardInstance $played): array
    {
        $found = [];

        foreach ($game->delayedAbilities() as $entry) {
            $instruction = $this->delayed->read($entry);
            $modifier = $instruction?->costModifier;

            // `applies` est `null` sur un déclencheur retardé (391.2), qui ne remise rien : la
            // condition sur `costModifier` l'exclut déjà, et la relire ici est ce qui le dit au
            // lecteur plutôt que de le laisser déduire (`DelayedInstruction` `#deux-charges`).
            if ($modifier === null || $modifier->isNeutral() || $entry->controllerIndex !== $seatIndex
                || $instruction->applies === null
            ) {
                continue;
            }

            // 185.2.a / 179 — « *your **non-token** units* » (`Vaults of Helia`) : un token se joue
            // comme la carte de son type, donc la fenêtre doit le distinguer quand elle l'écarte.
            if ($instruction->excludesTokens && $played->isToken) {
                continue;
            }

            foreach ($this->printed->cardTypesOf($played) as $type) {
                if ($instruction->applies->admitsType($type)) {
                    $found[] = [$entry, $modifier];

                    break;
                }
            }
        }

        return $found;
    }

    /**
     * <a id="la-remise-declaree"></a>
     * **356.4.a « *by any other card* » — les sources du Board qui OFFRENT une remise à la carte jouée**, dans
     * l'ordre du balayage (task-219, `Orianna, Mechanical Marvel` : « *Once each turn, while I'm at a battlefield,
     * you may pay [1][A] less to play a gear* »).
     *
     * Une remise offerte ({@see CostModifier} `#une-remise-offerte`) n'atteint aucun Total Cost par elle-même : le
     * joueur la DÉCLARE à l'étape 2 (`AdditionalCost::Discount`, provenance la source), et elle s'applique ensuite
     * au site unique avec les autres remises (356.4) sous le plancher de la 356.6. Ce balayage répond à l'offre :
     * la source est sur le Board, sa condition est vraie (131.4 — « *while I'm at a battlefield* »), la carte
     * jouée est de la population (« *a gear* », « *you* »), et son usage du tour n'est pas noté (383.3.e).
     *
     * @return list<string> les instances des sources, une par source même si elle offre deux remises
     */
    public function offeredDiscountSources(
        Boardgame $game,
        int $seatIndex,
        CardInstance $played,
        ?ZoneId $playedFrom = null,
    ): array {
        $sources = [];

        foreach ($this->boardObjects($game) as $source) {
            foreach ($this->printed->costModifiers($source) as $modifier) {
                if (!$modifier->offered || $source->instanceId === $played->instanceId
                    || $this->discountUsed($game, $source, $modifier)
                    // 415.4 / 403.3 (task-219) — une remise qui se PAIE n'est offerte que payable
                    // (`CostModifier` `#une-remise-qui-se-paie`).
                    || !$this->discountPayable($game, $source, $modifier)
                    || $this->reaches($game, $modifier, $source, $played, $seatIndex, $playedFrom) === null
                ) {
                    continue;
                }

                $sources[] = $source->instanceId;

                break;
            }
        }

        return $sources;
    }

    /**
     * 383.3.e / 420.4.b (task-219) — la remise que cet item a DÉCLARÉE a servi : son usage du tour est noté au
     * registre (`TurnLedger` `#les-capacites-utilisees`) à la FINALISATION, jamais à la déclaration ni à l'offre —
     * une pose reprise (358.5) ne dépense rien. Appelée par le seul chemin qui paie, qui épuise ensuite les sources
     * que la remise fait payer d'elles-mêmes (`CostModifier` `#une-remise-qui-se-paie`) : elles sont RENDUES, chacune
     * avec la taille de l'acte d'épuisement dont elle est le dernier cri (elle-même et ce qu'elle a fait désigner,
     * `Exhaust` `#un-acte`, task-232).
     *
     * @return list<array{0: CardInstance, 1: int}>
     */
    public function recordDeclaredDiscount(Boardgame $game, ChainItem $item): array
    {
        if (!in_array(AdditionalCost::Discount, AdditionalCost::declaredOn($item), true)) {
            return [];
        }

        $exhausted = [];

        foreach ($item->provenances as $provenance) {
            $source = $provenance->sourceInstanceId === null ? null : $game->findCard($provenance->sourceInstanceId);

            if ($source === null) {
                continue;
            }

            foreach ($this->printed->costModifiers($source) as $modifier) {
                if ($modifier->offered && $modifier->oncePerTurn && $modifier->abilityIndex !== null) {
                    $game->turnLedger()->recordAbilityUse($source->instanceId, $modifier->abilityIndex);
                }

                if ($modifier->offered && $modifier->exhaustsItsSource && !in_array($source, array_column($exhausted, 0), true)) {
                    // 144.3.c / 370.1.a.2 (task-232) — la source s'épuise AVEC les objets désignés : un acte, compté sur elle.
                    $exhausted[] = [$source, 1 + $modifier->paidByExhausting];
                }
            }
        }

        return $exhausted;
    }

    /**
     * 144.3.c / 370.1.a.2 (task-232) — la remise que cet item a DÉCLARÉE épuise-t-elle sa source avec les objets qu'elle
     * fait désigner ? Lu sans rien noter (`PlayCard` `#lacte-du-cout`).
     */
    public function declaredDiscountExhaustsItsSource(Boardgame $game, ChainItem $item): bool
    {
        foreach ($item->provenances as $provenance) {
            $source = $provenance->sourceInstanceId === null ? null : $game->findCard($provenance->sourceInstanceId);

            foreach ($source === null ? [] : $this->printed->costModifiers($source) as $modifier) {
                if ($modifier->offered && $modifier->exhaustsItsSource && $modifier->paidByExhausting > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * 415.4 / 403.3 (task-219) — ce que la déclaration de cette remise fait payer est-il payable : la source prête
     * quand elle s'épuise, et assez d'unités amies prêtes à désigner (`CostModifier` `#une-remise-qui-se-paie`).
     */
    private function discountPayable(Boardgame $game, CardInstance $source, CostModifier $modifier): bool
    {
        if ($modifier->exhaustsItsSource && $source->isExhausted()) {
            return false;
        }

        if ($modifier->paidByExhausting === 0) {
            return true;
        }

        $controller = $this->controllerOf($game, $source);
        $ready = array_filter(
            $this->boardObjects($game),
            fn (CardInstance $object): bool => $object->controllerIndex() === $controller && !$object->isExhausted()
                && $object->instanceId !== $source->instanceId && in_array('unit', $this->printed->cardTypesOf($object), true),
        );

        return count($ready) >= $modifier->paidByExhausting;
    }

    /** `#la-remise-declaree` — la remise offerte de cette source est-elle celle que l'offre chiffre ou que l'item a déclarée ? */
    private function declaresDiscountFrom(CardInstance $source, ?ChainItem $item, ?string $discountFrom): bool
    {
        if ($discountFrom !== null) {
            return $discountFrom === $source->instanceId;
        }

        if ($item === null || !in_array(AdditionalCost::Discount, AdditionalCost::declaredOn($item), true)) {
            return false;
        }

        foreach ($item->provenances as $provenance) {
            if ($provenance->sourceInstanceId === $source->instanceId) {
                return true;
            }
        }

        return false;
    }

    /** 383.3.e (task-219) — « *Once each turn* » : l'usage de cette remise est-il déjà noté ce tour-ci ? */
    private function discountUsed(Boardgame $game, CardInstance $source, CostModifier $modifier): bool
    {
        return $modifier->oncePerTurn && $modifier->abilityIndex !== null
            && $game->turnLedger()->abilityUsed($source->instanceId, $modifier->abilityIndex);
    }

    /**
     * <a id="consommer-une-fenetre"></a>
     * **391 — la fenêtre a servi, et son quantificateur dit « une fois »** : elle quitte le plateau.
     *
     * Appelée par le seul chemin qui PAIE réellement ({@see PlayCard}`::complete()`), jamais par
     * l'offre : « *the **next** spell you play this turn* » se dépense en jouant une carte, pas en
     * en regardant le prix. La séparer de `totalFor()` est ce qui garde ce site sans effet de bord —
     * trois lecteurs demandent le même nombre, un seul le paie.
     */
    public function consumeDelayedDiscounts(
        Boardgame $game,
        int $seatIndex,
        ?CardInstance $played,
        ?ZoneId $playedFrom = null,
    ): void {
        if ($played === null) {
            return;
        }

        // `#un-repeat-accorde` — « *the next spell you play* » : jouer la carte admise consomme
        // l'entrée, que la répétition ait été déclarée ou non.
        foreach ($this->repeatGrants($game, $seatIndex, $played) as $entry) {
            if ($entry->quantifier === DelayedQuantifier::First) {
                $game->removeDelayedAbility($entry->id);
            }
        }

        // `#un-accelerate-accorde` — « *the next unit you play* » : jouer l'unité admise consomme l'entrée, que
        // l'accélération ait été déclarée ou non.
        foreach ($this->accelerateGrants($game, $seatIndex, $played) as $entry) {
            if ($entry->quantifier === DelayedQuantifier::First) {
                $game->removeDelayedAbility($entry->id);
            }
        }

        // `DelayedInstruction` `#une-permission-a-la-prochaine` (task-218) — « *the next unit you play* » : jouer l'unité
        // admise consomme le droit de Location, qu'elle soit allée là où il l'ouvrait ou non.
        foreach (NextPlayedCard::windows(
            $game,
            $this->delayed,
            $seatIndex,
            $this->printed->cardTypesOf($played),
            static fn (DelayedInstruction $instruction): bool => $instruction->grantsPermission !== null,
        ) as [$entry]) {
            if ($entry->quantifier === DelayedQuantifier::First) {
                $game->removeDelayedAbility($entry->id);
            }
        }

        // `#jouer-sans-lenergie` — la permission du tour a servi à la carte jouée depuis la main.
        if ($playedFrom === ZoneId::Hand) {
            foreach ($this->energyWaivers($game, $seatIndex, $played) as $entry) {
                if ($entry->quantifier === DelayedQuantifier::First) {
                    $game->removeDelayedAbility($entry->id);
                }
            }
        }

        foreach ($this->delayedDiscounts($game, $seatIndex, $played) as [$entry, $modifier]) {
            if ($entry->quantifier === DelayedQuantifier::First) {
                $game->removeDelayedAbility($entry->id);
            }
        }
    }

    /**
     * Ce modificateur touche-t-il la carte jouée, et combien de fois ?
     *
     * @return array{0: CostModifier, 1: int}|null
     */
    private function reaches(
        Boardgame $game,
        CostModifier $modifier,
        CardInstance $source,
        CardInstance $played,
        int $seatIndex,
        ?ZoneId $playedFrom = null,
        ?ChainItem $item = null,
        bool $empower = false,
    ): ?array {
        if ($modifier->isNeutral()) {
            return null;
        }

        // <a id="le-lieu-sans-controleur"></a>
        // 190.6.b / 190.6.d (task-201) — le carton d'un lieu NON contrôlé est balayé (« *During showdowns
        // here, cards with [Reaction] cost [A] more* » vaut pour TOUT joueur, `Mystic Vortex`), mais « *you* »
        // n'y désigne personne : une remise qui nomme un camp, un premier du tour ou une activation (toutes
        // relatives à « *you* ») est ignorée.
        if ($this->isUncontrolledBattlefield($game, $source) && !$modifier->forEachPlayer
            && ($modifier->appliesTo?->controller !== null || $modifier->firstEachTurn || $modifier->onActivationCost
                || $modifier->countedBy !== null || $modifier->countedEvent !== null)
        ) {
            return null;
        }

        // 827.1.c.3 (task-201) — « *[Empower] costs* » : la capacité payée est-elle l'`[Empower]` ?
        if ($modifier->onlyOnEmpower && !$empower) {
            return null;
        }

        // `CostModifier` `#un-mot-clef-porte` (task-201) — la carte jouée porte-t-elle le mot-clef ?
        if ($modifier->carriesKeyword !== null && !$this->carries($played, $modifier->carriesKeyword, $playedFrom)) {
            return null;
        }

        // `CostModifier` `#selon-ses-cibles` (task-201) — l'item a-t-il choisi ce que la remise décrit ?
        if ($modifier->choosesOneOf !== null && !$this->choseOneOf($game, $modifier->choosesOneOf, $source, $item, $seatIndex)) {
            return null;
        }

        // `CostModifier` `#la-cible-dun-rang` (task-205) — la cible que ce rang a désignée répond-elle ?
        if ($modifier->designatedAtStep !== null && !$this->designatedAsWritten($game, $modifier->designatedAtStep, $item)) {
            return null;
        }

        // 355.6 / 356.4.d (task-168) — « *that choose me* » : la carte jouée a désigné la SOURCE à
        // l'étape 2 (`CostModifier` `#qui-me-choisit`). Sans item, rien n'est encore choisi.
        if ($modifier->onlyIfItChoosesTheSource
            && ($item === null || !in_array($source->instanceId, $item->chosenTargets(), true))
        ) {
            return null;
        }

        // 420.1.a — « *I cost [2] less to play from anywhere other than your hand* » : la zone d'où
        // la carte PART, que seul ce site connaît ({@see PlayOriginRequirement} `#pas-un-boardpredicate`).
        // Une origine inconnue (un coût d'`[Equip]`, 821.1.c.2) ne satisfait rien, donc elle
        // applique MOINS que la carte plutôt que de supposer.
        if ($modifier->origin !== null && !$modifier->origin->admits($playedFrom)) {
            return null;
        }

        // 190.2 / 190.6.a — le contrôleur de la SOURCE, celui d'un carton de Battlefield se lisant
        // sur le lieu (`#le-carton-dun-lieu`).
        $controller = $this->controllerOf($game, $source);

        // 131.4 — la condition de la passive se relit ICI, sur sa source, à chaque calcul ; celle d'une remise qui
        // nomme chaque joueur se relit sur le siège qui PAIE (`CostModifier` `#pour-chaque-joueur`).
        if ($modifier->condition !== null
            && !$modifier->condition->isSatisfiedBy(
                $game,
                $modifier->forEachPlayer ? $seatIndex : $controller,
                $source->instanceId,
                EventFacts::none(),
            )) {
            return null;
        }

        if ($modifier->appliesTo !== null && !$this->admits($modifier->appliesTo, $controller, $played, $seatIndex)) {
            return null;
        }

        // 190.6 / 359.3.f.1 (task-201) — « *your units HERE* » (`Risen Altar`) : la Location de la source.
        if ($modifier->appliesTo?->atSourceLocation === true && !$this->atLocationOf($game, $played, $source, $item)) {
            return null;
        }

        // 185.1 — « *non-token* » (`CostModifier::$excludesTokens`, task-171).
        if ($modifier->excludesTokens && $played->isToken) {
            return null;
        }

        // <a id="le-premier-ici"></a>
        // 190.6.c / 420.4.b (task-215) — « *the first unit or gear THEY play HERE on their turn* » : un jeu antérieur
        // de CE siège, ce tour, à la Location de la source, notée par le fait (`EventFact::At`).
        if ($modifier->firstEachTurn && $modifier->forEachPlayer) {
            return $this->playedHereBefore($game, $seatIndex, $source, $played) ? null : [$modifier, 1];
        }

        // 420.4.b — « *the first … played each turn* » (`CostModifier` `#le-premier-du-tour`).
        if ($modifier->firstEachTurn && ($modifier->onActivationCost
            ? $this->anotherAdmittedActivated($game, $modifier, $controller)
            : $this->anotherAdmittedFinalized($game, $modifier, $controller, $played))
        ) {
            return null;
        }

        // <a id="la-plus-haute-might"></a>
        // 359.3.f.4 / 356.4.a — « *reduced by the highest Might among units you control* » (`Sky
        // Splitter`, task-140) : le montant se lit ICI, à chaque calcul, sur la population que la
        // carte décrit relativement à sa source (740.1.a). **La 480 ne s'y applique pas** — un coût
        // se calcule à l'annonce (356), hors du point fixe de la 478, donc la Might COURANTE s'y
        // lit comme la 106 la lit sur une cible ({@see DerivedAmount} `#la-plus-haute`). Une
        // population vide rend zéro, et une remise nulle ne s'applique pas.
        if ($modifier->derivedEnergy !== null) {
            $amount = $this->highestOf($game, $modifier->derivedEnergy, $source, $controller);

            if ($amount === 0) {
                return null;
            }

            $modifier = $modifier->resolvedTo($amount);
        }

        $times = match (true) {
            // `CostModifier` `#un-compte-devenements` — les faits du tour du contrôleur de la source.
            $modifier->countedEvent !== null => $game->turnLedger()->countFor($modifier->countedEvent, $controller),
            $modifier->countedBy === null => 1,
            // `CostModifierShape` `#compter-le-trash` — 108.2.d, le Trash du contrôleur de la source.
            $modifier->countedBy->zone === TargetZone::Trash => $this->countedInTrash($game, $modifier->countedBy, $controller, $source),
            // 356.4.b / 133.8.a (task-186) — `CostModifier` `#la-couverture-des-tags` : les tags de la
            // liste que la population porte à elle toute, chacun une fois.
            $modifier->coveredTags !== [] => $this->tagsCovered(
                $modifier->coveredTags,
                $this->affected->matching($game, $controller, $modifier->countedBy, $source->instanceId),
            ),
            // 355.10.d — le MÊME évaluateur que les candidates d'un ciblage : « *pour chaque unité
            // amie à un battlefield* » est la même description, comptée au lieu d'être offerte.
            default => count($this->affected->matching($game, $controller, $modifier->countedBy, $source->instanceId)),
        };

        return $times === 0 ? null : [$modifier, $times];
    }

    /**
     * **356.4 / 108.2.d — « *for each card in your trash* »** (`Rhasa the Sunderer`) : les cartes du
     * Trash du contrôleur de la source que la classification admet, relues à chaque calcul (358.2).
     */
    /**
     * `CostModifier` `#la-couverture-des-tags` — combien des `$tags` les `$members` portent à eux tous.
     *
     * @param list<string>       $tags
     * @param list<CardInstance> $members
     */
    private function tagsCovered(array $tags, array $members): int
    {
        $carried = [];

        foreach ($members as $member) {
            $carried = [...$carried, ...$this->printed->tagsOf($member)];
        }

        return count(array_unique(array_intersect($tags, $carried)));
    }

    private function countedInTrash(Boardgame $game, TargetRequirement $counted, int $controller, CardInstance $source): int
    {
        $count = 0;
        // 132.1 (task-194) — « *for each card with my name in your trash* » (`TargetRequirement`
        // `#du-nom-de-la-source`) : le nom de la carte dont on calcule le coût.
        $name = $counted->sharesNameWithSource ? $this->printed->nameOf($source) : null;

        if ($counted->sharesNameWithSource && $name === null) {
            return 0;
        }

        foreach ($game->player($controller)->trash->cards() as $card) {
            // 354 / 356 (task-202) — la carte dont on calcule le coût a quitté sa zone pour la Chain AVANT que
            // le Total Cost ne soit déterminé : jouée depuis le Trash (`Endless Riches`), elle n'y compte pas, et
            // l'offre (qui la lit encore au Trash) doit dire le même prix que le paiement.
            if ($card->instanceId === $source->instanceId) {
                continue;
            }

            if ($name !== null && $this->printed->nameOf($card) !== $name) {
                continue;
            }

            if ($counted->admitsTypes($this->printed->cardTypesOf($card))) {
                ++$count;
            }
        }

        return $count;
    }

    /**
     * `#la-plus-haute-might` — la plus haute Might COURANTE (142.4.b) des membres de la population.
     */
    private function highestOf(Boardgame $game, DerivedAmount $derived, CardInstance $source, int $controller): int
    {
        if ($derived->population === null) {
            throw new \LogicException('Rule 356.4.a: the highest stat reads a population.');
        }

        $highest = 0;

        foreach ($this->affected->matching($game, $controller, $derived->population, $source->instanceId) as $member) {
            $might = $this->might->of($game, $member);

            if ($might !== null && $might > $highest) {
                $highest = $might;
            }
        }

        return $highest;
    }

    /**
     * 740.1.a — la carte jouée correspond-elle à ce que ce modificateur décrit ?
     *
     * Le `controller` est lu **relativement à la source**, jamais au siège qui paie : c'est ce qui
     * fait qu'une même passive remise ses amis et taxe les autres selon qui la contrôle.
     */
    private function admits(
        TargetRequirement $requirement,
        int $sourceController,
        CardInstance $played,
        int $seatIndex,
    ): bool {
        $types = $this->printed->cardTypesOf($played);

        $matchesType = false;
        foreach ($types as $type) {
            if ($requirement->admitsType($type)) {
                $matchesType = true;

                break;
            }
        }

        // 150.2 — `CostModifierShape` `#le-tag` : « *Your Dragons' …* » lit les tags IMPRIMÉS de la
        // carte jouée, par le prédicat que le ciblage emploie déjà.
        if (!$matchesType || !$requirement->admitsTags($this->printed->tagsOf($played))) {
            return false;
        }

        return match ($requirement->controller) {
            TargetController::Friendly => $seatIndex === $sourceController,
            TargetController::Enemy => $seatIndex !== $sourceController,
            null => true,
        };
    }

    /**
     * <a id="le-premier-du-tour"></a>
     * **420.4.b — une AUTRE carte que cette remise admet a-t-elle déjà été jouée ce tour ?**
     * (`CostModifier` `#le-premier-du-tour`, task-171)
     *
     * ```
     * 420.4.b. Non-triggered abilities that check cards being played do so by means of referencing
     *          whether said cards have been Finalized.
     * ```
     *
     * Le registre du tour porte chaque finalisation ({@see \App\Plugin\Riftbound\Game\Trigger\GameEvent::CardFinalized}),
     * et la carte finalisée est redécrite par le **même** prédicat que la carte qu'on chiffre — la
     * stance du rang filtré de la task-150. La carte chiffrée ne se compte pas elle-même (un item
     * Pending relu après sa finalisation). Une carte finalisée introuvable n'existe plus que comme
     * jeton cessé (185.1) : elle ne compte pas, ce qui est exactement « *non-token* ».
     */
    private function anotherAdmittedFinalized(
        Boardgame $game,
        CostModifier $modifier,
        int $controller,
        CardInstance $played,
    ): bool {
        foreach ($game->turnLedger()->entries() as $entry) {
            if ($entry->event !== GameEvent::CardFinalized || $entry->seatIndex !== $controller
                || $entry->sourceInstanceId === null || $entry->sourceInstanceId === $played->instanceId
            ) {
                continue;
            }

            $card = $game->findCard($entry->sourceInstanceId);

            if ($card === null || ($modifier->excludesTokens && $card->isToken)) {
                continue;
            }

            if ($modifier->appliesTo === null || $this->admits($modifier->appliesTo, $controller, $card, $controller)) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="porter-un-mot-clef"></a>
     * **`CostModifier` `#un-mot-clef-porte` (task-201) — la carte jouée porte-t-elle ce mot-clef ?**
     *
     * ```
     * 811.6.   A card that is Hidden gains Reaction the turn after it is hidden while facedown or played from
     *          facedown …
     * 819.1.b. Cards with Quick-Draw have Reaction inherently.
     * 822.1.b. … "I have [Reaction] as long as I'm being played to a battlefield where you control Units."
     * ```
     *
     * `[Reaction]` se lit imprimé, ou donné par la règle : jouée depuis une Facedown Zone (811.6),
     * `[Quick-Draw]` (819.1.b) ou `[Ambush]` (822.1.b). L'`[Ambush]` est compté sans lire la destination :
     * le seul lecteur (`Mystic Vortex`) est borné à un Showdown, où une unité sans `[Action]` ne se joue
     * QUE par l'`[Ambush]` (308.1.a) — nommé, task-201 écart. `[Flow]` se lit imprimé.
     */
    private function carries(CardInstance $played, PrintedOnlyKeyword|AlternateCostKeyword $keyword, ?ZoneId $playedFrom): bool
    {
        if ($this->printed->hasKeyword($played, $keyword)) {
            return true;
        }

        return $keyword === PrintedOnlyKeyword::Reaction
            && ($playedFrom === ZoneId::FacedownZone
                || $this->printed->hasKeyword($played, TriggeredKeyword::QuickDraw)
                || $this->printed->hasKeyword($played, PlayKeyword::Ambush));
    }

    /**
     * `CostModifier` `#selon-ses-cibles` (task-201) — une des cibles que l'item a choisies (355.5) est-elle
     * de ces types, amie du joueur qui JOUE la carte (« *friendly to it* », 359.3.f.4) et, quand la remise
     * le dit, au lieu de la source ? Sans item rien n'est choisi.
     */
    private function choseOneOf(
        Boardgame $game,
        TargetRequirement $requirement,
        CardInstance $source,
        ?ChainItem $item,
        int $seatIndex,
    ): bool {
        foreach ($item === null ? [] : $item->chosenTargets() as $instanceId) {
            $chosen = $game->findCard($instanceId);

            if ($chosen === null || $chosen->controllerIndex() !== $seatIndex
                || !$requirement->admitsTypes($this->printed->cardTypesOf($chosen))
                || ($requirement->atSourceLocation && !$this->atLocationOf($game, $chosen, $source))
            ) {
                continue;
            }

            return true;
        }

        return false;
    }

    /**
     * 356.4.b / 355.5 (task-205) — la PREMIÈRE désignation du rang que la remise nomme, relue sur l'item
     * ({@see StepDesignation}) : ses types et ses tags imprimés (133.8, une carte du Trash garde les siens).
     * Sans item, ou sans désignation à ce rang, rien n'a été choisi.
     */
    private function designatedAsWritten(Boardgame $game, StepDesignation $designation, ?ChainItem $item): bool
    {
        $instanceId = $item?->firstDesignationByRank()[$designation->step] ?? null;
        $chosen = $instanceId === null ? null : $game->findCard($instanceId);

        return $chosen !== null
            && ($designation->requirement->cardTypeIds === []
                || $designation->requirement->admitsTypes($this->printed->cardTypesOf($chosen)))
            && $designation->requirement->admitsTags($this->printed->tagsOf($chosen));
    }

    /** 359.3.f.1 — l'objet est-il à la Location de la source (le lieu lui-même pour un carton de Battlefield) ? */
    private function atLocationOf(Boardgame $game, CardInstance $object, CardInstance $source, ?ChainItem $item = null): bool
    {
        $here = $game->locationOfDesignated($source->instanceId);
        $where = $game->locationOf($object->instanceId);

        // 355.2 (task-215) — la carte EN COURS de jeu n'a pas encore de Location : elle va à celle que l'étape 2 a
        // choisie, notée sur son item. Sans item (l'offre chiffre avant le choix), elle n'est nulle part — la remise
        // ne s'applique qu'au paiement, le prix vrai (la stance de `#selon-ses-cibles`).
        if ($where === null && $item !== null && $item->sourceInstanceId() === $object->instanceId) {
            $where = is_string($item->choice('location')) ? $item->choice('location') : null;
        }

        return $here !== null && $where === $here;
    }

    /**
     * `#le-premier-ici` — ce siège a-t-il déjà joué une carte, ce tour, à la Location de cette source ? Le fait
     * `card_played` note la Location où la carte a été jouée (`PlayCard` `#la-ou-le-permanent-est-joue`).
     */
    private function playedHereBefore(Boardgame $game, int $seatIndex, CardInstance $source, CardInstance $played): bool
    {
        $here = $game->locationOfDesignated($source->instanceId);

        foreach ($game->turnLedger()->entries() as $entry) {
            if ($entry->event === GameEvent::CardPlayed && $entry->seatIndex === $seatIndex
                && $entry->sourceInstanceId !== $played->instanceId && $entry->facts->at() === $here
            ) {
                return true;
            }
        }

        return false;
    }

    /** 190.6.b — ce carton est-il celui d'un Battlefield que personne ne contrôle ? */
    private function isUncontrolledBattlefield(Boardgame $game, CardInstance $source): bool
    {
        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->card->instanceId === $source->instanceId) {
                return $battlefield->controllerIndex() === null;
            }
        }

        return false;
    }

    /**
     * `#le-premier-du-tour`, sur une ACTIVATION (206.1, task-201) — une capacité d'une source que cette
     * remise admet a-t-elle déjà été activée par ce siège ce tour ? Le registre porte `ability_activated`
     * (377.2.a), crié à la RÉSOLUTION : une activation encore sur la Chain ne compte pas (task-201 écart).
     */
    private function anotherAdmittedActivated(Boardgame $game, CostModifier $modifier, int $controller): bool
    {
        foreach ($game->turnLedger()->entries() as $entry) {
            if ($entry->event !== GameEvent::AbilityActivated || $entry->seatIndex !== $controller
                || $entry->sourceInstanceId === null
            ) {
                continue;
            }

            $card = $game->findCard($entry->sourceInstanceId);

            if ($card !== null && ($modifier->appliesTo === null || $this->admits($modifier->appliesTo, $controller, $card, $controller))) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="le-carton-dun-lieu"></a>
     * **190.2 / 190.6.a — le contrôleur d'un objet du Board**, celui d'un carton de Battlefield se
     * lisant sur le LIEU (task-171) : l'instance du carton garde le siège de son propriétaire, or
     * « *you* » dans ses capacités est le contrôleur du lieu (190.6.d). Même lecture que
     * `PermissionGrants::controllerOf()`.
     */
    private function controllerOf(Boardgame $game, CardInstance $source): int
    {
        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->card->instanceId === $source->instanceId) {
                return $battlefield->controllerIndex() ?? $source->controllerIndex();
            }
        }

        return $source->controllerIndex();
    }

    /**
     * Les objets des DEUX Boards, sans filtre de siège (`#deux-sources`).
     *
     * Les trois zones de la 107 qu'une passive peut occuper — la Base (107.1.c), la Legend Zone
     * (107.4) et les garnisons (141.1.a.1) —, exactement celles que `LayersResolver` balaie ; la
     * Champion Zone en est dehors pour la même raison (108.3 la met hors du Board).
     *
     * **Et le carton d'un Battlefield CONTRÔLÉ** (199.1, task-171, `#le-carton-dun-lieu`) : « *While
     * you control this battlefield, …* » (`Marai Spire`, `Ornn's Forge`). Un lieu sans contrôleur
     * n'est pas balayé — « *you* » n'y désigne personne et l'instruction est ignorée (190.6.d) ;
     * aucune remise du corpus n'est écrite sans « *you* » sur un Battlefield.
     *
     * @return list<CardInstance>
     */
    private function boardObjects(Boardgame $game, bool $withUncontrolled = false): array
    {
        $objects = [];

        foreach ($game->players() as $player) {
            foreach ([...$player->base->cards(), ...$player->legendZone->cards()] as $object) {
                $objects[] = $object;
            }
        }

        foreach ($game->battlefields() as $battlefield) {
            foreach ($battlefield->units->cards() as $unit) {
                $objects[] = $unit;
            }

            if ($battlefield->controllerIndex() !== null || $withUncontrolled) {
                $objects[] = $battlefield->card;
            }
        }

        return $objects;
    }
}
