<?php

declare(strict_types=1);

namespace App\Core\Optimizer\Service;

use App\Core\AI\Entity\AiProfile;
use App\Core\AI\Entity\HeuristicWeight;
use App\Core\AI\Repository\AiProfileRepository;
use App\Core\AI\WeightProvenance;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Optimizer\Entity\HeuristicSnapshot;
use App\Core\Optimizer\Entity\OptimizerRun;
use App\Core\Optimizer\OptimizerOutcome;
use App\Core\Optimizer\OptimizerSettings;
use App\Core\Optimizer\Repository\OptimizerRunRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * **Le premier écrivain de `provenance: measured` que ce dépôt ait jamais eu.**
 *
 * <a id="le-zero-bouge"></a>
 * ## Il fait bouger un zéro que trois documents affirment
 *
 * `.agent/database.md` publie « *6 poids `neutral`, 8 `design`, ZÉRO `measured`* », `.agent/ai.md`
 * le redit, et {@see WeightProvenance::Measured} écrit que c'est « *la seule qui n'ait aucun
 * producteur aujourd'hui* ». Un test l'affirme, et il **doit rougir** le jour où cette classe
 * tourne — c'était écrit comme la bonne nouvelle.
 *
 * Ce que ça engage est plus lourd qu'une ligne de plus : la colonne certifie qu'un nombre a été
 * réglé contre un taux de victoire, donc écrire ici sans run serait exactement le seuil choisi que
 * la colonne existe pour rendre visible. La méthode ne prend pas de vecteur nu : elle prend un
 * {@see OptimizerOutcome} et les réglages qui l'ont produit, et écrit les deux **ensemble**.
 *
 * <a id="il-nefface-pas-les-derives"></a>
 * ## Il n'entre PAS en conflit avec `{jeu}:ai:profiles:import`, et c'est vérifié
 *
 * L'import est idempotent et « *retire les poids qu'un profil ne déclare plus* », ce qui inquiète à
 * la première lecture : un profil `measured` écrit ici survivrait-il au prochain `make db` ? **Oui**,
 * et par construction — l'import boucle sur `DesignedProfiles::all()`, donc il ne touche que les cinq
 * profils qu'il déclare et n'en supprime aucun autre. Un run n'est pas dérivé d'un fichier de code ;
 * il est dérivé d'une **mesure**, et une mesure ne se reconstruit pas à chaque `make db`.
 *
 * <a id="ecrase-plutot-que-duplique"></a>
 * ## Un run de même nom ÉCRASE le précédent
 *
 * C'est la stance de l'import et celle de `riftbound:playbook:derive` : ce qui est dérivé se
 * reconstruit, et deux profils de même nom rendraient ambigu ce qu'une partie a joué
 * (`game_session_seats.behaviour`). Le run, lui, garde sa graine et ses générations, donc rejouer le
 * même nom avec la même graine rend le même vecteur — et avec une autre graine, le remplace en le
 * disant.
 */
