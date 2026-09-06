<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\CardCost;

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
 *   le porte en deux champs (`payer`, `appliesTo`) qu'aucun autre nœud n'écrit, et le refus le dit
 *   plutôt que de le compter avec les coûts de soi ;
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
 * **Deux formes restent refusées, chacune par son nom et chacune mesurée** :
 *
 * | Forme | Corpus | Le nom rendu | Ce qu'il faudrait |
 * |---|---|---|---|
 * | plusieurs instances (820.3) | 1 (`Curtain Call`, unl-182-219) | `:repeat:instances` | une offre en **combinaisons** et non en formes (`RiftboundPlayableCard` `#au-plus-un`) |
 * | un coût NON standard (357.2) | 1 (`Square Up`, unl-017-219 — `discard`) | `:repeat:{coût}` | une **question** posée à l'étape 2, ce qu'aucun coût additionnel ne sait faire |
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
     */
    public static function nameOf(array $node): ?string
    {
        // 356.2.a.1 / 356.4.a — « *on the card being played **or another card*** ». Un coût que
        // cette carte impose aux AUTRES n'est pas son coût : c'est une passive (363), et la 356.2
        // ne l'applique pas au même Chain Item.
        if (($node['appliesTo'] ?? null) !== null || ($node['payer'] ?? null) !== null) {
            return self::PREFIX.':applies_to_other';
        }

        if (($node['keywordId'] ?? null) === AdditionalCost::Repeat->value) {
            // 820.1.c.2 / 820.3 — « *each Cost may be paid or not paid individually* ». Trois
            // instances font huit combinaisons, ce que `RiftboundPlayableCard` `#au-plus-un` nomme
            // déjà comme le jour où l'offre cessera d'être une liste de formes.
            if (count(self::choicesOf($node)) > 1) {
                return self::PREFIX.':repeat:instances';
            }

            // 356.7 — une seule instance, et il reste à savoir si son coût est une RESSOURCE. Le
            // verdict est celui de `repeatCostOf()` et jamais une seconde lecture du nœud : le
            // refus et le montant doivent nommer la même forme (`#jamais-deux-listes`).
            return self::repeatCostOf($node) === null
                ? self::PREFIX.':repeat:'.self::costOf($node)
                : null;
        }

        $obligation = ($node['optional'] ?? true) === false ? 'mandatory' : 'optional';
        $consequence = self::consequenceOf($node);

        return self::PREFIX.':'.$obligation.':'.self::costOf($node)
            .($consequence === null ? '' : ':'.$consequence);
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
        if (($node['keywordId'] ?? null) !== AdditionalCost::Repeat->value || count(self::choicesOf($node)) !== 1) {
            return null;
        }

        $energy = 0;
        $power = 0;
        $domains = [];

        foreach (self::partsOf($node) as $part) {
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

            // 163.2 — un Power SANS domaine est un `[A]` (135.2.e.5), que `PaymentSolver` n'a aucun
            // producteur pour payer : refusé par son nom plutôt qu'offert impayable.
            if (($part['resource'] ?? null) !== 'power' || $domain === null) {
                return null;
            }

            $power += $amount;

            if (!in_array($domain, $domains, true)) {
                $domains[] = $domain;
            }
        }

        return new CardCost($energy, $power, $domains);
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
    private static function costOf(array $node): string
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
