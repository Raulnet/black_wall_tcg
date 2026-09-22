<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

use App\Core\Health\HealthBreakdown;
use App\Core\Health\HealthBreakdownRow;

/**
 * Pourquoi le moteur refuse 1 036 cartes sur 1 180 — motif par motif, sur l'accueil.
 *
 * Le sujet est celui de `riftbound:effects:coverage` : `ast-gaps` surveille ce que la grammaire
 * perd en ENTRANT dans les artefacts, cette commande ce que le moteur perd en SORTANT. Son
 * second tableau est **celui qui dit quoi écrire ensuite** — un motif à 52 cartes qu'un seul
 * producteur referme ne vaut pas un motif à 308 qui demande six tranches —, et il ne se lisait
 * que dans un terminal.
 *
 * <a id="un-lecteur-enfin"></a>
 * **Rien n'est calculé ici.** `riftbound:effects:coverage` écrit `var/effects-coverage-run.json`
 * à **chaque** passage, avec la mention explicite « un écran lit une mesure, il n'en recalcule
 * jamais une » — et **personne ne le lisait** : un journal écrit pour un lecteur qui n'était
 * jamais venu. Ce service est ce lecteur. Recompter demanderait de compiler les 1 180 artefacts
 * à chaque affichage de l'accueil.
 *
 * Conséquence assumée, celle de `KpiCoverageHealth` mot pour mot : **le chiffre est daté**, et
 * il le dit.
 *
 * <a id="lordre-est-celui-du-travail"></a>
 * **L'ORDRE DES LIGNES EST CELUI DES COMPTES, pas celui du journal.** Le journal `ksort()` ses
 * motifs, donc `targeting_effect` (52 cartes) y précède `unsupported_ability` (308) — un ordre
 * alphabétique, c'est-à-dire aucun ordre pour qui lit. §8.4 veut qu'« un état qui se dégrade
 * soit vu sans le chercher » : le tableau range donc par ce qu'il compte, du plus fourni au
 * moins fourni. **Aucun nombre ne bouge** — c'est une permutation de lignes et rien d'autre, et
 * un test tient les deux moitiés (l'ordre, et la somme inchangée à 1 036).
 *
 * Les ex æquo gardent l'ordre du journal (`uasort` est stable depuis PHP 8.0), donc deux
 * passages successifs rendent le même tableau.
 */
