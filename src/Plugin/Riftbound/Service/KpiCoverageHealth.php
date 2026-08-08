<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

use App\Core\Health\HealthCheck;

/**
 * Combien de mécaniques du vocabulaire fermé un KPI lit réellement — la ligne qui manquait.
 *
 * Le sujet est celui de `riftbound:kpi:coverage` : entre un artefact qui représente une
 * mécanique et un KPI qui la lit, il y a une couture, et `Empower` y a passé une édition
 * entière (46 cartes, `attackUplift` répondant 0,000). Écarter une mécanique est permis ;
 * l'écarter **en silence** ne l'est pas — et un rapport qu'il faut penser à lancer est une
 * forme de silence, la même que celle d'un test qu'on ne lance jamais.
 *
 * **Rien n'est calculé ici.** Le journal `var/kpi-coverage.json` est écrit à chaque passage de
 * la commande ; ce service le lit. Recompter demanderait d'analyser les 34 decks et de balayer
 * les 1 180 artefacts à chaque affichage de l'accueil.
 *
 * Conséquence assumée : **le chiffre est daté**, et il le dit. Une couverture affichée sans sa
 * date laisserait croire qu'elle vaut pour le code d'aujourd'hui.
 */
final readonly class KpiCoverageHealth
{
    public function __construct(private string $journalPath)
    {
    }

    /**
     * @return HealthCheck[]
     */
    public function checks(): array
    {
        $command = 'php bin/console riftbound:kpi:coverage';
        $journal = $this->readJournal();

        // Absent = jamais mesuré ici, ce qui est le cas nominal d'un clone frais (`var/`
        // n'est pas versionné). §14.3 : la commande exacte, pas une ligne vide.
        if ($journal === null) {
            return [new HealthCheck('KPI coverage', 'never measured', HealthCheck::ERROR, command: $command)];
        }

        $mechanics = (int) ($journal['mechanics'] ?? 0);
        if ($mechanics === 0) {
            return [new HealthCheck('KPI coverage', 'unreadable', HealthCheck::ERROR, command: $command)];
        }

        $setAside = (int) ($journal['setAside'] ?? 0);
        $read = (int) ($journal['read'] ?? 0);

        // Le dénominateur est **ce qui est lisible**, pas les 114 entrées : 13 mécaniques
        // n'apparaissent dans aucun artefact, et les compter comme non lues reprocherait à un
        // KPI de ne pas lire ce que le corpus ne contient pas. 17 / 101 est le rapport que la
        // commande imprime elle-même en pied de tableau.
        return [new HealthCheck(
            'Mechanics read by a KPI',
            $read . ' / ' . ($read + $setAside) . $this->measuredOn($journal),
            // Un écart connu et documenté n'est pas une panne : 86 mécaniques sont écartées
            // avec leur ligne dans `limits.md#mecaniques-ecartees`. L'avertissement dit qu'il
            // reste du travail nommé, pas que quelque chose est cassé.
            $setAside === 0 ? HealthCheck::OK : HealthCheck::WARNING,
            command: $setAside === 0 ? null : $command,
        )];
    }

    /** @param array<string, mixed> $journal */
    private function measuredOn(array $journal): string
    {
        $generatedAt = $journal['generatedAt'] ?? null;

        return \is_string($generatedAt)
            ? ' · ' . substr(str_replace('T', ' ', $generatedAt), 0, 10)
            : '';
    }

    /** @return array<string, mixed>|null */
    private function readJournal(): ?array
    {
        if (!is_file($this->journalPath)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($this->journalPath), true);

        return \is_array($decoded) ? $decoded : [];
    }
}
