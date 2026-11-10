<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;
use LogicException;
use stdClass;

/**
 * **Une valeur JSON décodée et l'endroit où elle est** — ce que {@see ScenarioReader} (task 2.12) parcourt.
 *
 * Deux chemins, et ils ne servent pas à la même chose :
 *
 * - `$path` est le chemin CONCRET, celui qu'un refus nomme : `lines[1].clean.text` ;
 * - `$shape` est le chemin de FORME, sans index, celui sous lequel {@see ScenarioReader::SHAPE} déclare les
 *   clefs d'un objet : `lines[].clean`. Une famille de `patternProperties` y est `….orders.*`.
 *
 * Le document est décodé en objets (`stdClass`) et jamais en tableaux associatifs : c'est ce qui distingue `{}`
 * de `[]`, que `json_decode(…, true)` confond — un objet attendu et une liste donnée est un type faux, pas un
 * objet vide.
 *
 * <a id="lu-ou-refuse"></a>
 * **Chaque clef présente est lue ou refusée** : {@see self::open()} refuse toute clef que la forme ne déclare pas,
 * et {@see self::done()} lève une `LogicException` si une clef déclarée était présente sans que le lecteur la
 * lise — une clef acceptée en silence serait le défaut qu'un format fermé existe pour empêcher.
 */
final class ScenarioJsonNode
{
    /** @var array<string, true> les clefs de cet objet que le lecteur a lues */
    private array $read = [];

    private function __construct(
        private readonly mixed $value,
        public readonly string $path,
        public readonly string $shape,
    ) {
    }

    public static function root(mixed $value): self
    {
        return new self($value, '', '');
    }

    /**
     * Cet objet, ses clefs vérifiées contre celles que sa forme déclare.
     *
     * @param list<string> $keys
     */
    public function open(array $keys): self
    {
        foreach (array_keys($this->properties()) as $key) {
            if (!in_array((string) $key, $keys, true)) {
                throw InvalidScenario::unknownKey($this->child((string) $key));
            }
        }

        return $this;
    }

    public function get(string $key): self
    {
        return $this->find($key) ?? throw InvalidScenario::missingKey($this->child($key));
    }

    public function find(string $key): ?self
    {
        $properties = $this->properties();
        if (!array_key_exists($key, $properties)) {
            return null;
        }
        $this->read[$key] = true;

        return new self($properties[$key], $this->child($key), self::join($this->shape, $key));
    }

    /**
     * Toutes les clefs de l'objet comptent pour lues : une famille de `patternProperties`, clef => valeur. La
     * clef elle-même se vérifie là où son vocabulaire vit ({@see ScenarioPosition}).
     *
     * @return array<string, self>
     */
    public function entries(): array
    {
        $entries = [];
        foreach ($this->properties() as $key => $value) {
            $this->read[(string) $key] = true;
            $entries[(string) $key] = new self($value, $this->child((string) $key), $this->shape . '.*');
        }

        return $entries;
    }

    public function done(): void
    {
        foreach (array_keys($this->properties()) as $key) {
            if (!isset($this->read[(string) $key])) {
                throw new LogicException(sprintf(
                    'Scenario reader accepted "%s" without reading it: declare it read or refuse it.',
                    $this->child((string) $key),
                ));
            }
        }
    }

    /** @return list<self> */
    public function items(): array
    {
        if (!is_array($this->value)) {
            throw $this->typeError('list');
        }
        $items = [];
        foreach (array_values($this->value) as $rank => $item) {
            $items[] = new self($item, sprintf('%s[%d]', $this->path, $rank), $this->shape . '[]');
        }

        return $items;
    }

    /** @return list<string> */
    public function strings(): array
    {
        return array_map(static fn (self $item): string => $item->string(), $this->items());
    }

    public function string(): string
    {
        return is_string($this->value) ? $this->value : throw $this->typeError('string');
    }

    public function int(): int
    {
        return is_int($this->value) ? $this->value : throw $this->typeError('integer');
    }

    public function bool(): bool
    {
        return is_bool($this->value) ? $this->value : throw $this->typeError('boolean');
    }

    /** `$defs.FrozenState.source.session` : un identifiant de session entier, ou un texte (task E3/1.18). */
    public function intOrString(): int|string
    {
        return is_int($this->value) || is_string($this->value)
            ? $this->value
            : throw $this->typeError('integer or string');
    }

    /** Cet objet a-t-il cette clef — sans la compter pour lue (une clef refusée par version, task E3/1.18). */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->properties());
    }

    /**
     * <a id="charge-opaque"></a>
     * **Un objet OPAQUE, rendu en tableau associatif** (task E3/1.18) : l'état gelé d'un `from_state`, que le
     * format ne décrit pas clef par clef parce que son contrat est celui de `Boardgame` (sa `schemaVersion`), pas
     * celui du scénario. Ses clefs ne passent pas par {@see self::open()} ; la valeur seule est vérifiée objet.
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $this->properties();
        $decoded = json_decode((string) json_encode($this->value, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw $this->typeError('object');
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /** @return array<array-key, mixed> */
    private function properties(): array
    {
        if (!$this->value instanceof stdClass) {
            throw $this->typeError('object');
        }

        return get_object_vars($this->value);
    }

    private function child(string $key): string
    {
        return self::join($this->path, $key);
    }

    private function typeError(string $expected): InvalidScenario
    {
        $given = match (true) {
            $this->value instanceof stdClass => 'object',
            is_array($this->value) => 'list',
            default => get_debug_type($this->value),
        };

        return InvalidScenario::type($this->path === '' ? InvalidScenario::ROOT : $this->path, $expected, $given);
    }

    private static function join(string $parent, string $key): string
    {
        return $parent === '' ? $key : $parent . '.' . $key;
    }
}
