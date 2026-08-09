<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Deck\Baseline\CorpusPosition;
use InvalidArgumentException;

/**
 * Un axe d'une signature d'archétype : **un champ de KPI, une direction, et la raison de le citer**
 * (étape 4).
 *
 * Le cadrage de l'étape laissait ouverte la seule question qui compte — *quels champs signent un
 * archétype* — en précisant que la ligne de base fournit la distribution et **pas le choix des
 * axes**. Cette classe est ce choix, écrit une fois, cité, et réfutable.
 *
 * <a id="mediane"></a>
 * **La coupe est la médiane du corpus, et c'est une décision de nature, pas de réglage.** Un
 * archétype dérivé est un *prior*, jamais un verdict : ce que la couche affirme est « ce deck
 * penche de ce côté-là du corpus sur les trois axes », pas « ce deck est un aggro ». La coupe au
 * quartile a été mesurée d'abord et elle étiquette **1 deck sur 34** — trois conditions
 * conjointes à q3 forment un filtre à 1,6 %, c'est-à-dire un verdict, et le multiplicateur est le
 * problème, pas le quantile.
 *
 * Le rang complet voyage de toute façon dans le payload, donc un lecteur qui veut une coupe plus
 * dure l'applique lui-même : ce que la couche ne doit pas faire, c'est la choisir pour lui en la
 * taisant.
 *
 * **Un axe dont la médiane ne coupe pas n'est pas un axe**, et c'est refusé à la construction.
 * `interactionSpeed.abilityOpenCopies` a une médiane de 0, qui est aussi son minimum : « en
 * dessous » y serait satisfait par personne et « au-dessus » par la moitié du corpus qui en joue.
 * La direction utilisable se lit dans la distribution, elle ne se suppose pas.
 */
final readonly class CorpusAxis
{
    public const ABOVE = 'above';
    public const BELOW = 'below';

    /** La coupe d'un **prior** : « ce deck penche de ce côté-là du corpus ». */
    public const MEDIAN = 'median';

    /** La coupe d'une **forme** : « ce deck se distingue du corpus sur cet axe ». */
    public const QUARTILE = 'quartile';

    /**
     * @param string $path      le chemin du champ dans le payload d'analyse, tel que la ligne de
     *                          base le distribue
     * @param string $direction `above` ou `below` la médiane du corpus
     * @param int    $kpi       le numéro du KPI d'où le champ vient — un axe qui ne cite pas sa
     *                          source est une supposition, et le dossier en refuse le principe
     * @param string $why       ce que ce champ répond, en une phrase, pour qu'un lecteur puisse
     *                          contester l'axe plutôt que le chiffre
     */
    public function __construct(
        public string $path,
        public string $direction,
        public int $kpi,
        public string $why,
        public string $cut = self::MEDIAN,
    ) {
        if (!\in_array($direction, [self::ABOVE, self::BELOW], true)) {
            throw new InvalidArgumentException(sprintf('Direction "%s" inconnue sur %s.', $direction, $path));
        }

        if (!\in_array($cut, [self::MEDIAN, self::QUARTILE], true)) {
            throw new InvalidArgumentException(sprintf('Coupe "%s" inconnue sur %s.', $cut, $path));
        }
    }

    /**
     * Le seuil que cet axe compare, `null` quand le corpus n'a rien observé.
     *
     * `MEDIAN` pour un **prior** — « ce deck penche de ce côté-là » —, `QUARTILE` pour une
     * **forme** : `q3` vers le haut, `q1` vers le bas. Les deux sont des quantiles publiés par la
     * ligne de base, donc mesurés ; ce qui change est ce que l'affirmation prétend.
     */
    public function threshold(CorpusPosition $position): ?float
    {
        $distribution = $position->distribution;

        return match (true) {
            $this->cut === self::MEDIAN => $distribution->median,
            $this->direction === self::ABOVE => $distribution->q3,
            default => $distribution->q1,
        };
    }

    /**
     * Ce deck penche-t-il de ce côté-là ?
     *
     * `null` quand le champ n'existe pas pour ce deck — un champ partiel n'est pas un zéro, et le
     * traiter comme un échec ferait porter l'abstention sur une absence de donnée plutôt que sur
     * une absence de signature. Les deux se lisent différemment, donc elles se disent
     * différemment.
     */
    public function holds(?CorpusPosition $position): ?bool
    {
        if ($position === null || $position->value === null) {
            return null;
        }

        $threshold = $this->threshold($position);
        if ($threshold === null) {
            return null;
        }

        // Un seuil collé à une borne ne coupe pas : personne n'est au-delà, et un axe qui
        // n'écarte personne n'est pas un axe. Bruyant plutôt que silencieux.
        $bound = $this->direction === self::ABOVE
            ? $position->distribution->max
            : $position->distribution->min;

        if ($threshold === $bound) {
            throw new InvalidArgumentException(sprintf(
                'L\'axe %s (%s, %s) ne coupe pas : le seuil vaut %s, qui est sa borne.',
                $this->path,
                $this->direction,
                $this->cut,
                var_export($threshold, true),
            ));
        }

        return $this->direction === self::ABOVE
            ? $position->value > $threshold
            : $position->value < $threshold;
    }
}
