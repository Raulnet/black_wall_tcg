<?php

/*
 * Le vecteur PHP de l'appel d'une Legend (cyberpunk E11/3.10) : les verdicts de réponses `call_legend` refusées et le
 * résultat de réponses acceptées, rendus par le moteur PHP tel qu'il est (`Engine\Referee`, composé comme le harnais
 * de parité compose une partie mesurée) sur des états écrits à la main, relu par `native/cyberpunk/tests/call_legend.rs`.
 * Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/call-vector.php \
 *       > native/cyberpunk/tests/turn/call-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`) : le tour 3 du siège 0, la demande
 * `main_phase` ouverte, Corpo Security (`s0-m01`) au terrain. Au Legends area du siège 0 : Hanako Arasaka (`s0-l1`, une
 * Sell Tag), Kerry Eurodyne (`s0-l2`) et Padre (`s0-l3`, qui imprime `{Call}`), face cachée. Depuis la fiche 3.25,
 * le coût de l'appel est lu (`Gestures::callCost()`) : l'appel gratuit que Panam Palmer permet (cas `panam`) est
 * servi, comparé à l'octet — une réponse marquée `notPorted` serait rendue « non portée » par le Rust, la fiche
 * nommée, il n'en reste aucune dans ce vecteur. Aucun fichier de `Game/` n'est modifié.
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
$unit['faceUp'] = true;
$unit['state'] = 'ready';
$base['seats'][0]['zones']['field'] = [$unit];
$eddie = array_shift($base['seats'][0]['zones']['deck']);
$eddie['state'] = 'ready';
$base['seats'][0]['zones']['eddies'] = [$eddie];
$legends = &$base['seats'][0]['zones']['legends'];
$legends[0]['state'] = 'ready';
$legends[1]['state'] = 'spent';
$legends[2]['state'] = 'ready';
unset($legends);

/** @param callable(array): array $change */
$variant = static function (array $state, callable $change): array {
    return $change($state);
};

// Déjà appelé ce tour : Kerry face visible, `calledThisTurn`.
$called = $variant($base, static function (array $state): array {
    $state['seats'][0]['zones']['legends'][1]['faceUp'] = true;
    $state['seats'][0]['calledThisTurn'] = 's0-l2';

    return $state;
});
// Hanako face visible, appelée un tour plus tôt.
$faceUp = $variant($base, static function (array $state): array {
    $state['seats'][0]['zones']['legends'][0]['faceUp'] = true;

    return $state;
});
// L'Eddie dépensée : Hanako, face cachée et prête, paie son propre appel.
$selfPaid = $variant($base, static function (array $state): array {
    $state['seats'][0]['zones']['eddies'][0]['state'] = 'spent';
    $state['seats'][0]['zones']['legends'][2]['state'] = 'spent';

    return $state;
});
// Rien de prêt : le coût ne se paie pas (11.1.2).
$broke = $variant($selfPaid, static function (array $state): array {
    $state['seats'][0]['zones']['legends'][0]['state'] = 'spent';

    return $state;
});
// Panam Palmer au terrain : « During your turn, you may Call a Legend for free » (lu depuis la fiche 3.25).
$panam = $variant($broke, static function (array $state): array {
    $state['seats'][0]['zones']['field'][] = [
        'id' => 's0-m50', 'card' => 'panam-palmer-strength-through-family', 'owner' => 0, 'faceUp' => true,
        'state' => 'ready', 'lag' => false, 'equippedTo' => null,
    ];

    return $state;
});
// Hanako face visible (une Sell Tag : elle paie) porte Zetatech Faceplate (« this Unit or Legend is spent »).
$geared = $variant($selfPaid, static function (array $state): array {
    $state['seats'][0]['zones']['legends'][0]['faceUp'] = true;
    $state['seats'][0]['zones']['legends'][] = [
        'id' => 's0-m51', 'card' => 'zetatech-faceplate', 'owner' => 0, 'faceUp' => true,
        'state' => null, 'lag' => false, 'equippedTo' => 's0-l1',
    ];

    return $state;
});

$cases = [
    'nothing-called' => [$base, [
        [1, 'call_legend:s0-l1'],
        [0, 'call_legend'],
        [0, 'call_legend:s0-l1,s0-l2'],
        [0, 'call_legend:'],
        [0, 'call_legend:s0-m01'],
        [0, 'call_legend:s0-m02'],
        [0, 'call_legend:s0-m04'],
        [0, 'call_legend:s1-l1'],
        [0, 'call_legend:s0-l1'],
        [0, 'call_legend:s0-l2'],
        [0, 'call_legend:s0-l3'],
    ]],
    'called-this-turn' => [$called, [
        [0, 'call_legend'],
        [0, 'call_legend:s0-l1'],
        [0, 'call_legend:s0-m01'],
    ]],
    'face-up' => [$faceUp, [
        [0, 'call_legend:s0-l1'],
        [0, 'call_legend:s0-l2'],
    ]],
    'self-paid' => [$selfPaid, [
        [0, 'call_legend:s0-l1'],
    ]],
    'broke' => [$broke, [
        [0, 'call_legend:s0-l1'],
        [0, 'call_legend:s0-l2'],
    ]],
    'panam' => [$panam, [
        [0, 'call_legend:s0-m50'],
        [0, 'call_legend:s0-l1'],
    ]],
    'geared' => [$geared, [
        [0, 'call_legend:s0-m51'],
        [0, 'call_legend:s0-l1'],
        [0, 'call_legend:s0-l2'],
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
