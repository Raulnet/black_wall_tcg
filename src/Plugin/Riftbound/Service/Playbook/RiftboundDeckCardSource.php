<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Exception\DeckIndexNotCompiled;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;

/**
 * **Du slug d'un deck à sa liste, en base** (task E2/3.4) — {@see DeckCardSource} sur Doctrine.
 *
 * <a id="slug"></a>
 * **Rien ne stocke le slug d'un deck** : il se redérive de son nom par
 * {@see RiftboundDeckListParser::deckSlugFromName()}, comme le font `RiftboundSeatPolicyResolver` et
 * `RiftboundPlaybookDeriver`. La source lit donc les decks **du jeu Riftbound** (`findByGameOrderedByName`, jamais
 * une requête cross-game) et garde celui dont le nom redonne le slug ; deux decks au même slug sont refusés
 * (`ambiguous_deck`) plutôt que départagés.
 *
 * <a id="sections"></a>
 * **La liste est celle d'une partie, sans `sideboard`** : légende, champion, main deck, champs de bataille et runes.
 * Le sideboard ne se joue qu'entre deux manches d'un Bo3, hors périmètre (§2.2) ; un usage compilé pour une carte qui
 * n'entre jamais en partie serait un usage que personne ne lit. L'identifiant est l'`originId` de la carte, celui des
 * artefacts CardAst et de l'index général.
 */
final readonly class RiftboundDeckCardSource implements DeckCardSource
{
    private const GAME_SLUG = 'riftbound';

    private const SIDEBOARD = 'sideboard';

    public function __construct(
        private GameRepository $games,
        private DeckRepository $decks,
        private RiftboundDeckListParser $names,
    ) {
    }

    public function cardIdsOf(string $slug): ?array
    {
        $game = $this->games->findOneBy(['slug' => self::GAME_SLUG]);
        if (null === $game) {
            return null;
        }
        $matches = [];
        foreach ($this->decks->findByGameOrderedByName($game) as $deck) {
            $name = (string) $deck->getName();
            if ($this->names->deckSlugFromName($name) === $slug) {
                $matches[] = $deck;
            }
        }
        if (\count($matches) > 1) {
            throw DeckIndexNotCompiled::ambiguousDeck(
                $slug,
                array_map(static fn ($deck): string => (string) $deck->getName(), $matches),
            );
        }
        if ([] === $matches) {
            return null;
        }
        $ids = [];
        foreach ($matches[0]->getDeckCards() as $line) {
            $originId = $line->getCard()?->getOriginId();
            if (null !== $originId && self::SIDEBOARD !== $line->getSection()) {
                $ids[$originId] = true;
            }
        }
        $ids = array_map('strval', array_keys($ids));
        sort($ids, \SORT_STRING);

        return $ids;
    }
}
