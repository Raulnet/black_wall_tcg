<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **La section `classification` de l'index général, relue** — ⚖️ E2-1 (ADR 0168) : la classification vit DANS
 * `InteractionIndex.json`, schéma 1.3. Cette classe est le contrat de la section ; `InteractionIndex` la porte et
 * en expose les accesseurs, l'écriture est celle de `InteractionIndexBuilder` (E2 3.1).
 *
 * <a id="forme"></a>
 * ## La forme exacte — le contrat que la 3.1 écrit
 *
 * ```
 * "classification": {
 *     "version": "1.3:sha256:…",                 // obligatoire — ClassificationVersion
 *     "cards": { "<cardId>": CardClassification }, // obligatoire — un objet, clefé par le cardId de l'entrée
 *     "unclassified": ["<cardId>", …],           // obligatoire — exactement les cartes de `cards` non classées
 *     "medianEnergy": 3,                         // permise — la borne de coût médiane du corpus, entier ≥ 0
 *     "byFamily": { "<EffectFamily>": 12, … }    // permise — un compte par famille, entier ≥ 0
 * }
 * ```
 *
 * **Une clef inconnue est refusée**, comme partout dans ce plugin : `medianEnergy` et `byFamily` sont déclarées ici
 * dès la 1.5 pour que la 3.1 les écrive sans toucher au lecteur. `byFamily` compte des **cartes** — une fois par
 * famille qu'au moins une entrée porte (`InteractionIndexBuilder#schema-1-3`) ; le lecteur n'en vérifie que la
 * forme, jamais la somme.
 *
 * <a id="garde"></a>
 * ## Le garde de version
 *
 * `version` doit être **égale** à `ClassificationVersion::fromSection(schéma, section sans `version`)`, le schéma
 * étant la moitié « schéma » de la version déclarée — qui doit elle-même être le `schemaVersion` de l'index quand
 * celui-ci en porte un. Une section dont le contenu a bougé sans que la version suive est refusée à la lecture :
 * c'est ce que la 1.4 rend possible.
 *
 * <a id="absente"></a>
 * ## Une section absente n'est jamais une erreur
 *
 * Un index 1.2 n'a pas de section `classification` : {@see self::absent()} rend une version `null`, aucune carte,
 * une liste `unclassified` vide, `medianEnergy` `null` et `byFamily` vide. C'est la règle de `mechanics` sur un
 * index 1.1. Une section **présente** mais mal formée, elle, se refuse.
 */
final class ClassificationSection
{
    /** @var list<string> */
    public const REQUIRED_KEYS = ['version', 'cards', 'unclassified'];

    /** @var list<string> déclarées dès la 1.5 pour la 3.1 (`#forme`) */
    public const PERMITTED_KEYS = ['medianEnergy', 'byFamily'];

    /**
     * @param array<string, CardClassification> $cards
     * @param list<string>                      $unclassified
     * @param array<string, int>                $byFamily
     */
    private function __construct(
        public readonly ?ClassificationVersion $version,
        private readonly array $cards,
        public readonly array $unclassified,
        public readonly ?int $medianEnergy,
        public readonly array $byFamily,
    ) {
    }

    /** `#absente` — un index 1.2, ou un index sans fichier. */
    public static function absent(): self
    {
        return new self(null, [], [], null, []);
    }

    /**
     * La section d'un index décodé : absente si la clef manque, relue et gardée sinon.
     *
     * @param array<mixed> $payload l'index entier
     *
     * @throws \InvalidArgumentException une section présente mais mal formée, ou dont la version ne suit pas
     */
    public static function ofIndex(array $payload): self
    {
        if (!\array_key_exists('classification', $payload)) {
            return self::absent();
        }
        $section = $payload['classification'];
        if (!\is_array($section)) {
            throw self::refusal('the section must be an object');
        }
        $indexSchema = $payload['schemaVersion'] ?? null;

        return self::fromArray($section, \is_string($indexSchema) ? $indexSchema : null);
    }

    /**
     * @param array<mixed> $section
     *
     * @throws \InvalidArgumentException
     */
    public static function fromArray(array $section, ?string $indexSchema = null): self
    {
        self::assertKeys($section);
        $version = self::version($section, $indexSchema);
        $cards = self::cards($section['cards']);
        $unclassified = self::unclassifiedList($section['unclassified'], $cards);

        return new self(
            $version,
            $cards,
            $unclassified,
            self::medianEnergyOf($section),
            self::byFamilyOf($section),
        );
    }

    /** Le nombre de cartes que la section porte, classées ou non — 0 sur une section absente. */
    public function size(): int
    {
        return \count($this->cards);
    }

    /** `null` pour une carte que la section ne porte pas — une réponse, jamais une levée. */
    public function cardOf(string $cardId): ?CardClassification
    {
        return $this->cards[$cardId] ?? null;
    }

