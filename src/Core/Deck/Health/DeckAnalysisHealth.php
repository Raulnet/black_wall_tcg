<?php

declare(strict_types=1);

namespace App\Core\Deck\Health;

use App\Core\Deck\Baseline\CorpusBaselineStore;
use App\Core\Deck\Query\DeckListFilter;
use App\Core\Health\HealthCheck;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Ce que l'accueil doit dire de l'**analyse de deck**, à côté de ce que le plugin dit de sa
 * chaîne CardAst (`getdesign.md` §8.4).
 *
 * Deux sources, un seul sujet : *les chiffres publiés sont-ils encore ceux du code ?*
 *
 * - les `DeckAnalyse` stockées, via `DeckAnalysisFreshness` ;
 * - la **ligne de base du corpus**, ce fichier suivi dans git dont `CorpusBaselineStore`
 *   explique qu'il existe pour transformer une dérive silencieuse en diff. Encore faut-il que
 *   quelqu'un le régénère — un 35ᵉ deck importé rend la distribution fausse sans rien
 *   allumer nulle part, et c'est cette ligne-ci qui l'allume.
 *
 * Le service est du Core et le reste : `DeckAnalyse`, la ligne de base et le corpus de decks
 * sont des notions du Core (`docs/DECK_ANALYSE.md`). Il ne nomme aucun jeu et ne lit aucune
 * règle — ce qu'un jeu apporte est un slug et une version d'algorithme.
 */
final readonly class DeckAnalysisHealth
{
    public function __construct(
        private CorpusBaselineStore $baselines,
        private DeckRepository $decks,
        private GameRepository $games,
        private UrlGeneratorInterface $urls,
    ) {
    }

    /**
     * Le relevé est **passé**, pas refait : l'appelant l'affiche aussi dans sa barre de
     * compteurs, et deux relevés dans un même rendu risqueraient d'afficher deux chiffres
     * différents pour la même chose.
     *
     * @return HealthCheck[]
     */
    public function checks(DeckAnalysisSurvey $survey): array
    {
        return array_values(array_filter([
            $this->analyses($survey),
            ...$this->baselines($survey),
        ]));
    }

    /**
     * « 34 / 34 » plutôt que « 0 périmées » : un dénominateur dit aussi que le corpus n'a pas
     * rétréci, ce qu'un compteur de défauts à zéro ne dit pas.
     */
    private function analyses(DeckAnalysisSurvey $survey): ?HealthCheck
    {
        if ($survey->deckCount === 0) {
            return null;
        }

        $outdated = $survey->outdatedCount();

        return new HealthCheck(
            'Analyses on algorithm ' . $survey->versionLabel(),
            $survey->upToDateCount() . ' / ' . $survey->deckCount,
            $outdated === 0 ? HealthCheck::OK : HealthCheck::WARNING,
            // §8.4 : « 3 analyses périmées » doit mener à ces trois decks, pas à la liste
            // entière qu'il faudrait ensuite trier soi-même.
            url: $outdated === 0 ? null : $this->urls->generate('app_deck_index', [
                'analysis' => DeckListFilter::ANALYSIS_OUTDATED,
                'game' => 0,
            ]),
            command: $outdated === 0 ? null : 'php bin/console app:deck:analyse',
        );
    }

    /**
     * Une ligne par jeu **qui a des decks** : un jeu chargé en règlement seul n'a pas de
     * ligne de base manquante, il n'a pas de corpus.
     *
     * @return HealthCheck[]
     */
    private function baselines(DeckAnalysisSurvey $survey): array
    {
        $deckCounts = $this->decks->countGroupedByGame();
        $checks = [];

        foreach ($this->games->findAllOrderedByName() as $game) {
            $slug = $game->getSlug();
            $deckCount = $deckCounts[(int) $game->getId()] ?? 0;

            if ($slug === null || $deckCount === 0) {
                continue;
            }

            $checks[] = $this->baseline($slug, $deckCount, $survey->expectedVersions[$slug] ?? null);
        }

        return $checks;
    }

    /**
     * Deux dérives possibles, et elles ne se disent pas pareil : la ligne de base ne couvre
     * plus tout le corpus (un deck a été importé depuis), ou elle a été produite par un autre
     * algorithme (le code a bougé depuis). La seconde est la plus traître — les quantiles
     * restent plausibles.
     */
    private function baseline(string $slug, int $deckCount, ?string $expectedVersion): HealthCheck
    {
        $label = 'Corpus baseline · ' . $slug;
        $command = 'php bin/console app:deck:baseline --game=' . $slug;

        // Un fichier illisible est traité comme une absence, même raison que pour le journal
        // CardAst : l'accueil doit s'afficher quoi qu'il arrive, il n'est le bon endroit ni
        // pour lever ni pour diagnostiquer — et la commande à lancer est la même.
        try {
            $baseline = $this->baselines->load($slug);
        } catch (\InvalidArgumentException) {
            return new HealthCheck($label, 'unreadable', HealthCheck::ERROR, command: $command);
        }

        if ($baseline === null) {
            return new HealthCheck($label, 'never generated', HealthCheck::ERROR, command: $command);
        }

        $covered = $baseline->deckCount();
        $drifted = $covered !== $deckCount
            || ($expectedVersion !== null && $expectedVersion !== $baseline->algorithmVersion);

        return new HealthCheck(
            $label,
            $covered . ' / ' . $deckCount . ' decks · ' . $baseline->algorithmVersion,
            $drifted ? HealthCheck::WARNING : HealthCheck::OK,
            command: $drifted ? $command : null,
        );
    }
}
