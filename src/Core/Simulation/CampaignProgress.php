<?php

declare(strict_types=1);

namespace App\Core\Simulation;

/**
 * Une progression DEMANDÉE pour une campagne qui se joue : à quel rythme, et à qui la dire. Sans elle, le moteur ne
 * compte rien et ne dit rien avant la fin.
 *
 * Elle ne change ni la synthèse, ni les parties : c'est le compte de celles qui sont finies, sans ordre promis.
 */
final readonly class CampaignProgress
{
    /**
     * @param positive-int             $every au plus une nouvelle toutes les tant de secondes
     * @param \Closure(int, int): void $tell  les parties finies, et celles de la campagne ; appelée même quand le compte
     *                                        n'a pas bougé : c'est ce qui dit que le moteur joue encore
     */
    public function __construct(public int $every, public \Closure $tell)
    {
    }
}
