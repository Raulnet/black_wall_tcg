<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Chain\AbilitySection;

/**
 * **Une valeur NOMMÉE en résolution, mémorisée sur l'instance qui l'a nommée** (task-204, schéma 1.90,
 * {@see \App\Plugin\Riftbound\Game\CardInstance} `#ce-qui-a-ete-nomme`).
 *
 * Le vocabulaire voyage avec la valeur : un lecteur (« *spells with THAT NAME* », « *with the NAMED
 * tag* », « *a copy of THAT UNIT* ») demande la valeur de SON vocabulaire à la source, et la clef de
 * capacité ({@see self::keyOf()}) dit QUELLE capacité a nommé — une carte peut nommer deux fois.
 */
final readonly class NamedChoice implements \JsonSerializable
{
    public function __construct(
        public NamingVocabulary $vocabulary,
        /** le nom, l'`originId` du tag, ou l'`instanceId` de l'unité retenue */
        public string $value,
    ) {
        if ($value === '') {
            throw new \LogicException(sprintf('Rule %s: a named value names something.', $vocabulary->rule()));
        }
    }

    /** La clef d'une capacité : sa section et son rang (`rules_text:0`). */
    public static function keyOf(AbilitySection $section, int $abilityIndex): string
    {
        return $section->value . ':' . $abilityIndex;
    }

    /** `true` quand la clef a la forme de {@see self::keyOf()} et une section connue. */
    public static function isAKey(string $key): bool
    {
        $parts = explode(':', $key);

        return count($parts) === 2 && AbilitySection::tryFrom($parts[0]) !== null && ctype_digit($parts[1]);
    }

    /** @return array{vocabulary: string, value: string} */
    public function jsonSerialize(): array
    {
        return ['vocabulary' => $this->vocabulary->value, 'value' => $this->value];
    }

    /**
     * Schéma 1.90 — un vocabulaire inconnu LÈVE (`NamingVocabulary::from()`), une valeur qui n'est pas
     * une chaîne non vide aussi.
     *
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $vocabulary = $data['vocabulary'] ?? null;
        $value = $data['value'] ?? null;

        if (!is_string($vocabulary) || !is_string($value) || $value === '') {
            throw new \InvalidArgumentException('Schema 1.90: a named value carries a vocabulary and a value.');
        }

        return new self(NamingVocabulary::from($vocabulary), $value);
    }
}
