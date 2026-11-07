<?php

declare(strict_types=1);

namespace App\Core\Evaluation;

/**
 * L'enveloppe de résultat Core : un terme nommé, sa valeur, son échelle native, son statut et,
 * quand il n'y a pas de valeur, la raison — la forme que tranche l'ADR 0166 (⚖️ n°6 de la
 * guideline IA coach, §15), et celle que prendra tout ce que les contextes de jeu et d'analyse
 * rendront.
 *
 * **Un `Term` porte un niveau, jamais un pourcentage** (`docs/guideline-ia-coach.md` §6.4) : la
 * valeur d'un indicateur est un niveau absolu et indépendant, dans l'échelle native que le plugin
 * déclare, jamais une part d'un total, jamais une probabilité, jamais normalisé.
 *
 * **Le Core transporte, il ne lit pas** ({@see \App\Core\Contract\DeckChainsInterface}, ancre
 * `#core-ne-lit-pas`) : `name`, `scale` et `reason` sont des identifiants du plugin, opaques ici
 * comme `session_decisions.kind`. Aucune constante d'échelle n'est écrite au Core et aucun `match`
 * ne s'y fait hors du plugin — un enum de ce côté devrait énumérer le vocabulaire de tous les jeux.
 * Seul {@see TermStatus} est interprété, et seulement pour refuser ce qui contredit un statut.
 *
 * **Trois façons de naître, et rien d'autre** : le constructeur est privé, et chaque constructeur
 * nommé refuse ce qui le contredit — un terme mesuré sans valeur ou sans échelle n'est pas mesuré,
 * un terme indisponible ou refusé sans raison ne dit pas pourquoi.
 */
final readonly class Term
{
    private function __construct(
        public string $name,
        public int|float|string|bool|null $value,
        public ?string $scale,
        public TermStatus $status,
        public ?string $reason,
    ) {
    }

    public static function measured(string $name, int|float|string|bool|null $value, string $scale): self
    {
        if (null === $value) {
            throw new \InvalidArgumentException(sprintf('A measured term needs a value: "%s".', $name));
        }
        if ('' === trim($scale)) {
            throw new \InvalidArgumentException(sprintf('A measured term needs its native scale: "%s".', $name));
        }

        return new self(self::named($name), $value, $scale, TermStatus::Measured, null);
    }

    public static function unavailable(string $name, string $reason): self
    {
        return new self(self::named($name), null, null, TermStatus::Unavailable, self::reasoned($name, $reason));
    }

    public static function refused(string $name, string $reason): self
    {
        return new self(self::named($name), null, null, TermStatus::Refused, self::reasoned($name, $reason));
    }

    /**
     * @return array{name: string, value: int|float|string|bool|null, scale: ?string, status: string, reason: ?string}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'value' => $this->value,
            'scale' => $this->scale,
            'status' => $this->status->value,
            'reason' => $this->reason,
        ];
    }

    private static function named(string $name): string
    {
        if ('' === trim($name)) {
            throw new \InvalidArgumentException('A term needs a name.');
        }

        return $name;
    }

    private static function reasoned(string $name, string $reason): string
    {
        if ('' === trim($reason)) {
            throw new \InvalidArgumentException(sprintf('A term without a value needs a reason: "%s".', $name));
        }

        return $reason;
    }
}
