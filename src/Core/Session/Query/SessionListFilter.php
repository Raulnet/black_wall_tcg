<?php

declare(strict_types=1);

namespace App\Core\Session\Query;

use App\Core\Session\Entity\SessionStatus;

/**
 * Les critères de la liste des parties, lus dans la query string.
 *
 * Les listes blanches vivent ici plutôt que dans le contrôleur ou le repository, exactement comme
 * `CardListFilter` et `DeckListFilter` : la vue construit ses `<option>` depuis les constantes que
 * ce filtre valide, donc une clef inconnue ne peut pas atteindre le query builder.
 *
 * **Le statut est le seul critère que le Core sait lire sans interpréter un payload.**
 * `SessionStatus` distingue trois états (montée, en cours, terminée) et rien de plus fin : « à
 * quelle phase en est-elle ? » est dans `GameSnapshot::$state`, que seul le plugin peut ouvrir.
 * Un filtre par phase demanderait donc une connaissance de jeu dans une requête générique.
 *
 * **Le critère `players` porte sur les sièges, `user` sur un compte.** Les deux répondent à la
 * même question posée à deux échelles — « qui joue ? » — et les garder distincts est ce qui permet
 * à « mes parties » d'être une URL partageable (`?user=3`) plutôt qu'un état implicite du
 * navigateur : c'est la même règle que le jeu courant (§8.2), l'URL dit ce qu'elle montre.
 */
final readonly class SessionListFilter
{
    public const STATUS_ALL = 'all';

    /** Le statut demandé => son libellé. La valeur `all` n'est pas un `SessionStatus`, d'où la table. */
    public const STATUSES = [
        self::STATUS_ALL => 'Any state',
        'setup' => 'Set up, never played',
        'in_progress' => 'In progress',
        'finished' => 'Finished',
    ];

    public const PLAYERS_ALL = 'all';

    /** Au moins un siège humain — une partie qui attend, ou attendra, quelqu'un. */
    public const PLAYERS_WITH_HUMAN = 'with_human';

    /** Aucun siège humain : une partie que la machine joue seule, celle que la mesure produit. */
    public const PLAYERS_CPU_ONLY = 'cpu_only';

    public const PLAYERS = [
        self::PLAYERS_ALL => 'Any players',
        self::PLAYERS_WITH_HUMAN => 'With a human seat',
        self::PLAYERS_CPU_ONLY => 'CPU only',
    ];

    /** Clef de tri => libellé. Une partie se cherche par sa date, pas par son nom : elle n'en a pas. */
    public const SORTS = [
        'recent' => 'Newest first',
        'oldest' => 'Oldest first',
    ];

    public const PER_PAGE = 25;

    public function __construct(
        public ?int $gameId = null,
        public string $status = self::STATUS_ALL,
        public string $players = self::PLAYERS_ALL,
        public ?int $userId = null,
        public string $sort = 'recent',
        public int $page = 1,
        public int $perPage = self::PER_PAGE,
    ) {
    }

    /**
     * Assainit des valeurs brutes de query string : tout ce qui est inconnu retombe sur le défaut
     * au lieu de lever. Un formulaire de filtres ne doit jamais rendre un 500 sur une URL tapée à
     * la main.
     */
    public static function fromQuery(
        mixed $gameId,
        mixed $status,
        mixed $players,
        mixed $userId,
        mixed $sort,
        mixed $page,
    ): self {
        $gameId = is_numeric($gameId) ? (int) $gameId : null;
        $userId = is_numeric($userId) ? (int) $userId : null;
        $page = is_numeric($page) ? (int) $page : 1;

        return new self(
            $gameId !== null && $gameId > 0 ? $gameId : null,
            is_string($status) && isset(self::STATUSES[$status]) ? $status : self::STATUS_ALL,
            is_string($players) && isset(self::PLAYERS[$players]) ? $players : self::PLAYERS_ALL,
            $userId !== null && $userId > 0 ? $userId : null,
            is_string($sort) && isset(self::SORTS[$sort]) ? $sort : 'recent',
            max(1, $page),
        );
    }

    /**
     * Le statut comme enum, ou `null` quand aucun n'est demandé.
     *
     * La conversion est ici et non dans le repository parce que c'est la validation : la clef vient
     * de `STATUSES`, dont trois entrées sur quatre sont des `SessionStatus` — la quatrième est
     * `all`, qui n'en est pas un et ne doit pas atteindre la requête.
     */
    public function statusEnum(): ?SessionStatus
    {
        return $this->status === self::STATUS_ALL ? null : SessionStatus::from($this->status);
    }

    /**
     * Le filtre en paramètres de query string, défauts omis.
     *
     * Même contrat que `CardListFilter::toQuery()` : la pagination et les en-têtes triables
     * relient la liste courante avec une seule clef changée, donc ils ont besoin que les autres
     * critères suivent — un tri qui laisse tomber le filtre de jeu est un tri qui change le
     * résultat.
     *
     * @return array<string, int|string>
     */
    public function toQuery(): array
    {
        $parameters = [
            'game' => $this->gameId,
            'status' => $this->status === self::STATUS_ALL ? null : $this->status,
            'players' => $this->players === self::PLAYERS_ALL ? null : $this->players,
            'user' => $this->userId,
            'sort' => $this->sort === 'recent' ? null : $this->sort,
        ];

        return array_filter($parameters, static fn (int|string|null $value): bool => $value !== null);
    }

    /** Pilote le bouton « Reset » : inutile de le proposer sur un formulaire intact. */
    public function isActive(): bool
    {
        return $this->gameId !== null
            || $this->status !== self::STATUS_ALL
            || $this->players !== self::PLAYERS_ALL
            || $this->userId !== null
            || $this->sort !== 'recent';
    }
}
