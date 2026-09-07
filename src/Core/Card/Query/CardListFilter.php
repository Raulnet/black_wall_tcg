<?php

declare(strict_types=1);

namespace App\Core\Card\Query;

/**
 * The criteria of the cards collection view, read from the query string.
 *
 * Same contract as `DeckListFilter`, for the same reason: the whitelists live here rather
 * than in the controller or the repository, so the view builds its `<select>` options from
 * the very constants the filter validates against and an unknown sort key can never reach
 * the query builder.
 *
 * Everything it can filter on is a **Core** column (`.agent/architecture.md`): game, card
 * set, name, origin id, domain, classification, ban flag. A cost or a rarity lives on the
 * plugin's child entity, so sorting on one would mean the Core repository joining a plugin
 * table — that belongs to a per-game browser contract, not here.
 */
final readonly class CardListFilter
{
    public const LEGALITY_ALL = 'all';

    public const LEGALITY_LEGAL = 'legal';

    public const LEGALITY_BANNED = 'banned';

    /** Legality value => label shown in the form. */
    public const LEGALITIES = [
        self::LEGALITY_ALL => 'Every card',
        self::LEGALITY_LEGAL => 'Legal only',
        self::LEGALITY_BANNED => 'Banned only',
    ];

    /**
     * Sort key => label shown in the form.
     *
     * The default is the printed card id, not the name: `ogn-001-298 … ogn-298-298` is the
     * order the set is printed in, so the grid reads like the collection binder it depicts
     * — alphabetical order shuffles a set into meaninglessness.
     */
    public const SORTS = [
        'origin' => 'Card id (A → Z)',
        'origin_desc' => 'Card id (Z → A)',
        'name' => 'Name (A → Z)',
        'name_desc' => 'Name (Z → A)',
        'set' => 'Set, then card id',
        'set_desc' => 'Set (Z → A), then card id',
        'recent' => 'Recently imported',
    ];

    /** The sort applied when the url asks for none — kept out of `toQuery()` for that reason. */
    public const DEFAULT_SORT = 'origin';

    /**
     * Page sizes offered by the form; the first one is the default.
     *
     * All three are multiples of 36 — the 12 × 3 grid of `card/_grid.html.twig` — so a
     * page always ends on a complete row instead of a ragged one.
     */
    public const PER_PAGES = [36, 72, 108];

    /**
     * @param list<int> $domainIds domaines cochés, triés et dédoublonnés — vide = aucun filtre.
     *        **Ils sont en UNION** (« au moins un des domaines cochés »), pas en intersection :
     *        c'est ce que « filtrer sur Fury et Calm » veut dire pour qui parcourt un catalogue,
     *        et c'est ce que les puces disent une par une. L'autre lecture — « les cartes dont
     *        TOUS les domaines sont dans ma paire » — est l'**identité de deck** (103.1.b) ;
     *        `RiftboundCatalogFilter::$identityDomainIds` la porte déjà, pour le deckbuilder,
     *        et c'est un critère dérivé d'une Legend, jamais un critère qu'on coche ici.
     * @param ?int $deckId la liste dont on veut voir les cartes — **toutes ses sections**
     *        (task-103, ⚖️ n°1) : Legend, Champion, main deck, Battlefields, runes et
     *        sideboard. Un catalogue montre la liste telle qu'elle est écrite ; la
     *        population qui écarte legend, champion et battlefields
     *        (`document/deck-analyse/limits.md#decisions`) est celle d'une **pioche**, une
     *        question de KPI et jamais une question de catalogue.
     */
    public function __construct(
        public ?int $gameId = null,
        public ?int $cardSetId = null,
        public ?int $deckId = null,
        public ?string $search = null,
        public ?string $originId = null,
        public array $domainIds = [],
        public ?int $classificationId = null,
        public string $legality = self::LEGALITY_ALL,
        public string $sort = self::DEFAULT_SORT,
        public int $page = 1,
        public int $perPage = self::PER_PAGES[0],
    ) {
    }

    /**
     * Sanitizes raw query-string values: anything unknown falls back to the default
     * instead of raising, a filter form must never 500 on a hand-edited url.
     *
     * Takes the whole query bag rather than one argument per criterion — there are ten of
     * them, and a positional list that long is a bug waiting for its first insertion in
     * the middle.
     *
     * @param array<string, mixed> $query
     */
    public static function fromQuery(array $query): self
    {
        $search = isset($query['q']) && is_string($query['q']) ? trim($query['q']) : '';
        $originId = isset($query['origin']) && is_string($query['origin']) ? trim($query['origin']) : '';
        $legality = $query['legality'] ?? null;
        $sort = $query['sort'] ?? null;
        $perPage = isset($query['per']) && is_numeric($query['per']) ? (int) $query['per'] : 0;

        return new self(
            self::identifier($query['game'] ?? null),
            self::identifier($query['set'] ?? null),
            self::identifier($query['deck'] ?? null),
            $search !== '' ? $search : null,
            $originId !== '' ? $originId : null,
            self::identifiers($query['domain'] ?? null),
            self::identifier($query['type'] ?? null),
            is_string($legality) && isset(self::LEGALITIES[$legality]) ? $legality : self::LEGALITY_ALL,
            is_string($sort) && isset(self::SORTS[$sort]) ? $sort : self::DEFAULT_SORT,
            max(1, isset($query['page']) && is_numeric($query['page']) ? (int) $query['page'] : 1),
            in_array($perPage, self::PER_PAGES, true) ? $perPage : self::PER_PAGES[0],
        );
    }

    /** Drives the "Reset" button: no point offering it on an untouched form. */
    public function isActive(): bool
    {
        return $this->gameId !== null
            || $this->cardSetId !== null
            || $this->deckId !== null
            || $this->search !== null
            || $this->originId !== null
            || $this->domainIds !== []
            || $this->classificationId !== null
            || $this->legality !== self::LEGALITY_ALL
            || $this->sort !== self::DEFAULT_SORT
            || $this->perPage !== self::PER_PAGES[0];
    }

    /**
     * The filter as query-string parameters, defaults omitted — this is what the paginator
     * links merge a page number into, so that walking the pages keeps the criteria and the
     * urls stay readable.
     *
     * `page` is deliberately absent: the caller always sets it.
     *
     * `domain` sort en **tableau** dès qu'il est posé, y compris à un seul élément :
     * `path()` le sérialise en `domain[0]=4`, forme que `fromQuery()` relit. Rendre un
     * scalaire quand il n'y en a qu'un donnerait deux formes d'URL pour un même état.
     *
     * @return array<string, int|string|list<int>>
     */
    public function toQuery(): array
    {
        $parameters = [
            'game' => $this->gameId,
            'set' => $this->cardSetId,
            'deck' => $this->deckId,
            'q' => $this->search,
            'origin' => $this->originId,
            'domain' => $this->domainIds === [] ? null : $this->domainIds,
            'type' => $this->classificationId,
            'legality' => $this->legality === self::LEGALITY_ALL ? null : $this->legality,
            'sort' => $this->sort === self::DEFAULT_SORT ? null : $this->sort,
            'per' => $this->perPage === self::PER_PAGES[0] ? null : $this->perPage,
        ];

        return array_filter($parameters, static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Une liste d'ids positifs, dédoublonnée et **triée**.
     *
     * Accepte un scalaire aussi bien qu'un tableau, donc `?domain=4` continue de marcher à
     * côté de `?domain[]=4&domain[]=6` : c'est la forme des liens écrits à la main et des
     * signets posés avant cette task. Même contrat que
     * `RiftboundCatalogFilter::identifiers()`, qui l'avait déjà pour le catalogue du
     * deckbuilder — deux vues qui lisent la même clef de la même façon.
     *
     * Le tri est ce qui rend l'URL et l'ordre des puces indépendants de l'ordre de clic :
     * `domain[]=6&domain[]=4` et `domain[]=4&domain[]=6` sont le même filtre, donc la même
     * URL après un aller-retour.
     *
     * @return list<int>
     */
    private static function identifiers(mixed $value): array
    {
        $values = is_array($value) ? $value : [$value];
        $ids = [];

        foreach ($values as $candidate) {
            $id = self::identifier($candidate);
            if ($id !== null) {
                $ids[$id] = $id;
            }
        }

        sort($ids);

        return $ids;
    }

    /** A positive integer id, or null — `0`, `''` and `abc` all mean "no filter". */
    private static function identifier(mixed $value): ?int
    {
        if (!is_numeric($value)) {
            return null;
        }

        return (int) $value > 0 ? (int) $value : null;
    }
}
