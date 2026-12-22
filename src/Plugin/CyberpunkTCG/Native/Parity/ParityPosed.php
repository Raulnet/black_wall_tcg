<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Parity;

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The posed games of the harness — cyberpunk E11/4.1: a state written by hand on a REAL card of the corpus that no
 * list of `Resources/Decks/` carries, replayed like a declared game until its first ask. Four verbs of the register
 * had no occurrence because their only cards are in no list (`choose` — misty-olszewski L1, `equip` —
 * viktor-vektor-you-might-feel-a-little-pinch L0, `gain_power` — el-sombrero L0 and sasha-yakovleva L1, `move` —
 * panam-palmer-nomad-cavalry L0); no list is added (the 81 measured games would move), so the harness meets them
 * here, posed from a state, which `ParityGame` accepts as an origin.
 *
 * Each state is the one its vector already proves (`choice-verbs-vector`, `verbs-vector`, `zone-verbs-vector`): an
 * effect RESOLVING at the instruction of the verb, its roles bound by hand, under the seed 7 — the chance of a posed
 * state is its SEED, never a declaration. The replay judges every step the PHP takes from there — the
 * `resolve_instruction` of the verb counts its line — then the offer of the first ask, where the game stops (its
 * answerer has no answer): a posed game proves the chain, not a policy. Since review 4.1 (P3), that offer IS
 * compared — the harness judges `legal-actions` before the answerer is asked.
 *
 * They are yielded as `declared` games ({@see ParityGames::declarations()}) because the register counts only the
 * measured, fixture and declared kinds — a posed game is neither measured nor a fixture — even though they carry
 * a SEED (7): their kind says how the game is replayed (an answerer that answers from a declaration, here one
 * that answers nothing), not where its chance comes from. They touch nothing of `Game/`.
 */
