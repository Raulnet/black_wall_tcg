<?php

/*
 * Le vecteur PHP de la Legend jouée au field (cyberpunk E11/3.11) : les verdicts de réponses `play_legend` et
 * `go_solo` refusées et le résultat de réponses acceptées, rendus par le moteur PHP tel qu'il est (`Engine\Referee`,
 * composé comme le harnais de parité compose une partie mesurée) sur des états écrits à la main, relu par
 * `native/cyberpunk/tests/play_legend.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/legend-vector.php \
 *       > native/cyberpunk/tests/turn/legend-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`) : le tour 3 du siège 0, la demande
 * `main_phase` ouverte, Corpo Security (`s0-m01`) au terrain, cinq Eddies prêtes. Au Legends area du siège 0 :
 * Hanako (`s0-l1`, face cachée, dépensée, coût nul), Royce (`s0-l2`, face visible, prête, {Go Solo}, 6 €$),
 * Sasha (`s0-l3`, face visible, dépensée, {Go Solo}, 5 €$) et Kerry (`s0-l4`, face visible, prête, coût nul).
 * Depuis la fiche 3.25, le coût d'utilisation d'un mot-clef est lu (`Persistents::useCost()`, la lecture typée du
 * nœud d'une ligne persistante comprise) : les {Go Solo} dont le coût change sont servis, comparés à l'octet —
 * une réponse marquée `notPorted` serait rendue « non portée » par le Rust, la fiche nommée, il n'en reste aucune
 * dans ce vecteur. Aucun fichier de `Game/` n'est modifié.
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
$eddies = array_splice($base['seats'][0]['zones']['deck'], 0, 5);
foreach ($eddies as &$eddie) {
    $eddie['state'] = 'ready';
}
unset($eddie);
$base['seats'][0]['zones']['eddies'] = $eddies;

/** Une carte d'un état écrit à la main. */
$card = static fn (string $id, string $slug, bool $faceUp, ?string $state, ?string $equippedTo = null, int $owner = 0): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp,
    'state' => $state, 'lag' => false, 'equippedTo' => $equippedTo,
];

$base['seats'][0]['zones']['legends'] = [
    $card('s0-l1', 'hanako-arasaka-daughter-of-the-emperor', false, 'spent'),
    $card('s0-l2', 'royce-psycho-on-the-edge', true, 'ready'),
    $card('s0-l3', 'sasha-yakovleva-won-t-let-you-down', true, 'spent'),
    $card('s0-l4', 'kerry-eurodyne-axe-attitude-audience', true, 'ready'),
];

/** @param callable(array): array $change */
$variant = static function (array $state, callable $change): array {
    return $change($state);
};

