<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetState;

/**
 * **Le FILTRE d'un « *if it's a gear* »**, lu en {@see TargetRequirement} ou refusé par son nom
 * (355.9, 359.3.e.14, task-127).
 *
 * <a id="pourquoi-un-lecteur-a-lui"></a>
 * ## Pourquoi il ne réemploie pas {@see ExistenceConditionShape}
 *
 * Les deux lisent un `filter` du CardAst, et ils ne posent pas la même question. Une **existence**
 * décrit une population à balayer — d'où son `determiner`, sa `zone`, son `quantity` et son
 * « *here* » (359.3.f.1), quatre champs qui n'ont aucun sens sur un objet déjà nommé. Un
 * `matches_filter` ne décrit **aucune** population : il qualifie **un** objet que le pas précédent
 * a désigné, donc tout ce qu'il peut lire est ce qui se lit sur une carte.
 *
 * Ce lecteur est donc **plus strict** que celui d'une existence : chaque champ du filtre est ou lu
 * ou refusé **par son nom**, aucun n'est ignoré. Une existence tolère aujourd'hui un `hasKeywordIds`
 * qu'elle ne lit pas quand elle passe par son chemin d'état ; ici il n'y a pas de chemin où un
 * critère se perde, parce qu'il n'y a qu'un chemin.
 *
 * **Ce qui est PARTAGÉ est l'admission, pas la lecture** : le prédicat produit
 * ({@see \App\Plugin\Riftbound\Game\Effect\Condition\BoundObjectMatches}) interroge
 * {@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation}, donc « ce que cette
 * contrainte atteint » garde une définition unique.
 *
 * <a id="les-cinq-refus"></a>
 * ## Ce que les cinq refus nomment, mesuré sur les cinq cartes du corpus
 *
 * | Champ | Ce qu'il faudrait | Refus |
 * |---|---|---|
 * | `lacksTags`, `lacksNamedConditions` | une NÉGATION de critère, que `TargetRequirement` ne porte pas | `filter:lacks_tags`, `filter:lacks_named_conditions` |
 * | `hasKeywordIds` | un mot-clef imprimé, que la contrainte porte mais qu'aucune de ces cartes n'écrit | `filter:keywords` |
 * | `statComparisons` | une Might au moment du fait, que rien ne stocke (`#le-look-back-de-might`) | `filter:stat_comparisons` |
 * | `excludes`, `hasNamedTag` | une RELATION à un second objet, que seul un balayage peut poser (`BoardPopulation` `#deux-relations`) | `filter:excludes`, `filter:has_named_tag` |
 *
 * Un `namedConditions` qui ne nomme pas un {@see TargetState} garde son nom entier
 * (`filter:named_conditions:{id}`) : c'est lui qui dit le travail, comme partout dans ce dossier.
 */
final readonly class MatchesFilterShape
{
    /** Les champs d'un filtre qu'un objet DÉJÀ nommé ne peut pas porter, et leur nom de refus. */
    private const UNREADABLE = [
        'lacksTags' => 'lacks_tags',
        'lacksNamedConditions' => 'lacks_named_conditions',
        'hasKeywordIds' => 'keywords',
        'statComparisons' => 'stat_comparisons',
        'excludes' => 'excludes',
        'hasNamedTag' => 'has_named_tag',
        // 760 (task-228) — lu par `BoundObjectHasNamedType` avant ce lecteur ; ici, jamais.
        'hasNamedType' => 'has_named_type',
    ];

    /**
     * La contrainte que cet objet devra satisfaire, ou un refus qui nomme le champ.
     *
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    public static function read(array $filter): TargetRequirement
    {
        foreach (self::UNREADABLE as $field => $detail) {
            if (($filter[$field] ?? null) !== null && ($filter[$field] ?? []) !== []) {
                throw new UnreadableExistence('filter:' . $detail);
            }
        }

        return new TargetRequirement(
            self::typesIn($filter),
            self::controllerIn($filter),
            state: self::stateIn($filter),
            tags: self::tagsIn($filter),
        );
    }

    /**
     * 355.9 — les classifications que l'objet doit porter, ou **rien** quand un TAG dit déjà QUOI
     * chercher (150.2, la lecture de la task-122).
     *
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     *
     * @throws UnreadableExistence
     */
    private static function typesIn(array $filter): array
    {
        $types = array_values(array_map(
            strval(...),
            is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [],
        ));

        if ($types === [] && self::printedTagsIn($filter) === []) {
            // Un filtre qui ne dit ni QUOI ni QUELLE ÉTIQUETTE ne qualifie rien, et le supposer
            // rendrait la condition toujours vraie.
            throw new UnreadableExistence('filter:no_type');
        }

        return $types;
    }

    /**
     * 355.9.b — le camp, relatif au contrôleur de la capacité (740.1.a), et il SURVIT au changement
     * de zone (189) : c'est ce qui rend « *If it **was** an enemy unit* » lisible sur une carte que
     * le `kill` vient d'envoyer au Trash.
     *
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
            ?? throw new UnreadableExistence('filter:controller:' . (is_string($raw) ? $raw : 'malformed'));
    }

    /**
     * 150.2 — les étiquettes du corpus, traduites en `originId` une fois et à la compilation
     * ({@see TagVocabulary}). Un tag hors du dictionnaire fermé **refuse** : le slugifier quand même
     * rendrait la condition toujours fausse, sans erreur et sans trace.
     *
     * **C'est `$tags` et non `$tag`** ({@see TargetRequirement} `#le-onzieme`) : ce que la carte
     * écrit ici est la classification OUVERTE que le corpus imprime (`Equipment`, `Dragon`), pas le
     * vocabulaire fermé d'une désignation nommée par le règlement (821.1.c).
     *
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     *
     * @throws UnreadableExistence
     */
    private static function tagsIn(array $filter): array
    {
        $tags = [];

        foreach (self::printedTagsIn($filter) as $printed) {
            $originId = TagVocabulary::originIdOf($printed);

            if ($originId === null) {
                throw new UnreadableExistence('filter:tags:' . $printed);
            }

            $tags[] = $originId;
        }

        return $tags;
    }

    /**
     * 424.1.a / 415.1 — l'état binaire que la PARTIE a écrit, quand la clause en nomme un.
     *
     * **Un `namedConditions` inconnu REFUSE** plutôt que d'être sauté : `ExistenceConditionShape`
     * se le permet parce que sa porte d'entrée l'a déjà trié, et ici il n'y a pas de porte — un
     * `is_mighty` ignoré rendrait la condition vraie sur une unité qui ne l'est pas.
     *
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function stateIn(array $filter): ?TargetState
    {
        $named = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];
        $found = null;

        foreach ($named as $condition) {
            $state = is_string($condition) ? TargetState::tryFrom($condition) : null;

            if ($state === null) {
                throw new UnreadableExistence(
                    'filter:named_conditions:' . (is_string($condition) ? $condition : 'malformed'),
                );
            }

            if ($found !== null) {
                throw new UnreadableExistence('filter:named_conditions:several');
            }

            $found = $state;
        }

        return $found;
    }

    /**
     * Les étiquettes telles que la carte les IMPRIME, avant toute traduction.
     *
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     */
    private static function printedTagsIn(array $filter): array
    {
        $tags = is_array($filter['tags'] ?? null) ? $filter['tags'] : [];

        return array_values(array_filter($tags, is_string(...)));
    }
}
