<?php

/*
 * Le vecteur PHP du socle des effets (cyberpunk E11/3.18) : les pas, offres et réponses de `EffectQueue`,
 * `Executor`, `EffectOffer` et `EffectAnswers` rendus par le moteur PHP tel qu'il est sur des états écrits à la main.
 * Relu par `native/cyberpunk/tests/effects_vector.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/effects-vector.php \
 *       > native/cyberpunk/tests/effects-vector.json
 *
 * Les cas servis comparent les octets : la file (`ask_effect_order`, `open_effect`), l'exécuteur (`ask_choice`,
 * `resolve_instruction` passée over, `finish_effect`, `resume_main_phase`, `resume_react_step`), les offres
 * (`order_effects`, `optional_effect`) et les réponses (`resolve_effect`, `apply_effect`, `decline_effect` — cette
 * dernière n'a ZERO occurrence comparée au harnais : c'est l'aveu nommé que ce vecteur couvre), refus compris. Les
 * cas que le socle ne porte pas encore épinglent ce que le PHP rend, et le test Rust assert le « non porté » qui
 * nomme la fiche (3.19, 3.20, 3.21). Les treize genres d'effet sauté et `Reached::closed()` y sont aussi. Aucun
 * fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\Turn\Reached;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedGenre;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;

$plugin = dirname(__DIR__, 3) . '/src/Plugin/CyberpunkTCG';
$cards = AbilityCharacteristics::inPlugin($plugin, SetupCampaign::CORPUS);
$referee = static fn (GameState $state): Referee => Referee::for($state, null, $cards, $cards->abilities());

$base = json_decode((string) file_get_contents(__DIR__ . '/states/setup-first-turn.json'), true, 512, JSON_THROW_ON_ERROR);

// Une Main Phase au tour 3, sans demande ni attaque, sous la graine 7.
$main = $base;
$main['seed'] = 7;
$main['randomDraws'] = 0;
$main['turn'] = 3;
$main['phase'] = 'main';
$main['phaseStep'] = null;
$main['request'] = null;
$main['attack'] = null;

$source = static fn (string $id, string $card): array => [
    'id' => $id, 'card' => $card, 'owner' => 0, 'seat' => 0, 'zone' => 'field', 'faceUp' => true, 'power' => null,
];
$effect = static fn (int $id, array $source, int $line = 0): array => [
    'id' => $id, 'controller' => 0, 'source' => $source, 'line' => $line,
    'trigger' => null, 'node' => null, 'bound' => [],
];
$with = static fn (array $state, array $patch): array => array_merge($state, ['effects' => array_merge($state['effects'], $patch)]);
$resolving = static fn (array $state, array $effect, string $next, array $done = []): array => $with($state, [
    'sequence' => $effect['id'],
    'resolving' => ['effect' => $effect, 'next' => $next, 'done' => $done],
    'resolver' => $effect['controller'],
]);

$sombrero = $source('s0-m90', 'el-sombrero-n-la-venganza-lenta');
$dumdum = $source('s0-m91', 'dum-dum-maelstrom-triggerman');
$delamain = $source('s0-m92', 'delamain-cab');

// Deux effets en attente du siège 0, puis l'ordre demandé.
$two = $with($main, ['sequence' => 2, 'pending' => [$effect(1, $sombrero), $effect(2, $sombrero)]]);
$order = $two;
$order['request'] = ['seat' => 0, 'kind' => 'order_effects'];

// Un effet qui se résout à sa première instruction — « You may pay 2 €$ ».
$paying = $resolving($main, $effect(1, $sombrero), 'effects.0');
// Le siège 0 peut payer : deux cartes prêtes dans son Eddies area.
$payable = $paying;
$payable['seats'][0]['zones']['eddies'] = [
    ['id' => 's0-e1', 'card' => $main['seats'][0]['zones']['hand'][0]['card'], 'owner' => 0, 'faceUp' => false, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
    ['id' => 's0-e2', 'card' => $main['seats'][0]['zones']['hand'][1]['card'], 'owner' => 0, 'faceUp' => false, 'state' => 'ready', 'lag' => false, 'equippedTo' => null],
];
$asked = $payable;
$asked['request'] = ['seat' => 0, 'kind' => 'optional_effect'];

$out = ['advance' => [], 'offer' => [], 'answer' => [], 'skipped' => [], 'reached' => []];

$advance = static function (string $name, array $payload) use (&$out, $referee): void {
    $state = GameState::fromArray($payload);
    $step = $referee($state)->advance($state);
    $out['advance'][$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'result' => null === $step ? null : ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
};
$offer = static function (string $name, array $payload) use (&$out, $referee): void {
    $state = GameState::fromArray($payload);
    $offer = $referee($state)->offer($state);
    $out['offer'][$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'result' => null === $offer ? null : ParityBodies::offer($offer),
    ];
};
$answer = static function (string $name, array $payload, int $seat, string $action) use (&$out, $referee): void {
    $state = GameState::fromArray($payload);
    $answer = $referee($state)->answer($state, $seat, $action);
    $entry = ['state' => ParityBodies::json($state->toArray()), 'seat' => $seat, 'action' => $action];
    if (null !== $answer->fact) {
        $entry['result'] = ParityBodies::answered($answer, ParityBodies::json($answer->state->toArray()));
    } else {
        $entry['refusal'] = ['rule' => $answer->verdict->rule, 'reason' => $answer->verdict->reason];
    }
    $out['answer'][$name] = $entry;
};

// La file.
$advance('ask-effect-order', $two);
$advance('open-effect', $with($main, ['sequence' => 1, 'pending' => [$effect(1, $sombrero)]]));
$advance('open-effect-head-condition', $with($main, ['sequence' => 1, 'pending' => [$effect(1, $delamain)]]));
// L'exécuteur.
$advance('ask-choice-optional', $payable);
$advance('ask-choice-no-choice', $paying);
$advance('ask-choice-targets', $resolving($main, $effect(1, $dumdum), 'effects.0'));
$advance('passed-if-you-do', $resolving($main, $effect(1, $dumdum), 'effects.1'));
$advance('passed-otherwise', $resolving($main, $effect(1, $dumdum), 'effects.2', [
    ['at' => 'effects.1', 'cards' => [], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
]));
$advance('verb-draw', $resolving($main, $effect(1, $dumdum), 'effects.1', [
    ['at' => 'effects.0', 'cards' => [], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
]));
$advance('finish-effect', $resolving($main, $effect(1, $sombrero), 'effects.2'));
$advance('finish-program-held', json_decode((string) file_get_contents(__DIR__ . '/states/delayed-trigger.json'), true, 512, JSON_THROW_ON_ERROR));
$advance('resume-main-phase', $main);
$react = $main;
$react['attack'] = ['attacker' => 's0-m90', 'target' => 's1-m90', 'step' => 'react', 'chosen' => []];
$advance('resume-react-step', $react);

// Les offres.
$offer('offer-order-effects', $order);
$offer('offer-optional', $asked);

// Les réponses.
$answer('answer-resolve-effect', $order, 0, 'resolve_effect:e2');
$answer('answer-resolve-effect-refused', $order, 0, 'resolve_effect:e99');
$answer('answer-apply-effect', $asked, 0, 'apply_effect');
$answer('answer-decline-effect', $asked, 0, 'decline_effect');
$answer('answer-decline-effect-refused-seat', $asked, 1, 'decline_effect');
$answer('answer-apply-effect-refused-action', $asked, 0, 'decline_effect:x');

// Les treize genres d'effet sauté, et ce que `Reached::closed()` ferme.
foreach (SkippedGenre::cases() as $genre) {
    $out['skipped'][$genre->value] = ParityBodies::json((new SkippedEffect('s0-m05', 'gorilla-arms', $genre))->toArray());
}
$closed = GameState::fromArray($order);
$out['reached']['closed'] = ParityBodies::json((new Reached($closed, 1, []))->closed()->toArray());
$out['reached']['kept'] = ParityBodies::json((new Reached($closed, 0, []))->closed()->toArray());

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
