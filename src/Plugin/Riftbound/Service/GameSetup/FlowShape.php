<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **829 — la forme d'un `alternate_play_cost`, nommée**, et le coût qu'il faut payer quand elle
 * est lisible.
 *
 * ```
 * 829.1.    Flow is a passive ability keyword.
 * 829.1.a.  Flow is present on Spells.
 * 829.1.b.  "You may play this from your trash for its flow cost. Then banish it."
 * 829.1.c.  Flow is formatted "Flow [Cost]".
 * 829.1.c.1 This is an alternative cost, replacing the base cost of the card, paid during
 *           finalization of playing the card.
 * 829.1.c.2 The cost of Flow may include non-resource costs.
 * 135.2.e.5 [A] — Power of any Domain.
 * ```
 *
 * <a id="pourquoi-une-classe"></a>
 * ## Pourquoi une classe, comme `AdditionalCostShape` et `CostModifierShape`
 *
 * Ce nœud a **deux** lecteurs qui doivent rendre le même verdict : le compilateur, qui décide si la
 * carte est jouable du tout (`#tout-ou-rien`), et l'offre, qui doit connaître le montant pour
 * énumérer la carte au Trash. Deux lectures du même nœud divergeraient sur exactement la carte
 * qu'un joueur regarde — `#jamais-deux-listes` posé sur un coût. Le namer est donc UN, pur, et les
 * deux sites l'appellent.
 *
 * <a id="lisible-ou-nomme"></a>
 * ## `nameOf()` rend `null` quand c'est lisible, et jamais l'inverse
 *
 * Les autres shapes de ce dossier nomment **toujours** un refus, parce que leur nœud est toujours
 * refusé. Celui-ci est le premier qui puisse passer, donc son namer porte les deux réponses : un
 * `null` dit « ce Flow-là, le moteur sait le jouer », une chaîne dit ce qui reste à écrire. Rendre
 * une chaîne vide aurait fait du succès une valeur du vocabulaire de refus.
 *
 * <a id="mesure"></a>
 * ## Ce que le corpus porte réellement, mesuré avant d'écrire une ligne
 *
 * **15 cartes, toutes `ven-`**, et les quinze sont identiques sur les trois champs de structure :
 * `keywordId: flow`, `fromZone: {trash, controller}`, `thenBanish: true`. Leurs coûts sont
 * **exclusivement** des `resource` — la 829.1.c.2 (« *may include non-resource costs* ») n'a donc
 * **aucun occupant**, et la branche qui la refuse est écrite pour le jour où un Set en apporte un.
 *
 * Trois formes de coût sont présentes : de l'Energy seule (5 cartes), de l'Energy plus un Power de
 * **domaine nommé** (4), et de l'Energy plus un ou deux Power **sans domaine** (6). Le dernier est
 * le `[A]` de la 135.2.e.5 — « *Power of any Domain* » —, servi par `CardCost::$anyPower`, qui
 * existe depuis la task-42 pour le surcoût de `[Deflect]` (809.1.c.1) et dit exactement la même
 * chose. `null` n'y est **pas** un domaine non dit : la 135.2.e.5 en fait une lecture de règle.
 */
final class FlowShape
{
    /** Le préfixe que `riftbound:effects:coverage` groupe — le `kind` du nœud, comme partout. */
    private const PREFIX = 'alternate_play_cost';

    /** 829.1 — le seul mot-clef qui écrive ce nœud aujourd'hui. */
    private const KEYWORD = 'flow';

    /**
     * **Le motif de refus de CE nœud**, ou `null` s'il est lisible — voir `#lisible-ou-nomme`.
     *
     * @param array<string, mixed> $node
     */
    public static function nameOf(array $node): ?string
    {
        $keyword = $node['keywordId'] ?? null;

        if ($keyword !== self::KEYWORD) {
            // Un second mot-clef écrirait ce nœud avec ses propres règles de zone et de sortie :
            // le refuser par son nom vaut mieux que lui appliquer les 829.1.b et 829.1.c.
            return self::PREFIX.':keyword:'.(is_string($keyword) ? $keyword : 'none');
        }

        $zone = self::zoneOf($node);

        if ($zone === null) {
            return self::PREFIX.':zone:shape';
        }

        if ($zone !== ZoneId::Trash) {
            // 420.1.a — la zone d'origine est ce que cette task ouvre, et elle en ouvre UNE. Une
            // Facedown Zone (811.1.d) vient avec ses propres restrictions de jeu.
            return self::PREFIX.':zone:'.$zone->value;
        }

        if (($node['fromZone']['owner']['role'] ?? null) !== 'controller') {
            // 829.1.b dit « *your* trash » : jouer depuis celui d'en face serait une autre règle.
            return self::PREFIX.':owner:not_controller';
        }

        if (($node['thenBanish'] ?? null) !== true) {
            // 829.1.b.1 — le bannissement est la moitié de ce mot-clef, et un Flow qui ne
            // bannirait pas rendrait la carte rejouable indéfiniment.
            return self::PREFIX.':no_banish';
        }

        return self::costNameOf($node);
    }

