<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\ActivationDiscard;
use App\Plugin\Riftbound\Game\Play\ActivationExhaust;
use App\Plugin\Riftbound\Game\Play\ActivationKill;
use App\Plugin\Riftbound\Game\Play\ActivationReturn;
use App\Plugin\Riftbound\Game\Play\ActivationSpendBuff;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\CardAdditionalCost;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostModifier;
use App\Plugin\Riftbound\Game\Play\OfferedAdditionalCost;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Play\TargetZone;

/**
 * **La FORME d'un coût additionnel de la 356.2, nommée** — ce que le refus dit à la place du mot
 * `additional_cost`, qui comptait **54 cartes** sans jamais dire quel travail les rouvrirait.
 *
 * ```
 * 356.2.     Apply additional costs in any order.
 * 356.2.a.1. Some Additional Costs specified by Passive Abilities on the card being played or
 *            another card are Mandatory, and must be paid to complete playing the card. They use
 *            the phrase "as an additional cost" and don't include the word "may."
 * 356.2.b.1. Some Optional Costs … are Non-Mandatory, and must be paid only if the player made the
 *            choice to pay them in step 2.
 * 356.4.a.   Discounts may be applied by the card being played or by any other card or effect.
 * 356.7.     Costs may be Energy costs, Power costs, or non-standard costs.
 * 820.1.     Repeat is an Optional Additional Cost keyword.
 * ```
 *
 * <a id="pourquoi-une-classe"></a>
 * ## Pourquoi ce n'est pas une méthode de plus sur le compilateur
 *
 * Le nœud de la 356.2 est lu à **deux** endroits de `RiftboundEffectCompiler` — une capacité de
 * sorte `additional_cost` (les 47 du corpus) et le champ `additionalCost` d'un `spell_effect` (les
 * 8 autres) —, et les deux jetaient le **même littéral** sans se connaître. Deux sites qui doivent
 * rendre le même mot à la lettre près sont exactement ce que `#jamais-deux-listes` refuse ailleurs :
 * le namer est donc UN, pur, et les deux sites l'appellent.
 *
 * <a id="ce-quon-nomme"></a>
 * ## Ce qu'on nomme est le COÛT, puis sa conséquence — jamais l'inverse
 *
 * Un coût additionnel a deux moitiés, et les deux peuvent bloquer : ce qu'il faut **payer**
 * (356.2), et ce que payer **déclenche** (356.4.f.1, « *If you do, …* »). Le détail les porte dans
 * l'ordre du Process of Play — `{obligation}:{coût}[:{conséquence}]` — parce que c'est l'ordre dans
 * lequel un moteur doit savoir les faire : on ne peut pas exécuter la conséquence d'un coût qu'on
 * ne sait pas déclarer.
 *
 * <a id="deux-formes-avant-tout"></a>
 * ## Deux formes passent AVANT, parce qu'elles ne parlent pas de la même chose
 *
 * - **un coût qu'un AUTRE objet impose** (356.2.a.1 « *or another card* », 356.4.a) — `Dragon Roost`
 *   (ven-157-166) dit « *Any player may pay … as an additional cost to play a **Dragon*** » : ce
 *   n'est pas le coût de cette carte, c'est une passive (363) qui taxe **les autres**. Son artefact
 *   le porte en deux champs (`payer`, `appliesTo`) qu'aucun autre nœud n'écrit ; il se lit par
 *   `offeredOf()` depuis la task-206 (`#le-cout-dun-autre`), et garde le refus `applies_to_other` sinon ;
 * - **`[Repeat]`** (820) — le seul de la famille dont la conséquence ne soit pas une instruction
 *   mais une **répétition** de tout ce que la carte fait (820.1.d.1), avec sa propre salve de choix
 *   (820.2.a). Le nommer par son mot-clef est ce qui garde sa ligne lisible : le travail est la
 *   répétition, jamais le coût, qui n'est qu'un montant de plus.
 *
 * <a id="repeat-se-lit"></a>
 * ## `[Repeat]` SE LIT depuis la task-82, et `nameOf()` rend donc `null`
 *
 * La stance de {@see FlowShape} `#pourquoi-une-classe` : un namer rend `null` quand la forme est
 * **lisible**, et le motif quand elle ne l'est pas. Ce qui a changé n'est pas la répétition — le
 * compilateur la déroule par concaténation, `RiftboundEffectCompiler` `#repeat-paye` — mais le
 * **montant**, qui traverse désormais `AdditionalCost::appliedTo()` en argument.
 *
 * **Une forme reste refusée par son nom, une autre se lit par le chemin des coûts de carte** :
 *
 * | Forme | Corpus | Le nom rendu | Ce qu'il faudrait |
 * |---|---|---|---|
 * | plusieurs instances (820.3) | 1 (`Curtain Call`, unl-182-219) | `:repeat:instances` | une offre en **combinaisons** et non en formes (`RiftboundPlayableCard` `#au-plus-un`) |
 * | un coût NON standard (357.2) | 1 (`Square Up`, unl-017-219 — `discard`) | **lue** (task-191) | déclarée par la clef `additional` (`#repeat-par-le-cout-de-carte`) ; `:repeat:{coût}` pour un coût que ce chemin ne lit pas |
 *
 * Les **18 autres** demandent une ressource que la 163 compte, donc un `CardCost` — le seul
 * vocabulaire de coût que `Game/` sache additionner.
 */
final class AdditionalCostShape
{
    /** Le préfixe que `riftbound:effects:coverage` groupe — le `kind` du nœud, comme partout. */
    private const PREFIX = 'additional_cost';

    /**
     * **Le motif de refus de CE nœud**, dans le vocabulaire d'`EffectCompilationRefusal`, ou `null`
     * quand la forme est **lisible** (`#repeat-se-lit`).
     *
     * @param array<string, mixed> $node le nœud `additional_cost` de l'artefact
     * @param AdditionalCostReaders|null $readers les lecteurs du compilateur
     *                                            ({@see AdditionalCostReaders} `#pourquoi-emprunter`)
     */
    public static function nameOf(array $node, ?AdditionalCostReaders $readers = null): ?string
    {
        return self::read($node, $readers)[1];
    }

