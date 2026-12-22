<?php

/*
 * Le vecteur PHP de `play_program` (cyberpunk E11/3.9) : les verdicts de réponses refusées et le résultat de réponses
 * acceptées à la demande `main_phase`, rendus par le moteur PHP tel qu'il est (`Engine\Referee`, composé comme le
 * harnais de parité compose une partie mesurée) sur des états écrits à la main, relu par
 * `native/cyberpunk/tests/play_program.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/play-program-vector.php \
 *       > native/cyberpunk/tests/turn/play-program-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`), passé au tour 3 du siège 0, la Main Phase
 * ouverte. La main du siège 0 porte deux Programs : Synapse Burnout (`s0-m34`, 1 €$) et Take Control (`s0-m37`,
 * 2 €$). `main` a deux Eddies prêtes (`s0-m02`, `s0-m03`) et la Legend face cachée `s0-l3` prête, soit 3 €$ payables ;
 * `broke` n'a que `s0-l3` ; `spent` n'a rien de prêt. `next-program` ajoute à `broke` l'effet « Your next Program this
 * turn plays for -1 €$ » d'Alt Cunningham: Soulkiller Architect ; `own-cost` met Carnage at the Colosseum (« Play this
 * Program for -1 €$ for each … ») en main. Depuis la fiche 3.25, le coût d'un Program est lu (`ProgramCost::of()`
 * puis `Gestures::playCost()`) : un coût qu'un effet change est servi, que le PHP l'accepte (`next-program`) ou le
 * refuse (`own-cost`), comparé à l'octet — une réponse marquée `notPorted` serait rendue « non portée » par le
 * Rust, la fiche nommée, il n'en reste aucune dans ce vecteur. Chaque Program accepté
 * (son texte devient en attente, fiche 3.21 — proposition de la review 3.22) est servi depuis la 3.21 : sa réponse
 * est comparée à l'octet. Aucun fichier de `Game/` n'est modifié.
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
$main = $base;
$deck = $main['seats'][0]['zones']['deck'];
$eddies = array_map(static fn (array $card): array => ['state' => 'ready'] + $card, array_splice($deck, 0, 2));
$main['seats'][0]['zones']['deck'] = $deck;
$main['seats'][0]['zones']['eddies'] = array_map(
    static fn (array $card): array => array_merge($card, ['state' => 'ready']),
    $eddies,
);

$broke = $base;
$spent = $base;
$spent['seats'][0]['zones']['legends'][2]['state'] = 'spent';
$nextProgram = $broke;
$nextProgram['effects']['lasting'][] = [
    'source' => [
        'id' => 's0-l1', 'card' => 'alt-cunningham-soulkiller-architect', 'owner' => 0, 'seat' => 0,
        'zone' => 'legends', 'faceUp' => true, 'power' => null,
    ],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'cards' => [], 'amount' => -1,
    'duration' => 'this_turn', 'while' => null, 'turn' => 3,
];
$nextProgram['seats'][0]['zones']['legends'][0]['card'] = 'alt-cunningham-soulkiller-architect';
$nextProgram['seats'][0]['zones']['legends'][0]['faceUp'] = true;
$nextProgram['seats'][0]['zones']['legends'][0]['state'] = 'spent';
$ownCost = $main;
$ownCost['seats'][0]['zones']['hand'][5]['card'] = 'carnage-at-the-colosseum';

$cases = [
    'main' => [$main, [
        [1, 'play_program:s0-m34'],
        [0, 'play_program'],
        [0, 'play_program:'],
        [0, 'play_program:s0-m34,s0-m37'],
        [0, 'play_program:s0-m05'],
        [0, 'play_program:s1-m01'],
        [0, 'play_program:s0-m01'],
        [0, 'play_program:s0-m19'],
        [0, 'play_program:s0-m34'],
        [0, 'play_program:s0-m37'],
    ]],
    'broke' => [$broke, [
        [0, 'play_program:s0-m37'],
        [0, 'play_program:s0-m34'],
    ]],
    'spent' => [$spent, [
        [0, 'play_program:s0-m34'],
        [0, 'play_program:s0-m37'],
    ]],
    'next-program' => [$nextProgram, [
        [0, 'play_program:s0-m05'],
        [0, 'play_program:s0-m01'],
        [0, 'play_program:s0-m37'],
    ]],
    'own-cost' => [$ownCost, [
        [0, 'play_program:s0-m37'],
    ]],
];

$out = [];
foreach ($cases as $name => [$payload, $answers]) {
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $case = ['state' => $json, 'answers' => []];
    foreach ($answers as $one) {
        [$seat, $action] = $one;
        $answer = $referee->answer($state, $seat, $action);
        $entry = null === $answer->fact
            ? ['seat' => $seat, 'action' => $action, 'refusal' => [
                'rule' => $answer->verdict->rule,
                'message' => $answer->verdict->reason,
            ]]
            : ['seat' => $seat, 'action' => $action, 'result' => ParityBodies::answered(
                $answer,
                ParityBodies::json($answer->state->toArray()),
            )];
        if (isset($one[2])) {
            $entry['notPorted'] = $one[2];
        }
        $case['answers'][] = $entry;
    }
    $out[$name] = $case;
}
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
