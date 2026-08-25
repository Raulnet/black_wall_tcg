<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

/**
 * Une option **notée** : son score, et la lecture qui a le plus pesé.
 *
 * Le pendant de {@see ScoredCandidate} après le passage du scoreur — ce que `.agent/ai.md` promet
 * au journal depuis le premier jour (« *toutes les alternatives évaluées et leur score* », « *la
 * raison principale du choix — quel modificateur a été déterminant* ») et qui n'avait pas de
 * producteur.
 *
 * <a id="decisive-nullable"></a>
 * **`decisive` est nullable, et son `null` est un aveu** : aucune lecture n'a pesé, parce que
 * l'option n'en porte aucune (un `pass`, 305) ou parce que le profil n'en pondère aucune. Y écrire
 * un nom serait affirmer une raison que le calcul n'a pas
 * ({@see \App\Core\Contract\FeatureScorerInterface::decisive()}).
 *
 * **Les features ne sont pas recopiées ici.** Elles vivent déjà dans `alternatives` du même
 * journal, et les porter deux fois ferait deux vérités à tenir d'accord pour aucune question de
 * plus — le motif exact qui a écarté le critère du bloc `plan` (`ResolvedSeatProfile::planDetail()`,
 * ⚖️ B de la task-15).
 */
final readonly class ScoredOption
{
    public function __construct(
        public string $id,
        public float $score,
        public ?string $decisive,
    ) {
    }
}
