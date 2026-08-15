<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Les **chaînes** d'un deck : quelles cartes de sa liste s'enchaînent, et laquelle de ces
 * chaînes son plan retient.
 *
 * <a id="pas-un-combo"></a>
 * **Une chaîne n'est pas un combo, et le contrat porte le nom juste.** Une chaîne est un
 * appariement constaté entre deux extrémités — une carte produit ce qu'une autre attend ; un
 * combo est un cycle à bilan de ressources, que `card_combos` modélise et que **rien ne produit
 * encore** (`.agent/roadmap.md`, couche `CardKnowledge`). Nommer cette interface `DeckCombos`
 * aurait donné un nom faux à la seule des deux qui existe, et ce dépôt en refuse ailleurs.
 *
 * <a id="core-ne-lit-pas"></a>
 * **Le Core transporte, il ne lit pas.** La méthode rend un tableau et non un objet typé, pour la
 * raison qui vaut déjà pour `session_decisions` et pour les payloads de `DeckAnalyseResult` : le
 * vocabulaire est celui du plugin — la nature d'un appariement, le motif qui écarte une chaîne, le
 * nom d'un critère de mulligan — et un enum côté Core devrait énumérer celui de tous les jeux. Ce
 * que le contrat fixe est *qu'*un jeu sait répondre, jamais *ce qu'*il répond.
 *
 * Un jeu qui n'implémente pas cette interface n'a pas de chaînes **et ce n'est pas une erreur** :
 * Magic et Cyberpunk n'ont ni corpus ni index d'interactions (`.agent/plugin.md`, « règlement
 * seul »). L'écran interroge donc {@see \App\Core\Deck\Service\DeckChainsService::supports()}
 * avant de rendre quoi que ce soit, plutôt que d'afficher une section vide qui se lirait comme un
 * deck sans chaîne.
 *
 * Une implémentation doit être **pure** : aucune persistance, aucune horloge, aucun aléa. Elle
 * lit un deck et rend ce que son étude en dit.
 */
#[AutoconfigureTag('app.deck_chains')]
interface DeckChainsInterface
{
    /** Ce jeu sait-il dériver des chaînes ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Les chaînes de ce deck, **telles que son étude les mesure** — jamais recalculées ailleurs.
     *
     * Aucune clef du tableau rendu ne classe ni ne pondère : un score de synergie est interdit
     * (`ChainCandidate`), et l'interdit se propage à tout ce qui lit cette méthode.
     *
     * @return array<string, mixed>
     */
    public function chains(Deck $deck): array;
}
