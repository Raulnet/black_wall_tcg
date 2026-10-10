<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;

/**
 * **Ce qui vit sur un JOUEUR et sur le TOUR, et que l'état servait sans le nommer** (task-177,
 * ⚖️ n°6, n°7, n°8, n°10, n°11).
 *
 * Cinq projections, et une seule demande un schéma (`shown`, 1.71, ADR 0104) — les autres se
 * dérivent de ce que le payload porte déjà :
 *
 * | Clef | Règle | Source |
 * |---|---|---|
 * | `turn.additional`, `turn.queue` | 735-738 | `Boardgame::isAdditionalTurn()` (1.71) et `turnQueue()` |
 * | `seats[i].conditions` | 473.1, 356.1.b.2, 820.1.c, 422.2.a, 438 | les passives du Board, les effets retardés du siège |
 * | `seats[i].banishment`, `banishmentCount` | 108.6.e | la zone du joueur |
 * | `shown` | 425.1, 428, 108.6.c | `Boardgame::shownByTheStep()` |
 *
 * **Tout est public** (108.6.e, 425.1 « *to all players* », 740.1.a) : les deux sièges reçoivent la
 * même chose, et un spectateur aussi.
 */
final readonly class RiftboundSeatStateView
{
    /**
     * <a id="les-fenetres"></a>
     * Les charges utiles d'effet retardé qui ouvrent une FENÊTRE du tour à un joueur, avec la règle
     * que chacune applique. Un identifiant, jamais une phrase : l'écran imprime.
     */
    private const WINDOWS = [
        'waives_energy_cost' => '356.1.b.2',
        'grants_repeat' => '820.1.c',
        'hides_ignoring_costs' => '422.2.a',
        'prevents_spell_and_ability_damage' => '438',
    ];

    public function __construct(
        private PermissionRestrictions $restrictions,
        private DelayedAbilityReader $delayed,
        private RiftboundHandView $cards,
    ) {
    }

    /**
     * <a id="le-tour"></a>
     * 738 — le « * » du tour courant, et la file des tours à venir avec le leur : tout élément de la
     * file sauf le dernier est inséré (`Boardgame` `#le-tour-insere`). `queue` vaut `[]` quand la
     * file est la boucle de la 736 — l'écran dit alors seulement qui joue.
     *
     * @return array{additional: bool, queue: list<array{seat: int, additional: bool}>}
     */
    public function turn(Boardgame $board): array
    {
        $queue = $board->turnQueue();
        $last = count($queue) - 1;

        return [
            'additional' => $board->isAdditionalTurn(),
            'queue' => array_map(
                static fn (int $seat, int $position): array => ['seat' => $seat, 'additional' => $position < $last],
                $queue,
                array_keys($queue),
            ),
        ];
    }

    /**
     * <a id="les-conditions"></a>
     * **Ce qui pèse sur ce joueur tant que ça dure** — un Score interdit (473.1, `Tianna Crownguard`)
     * et les fenêtres du tour qu'un effet retardé lui a ouvertes (`#les-fenetres`). Chaque entrée
     * porte l'identifiant, la règle et la SOURCE ; `[]` quand rien ne pèse.
     *
     * @return list<array{id: string, rule: string, source: array{instanceId: string|null, cardId: string, name: string}}>
     */
    public function conditions(Boardgame $board, int $seatIndex): array
    {
        $conditions = [];

        $forbidding = $this->restrictions->forbiddingSource($board, $seatIndex, PassivePermission::ScorePoints);
        if ($forbidding !== null) {
            $conditions[] = [
                'id' => PassivePermission::ScorePoints->value,
                'rule' => PassivePermission::ScorePoints->rule(),
                'source' => $this->source($forbidding),
            ];
        }

        $windows = [];
        foreach ($board->delayedAbilities() as $entry) {
            if ($entry->controllerIndex !== $seatIndex) {
                continue;
            }

            $instruction = $this->delayed->read($entry);
            $id = $instruction === null ? null : $this->windowOf($instruction);
            if ($id !== null) {
                $windows[] = [$id, $entry->address->cardId];
            }
        }

        $names = $this->cards->namesOf(array_values(array_unique(array_column($windows, 1))));
        foreach ($windows as [$id, $cardId]) {
            $conditions[] = [
                'id' => $id,
                'rule' => self::WINDOWS[$id],
                'source' => ['instanceId' => null, 'cardId' => $cardId, 'name' => $names[$cardId] ?? $cardId],
            ];
        }

        return $conditions;
    }

    /**
     * 108.6.e — le Bannissement, décrit comme le Trash (`seats[i].trash`) : une zone PUBLIQUE, donc
     * servie aux deux sièges.
     *
     * @return array{banishment: list<array<string, mixed>>, banishmentCount: int}
     */
    public function banishment(Boardgame $board, int $seatIndex): array
    {
        $cards = $board->player($seatIndex)->banishment->cards();

        return ['banishment' => $this->cards->describe($cards), 'banishmentCount' => count($cards)];
    }

    /**
     * <a id="ce-que-le-pas-a-montre"></a>
     * 425.1 / 428 — ce que le pas qui a écrit ce payload a montré (`Boardgame`
     * `#ce-que-le-pas-a-montre`), chaque carte DÉCRITE. `[]` quand il n'a rien montré.
     *
     * @return list<array{kind: string, seat: int, rule: string, cards: list<array<string, mixed>>}>
     */
    public function shown(Boardgame $board): array
    {
        $shown = [];
        foreach ($board->shownByTheStep() as $entry) {
            $names = $this->cards->namesOf(array_column($entry['cards'], 'cardId'));
            $shown[] = [
                'kind' => $entry['kind'],
                'seat' => $entry['seat'],
                'rule' => $entry['kind'] === 'reveal' ? '425.1' : '428',
                'cards' => array_map(static fn (array $card): array => [
                    'instanceId' => $card['instanceId'],
                    'cardId' => $card['cardId'],
                    'name' => $names[$card['cardId']] ?? $card['cardId'],
                ], $entry['cards']),
            ];
        }

        return $shown;
    }

    private function windowOf(DelayedInstruction $instruction): ?string
    {
        return match (true) {
            $instruction->waivesEnergyCost => 'waives_energy_cost',
            $instruction->grantsRepeatAtItsCost => 'grants_repeat',
            $instruction->grantsAccelerate => 'grants_accelerate',
            $instruction->hidesIgnoringCosts => 'hides_ignoring_costs',
            $instruction->looksAtFacedownCards => 'looks_at_facedown_cards',
            $instruction->preventsSpellAndAbilityDamage => 'prevents_spell_and_ability_damage',
            default => null,
        };
    }

    /** @return array{instanceId: string|null, cardId: string, name: string} */
    private function source(CardInstance $card): array
    {
        return [
            'instanceId' => $card->instanceId,
            'cardId' => $card->cardId,
            'name' => $this->cards->namesOf([$card->cardId])[$card->cardId] ?? $card->cardId,
        ];
    }
}
