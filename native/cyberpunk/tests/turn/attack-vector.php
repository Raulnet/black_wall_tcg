<?php

/*
 * Le vecteur PHP de `attack` (cyberpunk E11/3.12) : les verdicts de réponses refusées et le résultat de réponses
 * acceptées à la demande `main_phase`, puis le pas que l'arbitre prend ensuite (`open_react_step`), rendus par le
 * moteur PHP tel qu'il est (`Engine\Referee`, composé comme le harnais de parité compose une partie mesurée) sur des
 * états écrits à la main ; relu par `native/cyberpunk/tests/attack.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/attack-vector.php \
 *       > native/cyberpunk/tests/turn/attack-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`), passé au tour 3 du siège 0, la Main Phase
 * ouverte, les deux mains vidées (aucune carte qui entendrait l'attaque). `main` : au terrain du siège 0, Animals
 * Wrecker `s0-m90` prête (qui porte Mantis Blades `s0-m93`), Emergency Atlus `s0-m91` prête avec Lag, Psycho Squad
 * `s0-m92` dépensée, Riding Nomad `s0-m94` ({Adrenaline}) prête avec Lag ; au terrain du siège 1, Rockn Rockerboy
 * `s1-m90` dépensée (qui porte Guts `s1-m92`), Psycho Squad `s1-m91` prête ; un Gig au Gig area du siège 1. `nogig` est
 * le même sans ce Gig. `obliged` et `obliged-spent` ajoutent un effet de Mox Inciters (« A rival Unit must attack next
 * turn if it can ») qui nomme `s0-m90`, puis `s0-m92` ; `obliged-class` le même sans carte nommée (une classe, lue
 * des caractéristiques — fiche 3.27), controlled par le Rival ; `obliged-class-friendly` controlled par le siège 0,
 * dont la classe « rival » n'oblige pas son propre terrain ; `reverie` un effet de Chrome Reverie (« A rival Unit
 * can't attack until your next turn ») qui nomme `s0-m90` ; `reverie-class` le même sans carte nommée (une classe,
 * lue des caractéristiques — fiche 3.27), controlled par le Rival ; `reverie-class-friendly` controlled par le
 * siège 0, dont la classe « rival » ne couvre pas son propre terrain ; `nocturne-class` (review 3.27, C2) :
 * nocturne-op55-n1 sans allégeance ni carte nommée, controlled par le siège 0 — le bras sans allégeance de
 * `ofClass()` couvre l'attaquant du propre siège du contrôleur ; `reverie-two` (review 3.27, C6) : deux
 * interdictions en vigueur couvrant le même attaquant, la première de `effects.lasting` l'emporte ; `maxtac`
 * MaxTac Suppression Team au terrain du siège 1 (« Rival Units can't attack the turn they're played ») ;
 * `next-time` un effet « next time this turn » qui nomme `s0-m90` ; `adrenaline` Adrenaline Converter
 * (« … this Unit has {Adrenaline} », lu par `Persistents::had()`, fiche 3.25) équipé à Emergency Atlus `s0-m91`,
 * qui a Lag — l'attaque est servie depuis la fiche 3.25, rendue par le PHP et comparée à l'octet. Aucun fichier
 * de `Game/` n'est modifié.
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
$base['phase'] = 'main';
$base['phaseStep'] = null;
$base['request'] = ['seat' => 0, 'kind' => 'main_phase'];
$card = static fn (int $owner, string $id, string $slug, ?string $state, bool $lag = false, ?string $to = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => true, 'state' => $state, 'lag' => $lag,
    'equippedTo' => $to,
];
$base['seats'][0]['zones']['hand'] = [];
$base['seats'][1]['zones']['hand'] = [];
$base['seats'][0]['zones']['field'] = [
    $card(0, 's0-m90', 'animals-wrecker', 'ready'),
    $card(0, 's0-m93', 'mantis-blades', null, false, 's0-m90'),
    $card(0, 's0-m91', 'emergency-atlus', 'ready', true),
    $card(0, 's0-m92', 'psycho-squad', 'spent'),
    $card(0, 's0-m94', 'riding-nomad', 'ready', true),
];
$base['seats'][1]['zones']['field'] = [
    $card(1, 's1-m90', 'rockn-rockerboy', 'spent'),
    $card(1, 's1-m92', 'guts-rebecca-s-carnage', null, false, 's1-m90'),
    $card(1, 's1-m91', 'psycho-squad', 'ready'),
];
$nogig = $base;
$main = $base;
$die = array_shift($main['seats'][1]['zones']['fixer']);
$main['seats'][1]['zones']['gig'] = [$die];
$mox = static fn (array $state, string $named): array => array_merge($state, ['effects' => array_merge(
    $state['effects'],
    ['lasting' => [...$state['effects']['lasting'], [
        'source' => ['id' => 's1-m04', 'card' => 'mox-inciters', 'owner' => 1, 'seat' => 1, 'zone' => 'field',
            'faceUp' => true, 'power' => 2],
        'controller' => 1, 'line' => 0, 'at' => 'effects.0', 'cards' => [$named], 'amount' => null,
        'duration' => 'next_turn', 'while' => null, 'turn' => 2,
    ]]],
)]);
// La même obligation sans carte nommée : une CLASSE (« rival Units »), lue des caractéristiques à chaque lecture
// (fiche 3.27) — `$moxClass` controlled par le Rival, qui oblige le terrain du siège 0 ; `$moxClassFriendly`
// controlled par le siège 0, dont la classe « rival » n'oblige pas son propre terrain.
$moxClass = static fn (array $state): array => array_merge($state, ['effects' => array_merge(
    $state['effects'],
    ['lasting' => [...$state['effects']['lasting'], [
        'source' => ['id' => 's1-m04', 'card' => 'mox-inciters', 'owner' => 1, 'seat' => 1, 'zone' => 'field',
            'faceUp' => true, 'power' => 2],
        'controller' => 1, 'line' => 0, 'at' => 'effects.0', 'cards' => [], 'amount' => null,
        'duration' => 'next_turn', 'while' => null, 'turn' => 2,
    ]]],
)]);
$moxClassFriendly = static fn (array $state): array => array_merge($state, ['effects' => array_merge(
    $state['effects'],
    ['lasting' => [...$state['effects']['lasting'], [
        'source' => ['id' => 's0-m04', 'card' => 'mox-inciters', 'owner' => 0, 'seat' => 0, 'zone' => 'field',
            'faceUp' => true, 'power' => 2],
        'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'cards' => [], 'amount' => null,
        'duration' => 'next_turn', 'while' => null, 'turn' => 2,
    ]]],
)]);
$nextTime = array_merge($main, ['effects' => array_merge($main['effects'], ['lasting' => [[
    'source' => ['id' => 's0-m95', 'card' => 'emergency-atlus', 'owner' => 0, 'seat' => 0, 'zone' => 'trash',
        'faceUp' => true, 'power' => 4],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'cards' => ['s0-m90'], 'amount' => null,
    'duration' => 'next_time_this_turn', 'while' => null, 'turn' => 3,
]]])]);

$reverie = array_merge($main, ['effects' => array_merge($main['effects'], ['lasting' => [[
    'source' => ['id' => 's1-m40', 'card' => 'chrome-reverie', 'owner' => 1, 'seat' => 1, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => 1, 'line' => 0, 'at' => 'effects.0', 'cards' => ['s0-m90'], 'amount' => null,
    'duration' => 'until_your_next_turn', 'while' => null, 'turn' => 2,
]]])]);
// La même interdiction sans carte nommée : une CLASSE (« rival Units »), lue des caractéristiques à chaque
// lecture (fiche 3.27) — `$reverieClass` controlled par le Rival, qui couvre le terrain du siège 0 ;
// `$reverieClassFriendly` controlled par le siège 0, dont la classe « rival » ne couvre pas son propre terrain.
$reverieClass = array_merge($main, ['effects' => array_merge($main['effects'], ['lasting' => [[
    'source' => ['id' => 's1-m40', 'card' => 'chrome-reverie', 'owner' => 1, 'seat' => 1, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => 1, 'line' => 0, 'at' => 'effects.0', 'cards' => [], 'amount' => null,
    'duration' => 'until_your_next_turn', 'while' => null, 'turn' => 2,
]]])]);
$reverieClassFriendly = $reverieClass;
$reverieClassFriendly['effects']['lasting'][0]['controller'] = 0;
$maxtac = $main;
$maxtac['seats'][1]['zones']['field'][] = $card(1, 's1-m93', 'maxtac-suppression-team', 'ready');
// Adrenaline Converter (« … this Unit has {Adrenaline} ») à la place de Mantis Blades, équipé à Emergency
// Atlus `s0-m91` qui a Lag : le mot-clef donné est lu par `Persistents::had()` (fiche 3.25) — l'attaque est
// servie depuis elle.
$adrenaline = $main;
$adrenaline['seats'][0]['zones']['field'][1]['card'] = 'adrenaline-converter';
$adrenaline['seats'][0]['zones']['field'][1]['equippedTo'] = 's0-m91';

// Review 3.27 (C2) : le bras SANS allégeance de `ofClass()` — nocturne-op55-n1 (« A Unit can't attack until
// your next turn », L0, `effects.0.options.1.effects.0`, une option résolue) controlled par le siège 0, sans
// carte nommée : le côté vaut vrai par défaut, sa classe couvre l'attaquant du PROPRE siège du contrôleur —
// refus 2.6. Review 3.27 (C6) : `reverie-two` — deux interdictions `attack`/`cannot` en vigueur couvrant le
// même attaquant : c'est la PREMIÈRE de `effects.lasting` qui l'emporte (2.6), le message épinglé nomme
// chrome-reverie, pas nocturne-op55-n1.
$nocturne = array_merge($main, ['effects' => array_merge($main['effects'], ['lasting' => [[
    'source' => ['id' => 's0-m96', 'card' => 'nocturne-op55-n1', 'owner' => 0, 'seat' => 0, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0.options.1.effects.0', 'cards' => [], 'amount' => null,
    'duration' => 'until_your_next_turn', 'while' => null, 'turn' => 2,
]]])]);
$reverieTwo = $reverie;
$reverieTwo['effects']['lasting'][] = [
    'source' => ['id' => 's1-m97', 'card' => 'nocturne-op55-n1', 'owner' => 1, 'seat' => 1, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => 1, 'line' => 0, 'at' => 'effects.0.options.1.effects.0', 'cards' => [], 'amount' => null,
    'duration' => 'until_your_next_turn', 'while' => null, 'turn' => 2,
];

$cases = [
    'main' => [$main, [
        [1, 'attack:s0-m90,s1-gig'],
        [0, 'attack:s0-m90'],
        [0, 'attack:s0-m90,s1-gig,s1-m90'],
        [0, 'attack:s0-m92,s1-gig'],
        [0, 'attack:s0-m93,s1-gig'],
        [0, 'attack:s1-m90,s1-gig'],
        [0, 'attack:s0-l1,s1-gig'],
        [0, 'attack:s9-x,s1-gig'],
        [0, 'attack:s0-m91,s1-gig'],
        [0, 'attack:s0-m91,s1-m91'],
        [0, 'attack:s0-m90,s0-gig'],
        [0, 'attack:s0-m90,s1-m91'],
        [0, 'attack:s0-m90,s1-m92'],
        [0, 'attack:s0-m90,s0-m92'],
        [0, 'attack:s0-m90,s1-l1'],
        [0, 'attack:s0-m90,s9-x'],
        [0, 'attack:s0-m90,s1-gig'],
        [0, 'attack:s0-m90,s1-m90'],
        [0, 'attack:s0-m94,s1-m90'],
        [0, 'attack:s0-m94,s1-gig'],
        [0, 'pass_turn'],
    ]],
    'nogig' => [$nogig, [
        [0, 'attack:s0-m90,s1-gig'],
        [0, 'attack:s0-m91,s1-gig'],
        [0, 'attack:s0-m90,s1-m90'],
    ]],
    'obliged' => [$mox($main, 's0-m90'), [
        [0, 'pass_turn'],
        [0, 'attack:s0-m90,s1-m90'],
    ]],
    'obliged-spent' => [$mox($main, 's0-m92'), [
        [0, 'pass_turn'],
    ]],
    'obliged-nogig' => [$mox($nogig, 's0-m91'), [
        [0, 'pass_turn'],
    ]],
    'obliged-class' => [$moxClass($main), [
        [0, 'pass_turn'],
        [0, 'attack:s0-m90,s1-m90'],
    ]],
    'obliged-class-friendly' => [$moxClassFriendly($main), [
        [0, 'pass_turn'],
    ]],
    'reverie' => [$reverie, [
        [0, 'attack:s0-m90,s1-gig'],
        [0, 'attack:s0-m94,s1-gig'],
    ]],
    'reverie-class' => [$reverieClass, [
        [0, 'attack:s0-m90,s1-gig'],
        [0, 'attack:s0-m91,s1-gig'],
    ]],
    'reverie-class-friendly' => [$reverieClassFriendly, [
        [0, 'attack:s0-m90,s1-gig'],
    ]],
    'nocturne-class' => [$nocturne, [
        [0, 'attack:s0-m90,s1-gig'],
        [0, 'attack:s0-m94,s1-gig'],
    ]],
    'reverie-two' => [$reverieTwo, [
        [0, 'attack:s0-m90,s1-gig'],
    ]],
    'reverie-obliged' => [$mox($reverie, 's0-m90'), [
        [0, 'pass_turn'],
    ]],
    'maxtac' => [$maxtac, [
        [0, 'attack:s0-m90,s1-gig'],
    ]],
    'next-time' => [$nextTime, [
        [0, 'attack:s0-m90,s1-gig'],
    ]],
    'adrenaline' => [$adrenaline, [
        [0, 'attack:s0-m91,s1-gig'],
    ]],
];

$out = [];
foreach ($cases as $name => [$payload, $answers]) {
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $case = ['state' => $json, 'answers' => []];
    foreach ($answers as [$seat, $action]) {
        $answer = $referee->answer($state, $seat, $action);
        if (null === $answer->fact) {
            $case['answers'][] = ['seat' => $seat, 'action' => $action, 'refusal' => [
                'rule' => $answer->verdict->rule,
                'message' => $answer->verdict->reason,
            ]];
            continue;
        }
        $one = ['seat' => $seat, 'action' => $action, 'result' => ParityBodies::answered(
            $answer,
            ParityBodies::json($answer->state->toArray()),
        )];
        if (str_starts_with($action, 'attack:')) {
            $step = $referee->advance($answer->state) ?? throw new LogicException('a step after the declaration');
            $one['advance'] = ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray()));
        }
        $case['answers'][] = $one;
    }
    $out[$name] = $case;
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
