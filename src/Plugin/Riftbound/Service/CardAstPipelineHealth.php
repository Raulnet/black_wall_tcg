<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

use App\Core\Health\HealthCheck;

/**
 * L'état de la chaîne CardAst pour l'écran d'accueil (`getdesign.md` §8.4).
 *
 * **N'implémente plus `PipelineHealthInterface`** : c'est `RiftboundPipelineHealth` qui le
 * fait et qui compose cette classe avec `KpiCoverageHealth`. Un plugin n'expose qu'une
 * implémentation du contrat, sans quoi le service locator par slug que l'interface annonce
 * n'aurait plus de clef — et l'autowiring cesserait de trancher dès la deuxième.
 *
 * **Tout vient du journal que `riftbound:ast:generate` écrit à chaque exécution**
 * (`var/cardast-run.json`) : cartes lues, artefacts écrits, capacités totales et résolues,
 * cartes abandonnées, ids en double, rejets silencieux. C'est le seul endroit qui connaisse
 * le résultat réel du dernier passage — le recompter en parcourant les 1 180 artefacts
 * donnerait un chiffre différent (il compterait les artefacts périmés d'un passage
 * précédent) et coûterait 1 180 lectures de fichier par affichage de l'accueil.
 *
 * Aucun chiffre n'est estimé ni arrondi vers le haut : §8.4 veut de l'état réel, et un
 * indicateur de santé optimiste est pire qu'aucun indicateur.
 */
final readonly class CardAstPipelineHealth
{
    public function __construct(
        private string $runJournalPath,
        private string $cardAstDir,
    ) {
    }

    /**
     * @return HealthCheck[]
     */
    public function checks(): array
    {
        $journal = $this->readJournal();

        if ($journal === null) {
            // Artefacts absents = erreur de configuration attendue sur un clone frais
            // (les CardAst ne sont pas versionnés), pas une panne : §14.3 impose la
            // commande exacte plutôt qu'une page vide.
            return [new HealthCheck(
                'CardAst corpus',
                'never generated',
                HealthCheck::ERROR,
                command: 'php bin/console riftbound:ast:generate',
            )];
        }

        return array_values(array_filter([
            $this->abilityResolution($journal),
            $this->artifactCoverage($journal),
            $this->schemaVersion(),
            $this->rejections($journal),
            $this->lastRun($journal),
        ]));
    }

    /**
     * Le chiffre qui compte : la part des capacités que la grammaire a su construire
     * entièrement. Le corpus est à 100 %, donc cette ligne est un garde-fou — elle vire à
     * l'avertissement au premier fragment perdu.
     *
     * @param array<string, mixed> $journal
     */
    private function abilityResolution(array $journal): ?HealthCheck
    {
        $abilities = $journal['abilities'] ?? null;
        if (!is_array($abilities) || ($abilities['total'] ?? 0) === 0) {
            return null;
        }

        $total = (int) $abilities['total'];
        $resolved = (int) ($abilities['fullyResolved'] ?? 0);

        return new HealthCheck(
            'Abilities fully resolved',
            $resolved . ' / ' . $total,
            $resolved === $total ? HealthCheck::OK : HealthCheck::WARNING,
            command: $resolved === $total ? null : 'php bin/console app:riftbound:cards:report-unparsed',
        );
    }

    /**
     * Un artefact par carte lue. Un écart signale un passage partiel (`--card-id`) ou une
     * carte abandonnée — dans les deux cas le corpus affiché n'est pas celui du code.
     *
     * @param array<string, mixed> $journal
     */
    private function artifactCoverage(array $journal): HealthCheck
    {
        $read = (int) ($journal['cardsRead'] ?? 0);
        $written = (int) ($journal['artifactWrites'] ?? 0);
        $partial = (bool) ($journal['partial'] ?? false);

        return new HealthCheck(
            'Artifacts written',
            $written . ' / ' . $read,
            $written === $read && !$partial ? HealthCheck::OK : HealthCheck::WARNING,
            command: $written === $read && !$partial ? null : 'php bin/console riftbound:ast:generate',
        );
    }

    /**
     * Lu sur un artefact réel plutôt que sur le schéma : ce qui intéresse ici est la version
     * avec laquelle le corpus **a été généré**, pas celle que le code sait produire — c'est
     * l'écart entre les deux qui rend une analyse périmée.
     */
    private function schemaVersion(): ?HealthCheck
    {
        $artifacts = glob($this->cardAstDir . '/*.json') ?: [];
        if ($artifacts === []) {
            return null;
        }

        $artifact = $this->decode((string) reset($artifacts));
        $version = $artifact['schemaVersion'] ?? null;

        if (!is_string($version) && !is_float($version) && !is_int($version)) {
            return null;
        }

        return new HealthCheck('CardAst schemaVersion', (string) $version);
    }

    /**
     * Tout ce que le passage a laissé de côté, en une ligne : cartes abandonnées, ids en
     * double, clauses consommées sans être représentées. Ces trois-là n'apparaissent nulle
     * part ailleurs dans l'interface — c'est précisément pour ça que l'accueil les montre.
     *
     * @param array<string, mixed> $journal
     */
    private function rejections(array $journal): HealthCheck
    {
        $dropped = count($journal['skipped'] ?? [])
            + count($journal['duplicateCardIds'] ?? [])
            + count($journal['silentDiscards'] ?? []);

        return new HealthCheck(
            'Skipped, duplicated or discarded',
            (string) $dropped,
            $dropped === 0 ? HealthCheck::OK : HealthCheck::WARNING,
            command: $dropped === 0 ? null : 'make ast-gaps',
        );
    }

    /** @param array<string, mixed> $journal */
    private function lastRun(array $journal): ?HealthCheck
    {
        $generatedAt = $journal['generatedAt'] ?? null;

        return is_string($generatedAt)
            ? new HealthCheck('Last generation', substr(str_replace('T', ' ', $generatedAt), 0, 16))
            : null;
    }

    /** @return array<string, mixed>|null null quand le pipeline n'a jamais tourné ici */
    private function readJournal(): ?array
    {
        return is_file($this->runJournalPath) ? $this->decode($this->runJournalPath) : null;
    }

    /**
     * Un journal illisible est traité comme un journal absent : l'accueil doit s'afficher
     * quoi qu'il arrive, il n'est le bon endroit ni pour lever ni pour diagnostiquer.
     *
     * @return array<string, mixed>
     */
    private function decode(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }
}
