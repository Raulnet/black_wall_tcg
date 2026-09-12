<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * **UNE représentation pour DEUX grammaires** — « *Use only to play spells* » et « *Spend this
 * Energy only to play spells* » (schéma 2.161, task-104).
 *
 * <a id="la-preuve"></a>
 * ## La preuve est une carte imprimée deux fois
 *
 * `Lux, Crownguard` porte le **même** fait sous les deux écritures : `ogs-014-024` écrit
 * « *[E]: [Reaction] — [Add] [2]. **Use only to** play spells.* » et `ven-sp6-006` écrit
 * « *… **Spend this Energy only to** play spells.* ». La différence est d'**écriture** et non de
 * règle, donc elle ne doit pas produire deux nœuds — c'est
 * [ADR 0047](../../../../../docs/adr/0047-la-definition-lemporte-sur-la-forme.md) mot pour mot,
 * « *la définition l'emporte sur la forme* », appliqué à une paire de phrases plutôt qu'à un
 * mot-clef et son rappel.
 *
 * ```
 * 377.2.b. If an Activated Ability has a condition on "using" or "playing" it, that condition
 *          must be true in order to activate the ability in question.
 * 429.1.   Adding is the action of putting resources into a player's Rune Pool.
 * 002.     Card text supersedes rules text.
 * ```
 *
 * **Le règlement n'a AUCUNE règle numérotée pour une ressource à usage borné** : la 166 ne donne
 * au Rune Pool aucune notion de poche, donc ce que ces cartes écrivent est du **texte de carte**
 * (002). Le vocabulaire retenu est celui que la grammaire portait déjà pour la forme (a),
 * `useRestriction.purposes`, augmenté d'une troisième borne — `window` — que seule la forme (b)
 * imprime (`Scorn of the Moon`, « *only during showdowns* », 308).
 *
 * <a id="ce-quon-normalise"></a>
 * ## Ce qu'on normalise, et pourquoi pas le TEXTE
 *
 * `Ast\Segmentation\LongFormNormalizer` réécrit une **ligne** parce que les deux écritures d'un
 * mot-clef disent les mêmes mots dans le même ordre. Ici elles ne les disent pas : « *play units
 * or activated abilities of units* » et « *play gear or use gear abilities* » sont deux phrases
 * différentes, donc réécrire l'une en l'autre fabriquerait un texte qu'aucune carte n'imprime.
 * La normalisation porte donc sur le **nœud** — un `modifier: restrict_permission` de
 * `permissionId: spend_added_resource` **accolé** à un `add_resource` devient le
 * `useRestriction` de la capacité qui ajoute.
 *
 * <a id="accole"></a>
 * ## « Accolé » est une garde et pas une approximation
 *
 * Le pas restrictif doit suivre **immédiatement** un `add_resource` dans la même séquence : c'est
 * ce que les six cartes écrivent (« *[Add] N. Spend this Energy only …* »), et c'est la seule
 * position où la phrase parle de la ressource que la capacité vient de produire. Un pas restrictif
 * isolé, ou précédé d'autre chose, **reste dans l'effet** et garde son refus nommé
 * (`add_resource:spend_restriction`) : la grammaire ne dit pas plus que ce qu'elle a lu.
 *
 * **Une capacité qui porte déjà un `useRestriction` n'est pas touchée** — zéro occurrence au
 * corpus, et en écraser un serait perdre la restriction que la carte imprime par ailleurs.
 */
