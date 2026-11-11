<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario\Agreement;

use App\Plugin\Riftbound\Scenario\Scenario;

/**
 * **Le test d'accord sur les bandes de référence : deux lectures humaines des mêmes positions → leurs écarts**
 * (task E3/2.19 ; guideline §6.4, `02-9`, ⚖️ n°8 et Q17 de l'ADR 0169).
 *
 * Pur : il ne lit aucun fichier (`ScenarioReader::readAll()` le fait, la commande de la task 4.3 enchaîne les deux)
 * et n'écrit rien. Il garde l'ordre reçu — celui des noms de fichier quand la liste vient de `readAll()`.
 *
 * <a id="sans-bande"></a>
 * ## Une position sans `reference_band` est COMPTÉE, pas refusée
 *
 * Un répertoire de scénarios mêle des positions de référence et des scénarios scriptés qui n'en sont pas (un v1 n'a
 * pas de `reference_band`, un v2 peut ne pas être encore classé). Les refuser rendrait le rapport impossible sur
 * `Resources/Scenarios/` tel qu'il est ; les taire laisserait croire que le répertoire n'a qu'elles. Elles sortent
 * donc des lignes, du verdict et de la couverture, et le rapport les nomme ({@see AgreementReport::unclassified()}).
 *
 * <a id="ne-tranche-pas"></a>
 * ## Il ne tranche pas 0-10 contre 0-5
 *
 * Il publie les écarts et un verdict ({@see AgreementReport::verdict()}) ; l'ADR qui tranche le ⚖️ n°8 s'écrit sur la
 * mesure de la task 5.4.
 */
final readonly class AgreementReader
{
    /**
     * @param list<Scenario> $positions
     */
    public function compare(array $positions): AgreementReport
    {
        $classified = [];
        $unclassified = [];
        foreach ($positions as $scenario) {
            if ($scenario->referenceBand === null) {
                $unclassified[] = $scenario->slug;

                continue;
            }
            $classified[] = new AgreementPosition($scenario->slug, $scenario->referenceBand);
        }

        return new AgreementReport($classified, $unclassified);
    }
}