// Rien de prêt : le coût ne se paie pas (11.1.2).
$broke = $variant($base, static function (array $state): array {
    foreach ($state['seats'][0]['zones']['eddies'] as &$eddie) {
        $eddie['state'] = 'spent';
    }
    unset($eddie);

    return $state;
});
// Royce porte Zetatech Faceplate (« When this Unit or Legend is spent », fiche 3.29).
$geared = $variant($base, static function (array $state) use ($card): array {
    $state['seats'][0]['zones']['legends'][] = $card('s0-m51', 'zetatech-faceplate', true, null, 's0-l2');

    return $state;
});
// Une copie de Jackie Welles: Pour One Out For Me (« The first time you play a Blue Unit or Blue Gear each turn »)
// dans la main du siège 0 : elle écrit sa marque de partout (fiche 3.29).
$jackie = $variant($base, static function (array $state) use ($card): array {
    $state['seats'][0]['zones']['hand'][] = $card('s0-m60', 'jackie-welles-pour-one-out-for-me', false, null);

    return $state;
});
// Adam Smasher (`s0-l5`, face visible, prête, {Go Solo} et {Play}), et quatre Eddies de plus pour payer ses 9 €$.
$adam = $variant($base, static function (array $state) use ($card): array {
    $state['seats'][0]['zones']['legends'][] = $card('s0-l5', 'adam-smasher-ender-of-legends', true, 'ready');
    $more = array_splice($state['seats'][0]['zones']['deck'], 0, 4);
    foreach ($more as &$eddie) {
        $eddie['state'] = 'ready';
    }
    unset($eddie);
    $state['seats'][0]['zones']['eddies'] = [...$state['seats'][0]['zones']['eddies'], ...$more];

    return $state;
});
// Un Riot Shield face visible au terrain du rival (« Rivals must pay +2 €$ to use {Go Solo} », lu depuis la
// fiche 3.25), et quatre Eddies de plus : le PHP paie le coût qu'il lit, +2 ou non.
$riot = $variant($adam, static function (array $state) use ($card): array {
    $state['seats'][1]['zones']['field'][] = $card('s1-m50', 'riot-shield', true, 'ready', null, 1);

    return $state;
});
// Un effet à durée qui nomme Sasha, son nœud une instruction (`effects.0`, pas `keywords.N`) : depuis la fiche
// 3.25, `Persistents::useCost()` y lit le nœud typé — le PHP n'y lit rien (le nœud n'est pas un `use`), le port
// lit la même chose : le cas est servi tel quel, comparé à l'octet.
$lasting = $variant($base, static function (array $state): array {
    $state['effects']['lasting'][] = [
        'source' => [
            'id' => 's0-l3', 'card' => 'sasha-yakovleva-won-t-let-you-down', 'owner' => 0,
            'seat' => 0, 'zone' => 'legends', 'faceUp' => true, 'power' => 0,
        ],
        'controller' => 0, 'line' => 0, 'at' => 'effects.0', 'cards' => ['s0-l3'],
        'amount' => null, 'duration' => 'this_turn', 'while' => null, 'turn' => 3,
    ];

    return $state;
});

$cases = [
    'field' => [$base, [
        [1, 'play_legend:s0-l2'],
        [0, 'play_legend'],
        [0, 'play_legend:s0-l2,s0-l3'],
        [0, 'play_legend:s0-m01'],
        [0, 'play_legend:s1-l1'],
        [0, 'play_legend:s0-l1'],
        [0, 'play_legend:s0-l4'],
        [0, 'play_legend:s0-l3'],
        [0, 'play_legend:s0-l2'],
        [0, 'go_solo'],
        [0, 'go_solo:s0-l2,s0-l3'],
        [0, 'go_solo:s0-m01'],
        [0, 'go_solo:s1-l1'],
        [0, 'go_solo:s0-l1'],
        [0, 'go_solo:s0-l4'],
        [0, 'go_solo:s0-l3'],
        [0, 'go_solo:s0-l2'],
    ]],
    'broke' => [$broke, [
        [0, 'play_legend:s0-l3'],
        [0, 'play_legend:s0-l2'],
        [0, 'go_solo:s0-l3'],
        [0, 'go_solo:s0-l2'],
    ]],
    'geared' => [$geared, [
        [0, 'play_legend:s0-m51'],
        [0, 'go_solo:s0-m51'],
        [0, 'play_legend:s0-l2'],
        [0, 'play_legend:s0-l3'],
        [0, 'go_solo:s0-l3'],
        [0, 'go_solo:s0-l2'],
    ]],
    'jackie' => [$jackie, [
        [0, 'play_legend:s0-l3'],
        [0, 'play_legend:s0-l2'],
        [0, 'go_solo:s0-l3'],
        [0, 'go_solo:s0-l2'],
    ]],
    'adam' => [$adam, [
        [0, 'play_legend:s0-l5'],
        [0, 'go_solo:s0-l5'],
    ]],
    'riot' => [$riot, [
        [0, 'go_solo'],
        [0, 'go_solo:s0-l1'],
        [0, 'go_solo:s0-l4'],
        [0, 'go_solo:s0-l3'],
        [0, 'go_solo:s0-l2'],
        [0, 'play_legend:s0-l3'],
    ]],
    'lasting' => [$lasting, [
        [0, 'go_solo:s0-l3'],
        [0, 'play_legend:s0-l3'],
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
