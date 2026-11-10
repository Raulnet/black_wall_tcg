<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Random\RandomOperation;
use LogicException;

/**
 * `position` de `Scenario.schema.json` : la position figée d'où le scénario part, **l'une de trois formes
 * exactement** (le `oneOf` du schéma). {@see self::fromStart()} rejoue une partie depuis deux decks en base et
 * les tirages déclarés de la source de pioche (task 1.8) ; {@see self::fromSnapshot()} reprend un snapshot
 * persisté ; {@see self::fromState()} (`formatVersion` 2, task E3/1.18) porte l'état gelé lui-même. `$kind`
 * dit laquelle, et un accesseur de l'autre forme est une erreur de programmation
 * ({@see LogicException}), jamais un `null` à deviner.
 *
 * <a id="operations"></a>
 * ## Les clefs de `orders` et `picks` sont des noms d'opération qualifiés
 *
 * Elles se forment par {@see RandomOperation::qualified()}, et cet objet les reconnaît par le même enum plutôt
 * que par le motif du schéma recopié : `orders` accepte les deux mélanges de la règle 114 qualifiés d'un siège
 * et un recyclage (417.5) qualifié d'une raison puis d'un siège ; `picks` accepte le champ de bataille d'un
 * siège (487.5) et l'ordre du tour (115), seul sans qualifiant.
 *
 * <a id="etat-gele"></a>
 * ## Un état gelé se relit sous le contrat qui l'a écrit, ou pas du tout
 *
 * `from_state` porte le payload de `Boardgame::toArray()` tel quel, opaque ici sauf sa `schemaVersion` : un état
 * gelé sous une autre version que {@see Boardgame::SCHEMA_VERSION} est REFUSÉ (`state_schema_version`) plutôt que
 * relu au mieux — une position classée par un humain ne change pas de sens en silence avec le contrat d'état
 * (ADR 0172). Elle se re-gèle (task 4.2). La `source` est une provenance ({@see FrozenStateSource}), jamais relue.
 */
