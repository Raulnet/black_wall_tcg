<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Exception\InvalidPlay;
use LogicException;
use stdClass;

/**
 * **Un nœud d'un fichier de Play, avec son chemin** (task E2/2.4) — ce que {@see PlayReader} lit, et l'endroit d'où
 * part chaque refus de forme. Deux chemins par nœud : `$path`, l'adresse EXACTE dans le document, que le refus cite
 * (`steps[1].preconditions[0].variable`, la forme d'`InvalidPlay::$path`) ; `$shape`, la même sans les rangs
 * (`steps[].preconditions[].variable`), qui désigne une forme d'objet et sur laquelle {@see PlayReader::SHAPE} et le
 * test d'accord schéma ↔ lecteur se comparent.
 *
 * <a id="pas-scenario-json-node"></a>
 * **Le jumeau de `Scenario\ScenarioJsonNode`, écrit à part et non partagé** : un lecteur par schéma (fiche 2.4). Le
 * nœud du scénario lève des `InvalidScenario`, celui-ci des `InvalidPlay` ; un nœud commun devrait choisir une
 * exception ou en paramétrer la fabrique, et ferait d'un changement de forme d'un format un changement de l'autre.
 * Celui-ci sait en plus lire un booléen et le scalaire d'une précondition, que le format de scénario n'a pas.
 *
 * <a id="lu-ou-refuse"></a>
 * **Une clef est lue ou refusée, jamais acceptée en silence** : {@see self::open()} refuse toute clef que la forme ne
 * déclare pas, {@see self::done()} lève une `LogicException` (un défaut du lecteur, pas du fichier) sur une clef
 * déclarée que le lecteur n'a pas lue.
 *
 * @internal
 */
final class PlayJsonNode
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
     * Ouvre l'objet sur les clefs qu'il déclare ; la première clef hors de `$keys` est refusée avec son chemin.
     *
     * @param list<string> $keys
     */
    public function open(array $keys): self
    {
        foreach (array_keys($this->properties()) as $key) {
            if (!in_array((string) $key, $keys, true)) {
                throw InvalidPlay::unknownKey($this->child((string) $key));
            }
        }

        return $this;
    }

    public function get(string $key): self
    {
        return $this->find($key) ?? throw InvalidPlay::missingKey($this->child($key));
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

    /** Le nombre de clefs de l'objet — `minProperties` d'un objet dont toutes les clefs sont facultatives. */
    public function size(): int
    {
        return count($this->properties());
    }

    public function done(): void
    {
        foreach (array_keys($this->properties()) as $key) {
            if (!isset($this->read[(string) $key])) {
                throw new LogicException(sprintf(
                    'Play reader accepted "%s" without reading it: declare it read or refuse it.',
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

    /** La valeur d'une précondition, `oneOf` integer / boolean / string du schéma ; le type fin est l'objet. */
    public function scalar(): int|bool|string
    {
        return is_int($this->value) || is_bool($this->value) || is_string($this->value)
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

    private function typeError(string $expected): InvalidPlay
    {
        $given = match (true) {
            $this->value instanceof stdClass => 'object',
            is_array($this->value) => 'list',
            default => get_debug_type($this->value),
        };

        return InvalidPlay::type($this->path === '' ? '$' : $this->path, $expected, $given);
    }

    private static function join(string $parent, string $key): string
    {
        return $parent === '' ? $key : $parent . '.' . $key;
    }
}
