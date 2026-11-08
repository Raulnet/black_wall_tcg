<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **La version de la classification des cartes** — ce que la guideline §10 fait porter à chaque décision et à
 * chaque Snapshot de l'IA (« *la version de la classification des cartes (l'index général)* »). ⚖️ E2-2, tranché
 * (ADR 0168) : le **couple schéma de l'index × empreinte du contenu de la section `classification`**, jamais un
 * numéro tenu à la main. Deux classifications égales ont la même version ; un changement de dictionnaire ou d'AST
 * qui déplace une classification se voit sans qu'on incrémente rien.
 *
 * Sa forme écrite est `{schemaVersion}:sha256:{64 hex minuscules}` — `1.3:sha256:9f86d0…` —, l'empreinte ayant la
 * forme de `derivedFrom.contentFingerprint` du Playbook (`RiftboundPlaybookWriter::fingerprintOf()`).
 *
 * <a id="canonique"></a>
 * ## L'empreinte : le JSON CANONIQUE de la section
 *
 * Pour que deux écritures du même contenu donnent la même empreinte, la section passe par quatre temps :
 *
 * 1. **normalisation** — `json_encode` puis `json_decode(…, true)` : un `JsonSerializable`
 *    ({@see CardClassification}, ses effets, ses sources) devient le tableau qu'il écrit, exactement comme
 *    l'écrira le fichier ;
 * 2. **tri** — récursivement, tout tableau associatif est trié par clef (`ksort`, `SORT_STRING` : ordre des octets) ;
 *    une **liste** (`array_is_list`) garde son ordre, parce que l'ordre d'une liste est un contenu (les effets d'une
 *    carte se lisent dans l'ordre de son texte) ;
 * 3. **encodage** — `json_encode` avec `JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION`
 *    et **sans** `JSON_PRETTY_PRINT` : aucun espace, aucun retour à la ligne, `/` et l'UTF-8 écrits tels quels ;
 * 4. **hachage** — `'sha256:' . hash('sha256', $canonique)`.
 *
 * Deux conséquences de la normalisation, assumées : un objet vide et une liste vide s'écrivent tous deux `[]`, et un
 * objet aux clefs `"0"`, `"1"`… se lit comme une liste. Aucune section de classification ne porte l'un ou l'autre
 * avec un sens distinct (elle est clefée par `cardId`).
 *
 * <a id="ce-qu-elle-n-est-pas"></a>
 * ## Ce que la version N'EST PAS
 *
 * - **ni `generatedAt`** : l'index reconstruit à l'identique une heure plus tard a la même version — une date dit
 *   QUAND, la version dit QUOI ;
 * - **ni la version du schéma CardAst** : une montée du schéma des artefacts qui ne change aucune classification ne
 *   change pas la version ; seule la moitié « schéma » est celle de **l'index** (`InteractionIndexBuilder::
 *   SCHEMA_VERSION`), qui dit comment la section se lit ;
 * - **ni un compteur manuel** : rien ne s'incrémente, tout se recalcule ;
 * - **ni `list.fingerprint`** d'un deck, ni la version d'un Playbook (`DeckPlaybook::$version`) : elle ne dit rien
 *   d'un deck, seulement de la classification des cartes de tout le corpus.
 *
 * <a id="lue-par-personne"></a>
 * ## Rien du chemin de décision ne la lit en E2
 *
 * ⚖️ E2-2 : la version est **enregistrée nulle part en E2** — aucun fichier de `Game/` ni de `Service/GameSetup/` ne
 * la nomme (un test le vérifie). E3 l'écrira dans `session_decisions.detail` avec la première politique qui lit
 * l'index du deck.
 */
final class ClassificationVersion implements \Stringable
{
    /** La moitié « schéma » : celle de l'index, `majeur.mineur`. */
    public const SCHEMA_PATTERN = '/^\d+\.\d+$/';

    /** La moitié « empreinte » : la forme de `derivedFrom.contentFingerprint`. */
    public const FINGERPRINT_PATTERN = '/^sha256:[0-9a-f]{64}$/';

    /** Les drapeaux de l'encodage canonique, `#canonique` temps 3 — sans `JSON_PRETTY_PRINT`. */
    public const CANONICAL_ENCODE = \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PRESERVE_ZERO_FRACTION
        | \JSON_THROW_ON_ERROR;

    /**
     * @throws \InvalidArgumentException une moitié hors de sa forme
     */
    public function __construct(
        public readonly string $schemaVersion,
        public readonly string $fingerprint,
    ) {
        if (1 !== preg_match(self::SCHEMA_PATTERN, $schemaVersion)) {
            throw new \InvalidArgumentException(sprintf(
                'ClassificationVersion: schema version "%s" is not "major.minor".',
                $schemaVersion,
            ));
        }
        if (1 !== preg_match(self::FINGERPRINT_PATTERN, $fingerprint)) {
            throw new \InvalidArgumentException(sprintf(
                'ClassificationVersion: fingerprint "%s" is not "sha256:" followed by 64 lowercase hex digits.',
                $fingerprint,
            ));
        }
    }

    /**
     * La version d'une section `classification` telle que l'index la porte (`#canonique`).
     *
     * @param array<mixed> $section
     *
     * @throws \InvalidArgumentException une section que JSON ne sait pas écrire, ou un schéma hors forme
     */
    public static function fromSection(string $schemaVersion, array $section): self
    {
        return new self($schemaVersion, 'sha256:' . hash('sha256', self::canonicalJson($section)));
    }

    /**
     * Relit `{schemaVersion}:sha256:{hex}`. Refuse, en le nommant : une chaîne vide, une chaîne sans le séparateur
     * `:` du schéma, un schéma qui n'est pas `majeur.mineur`, une empreinte qui n'est pas `sha256:` suivi de 64
     * chiffres hexadécimaux minuscules.
     *
     * @throws \InvalidArgumentException
     */
    public static function fromString(string $version): self
    {
        if ('' === $version) {
            throw new \InvalidArgumentException('ClassificationVersion: the version string is empty.');
        }
        $separator = strpos($version, ':');
        if (false === $separator) {
            throw new \InvalidArgumentException(sprintf(
                'ClassificationVersion: "%s" has no ":" between the schema version and the fingerprint.',
                $version,
            ));
        }

        return new self(substr($version, 0, $separator), substr($version, $separator + 1));
    }

    /**
     * Le JSON canonique d'une section, `#canonique` temps 1 à 3 — public pour qu'un lecteur puisse refaire le calcul.
     *
     * @param array<mixed> $section
     *
     * @throws \InvalidArgumentException une section que JSON ne sait pas écrire
     */
    public static function canonicalJson(array $section): string
    {
        try {
            $normalized = json_decode(json_encode($section, self::CANONICAL_ENCODE), true, 512, \JSON_THROW_ON_ERROR);

            return json_encode(self::sorted($normalized), self::CANONICAL_ENCODE);
        } catch (\JsonException $error) {
            throw new \InvalidArgumentException(
                'ClassificationVersion: the section cannot be written as JSON: ' . $error->getMessage(),
                0,
                $error,
            );
        }
    }

    public function equals(self $other): bool
    {
        return $this->schemaVersion === $other->schemaVersion && $this->fingerprint === $other->fingerprint;
    }

    public function __toString(): string
    {
        return $this->schemaVersion . ':' . $this->fingerprint;
    }

    /** `#canonique` temps 2 : les clefs d'un objet triées, l'ordre d'une liste gardé, récursivement. */
    private static function sorted(mixed $value): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }
        $value = array_map(self::sorted(...), $value);
        if (!array_is_list($value)) {
            ksort($value, \SORT_STRING);
        }

        return $value;
    }
}
