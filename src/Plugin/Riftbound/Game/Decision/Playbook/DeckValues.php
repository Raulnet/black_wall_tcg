<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use InvalidArgumentException;
use JsonSerializable;

/**
 * **Les sept données du deck que la décision lira** (guideline §5.2, `$defs.DeckValues` de
 * `Playbook.schema.json`, task E2/1.11), chacune un {@see Term} nommé comme sa clef du schéma.
 *
 * <a id="aveux"></a>
 * **En E2 ce sont toutes des AVEUX** (⚖️ E2-7, ADR 0168) : aucune n'a de mesure qui la fonde, et
 * un nombre posé à la main serait le seuil choisi que `PROJECT_GUIDELINES.md` interdit. Les deux
 * fabriques de cette classe ne produisent donc que des termes `unavailable`, avec deux raisons
 * distinctes :
 *
 * - `not_derived` ({@see self::notDerived()}) — un Playbook v2 qui déclare les sept et n'en dérive
 *   aucune ;
 * - `format_v1` ({@see self::fromV1()}) — un Playbook v1, dont le format ne porte pas ces données :
 *   la question n'a pas été posée, ce qui n'est pas la même réponse.
 *
 * Le constructeur accepte un terme `measured` (E3 les posera, chacun dans la forme que le schéma
 * déclare) ; aucune fabrique de cette task n'en produit. Un terme `refused`, ou nommé autrement que
 * sa clef, est refusé : la clef EST le nom.
 *
 * `costPriority` ordonne les dimensions de {@see Play\CostDimension} (`08-6-2` §8) ; `theta` et
 * `epsilon` sont des frontières de bande sur des échelles que E3 définit.
 */
final readonly class DeckValues implements JsonSerializable
{
    /** Les sept clefs de `$defs.DeckValues`, dans l'ordre du schéma. */
    public const KEYS = [
        'importanceClasses',
        'costPriority',
        'rigidity',
        'theta',
        'epsilon',
        'riskAttitude',
        'planPrior',
    ];

    public const NOT_DERIVED = 'not_derived';

    public const FORMAT_V1 = 'format_v1';

    public function __construct(
        public Term $importanceClasses,
        public Term $costPriority,
        public Term $rigidity,
        public Term $theta,
        public Term $epsilon,
        public Term $riskAttitude,
        public Term $planPrior,
    ) {
        foreach ($this->terms() as $key => $term) {
            if ($term->name !== $key) {
                throw new InvalidArgumentException(sprintf(
                    'Deck value "%s" carries a term named "%s".',
                    $key,
                    $term->name,
                ));
            }
            if ($term->status === TermStatus::Refused) {
                throw new InvalidArgumentException(sprintf(
                    'Deck value "%s" is refused: a deck value is measured or not derived, never refused.',
                    $key,
                ));
            }
        }
    }

    /** Un Playbook v2 qui déclare les sept données et n'en dérive aucune (⚖️ E2-7). */
    public static function notDerived(): self
    {
        return self::unavailable(self::NOT_DERIVED);
    }

    /** Un Playbook v1 : son format ne porte aucune des sept données. */
    public static function fromV1(): self
    {
        return self::unavailable(self::FORMAT_V1);
    }

    /** @return array<string, Term> les sept termes, par clef du schéma */
    public function terms(): array
    {
        return [
            'importanceClasses' => $this->importanceClasses,
            'costPriority' => $this->costPriority,
            'rigidity' => $this->rigidity,
            'theta' => $this->theta,
            'epsilon' => $this->epsilon,
            'riskAttitude' => $this->riskAttitude,
            'planPrior' => $this->planPrior,
        ];
    }

    /**
     * La forme de `deckValues` du schéma : `null` pour une donnée non mesurée (l'aveu, dont
     * `derivedFrom.values` dit `measure: none`), sa valeur sinon.
     *
     * @return array<string, int|float|string|bool|null>
     */
    public function jsonSerialize(): array
    {
        return array_map(
            static fn (Term $term): int|float|string|bool|null => $term->status === TermStatus::Measured
                ? $term->value
                : null,
            $this->terms(),
        );
    }

    private static function unavailable(string $reason): self
    {
        $terms = array_map(static fn (string $key): Term => Term::unavailable($key, $reason), self::KEYS);

        return new self(...$terms);
    }
}
