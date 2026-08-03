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
     * @param string                 $key   libellé du critère, affiché en capitales
     * @param string                 $value valeur lisible (nom d'édition, de domaine…)
     * @param array<string, int|string> $query query string de la liste SANS ce critère —
     *                                         c'est la cible de la croix de suppression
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
     * @param array<string, array<int, string>> $labels clé de critère => [id => libellé],
     *        pour les seuls critères dont la valeur est un id (game, set, domain, type)
     * @return self[]
     */
    public static function fromFilter(CardListFilter $filter, array $labels): array
    {
        $query = $filter->toQuery();

        $criteria = [
            ['game', 'Game', self::label($labels, 'game', $filter->gameId)],
            ['set', 'Set', self::label($labels, 'set', $filter->cardSetId)],
            ['q', 'Name', $filter->search],
            ['origin', 'Card id', $filter->originId],
            ['domain', 'Domain', self::label($labels, 'domain', $filter->domainId)],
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
     * @param array<string, int|string> $query
     * @return array<string, int|string>
     */
    private static function without(array $query, string $parameter): array
    {
        unset($query[$parameter]);

        if ($parameter === 'game') {
            $query['game'] = 0;
        }

        return $query;
    }
}