final readonly class ScenarioPosition
{
    private const ORDERS = 'position.from_start.orders';
    private const PICKS = 'position.from_start.picks';
    private const SEATS = ['0', '1'];

    /**
     * @param list<string>                $decks
     * @param array<string, list<string>> $orders
     * @param array<string, int>          $picks
     * @param array<string, mixed>|null   $state
     */
    private function __construct(
        public ScenarioPositionKind $kind,
        private array $decks = [],
        private array $orders = [],
        private array $picks = [],
        private ?int $session = null,
        private ?int $rank = null,
        private ?array $state = null,
        private ?int $seat = null,
        private ?FrozenStateSource $frozenFrom = null,
    ) {
    }

    /**
     * @param list<string>                $decks  le deck du siège 0 puis celui du siège 1, par leur nom en base
     * @param array<string, list<string>> $orders nom d'opération qualifié => codes de carte, dans l'ordre produit
     * @param array<string, int>          $picks  nom d'opération qualifié => index tiré
     */
    public static function fromStart(array $decks, array $orders, array $picks): self
    {
        ScenarioGuard::list($decks, 'position.from_start.decks');
        if (count($decks) !== 2) {
            throw InvalidScenario::deckCount(count($decks));
        }
        foreach ($decks as $seat => $deck) {
            ScenarioGuard::text($deck, sprintf('position.from_start.decks[%d]', $seat));
        }
        foreach ($orders as $key => $codes) {
            self::checkOrder((string) $key, $codes);
        }
        foreach ($picks as $key => $index) {
            if (!self::isPick((string) $key)) {
                throw InvalidScenario::unknownOperation(self::PICKS . '.' . $key, (string) $key);
            }
            if ($index < 0) {
                throw InvalidScenario::outOfRange(self::PICKS . '.' . $key, $index, 0);
            }
        }

        return new self(ScenarioPositionKind::FromStart, $decks, $orders, $picks);
    }

    /**
     * @param int $session l'identifiant de la `GameSession`, 1 au moins
     * @param int $rank    le rang du snapshot (`game_snapshots.sequence`), 0 étant la mise en place
     */
    public static function fromSnapshot(int $session, int $rank): self
    {
        if ($session < 1) {
            throw InvalidScenario::outOfRange('position.from_snapshot.session', $session, 1);
        }
        if ($rank < 0) {
            throw InvalidScenario::outOfRange('position.from_snapshot.rank', $rank, 0);
        }

        return new self(ScenarioPositionKind::FromSnapshot, session: $session, rank: $rank);
    }

    /**
     * `#etat-gele` — l'état gelé d'un `from_state`.
     *
     * @param array<string, mixed> $state le payload de `Boardgame::toArray()`, sa `schemaVersion` comprise
     * @param int                  $seat  le siège dont la position a été gelée, 0 ou 1
     */
    public static function fromState(array $state, int $seat, FrozenStateSource $source): self
    {
        $version = $state['schemaVersion'] ?? null;
        if ($version !== Boardgame::SCHEMA_VERSION) {
            throw InvalidScenario::stateSchemaVersion(
                \is_scalar($version) ? (string) $version : 'absent',
                Boardgame::SCHEMA_VERSION,
            );
        }
        if ($seat < 0 || $seat > 1) {
            throw InvalidScenario::seatIndex($seat, 'position.from_state.seat');
        }

        return new self(ScenarioPositionKind::FromState, state: $state, seat: $seat, frozenFrom: $source);
    }

    /** @return array<string, mixed> */
    public function state(): array
    {
        $this->expect(ScenarioPositionKind::FromState);

        return $this->state ?? throw new LogicException('A frozen position always carries its state.');
    }

    public function seat(): int
    {
        $this->expect(ScenarioPositionKind::FromState);

        return $this->seat ?? throw new LogicException('A frozen position always carries its seat.');
    }

    public function frozenFrom(): FrozenStateSource
    {
        $this->expect(ScenarioPositionKind::FromState);

        return $this->frozenFrom ?? throw new LogicException('A frozen position always carries its source.');
    }

    /** @return list<string> */
    public function decks(): array
    {
        $this->expect(ScenarioPositionKind::FromStart);

        return $this->decks;
    }

    /** @return array<string, list<string>> */
    public function orders(): array
    {
        $this->expect(ScenarioPositionKind::FromStart);

        return $this->orders;
    }

    /** @return array<string, int> */
    public function picks(): array
    {
        $this->expect(ScenarioPositionKind::FromStart);

        return $this->picks;
    }

    public function session(): int
    {
        $this->expect(ScenarioPositionKind::FromSnapshot);

        return $this->session ?? throw new LogicException('A snapshot position always carries its session.');
    }

    public function rank(): int
    {
        $this->expect(ScenarioPositionKind::FromSnapshot);

        return $this->rank ?? throw new LogicException('A snapshot position always carries its rank.');
    }

    private function expect(ScenarioPositionKind $kind): void
    {
        if ($this->kind !== $kind) {
            throw new LogicException(sprintf(
                'This position is "%s", the field asked belongs to "%s".',
                $this->kind->value,
                $kind->value,
            ));
        }
    }

    /**
     * @param array<mixed> $codes
     */
    private static function checkOrder(string $key, array $codes): void
    {
        $path = self::ORDERS . '.' . $key;
        if (!self::isOrder($key)) {
            throw InvalidScenario::unknownOperation($path, $key);
        }
        ScenarioGuard::list($codes, $path);
        if ($codes === []) {
            throw InvalidScenario::empty($path);
        }
        foreach ($codes as $rank => $code) {
            $at = sprintf('%s[%d]', $path, $rank);
            ScenarioGuard::matches(is_string($code) ? $code : '', ScenarioGuard::CARD_CODE_PATTERN, $at);
        }
    }

    /** `#operations` — `shuffle:{main_deck|rune_deck}:{siège}` ou `recycle:{raison}:{siège}`. */
    private static function isOrder(string $key): bool
    {
        foreach (self::SEATS as $seat) {
            $main = RandomOperation::ShuffleMain->qualified($seat);
            if ($key === $main || $key === RandomOperation::ShuffleRune->qualified($seat)) {
                return true;
            }
        }
        $parts = explode(':', $key);

        return count($parts) === 3
            && $parts[0] === RandomOperation::Recycle->value
            && preg_match('/^[a-z_]+$/', $parts[1]) === 1
            && in_array($parts[2], self::SEATS, true);
    }

    /** `#operations` — `battlefield_selection:{siège}` ou `turn_order`. */
    private static function isPick(string $key): bool
    {
        if ($key === RandomOperation::TurnOrder->value) {
            return true;
        }
        foreach (self::SEATS as $seat) {
            if ($key === RandomOperation::Battlefield->qualified($seat)) {
                return true;
            }
        }

        return false;
    }
}
