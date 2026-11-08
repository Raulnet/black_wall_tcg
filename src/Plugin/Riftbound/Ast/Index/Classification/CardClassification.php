<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **Ce que l'index général dit d'une carte seule** — la guideline §4 : « *coût, sources de ressources, forme,
 * durabilité, condition et restriction d'usage, famille d'effet, vitesse ; une légende se cherche par son tag de
 * champion, jamais par son nom* », plus la **puissance remplaçable** que
 * `docs/etude/fiches/08-6-3-moteurs-de-conquete-et-puissance-remplacable.md` range au même endroit. Un objet par
 * carte, que la section `classification` de l'index portera (E2 1.5) ; il ne lit aucun artefact (c'est
 * `CardClassifier`, E2 2.3).
 *
 * <a id="recopie"></a>
 * ## Ce qui est recopié, et d'où
 *
 * - `cardId` — l'identifiant de l'artefact CardAst (`ogn-137-298`), la clef de l'index ;
 * - `publicCode`, `energy`, `power`, `might` — recopiés de `CardRiftbound`, **jamais recalculés** : le coût est
 *   déjà sur la carte. `null` garde le sens qu'il a sur l'entité (aucun coût imprimé, aucune puissance demandée,
 *   pas une unité) ; un nombre négatif n'est imprimé par aucune carte et se refuse ;
 * - `championTag` — le tag de champion d'une **légende** (103.3.a.2), lu par
 *   `RiftboundGroupResolver::tags()` ; `null` pour toute autre carte. Une chaîne vide se refuse.
 *
 * <a id="type-non-porte"></a>
 * ## Le type de la carte n'est PAS porté
 *
 * L'objet ne recopie pas le type (`legend`, `unit`…) : la guideline §4 ne le range pas dans l'index général, et
 * la carte le porte déjà. Le refus « *un tag de champion sur une carte qui n'est pas une légende* » ne peut donc
 * pas s'écrire ici ; il appartient au classeur (2.3), qui seul voit le type quand il lit le tag.
 *
 * <a id="non-classee"></a>
 * ## Une carte non classée se construit, et se dit
 *
 * `effects` porte **une entrée par effet lisible** ({@see ClassifiedEffect}, jamais `unclassified` :
 * `ClassifiedEffect#jamais-unclassified`) et `resources` une entrée par source ({@see ResourceSource}). Une carte
 * dont les deux listes sont vides est **non classée** — {@see self::isUnclassified()} —, et c'est une réponse,
 * jamais une exception : l'index la compte au lieu de la ranger par défaut. La puissance remplaçable et le tag
 * n'entrent pas dans ce compte : une unité vanille bon marché est `cheap_body` et non classée à la fois.
 *
 * `fromArray()` refuse une clef inconnue ou manquante, une valeur hors vocabulaire, une liste qui n'en est pas une.
 */
final class CardClassification implements \JsonSerializable
{
    /** @var list<string> */
    public const KEYS = [
        'cardId', 'publicCode', 'energy', 'power', 'might', 'effects', 'resources', 'replaceablePower', 'championTag',
    ];

    /**
     * @param list<ClassifiedEffect> $effects
     * @param list<ResourceSource>   $resources
     */
    public function __construct(
        public readonly string $cardId,
        public readonly string $publicCode,
        public readonly ?int $energy,
        public readonly ?int $power,
        public readonly ?int $might,
        public readonly array $effects,
        public readonly array $resources,
        public readonly ReplaceablePower $replaceablePower,
        public readonly ?string $championTag,
    ) {
        $incoherence = $this->incoherence();
        if (null !== $incoherence) {
            throw new \InvalidArgumentException('Incoherent CardClassification: ' . $incoherence);
        }
    }

