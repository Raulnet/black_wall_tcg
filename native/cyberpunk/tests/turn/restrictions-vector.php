<?php

/*
 * Le vecteur PHP des restrictions (cyberpunk E11/3.27) : le pas `ready` de la Start Phase (8.6.3) rendu par le
 * moteur PHP tel qu'il est (`Engine\Referee`, composé comme le harnais de parité) sur des états écrits à la main,
 * sous une interdiction de redresser portée par un effet à durée. Relu par `native/cyberpunk/tests/restrictions_vector.rs`.
 * Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/restrictions-vector.php \
 *       > native/cyberpunk/tests/turn/restrictions-vector.json
 *
 * Les branches servies que le harnais de parité n'atteint pas y sont épinglées à l'octet : la classe lue des
 * caractéristiques (`ofClass()` — `ready-class-kept`, `ready-class-legends-only`, `ready-class-friendly`), la forme
 * qui nomme ses cartes (`ready-named-kept`), la durée `next_turn` pas encore en vigueur puis en vigueur
 * (`ready-next-turn-unstarted`, `ready-next-turn-started` — `started()`), une place qui ne résout pas dans le
 * CardAst de la source, que le PHP rend `null` et ne lit pas (`ready-nested-null`), et la durée `during_your_turn`,
 * en vigueur aussitôt et jamais finie (`ready-during-your-turn`). Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;

$cards = AbilityCharacteristics::inPlugin(__DIR__ . '/../../../../src/Plugin/CyberpunkTCG', SetupCampaign::CORPUS);
$base = json_decode((string) file_get_contents(__DIR__ . '/../states/setup-first-turn.json'), true, 512, JSON_THROW_ON_ERROR);
$base['seed'] = 7;
$base['turn'] = 3;
$base['phaseStep'] = 'start_of_turn_effects';

/** Une interdiction de redresser de Pacifica Netrunner (« a rival Unit can't ready until your next turn »). */
$restriction = static fn (int $controller, array $cards, string $at, string $duration, int $born): array => [[
    'source' => ['id' => 's1-m01', 'card' => 'pacifica-netrunner', 'owner' => $controller, 'seat' => $controller,
        'zone' => 'field', 'faceUp' => true, 'power' => 3],
    'controller' => $controller, 'line' => 0, 'at' => $at, 'cards' => $cards, 'amount' => null,
    'duration' => $duration, 'while' => null, 'turn' => $born,
]];

/** Une Unit dépensée au terrain du siège 0, prise de sa main. */
$withUnit = static function (array $state): array {
    $unit = $state['seats'][0]['zones']['hand'][0];
    $unit['state'] = 'spent';
    $state['seats'][0]['zones']['field'] = [$unit];
    $state['seats'][0]['zones']['hand'] = array_slice($state['seats'][0]['zones']['hand'], 1);

    return $state;
};

/** L'état sous une interdiction : sa `effects.lasting` réécrite. */
$under = static function (array $state, array $lasting): array {
    $state['effects']['lasting'] = $lasting;

    return $state;
};

$out = [];
$advance = static function (string $name, array $payload) use (&$out, $cards): void {
    $state = GameState::fromArray($payload);
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $step = $referee->advance($state) ?? throw new LogicException("$name : aucun pas pris");
    $out[$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'advance' => ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
};

$unitId = $base['seats'][0]['zones']['hand'][0]['id'];

// La classe « a rival Unit » lue des caractéristiques couvre l'Unit dépensée du terrain : elle reste dépensée et
// `revealed.kept` la nomme, pendant que les Legends se redressent.
$advance('ready-class-kept', $withUnit($under($base, $restriction(1, [], 'effects.0', 'until_your_next_turn', 2))));

// Sans Unit au terrain, la classe ne couvre aucune Legend du Legends area (une Legend n'y est pas une Unit, 4.2.1) :
// rien n'est gardé.
$advance('ready-class-legends-only', $under($base, $restriction(1, [], 'effects.0', 'until_your_next_turn', 2)));

// Controlled par le siège 0, la classe « rival » ne couvre pas son propre terrain : l'Unit est redressée.
$advance('ready-class-friendly', $withUnit($under($base, $restriction(0, [], 'effects.0', 'until_your_next_turn', 2))));

// La forme qui NOMME ses cartes interdit l'Unit nommée.
$advance('ready-named-kept', $withUnit($under($base, $restriction(1, [$unitId], 'effects.0', 'until_your_next_turn', 2))));

// `next_turn` né ce tour-ci : pas encore en vigueur (`started()`), l'Unit est redressée.
$advance('ready-next-turn-unstarted', $withUnit($under($base, $restriction(1, [], 'effects.0', 'next_turn', 3))));

// `next_turn` né au tour précédent : en vigueur, l'Unit reste dépensée.
$advance('ready-next-turn-started', $withUnit($under($base, $restriction(1, [], 'effects.0', 'next_turn', 2))));

// Une place qui ne résout pas dans le CardAst de la source : le PHP rend `null` (`Paths::node()`) et ne lit rien —
// le pas est servi, rien n'est gardé.
$advance('ready-nested-null', $under($base, $restriction(1, ['s0-l1'], 'effects.0.options.0.effects.0', 'until_your_next_turn', 2)));

// `during_your_turn` : en vigueur aussitôt (`started()` ne diffère que `next_turn`) et jamais finie
// (`Lasting::ENDED` ne la déclare pas) — l'Unit reste dépensée.
$advance('ready-during-your-turn', $withUnit($under($base, $restriction(1, [], 'effects.0', 'during_your_turn', 2))));

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
