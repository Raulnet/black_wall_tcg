<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * <a id="pour-chaque-joueur"></a>
 * **190.6.c / 383.1 — « *For each player, the first time … each turn, they …* »** (task-215) : UN
 * déclencheur par joueur, chacun borné à la première occurrence du tour pour CE joueur.
 *
 * ```
 * 190.6.c. If an Ability of a Battlefield indicates that a specific player makes a choice, that player
 *          is the Ability's controller. …
 * 383.1.   Triggered Abilities can usually be recognized by … the phrase "the [Nth] time" followed
 *          by a game action or event.
 * ```
 *
 * Deux Battlefields de Radiance l'impriment — `Rakelstake` (« *For each player, the first time they
 * play a unit or gear here each turn, they [Predict]* ») et `Black Rose Sanctum` (« *For each player,
 * the first time each turn a non-token unit they control dies here, they play a 1 [M] Recruit unit
 * token to their base* »). La grammaire lisait « *For each player* » comme une statique à itérer
 * (`for_each` sur `each_player`) dont le corps restait non résolu.
 *
 * **La phrase est une NORMALISATION, et elle est écrite pour X** : le préfixe « *For each player,* »
 * dit que le compte de la 383.1 se fait PAR JOUEUR, et le reste est un déclencheur ordinaire. Le
 * texte est donc récrit en « *When <fait>, they <effet>* » — le sujet « *they <verbe>* » devient « *a
 * player <verbe>s* » (le joueur du fait, `any_player`), « *they control* » tombe (le joueur que le
 * préfixe nomme EST le contrôleur de l'objet du fait : c'est lui qui partitionne le compte), et le
 * « *they* » de l'effet devient « *you* » (ce joueur contrôle la capacité, 190.6.c) —, puis
 * l'assembleur pose sur le nœud produit ce que la récriture a retiré : le rang (`ordinal_occurrence`,
 * 1, ce tour) et `forEachPlayer: true` (CardAst 2.184), qui dit que ce rang se compte par joueur et
 * que ce joueur contrôle la capacité (190.6.c).
 *
 * Toute autre forme rend `null` et garde sa lecture d'avant — `Hunters' Circle` (« *For each player,
 * the first unit or gear they play here on their turn costs [1] less* ») est une statique de COÛT,
 * pas un déclencheur, et n'est pas lue ici.
 */
final class ForEachPlayerFirstTime
{
    private const PREFIX = 'for each player, the first time ';

    private const EACH_TURN = 'each turn';

    /**
     * Le texte récrit en déclencheur ordinaire, ou `null` quand la capacité n'a pas la forme.
     */
    public static function rewrite(string $text): ?string
    {
        $trimmed = trim($text);

        if (!str_starts_with(mb_strtolower($trimmed), self::PREFIX)) {
            return null;
        }

        $rest = substr($trimmed, strlen(self::PREFIX));
        $comma = strpos($rest, ', they ');

        if ($comma === false) {
            return null;
        }

        $clause = substr($rest, 0, $comma);
        $effect = substr($rest, $comma + 2);

        // « *the first time EACH TURN <fait>* » ou « *the first time <fait> EACH TURN* » : deux places
        // pour la même borne, que le rang posé par l'assembleur dit seul.
        if (str_starts_with($clause, self::EACH_TURN.' ')) {
            $clause = substr($clause, strlen(self::EACH_TURN) + 1);
        } elseif (str_ends_with($clause, ' '.self::EACH_TURN)) {
            $clause = substr($clause, 0, -strlen(self::EACH_TURN) - 1);
        } else {
            return null;
        }

        return 'When '.self::theFact($clause).', '.self::theyAreYou($effect);
    }

    /**
     * L'effet, relu du point de vue de son contrôleur : le joueur que le préfixe nomme CONTRÔLE la
     * capacité (190.6.c), donc son « *they* » est le « *you* » de la 190.6.d — « *they play a … token
     * to their base* » se lit « *play a … token to your base* », le texte de rappel compris.
     */
    private static function theyAreYou(string $effect): string
    {
        // « *they [Predict]* » : le sujet de l'instruction est l'acteur IMPLICITE de la 190.6.d (« *the
        // implied "you" in instructions that don't specify a player* »), donc il tombe — « *you
        // [Predict]* » écrirait un `source` que l'instruction n'a pas.
        $effect = (string) preg_replace('/^they /i', '', $effect);

        return (string) preg_replace_callback(
            '/\b(they|their|them)\b/i',
            static function (array $m): string {
                $you = ['they' => 'you', 'their' => 'your', 'them' => 'you'][strtolower($m[1])];

                return ctype_upper($m[1][0]) ? ucfirst($you) : $you;
            },
            $effect,
        );
    }

    /**
     * Le fait, relu du point de vue de n'importe quel joueur : « *they play* » → « *a player plays* »,
     * « *a unit they control dies* » → « *a unit dies* ».
     */
    private static function theFact(string $clause): string
    {
        $clause = str_replace(' they control', '', $clause);

        if (preg_match('/^they (\w+)(.*)$/', $clause, $m) === 1) {
            $verb = str_ends_with($m[1], 's') ? $m[1] : $m[1].'s';

            return 'a player '.$verb.$m[2];
        }

        return $clause;
    }

    /**
     * <a id="la-remise-de-chacun"></a>
     * **190.6.c / 356.4.a / 304 — « *For each player, the first unit or gear they play here on their turn costs [1]
     * less* »** (`Hunters' Circle`, task-215) : la même forme, posée sur une REMISE plutôt qu'un déclencheur. Le
     * nœud est la statique de coût que la grammaire écrit déjà pour « *the first … played each turn* »
     * (`Ornn's Forge` : `appliesToOrdinal` sur `card_played`), sa population bornée à « *here* »
     * (`is_at_my_battlefield`, la Location où la carte est jouée), sa condition « *on their turn* » le
     * `is_your_turn` de la 304, et `forEachPlayer: true` dit que les trois se lisent sur le joueur qui joue.
     * Écrite pour X : les types et le montant d'Énergie sont ceux que la carte imprime.
     *
     * @return array<string, mixed>|null
     */
    public static function costStatic(string $text): ?array
    {
        $types = '(?:unit|gear|spell)';

        if (preg_match('/^for each player, the first ('.$types.'(?: or '.$types.')*) they play here on their turn costs :rb_energy_(\d+): less\.?$/i', trim($text), $m) !== 1) {
            return null;
        }

        return [
            'kind' => 'static',
            'condition' => [
                'kind' => 'named',
                'conditionId' => 'is_your_turn',
                'of' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => ['role' => 'controller']],
            ],
            'modifier' => [
                'kind' => 'cost_modifier',
                'appliesTo' => 'matching_play_cost',
                'appliesToFilter' => [
                    'cardTypeIds' => array_map('strtolower', explode(' or ', $m[1])), 'tags' => [], 'lacksTags' => [],
                    'controller' => null, 'namedConditions' => ['is_at_my_battlefield'], 'lacksNamedConditions' => [],
                    'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
                ],
                'reductionPerMatch' => ['kind' => 'resource', 'resource' => 'energy', 'amount' => (int) $m[2], 'domain' => null],
                'reductionIsChoice' => false,
                'countedBy' => null,
                'minimumCost' => null,
                'linkedCostBinding' => null,
                'direction' => 'decrease',
                'appliesToOrdinal' => ['kind' => 'ordinal_occurrence', 'ordinal' => 1, 'scope' => 'this_turn', 'eventId' => 'card_played', 'phase' => null],
            ],
            'forEachPlayer' => true,
        ];
    }

    /**
     * Ce que la récriture a retiré, posé sur le déclencheur produit : le rang de la 383.1, et la
     * marque qui le dit compté par joueur. Un nœud qui n'est pas un déclencheur est rendu tel quel —
     * la grammaire n'a pas su lire le fait, et son diagnostic le dit.
     *
     * @param array<string, mixed> $ability
     *
     * @return array<string, mixed>
     */
    public static function mark(array $ability): array
    {
        if (($ability['kind'] ?? null) !== 'triggered' || !is_array($ability['trigger'] ?? null)) {
            return $ability;
        }

        $filters = is_array($ability['trigger']['filters'] ?? null) ? $ability['trigger']['filters'] : [];
        $filters[] = [
            'kind' => 'ordinal_occurrence',
            'ordinal' => 1,
            'scope' => 'this_turn',
            'eventId' => null,
            'phase' => null,
        ];
        $ability['trigger']['filters'] = $filters;
        $ability['forEachPlayer'] = true;

        return $ability;
    }
}
