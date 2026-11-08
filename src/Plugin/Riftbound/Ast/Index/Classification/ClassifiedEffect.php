<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **Un effet lisible d'une carte**, sur les quatre axes que la guideline §4 range dans l'index général : sa
 * **famille** ({@see EffectFamily}), sa **cadence** ({@see Cadence}), son **côté** ({@see Side}) et la **vitesse**
 * de la carte qui le porte ({@see Speed}). Une entrée de {@see CardClassification::$effects} ; il ne lit aucun
 * artefact (c'est `CardClassifier`, E2 2.3).
 *
 * <a id="jamais-unclassified"></a>
 * ## Une entrée n'est jamais `unclassified`
 *
 * Un effet qu'aucune famille ne lit n'a **pas d'entrée** : une carte non classée a zéro effet, et c'est ce que
 * {@see CardClassification::isUnclassified()} compte. Un effet `unclassified` dans la liste dirait la même chose
 * de deux façons ; le constructeur le refuse.
 *
 * Les quatre axes sont obligatoires : un genre de capacité sans cadence propre (`Cadence#sans-cadence`) prend
 * celle que la règle de son mot-clé nomme, que le classeur lit — l'objet ne porte jamais un axe vide.
 */
final class ClassifiedEffect implements \JsonSerializable
{
    /** @var list<string> */
    public const KEYS = ['family', 'cadence', 'side', 'speed'];

    public function __construct(
        public readonly EffectFamily $family,
        public readonly Cadence $cadence,
        public readonly Side $side,
        public readonly Speed $speed,
    ) {
        if (EffectFamily::Unclassified === $family) {
            throw new \InvalidArgumentException(
                'Incoherent ClassifiedEffect: an unclassified effect has no entry, the card has zero effects.',
            );
        }
    }

    /**
     * @param array<mixed> $data
     *
     * @throws \InvalidArgumentException une clef inconnue ou manquante, une valeur hors vocabulaire, une famille
     *                                   `unclassified` (`#jamais-unclassified`)
     */
    public static function fromArray(array $data): self
    {
        $unknown = array_diff(array_keys($data), self::KEYS);
        if ([] !== $unknown) {
            throw new \InvalidArgumentException(
                sprintf('Unknown ClassifiedEffect key(s): %s.', implode(', ', $unknown)),
            );
        }
        $missing = array_diff(self::KEYS, array_keys($data));
        if ([] !== $missing) {
            throw new \InvalidArgumentException(
                sprintf('Missing ClassifiedEffect key(s): %s.', implode(', ', $missing)),
            );
        }

        try {
            return new self(
                EffectFamily::from(self::string($data, 'family')),
                Cadence::from(self::string($data, 'cadence')),
                Side::from(self::string($data, 'side')),
                Speed::from(self::string($data, 'speed')),
            );
        } catch (\ValueError $error) {
            throw new \InvalidArgumentException('ClassifiedEffect: ' . $error->getMessage(), 0, $error);
        }
    }

    /** @return array{family: string, cadence: string, side: string, speed: string} */
    public function jsonSerialize(): array
    {
        return [
            'family' => $this->family->value,
            'cadence' => $this->cadence->value,
            'side' => $this->side->value,
            'speed' => $this->speed->value,
        ];
    }

    /**
     * @param array<mixed> $data
     *
     * @throws \InvalidArgumentException une valeur qui n'est pas une chaîne
     */
    private static function string(array $data, string $key): string
    {
        $value = $data[$key];
        if (!\is_string($value)) {
            throw new \InvalidArgumentException(sprintf('ClassifiedEffect "%s" must be a string.', $key));
        }

        return $value;
    }
}
