<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use InvalidArgumentException;

/**
 * **Les réponses déclarées d'un siège, une file par genre d'attente, nommées par leur contenu** — le second
 * contrat de la guideline §9.1 : « *la liste des actions par décision, nommée par son contenu ; se lit dans
 * `decided_by`, comme les politiques nommées* ».
 *
 * Elle porte, pour chaque genre d'{@see AwaitingKind}, la liste des identifiants d'action qu'un scénario
 * écrit, **dans l'ordre où ce genre est demandé** — la forme des `intents` du coureur de test
 * (`GameScenario`), regroupée par genre plutôt qu'en une seule suite.
 *
 * **Une question sans réponse est un refus nommé**, {@see NoDeclaredAnswer} avec le genre et le rang, jamais
 * un défaut inventé : une déclaration qui se compléterait toute seule rendrait deux scénarios différents
 * indiscernables, la raison même qui fait porter le contenu dans le nom.
 *
 * **Son nom porte le contenu, comme celui de `DeclaredMulliganPolicy`** et pour la même raison : `declared`
 * seul donnerait une étiquette à deux stratégies réellement différentes. `nameFor()` sérialise de la même
 * façon — `declared:` puis les identifiants joints par `,`, ou `declared:none` quand le genre ne déclare rien
 * — pour que `decided_by` se lise pareil quel que soit le genre. Le nom est celui de la DÉCLARATION entière,
 * pas de ce qui reste à consommer : il ne change pas au fil de la partie.
 *
 * **Elle ne connaît aucun siège**, comme `DeclaredMulliganPolicy` : la mise en place clefe déjà les profils par
 * siège, et porter le siège ici serait la généralité qui a produit le défaut de nommage du mulligan.
 *
 * <a id="mulligan"></a>
 * **Le mulligan cohabite, il n'est pas remplacé.** Le genre `mulligan` est accepté ici comme les sept autres
 * (un identifiant d'action par question, comme tout genre), et `DeclaredMulliganPolicy` reste intacte avec ses
 * positions de main. Laquelle des deux le résolveur emploie pour ce genre est décidé par la 3.6, pas ici.
 * Le genre `none` est refusé à la construction : il n'attend personne, une réponse à lui ne répondrait à rien.
 *
 * <a id="file-consommee"></a>
 * **Elle n'est pas `readonly`, et c'est la signature qui le décide** : `next(AwaitingKind): string` rend une
 * réponse et rien d'autre, donc le rang consommé doit vivre dans l'instance. Seuls les curseurs bougent ; les
 * réponses déclarées, elles, sont figées à la construction — d'où un `nameFor()` stable.
 */
final class DeclaredAnswers
{
    public const NAME = 'declared';

    /** Ce que `nameFor()` rend quand le genre ne déclare rien : une déclaration vide, pas une absente. */
    public const NONE = 'none';

    /** @var array<string, list<string>> les réponses par valeur d'`AwaitingKind`, figées */
    private readonly array $answers;

    /** @var array<string, int> le rang de la prochaine question, par valeur d'`AwaitingKind` */
    private array $cursors = [];

    /**
     * @param array<string, list<string>> $answers par valeur d'`AwaitingKind` (`'discretionary'`, `'reaction'`…),
     *                                             la liste des identifiants d'action dans l'ordre où ce genre est
     *                                             demandé — ce qu'un scénario écrit
     *
     * @throws InvalidArgumentException un genre inconnu ou `none`, une liste qui n'en est pas une, un identifiant
     *                                  vide ou non textuel
     */
    public function __construct(array $answers)
    {
        $normalised = [];
        foreach ($answers as $kind => $ids) {
            $normalised[self::kindOf((string) $kind)->value] = self::idsOf((string) $kind, $ids);
        }
        $this->answers = $normalised;
    }

    /**
     * La réponse déclarée à la prochaine question de ce genre, et le rang avance.
     *
     * @throws NoDeclaredAnswer quand la déclaration est épuisée pour ce genre, ou n'en dit rien
     */
    public function next(AwaitingKind $kind): string
    {
        $rank = $this->cursors[$kind->value] ?? 0;
        $answer = $this->answers[$kind->value][$rank] ?? null;
        if ($answer === null) {
            throw NoDeclaredAnswer::for($kind, $rank);
        }
        $this->cursors[$kind->value] = $rank + 1;

        return $answer;
    }

    /** Combien de questions de ce genre la déclaration répond encore. */
    public function remaining(AwaitingKind $kind): int
    {
        return count($this->answers[$kind->value] ?? []) - ($this->cursors[$kind->value] ?? 0);
    }

    /** `declared:` suivi du contenu déclaré pour ce genre — ce que `decided_by` porte. */
    public function nameFor(AwaitingKind $kind): string
    {
        $ids = $this->answers[$kind->value] ?? [];

        return self::NAME . ':' . ($ids === [] ? self::NONE : implode(',', $ids));
    }

    private static function kindOf(string $value): AwaitingKind
    {
        $kind = AwaitingKind::tryFrom($value);
        if ($kind === null || $kind === AwaitingKind::None) {
            throw new InvalidArgumentException(sprintf(
                'Declared answers: "%s" is not an awaiting kind a seat is asked.',
                $value,
            ));
        }

        return $kind;
    }

    /**
     * @return list<string>
     */
    private static function idsOf(string $kind, mixed $ids): array
    {
        if (!is_array($ids) || !array_is_list($ids)) {
            throw new InvalidArgumentException(sprintf('Declared answers for "%s" must be a list.', $kind));
        }
        foreach ($ids as $rank => $id) {
            if (!is_string($id) || trim($id) === '') {
                throw new InvalidArgumentException(sprintf(
                    'Declared answers for "%s": the action identifier at rank %d is empty.',
                    $kind,
                    $rank,
                ));
            }
        }

        return $ids;
    }
}
