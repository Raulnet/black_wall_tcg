<?php

/*
 * Le vecteur PHP de `play_gear` (cyberpunk E11/3.8) : les verdicts de réponses refusées et le résultat de réponses
 * acceptées à la demande `main_phase`, rendus par le moteur PHP tel qu'il est (`Engine\Referee`, composé comme le
 * harnais de parité compose une partie mesurée) sur deux états écrits à la main, et, pour chaque Gear de l'export
 * suivi, si l'équiper sauterait une ligne héritée (`Persistents::inheritsUnexecuted()`) ; relu par
 * `native/cyberpunk/tests/play_gear.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/play-gear-vector.php \
 *       > native/cyberpunk/tests/turn/play-gear-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`), passé au tour 3 du siège 0, la Main Phase
 * ouverte : `main` a deux Eddies prêtes (`s0-m02`, `s0-m03`), la Legend face cachée `s0-l3` prête (3 €$ payables),
 * Hanako `s0-l1` retournée face visible (dépensée), une Unit au terrain (`s0-m90`) qui porte déjà Kiroshi Optics
 * (`s0-m94`), et trois Gears de plus en main (Gorilla Arms 4 €$, Deadman Transmitter 3 €$, Mantis Blades 1 €$) ;
 * `broke` est le même sans ses Eddies. S'y ajoutent, servis depuis la fiche 3.25 et comparés à l'octet :
 * `zetatech-berserk` (Zetatech Berserk en main, « Play this Gear for -1 €$ for each friendly face-up Legend »,
 * coût lu par `ProgramCost::of()`), `riot-shield-viktor` (Viktor Vektor: Drop Your Illusions dans la partie,
 * le coût de Riot Shield n'est plus le coût imprimé — `Gestures::playCost()`) et `zhuo-inherited-skipped`
 * (Zhuo: Maine's Answer, seul Gear dont une ligne héritée n'est pas exécutée — `Persistents::inheritsUnexecuted()`,
 * le jeu servi nomme la ligne sautée dans `skipped`). Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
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
$card = static fn (string $id, string $slug, bool $faceUp, ?string $state, ?string $to = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => 0, 'faceUp' => $faceUp, 'state' => $state, 'lag' => false,
    'equippedTo' => $to,
];
$zones = &$base['seats'][0]['zones'];
$zones['legends'][0]['faceUp'] = true;
$zones['field'] = [
    $card('s0-m90', 'corpo-security', true, 'ready'),
    $card('s0-m94', 'kiroshi-optics', true, null, 's0-m90'),
];
$zones['hand'] = [
    ...$zones['hand'],
    $card('s0-m91', 'gorilla-arms', false, null),
    $card('s0-m92', 'deadman-transmitter', false, null),
    $card('s0-m93', 'mantis-blades', false, null),
];
unset($zones);
$broke = $base;
$main = $base;
$deck = $main['seats'][0]['zones']['deck'];
$eddies = array_splice($deck, 0, 2);
$main['seats'][0]['zones']['deck'] = $deck;
$main['seats'][0]['zones']['eddies'] = array_map(
    static fn (array $card): array => array_merge($card, ['state' => 'ready']),
    $eddies,
);
// Zetatech Berserk à la place de Riot Shield en main (`s0-m19`) : « Play this Gear for -1 €$ for each friendly
// face-up Legend », le coût changé lu par `ProgramCost::of()` (fiche 3.25).
$berserk = $main;
$berserk['seats'][0]['zones']['hand'][3]['card'] = 'zetatech-berserk';
// Viktor Vektor: Drop Your Illusions (« Play your first Gear each turn for -N €$ ») dans la partie : le coût de
// Riot Shield (`s0-m19`) n'est plus son coût imprimé — `Gestures::playCost()` (fiche 3.25), où que Viktor soit.
$viktor = $main;
$viktor['seats'][1]['zones']['deck'][0]['card'] = 'viktor-vektor-drop-your-illusions';
// Zhuo: Maine's Answer à la place de Riot Shield en main : le seul Gear dont une ligne héritée n'est pas
// exécutée (`Persistents::inheritsUnexecuted()`, fiche 3.25) — le jeu est servi et nomme la ligne sautée dans
// `skipped` ; un Eddie prêt de plus (`s0-m80`) rend les 4 €$ payables.
$zhuo = $main;
$zhuo['seats'][0]['zones']['hand'][3]['card'] = 'zhuo-maine-s-answer';
$zhuo['seats'][0]['zones']['eddies'][] = $card('s0-m80', 'corpo-security', false, 'ready');

$cases = [
    'main' => [$main, [
        [1, 'play_gear:s0-m19,s0-m90'],
        [0, 'play_gear:s0-m19'],
        [0, 'play_gear:s0-m19,s0-m90,s0-l1'],
        [0, 'play_gear:s0-m05,s0-m90'],
        [0, 'play_gear:s1-m01,s0-m90'],
        [0, 'play_gear:s0-m01,s0-m90'],
        [0, 'play_gear:s0-m34,s0-m90'],
        [0, 'play_gear:s0-m19,s0-m04'],
        [0, 'play_gear:s0-m19,s0-m19'],
        [0, 'play_gear:s0-m19,s0-m02'],
        [0, 'play_gear:s0-m19,s0-m05'],
        [0, 'play_gear:s0-m19,s0-l3'],
        [0, 'play_gear:s0-m19,s0-m94'],
        [0, 'play_gear:s0-m19,s1-l1'],
        [0, 'play_gear:s0-m19,s9-x'],
        [0, 'play_gear:s0-m91,s0-m90'],
        [0, 'play_gear:s0-m19,s0-m90'],
        [0, 'play_gear:s0-m19,s0-l1'],
        [0, 'play_gear:s0-m92,s0-m90'],
        [0, 'play_gear:s0-m93,s0-l1'],
    ]],
    'broke' => [$broke, [
        [0, 'play_gear:s0-m19,s0-l1'],
        [0, 'play_gear:s0-m93,s0-m90'],
    ]],
    'zetatech-berserk' => [$berserk, [
        [0, 'play_gear:s0-m19,s0-m90'],
    ]],
    'riot-shield-viktor' => [$viktor, [
        [0, 'play_gear:s0-m19,s0-m90'],
    ]],
    'zhuo-inherited-skipped' => [$zhuo, [
        [0, 'play_gear:s0-m19,s0-m90'],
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

$persistents = Persistents::of($cards) ?? throw new LogicException('the CardAst reader');
$export = json_decode(
    (string) file_get_contents(__DIR__ . '/../../data/cards.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$gears = [];
foreach ($export['cards'] as $one) {
    if ('Gear' === $one['printed']['card_type']) {
        $gears[$one['printed']['slug']] = $persistents->inheritsUnexecuted($one['printed']['slug']);
    }
}
$out['inheritsUnexecuted'] = $gears;
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
