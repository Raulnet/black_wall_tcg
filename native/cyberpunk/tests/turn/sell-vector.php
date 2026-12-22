<?php

/*
 * Le vecteur PHP de la vente (cyberpunk E11/3.6) : les verdicts de réponses `sell_for_turn` refusées et le résultat
 * d'une réponse acceptée, rendus par le moteur PHP tel qu'il est (`Engine\Referee`, composé comme le harnais de parité
 * compose une partie mesurée) sur deux états écrits à la main, relu par `native/cyberpunk/tests/sell_for_turn.rs`. Il
 * se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/sell-vector.php \
 *       > native/cyberpunk/tests/turn/sell-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`) : le tour 3 du siège 0, la demande
 * `main_phase` ouverte, Corpo Security (`s0-m01`) au terrain, une carte déjà à l'Eddies area pour que la vendue y entre
 * dernière. En main : Augmented Negotiators et MaxTac AV, sans Sell Tag ; Riot Shield, Synapse Burnout et Take
 * Control, avec. Le second état a déjà vendu ce tour. Aucun fichier de `Game/` n'est modifié.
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
$unit = array_shift($base['seats'][0]['zones']['hand']);
$base['seats'][0]['zones']['field'] = [$unit];
$eddie = array_shift($base['seats'][0]['zones']['deck']);
$eddie['state'] = 'spent';
$base['seats'][0]['zones']['eddies'] = [$eddie];
$sold = $base;
$sold['seats'][0]['soldThisTurn'] = $eddie['id'];

$cases = [
    'nothing-sold' => [$base, [
        [1, 'sell_for_turn:s0-m19'],
        [0, 'sell_for_turn'],
        [0, 'sell_for_turn:s0-m19,s0-m34'],
        [0, 'sell_for_turn:'],
        [0, 'sell_for_turn:s0-m01'],
        [0, 'sell_for_turn:s0-m03'],
        [0, 'sell_for_turn:s1-m19'],
        [0, 'sell_for_turn:s0-m04'],
        [0, 'sell_for_turn:s0-m09'],
        [0, 'sell_for_turn:s0-m19'],
        [0, 'sell_for_turn:s0-m37'],
    ]],
    'sold-this-turn' => [$sold, [
        [0, 'sell_for_turn'],
        [0, 'sell_for_turn:s0-m04'],
        [0, 'sell_for_turn:s0-m19'],
        [0, 'sell_for_turn:s0-m03'],
    ]],
];

$out = [];
foreach ($cases as $name => [$payload, $answers]) {
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    // Fiche 4.1 : l'offre de la demande ouverte, rendue par le PHP, comparée à l'octet par le test Rust
    // (null quand personne n'est demandé : la route rend alors {"offer":null}).
    $offer = $referee->offer($state);
    $case = ['state' => $json, 'offer' => null === $offer ? null : ParityBodies::offer($offer), 'answers' => []];
    foreach ($answers as [$seat, $action]) {
        $answer = $referee->answer($state, $seat, $action);
        $case['answers'][] = null === $answer->fact
            ? ['seat' => $seat, 'action' => $action, 'refusal' => [
                'rule' => $answer->verdict->rule,
                'message' => $answer->verdict->reason,
            ]]
            : ['seat' => $seat, 'action' => $action, 'result' => ParityBodies::answered(
                $answer,
                ParityBodies::json($answer->state->toArray()),
            )];
    }
    $out[$name] = $case;
}
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
