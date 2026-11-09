<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Index;

use App\Plugin\Riftbound\Exception\InvalidDeckIndex;
use LogicException;
use stdClass;

/**
 * **Un nœud d'un fichier d'index de deck, avec son chemin** (task E2/2.9) — ce que {@see DeckIndexReader} lit, et
 * l'endroit d'où part chaque refus de forme. Deux chemins par nœud : `$path`, l'adresse EXACTE dans le document, que
 * le refus cite (`cards.ogn-001-298.usages[0].step`) ; `$shape`, la même sans les rangs ni les identifiants de carte
 * (`cards.*.usages[].step`), sur laquelle {@see DeckIndexReader::SHAPE} et le test d'accord schéma ↔ lecteur se
 * comparent. `*` est la clef d'un `patternProperties` du schéma : celle de `cards`, la seule.
 *
 * **Le jumeau de `Service\Playbook\PlayJsonNode`, écrit à part et non partagé**
 * (`PlayJsonNode#pas-scenario-json-node`) : un lecteur par schéma, et celui-ci lève des `InvalidDeckIndex`. Il sait
 * en plus ouvrir un objet à clefs libres ({@see self::entries()}) et dire qu'une valeur est `null`
 * ({@see self::isNull()}), que le Play n'a pas.
 *
 * **Une clef est lue ou refusée, jamais acceptée en silence** : {@see self::open()} refuse toute clef que la forme ne
 * déclare pas, {@see self::done()} lève une `LogicException` (un défaut du lecteur, pas du fichier) sur une clef
 * déclarée que le lecteur n'a pas lue.
 *
 * @internal
 */
final class DeckIndexJsonNode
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

    /** Le chemin que cite un refus : `$` pour la racine. */
    public function where(): string
    {
        return '' === $this->path ? InvalidDeckIndex::ROOT : $this->path;
    }

    /**
     * Ouvre l'objet sur les clefs qu'il déclare ; la première clef hors de `$keys` est refusée avec son chemin.
     *
     * @param list<string> $keys
     */
    public function open(array $keys): self
    {
        foreach (array_keys($this->properties()) as $key) {
            if (!\in_array((string) $key, $keys, true)) {
                throw InvalidDeckIndex::unknownKey($this->child((string) $key));
            }
        }

        return $this;
    }

    public function get(string $key): self
    {
        $properties = $this->properties();
        if (!\array_key_exists($key, $properties)) {
            throw InvalidDeckIndex::missingKey($this->child($key));
        }
        $this->read[$key] = true;

        return new self($properties[$key], $this->child($key), self::join($this->shape, $key));
    }

    /** Une clef facultative : nulle quand l'objet ne la porte pas. */
    public function find(string $key): ?self
    {
        return \array_key_exists($key, $this->properties()) ? $this->get($key) : null;
    }

    /**
     * Les entrées d'un objet à clefs libres (`patternProperties`), dans l'ordre du document, toutes marquées lues.
     *
     * @return array<string, self>
     */
    public function entries(): array
    {
        $entries = [];
        foreach ($this->properties() as $key => $value) {
            $this->read[(string) $key] = true;
            $entries[(string) $key] = new self($value, $this->child((string) $key), self::join($this->shape, '*'));
        }

        return $entries;
    }

    public function done(): void
    {
        foreach (array_keys($this->properties()) as $key) {
            if (!isset($this->read[(string) $key])) {
                throw new LogicException(sprintf(
                    'Deck index reader accepted "%s" without reading it: declare it read or refuse it.',
                    $this->child((string) $key),
                ));
            }
        }
    }

    /** @return list<self> */
    public function items(): array
    {
        if (!\is_array($this->value)) {
            throw $this->typeError('list');
        }
        $items = [];
        foreach (array_values($this->value) as $rank => $item) {
            $items[] = new self($item, sprintf('%s[%d]', $this->path, $rank), $this->shape . '[]');
        }

        return $items;
    }

    public function isNull(): bool
    {
        return null === $this->value;
    }

    public function string(): string
    {
        return \is_string($this->value) ? $this->value : throw $this->typeError('string');
    }

    public function int(): int
    {
        return \is_int($this->value) ? $this->value : throw $this->typeError('integer');
    }

    /** La valeur d'une précondition, `oneOf` integer / boolean / string du schéma ; le type fin est l'objet. */
    public function scalar(): int|bool|string
    {
        return \is_int($this->value) || \is_bool($this->value) || \is_string($this->value)
            ? $this->value
            : throw $this->typeError('integer, boolean or string');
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

    private function typeError(string $expected): InvalidDeckIndex
    {
        $given = match (true) {
            $this->value instanceof stdClass => 'object',
            \is_array($this->value) => 'list',
            default => get_debug_type($this->value),
        };

        return InvalidDeckIndex::type($this->where(), $expected, $given);
    }

    private static function join(string $parent, string $key): string
    {
        return '' === $parent ? $key : $parent . '.' . $key;
    }
}
