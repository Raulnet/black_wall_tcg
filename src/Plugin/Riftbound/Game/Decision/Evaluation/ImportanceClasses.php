<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use InvalidArgumentException;
use JsonException;

/**
 * **Les classes d'importance du deck, lues par l'évaluateur** (task E3/2.11, `04-2-1` §8) : à chaque terme du
 * vocabulaire fermé ({@see EvaluationTerm}) que le deck classe, sa {@see ImportanceClass} ; un terme que le deck ne
 * classe pas n'a pas de classe (`null`), ce qui n'est pas `low`.
 *
 * <a id="aveu"></a>
 * ## Un aveu reste un aveu (⚖️ E3-2)
 *
 * Les 34 Playbooks portent `importanceClasses` en `unavailable (not_derived)` (⚖️ E2-7) : {@see self::fromTerm()} en
 * fait des classes **indisponibles** qui gardent leur raison, et {@see OptionPertinence} rend alors un niveau
 * `unavailable` — aucune classe par défaut, ici ni ailleurs. Un terme `refused` se refuse, comme le fait
 * `DeckValues` : une donnée du deck est mesurée ou non dérivée, jamais refusée.
 *
 * <a id="forme"></a>
 * ## Comment un `Term` scalaire porte une correspondance
 *
 * `Term::measured()` n'admet qu'un scalaire, et le Core transporte sans lire : la correspondance mesurée est donc une
 * **chaîne JSON** — un objet `{nom de terme → classe}` — sur l'échelle nommée {@see self::SCALE}. C'est la forme que
 * lisent les fixtures de test (les seules valeurs déclarées, ⚖️ E3-2) et que rend {@see self::toTerm()}.
 *
 * Elle n'est **pas** celle que `Playbook.schema.json` (`$defs.ImportanceByObjective`) promet au dériveur : une liste
 * par objectif de position, chacune ordonnant des classes de caractéristiques. Choisir l'objectif de la position
 * courante, puis rabattre ses classes sur les trois de {@see ImportanceClass}, est la lecture de l'étape qui dérivera
 * les classes (E5, matière en 5.4) — elle n'est pas écrite ici, et aucun Playbook ne porte cette forme aujourd'hui.
 *
 * Un nom hors du vocabulaire fermé, une classe hors de {@see ImportanceClass}, une correspondance vide, une autre
 * échelle : refusés, jamais ignorés.
 */
final readonly class ImportanceClasses
{
    public const SCALE = 'importance_classes';

    /**
     * @param array<string, ImportanceClass> $classes par valeur d'{@see EvaluationTerm}
     */
    private function __construct(
        private array $classes,
        private ?string $reason,
    ) {
    }

    /** Les classes d'un terme de `DeckValues` : un aveu garde sa raison, une mesure se lit (`#forme`). */
    public static function fromTerm(Term $term): self
    {
        return match ($term->status) {
            TermStatus::Unavailable => self::unavailable((string) $term->reason),
            TermStatus::Refused => throw new InvalidArgumentException(sprintf(
                'Importance classes "%s" are refused: a deck value is measured or not derived, never refused.',
                $term->name,
            )),
            TermStatus::Measured => self::measured($term),
        };
    }

    public static function unavailable(string $reason): self
    {
        if ('' === trim($reason)) {
            throw new InvalidArgumentException('Unavailable importance classes need their reason.');
        }

        return new self([], $reason);
    }

    /**
     * Des classes **déclarées** — en fixture de test seulement (⚖️ E3-2).
     *
     * @param array<string, ImportanceClass> $classes par valeur d'{@see EvaluationTerm}
     */
    public static function declared(array $classes): self
    {
        if ([] === $classes) {
            throw new InvalidArgumentException('Declared importance classes classify at least one term.');
        }
        foreach (array_keys($classes) as $name) {
            if (null === EvaluationTerm::tryFrom($name)) {
                throw new InvalidArgumentException(sprintf(
                    'Importance classes name "%s", which is not an evaluation term.',
                    $name,
                ));
            }
        }

        return new self($classes, null);
    }

    public function isAvailable(): bool
    {
        return null === $this->reason;
    }

    /** La raison de l'aveu, `null` pour des classes disponibles. */
    public function reason(): ?string
    {
        return $this->reason;
    }

    /** La classe que le deck donne à ce terme ; `null` s'il ne le classe pas, ou si les classes sont un aveu. */
    public function classOf(EvaluationTerm $term): ?ImportanceClass
    {
        return $this->classes[$term->value] ?? null;
    }

    /** La forme `Term` de ces classes (`#forme`), sous le nom `$name`. */
    public function toTerm(string $name): Term
    {
        if (null !== $this->reason) {
            return Term::unavailable($name, $this->reason);
        }
        $map = array_map(static fn (ImportanceClass $class): string => $class->value, $this->classes);

        return Term::measured($name, json_encode($map, JSON_THROW_ON_ERROR), self::SCALE);
    }

    private static function measured(Term $term): self
    {
        if (self::SCALE !== $term->scale || !\is_string($term->value)) {
            throw new InvalidArgumentException(sprintf(
                'Importance classes "%s" are a JSON object on scale "%s", got %s on "%s".',
                $term->name,
                self::SCALE,
                get_debug_type($term->value),
                (string) $term->scale,
            ));
        }
        try {
            $decoded = json_decode($term->value, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException(
                sprintf('Importance classes "%s" are not JSON.', $term->name),
                previous: $exception,
            );
        }
        if (!\is_array($decoded) || ([] !== $decoded && array_is_list($decoded))) {
            throw new InvalidArgumentException(sprintf('Importance classes "%s" are not an object.', $term->name));
        }

        return self::declared(self::classes($term->name, $decoded));
    }

    /**
     * @param array<mixed> $decoded
     *
     * @return array<string, ImportanceClass>
     */
    private static function classes(string $name, array $decoded): array
    {
        $classes = [];
        foreach ($decoded as $termName => $value) {
            $class = \is_string($value) ? ImportanceClass::tryFrom($value) : null;
            if (null === $class) {
                throw new InvalidArgumentException(sprintf(
                    'Importance classes "%s" give "%s" the class %s, outside: %s.',
                    $name,
                    $termName,
                    var_export($value, true),
                    implode(', ', array_column(ImportanceClass::cases(), 'value')),
                ));
            }
            $classes[(string) $termName] = $class;
        }

        return $classes;
    }
}
