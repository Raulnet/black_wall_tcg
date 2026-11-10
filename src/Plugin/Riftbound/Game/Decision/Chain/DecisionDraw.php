<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Exception\NoDeclaredOrder;
use App\Plugin\Riftbound\Game\Random\RandomOperations;

/**
 * **Le recours de la comparaison : un tirage à graine sous `decision_tiebreak:{n}`** — guideline §7.3 recours
 * (« *tirage à graine depuis (graine de la partie, numéro de décision), jamais un flux partagé ; « première option »
 * d'un ordre stable seulement sans graine* »), ⚖️ E3-7, cadrage E3 bloc E, task 2.17. Implémente {@see Tiebreak}.
 *
 * <a id="tirage"></a>
 * ## La règle du tirage
 *
 * - **Une seule clef** : rendue sans tirage — aucune opération consultée, {@see self::operation()} `null`.
 * - **Avec graine** (`SeededRandomOperations`) : `pickOne('decision_tiebreak:{n}', count($keys))`, et l'indice se lit
 *   dans l'ordre reçu, celui de l'offre. L'opération est **nommée par le numéro de décision** : un flux par décision,
 *   dérivé de la graine de la partie, si bien que deux parties de même graine tirent la même option au même numéro,
 *   et qu'aucun autre tirage du moteur ne décale celui-ci (`RandomOperations.php`, « un flux par opération nommée »).
 * - **Scénario déclaré** (`DeclaredRandomOperations`, graine `null`) : si le scénario déclare un `pick` sous ce nom,
 *   l'index déclaré ; **sinon la première clef** — l'ordre stable de l'offre —, et {@see self::mode()} le dit
 *   (`first_without_seed`). Le refus `NoDeclaredOrder` d'une opération non déclarée devient ce repli ; celui d'une
 *   **seconde occurrence** du même nom reste un refus, relancé tel quel.
 *
 * <a id="aucun-flux-partage"></a>
 * ## Jamais le hasard de PHP
 *
 * Aucune fonction aléatoire de PHP n'est appelée ici, et aucun flux n'est partagé : le seul hasard est celui du
 * contrat {@see RandomOperations}, sous un nom qui porte le numéro de décision. `DecisionDrawTest` le lit dans la
 * source.
 *
 * <a id="trace"></a>
 * ## Ce que la trace lit
 *
 * {@see LineComparator} consigne `drawOperation` depuis la graine de la vue (2.16, inchangé) et recopie
 * {@see self::mode()} en raison du verdict du recours. {@see self::operation()} rend le nom de l'opération consultée à
 * un numéro — `null` quand une seule clef n'a rien tiré.
 */
final class DecisionDraw implements Tiebreak
{
    public const OPERATION = 'decision_tiebreak:';

    public const FIRST_WITHOUT_SEED = 'first_without_seed';

    /** @var array<int, string> numéro de décision → opération consultée */
    private array $operations = [];

    /** @var array<int, string> numéro de décision → mode, quand l'ordre a remplacé le tirage */
    private array $modes = [];

    public function __construct(private readonly RandomOperations $random)
    {
    }

    /** `#tirage` */
    public function pick(array $remainingKeys, int $decisionNumber): string
    {
        $keys = $remainingKeys;
        if ([] === $keys) {
            throw new \InvalidArgumentException('The draw picks one of the options in play: none was given.');
        }
        [$first] = $keys;
        unset($this->operations[$decisionNumber], $this->modes[$decisionNumber]);
        if ([$first] === $keys) {
            return $first;
        }

        $operation = self::operationName($decisionNumber);
        $this->operations[$decisionNumber] = $operation;
        try {
            $index = $this->random->pickOne($operation, \count($keys));
        } catch (NoDeclaredOrder $refusal) {
            if ((bool) $refusal->occurrence) {
                throw $refusal;
            }
            $this->modes[$decisionNumber] = self::FIRST_WITHOUT_SEED;

            return $first;
        }

        return $keys[$index] ?? throw new \LogicException(sprintf(
            'The draw %s returned %d, outside the %d options in play.',
            $operation,
            $index,
            \count($keys),
        ));
    }

    /** `#tirage` — `first_without_seed` quand la première clef a remplacé un tirage non déclaré, `null` sinon. */
    public function mode(int $decisionNumber): ?string
    {
        return $this->modes[$decisionNumber] ?? null;
    }

    /** `#trace` — `decision_tiebreak:{n}` si une opération a été consultée à ce numéro, `null` sinon. */
    public function operation(int $decisionNumber): ?string
    {
        return $this->operations[$decisionNumber] ?? null;
    }

    public static function operationName(int $decisionNumber): string
    {
        return self::OPERATION . $decisionNumber;
    }
}
