<?php

declare(strict_types=1);

namespace App\Core\Deck\Service;

use App\Core\Contract\DeckSheetInterface;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Sheet\DeckSheetSlot;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique des morceaux de la fiche d'un deck : il trouve le plugin d'un jeu qui en dépose — la
 * forme exacte de `DeckBuilderService` (ADR 0634).
 *
 * **Deux réponses distinctes** : `pieces()` rend `null` quand le jeu ne dépose rien — la fiche commune reste telle
 * quelle —, et les morceaux du fournisseur sinon, même vides.
 *
 * **Deux fournisseurs pour un même jeu : le premier répond**, en silence — ce que font les autres services de contrat
 * optionnel.
 */
final readonly class DeckSheetService
{
    /**
     * @param iterable<DeckSheetInterface> $providers un par jeu qui dépose des morceaux, tagué par l'`AutoconfigureTag`
     *                                                du contrat
     */
    public function __construct(
        #[AutowireIterator('app.deck_sheet')]
        private iterable $providers,
    ) {
    }

    /** Ce jeu dépose-t-il des morceaux dans la fiche d'un deck ? */
    public function supports(?Game $game): bool
    {
        return $this->provider($game) !== null;
    }

    /** Le fournisseur de morceaux de ce jeu, ou `null` : ce jeu n'en dépose pas. */
    public function provider(?Game $game): ?DeckSheetInterface
    {
        if ($game === null) {
            return null;
        }

        foreach ($this->providers as $provider) {
            if ($provider->supports($game)) {
                return $provider;
            }
        }

        return null;
    }

    /**
     * Les morceaux de la fiche de ce deck, ou `null` quand son jeu n'en dépose pas.
     *
     * @return array{templates: array<string, string>, context: array<string, mixed>}|null
     *
     * @throws \LogicException quand un fournisseur nomme un emplacement que la fiche n'a pas
     */
    public function pieces(Deck $deck): ?array
    {
        $provider = $this->provider($deck->getGame());
        if ($provider === null) {
            return null;
        }

        $templates = $provider->templates();
        foreach (array_keys($templates) as $slot) {
            if (DeckSheetSlot::tryFrom($slot) === null) {
                throw new \LogicException(sprintf(
                    '%s names the slot "%s", which the deck sheet does not have.',
                    $provider::class,
                    $slot,
                ));
            }
        }

        return ['templates' => $templates, 'context' => $provider->context($deck)];
    }
}
