<?php

/*
 * Le vecteur PHP de la React Step (cyberpunk E11/3.13) : l'offre de la demande `react` et les verdicts de ses
 * réponses — `react_call_legend`, `end_react_step`, `block`, `react_play_program` — rendus par le moteur PHP tel
 * qu'il est (`Engine\Referee`, composé comme le harnais de parité compose une partie mesurée) sur des états écrits
 * à la main ; relu par `native/cyberpunk/tests/react.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/react-vector.php \
 *       > native/cyberpunk/tests/turn/react-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`), passé au tour 3 du siège 0, une attaque
 * de `s0-m90` (Animals Wrecker, dépensé) au pas `react` et la demande `react` ouverte au siège 1 qui défend. Son
 * terrain porte Rockn Rockerboy `s1-m90` dépensée, Psycho Squad `s1-m91` prête et Secondhand Bombus `s1-m95` prête
 * ({Blocker} imprimée) ; sa main deux Programs, Detonate `s1-m96` ({Quick}) et All Is Lost `s1-m97` ; deux Eddies
 * prêtes paient. `unit` vise une Unit (`s1-m90`) au lieu du Gig area ; `targeted` vise `s1-m95` ; `called` a déjà
 * appelé `s1-l1` ce tour ; `broke` n'a rien de prêt à payer ; `given` donne {Blocker} à `s1-m91` par un effet à
 * durée de Goro Takemura: Vengeful Bodyguard ; `quick-activated` retourne `s1-l1` face visible en Goro Takemura
 * (une ligne {Quick} activée) ; `mt0d12` fait attaquer MT0D12 Flathead (« If you have less ☆ than a Rival, this
 * Unit can't be blocked ») ; `mt0d12-cred` y ajoute des Gigs (2 ☆ contre 5) pour que la condition tienne ;
 * `heard` et `heard-spent` font bloquer augmented-negotiators (« When this Unit uses {Blocker} ») et Rita Wheeler
 * (« When this Unit is spent »). Depuis la fiche 3.25, la ligne persistante d'un attaquant « can't be blocked »
 * est lue (`Gestures::unblockable()`, condition comprise) : `mt0d12` et `mt0d12-cred` sont servis, comparés à
 * l'octet — sur `mt0d12` aucun Gig, « Null is no number » (11.2.3, 2.10.2), la condition ne tient pas et le PHP
 * accepte le blocage ; sur `mt0d12-cred` elle tient et le PHP le refuse par la règle ordinaire 10.22. Une réponse
 * marquée `notPorted` (ou une offre marquée `offerNotPorted`) serait rendue « non portée » par le Rust, la fiche
 * nommée — il n'en reste aucune dans ce vecteur : `react_activate` est jugée depuis la 3.28 (ses refus servis, le
 * contrôle de validité lisant les cibles depuis la 3.20) et ce qu'un blocage fait entendre est exécuté depuis la
 * 3.29. Le texte d'un Program accepté (3.21 — proposition de la review 3.22) est servi depuis la 3.21 : sa réponse
 * est comparée à l'octet, et le cas `program-suite` (une forme à part, ignorée
 * par la boucle des cas) en rend la suite — chaque pas de la résolution jusqu'à la reprise de la React Step
 * (review 3.21, point 5). **Review 3.25, lot 3 (A7)** : quatre cas de plus, l'OFFRE sous coût changé comparée à
 * l'octet — `next-program` / `next-program-short` (un effet « your next Program » d'Alt Cunningham écrit à la main
 * en `effects.lasting` change le coût de Cyberpsychosis en main : offerte et payée de 2 €$ avec deux Eddies
 * prêtes, refusée en nommant le coût changé 2 avec une seule) et `panam-rival-turn` / `panam-rival-turn-paid`
 * (`react_call_legend` sous Panam chez le siège NON actif, tour du rival : le coût NORMAL 1 €$ est nommé au refus
 * quand rien ne paie, payé d'une Eddie à l'acceptation — au tour de son contrôleur il serait gratuit, cas `panam`
 * du vecteur d'appel). Aucun fichier de `Game/` n'est modifié.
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
$base['request'] = ['seat' => 1, 'kind' => 'react'];
$base['attack'] = ['attacker' => 's0-m90', 'target' => null, 'step' => 'react', 'chosen' => []];
$card = static fn (int $owner, string $id, string $slug, ?string $state, bool $faceUp = true, bool $lag = false, ?string $to = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => $lag,
    'equippedTo' => $to,
];
$base['seats'][0]['zones']['hand'] = [];
$base['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'animals-wrecker', 'spent')];
$base['seats'][1]['zones']['hand'] = [
    $card(1, 's1-m96', 'detonate', null, false),
    $card(1, 's1-m97', 'all-is-lost', null, false),
];
$base['seats'][1]['zones']['field'] = [
    $card(1, 's1-m90', 'rockn-rockerboy', 'spent'),
    $card(1, 's1-m91', 'psycho-squad', 'ready'),
    $card(1, 's1-m95', 'secondhand-bombus', 'ready'),
];
// Deux Eddies prêtes pour payer (1 €$ l'appel, 1 €$ Detonate), prises sur ledeck comme le vecteur de la 3.9.
$deck = $base['seats'][1]['zones']['deck'];
$eddies = array_map(static fn (array $one): array => ['state' => 'ready'] + $one, array_splice($deck, 0, 2));
$base['seats'][1]['zones']['deck'] = $deck;
$base['seats'][1]['zones']['eddies'] = $eddies;

$main = $base;
$unit = $base;
$unit['attack']['target'] = 's1-m90';
$targeted = $base;
$targeted['attack']['target'] = 's1-m95';
$called = $base;
$called['seats'][1]['calledThisTurn'] = 's1-l1';
$broke = $base;
$broke['seats'][1]['zones']['eddies'] = [];
foreach ($broke['seats'][1]['zones']['legends'] as &$legend) {
    $legend['state'] = 'spent';
}
unset($legend);
$given = $base;
$given['effects']['lasting'][] = [
    'source' => ['id' => 's1-m98', 'card' => 'goro-takemura-vengeful-bodyguard', 'owner' => 1, 'seat' => 1,
        'zone' => 'trash', 'faceUp' => true, 'power' => null],
    'controller' => 1, 'line' => 0, 'at' => 'effects.0', 'cards' => ['s1-m91'], 'amount' => null,
    'duration' => 'this_turn', 'while' => null, 'turn' => 3,
];
$quickActivated = $base;
$quickActivated['seats'][1]['zones']['legends'][0]['card'] = 'goro-takemura-vengeful-bodyguard';
$quickActivated['seats'][1]['zones']['legends'][0]['faceUp'] = true;
$mt0d12 = $base;
$mt0d12['seats'][0]['zones']['field'][0]['card'] = 'mt0d12-flathead';
// Des Gigs qui donnent 2 ☆ au siège 0 contre 5 au rival : la condition de MT0D12 tient, sa ligne est active.
$mt0d12Cred = $mt0d12;
$mt0d12Cred['seats'][0]['zones']['gig'] = [['owner' => 0, 'shape' => 'd4', 'value' => 2]];
$mt0d12Cred['seats'][1]['zones']['gig'] = [['owner' => 1, 'shape' => 'd6', 'value' => 5]];
$heard = $base;
$heard['seats'][1]['zones']['field'][2]['card'] = 'augmented-negotiators';
$heardSpent = $base;
$heardSpent['seats'][1]['zones']['field'][2]['card'] = 'rita-wheeler-no-stupid-questions';

// Review 3.25, lot 3 (A7.1) : l'offre `react` sous un COÛT CHANGÉ — un effet « your next Program this turn plays
// for -1 €, to a minimum of 1 €$ » (Alt Cunningham, L0) écrit à la main en `effects.lasting` (aucune carte nommée,
// `amount` = la réduction comptée à la résolution, contrôleur le siège 1) : Cyberpsychosis (3 €$, {Quick}) en main
// coûte 2 €$, payable avec les deux Eddies prêtes — l'offre liste `react_play_program:s1-m98` et la réponse paie
// les 2 €$ changés ; sans l'effet (coût 3) elle ne la listerait pas. Alt elle-même est face visible et dépensée
// (sa L0 {Spend} a écrit l'effet) ; les autres Legends du siège 1 sont dépensées : seuls les Eddies paient.
$nextProgram = $base;
$nextProgram['seats'][1]['zones']['hand'] = [$card(1, 's1-m98', 'cyberpsychosis', null, false)];
foreach ($nextProgram['seats'][1]['zones']['legends'] as &$legend) {
    $legend['state'] = 'spent';
}
unset($legend);
$nextProgram['seats'][1]['zones']['legends'][0]['faceUp'] = true;
$nextProgram['effects']['lasting'][] = [
    'source' => ['id' => 's1-l1', 'card' => 'alt-cunningham-soulkiller-architect', 'owner' => 1, 'seat' => 1,
        'zone' => 'legends', 'faceUp' => true, 'power' => null],
    'controller' => 1, 'line' => 0, 'at' => 'effects.0', 'cards' => [], 'amount' => -1,
    'duration' => 'this_turn', 'while' => null, 'turn' => 3,
];

// Review 3.25, lot 3 (A7.1) : le même état avec UNE seule Eddie prête — le coût changé (2 €$) ne se paie pas :
// l'offre ne liste pas `react_play_program:s1-m98` et la réponse est refusée (11.1.2) en nommant le coût CHANGÉ
// (2, pas 3 ni 1).
$nextProgramShort = $nextProgram;
$nextProgramShort['seats'][1]['zones']['eddies'] = array_slice($nextProgramShort['seats'][1]['zones']['eddies'], 0, 1);

// Review 3.25, lot 3 (A7.2) : `react_call_legend` avec Panam chez le siège NON ACTIF — tour 4 du siège 1, son
// Rockn Rockerboy attaque au pas `react`, la demande `react` ouverte au siège 0 qui défend ; panam-palmer-strength-
// through-family (« During your turn, you may Call a Legend for free ») contrôlée par le siège 0 est au terrain,
// et rien n'est prêt à payer au siège 0 (Legends dépensées, pas d'Eddie) : l'appel coûte son coût NORMAL
// (`call_cost` rend le coût imprimé quand `state.active_seat != seat`, gestures.rs) — refusé (11.1.2) et absent de
// l'offre ; au tour du siège 0 il serait gratuit (cas `panam` du vecteur d'appel, call-vector.php). Si la
// condition de siège actif était mal lue, l'appel serait gratuit : offert et accepté sans rien payer.
$panamRivalTurn = $base;
$panamRivalTurn['turn'] = 4;
$panamRivalTurn['activeSeat'] = 1;
$panamRivalTurn['attack'] = ['attacker' => 's1-m90', 'target' => null, 'step' => 'react', 'chosen' => []];
$panamRivalTurn['request'] = ['seat' => 0, 'kind' => 'react'];
$panamRivalTurn['seats'][0]['zones']['field'] = [
    $card(0, 's0-m50', 'panam-palmer-strength-through-family', 'ready'),
];
foreach ($panamRivalTurn['seats'][0]['zones']['legends'] as &$legend) {
    $legend['state'] = 'spent';
}
unset($legend);
$panamRivalTurn['seats'][0]['zones']['eddies'] = [];

// Review 3.25, lot 3 (A7.2) : le même état avec UNE Eddie prête au siège 0 — l'appel est accepté et PAIE le coût
// normal (1 €$, l'Eddie dépensée) ; gratuit, il ne paierait rien.
$panamRivalTurnPaid = $panamRivalTurn;
$eddie = array_shift($panamRivalTurnPaid['seats'][0]['zones']['deck']);
$eddie['state'] = 'ready';
$panamRivalTurnPaid['seats'][0]['zones']['eddies'] = [$eddie];

$cases = [
    'main' => [$main, null, [
        [0, 'end_react_step'],
        [1, 'end_react_step:s1-m90'],
        [1, 'pass_turn'],
        [1, 'react_call_legend'],
        [1, 'react_call_legend:s1-l9'],
        [1, 'react_call_legend:s1-l1'],
        [1, 'block'],
        [1, 'block:s1-m95'],
        [1, 'block:s1-m91'],
        [1, 'block:s1-m90'],
        [1, 'block:s1-m96'],
        [1, 'block:s9-x'],
        [1, 'react_play_program'],
        [1, 'react_play_program:s1-m90'],
        [1, 'react_play_program:s1-m96,s1-m97'],
        [1, 'react_play_program:s1-m97'],
        [1, 'react_play_program:s1-m96'],
        [1, 'react_activate:s1-l1,l0'],
        [1, 'end_react_step'],
    ]],
    'unit' => [$unit, null, [
        [1, 'end_react_step'],
        [1, 'block:s1-m95'],
    ]],
    'targeted' => [$targeted, null, [
        [1, 'block:s1-m95'],
    ]],
    'called' => [$called, null, [
        [1, 'react_call_legend:s1-l2'],
    ]],
    'broke' => [$broke, null, [
        [1, 'react_call_legend:s1-l1'],
        [1, 'react_play_program:s1-m96'],
    ]],
    'given' => [$given, null, [
        [1, 'block:s1-m91'],
    ]],
    'quick-activated' => [$quickActivated, null, [
        [1, 'react_activate:s1-l1,l0'],
        [1, 'end_react_step'],
    ]],
    'mt0d12' => [$mt0d12, null, [
        [1, 'block:s1-m95'],
        [1, 'end_react_step'],
    ]],
    'mt0d12-cred' => [$mt0d12Cred, null, [
        [1, 'block:s1-m95'],
        [1, 'block:s1-m91'],
        [1, 'end_react_step'],
    ]],
    'heard' => [$heard, null, [
        [1, 'block:s1-m95'],
    ]],
    'heard-spent' => [$heardSpent, null, [
        [1, 'block:s1-m95'],
    ]],
    'next-program' => [$nextProgram, null, [
        [1, 'react_play_program:s1-m98'],
    ]],
    'next-program-short' => [$nextProgramShort, null, [
        [1, 'react_play_program:s1-m98'],
    ]],
    'panam-rival-turn' => [$panamRivalTurn, null, [
        [0, 'react_call_legend:s0-l1'],
        [0, 'react_call_legend:s0-l3'],
    ]],
    'panam-rival-turn-paid' => [$panamRivalTurnPaid, null, [
        [0, 'react_call_legend:s0-l1'],
    ]],
];

$out = [];
foreach ($cases as $name => [$payload, $offerNotPorted, $answers]) {
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $case = ['state' => $json, 'offer' => ParityBodies::offer($referee->offer($state)), 'answers' => []];
    if (null !== $offerNotPorted) {
        $case['offerNotPorted'] = $offerNotPorted;
    }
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

/*
 * La suite d'un Program {Quick} joué en réaction (review 3.21, point 5) : la réponse `react_play_program:s1-m96`
 * acceptée sur l'état `main`, puis chaque pas de la résolution de son texte jusqu'à la reprise de la React Step,
 * rendus par le moteur PHP et relus par `tests/react.rs`. Le texte de Detonate (« Defeat a rival Gear with power 2
 * or less ») n'a aucune cible sur le terrain du siège 0 : l'instruction est passée `no_choice`, la carte tenue
 * va au trash (`finish_effect`) et la demande `react` rouvre (`resume_react_step`). Une forme à part, que la
 * boucle ci-dessus ignore : `state`, la réponse acceptée, puis les pas chaînés (`state` d'entrée, `result`).
 */
$referee = static fn (GameState $state): Referee => Referee::for($state, null, $cards, $cards->abilities());
$suite = GameState::fromArray($main);
$answer = $referee($suite)->answer($suite, 1, 'react_play_program:s1-m96');
$out['program-suite'] = [
    'state' => ParityBodies::json($suite->toArray()),
    'answer' => [
        'seat' => 1,
        'action' => 'react_play_program:s1-m96',
        'result' => ParityBodies::answered($answer, ParityBodies::json($answer->state->toArray())),
    ],
    'advances' => [],
];
$suite = $answer->state;
while (null !== ($step = $referee($suite)->advance($suite))) {
    $out['program-suite']['advances'][] = [
        'state' => ParityBodies::json($suite->toArray()),
        'result' => ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
    $suite = $step->state;
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