final class ParityPosed
{
    /** @return array<string, ParityGame> the posed games, by name */
    public static function games(AbilityCharacteristics $cards, string $projectDir): array
    {
        $base = json_decode(
            (string) file_get_contents($projectDir . '/native/cyberpunk/tests/states/setup-first-turn.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        // Une Main Phase au tour 3, sans demande ni attaque, sous la graine 7 — le patron des vecteurs.
        $main = $base;
        $main['seed'] = 7;
        $main['randomDraws'] = 0;
        $main['turn'] = 3;
        $main['phase'] = 'main';
        $main['phaseStep'] = null;
        $main['request'] = null;
        $main['attack'] = null;

        $instance = static fn (string $id, string $slug, int $owner, ?string $state = 'ready', bool $faceUp = true, ?string $equippedTo = null): array => [
            'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => false, 'equippedTo' => $equippedTo,
        ];
        $hidden = static fn (string $id, string $slug, int $owner): array => [
            'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => false, 'state' => null, 'lag' => false, 'equippedTo' => null,
        ];
        $source = static fn (string $id, string $slug, int $seat = 0, ?string $zone = 'field', ?int $power = null): array => [
            'id' => $id, 'card' => $slug, 'owner' => $seat, 'seat' => $seat, 'zone' => $zone, 'faceUp' => true, 'power' => $power,
        ];
        $effect = static fn (int $id, array $source, int $line = 0, ?int $trigger = null, array $bound = []): array => [
            'id' => $id, 'controller' => 0, 'source' => $source, 'line' => $line,
            'trigger' => $trigger, 'node' => null, 'bound' => $bound,
        ];
        $with = static fn (array $state, array $patch): array => array_merge($state, ['effects' => array_merge($state['effects'], $patch)]);
        $resolving = static fn (array $state, array $effect, string $next, array $done = [], int $sequence = 1): array => $with($state, [
            'sequence' => $sequence,
            'resolving' => ['effect' => $effect, 'next' => $next, 'done' => $done],
            'resolver' => $effect['controller'],
        ]);
        $binding = static fn (string $at, array $cards = [], array $dice = [], ?int $amount = null, ?int $option = null): array => [
            'at' => $at, 'cards' => $cards, 'dice' => $dice, 'seats' => [], 'amount' => $amount, 'option' => $option,
        ];
        $blank = static function (array $state): array {
            foreach ([0, 1] as $seat) {
                foreach (['field', 'legends', 'eddies', 'gig', 'trash'] as $zone) {
                    $state['seats'][$seat]['zones'][$zone] = [];
                }
                $state['seats'][$seat]['soldThisTurn'] = null;
                $state['seats'][$seat]['calledThisTurn'] = null;
            }

            return $state;
        };

        // `choose` — « At the end of your turn, choose a card type » (misty-olszewski L1, effects.0), le type choisi
        // lié à `effects.0.target` (son `option`, le rang dans CardType::cases() — 1 est Unit).
        $misty = $source('s0-l1', 'misty-olszewski-mender-of-broken-spirits', 0, 'legends');
        $choose = $blank($main);
        $choose['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'misty-olszewski-mender-of-broken-spirits', 0)];
        $choose = $resolving($choose, $effect(1, $misty, 1), 'effects.0', [
            $binding('effects.0.target', [], [], null, 1),
        ]);

        // `equip` — « Equip it only to another friendly Unit » (viktor-vektor-you-might-feel-a-little-pinch L0,
        // effects.1), le Gear que le `play` lié a joué (les liaisons à `effects.0`) déjà équipé.
        $viktor = $source('s0-m90', 'viktor-vektor-you-might-feel-a-little-pinch');
        $equip = $blank($main);
        $equip['seats'][0]['zones']['field'] = [
            $instance('s0-u1', 'corpo-security', 0),
            $instance('s0-g1', 'kiroshi-optics', 0, 'ready', true, 's0-u1'),
            $instance('s0-m90', 'viktor-vektor-you-might-feel-a-little-pinch', 0),
        ];
        $equip = $resolving($equip, $effect(1, $viktor), 'effects.1', [
            $binding('effects.0', ['s0-g1']),
            $binding('effects.0.target', ['s0-g1']),
            $binding('effects.0.holder', ['s0-u1']),
        ]);

        // `gain_power` d'un montant `value` — « this Unit gains power equal to a friendly max Gig this turn »
        // (el-sombrero L0, effects.1), le « If you do » du pay lié déjà fait, le Gig mesuré lié.
        $sombrero = $source('s0-m90', 'el-sombrero-n-la-venganza-lenta');
        $measured = $blank($main);
        $measured['seats'][0]['zones']['gig'] = [['owner' => 0, 'shape' => 'd6', 'value' => 5]];
        $measured['seats'][0]['zones']['field'] = [$instance('s0-m90', 'el-sombrero-n-la-venganza-lenta', 0)];
        $measured = $resolving($measured, $effect(1, $sombrero), 'effects.1', [
            $binding('effects.0', [], [], 2),
            $binding('effects.1.measured', [], [['owner' => 0, 'shape' => 'd6']]),
        ]);

        // `gain_power` d'un montant `cost` — « This Unit gains power equal to that card's cost this turn »
        // (sasha-yakovleva L1, effects.2), la carte nommée lue dans sa zone (la main).
        $sasha = $source('s0-l1', 'sasha-yakovleva-won-t-let-you-down', 0, 'legends');
        $costed = $blank($main);
        $costed['seats'][0]['zones']['legends'] = [$instance('s0-l1', 'sasha-yakovleva-won-t-let-you-down', 0)];
        $costed['seats'][0]['zones']['hand'][] = $hidden('s0-c1', 'corpo-security', 0);
        $costed = $resolving($costed, $effect(1, $sasha, 1), 'effects.2', [
            $binding('effects.0.target', ['s0-c1']),
        ]);

        // `move` — « Move a Gear from this Legend to an unequipped friendly Unit » (panam-palmer-nomad-cavalry L0,
        // effects.0), le Gear équipé à la Legend source choisi à `effects.0.target`, l'Unit à `effects.0.object`.
        $panam = $source('s0-l1', 'panam-palmer-nomad-cavalry', 0, 'legends');
        $move = $blank($main);
        $move['seats'][0]['zones']['legends'] = [
            $instance('s0-l1', 'panam-palmer-nomad-cavalry', 0),
            $instance('s0-g1', 'kiroshi-optics', 0, 'ready', true, 's0-l1'),
        ];
        $move['seats'][0]['zones']['field'] = [$instance('s0-u1', 'corpo-security', 0)];
        $move = $resolving($move, $effect(1, $panam, 0), 'effects.0', [
            $binding('effects.0.target', ['s0-g1']),
            $binding('effects.0.object', ['s0-u1']),
        ]);

        $games = [];
        foreach ([
            'posed-choose-misty' => $choose,
            'posed-equip-viktor' => $equip,
            'posed-gain-power-measured' => $measured,
            'posed-gain-power-cost' => $costed,
            'posed-move-panam' => $move,
        ] as $name => $payload) {
            $origin = GameState::fromArray($payload);
            $games[$name] = new ParityGame(
                $name,
                'declared',
                $origin,
                Referee::for($origin, null, $cards, $cards->abilities()),
                null,
                // Aucune réponse : la partie posée s'arrête à sa première demande, ses pas jugés avant.
                static fn (): ?string => null,
            );
        }

        return $games;
    }
}
