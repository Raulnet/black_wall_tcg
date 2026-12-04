<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Card\Query\CardCatalogFilterInterface;
use App\Core\Card\Query\CardFilterChip;
use App\Core\Card\Query\CardPage;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Le **catalogue de cartes** d'un jeu : lire son filtre depuis la query string, rendre une page de
 * ses cartes, et nommer la barre de filtres qui les parcourt.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi ce contrat existe
 *
 * Le filtre commun ({@see \App\Core\Card\Query\CardListFilter}) est le modèle d'**un seul** jeu :
 * ses critères sont les colonnes du Core — jeu, Set, deck, nom, identifiant imprimé, domaine,
 * classification, drapeau d'interdiction — et `Domain` comme `Classification` n'ont pas de
 * `game_id`. Un second jeu y voit donc les vocabulaires du premier, tous à zéro résultat, et ses
 * propres critères sont ignorés sans un mot (recensement de la task one-piece E1/0.2).
 *
 * <a id="pas-une-liste-de-criteres"></a>
 * ## Pourquoi une liste déclarative de critères ne suffit pas
 *
 * Un coût ou une puissance vit sur la table enfant du plugin, une couleur ou un mot-clef dans une
 * colonne JSON : filtrer demande des jointures et des opérateurs propres à chaque table. Le Core
 * qui les écrirait joindrait une table de plugin. C'est donc le plugin qui écrit la requête
 * ({@see self::page()}), et le Core ne reçoit qu'une page de cartes.
 *
 * <a id="chemin-par-defaut"></a>
 * ## Le chemin par défaut, et qui ne l'implémente pas
 *
 * **Riftbound n'implémente PAS ce contrat** et reste sur le chemin par défaut — `CardListFilter`,
 * `CardRepository::search()` et la barre de `templates/card/index.html.twig` —, que son écran rend
 * à l'octet près. Un jeu sans fournisseur n'a pas de catalogue propre **et ce n'est pas une
 * erreur** : l'appelant le demande à {@see \App\Core\Card\Query\CardCatalogService::catalog()},
 * qui rend `null`, jamais un catalogue vide — « ce jeu n'a pas de catalogue propre » n'est pas
 * « ce catalogue n'a aucune carte ».
 *
 * <a id="core-ne-lit-pas"></a>
 * ## Le Core transporte, il ne lit pas
 *
 * Le contrat de {@see DeckChainsInterface} `#core-ne-lit-pas` : le filtre est un objet du plugin,
 * opaque derrière {@see CardCatalogFilterInterface} ; le gabarit et son contexte sont rendus tels
 * quels par la vue. Ce que ce contrat fixe est *qu'*un jeu sait parcourir ses cartes, jamais
 * *quels* critères il offre. La fiche d'une carte n'y entre pas : `card/{slug}/detail.html.twig`
 * est déjà résolu par slug.
 *
 * <a id="e2"></a>
 * ## Ce que E2 y ajoutera
 *
 * Le **catalogue du constructeur de deck** (`/api/{slug}/cards`, `CardCatalogController`, qui ne
 * sert aujourd'hui qu'un jeu) : la même requête, rendue en JSON pour le constructeur. C'est le
 * point d'extension que ce contrat pose en V1 (règle 6 du découpage) ; sa forme se mesurera alors.
 */
#[AutoconfigureTag('app.card_catalog')]
interface CardCatalogInterface
{
    /** Ce jeu a-t-il son propre catalogue de cartes ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Le filtre du jeu, lu depuis la query string entière (le `game` commun compris).
     *
     * Une valeur inconnue est écartée, jamais une exception : un formulaire de filtres ne rend pas
     * une 500 sur une URL écrite à la main — le contrat de `CardListFilter::fromQuery()`.
     *
     * @param array<string, mixed> $query
     */
    public function filter(array $query): CardCatalogFilterInterface;

    /**
     * Une page des cartes **de ce jeu** que ce filtre retient, par une requête que le plugin écrit
     * sur sa table enfant, `game_id` d'abord ; `total` est le total **filtré**, compté en SQL. Une
     * page hors bornes est ramenée à la dernière, comme `CardRepository::search()`.
     *
     * Le filtre est celui que {@see self::filter()} a rendu ; un autre objet est une erreur de
     * programmation que l'implémentation refuse (`\InvalidArgumentException`).
     */
    public function page(Game $game, CardCatalogFilterInterface $filter, int $page): CardPage;

    /**
     * Le « M » de « N of M » : ce que la liste de ce jeu **regarde**, sans aucun de ses critères — des
     * cartes, ou ce qu'un mode du filtre fait compter à la liste (les impressions d'une carte, par
     * exemple) ; le total compte la même chose que la page ([ADR 0547](../../../docs/adr/0547-le-total-d-un-catalogue-de-cartes-suit-ce-que-le-filtre-regarde.md)).
     * Un catalogue dont la liste compte toujours la même chose ignore le filtre.
     *
     * Le filtre est celui que {@see self::filter()} a rendu, comme pour {@see self::page()}. Une
     * méthode et non un champ de {@see CardPage} : il ne dépend pas de la page, et une `ResultPage`
     * ne porte que son arithmétique.
     */
    public function total(Game $game, CardCatalogFilterInterface $filter): int;

    /**
     * Les critères actifs en puces supprimables, dans l'ordre du formulaire : le libellé d'une
     * valeur est résolu ici (le nom d'un Set pour son id), la cible de la croix est la query string
     * sans ce critère — la forme de {@see CardFilterChip}, que la vue affiche déjà.
     *
     * @return list<CardFilterChip>
     */
    public function chips(Game $game, CardCatalogFilterInterface $filter): array;

    /** Le gabarit Twig de la barre de filtres du jeu, inclus par la vue collection. */
    public function filtersTemplate(): string;

    /**
     * Les variables de ce gabarit — les vocabulaires du jeu que la barre propose —, passées telles
     * quelles à côté du filtre.
     *
     * @return array<string, mixed>
     */
    public function filtersContext(Game $game, CardCatalogFilterInterface $filter): array;
}
