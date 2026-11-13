<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\AI\Scoring\LinearFeatureScorer;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;

/**
 * **L'étage 4 de la comparaison : le profil** — guideline §7.3 étage 4 : « *attitude et orientation, poids
 * `heuristic_weights`* », `LinearFeatureScorer` **conservé tel quel** (§13). Il est **appelé**, jamais récrit : la
 * somme pondérée de `OptionCandidate::$features` par `SeatWeights::withArrivalReadings()` — les poids du profil, et
 * ceux des lectures d'état sous leur clef `state:*` (`SeatWeights.php#deux-familles`, E3/3.6.1) —, une option après
 * l'autre.
 *
 * <a id="regle"></a>
 * ## La règle
 *
 * L'étage garde les options du **meilleur score** : `decided` si une seule l'atteint, `narrowed` sinon (les ex aequo
 * restent, le recours les départage), avec la raison `profile_tie` quand toutes ont le même score. Une option **non
 * notée** (`DecisionSpace::unrated()`) se lit comme les autres : l'étage ne lit que son vecteur `features`.
 *
 * <a id="frontiere"></a>
 * ## Côté profil — RFT-IA-005
 *
 * « *Le deck filtre, le profil départage, et aucun nombre ne traverse la frontière* » : l'étage ne reçoit **jamais**
 * les valeurs du deck — ni `DeckValues`, ni la vue entière qui les porte —, seulement les options laissées par les
 * étages du deck et les poids. Les scores restent ici : le verdict ne porte que les identifiants gardés
 * (`StageVerdict.php#aucun-nombre`).
 */
final class ProfileStage
{
    public const PROFILE_TIE = 'profile_tie';

    /**
     * @param list<OptionCandidate> $candidates les options que les étages du deck ont laissées
     */
    public function narrow(array $candidates, SeatWeights $weights): StageVerdict
    {
        $scorer = new LinearFeatureScorer();
        $read = $weights->withArrivalReadings()->weights;
        $scores = [];
        foreach ($candidates as $candidate) {
            $scores[$candidate->id()] = $scorer->score($candidate->features, $read);
        }
        $before = Narrowing::ids($candidates);
        $best = [] === $scores ? null : max($scores);
        $kept = array_values(array_filter($before, static fn (string $id): bool => $scores[$id] === $best));

        return Narrowing::verdict(ComparisonStage::Profile, $kept, $before, self::PROFILE_TIE);
    }
}