    /**
     * **829.1.c.1 — le coût alternatif**, celui qui REMPLACE l'imprimé.
     *
     * Il entre ensuite dans `CostResolver::totalFor()` comme un imprimé le ferait : la 356.3 et la
     * 356.4 s'appliquent **dessus** (`src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost`), et la 356.6 le borne. Le
     * seul site qui calcule un Total Cost reste donc le seul.
     *
     * @param array<string, mixed> $node
     *
     * @throws \LogicException si le nœud n'est pas lisible — l'appelant doit avoir demandé `nameOf()`
     */
    public static function costOf(array $node): CardCost
    {
        $name = self::nameOf($node);

        if ($name !== null) {
            throw new \LogicException(sprintf('Rule 829.1.c: this Flow cost is not readable (%s).', $name));
        }

        $energy = 0;
        $power = 0;
        $anyPower = 0;
        $domains = [];

        foreach (self::costsOf($node) as $cost) {
            $amount = is_int($cost['amount'] ?? null) ? $cost['amount'] : 0;

            if (($cost['resource'] ?? null) === 'energy') {
                $energy += $amount;

                continue;
            }

            $domain = $cost['domain'] ?? null;

            if (!is_string($domain)) {
                // 135.2.e.5 — `[A]`, un Power de n'importe quel domaine. Voir `#mesure`.
                $anyPower += $amount;

                continue;
            }

            $power += $amount;
            $domains[$domain] = true;
        }

        return new CardCost($energy, $power, array_keys($domains), $anyPower);
    }

    /**
     * 829.1.b — la zone d'où ce mot-clef autorise le jeu, `null` si le nœud n'en nomme aucune de
     * connue.
     *
     * @param array<string, mixed> $node
     */
    private static function zoneOf(array $node): ?ZoneId
    {
        $zone = $node['fromZone']['zoneId'] ?? null;

        return is_string($zone) ? ZoneId::tryFrom($zone) : null;
    }

    /**
     * 829.1.c.2 / 356.7 — ce que le coût demande, ou le nom de ce qu'on ne sait pas payer.
     *
     * **Un domaine nommé et un `[A]` ne se mélangent pas** dans un même Flow : `CardCost` porte les
     * deux, mais son `powerDomain()` refuse plus d'un domaine nommé (`CardCost` `#domaine`) — la
     * même ambiguïté que le corpus normalisé ne lève pas sur une carte bi-domaine. Aucune des 15 ne
     * nomme deux domaines ; le refus est écrit pour la première qui le fera.
     *
     * @param array<string, mixed> $node
     */
    private static function costNameOf(array $node): ?string
    {
        $domains = [];

        foreach (self::costsOf($node) as $cost) {
            $kind = $cost['kind'] ?? null;

            if ($kind !== 'resource') {
                // 829.1.c.2 — aucun occupant mesuré, et le refus nomme la FAMILLE plutôt que la
                // carte, pour que `riftbound:effects:coverage` groupe par ce qui reste à écrire.
                return self::PREFIX.':cost:'.(is_string($kind) ? $kind : 'shape');
            }

            $resource = $cost['resource'] ?? null;

            if ($resource !== 'energy' && $resource !== 'power') {
                return self::PREFIX.':cost:resource:'.(is_string($resource) ? $resource : 'shape');
            }

            if ($resource === 'power' && is_string($cost['domain'] ?? null)) {
                $domains[(string) $cost['domain']] = true;
            }
        }

        return count($domains) > 1 ? self::PREFIX.':cost:two_domains' : null;
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return list<array<string, mixed>>
     */
    private static function costsOf(array $node): array
    {
        $costs = [];

        foreach (is_array($node['costs'] ?? null) ? $node['costs'] : [] as $cost) {
            $costs[] = is_array($cost) ? $cost : [];
        }

        return $costs;
    }
}