    /**
     * @param array<mixed> $data
     *
     * @throws \InvalidArgumentException une clef inconnue ou manquante, une valeur hors vocabulaire ou mal typée
     */
    public static function fromArray(array $data): self
    {
        self::assertKeys($data);

        try {
            return new self(
                self::string($data['cardId'], 'cardId'),
                self::string($data['publicCode'], 'publicCode'),
                self::nullableInt($data['energy'], 'energy'),
                self::nullableInt($data['power'], 'power'),
                self::nullableInt($data['might'], 'might'),
                array_map(
                    static fn (mixed $row): ClassifiedEffect => ClassifiedEffect::fromArray(self::row($row, 'effects')),
                    self::list($data['effects'], 'effects'),
                ),
                array_map(
                    static fn (mixed $row): ResourceSource => ResourceSource::fromArray(self::row($row, 'resources')),
                    self::list($data['resources'], 'resources'),
                ),
                ReplaceablePower::from(self::string($data['replaceablePower'], 'replaceablePower')),
                null === $data['championTag'] ? null : self::string($data['championTag'], 'championTag'),
            );
        } catch (\ValueError $error) {
            throw new \InvalidArgumentException('CardClassification: ' . $error->getMessage(), 0, $error);
        }
    }

    /** `#non-classee` — aucun effet lisible et aucune source de ressources. */
    public function isUnclassified(): bool
    {
        return [] === $this->effects && [] === $this->resources;
    }

    /**
     * @return array{
     *     cardId: string, publicCode: string, energy: ?int, power: ?int, might: ?int,
     *     effects: list<ClassifiedEffect>, resources: list<ResourceSource>,
     *     replaceablePower: string, championTag: ?string
     * }
     */
    public function jsonSerialize(): array
    {
        return [
            'cardId' => $this->cardId,
            'publicCode' => $this->publicCode,
            'energy' => $this->energy,
            'power' => $this->power,
            'might' => $this->might,
            'effects' => $this->effects,
            'resources' => $this->resources,
            'replaceablePower' => $this->replaceablePower->value,
            'championTag' => $this->championTag,
        ];
    }

    /** La première incohérence que l'objet réunit, `null` si aucune. */
    private function incoherence(): ?string
    {
        foreach (['cardId' => $this->cardId, 'publicCode' => $this->publicCode] as $key => $value) {
            if ('' === trim($value)) {
                return sprintf('"%s" is empty.', $key);
            }
        }
        foreach (['energy' => $this->energy, 'power' => $this->power, 'might' => $this->might] as $key => $value) {
            if (null !== $value && $value < 0) {
                return sprintf('"%s" is negative (%d); no card prints one.', $key, $value);
            }
        }
        if (null !== $this->championTag && '' === trim($this->championTag)) {
            return 'championTag is empty: a card without one carries null.';
        }

        return null;
    }

    /**
     * @param array<mixed> $data
     *
     * @throws \InvalidArgumentException une clef inconnue ou manquante
     */
    private static function assertKeys(array $data): void
    {
        $unknown = array_diff(array_keys($data), self::KEYS);
        if ([] !== $unknown) {
            throw new \InvalidArgumentException(
                sprintf('Unknown CardClassification key(s): %s.', implode(', ', $unknown)),
            );
        }
        $missing = array_diff(self::KEYS, array_keys($data));
        if ([] !== $missing) {
            throw new \InvalidArgumentException(
                sprintf('Missing CardClassification key(s): %s.', implode(', ', $missing)),
            );
        }
    }

    /** @throws \InvalidArgumentException */
    private static function string(mixed $value, string $key): string
    {
        if (!\is_string($value)) {
            throw new \InvalidArgumentException(sprintf('CardClassification "%s" must be a string.', $key));
        }

        return $value;
    }

    /** @throws \InvalidArgumentException */
    private static function nullableInt(mixed $value, string $key): ?int
    {
        if (null !== $value && !\is_int($value)) {
            throw new \InvalidArgumentException(sprintf('CardClassification "%s" must be an integer or null.', $key));
        }

        return $value;
    }

    /**
     * @return list<mixed>
     *
     * @throws \InvalidArgumentException
     */
    private static function list(mixed $value, string $key): array
    {
        if (!\is_array($value) || !array_is_list($value)) {
            throw new \InvalidArgumentException(sprintf('CardClassification "%s" must be a list.', $key));
        }

        return $value;
    }

    /**
     * @return array<mixed>
     *
     * @throws \InvalidArgumentException
     */
    private static function row(mixed $value, string $key): array
    {
        if (!\is_array($value)) {
            throw new \InvalidArgumentException(sprintf('CardClassification "%s" entries must be objects.', $key));
        }

        return $value;
    }
}