final readonly class EffectsCoverageRefusals
{
    /**
     * Les quatre têtes de la sortie console (`headOf()`), et le même format `motif ×N` : deux
     * façons d'abréger la même liste finiraient par ne plus dire la même chose.
     */
    private const HEADS = 4;

    private const COMMAND = 'php bin/console riftbound:effects:coverage';

    /**
     * L'ancre du bloc, servie plutôt que composée du titre (`HealthBreakdown` docblock) — c'est
     * elle que la ligne de santé de la task-50 vise, et les deux bouts vivent donc dans le même
     * plugin.
     */
    public const ANCHOR = 'engine-refusals';

    public function __construct(private string $journalPath)
    {
    }

    /**
     * @return HealthBreakdown[]
     */
    public function breakdowns(): array
    {
        $journal = $this->readJournal();

        // Absent = jamais mesuré ici, ce qui est le cas nominal d'un clone frais (`var/` n'est
        // pas versionné). §14.3 : la commande exacte, jamais une table à moitié inventée.
        if ($journal === null) {
            return [new HealthBreakdown(
                self::ANCHOR,
                'Engine refusals',
                'never measured',
                [],
                self::COMMAND,
            )];
        }

        return [new HealthBreakdown(
            self::ANCHOR,
            'Engine refusals',
            $this->summary($journal),
            $this->rows($journal),
            self::COMMAND,
        )];
    }

    /**
     * La phrase du rapport, et **le mot qui compte est « must go down »** : le nombre de refus
     * est le seul de ce dépôt dont la direction soit écrite, et un motif ne se supprime jamais
     * pour rendre le tableau vert (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`).
     *
     * @param array{totals: array<string, int>, refusals: array<string, array<string, int>>, measuredAt?: mixed} $journal
     */
    private function summary(array $journal): string
    {
        $refused = $journal['totals']['refused'] ?? 0;
        $corpus = $journal['totals']['corpus'] ?? 0;

        return sprintf('%d of %d cards refused — the number must go down', $refused, $corpus)
            . $this->measuredOn($journal);
    }

    /**
     * @param array{totals: array<string, int>, refusals: array<string, array<string, int>>, measuredAt?: mixed} $journal
     *
     * @return list<HealthBreakdownRow>
     */
    private function rows(array $journal): array
    {
        $refusals = $journal['refusals'];

        // `#lordre-est-celui-du-travail` : le journal trie par nom, l'écran par compte.
        uasort($refusals, static fn (array $left, array $right): int => array_sum($right) <=> array_sum($left));

        $rows = [];
        foreach ($refusals as $reason => $details) {
            $rows[] = new HealthBreakdownRow((string) $reason, array_sum($details), $this->headOf($details));
        }

        return $rows;
    }

    /**
     * Les sous-motifs les plus fournis, dans la forme exacte de la commande — le journal les a
     * déjà `arsort()`és, donc l'ordre est celui qu'elle imprime et rien n'est retrié ici.
     *
     * @param array<string, int> $details
     */
    private function headOf(array $details): string
    {
        $head = [];
        foreach (array_slice($details, 0, self::HEADS, true) as $detail => $count) {
            $head[] = sprintf('%s ×%d', $detail, $count);
        }

        return implode(', ', $head);
    }

    /** @param array<string, mixed> $journal */
    private function measuredOn(array $journal): string
    {
        $measuredAt = $journal['measuredAt'] ?? null;

        return \is_string($measuredAt)
            ? ' · ' . substr(str_replace('T', ' ', $measuredAt), 0, 10)
            : '';
    }

    /**
     * <a id="illisible-leve"></a>
     * **Un journal illisible LÈVE, là où `CardAstPipelineHealth` `#decode` le traite comme
     * absent** — et l'écart est délibéré (⚖️ du cadrage de la task-49), parce que les deux ne
     * risquent pas la même chose. Une ligne de santé qui ne sait pas lire son journal écrit
     * « unreadable » dans **sa** cellule et n'affirme rien ; un tableau de répartition qui
     * n'aurait lu que la moitié de ses motifs afficherait des comptes **faux** sans le dire,
     * et un chiffre faux sur l'écran qui dit où l'on en est est pire qu'un écran absent.
     *
     * La conséquence est nommée plutôt que cachée : un `var/effects-coverage-run.json` corrompu
     * fait échouer l'accueil. C'est un fichier qu'une seule commande écrit d'un seul
     * `file_put_contents`, sur un poste de développement ; le rendre silencieux coûterait le
     * contraire de ce que cet écran promet.
     *
     * @return array{totals: array<string, int>, refusals: array<string, array<string, int>>, measuredAt?: mixed}|null
     */
    private function readJournal(): ?array
    {
        if (!is_file($this->journalPath)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($this->journalPath), true);

        if (!\is_array($decoded) || !$this->carriesTotals($decoded) || !$this->carriesRefusals($decoded)) {
            throw new \RuntimeException(sprintf(
                'Le journal de couverture des effets est illisible (%s) — le relancer : %s',
                $this->journalPath,
                self::COMMAND,
            ));
        }

        /** @var array{totals: array<string, int>, refusals: array<string, array<string, int>>, measuredAt?: mixed} $decoded */
        return $decoded;
    }

    /** @param array<mixed> $decoded */
    private function carriesTotals(array $decoded): bool
    {
        $totals = $decoded['totals'] ?? null;

        return \is_array($totals) && \is_int($totals['refused'] ?? null) && \is_int($totals['corpus'] ?? null);
    }

    /**
     * Le motif à motif, jusqu'aux feuilles : un `refusals` dont une entrée ne serait pas une
     * table de comptes rendrait `array_sum()` sur autre chose que des entiers, c'est-à-dire un
     * nombre plausible et faux — exactement ce que `#illisible-leve` refuse.
     *
     * @param array<mixed> $decoded
     */
    private function carriesRefusals(array $decoded): bool
    {
        $refusals = $decoded['refusals'] ?? null;

        if (!\is_array($refusals)) {
            return false;
        }

        foreach ($refusals as $details) {
            if (!\is_array($details) || array_filter($details, is_int(...)) !== $details) {
                return false;
            }
        }

        return true;
    }
}
