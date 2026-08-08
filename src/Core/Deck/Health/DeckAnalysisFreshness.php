<?php

declare(strict_types=1);

namespace App\Core\Deck\Health;

use App\Core\Contract\DeckAnalyseInterface;
use App\Repository\DeckAnalyseRepository;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Répond à « quelles analyses ne sont plus celles du code ? », et à rien d'autre.
 *
 * Le service est **générique**, comme `app:deck:analyse` et pour la même raison : ce qui est
 * spécifique à un jeu est la valeur de `algorithmVersion()`, pas la comparaison. Le Core lit
 * la version que l'analyseur du jeu produit aujourd'hui et la confronte à celle stockée — il
 * ne l'interprète jamais, conformément au contrat de `DeckAnalyseInterface` qui en fait une
 * chaîne opaque appartenant au plugin.
 *
 * **Il n'ordonne pas les versions.** `3.4` n'est ni « après » ni « avant » `3.10` pour le
 * Core : la seule question posable est *identique ou non*. Un deck analysé par une version
 * plus récente que celle du code — cas d'un retour en arrière — est donc lui aussi signalé, ce
 * qui est correct : son chiffre publié n'est pas reproductible avec le code présent.
 */
final readonly class DeckAnalysisFreshness
{
    /**
     * @param iterable<DeckAnalyseInterface> $analysers un par jeu, taggés par
     *                                                  l'`AutoconfigureTag` de l'interface
     */
    public function __construct(
        private DeckRepository $decks,
        private DeckAnalyseRepository $analyses,
        private GameRepository $games,
        #[AutowireIterator('app.deck_analyse')]
        private iterable $analysers,
    ) {
    }

    public function survey(): DeckAnalysisSurvey
    {
        $expected = $this->expectedVersions();
        $slugByDeck = $this->decks->gameSlugByDeckId();
        $unanalysed = $slugByDeck;
        $stale = [];

        foreach ($this->analyses->latestPerDeck() as $row) {
            unset($unanalysed[$row['deckId']]);

            if ($this->isStale($row, $expected)) {
                $stale[] = $row['deckId'];
            }
        }

        return new DeckAnalysisSurvey(
            \count($slugByDeck),
            array_keys($unanalysed),
            $stale,
            $expected,
        );
    }

    /**
     * Deux causes, testées séparément parce qu'elles se produisent séparément.
     *
     * `analysedRevision` à `null` n'est **pas** traité comme périmé : la colonne est arrivée
     * après les premières analyses, et « je n'ai pas noté la révision » ne prouve pas qu'elle
     * a changé. Le supposer ferait clignoter tout le corpus au premier déploiement, ce qui est
     * la meilleure façon de rendre un indicateur ignoré.
     *
     * Un jeu sans analyseur (`expected` sans son slug) n'est pas jugeable : rien ne dit ce que
     * son analyse devrait porter, donc on ne dit rien.
     *
     * @param array{deckId:int, gameSlug:string, deckRevision:int, analysedRevision:?int,
     *              algorithmVersion:string} $row
     * @param array<string, string>          $expected
     */
    private function isStale(array $row, array $expected): bool
    {
        $expectedVersion = $expected[$row['gameSlug']] ?? null;

        if ($expectedVersion !== null && $expectedVersion !== $row['algorithmVersion']) {
            return true;
        }

        return $row['analysedRevision'] !== null && $row['analysedRevision'] !== $row['deckRevision'];
    }

    /**
     * La version que chaque jeu **produirait** si on relançait l'analyse maintenant.
     *
     * @return array<string, string> slug du jeu => version d'algorithme
     */
    private function expectedVersions(): array
    {
        $versions = [];

        foreach ($this->games->findAllOrderedByName() as $game) {
            $slug = $game->getSlug();
            if ($slug === null) {
                continue;
            }

            foreach ($this->analysers as $analyser) {
                if ($analyser->supports($game)) {
                    $versions[$slug] = $analyser->algorithmVersion();

                    break;
                }
            }
        }

        return $versions;
    }
}
