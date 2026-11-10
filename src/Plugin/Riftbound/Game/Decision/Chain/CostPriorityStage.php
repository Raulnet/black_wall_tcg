<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;

/**
 * **L'étage 3 de la comparaison : la priorité des dimensions de coût** — guideline §7.3 étage 3 : « *la priorité des
 * dimensions de coût du deck, en filet* » (`08-6-2` §8) ; ⚖️ E3-2 : un étage dont la donnée est un aveu est muet et le
 * dit. Il ne lit que `DeckValues::$costPriority`, jamais le reste des valeurs du deck.
 *
 * <a id="regle"></a>
 * ## La règle
 *
 * La priorité est une liste ordonnée de {@see LineCostDimension}, de la plus protégée à la moins protégée. L'étage les
 * parcourt dans cet ordre : sur chacune, il garde les options dont le coût est **le plus bas** (le sens du vecteur,
 * fixé par la 2.15 : plus grand = plus coûteux) ; à égalité, la dimension suivante départage les restantes ; il
 * s'arrête dès qu'une seule reste. Une dimension `null` sur l'une des options en lice n'est **pas lue** — `null`
 * n'est jamais un zéro (`LineCostVector.php#non-lue`) — et l'étage passe à la suivante.
 *
 * <a id="reponses"></a>
 * ## Ce qu'il rend
 *
 * - un aveu → `mute_by_default`, raison `cost_priority_{raison du deck}` (`cost_priority_not_derived` sur les 34
 *   Playbooks, ⚖️ E2-7) ;
 * - aucune dimension ne sépare les options → `narrowed`, toutes gardées, raison `no_dimension_separates` ;
 * - sinon `decided` si une seule reste, `narrowed` sinon.
 *
 * Une option **non notée** (`DecisionSpace::unrated()`) se lit comme les autres : l'étage ne lit que son vecteur.
 *
 * <a id="forme"></a>
 * ## La forme d'une priorité mesurée
 *
 * Comme les classes d'importance (`ImportanceClasses.php#forme`), un `Term` ne porte qu'un scalaire : la priorité
 * mesurée est une **chaîne JSON**, une liste non vide de valeurs de {@see LineCostDimension}, chacune une fois, sur
 * l'échelle {@see self::SCALE}. Seules les fixtures de test la portent (⚖️ E3-2). Ce n'est **pas** la forme que
 * `Playbook.schema.json` promet au dériveur — des `CostDimension` de la réservation (énergie, puissance, cartes,
 * Might, ⚖️ E2-5) : rabattre l'une sur l'autre est la lecture de l'étape qui dérivera la priorité.
 *
 * <a id="frontiere"></a>
 * ## Côté deck — RFT-IA-005
 *
 * L'étage ne reçoit ni les poids ni la vue entière : des candidates et un terme du deck. Aucun nombre n'en sort.
 */
final class CostPriorityStage
{
    public const SCALE = 'cost_priority';

    public const NO_DIMENSION_SEPARATES = 'no_dimension_separates';

    private const MUTE_PREFIX = 'cost_priority_';

    /**
     * @param list<OptionCandidate> $candidates   les options que l'étage précédent a laissées
     * @param Term                  $costPriority `DeckValues::$costPriority`
     *
     * @throws \InvalidArgumentException une priorité mesurée hors de `#forme`
     */
    public function narrow(array $candidates, Term $costPriority): StageVerdict
    {
        $before = Narrowing::ids($candidates);
        if (TermStatus::Measured !== $costPriority->status) {
            return new StageVerdict(
                ComparisonStage::CostPriority,
                StageStatus::MuteByDefault,
                self::MUTE_PREFIX . $costPriority->reason,
                $before,
            );
        }
        $kept = $candidates;
        foreach (self::dimensions($costPriority) as $dimension) {
            if ([] !== $kept && array_key_first($kept) === array_key_last($kept)) {
                break;
            }
            $kept = self::cheapest($kept, $dimension);
        }

        return Narrowing::verdict(
            ComparisonStage::CostPriority,
            Narrowing::ids($kept),
            $before,
            self::NO_DIMENSION_SEPARATES,
        );
    }

    /**
     * @param list<OptionCandidate> $candidates
     *
     * @return list<OptionCandidate> les moins coûteuses sur la dimension ; toutes si elle n'est pas lue partout
     */
    private static function cheapest(array $candidates, LineCostDimension $dimension): array
    {
        $costs = array_map(
            static fn (OptionCandidate $candidate): ?int => $candidate->cost->at($dimension),
            $candidates,
        );
        if ([] === $costs || \in_array(null, $costs, true)) {
            return $candidates;
        }
        $lowest = min($costs);

        return array_values(array_filter(
            $candidates,
            static fn (OptionCandidate $candidate): bool => $candidate->cost->at($dimension) === $lowest,
        ));
    }

    /**
     * `#forme`
     *
     * @return list<LineCostDimension>
     */
    private static function dimensions(Term $costPriority): array
    {
        if (self::SCALE !== $costPriority->scale || !\is_string($costPriority->value)) {
            throw new \InvalidArgumentException(sprintf(
                'A cost priority is a JSON list on scale "%s", got %s on "%s".',
                self::SCALE,
                get_debug_type($costPriority->value),
                (string) $costPriority->scale,
            ));
        }
        $decoded = json_decode($costPriority->value, true);
        if (!\is_array($decoded) || [] === $decoded || !array_is_list($decoded)) {
            throw new \InvalidArgumentException('A cost priority is a non-empty JSON list of line cost dimensions.');
        }
        $dimensions = [];
        foreach ($decoded as $value) {
            $dimension = \is_string($value) ? LineCostDimension::tryFrom($value) : null;
            if (null === $dimension || \in_array($dimension, $dimensions, true)) {
                throw new \InvalidArgumentException(sprintf(
                    'A cost priority names each line cost dimension once: %s.',
                    json_encode($value),
                ));
            }
            $dimensions[] = $dimension;
        }

        return $dimensions;
    }
}
