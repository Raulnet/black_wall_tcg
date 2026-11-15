<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * L'**écran de construction** d'un deck d'un jeu : le gabarit qui le compose, et ce que ce gabarit reçoit.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi ce contrat existe
 *
 * Construire un deck est la définition même d'un jeu : ses sections, ses vocabulaires de filtre, ses limites de
 * copies. Un écran commun aurait à les énumérer tous ; chaque jeu qui sait construire un deck fournit donc le sien
 * ([ADR 0196](../../../docs/adr/0196-le-palier-b-de-e2-one-piece-est-ouvert-un-constructeur-de-deck-propre-au-jeu.md),
 * [ADR 0197](../../../docs/adr/0197-le-constructeur-de-deck-d-un-jeu-est-un-contrat-optionnel.md)).
 *
 * <a id="chemin-par-defaut"></a>
 * ## Le chemin par défaut, et qui ne l'implémente pas
 *
 * **Riftbound n'implémente PAS ce contrat** et reste sur le chemin par défaut de `DeckController::build()` — son
 * gabarit et son contexte, inchangés —, la forme exacte de {@see CardCatalogInterface} `#chemin-par-defaut`. Un jeu
 * sans fournisseur et hors du chemin par défaut n'a pas de constructeur **et ce n'est pas une erreur** :
 * {@see \App\Core\Deck\Service\DeckBuilderService::builder()} rend `null`, et l'écran répond 404.
 *
 * <a id="core-ne-lit-pas"></a>
 * ## Le Core transporte, il ne lit pas
 *
 * Le gabarit et son contexte sont rendus tels quels, à côté du deck et du jeu que le contrôleur passe toujours. Ce
 * que ce contrat fixe est *qu'*un jeu sait construire un deck, jamais *comment* son écran le fait.
 */
#[AutoconfigureTag('app.deck_builder')]
interface DeckBuilderInterface
{
    /** Ce jeu a-t-il son propre constructeur de deck ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /** Le gabarit Twig de l'écran de construction, rendu en page entière. */
    public function template(): string;

    /**
     * Les variables du gabarit pour ce deck — ses vocabulaires fermés, jamais ses cartes (l'écran les charge) —, passées
     * à côté de `deck` et de `game`, que le contrôleur pose et qu'une clef de même nom ne remplace pas.
     *
     * @return array<string, mixed>
     */
    public function context(Deck $deck): array;
}
