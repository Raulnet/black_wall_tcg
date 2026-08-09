<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Deck\Baseline\CorpusPosition;

/**
 * L'archétype d'un deck, **dérivé comme un prior et jamais comme un verdict** (étape 4).
 *
 * Le cadrage demande une classification qui *cite les KPI qui la produisent* et reste `null` quand
 * aucune signature ne se dégage. Les deux moitiés comptent autant :
 *
 * - **elle cite** — chaque axe sort avec son chemin, son numéro de KPI, la raison de le citer, la
 *   valeur du deck, son rang dans le corpus et la médiane franchie ou non. Un lecteur peut donc
 *   contester l'axe, ce qui est la seule façon de réfuter un prior ;
 * - **elle s'abstient** — et sur ce corpus l'abstention est le cas **majoritaire**, ce qui est
 *   attendu : 11 des 34 listes sont des decks préconstruits de champion, 4 des decks
 *   d'initiation, 2 des drafts. Un classifieur qui étiquetterait trente listes sur trente-quatre
 *   aurait tort avant qu'on regarde lesquelles.
 *
 * **Deux signatures complètes rendent `null`, elles ne se départagent pas.** Un deck qui penche à
 * la fois du côté aggro et du côté contrôle est un deck que cette table ne sait pas lire ; choisir
 * la « meilleure » demanderait un score, et un score sur des axes non pondérés n'existe pas. La
 * contradiction est donc **nommée dans le payload** plutôt que résolue en silence — c'est la même
 * règle que `DeckPlan`, qui compose deux archétypes et en refuse trois.
 *
 * **Rien ici ne repondère un KPI.** C'est l'interdit propre à l'étape : deux KPI qui se
 * contredisent le font exprès — les 18 et 21 donnent deux Might pour un même deck — et les
 * réconcilier selon un archétype ferait répondre faux à l'une des deux questions.
 */
final readonly class RiftboundArchetypePrior
{
    public const NO_SIGNATURE = 'no signature is complete';
    public const CONTRADICTION = 'two or more signatures are complete';

    public function __construct(private StrategicProfile $profile = new StrategicProfile())
    {
    }

    /**
     * @param array<string, CorpusPosition> $positions ce que `CorpusPositionReader` rend pour ce
     *                                                 deck : une position par chemin
     *
     * @return array{
     *     profile: list<array{name: string, path: string, kpi: int, reads: string, value: ?float,
     *                          position: ?float, rank: ?string, of: int}>,
     *     archetype: ?string,
     *     why: ?string,
     *     modifiers: list<string>,
     *     shapes: list<array{
     *         modifier: string,
     *         complete: bool,
     *         signable: bool,
     *         matched: int,
     *         of: int,
     *         reading: string,
     *         axes: list<array{path: string, kpi: int, direction: string, why: string,
     *                           value: ?float, rank: ?string, median: ?float, holds: ?bool}>,
     *     }>,
     *     signatures: list<array{
     *         archetype: string,
     *         complete: bool,
     *         signable: bool,
     *         matched: int,
     *         of: int,
     *         reading: string,
     *         axes: list<array{path: string, kpi: int, direction: string, why: string,
     *                           value: ?float, rank: ?string, median: ?float, holds: ?bool}>,
     *     }>,
     * }
     */
    public function derive(array $positions): array
    {
        $reported = [];
        $complete = [];

        foreach (ArchetypeSignature::declared() as $signature) {
            [$axes, $matched] = $this->evaluate($signature->axes, $positions);

            // Un archétype sans axe n'est **pas** complet : `combo` ne doit pas être décerné à
            // tout le monde parce que la conjonction vide est vraie.
            $signable = $signature->axes !== [];
            $isComplete = $signable && $matched === \count($signature->axes);
            if ($isComplete) {
                $complete[] = $signature->archetype->value;
            }

            $reported[] = [
                'archetype' => $signature->archetype->value,
                'complete' => $isComplete,
                'signable' => $signable,
                'matched' => $matched,
                'of' => \count($signature->axes),
                'reading' => $signature->reading,
                'axes' => $axes,
            ];
        }

        $shapes = [];
        $modifiers = [];
        foreach (ModifierSignature::declared() as $shape) {
            [$axes, $matched] = $this->evaluate($shape->axes, $positions);
            $signable = $shape->axes !== [];
            $isComplete = $signable && $matched === \count($shape->axes);
            if ($isComplete) {
                $modifiers[] = $shape->modifier->value;
            }

            $shapes[] = [
                'modifier' => $shape->modifier->value,
                'complete' => $isComplete,
                'signable' => $signable,
                'matched' => $matched,
                'of' => \count($shape->axes),
                'reading' => $shape->reading,
                'axes' => $axes,
            ];
        }

        return [
            // **Le vecteur d'abord, l'étiquette ensuite** : c'est lui que la simulation puis les
            // snapshots pourront démentir, dimension par dimension, et lui que la couche décision
            // consomme. L'archétype n'en est qu'un résumé cité.
            'profile' => $this->profile->measure($positions),
            'archetype' => \count($complete) === 1 ? $complete[0] : null,
            'why' => match (true) {
                \count($complete) === 1 => null,
                $complete === [] => self::NO_SIGNATURE,
                default => self::CONTRADICTION,
            },
            // **Les formes ne se départagent pas comme les plans** : un deck peut être large ET
            // rampant, ce sont deux faits sur le plateau qui ne se contredisent pas. Là où deux
            // archétypes complets rendent `null`, deux modificateurs complets sont simplement
            // deux modificateurs.
            'modifiers' => $modifiers,
            'shapes' => $shapes,
            'signatures' => $reported,
        ];
    }

    /**
     * Les axes d'une signature, évalués une fois — partagé par les plans et les formes pour que
     * les deux vocabulaires ne puissent pas diverger sur ce que « tenir » veut dire.
     *
     * @param list<CorpusAxis>              $axes
     * @param array<string, CorpusPosition> $positions
     *
     * @return array{0: list<array{path: string, kpi: int, direction: string, why: string,
     *                                value: ?float, rank: ?string, median: ?float, holds: ?bool}>,
     *                1: int}
     */
    private function evaluate(array $axes, array $positions): array
    {
        $reported = [];
        $matched = 0;
        foreach ($axes as $axis) {
            $position = $positions[$axis->path] ?? null;
            $holds = $axis->holds($position);
            $matched += $holds === true ? 1 : 0;
            $reported[] = $this->report($axis, $position, $holds);
        }

        return [$reported, $matched];
    }

    /**
     * L'évidence d'un axe — **la valeur, le rang et la médiane, jamais un verdict**.
     *
     * Le rang est publié même quand l'axe ne tient pas : « 18/34 sur un axe qui demande le haut »
     * est ce qui permet de voir qu'un deck a manqué d'un cheveu, et c'est cette information-là
     * qu'un simple `false` détruirait.
     *
     * @return array{path: string, kpi: int, direction: string, why: string, value: ?float,
     *                rank: ?string, median: ?float, holds: ?bool}
     */
    private function report(CorpusAxis $axis, ?CorpusPosition $position, ?bool $holds): array
    {
        return [
            'path' => $axis->path,
            'kpi' => $axis->kpi,
            'direction' => $axis->direction,
            'why' => $axis->why,
            'value' => $position?->value,
            'rank' => $position === null ? null : sprintf('%d/%d', $position->atOrBelow, $position->of),
            'median' => $position?->distribution->median,
            'holds' => $holds,
        ];
    }
}
