<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Le coût d'une ligne, en vecteur** — `08-6-2` §4 point 3 : « *le coût reste un vecteur : on ne divise pas par une
 * somme* ». Une valeur par {@see LineCostDimension}, toujours les six, dans l'ordre de l'enum ; aucune somme, aucune
 * normalisation, aucune comparaison. Ce n'est pas la réservation d'une étape (`LineCostDimension#pas-reservation`).
 *
 * <a id="non-lue"></a>
 * ## `null` : la dimension n'a pas été lue
 *
 * Une dimension que l'arbitre n'a pas su lire vaut `null`, et c'est une réponse distincte d'un zéro : zéro dit « la
 * ligne ne coûte rien ici », `null` dit « on ne sait pas ». L'étage 1 (dominance, `Dominance.php#regle`) ne
 * conclut jamais sur une dimension `null` : non lue **des deux côtés**, elle sort de la comparaison (rien ne sépare les
 * deux options sur elle) et la raison de l'étage la nomme ; non lue **d'un seul côté**, elle rend la paire
 * incomparable. Une non-lecture s'**écrit** : une clef absente est refusée, pour qu'un oubli ne se lise jamais comme un
 * aveu.
 *
 * <a id="ce-qui-n-est-pas-ici"></a>
 * ## Ce qui n'est pas ici
 *
 * La dominance (2.15) et le calcul du vecteur d'une option (3.6, `ChainViewFactory`). Le signe d'une valeur est celui
 * de la lecture que la 3.6 en fait ; ce type le porte sans le juger.
 */
final readonly class LineCostVector
{
    /** @var array<string, int|null> une entrée par cas de {@see LineCostDimension}, dans l'ordre de l'enum */
    private array $values;

    /** @param array<string, int|null> $values une entrée par dimension, déjà vérifiée */
    private function __construct(array $values)
    {
        $this->values = $values;
    }

    /**
     * Refuse une clef hors de {@see LineCostDimension}, une dimension manquante et une valeur ni entière ni `null`.
     *
     * @param array<mixed> $data
     *
     * @throws \InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        foreach (array_keys($data) as $key) {
            if (null === LineCostDimension::tryFrom((string) $key)) {
                throw new \InvalidArgumentException(sprintf('Unknown line cost dimension "%s".', $key));
            }
        }
        $values = [];
        foreach (LineCostDimension::cases() as $dimension) {
            if (!array_key_exists($dimension->value, $data)) {
                throw new \InvalidArgumentException(sprintf(
                    'The line cost dimension "%s" is missing; an unread dimension is written null.',
                    $dimension->value,
                ));
            }
            $value = $data[$dimension->value];
            if (null !== $value && !\is_int($value)) {
                throw new \InvalidArgumentException(sprintf(
                    'The line cost "%s" must be an integer or null.',
                    $dimension->value,
                ));
            }
            $values[$dimension->value] = $value;
        }

        return new self($values);
    }

    /** La valeur d'une dimension ; `null` si elle n'a pas été lue (`#non-lue`). */
    public function at(LineCostDimension $dimension): ?int
    {
        return $this->values[$dimension->value];
    }

    /** @return array<string, int|null> les six clefs, toujours, dans l'ordre de {@see LineCostDimension} */
    public function toArray(): array
    {
        return $this->values;
    }
}
