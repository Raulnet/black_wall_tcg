<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

/**
 * **La version de l'évaluateur** — guideline §10 : chaque décision porte « *la version de l'évaluateur* ».
 *
 * <a id="montee"></a>
 * ## Une constante montée par ADR, pas une empreinte
 *
 * {@see self::CURRENT} se monte **par ADR** quand le vocabulaire des termes ({@see EvaluationTerm}) ou un lecteur
 * change de sens — un cas ajouté, retiré ou renommé, une échelle, une entrée, une règle de dérivation. C'est la forme
 * de {@see \App\Plugin\Riftbound\Game\Boardgame::SCHEMA_VERSION}, et non une empreinte calculée : « *ce qui change une
 * évaluation est le code* » (cadrage E3, bloc C), pas une donnée qu'un hachage suivrait. Deux décisions de même
 * version ont été évaluées par le même vocabulaire, lu de la même façon.
 */
final class EvaluatorVersion
{
    public const CURRENT = '1';

    private function __construct()
    {
    }
}