    /**
     * @param array<mixed> $section
     *
     * @throws \InvalidArgumentException
     */
    private static function assertKeys(array $section): void
    {
        $unknown = array_diff(array_map(strval(...), array_keys($section)), self::REQUIRED_KEYS, self::PERMITTED_KEYS);
        if ([] !== $unknown) {
            throw self::refusal(sprintf('unknown key(s) "%s"', implode('", "', $unknown)));
        }
        $missing = array_diff(self::REQUIRED_KEYS, array_keys($section));
        if ([] !== $missing) {
            throw self::refusal(sprintf('missing key(s) "%s"', implode('", "', $missing)));
        }
    }

    /**
     * `#garde` — la version déclarée contre celle recalculée du reste de la section.
     *
     * @param array<mixed> $section
     *
     * @throws \InvalidArgumentException
     */
    private static function version(array $section, ?string $indexSchema): ClassificationVersion
    {
        if (!\is_string($section['version'])) {
            throw self::refusal('"version" must be a string');
        }
        $declared = ClassificationVersion::fromString($section['version']);
        if (null !== $indexSchema && $declared->schemaVersion !== $indexSchema) {
            throw self::refusal(sprintf(
                'version schema "%s" is not the index schema "%s"',
                $declared->schemaVersion,
                $indexSchema,
            ));
        }
        $content = $section;
        unset($content['version']);
        $recomputed = ClassificationVersion::fromSection($declared->schemaVersion, $content);
        if (!$recomputed->equals($declared)) {
            throw self::refusal(sprintf(
                'version "%s" does not match the content, which fingerprints as "%s"',
                $declared,
                $recomputed,
            ));
        }

        return $declared;
    }

    /**
     * @return array<string, CardClassification>
     *
     * @throws \InvalidArgumentException
     */
    private static function cards(mixed $cards): array
    {
        if (!\is_array($cards)) {
            throw self::refusal('"cards" must be an object');
        }
        $read = [];
        foreach ($cards as $cardId => $entry) {
            if (!\is_array($entry)) {
                throw self::refusal(sprintf('card "%s" must be an object', $cardId));
            }
            $card = CardClassification::fromArray($entry);
            if ($card->cardId !== (string) $cardId) {
                throw self::refusal(sprintf('card key "%s" carries the cardId "%s"', $cardId, $card->cardId));
            }
            $read[$card->cardId] = $card;
        }

        return $read;
    }

    /**
     * Exactement les cartes de `cards` dont {@see CardClassification::isUnclassified()} est vraie, chacune une fois.
     *
     * @param array<string, CardClassification> $cards
     *
     * @return list<string>
     *
     * @throws \InvalidArgumentException
     */
    private static function unclassifiedList(mixed $list, array $cards): array
    {
        $isIdList = \is_array($list) && array_is_list($list)
            && [] === array_filter($list, static fn (mixed $id): bool => !\is_string($id));
        if (!$isIdList) {
            throw self::refusal('"unclassified" must be a list of card ids');
        }
        /** @var list<string> $list */
        if (\count($list) !== \count(array_unique($list))) {
            throw self::refusal('"unclassified" lists a card twice');
        }
        $expected = array_keys(array_filter(
            $cards,
            static fn (CardClassification $card): bool => $card->isUnclassified(),
        ));
        $stray = array_diff($list, $expected);
        $forgotten = array_diff($expected, $list);
        if ([] !== $stray || [] !== $forgotten) {
            throw self::refusal(sprintf(
                '"unclassified" disagrees with "cards" (listed but classified or absent: "%s"; '
                . 'unclassified but unlisted: "%s")',
                implode('", "', $stray),
                implode('", "', $forgotten),
            ));
        }

        return $list;
    }

    /**
     * @param array<mixed> $section
     *
     * @throws \InvalidArgumentException
     */
    private static function medianEnergyOf(array $section): ?int
    {
        $median = $section['medianEnergy'] ?? null;
        if (\array_key_exists('medianEnergy', $section) && (!\is_int($median) || $median < 0)) {
            throw self::refusal('"medianEnergy" must be a non-negative integer');
        }

        return $median;
    }

    /**
     * @param array<mixed> $section
     *
     * @return array<string, int>
     *
     * @throws \InvalidArgumentException
     */
    private static function byFamilyOf(array $section): array
    {
        $byFamily = $section['byFamily'] ?? [];
        if (!\is_array($byFamily)) {
            throw self::refusal('"byFamily" must be an object');
        }
        $read = [];
        foreach ($byFamily as $family => $count) {
            if (null === EffectFamily::tryFrom((string) $family)) {
                throw self::refusal(sprintf('"byFamily" names "%s", which is no EffectFamily', $family));
            }
            if (!\is_int($count) || $count < 0) {
                throw self::refusal(sprintf('"byFamily" count of "%s" must be a non-negative integer', $family));
            }
            $read[(string) $family] = $count;
        }

        return $read;
    }

    private static function refusal(string $reason): \InvalidArgumentException
    {
        return new \InvalidArgumentException('InteractionIndex classification section: ' . $reason . '.');
    }
}
