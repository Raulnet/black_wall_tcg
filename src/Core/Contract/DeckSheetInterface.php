<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Les **morceaux** qu'un jeu dépose dans la fiche commune d'un deck (`/decks/{id}`) : un gabarit Twig du plugin par
 * emplacement, et le contexte que ces gabarits reçoivent.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi ce contrat existe
 *
 * La fiche d'un deck est commune à tous les jeux — son en-tête, sa liste de cartes, sa bascule de vue, sa checklist —
 * et un jeu y ajoute ses sections plutôt que d'en écrire une copie qui ne suivrait plus la fiche commune
 * ([ADR 0632](../../../docs/adr/0632-un-jeu-fournit-des-morceaux-de-la-fiche-commune-d-un-deck-pas-toute-sa-fiche.md),
 * [ADR 0634](../../../docs/adr/0634-la-fiche-commune-d-un-deck-recoit-les-morceaux-d-un-jeu-par-un-contrat-optionnel.md)).
 * Les morceaux sont rendus au serveur, dans la page
 * ([ADR 0633](../../../docs/adr/0633-l-analyse-d-un-deck-cyberpunk-se-dessine-sur-le-serveur.md)).
 *
 * <a id="emplacements"></a>
 * ## Des emplacements fermés
 *
 * Les clefs de {@see templates()} sont les valeurs de {@see \App\Core\Deck\Sheet\DeckSheetSlot} ; une autre clef est
 * une erreur de programmation, levée par {@see \App\Core\Deck\Service\DeckSheetService::pieces()}. Un emplacement
 * absent garde ce que la fiche commune y rend.
 *
 * <a id="sans-fournisseur"></a>
 * ## Sans fournisseur, la fiche ne bouge pas
 *
 * Un jeu qui n'implémente pas ce contrat n'est pas en défaut : sa fiche rend exactement ce qu'elle rendait, à l'octet.
 *
 * <a id="core-ne-lit-pas"></a>
 * ## Le Core transporte, il ne lit pas
 *
 * Chaque gabarit est inclus tel quel, isolé du reste de la page : il reçoit `deck`, `game` et le contexte du
 * fournisseur, rien d'autre — la forme de {@see DeckBuilderInterface} `#core-ne-lit-pas`.
 */
#[AutoconfigureTag('app.deck_sheet')]
interface DeckSheetInterface
{
    /** Ce jeu dépose-t-il des morceaux dans la fiche d'un deck ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Le gabarit Twig de chaque emplacement que ce jeu remplit, clefé par la valeur de
     * {@see \App\Core\Deck\Sheet\DeckSheetSlot} ; un tableau vide ne remplit rien.
     *
     * @return array<string, string>
     */
    public function templates(): array;

    /**
     * Les variables de ces gabarits pour ce deck, communes à tous ses morceaux, passées à côté de `deck` et de `game`,
     * que le contrôleur pose et qu'une clef de même nom ne remplace pas.
     *
     * @return array<string, mixed>
     */
    public function context(Deck $deck): array;
}
