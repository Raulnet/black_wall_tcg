<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

use App\Core\Health\HealthCheck;

/**
 * Ce que le moteur sait réellement JOUER, en une ligne de la console — 19 / 125 / 1 036.
 *
 * Le bloc « Pipeline health » portait la santé de la chaîne CardAst et la couverture KPI, et
 * **rien** sur le chiffre que chaque tranche du chantier moteur déplace : `ast-gaps` surveille
 * ce que la grammaire perd en ENTRANT dans les artefacts, `riftbound:effects:coverage` ce que
 * le moteur perd en SORTANT — un artefact peut être parfait et le moteur ne rien savoir en
 * faire. Ce chiffre-là ne se lisait que dans un terminal.
 *
 * **Le MÊME journal que `EffectsCoverageRefusals`** (`var/effects-coverage-run.json`) : un seul
 * fichier, deux lecteurs, **jamais deux vérités**. Celui-ci répond « où en est-on », l'autre
 * « de quoi ce chiffre est-il fait » — et la ligne pointe vers le tableau qui le détaille
 * plutôt que de le répéter.
 *
 * <a id="toujours-ok"></a>
 * **LE STATUT EST `ok` DÈS QUE LE JOURNAL EST LISIBLE, quelles que soient les 1 036 refusées.**
 * Ce n'est pas de l'indulgence, c'est ce qu'un avertissement voudrait dire : « quelque chose
 * s'est cassé ». Or rien n'est cassé — un refus est un **backlog mesuré**, chacun nommé par son
 * motif, et son nombre descend tranche après tranche depuis la task-16. Le teindre en orange
 * ferait de l'état normal du chantier une alerte permanente, c'est-à-dire une pastille que
 * personne ne regarde plus le troisième jour.
 *
 * **Et aucun seuil**, ici comme partout : pas de « rouge au-dessus de N refusées ». Un seuil de
 * ce dépôt est mesuré ou n'existe pas (`resources/deck-baseline/`), et « N » ne serait mesuré
 * par rien.
 *
 * Le WARNING reste ce que ses deux voisines en font — `KpiCoverageHealth` le pose sur un écart
 * nommé —, et l'ERROR ce qu'elles en font aussi : « jamais mesuré ici », avec la commande
 * exacte (§14.3). Cette ligne n'a pas d'écart nommé à signaler, donc elle ne connaît que deux
 * états.
 */
final readonly class EffectsCoverageHealth
{
    private const COMMAND = 'php bin/console riftbound:effects:coverage';

    public function __construct(private string $journalPath)
    {
    }

    /**
     * @return HealthCheck[]
     */
    public function checks(): array
    {
        $journal = $this->readJournal();

        // Absent = jamais mesuré ici, le cas nominal d'un clone frais (`var/` n'est pas
        // versionné) — la convention de ses deux voisines, mot pour mot : ERROR et la commande.
        if ($journal === null) {
            return [new HealthCheck('Cards the engine plays', 'never measured', HealthCheck::ERROR, command: self::COMMAND)];
        }

        $totals = $journal['totals'] ?? null;
        if (!\is_array($totals) || !\is_int($totals['playable'] ?? null)) {
            // `CardAstPipelineHealth` `#decode` et `KpiCoverageHealth` disent la même chose :
            // l'accueil n'est le bon endroit ni pour lever ni pour diagnostiquer. Le tableau
            // de la task-49, lui, LÈVE — parce qu'une ligne écrit son aveu dans SA cellule et
            // n'affirme rien, là où neuf comptes à moitié lus affirmeraient du faux.
            return [new HealthCheck('Cards the engine plays', 'unreadable', HealthCheck::ERROR, command: self::COMMAND)];
        }

        return [new HealthCheck(
            'Cards the engine plays',
            sprintf(
                '%d playable / %d executable / %d refused',
                $totals['playable'],
                $totals['effectFree'] ?? 0,
                $totals['refused'] ?? 0,
            ) . $this->measuredOn($journal),
            // `#toujours-ok` : un backlog mesuré n'est pas un avertissement.
            HealthCheck::OK,
            // Vers le tableau qui dit de quoi les refusées sont faites (task-49) — la seule
            // « source » de ce chiffre qui soit un écran, et elle est sur la même page.
            url: '#' . EffectsCoverageRefusals::ANCHOR,
        )];
    }

    /** @param array<string, mixed> $journal */
    private function measuredOn(array $journal): string
    {
        $measuredAt = $journal['measuredAt'] ?? null;

        return \is_string($measuredAt)
            ? ' · ' . substr(str_replace('T', ' ', $measuredAt), 0, 10)
            : '';
    }

    /** @return array<string, mixed>|null null quand la mesure n'a jamais été prise ici */
    private function readJournal(): ?array
    {
        if (!is_file($this->journalPath)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($this->journalPath), true);

        return \is_array($decoded) ? $decoded : [];
    }
}