final readonly class SpendRestrictionNormalizer
{
    private const PERMISSION = 'spend_added_resource';
    private const ADD_RESOURCE = 'add_resource';
    private const SHOWDOWN_CONDITION = 'is_in_showdown';

    /**
     * La capacité activée, avec sa forme (b) ramenée à la forme (a) quand elle en porte une.
     *
     * @param array<string, mixed> $ability
     *
     * @return array<string, mixed>
     */
    public function normalize(array $ability): array
    {
        if (($ability['useRestriction'] ?? null) !== null) {
            return $ability;
        }

        $effect = $ability['effect'] ?? null;

        if (!is_array($effect) || ($effect['kind'] ?? null) !== 'sequence' || !is_array($effect['steps'] ?? null)) {
            return $ability;
        }

        $steps = array_values($effect['steps']);

        foreach ($steps as $rank => $step) {
            if (!is_array($step) || ($step['permissionId'] ?? null) !== self::PERMISSION) {
                continue;
            }

            $previous = $steps[$rank - 1] ?? null;

            // `#accole` — la phrase parle de la ressource que le pas d'avant vient de produire.
            if (!is_array($previous) || ($previous['effectId'] ?? null) !== self::ADD_RESOURCE) {
                return $ability;
            }

            $purposes = $this->purposesOf($step['permissionFilter'] ?? null);

            if ($purposes === null) {
                // Une borne que ce vocabulaire ne sait pas dire : le pas reste où il est et la
                // carte garde son refus. Dire moins est sûr, deviner ne l'est pas.
                return $ability;
            }

            array_splice($steps, $rank, 1);

            $ability['effect'] = count($steps) === 1 ? $steps[0] : ['kind' => 'sequence', 'steps' => $steps];
            $ability['useRestriction'] = [
                'kind' => 'use_restriction',
                'purposes' => $purposes,
                'frequency' => null,
                'condition' => null,
            ];

            return $ability;
        }

        return $ability;
    }

    /**
     * Les bornes que ce `permissionFilter` énonce, ou `null` s'il en énonce une que le vocabulaire
     * fermé ne porte pas.
     *
     * Les trois formes du corpus, et rien de plus :
     *
     * | Filtre | Purposes | Carte |
     * |---|---|---|
     * | `cardTypeIds: [T]` | `[{play, [T]}]` | `Lux, Crownguard` (ven-sp6-006) |
     * | `cardTypeIds: [T]`, `includesAbilities: true` | `[{play, [T]}, {activate_ability, [T]}]` | `Butcher of the Sands` ×2 |
     * | `namedConditions: [is_in_showdown]` | `[{window: showdown}]` | `Scorn of the Moon` ×3 |
     *
     * La deuxième ligne rend **exactement** ce que la forme (a) de `Fire Below the Mountain`
     * produit déjà (schéma 2.85) : un type, deux actions.
     *
     * **`window` est émis SEULEMENT quand la carte en énonce un**, la discipline de
     * `TriggeredAbilityNode.useRestriction` et de `ConditionalEffectNode.replacesPrevious` — sans
     * quoi les six artefacts de la forme (a) auraient tous gagné une clef toujours nulle.
     *
     * @return list<array<string, mixed>>|null
     */
    private function purposesOf(mixed $filter): ?array
    {
        if (!is_array($filter)) {
            return null;
        }

        // Tout critère hors de ces deux-là décrirait une borne que `purposes` ne sait pas dire :
        // la refuser laisse la carte sur son refus nommé plutôt que d'appliquer MOINS qu'elle.
        foreach (['tags', 'lacksTags', 'lacksNamedConditions', 'hasKeywordIds', 'statComparisons'] as $unread) {
            if (($filter[$unread] ?? []) !== []) {
                return null;
            }
        }

        if (($filter['controller'] ?? null) !== null
            || ($filter['excludes'] ?? null) !== null
            || ($filter['hasNamedTag'] ?? null) !== null
        ) {
            return null;
        }

        $types = is_array($filter['cardTypeIds'] ?? null) ? array_values($filter['cardTypeIds']) : [];
        $named = is_array($filter['namedConditions'] ?? null) ? array_values($filter['namedConditions']) : [];

        if ($types === [] && $named === [self::SHOWDOWN_CONDITION]) {
            return [['action' => null, 'cardTypeIds' => null, 'window' => 'showdown']];
        }

        if ($types === [] || $named !== []) {
            return null;
        }

        $purposes = [['action' => 'play', 'cardTypeIds' => $types]];

        if (($filter['includesAbilities'] ?? false) === true) {
            $purposes[] = ['action' => 'activate_ability', 'cardTypeIds' => $types];
        }

        return $purposes;
    }
}
