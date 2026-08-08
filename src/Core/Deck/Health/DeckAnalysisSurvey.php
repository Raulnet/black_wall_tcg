<?php

declare(strict_types=1);

namespace App\Core\Deck\Health;

/**
 * L'état des analyses de deck du corpus, à un instant donné.
 *
 * **Trois états, pas deux.** L'accueil comptait jusqu'ici « analysés / total », ce qui range
 * dans la même case un deck jamais analysé et un deck analysé par une version antérieure de
 * l'algorithme. Les deux demandent la même commande mais ne disent pas la même chose : le
 * premier est un travail qui n'a pas commencé, le second est un **chiffre publié qui n'est
 * plus celui du code**, et c'est précisément l'accident que `roadmap.md` §0.2 raconte (le
 * `mightUplift` de Jayce passé de +0,357 à +0,500 sans qu'un test rougisse).
 *
 * Une analyse est périmée pour deux raisons indépendantes, gardées distinctes parce qu'elles
 * n'ont pas la même cause : l'**algorithme** a bougé (le code), ou la **révision du deck** a
 * bougé (la liste). Les mélanger ferait dire « analyse périmée » sans dire de quel côté.
 */
final readonly class DeckAnalysisSurvey
{
    /**
     * @param int[]                 $unanalysedDeckIds decks sans aucune analyse
     * @param int[]                 $staleDeckIds      analyse présente mais dépassée
     * @param array<string, string> $expectedVersions  slug du jeu => version d'algorithme
     *                                                 que son analyseur produit aujourd'hui
     */
    public function __construct(
        public int $deckCount,
        public array $unanalysedDeckIds,
        public array $staleDeckIds,
        public array $expectedVersions,
    ) {
    }

    /** Decks dont l'analyse est celle du code, sur la liste courante. */
    public function upToDateCount(): int
    {
        return $this->deckCount - \count($this->unanalysedDeckIds) - \count($this->staleDeckIds);
    }

    /**
     * Les decks qu'un lien « N à recalculer » doit montrer : les deux natures ensemble,
     * puisque la commande à lancer est la même.
     *
     * @return int[]
     */
    public function outdatedDeckIds(): array
    {
        return array_values(array_unique([...$this->unanalysedDeckIds, ...$this->staleDeckIds]));
    }

    public function outdatedCount(): int
    {
        return \count($this->outdatedDeckIds());
    }

    /**
     * Les versions d'algorithme en une chaîne lisible — `3.4`, ou `riftbound 3.4 · autre 1.0`
     * dès qu'il y en a plusieurs, parce qu'une seule ne voudrait alors plus rien dire.
     */
    public function versionLabel(): string
    {
        if ($this->expectedVersions === []) {
            return '—';
        }

        // `array_values()` et non `reset()` : la propriété est en lecture seule, et `reset()`
        // prend son argument par référence — ce qui échoue à l'exécution, pas à l'analyse.
        if (\count($this->expectedVersions) === 1) {
            return array_values($this->expectedVersions)[0];
        }

        $parts = [];
        foreach ($this->expectedVersions as $slug => $version) {
            $parts[] = $slug . ' ' . $version;
        }

        return implode(' · ', $parts);
    }
}