    /**
     * <a id="le-cout-ecrit-par-la-carte"></a>
     * **356.2 — le coût que CETTE carte écrit**, ou `null` quand ce moteur ne sait pas le lire.
     *
     * Le jumeau de `repeatCostOf()` pour la forme sans mot-clef, et il rend **plus** qu'un
     * `CardCost` : un coût de carte porte les mêmes composantes qu'un coût d'activation (357.2) et
     * une **conséquence** ({@see CardAdditionalCost} `#deux-moities`).
     *
     * **`nameOf()` et lui descendent du MÊME lecteur** (`#un-seul-lecteur`) : une forme que le
     * compilateur refuse n'est chiffrée nulle part, sans quoi l'offre porterait une forme que la
     * carte ne compile pas.
     *
     * @param array<string, mixed> $node le nœud `additional_cost` de l'artefact
     */
    public static function costOf(array $node, ?AdditionalCostReaders $readers = null): ?CardAdditionalCost
    {
        return self::read($node, $readers)[0];
    }

    /**
     * <a id="un-seul-lecteur"></a>
     * **Le lecteur UNIQUE** — il rend le coût compilé, ou le motif qui dit pourquoi il ne le rend
     * pas. Jamais les deux, jamais aucun des deux.
     *
     * @param array<string, mixed> $node
     *
     * @return array{0: CardAdditionalCost|null, 1: string|null}
     */
    private static function read(array $node, ?AdditionalCostReaders $readers): array
    {
        // 356.2.b.1 « *or another card* » (task-206) — un coût qu'un objet impose aux AUTRES n'est jamais le coût
        // de cette carte : lisible, il n'a rien à rendre ici, et l'offre le lit par `offeredOf()`.
        if (($node['appliesTo'] ?? null) !== null || ($node['payer'] ?? null) !== null) {
            // 356.4.f (task-219) — ou la REMISE qu'il déclenche sur la carte taxée (`#une-remise-qui-se-paie`).
            return [null, self::offeredOf($node) === null && self::offeredDiscountOf($node, 0) === null
                ? self::PREFIX . ':applies_to_other'
                : null];
        }

        $refusal = self::refusalOf($node, $readers);

        if ($refusal !== null) {
            return [null, $refusal];
        }

        // 820 — un `[Repeat]` lisible n'est PAS un coût de carte au sens de ce type : sa conséquence
        // est une RÉPÉTITION que le compilateur déroule (`RiftboundEffectCompiler` `#repeat-paye`),
        // et son montant traverse `AdditionalCost::appliedTo()`. Il est lisible et n'a rien à
        // rendre ici.
        if (($node['keywordId'] ?? null) !== null && !self::isRepeatPaidByTheCardPath($node)) {
            return [null, null];
        }

        return [self::compile($node, $readers), null];
    }

    /**
     * <a id="repeat-par-le-cout-de-carte"></a>
     * **820.1.c.1 / 357.2 — un `[Repeat]` UNIQUE dont le coût n'est pas une ressource** (task-191,
     * `Square Up` : « *[Repeat] — Discard 1* »).
     *
     * ```
     * 820.1.c.1. The Cost is an Additional Cost to be paid during the steps of playing the spell or
     *            ability.
     * 356.2.b.1. … and discards a card to pay that additional cost in rule 357.2.
     * ```
     *
     * `AdditionalCost::Repeat` additionne un MONTANT (`#le-montant-repeat`) ; une défausse pose une
     * QUESTION au paiement, ce que seul le chemin des coûts de carte sait faire ({@see CardAdditionalCost},
     * la clef `additional`). Ce `[Repeat]`-là se déclare donc par cette clef, et sa conséquence — la
     * répétition de la 820.1.d — est lue par le compilateur sur l'artefact (`RiftboundEffectCompiler`
     * `#repeat-paye`) : la déclaration de la 356.2.b.1 est la même, seul le nom du geste change.
     *
     * @param array<string, mixed> $node
     */
    public static function isRepeatPaidByTheCardPath(array $node): bool
    {
        return ($node['keywordId'] ?? null) === AdditionalCost::Repeat->value
            && count(self::choicesOf($node)) === 1
            && self::repeatCostOf($node) === null;
    }