final readonly class WeightUpdater
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private AiProfileRepository $profiles,
        private OptimizerRunRepository $runs,
    ) {
    }

    /**
     * Écrit le run, sa courbe, et le profil `measured` que son meilleur vecteur définit.
     *
     * **L'ordre compte** : le profil est écrit avant que le run ne le cite, sinon la référence
     * serait posée sur une entité que le `flush()` n'a pas encore vue — et Doctrine la résoudrait
     * peut-être, ce qui est pire qu'un refus puisque ça marcherait par accident.
     */
    public function apply(
        Game $game,
        string $name,
        OptimizerSettings $settings,
        OptimizerOutcome $outcome,
        Deck $deckOne,
        Deck $deckTwo,
        float $seconds,
    ): OptimizerRun {
        $best = $outcome->best();

        $profile = $this->profiles->findNamed($game, $name) ?? new AiProfile();
        $profile
            ->setGame($game)
            ->setName($name)
            ->setLabel(sprintf('Mesuré — %s', $name))
            // L'aveu vit dans la DESCRIPTION, à côté de la provenance de chaque poids, exactement
            // comme pour les quatre profils de conception : l'écran de création le rend sans avoir
            // à savoir ce qu'est une provenance. Ce qu'il dit ici est ce qui BORNE la mesure —
            // contre quelle paire, sur combien de parties, avec quelle graine.
            ->setDescription(sprintf(
                'Profil MESURÉ par `%s` (graine %d, %d individus × %d générations × %d graines) : '
                . 'taux de victoire %.4f pour le siège 0 contre « %s », sur les graines du run. '
                . 'Ce n’est PAS un verdict sur le jeu — une mesure CPU vs CPU est d’abord une mesure '
                . 'de ce que le corpus laisse jouer, donc ce vecteur est réglé contre CETTE paire et '
                . 'contre elle seule.',
                $name,
                $settings->seed,
                $settings->population,
                $settings->generations,
                $settings->seedsPerCandidate,
                $best->fitness(),
                $deckTwo->getName() ?? 'l’adversaire',
            ))
        ;
        $this->entityManager->persist($profile);

        $this->writeWeights($game, $profile, $best->weights);

        $run = $this->runs->findNamed($game, $name) ?? new OptimizerRun();
        $run
            ->setGame($game)
            ->setName($name)
            ->setSeed($settings->seed)
            ->setPopulation($settings->population)
            ->setGenerations($settings->generations)
            ->setSeedsPerCandidate($settings->seedsPerCandidate)
            ->setBestFitness($best->fitness())
            ->setDeckOne($deckOne)
            ->setDeckTwo($deckTwo)
            ->setDeckOneName($deckOne->getName() ?? '')
            ->setDeckTwoName($deckTwo->getName() ?? '')
            ->setProfile($profile)
            ->setRanAt(new \DateTimeImmutable())
            ->setSeconds($seconds)
        ;
        $this->entityManager->persist($run);

        $this->writeCurve($run, $outcome);

        $this->entityManager->flush();

        return $run;
    }

    /**
     * Le vecteur, **une ligne par lecture** — la forme que `HeuristicWeight`
     * `#pourquoi-une-ligne-par-lecture` impose, et la seule qui permette de compter les poids
     * réellement mesurés.
     *
     * Les lectures qu'un run ne pondère pas sont **retirées** et jamais laissées : un poids qui
     * survivrait à sa mesure se lirait comme un poids courant, le défaut que
     * `riftbound:playbook:derive` a payé une fois.
     *
     * @param array<string, float> $weights
     */
    private function writeWeights(Game $game, AiProfile $profile, array $weights): void
    {
        $existing = [];
        foreach ($profile->getWeights() as $weight) {
            $feature = $weight->getFeature();
            if ($feature !== null) {
                $existing[$feature] = $weight;
            }
        }

        foreach ($weights as $feature => $value) {
            $row = $existing[$feature] ?? new HeuristicWeight();
            $row
                ->setGame($game)
                ->setFeature($feature)
                ->setWeight($value)
                // LA ligne du chantier. Elle n'est écrite nulle part ailleurs dans ce dépôt.
                ->setProvenance(WeightProvenance::Measured)
            ;
            $profile->addWeight($row);
            $this->entityManager->persist($row);
            unset($existing[$feature]);
        }

        foreach ($existing as $orphan) {
            $profile->removeWeight($orphan);
            $this->entityManager->remove($orphan);
        }
    }

    /**
     * La courbe, une ligne par génération — **remplacée en entier** quand un run est rejoué.
     *
     * Mélanger les générations de deux runs sous le même nom produirait une courbe que ni l'un ni
     * l'autre n'a parcourue, ce qui est pire qu'une courbe absente.
     *
     * <a id="deux-flush"></a>
     * **⚠️ Le retrait est RENDU EFFECTIF avant les insertions, et c'est un défaut trouvé par le
     * test qui rejoue un run.** Doctrine ordonne ses écritures par type — les `INSERT` d'abord, les
     * `DELETE` ensuite — donc un seul `flush()` fait insérer la génération 0 du nouveau run pendant
     * que celle de l'ancien est encore là, et `uniq_heuristic_snapshot_run_generation` refuse.
     *
     * Deux `flush()` sont donc **nécessaires** et non une précaution : c'est le prix de la
     * contrainte d'unicité, qui vaut mieux qu'une courbe silencieusement dédoublée. Le second est
     * celui de {@see self::apply()}, qui reste le seul à écrire le run et son profil ensemble.
     */
    private function writeCurve(OptimizerRun $run, OptimizerOutcome $outcome): void
    {
        $stale = $run->getSnapshots()->toArray();
        if ($stale !== []) {
            foreach ($stale as $snapshot) {
                $this->entityManager->remove($snapshot);
            }
            $run->getSnapshots()->clear();
            $this->entityManager->flush();
        }

        foreach ($outcome->generations as $generation => $candidate) {
            $snapshot = (new HeuristicSnapshot())
                ->setGeneration($generation)
                ->setWeights($candidate->weights)
                ->setWins($candidate->wins)
                ->setMatches($candidate->matches)
                ->setAverageTurns($candidate->averageTurns)
                ->setSeeds($candidate->seeds)
            ;
            $run->addSnapshot($snapshot);
            $this->entityManager->persist($snapshot);
        }
    }
}
