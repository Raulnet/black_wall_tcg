<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Exception\InformationNotChecked;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;

/**
 * **Les probabilités de pioche** — la case `draw_probabilities` du niveau 2 (guideline §2.2) : par carte, la
 * probabilité d'en tenir au moins un exemplaire au prochain tour, sur l'échelle {@see self::SCALE}.
 *
 * <a id="porte"></a>
 * ## Porté, jamais calculé
 *
 * Les `float` viennent de `DrawProbabilityCalculator` (task 2.14), qui tirera sur `Hypergeometric` la composition
 * moins ce qui en a été vu. Cet objet ne fait que les porter et refuse une valeur hors de [0, 1].
 *
 * <a id="adverse"></a>
 * ## Celles de l'adversaire, seulement si sa liste est cochée
 *
 * Sa propre liste est toujours là (la case requiert `own_decklist`). Celle d'en face n'existe que si
 * `opponent_decklist` est cochée : absente sinon, jamais vide — {@see self::opponent()} lève
 * {@see InformationNotChecked}, et `Knowledge` refuse un couple qui ne suit pas la case.
 */
final readonly class DrawProbabilities
{
    /** L'échelle native, celle qu'un `Term` mesuré portera. */
    public const SCALE = 'probability';

    /**
     * @param array<string, float>      $own      carte de sa propre liste → probabilité
     * @param array<string, float>|null $opponent carte de la liste adverse → probabilité ; `null` = case non cochée
     */
    public function __construct(
        private array $own,
        private ?array $opponent = null,
    ) {
        self::onScale($own);
        self::onScale($opponent ?? []);
    }

    /** @return array<string, float> */
    public function own(): array
    {
        return $this->own;
    }

    public function hasOpponent(): bool
    {
        return null !== $this->opponent;
    }

    /** @return array<string, float> seulement si `opponent_decklist` est cochée (`#adverse`) */
    public function opponent(): array
    {
        return $this->opponent ?? throw InformationNotChecked::box(InformationBox::OpponentDecklist);
    }

    /** @param array<string, float> $probabilities */
    private static function onScale(array $probabilities): void
    {
        foreach ($probabilities as $cardId => $probability) {
            if ($probability < 0.0 || $probability > 1.0) {
                throw new \InvalidArgumentException(sprintf(
                    'A draw probability is on [0, 1]: "%s" = %s.',
                    $cardId,
                    $probability,
                ));
            }
        }
    }
}