    /**
     * <a id="le-cout-dun-autre"></a>
     * **356.2.b.1 « *or another card* » / 355.2.b — le coût OPTIONNEL qu'une passive offre à d'AUTRES cartes**
     * (task-206, `Dragon Roost` : « *Any player may pay [A][A] as an additional cost to play a Dragon. If they do,
     * they play it to this battlefield.* »), ou `null` quand ce moteur ne sait pas le lire.
     *
     * Une forme et une seule se lit, pour X tag et X montant : un payeur « *any player* » (190.6.a), une
     * population filtrée par ses tags et ses types et rien d'autre, un coût en ressources de la 163, et une
     * conséquence qui est le JEU de la carte taxée vers CE lieu (355.2.b,
     * {@see OfferedAdditionalCost} `#la-location-imposee`) — ou aucune. Tout autre champ garde le refus
     * `applies_to_other` par son nom.
     *
     * @param array<string, mixed> $node
     */
    public static function offeredOf(array $node): ?OfferedAdditionalCost
    {
        $target = $node['appliesTo'] ?? null;
        $filter = is_array($target) && is_array($target['filter'] ?? null) ? $target['filter'] : null;

        if (($node['payer']['role'] ?? null) !== 'any_player' || ($node['optional'] ?? null) !== true
            || ($node['keywordId'] ?? null) !== null || $filter === null
            || ($target['zone'] ?? null) !== null || ($target['reference'] ?? null) !== null
        ) {
            return null;
        }

        foreach ($filter as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'tags'], true) && $value !== null && $value !== []) {
                return null;
            }
        }

        $costs = self::componentsOf($node, null);
        $toItsBattlefield = self::playsToTheSourceBattlefield($node['consequence'] ?? null, $target['bindingId'] ?? null);

        if ($costs === null || $costs->xp !== 0 || $costs->discard !== null || $costs->kill !== null
            || $costs->spendBuff !== null || $costs->exhaust !== null || $costs->returned !== null
            || ($node['consequence'] !== null && !$toItsBattlefield)
        ) {
            return null;
        }

        return new OfferedAdditionalCost(
            $costs->resources,
            array_values(array_map(strval(...), is_array($filter['tags'] ?? null) ? $filter['tags'] : [])),
            array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [])),
            $toItsBattlefield,
        );
    }

    /**
     * <a id="une-remise-qui-se-paie"></a>
     * **204.2 / 356.2.b.1 / 356.4.f — « *As an additional cost to play a spell, you may exhaust me and three
     * friendly units to reduce the cost of that spell by [2]* »** (`Starry-Eyed Songstress`, task-219) : un coût
     * additionnel OPTIONNEL qu'une passive offre aux AUTRES cartes de son contrôleur (aucun payeur écrit : « *you* »),
     * et dont la conséquence est une remise de la carte taxée. Il se lit comme une remise OFFERTE
     * ({@see CostModifierShape} `#une-remise-qui-se-paie`) : le joueur la déclare à l'étape 2
     * (`AdditionalCost::Discount`, provenance la source), et la déclarer fait payer ce coût. `null` hors de cette
     * forme : une population décrite par ses seuls types, une remise en Energy, et un coût qui ÉPUISE — la source
     * (« *me* »), et/ou N objets amis prêts désignés.
     *
     * @param array<string, mixed> $node
     */
    public static function offeredDiscountOf(array $node, int $abilityIndex): ?CostModifier
    {
        $target = $node['appliesTo'] ?? null;
        $filter = is_array($target) && is_array($target['filter'] ?? null) ? $target['filter'] : null;
        $consequence = $node['consequence'] ?? null;
        $paid = self::exhaustsOf($node);

        if (($node['payer'] ?? null) !== null || ($node['optional'] ?? null) !== true || ($node['keywordId'] ?? null) !== null
            || $filter === null || ($target['zone'] ?? null) !== null || ($target['reference'] ?? null) !== null
            || !is_array($consequence) || ($consequence['kind'] ?? null) !== 'cost_modifier' || $paid === null
        ) {
            return null;
        }

        foreach ($filter as $field => $value) {
            if ($field !== 'cardTypeIds' && $value !== null && $value !== []) {
                return null;
            }
        }

        try {
            return CostModifierShape::offeredDiscountOf($consequence, ['cardTypeIds' => $filter['cardTypeIds'] ?? []], $abilityIndex, $paid[1], $paid[0]);
        } catch (EffectNotCompilable) {
            return null;
        }
    }

    /**
     * `#une-remise-qui-se-paie` — ce que la déclaration fait DÉSIGNER : les N objets amis prêts à épuiser (357.2,
     * l'arrêt de l'`ActivationExhaust`), ou `null` quand elle ne désigne rien. La source, elle, ne se désigne pas.
     *
     * @param array<string, mixed> $node
     */
    public static function offeredDiscountCostsOf(array $node, AdditionalCostReaders $readers): ?ActivationCosts
    {
        foreach (self::partsOf($node) as $part) {
            $amount = $part['target']['quantity']['amount'] ?? null;

            if (($part['kind'] ?? null) !== 'exhaust' || !is_int($amount)) {
                continue;
            }

            // 415.4 — la population d'UN objet ; le nombre est celui des questions de l'arrêt.
            $part['target']['determiner'] = 'a';
            $part['target']['quantity'] = null;
            $requirement = ($readers->designation)($part, 'exhaust');

            return $requirement === null
                ? null
                : new ActivationCosts(new CardCost(0, 0), exhaust: new ActivationExhaust($requirement, $amount));
        }

        return null;
    }

    /**
     * `#une-remise-qui-se-paie` — `[la source s'épuise ?, combien d'objets désignés]`, ou `null` quand le coût
     * demande autre chose qu'épuiser.
     *
     * @param array<string, mixed> $node
     *
     * @return array{0: bool, 1: int}|null
     */
    private static function exhaustsOf(array $node): ?array
    {
        [$source, $designated] = [false, 0];

        foreach (self::partsOf($node) as $part) {
            $target = is_array($part['target'] ?? null) ? $part['target'] : [];

            if (($part['kind'] ?? null) !== 'exhaust') {
                return null;
            }

            if (($target['reference']['role'] ?? null) === 'self' && ($target['determiner'] ?? null) === 'self' && !$source) {
                $source = true;
            } elseif (($target['determiner'] ?? null) === 'exactly' && is_int($target['quantity']['amount'] ?? null)
                && $target['quantity']['amount'] > 0 && $designated === 0
                && ($target['filter']['controller'] ?? null) === 'friendly'
            ) {
                $designated = $target['quantity']['amount'];
            } else {
                return null;
            }
        }

        return $source || $designated > 0 ? [$source, $designated] : null;
    }

    /**
     * 355.2.b — « *they play it to THIS battlefield* » : la conséquence est-elle le jeu de la carte taxée (la
     * liaison de `appliesTo`) vers le lieu qui porte la passive, et rien d'autre ?
     */
    private static function playsToTheSourceBattlefield(mixed $consequence, mixed $binding): bool
    {
        if (!is_array($consequence) || !is_string($binding)) {
            return false;
        }

        $location = is_array($consequence['toZone']['location'] ?? null) ? $consequence['toZone']['location'] : [];

        return ($consequence['kind'] ?? null) === 'action'
            && ($consequence['effectId'] ?? null) === 'play'
            && ($consequence['target']['reference']['role'] ?? null) === 'target_binding'
            && ($consequence['target']['reference']['targetBindingId'] ?? null) === $binding
            && ($consequence['toZone']['zoneId'] ?? null) === 'battlefield'
            && ($location['reference']['role'] ?? null) === 'self'
            && ($consequence['_unparsedContext'] ?? []) === [];
    }

    /**
     * Le motif de refus, ou `null` quand la forme est lisible.
     *
     * @param array<string, mixed> $node
     */
    private static function refusalOf(array $node, ?AdditionalCostReaders $readers): ?string
    {
        if (($node['keywordId'] ?? null) === AdditionalCost::Repeat->value) {
            // 820.1.c.2 / 820.3 — « *each Cost may be paid or not paid individually* ». Lisibles depuis la
            // task-206 quand chaque instance est une ressource de la 163 (`#les-instances`) : l'offre les
            // énumère en COMBINAISONS (`RiftboundPlayableCards` `#les-combinaisons-de-repeat`).
            if (count(self::choicesOf($node)) > 1) {
                return self::repeatInstancesOf($node) === null ? self::PREFIX.':repeat:instances' : null;
            }

            // 356.7 — une seule instance, et il reste à savoir si son coût est une RESSOURCE. Le
            // verdict est celui de `repeatCostOf()` et jamais une seconde lecture du nœud : le
            // refus et le montant doivent nommer la même forme (`#jamais-deux-listes`).
            // 820.1.c.1 / 357.2 (task-191, `Square Up`) — un coût NON standard (« *[Repeat] — Discard 1* »)
            // ne se chiffre pas en ressources : il passe par le chemin des coûts de carte
            // (`#repeat-par-le-cout-de-carte`), et n'est refusé que si ce chemin ne sait pas le lire.
            if (self::repeatCostOf($node) !== null) {
                return null;
            }

            return self::compile($node, $readers) === null ? self::PREFIX.':repeat:'.self::costNameOf($node) : null;
        }

        $obligation = ($node['optional'] ?? true) === false ? 'mandatory' : 'optional';
        $consequence = self::consequenceOf($node);
        $name = self::PREFIX.':'.$obligation.':'.self::costNameOf($node)
            .($consequence === null ? '' : ':'.$consequence);

        // 356.7 / 357.2 puis 356.4.f — ce qu'il faut PAYER, et ce que payer déclenche. Une forme
        // dont les DEUX moitiés se lisent n'est plus refusée ; tout le reste garde le nom qu'il
        // portait, au caractère près, pour que la couverture reste comparable ligne à ligne.
        return self::compile($node, $readers) === null ? $name : null;
    }

    /**
     * <a id="compile"></a>
     * **356.2 — le coût de carte compilé**, ou `null` quand l'une de ses deux moitiés est illisible.
     *
     * @param array<string, mixed> $node
     */
    private static function compile(array $node, ?AdditionalCostReaders $readers): ?CardAdditionalCost
    {
        // 204.2 (task-220) — « *pay ANY AMOUNT of Power* » : un montant que l'étape 2 choisit
        // ({@see CardAdditionalCost} `#un-montant-choisi`).
        if (self::isAChosenAmountOfPower($node)) {
            return new CardAdditionalCost(false, new ActivationCosts(new CardCost(0, 0)), chosenAmount: true);
        }

        $costs = self::componentsOf($node, $readers);

        if ($costs === null) {
            return null;
        }

        $consequence = $node['consequence'] ?? null;

        // 356.2.a.1 / 356.2.b.1 — « *don't include the word "may"* » : un obligatoire ne se déclare
        // pas, et c'est ce booléen que l'offre lit pour savoir s'il y a une seconde forme.
        $optional = ($node['optional'] ?? true) !== false;

        if ($consequence === null) {
            return new CardAdditionalCost($optional, $costs);
        }

        if (is_array($consequence) && array_is_list($consequence)) {
            // 356.4.b / 206 (task-185) — `Atakhan` (unl-170-219) écrit DEUX remises liées au même coût,
            // une par COMPOSANTE (356.4.c : chacune s'applique à la sienne, donc aucune ne plafonne
            // l'autre) : « *[1] less for each Energy it costs and [Order] less for each Power it costs* ».
            return self::withKilledCostReduction($optional, $costs, $consequence, $node);
        }

        if (!is_array($consequence) || !is_string($consequence['kind'] ?? null)) {
            return null;
        }

        return match ($consequence['kind']) {
            // 356.4.f — « *Discounts can reduce additional costs, including to 0* », lue ici dans
            // l'autre sens : payer le coût additionnel REMISE la carte.
            'cost_modifier' => self::withReduction($optional, $costs, $consequence),
            // 356.1.b — « *set the appropriate Base Cost(s) of the card to zero* ».
            'waive_own_cost' => ($consequence['resource'] ?? null) === 'all'
                ? new CardAdditionalCost($optional, $costs, waivesBaseCost: true)
                : null,
            // 356.4.f.1 / 359.2.b (task-156) — « *If you do, draw 1* » : une INSTRUCTION, compilée
            // par le lecteur du compilateur ({@see CardAdditionalCost} `#la-consequence-dun-permanent`).
            // 369.3 / 805.6 (task-183) — « *If you do, I enter ready* » : la grammaire l'écrit `ready`
            // de soi, et c'est un remplacement de l'entrée, jamais un redressement après coup
            // ({@see CardAdditionalCost} `#entrer-pret`).
            'action' => match (true) {
                self::readiesItself($consequence) => $optional ? new CardAdditionalCost($optional, $costs, entersReady: true) : null,
                // 355.2.b / 822.3.a (task-185) — « *You may play me to its battlefield* » ({@see
                // CardAdditionalCost} `#vers-le-lieu-du-tue`).
                self::playsItselfWhereTheKilledWas($consequence, $node, $costs) => new CardAdditionalCost(
                    $optional,
                    $costs,
                    permitsTheKilledLocation: true,
                ),
                default => self::withConsequence($optional, $costs, $consequence, $readers),
            },
            default => null,
        };
    }

    /**
     * 204.2 (task-220) — l'obligatoire dont la seule part est « *any amount of Power* », sans domaine et sans
     * conséquence : le seul que le corpus écrive (`Chronobreak`). Un optionnel, un domaine ou une conséquence gardent
     * leur refus.
     *
     * @param array<string, mixed> $node
     */
    private static function isAChosenAmountOfPower(array $node): bool
    {
        $parts = self::partsOf($node);

        return ($node['optional'] ?? true) === false && ($node['consequence'] ?? null) === null
            && ($node['keywordId'] ?? null) === null && count($parts) === 1
            && ($parts[0]['kind'] ?? null) === 'resource' && ($parts[0]['resource'] ?? null) === 'power'
            && ($parts[0]['amount'] ?? null) === ['kind' => 'chosen_amount'] && ($parts[0]['domain'] ?? null) === null;
    }

    /**
     * **356.4.f — la remise que payer déclenche**, ou `null` quand elle ne se lit pas.
     *
     * Cinq champs de la grammaire sont refusés parce qu'ils décrivent une remise que ce site ne
     * sait pas chiffrer : une portée qui n'est pas la carte elle-même (356.4.a, « *any other card* »),
     * un compte (`countedBy`, « *for each* » — `Kraken Hunter`, `Ledros`), un plancher (356.4.e), un
     * choix de montant, et une liaison à l'objet désigné par le coût (359.3.e.14, `Atakhan`).
     *
     * @param array<string, mixed> $consequence
     */
    private static function withReduction(bool $optional, ActivationCosts $costs, array $consequence): ?CardAdditionalCost
    {
        $perKill = self::countsTheKilled($costs, $consequence['countedBy'] ?? null);
        $perSpentBuff = self::countsTheSpent($costs, $consequence['countedBy'] ?? null);

        if (($consequence['appliesTo'] ?? null) !== 'own_play_cost'
            || ($consequence['appliesToFilter'] ?? null) !== null
            || (($consequence['countedBy'] ?? null) !== null && !$perKill && !$perSpentBuff)
            || ($consequence['minimumCost'] ?? null) !== null
            || ($consequence['linkedCostBinding'] ?? null) !== null
            || ($consequence['reductionIsChoice'] ?? null) === true
            || ($consequence['direction'] ?? 'decrease') !== 'decrease'
        ) {
            return null;
        }

        $reduction = self::resourceOf($consequence['reductionPerMatch'] ?? null);

        return $reduction === null
            ? null
            : new CardAdditionalCost(
                $optional,
                $costs,
                reduction: $reduction,
                reducesPerKill: $perKill,
                reducesPerSpentBuff: $perSpentBuff,
            );
    }

    /**
     * <a id="le-cout-de-lobjet-tue"></a>
     * **356.4.b / 206 — la remise lue sur le coût IMPRIMÉ de l'objet que le coût a tué** (task-185,
     * `Atakhan` : « *I cost [1] less for each Energy it costs and [Order] less for each Power it
     * costs* »), ou `null` quand la liste n'est pas cette forme.
     *
     * Chaque entrée est un `cost_modifier` de la carte elle-même, lié à la liaison du Kill
     * (`linkedCostBinding`, 359.3.e.14), d'un montant constant sur UNE composante — l'Energy sans
     * domaine, ou le Power d'un domaine. Les deux se rangent dans un seul `CardCost` par composante
     * ({@see CardAdditionalCost} `#le-cout-de-lobjet-tue`) ; deux entrées sur la même composante, un
     * compte, un plancher ou un Kill « *any number* » rendent `null`.
     *
     * @param list<mixed>          $consequence
     * @param array<string, mixed> $node
     */
    private static function withKilledCostReduction(bool $optional, ActivationCosts $costs, array $consequence, array $node): ?CardAdditionalCost
    {
        $binding = null;

        foreach (self::partsOf($node) as $part) {
            if (($part['kind'] ?? null) === 'kill') {
                $binding = $part['target']['bindingId'] ?? null;
            }
        }

        if ($costs->kill === null || $costs->kill->anyNumber || !is_string($binding)) {
            return null;
        }

        $energy = 0;
        $power = 0;
        $domains = [];

        foreach ($consequence as $entry) {
            $per = is_array($entry) ? ($entry['reductionPerMatch'] ?? null) : null;

            if (!is_array($entry) || !is_array($per) || ($entry['kind'] ?? null) !== 'cost_modifier'
                || ($entry['linkedCostBinding'] ?? null) !== $binding
                || ($entry['appliesTo'] ?? null) !== 'own_play_cost'
                || ($entry['direction'] ?? 'decrease') !== 'decrease'
                || ($entry['reductionIsChoice'] ?? null) === true
                || ($entry['countedBy'] ?? null) !== null || ($entry['minimumCost'] ?? null) !== null
                || ($entry['appliesToFilter'] ?? null) !== null
                || !is_int($per['amount'] ?? null) || $per['amount'] < 1
            ) {
                return null;
            }

            $domain = $per['domain'] ?? null;

            if (($per['resource'] ?? null) === 'energy' && $domain === null && $energy === 0) {
                $energy = $per['amount'];
            } elseif (($per['resource'] ?? null) === 'power' && is_string($domain) && $power === 0) {
                $power = $per['amount'];
                $domains = [$domain];
            } else {
                return null;
            }
        }

        return new CardAdditionalCost(
            $optional,
            $costs,
            reduction: new CardCost($energy, $power, $domains),
            reducesByKilledCost: true,
        );
    }

    /**
     * <a id="pour-chaque-tue"></a>
     * **356.4.f — « *for each killed THIS WAY* »** (task-156, `Commander Ledros`) : le compte de la
     * remise renvoie à la liaison du Kill « *any number* » que ce même coût fait désigner — la
     * grammaire l'écrit `count(reference: target_binding → cost_binding_N)`. Toute autre forme de
     * compte reste refusée : la lire comme « désignés » réinterpréterait l'artefact.
     *
     * @param ActivationCosts $costs
     */
    private static function countsTheKilled(ActivationCosts $costs, mixed $countedBy): bool
    {
        return $costs->kill?->anyNumber === true && self::countsTheDesignated($countedBy);
    }

    /**
     * <a id="pour-chaque-buff-depense"></a>
     * **356.4.f / 702.2.b — « *for each buff you spend* »** (task-160, `Kraken Hunter`) : le jumeau
     * de `#pour-chaque-tue`, et la grammaire l'écrit de la même façon depuis la task-160 — un
     * compte de la liaison du coût (`PlayCostAbilityParser`). Un buff dépensé est un compteur retiré
     * d'une unité (702.2.b, 702.3), donc compter les buffs est compter les unités désignées.
     */
    private static function countsTheSpent(ActivationCosts $costs, mixed $countedBy): bool
    {
        return $costs->spendBuff?->anyNumber === true && self::countsTheDesignated($countedBy);
    }

    /** 359.3.e.14 — le compte renvoie-t-il à la liaison que le coût fait désigner ? */
    private static function countsTheDesignated(mixed $countedBy): bool
    {
        if (!is_array($countedBy) || ($countedBy['kind'] ?? null) !== 'count') {
            return false;
        }

        $reference = is_array($countedBy['of'] ?? null) ? ($countedBy['of']['reference'] ?? null) : null;

        return is_array($reference) && ($reference['role'] ?? null) === 'target_binding'
            && is_string($reference['targetBindingId'] ?? null);
    }

    /**
     * <a id="les-composantes"></a>
     * **356.7 / 357.2 — ce qu'il faut payer**, ou `null` quand une composante n'est pas lisible.
     *
     * Les composantes sont celles d'{@see ActivationCosts} et rien d'autre
     * ({@see CardAdditionalCost} `#pourquoi-activationcosts`) : la 356.7 et la 404.1.a décrivent le
     * même vocabulaire, à un moment près.
     *
     * @param array<string, mixed> $node
     */
    private static function componentsOf(array $node, ?AdditionalCostReaders $readers): ?ActivationCosts
    {
        $energy = 0;
        $power = 0;
        $anyPower = 0;
        $xp = 0;
        $domains = [];
        $discard = null;
        $spendBuff = null;
        $kill = null;
        $exhaust = null;
        $returned = null;
        $parts = self::partsOf($node);

        if ($parts === []) {
            return null;
        }

        foreach ($parts as $part) {
            $amount = is_int($part['amount'] ?? null) ? $part['amount'] : null;
            $domain = is_string($part['domain'] ?? null) ? $part['domain'] : null;
            $resource = is_string($part['resource'] ?? null) ? $part['resource'] : null;

            // 423 / 357.2 — la SEULE composante non standard que ce site sache lire, et la seule
            // qu'il puisse lire **statiquement** : « *you may discard 1 as an additional cost* »
            // n'écrit aucune clause, donc la population est la main entière et se décrit sans le
            // lecteur de cibles du compilateur (`#la-defausse-se-lit-ici`).
            if (($part['kind'] ?? null) === 'discard') {
                if ($discard !== null) {
                    return null;
                }

                $discard = self::discardOf($part);

                if ($discard === null) {
                    return null;
                }

                continue;
            }

            // 702.2.b — `#le-buff-se-lit-ici` : la seconde composante non standard, et la première
            // qui DÉSIGNE un objet du Board.
            if (($part['kind'] ?? null) === 'spend_buff') {
                if ($spendBuff !== null) {
                    return null;
                }

                $spendBuff = self::spendBuffOf($part);

                if ($spendBuff === null) {
                    return null;
                }

                continue;
            }

            // 429.1.a / 415.4 (task-156) — `#tuer-ou-epuiser` : les deux composantes qui désignent un
            // objet du Board par un FILTRE, lu par le lecteur de cibles du compilateur.
            // 124 / 356.2.a.1 (task-165) — le renvoi en main, la troisième composante qui désigne par
            // un FILTRE (`Legion Quartermaster`).
            if (in_array($part['kind'] ?? null, ['kill', 'exhaust', 'return'], true)) {
                $designated = self::designationOf($part, $readers);
                $slot = match (true) {
                    $designated instanceof ActivationKill => $kill,
                    $designated instanceof ActivationReturn => $returned,
                    default => $exhaust,
                };

                if ($designated === null || $slot !== null) {
                    return null;
                }

                if ($designated instanceof ActivationKill) {
                    $kill = $designated;
                } elseif ($designated instanceof ActivationReturn) {
                    $returned = $designated;
                } else {
                    $exhaust = $designated;
                }

                continue;
            }

            if (($part['kind'] ?? null) !== 'resource' || $amount === null || $amount < 0) {
                return null;
            }

            // 163.1 — l'Energy est générique et ne porte aucun domaine.
            if ($resource === 'energy' && $domain === null) {
                $energy += $amount;

                continue;
            }

            // 730.2 — l'XP se dépense et ne passe PAS par le Rune Pool : la 163 ne le compte pas,
            // donc il voyage dans son propre champ ({@see ActivationCosts} `#lxp-nest-pas-un-cout-de-soi`).
            if ($resource === 'xp' && $domain === null) {
                $xp += $amount;

                continue;
            }

            if ($resource !== 'power') {
                return null;
            }

            // 135.2.e.5 — un Power SANS domaine est un `[A]`, que `CardCost` porte à part.
            if ($domain === null) {
                $anyPower += $amount;

                continue;
            }

            $power += $amount;

            if (!in_array($domain, $domains, true)) {
                $domains[] = $domain;
            }
        }

        // 355.13 — un Kill « *any number* » est la SEULE part de son coût : l'arrêt qui le demande
        // s'ouvre sur un nombre de candidates, et une seconde composante n'aurait plus de rang.
        if (($kill?->anyNumber === true || $spendBuff?->anyNumber === true) && count($parts) > 1) {
            return null;
        }

        return new ActivationCosts(
            new CardCost($energy, $power, $domains, $anyPower),
            xp: $xp,
            discard: $discard,
            kill: $kill,
            spendBuff: $spendBuff,
            exhaust: $exhaust,
            returned: $returned,
        );
    }

    /**
     * <a id="tuer-ou-epuiser"></a>
     * **429.1.a / 415.4 — « *kill a friendly unit* », « *exhaust a friendly unit* » en coût
     * additionnel** (task-156, `Cruel Patron`, `Meditation`), ou `null` quand la forme ne se lit pas.
     *
     * La population est un FILTRE, donc elle se lit par le lecteur de cibles du compilateur
     * ({@see AdditionalCostReaders} `#pourquoi-emprunter`) ; sans lui, la forme reste refusée par son
     * nom. La 355.10.c dit qu'un coût ne CIBLE pas (« *As an additional cost to play me, kill a
     * friendly unit* doesn't target anything* »), donc ni la 809 ni un « *can't be chosen* » ne
     * s'appliquent à cette désignation.
     *
     * @param array<string, mixed> $part
     */
    private static function designationOf(array $part, ?AdditionalCostReaders $readers): ActivationKill|ActivationExhaust|ActivationReturn|null
    {
        $verb = $part['kind'] ?? null;
        $requirement = $readers === null || !is_string($verb) ? null : ($readers->designation)($part, $verb);

        if ($requirement === null) {
            return null;
        }

        // 355.13 (task-156) — « *kill ANY NUMBER of friendly units* » (`Commander Ledros`) : le lecteur
        // a lu la population, le déterminant dit combien ({@see ActivationKill} `#any-number`).
        $anyNumber = is_array($part['target'] ?? null) && ($part['target']['determiner'] ?? null) === 'any';

        if ($anyNumber && $verb !== 'kill') {
            return null;
        }

        return match ($verb) {
            'kill' => new ActivationKill($requirement, $anyNumber),
            'return' => new ActivationReturn($requirement),
            default => new ActivationExhaust($requirement),
        };
    }

    /**
     * 355.2.b (task-185) — « *You may play me to ITS battlefield* » : la conséquence est-elle le jeu de
     * la carte elle-même vers la Location de l'objet que le Kill de ce coût désigne (359.3.e.14) ?
     *
     * @param array<string, mixed> $consequence
     * @param array<string, mixed> $node
     */
    private static function playsItselfWhereTheKilledWas(array $consequence, array $node, ActivationCosts $costs): bool
    {
        $binding = null;

        foreach (self::partsOf($node) as $part) {
            if (($part['kind'] ?? null) === 'kill') {
                $binding = $part['target']['bindingId'] ?? null;
            }
        }

        $location = is_array($consequence['toZone']['location'] ?? null) ? $consequence['toZone']['location'] : [];

        return $costs->kill !== null && !$costs->kill->anyNumber && is_string($binding)
            && ($consequence['effectId'] ?? null) === 'play'
            && ($consequence['target']['reference']['role'] ?? null) === 'self'
            && ($consequence['toZone']['zoneId'] ?? null) === 'battlefield'
            && ($location['reference']['role'] ?? null) === 'target_binding'
            && ($location['reference']['targetBindingId'] ?? null) === $binding
            && ($consequence['_unparsedContext'] ?? []) === [];
    }

    /**
     * 369.3 — « *I enter ready* » : la conséquence redresse-t-elle la carte qui la porte, et rien
     * d'autre ?
     *
     * @param array<string, mixed> $consequence
     */
    private static function readiesItself(array $consequence): bool
    {
        $target = is_array($consequence['target'] ?? null) ? $consequence['target'] : [];

        return ($consequence['effectId'] ?? null) === 'ready'
            && ($consequence['amount'] ?? null) === null
            && ($target['determiner'] ?? null) === 'self'
            && ($target['reference']['role'] ?? null) === 'self';
    }

    /**
     * **356.4.f.1 — « *If you do, draw 1* »**, la conséquence compilée, ou `null` quand elle ne se lit
     * pas. Un OBLIGATOIRE n'a pas de « *if you do* » à garder (356.2.a.1) : zéro occupant, refusé.
     *
     * @param array<string, mixed> $consequence
     */
    private static function withConsequence(
        bool $optional,
        ActivationCosts $costs,
        array $consequence,
        ?AdditionalCostReaders $readers,
    ): ?CardAdditionalCost {
        $compiled = $readers === null || !$optional ? null : ($readers->instruction)($consequence);

        return $compiled === null ? null : new CardAdditionalCost($optional, $costs, consequence: $compiled);
    }

    /**
     * <a id="le-buff-se-lit-ici"></a>
     * **356.2.b / 702.2.b — « *you may spend a buff as an additional cost* »** (`Wallop`, `Call to
     * Glory`, task-151 ⚖️ n°5), ou `null` quand la forme n'est pas celle-là.
     *
     * La clause n'écrit **rien** que la 702.2.b ne dise déjà — un `determiner: a`, un filtre vide :
     * la population est celle de la règle, une unité que ce siège contrôle et qui porte un buff
     * (« *A player can only spend buffs on units they control* »). Elle se décrit donc ici, sans le
     * lecteur de cibles du compilateur, la stance de `#la-defausse-se-lit-ici`. Un filtre écrit, un
     * autre déterminant — « *any number* » (`Kraken Hunter`, 355.13) — ou une quantité sont refusés :
     * le premier demanderait ce lecteur, le second un nombre de questions que le joueur choisit.
     *
     * @param array<string, mixed> $part
     */
    private static function spendBuffOf(array $part): ?ActivationSpendBuff
    {
        $target = $part['target'] ?? null;

        // 355.13 (task-160) — « *spend ANY NUMBER of buffs* » (`Kraken Hunter`) : `any` est le
        // déterminant de la forme sans borne ({@see ActivationSpendBuff} `#any-number`).
        $anyNumber = is_array($target) && ($target['determiner'] ?? null) === 'any';

        if (!is_array($target) || (!$anyNumber && ($target['determiner'] ?? null) !== 'a') || ($target['quantity'] ?? null) !== null
            || ($target['zone'] ?? null) !== null || ($target['reference'] ?? null) !== null
        ) {
            return null;
        }

        foreach (is_array($target['filter'] ?? null) ? $target['filter'] : [] as $value) {
            if ($value !== null && $value !== []) {
                return null;
            }
        }

        return new ActivationSpendBuff(
            new TargetRequirement(['unit'], TargetController::Friendly, state: TargetState::Buffed),
            $anyNumber,
        );
    }

    /**
     * <a id="la-defausse-se-lit-ici"></a>
     * **423 / 357.2 — « *you may discard 1 as an additional cost* »**, ou `null` quand la forme
     * n'est pas celle-là.
     *
     * Elle se lit **ici** et non chez le compilateur, à la différence de son jumeau de la 404.1.a
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler} —
     * `activationDiscardCost()`), et c'est une propriété MESURÉE du corpus : les cinq nœuds
     * `discard` de la 356.2 n'écrivent **aucune clause**, donc la population est la main entière
     * (108.7) et se décrit sans le lecteur de cibles. Un nœud qui en écrirait une est refusé par
     * son nom — le construire ici demanderait ce lecteur, qui vit sur le compilateur.
     *
     * **Le montant doit être une CONSTANTE** : un montant que le plateau dérive ferait une offre
     * dont le nombre de questions changerait entre l'annonce et le paiement.
     *
     * @param array<string, mixed> $part
     */
    private static function discardOf(array $part): ?ActivationDiscard
    {
        if (is_array($part['target'] ?? null)) {
            return null;
        }

        $amount = $part['amount'] ?? null;

        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null)
            || $amount['amount'] < 1
        ) {
            return null;
        }

        // 423.1 — « *from **their** hand* », et `zoneOwner` rend la contrainte légale là où aucun
        // type n'est nommé : c'est la forme exacte du « *Discard 1* » nu d'une capacité activée.
        return new ActivationDiscard(
            $amount['amount'],
            new TargetRequirement([], zone: TargetZone::Hand, zoneOwner: TargetController::Friendly),
        );
    }

    /**
     * 163.1 / 163.2 — une part de ressources lue en `CardCost`, ou `null` si elle n'en est pas une.
     */
    private static function resourceOf(mixed $part): ?CardCost
    {
        if (!is_array($part) || ($part['kind'] ?? null) !== 'resource') {
            return null;
        }

        $amount = is_int($part['amount'] ?? null) ? $part['amount'] : null;
        $domain = is_string($part['domain'] ?? null) ? $part['domain'] : null;
        $resource = is_string($part['resource'] ?? null) ? $part['resource'] : null;

        if ($amount === null || $amount < 0) {
            return null;
        }

        if ($resource === 'energy' && $domain === null) {
            return new CardCost($amount, 0, []);
        }

        if ($resource === 'power' && $domain !== null) {
            return new CardCost(0, $amount, [$domain]);
        }

        return null;
    }

    /**
     * <a id="le-montant-repeat"></a>
     * **820.1.c — le montant qu'un `[Repeat]` écrit sur SA carte**, ou `null` quand ce moteur ne
     * sait pas le chiffrer.
     *
     * ```
     * 820.1.c.   Repeat has a Cost.
     * 820.1.c.3. Each Repeat Cost can be paid only a single time.
     * 356.7.     Costs may be Energy costs, Power costs, or non-standard costs.
     * ```
     *
     * **Le seul vocabulaire rendu est un `CardCost`**, c'est-à-dire les deux ressources que la 163
     * compte : un coût non standard (357.2) rend `null`, et `nameOf()` en fait un refus nommé. Le
     * domaine voyage avec le Power — un `[Repeat] [Chaos]` sur une carte d'un AUTRE domaine rendra
     * un total à deux domaines, que `CardCost::isRepresentable()` refuse déjà
     * ({@see AdditionalCost} `#deux-domaines-ne-sont-pas-payables`).
     *
     * **Une instance et une seule** : la 820.3 laisse une carte en porter plusieurs, et l'offre ne
     * sait pas encore énumérer des combinaisons — `nameOf()` la refuse avant d'arriver ici.
     *
     * @param array<string, mixed> $node le nœud `additional_cost` de l'artefact
     */
    public static function repeatCostOf(array $node): ?CardCost
    {
        $instances = count(self::choicesOf($node)) === 1 ? self::repeatInstancesOf($node) : null;

        return $instances === null ? null : $instances[0];
    }

    /**
     * <a id="les-instances"></a>
     * **820.1.c.2 / 820.3 — le montant de CHAQUE instance de `[Repeat]` que la carte imprime**, dans l'ordre
     * imprimé, ou `null` quand l'une n'est pas une ressource de la 163 (task-206, `Curtain Call` : « *[Repeat] [1] /
     * [A] / [1][A]* »).
     *
     * ```
     * 820.1.c.2. If a spell or ability has more than one instance of Repeat, each Cost may be paid or not paid
     *            individually.
     * 820.3.     Multiple instances of Repeat can be paid for separately.
     * ```
     *
     * **Un `[A]` se lit** (135.2.e.5) : `PaymentSolver` sait le payer depuis la task-104 (`#any-power`), et le
     * refus qui le tenait dehors disait l'inverse.
     *
     * @param array<string, mixed> $node
     *
     * @return non-empty-list<CardCost>|null
     */
    public static function repeatInstancesOf(array $node): ?array
    {
        $choices = self::choicesOf($node);

        if (($node['keywordId'] ?? null) !== AdditionalCost::Repeat->value || $choices === []) {
            return null;
        }

        $instances = [];

        foreach ($choices as $choice) {
            $cost = self::instanceCostOf(is_array($choice) && array_is_list($choice) ? $choice : [$choice]);

            if ($cost === null) {
                return null;
            }

            $instances[] = $cost;
        }

        return $instances;
    }

    /**
     * `#les-instances` — une instance lue en `CardCost`, ou `null` quand une part n'est pas une ressource.
     *
     * @param list<mixed> $parts
     */
    private static function instanceCostOf(array $parts): ?CardCost
    {
        $energy = 0;
        $power = 0;
        $anyPower = 0;
        $domains = [];

        foreach ($parts as $part) {
            if (!is_array($part)) {
                return null;
            }

            $amount = is_int($part['amount'] ?? null) ? $part['amount'] : null;
            $domain = is_string($part['domain'] ?? null) ? $part['domain'] : null;

            if (($part['kind'] ?? null) !== 'resource' || $amount === null || $amount < 0) {
                return null;
            }

            // 163.1 — l'Energy est générique et ne porte aucun domaine ; un artefact qui lui en
            // donnerait un dirait une ressource que `CardCost` ne sait pas représenter.
            if (($part['resource'] ?? null) === 'energy' && $domain === null) {
                $energy += $amount;

                continue;
            }

            if (($part['resource'] ?? null) !== 'power') {
                return null;
            }

            // 135.2.e.5 (task-206) — un Power SANS domaine est un `[A]`, que `PaymentSolver` paie (`#les-instances`).
            if ($domain === null) {
                $anyPower += $amount;

                continue;
            }

            $power += $amount;

            if (!in_array($domain, $domains, true)) {
                $domains[] = $domain;
            }
        }

        return new CardCost($energy, $power, $domains, $anyPower);
    }

    /**
     * **356.7 — ce qu'il faut payer**, en un mot du vocabulaire de l'artefact.
     *
     * Une `resource` que la 163 ne compte pas (l'XP de la 728) porte son propre nom : ce n'est pas
     * « une ressource de plus à additionner » mais une ressource que `CardCost` **n'a pas**, et le
     * refus le dit — la stance d'`activated_cost:xp` (task-29).
     *
     * Une conjonction (`[[1 Energy, 1 Power Fury]]`, trois nœuds du corpus) rend un seul mot : ses
     * deux parts sont des ressources, donc c'est le même travail.
     *
     * @param array<string, mixed> $node
     */
    private static function costNameOf(array $node): string
    {
        $kinds = [];

        foreach (self::partsOf($node) as $part) {
            $kind = is_string($part['kind'] ?? null) ? $part['kind'] : 'shape';
            $resource = is_string($part['resource'] ?? null) ? $part['resource'] : null;

            // 163.1 / 163.2 — l'Energy et le Power sont les deux que `CardCost` porte ; tout autre
            // nom est une ressource que ce moteur ne compte pas du tout.
            if ($kind === 'resource' && $resource !== null && $resource !== 'energy' && $resource !== 'power') {
                $kind = $resource;
            }

            $kinds[$kind] = true;
        }

        if ($kinds === []) {
            return 'shape';
        }

        $names = array_keys($kinds);
        sort($names);

        return implode('+', $names);
    }

    /**
     * **356.4.f.1 — « *If you do, …* »**, la conséquence de la décision, ou `null` quand la carte
     * n'en écrit pas.
     *
     * <a id="une-liste"></a>
     * **Elle peut en porter PLUSIEURS**, et une seule carte du corpus le fait : `Atakhan`
     * (unl-170-219) réduit son Energy **et** son Power « *for each … it costs* », donc deux
     * `cost_modifier` liés au même coût. Les nommer par leur ensemble plutôt que par la longueur de
     * la liste est ce qui garde la ligne lisible — deux remises restent le travail « remise ».
     *
     * @param array<string, mixed> $node
     */
    private static function consequenceOf(array $node): ?string
    {
        $consequence = $node['consequence'] ?? null;

        if (!is_array($consequence) || $consequence === []) {
            return null;
        }

        if (is_string($consequence['kind'] ?? null)) {
            return $consequence['kind'];
        }

        $kinds = [];

        foreach ($consequence as $entry) {
            $kinds[is_array($entry) && is_string($entry['kind'] ?? null) ? $entry['kind'] : 'shape'] = true;
        }

        $names = array_keys($kinds);
        sort($names);

        return implode('+', $names);
    }

    /**
     * Les entrées de `costChoices`, telles quelles — une par instance de coût.
     *
     * @param array<string, mixed> $node
     *
     * @return list<mixed>
     */
    private static function choicesOf(array $node): array
    {
        $choices = $node['costChoices'] ?? null;

        return is_array($choices) ? array_values($choices) : [];
    }

    /**
     * Les PARTS d'un coût, une conjonction aplatie.
     *
     * @param array<string, mixed> $node
     *
     * @return list<array<string, mixed>>
     */
    private static function partsOf(array $node): array
    {
        $parts = [];

        foreach (self::choicesOf($node) as $choice) {
            foreach (is_array($choice) && array_is_list($choice) ? $choice : [$choice] as $part) {
                if (is_array($part)) {
                    $parts[] = $part;
                }
            }
        }

        return $parts;
    }
}
