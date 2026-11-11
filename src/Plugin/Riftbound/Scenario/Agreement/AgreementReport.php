<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario\Agreement;

use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;

/**
 * **Le rapport d'accord : deux lectures de bandes sur les mêmes positions, leurs écarts, et un verdict qui ne
 * tranche pas l'échelle** (task E3/2.19 ; guideline §6.4, `02-9`, ⚖️ n°8 et Q17 de l'ADR 0169).
 *
 * Une ligne par position classée ({@see AgreementPosition}, qui dit l'écart en BANDES — une bande est un point de
 * l'échelle grossière, `AgreementPosition` `#ecart`) ; les positions sans `reference_band` sont nommées à part
 * (`AgreementReader` `#sans-bande`).
 *
 * <a id="verdict"></a>
 * ## Le verdict, dans cet ordre
 *
 * 1. **`pending`** dès qu'une position classée attend sa seconde lecture, **même si un désaccord est déjà
 *    visible ailleurs** : le test d'accord ne se conclut pas sur une moitié (Q17 — sans la seconde personne, il est
 *    en attente et dit). Aussi quand aucune position n'est classée : rien n'a été lu deux fois.
 * 2. **`disagreement`** si une position au moins a ses deux lectures à plus d'un point d'écart
 *    (`AgreementPosition` `#plus-d-un-point`).
 * 3. **`agreement`** sinon : toutes les positions à la même bande ou à une bande voisine.
 *
 * Le rapport **publie** ces écarts ; il ne passe pas l'échelle à 0-5. C'est l'ADR de la task 5.4 qui le fait, sur
 * cette mesure.
 *
 * <a id="couverture"></a>
 * ## La couverture se compte sur la bande du PREMIER lecteur
 *
 * Q17 demande deux positions au moins par bande, les extrémités comprises : c'est la répartition des positions
 * choisies et classées, donc la bande de `reference_band.band`, que la seconde lecture soit là ou non. Toutes les
 * bandes y figurent, dans l'ordre, une bande vide à zéro. La clef est la valeur de la bande (`'relevant'`) : un
 * tableau PHP ne se clefe pas par un enum.
 */
final readonly class AgreementReport
{
    public const AGREEMENT = 'agreement';

    public const DISAGREEMENT = 'disagreement';

    public const PENDING = 'pending';

    /**
     * @param list<AgreementPosition> $positions    les positions classées, dans l'ordre reçu
     * @param list<string>            $unclassified les slugs des positions sans `reference_band`
     */
    public function __construct(
        public array $positions,
        public array $unclassified = [],
    ) {
    }

    /** @return list<AgreementPosition> à plus d'un point d'écart (`AgreementPosition` `#plus-d-un-point`) */
    public function disagreements(): array
    {
        return array_values(array_filter(
            $this->positions,
            static fn (AgreementPosition $position): bool => $position->isDisagreement(),
        ));
    }

    /** @return list<AgreementPosition> les positions classées qui attendent leur seconde lecture */
    public function pending(): array
    {
        return array_values(array_filter(
            $this->positions,
            static fn (AgreementPosition $position): bool => $position->isPending(),
        ));
    }

    /** @return self::AGREEMENT|self::DISAGREEMENT|self::PENDING `#verdict` */
    public function verdict(): string
    {
        if ($this->positions === [] || $this->pending() !== []) {
            return self::PENDING;
        }

        return $this->disagreements() === [] ? self::AGREEMENT : self::DISAGREEMENT;
    }

    /** @return array<string, int> valeur de bande => positions classées dans cette bande (`#couverture`) */
    public function coverage(): array
    {
        $coverage = [];
        foreach (PertinenceBand::cases() as $band) {
            $coverage[$band->value] = 0;
        }
        foreach ($this->positions as $position) {
            ++$coverage[$position->reading->band->value];
        }

        return $coverage;
    }

    /**
     * Le tableau que la commande de la task 4.3 imprime et que la task 5.4 colle dans sa fiche : une ligne par
     * position classée, puis la couverture, les positions non classées et le verdict. Déterministe : l'ordre est
     * celui des positions reçues, celui des bandes celui de {@see PertinenceBand}.
     */
    public function toMarkdown(): string
    {
        $lines = [
            '| Position | Lecteur | Bande | Second lecteur | Bande | Écart (bandes) | Statut |',
            '|---|---|---|---|---|---|---|',
        ];
        foreach ($this->positions as $position) {
            $lines[] = self::row($position);
        }
        if ($this->positions === []) {
            $lines[] = '| *aucune position classée* | | | | | | |';
        }

        return implode("\n", [...$lines, '', $this->coverageLine(), '', $this->unclassifiedLine(), '',
            $this->verdictLine()]) . "\n";
    }

    private static function row(AgreementPosition $position): string
    {
        $reading = $position->reading;
        $second = $position->second();
        $status = match (true) {
            $second === null => self::PENDING,
            $position->isDisagreement() => '**' . self::DISAGREEMENT . '**',
            default => self::AGREEMENT,
        };

        return sprintf(
            '| `%s` | %s, %s | `%s` | %s | `%s` | %s | %s |',
            $position->slug,
            $reading->reader,
            $reading->readAt->format('Y-m-d'),
            $reading->band->value,
            $second === null ? '—' : $second->name . ', ' . $second->readAt->format('Y-m-d'),
            $second === null ? self::PENDING : $second->band->value,
            $position->gap() ?? '—',
            $status,
        );
    }

    private function coverageLine(): string
    {
        $parts = [];
        foreach ($this->coverage() as $band => $count) {
            $parts[] = sprintf('`%s` %d', $band, $count);
        }

        return 'Couverture (bande du premier lecteur) : ' . implode(' · ', $parts);
    }

    private function unclassifiedLine(): string
    {
        $named = array_map(static fn (string $slug): string => '`' . $slug . '`', $this->unclassified);

        return sprintf(
            'Non classées (sans `reference_band`) : %d%s',
            count($this->unclassified),
            $named === [] ? '' : ' — ' . implode(', ', $named),
        );
    }

    private function verdictLine(): string
    {
        return sprintf(
            'Verdict : `%s` — %d classée(s), %d en attente de seconde lecture, %d désaccord(s) de plus d\'un point.',
            $this->verdict(),
            count($this->positions),
            count($this->pending()),
            count($this->disagreements()),
        );
    }
}
