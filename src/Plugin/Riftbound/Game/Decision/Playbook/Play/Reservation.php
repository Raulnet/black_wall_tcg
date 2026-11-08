<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **Ce qu'une étape d'un Play réserve, en vecteur** — guideline §5.1 : « *une réservation est un vecteur, jamais un
 * nombre* » (`docs/etude/fiches/04-2-2-decisions-locales-plans-globaux.md`). Un entier ≥ 0 par
 * {@see CostDimension}, une dimension absente valant 0 ; aucune somme des composantes, aucune normalisation.
 *
 * **Ce vecteur est un COÛT réservé par une étape, pas une lecture** : il ne se compare à rien d'autre qu'une autre
 * réservation. Sa seule comparaison est la dominance composante par composante ({@see self::coversOrEquals()}),
 * celle de l'étage 1 de `08-6-2` ; deux réservations dont aucune ne domine l'autre sont incomparables, et le dire
 * est la réponse.
 *
 * **Quatre dimensions et pas six** (⚖️ E2-5) : ce sont les dimensions du coût payé par une étape (`04-2-2`). Les six
 * de la comparaison de `08-6-2` (runes, cartes, tempo, flexibilité, engagement, développement perdu) sont une autre
 * échelle, celle de E3 : trois y sont des lectures dérivées, pas des coûts réservables.
 */
final readonly class Reservation implements \JsonSerializable
{
    /** @var array<string, int> une entrée par cas de {@see CostDimension}, dans l'ordre de l'enum */
    private array $amounts;

    /** @param array<string, int> $amounts clefs : les valeurs de {@see CostDimension} ; absente = 0 */
    private function __construct(array $amounts)
    {
        $ordered = [];
        foreach (CostDimension::cases() as $dimension) {
            $ordered[$dimension->value] = $amounts[$dimension->value] ?? 0;
        }
        $this->amounts = $ordered;
    }

    /** La réservation nulle : une étape qui ne garde rien. */
    public static function zero(): self
    {
        return new self([]);
    }

    /**
     * Refuse une dimension inconnue (nommée), une valeur non entière et une valeur négative.
     *
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $amounts = [];
        foreach ($data as $key => $value) {
            $dimension = CostDimension::tryFrom((string) $key);
            if ($dimension === null) {
                throw new \InvalidArgumentException(sprintf('Unknown reservation dimension "%s".', $key));
            }
            if (!\is_int($value)) {
                throw new \InvalidArgumentException(sprintf('Reservation "%s" must be an integer.', $key));
            }
            if ($value < 0) {
                throw new \InvalidArgumentException(sprintf('Reservation "%s" must be >= 0, got %d.', $key, $value));
            }
            $amounts[$dimension->value] = $value;
        }

        return new self($amounts);
    }

    public function of(CostDimension $dimension): int
    {
        return $this->amounts[$dimension->value];
    }

    public function isZero(): bool
    {
        return array_sum($this->amounts) === 0;
    }

    public function plus(self $other): self
    {
        $sum = [];
        foreach (CostDimension::cases() as $dimension) {
            $sum[$dimension->value] = $this->of($dimension) + $other->of($dimension);
        }

        return new self($sum);
    }

    /** Vrai ssi chaque composante de cette réservation est ≥ celle de l'autre (dominance de l'étage 1 de `08-6-2`). */
    public function coversOrEquals(self $other): bool
    {
        foreach (CostDimension::cases() as $dimension) {
            if ($this->of($dimension) < $other->of($dimension)) {
                return false;
            }
        }

        return true;
    }

    /** @return array<string, int> les quatre clefs, toujours, dans l'ordre de {@see CostDimension} */
    public function jsonSerialize(): array
    {
        return $this->amounts;
    }
}
