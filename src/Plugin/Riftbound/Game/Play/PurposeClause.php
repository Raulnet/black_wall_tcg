<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **UNE clause d'une borne d'usage** — « *to play spells* », « *to use gear abilities* »,
 * « *during showdowns* » (377.2.b, 308).
 *
 * Elle est le miroir exact d'une entrée de `useRestriction.purposes[]` au CardAst (schéma 2.161) :
 * une action et des types, **ou** une fenêtre, jamais les deux — aucune carte du corpus n'écrit
 * « *only to play spells during showdowns* », et le constructeur refuse la combinaison plutôt que
 * d'inventer la conjonction que personne n'a lue.
 */
final readonly class PurposeClause implements \JsonSerializable
{
    /**
     * @param list<string> $cardTypeIds les types que la carte nomme, vides sous une fenêtre
     */
    public function __construct(
        public ?PayableAction $action = null,
        public array $cardTypeIds = [],
        public ?PurposeWindow $window = null,
    ) {
        if (($action === null) === ($window === null)) {
            throw new \InvalidArgumentException('Rule 377.2.b: a clause bounds an action or a moment, never both and never neither.');
        }

        if ($action !== null && $cardTypeIds === []) {
            // 355.9.a — une contrainte sans type n'existe pas : « *only to play* » sans dire quoi
            // n'est pas une phrase du corpus, et l'admettre laisserait tout passer.
            throw new \InvalidArgumentException('Rule 377.2.b: an action clause names the card types it allows.');
        }

        if ($window !== null && $cardTypeIds !== []) {
            throw new \InvalidArgumentException('Rule 308: a window clause bounds a moment, not an object.');
        }
    }

    public function admits(Payable $for): bool
    {
        if ($this->window !== null) {
            // 308 — ce que la fenêtre demande est l'état de la PARTIE, jamais ce qu'on paie.
            return $for->inWindow($this->window);
        }

        return $this->action === $for->action
            && array_intersect($this->cardTypeIds, $for->cardTypeIds) !== [];
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->window !== null
            ? ['window' => $this->window->value]
            : ['action' => $this->action?->value, 'cardTypeIds' => $this->cardTypeIds];
    }

    /** @param mixed $data */
    public static function fromArray(mixed $data): self
    {
        if (!is_array($data)) {
            throw new \InvalidArgumentException('Rule 377.2.b: a stored clause is an object.');
        }

        if (isset($data['window'])) {
            // LÈVE sur un identifiant inconnu — {@see PurposeWindow}.
            return new self(window: PurposeWindow::from((string) $data['window']));
        }

        $types = is_array($data['cardTypeIds'] ?? null) ? array_values(array_map(strval(...), $data['cardTypeIds'])) : [];

        return new self(PayableAction::from((string) ($data['action'] ?? '')), $types);
    }

    /**
     * La clause qu'une entrée de `useRestriction.purposes[]` décrit, telle que le compilateur la
     * lit — `null` quand la forme n'est pas celle du vocabulaire fermé.
     *
     * **`null` est un refus et pas un défaut** : l'appelant en fait un refus nommé, donc une borne
     * que ce moteur ne sait pas dire laisse sa carte dehors plutôt que de lui laisser dépenser
     * librement ce que la carte réserve.
     *
     * @param array<string, mixed> $purpose
     */
    public static function fromArtifact(array $purpose): ?self
    {
        $window = $purpose['window'] ?? null;

        if ($window !== null) {
            $read = is_string($window) ? PurposeWindow::tryFrom($window) : null;

            return $read === null ? null : new self(window: $read);
        }

        $action = is_string($purpose['action'] ?? null) ? PayableAction::tryFrom($purpose['action']) : null;
        $types = is_array($purpose['cardTypeIds'] ?? null) ? array_values(array_map(strval(...), $purpose['cardTypeIds'])) : [];

        return $action === null || $types === [] ? null : new self($action, $types);
    }
}
