<?php

declare(strict_types=1);

namespace App\Core\Session\Service;

use App\Core\Contract\DeckLegalityInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Deck\Service\DeckLegalityService;
use App\Core\Game\Entity\Game;
use App\Repository\DeckCardRepository;
use App\Repository\DeckRepository;
use App\User\Entity\User;

/**
 * Les decks d'un jeu qu'un compte peut présenter à la création d'une partie : les siens ou les listes importées, et
 * seulement ceux dont la checklist de construction n'a aucune ligne `fail` — one-piece E6/4.1.
 *
 * **Le Core ne juge rien** : la checklist est celle du plugin (`DeckLegalityInterface`, ADR 0194), une ligne `open`
 * n'exclut pas un deck (elle dit « aucune règle ne fonde ceci », jamais « violé »), et le moteur du jeu refuse de
 * toute façon un deck illégal à `POST /api/sessions`. Ce que ce service évite est de faire choisir un deck que la
 * route refusera.
 *
 * **Deux réponses distinctes** : `null` quand le jeu n'a pas de fournisseur de légalité — « ce jeu ne sait pas
 * juger » n'est pas « aucun deck n'est légal » —, la liste sinon, éventuellement vide.
 *
 * **Quel écran s'en sert est le choix du gabarit du jeu**, pas celui de ce service : l'écran de création rend la
 * liste entière par défaut (Riftbound, inchangé), et le gabarit propre à un jeu peut rendre celle-ci. Voir la fiche
 * `docs/tasks/one-piece/E6-plateau/4.1-creer-une-partie-one-piece-a-l-ecran.md#questions-pour-raulnet`.
 */
final readonly class PlayableDecks
{
    public function __construct(
        private DeckRepository $decks,
        private DeckCardRepository $deckCards,
        private DeckLegalityService $legality,
    ) {
    }

    /** @return list<Deck>|null `null` : ce jeu ne sait pas juger la construction d'un deck */
    public function of(Game $game, ?User $viewer): ?array
    {
        $provider = $this->legality->provider($game);
        if ($provider === null) {
            return null;
        }

        return array_values(array_filter(
            $this->decks->findByGameOrderedByName($game),
            fn (Deck $deck): bool => $this->reachable($deck, $viewer) && $this->legal($deck, $provider),
        ));
    }

    /** Une liste importée est à tous ; un brouillon n'est qu'à son propriétaire. */
    private function reachable(Deck $deck, ?User $viewer): bool
    {
        if ($deck->isImported()) {
            return true;
        }

        $owner = $deck->getOwner();

        return $viewer !== null && $owner !== null && $owner->getId() === $viewer->getId();
    }

    private function legal(Deck $deck, DeckLegalityInterface $provider): bool
    {
        foreach ($provider->checks($deck, $this->deckCards->findByDeckGroupedBySection($deck)) as $check) {
            if ($check->status === LegalityCheck::FAIL) {
                return false;
            }
        }

        return true;
    }
}
