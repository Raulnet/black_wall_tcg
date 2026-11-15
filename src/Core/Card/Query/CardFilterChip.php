<?php

declare(strict_types=1);

namespace App\Core\Card\Query;

/**
 * Un critère actif de la liste des cartes, sous la forme que la vue affiche : une puce
 * supprimable (`getdesign.md` §10.2, §15.7).
 *
 * Ce n'est pas de la décoration. La barre de filtres est repliée par défaut, donc sans ces
 * puces une liste courte n'a aucune explication visible — c'est le bug que §10.2 nomme :
 * *une liste vide sans indication qu'un filtre l'a vidée*.
 *
 * Les libellés sont résolus ici plutôt que dans le template parce que la valeur affichée
 * d'un `set=3` est le nom de l'édition, pas son id : le template n'a pas à parcourir des
 * collections pour retrouver un nom.
 */
final readonly class CardFilterChip
{
    /**
     * @param string $key   libellé du critère, affiché en capitales
     * @param string $value valeur lisible (nom d'édition, de domaine…)
     * @param array<string, int|string|list<int|string>> $query query string de la liste SANS ce
     *        critère — c'est la cible de la croix de suppression (une liste de chaînes pour le
     *        catalogue d'un jeu dont les valeurs ne sont pas des ids, `CardCatalogInterface::chips()`)
     */
    public function __construct(
        public string $key,
        public string $value,
        public array $query,
    ) {
    }

    /**
     * Les critères actifs, dans l'ordre du formulaire.
     *
     * `sort` et `per` en sont volontairement absents : ce sont des réglages d'affichage,
     * ils ne retirent aucune carte de la liste. Les mettre en puce laisserait croire
     * qu'effacer « trier par nom » ramènerait des résultats.
     *
     * **Le domaine produit UNE puce PAR domaine coché**, et non une puce « Fury, Calm ».
     * C'est la contrepartie de l'union : chaque domaine est un critère à part entière, donc
     * chacun se retire seul — une puce groupée n'aurait qu'une croix, qui les retirerait
     * tous, et il n'y aurait plus aucun geste pour « finalement, pas Calm ».
     *
     * @param array<string, array<int, string>> $labels clé de critère => [id => libellé],
     *        pour les seuls critères dont la valeur est un id (game, set, deck, domain, type)
     * @return self[]
     */
    public static function fromFilter(CardListFilter $filter, array $labels): array
    {
        $query = $filter->toQuery();

        $criteria = [
            ['game', 'Game', self::label($labels, 'game', $filter->gameId)],
            ['set', 'Set', self::label($labels, 'set', $filter->cardSetId)],
            ['deck', 'Deck', self::label($labels, 'deck', $filter->deckId)],
            ['q', 'Name', $filter->search],
            ['origin', 'Card id', $filter->originId],
            ['domain', 'Domain', null],
            ['type', 'Type', self::label($labels, 'type', $filter->classificationId)],
            [
                'legality',
                'Legality',
                $filter->legality === CardListFilter::LEGALITY_ALL
                    ? null
                    : CardListFilter::LEGALITIES[$filter->legality],
            ],
        ];

        $chips = [];
        foreach ($criteria as [$parameter, $key, $value]) {
            if ($parameter === 'domain') {
                foreach ($filter->domainIds as $domainId) {
                    $chips[] = new self(
                        $key,
                        (string) self::label($labels, 'domain', $domainId),
                        self::withoutValue($query, 'domain', $domainId),
                    );
                }

                continue;
            }

            if ($value === null) {
                continue;
            }

            $chips[] = new self($key, $value, self::without($query, $parameter));
        }

        return $chips;
    }

    /**
     * Un id dont le libellé est introuvable reste affiché sous forme d'id plutôt que
     * disparaître : une puce manquante est une liste filtrée sans explication, ce que tout
     * ce composant existe pour empêcher.
     *
     * @param array<string, array<int, string>> $labels
     */
    private static function label(array $labels, string $key, ?int $id): ?string
    {
        if ($id === null) {
            return null;
        }

        return $labels[$key][$id] ?? '#' . $id;
    }

    /**
     * La même query string sans ce critère — la cible de la croix.
     *
     * **Le jeu est le seul critère qu'on ne peut pas retirer en l'omettant.** Depuis que le
     * sélecteur de la navbar mémorise un jeu courant (`Core\Game\Context\CurrentGame`, §8.2),
     * une URL sans `game` ne veut plus dire « aucun jeu » mais « applique le contexte » : la
     * croix rechargerait donc la liste avec le même jeu, et la puce paraîtrait ne rien faire.
     * Elle passe `game=0`, la façon explicite de dire « aucun », qui vide aussi le contexte.
     *
     * @param array<string, int|string|list<int>> $query
     * @return array<string, int|string|list<int>>
     */
    private static function without(array $query, string $parameter): array
    {
        unset($query[$parameter]);

        if ($parameter === 'game') {
            $query['game'] = 0;
        }

        return $query;
    }

    /**
     * La même query string sans UNE valeur d'un critère à valeurs multiples — la cible de
     * la croix d'une puce de domaine.
     *
     * Retirer la **clef** entière serait juste tant qu'un critère n'avait qu'une valeur ;
     * avec l'union, la croix de « Domain : Fury » effacerait aussi Calm, c'est-à-dire un
     * geste qui en défait deux. La clef ne disparaît donc que lorsque la dernière valeur
     * s'en va — un `domain[]` vide dans l'URL se relirait « aucun filtre » de toute façon,
     * mais il resterait écrit là où plus rien n'est coché.
     *
     * Aucune exception `game=0` ici : ce critère-là n'a qu'une valeur, et c'est
     * `without()` qui le sert.
     *
     * @param array<string, int|string|list<int>> $query
     * @return array<string, int|string|list<int>>
     */
    private static function withoutValue(array $query, string $parameter, int $value): array
    {
        $values = $query[$parameter] ?? [];
        $remaining = is_array($values)
            ? array_values(array_filter($values, static fn (int $id): bool => $id !== $value))
            : [];

        if ($remaining === []) {
            unset($query[$parameter]);

            return $query;
        }

        $query[$parameter] = $remaining;

        return $query;
    }
}
