<?php

/*
 * Le vecteur PHP déclaré des effets persistants (cyberpunk E11/3.25) : les branches que le harnais de parité ne
 * rencontre pas — occurrence nulle, aveu nommé — rendues par le moteur PHP tel qu'il est (`Engine\Referee`, composé
 * comme le harnais compose une partie mesurée) sur des états écrits à la main, relues par
 * `native/cyberpunk/tests/persistent_vector.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/persistent-vector.php \
 *       > native/cyberpunk/tests/persistent-vector.json
 *
 * Chaque cas DISCRIMINE : casser la lecture portée fait changer le rendu. Les états partent du tour 1 suivi
 * (`tests/states/setup-first-turn.json`), passé au tour 3 du siège 0. Quatorze cas :
 *
 * - `johnny-corpo` / `johnny-defender` : `Gestures::winsFight()` (johnny-silverhand-never-stop-fighting, « This Unit
 *   wins all fights against CORPO Units ») contre sandayu-oda-hanako-s-guardian (classifications Arasaka/Corpo) —
 *   l'attaquant puis le défenseur ; powers égales (8 contre 8), le vainqueur ne doit son salut qu'à la lecture ;
 * - `royce-gears` : `PersistentPower::modifiers()` et son « for each » (royce-psycho-on-the-edge, +2 par Gear
 *   équipé) — deux Gears équipés (kiroshi-optics, tetratronic-rippler, 1 de power imprimée chacun) : sans le « for
 *   each », 8 contre 8 font perdre les deux, avec lui royce gagne ;
 * - `riot-toll` : `Persistents::useCost()` et son péage (riot-shield équipé à une Unit du rival, « Rivals must pay
 *   +2 €$ to use {Go Solo} ») — go_solo d'Adam Smasher (9 $€ imprimés) payé 11 ;
 * - `nocturne-minimum` : la LECTURE de l'effet à durée par `useCost()` (nocturne-op55-n1, « A friendly Legend may
 *   use {Go Solo} for -2 €, to a minimum of 1$€ », nœud `effects.0.options.2.effects.0` nommant royce) — go_solo de
 *   royce (6 $€ imprimés) payé 4. Ce cas ne prouve PAS le plancher : 6 − 2 = 4 reste au-dessus du minimum 1, la
 *   formule sans plancher rendrait le même 4 (review 3.25, A2) ;
 * - `nocturne-floor-bites` : le plancher `minimum` de `useCost()` qui MORD (review 3.25, A2.1) — trois effets à
 *   durée de nocturne empilés nommant royce (6) : 6 → 4 → 2 → (3e) brut 0 < plancher min(2, 1) = 1 → payé 1 au
 *   lieu de 0 ;
 * - `nocturne-floor-held` : le plancher tenu à une itération où le payé est DÉJÀ au minimum (review 3.25, A2.2) —
 *   quatre effets empilés : 6 → 4 → 2 → 1 → (4e) brut −1, le payé reste 1, il ne descend pas sous ce qu'il était ;
 * - `toll-and-nocturne` : péage ET effet à durée combinés (review 3.25, A6.1) — riot-shield du rival (+2) puis
 *   nocturne (−2) sur adam-smasher (9) : 9 + 2 = 11 puis 11 − 2 = 9 payé ;
 * - `toll-nocturne-order` : l'ORDRE « péage puis plancher » (review 3.25, A6.1) — riot-shield du rival (+2) et
 *   quatre nocturne empilés sur royce (6) : 8 → 6 → 4 → 2 → 1 payé ; l'ordre inverse (effets puis péage) rendrait
 *   3, le cas discrimine donc l'ordre, que `toll-and-nocturne` ne discrimine pas (9 dans les deux ordres) ;
 * - `own-shield-no-toll` : le riot-shield du siège QUI PAIE (review 3.25, A6.2) — équipé à une Unit du siège 0,
 *   `useMore()` exige `seat !== controller` : pas de péage, go_solo de royce (6) sous un nocturne payé 4, pas 6 ;
 * - `adrenaline-held` : `Persistents::had()` (adrenaline-converter, « this Unit has {Adrenaline} ») dont la
 *   condition est TENUE (le rival contrôle 2 Gigs de plus) — l'attaque de l'Unit à Lag est acceptée ;
 * - `we-gotta-live` : la branche « coût fixé » de `ProgramCost::of()` (we-gotta-live-together, « play this Program
 *   for 3$€ », condition « a Rival controls at least 2 more Gigs than you » tenue) — le Program payé 3, payable
 *   de 3 ;
 * - `use-writes-lasting` : la chaîne `use` → `use_cost`, maillon ÉCRITURE (demande de rebase) — le `use` de
 *   nocturne-op55-n1 (option 2, nœud `effects.0.options.2.effects.0`) résout avec royce déjà liée : le pas rendu
 *   montre l'effet à durée ÉCRIT (`effects.lasting`, royce nommée, `amount` nul, révélé `used`) ;
 * - `use-chained-go-solo` : la chaîne, maillon LECTURE — l'état d'entrée est la sortie du cas précédent rendue par
 *   le PHP (le script rend `use-writes-lasting`, récupère l'état moved et le fait avancer par le PHP jusqu'à la
 *   demande `main_phase`, la résolution du Program se terminant d'abord) : le go_solo de royce y est payé 4
 *   (6 − 2), payable exactement 4 — sans l'effet écrit par le cas précédent, le coût 6 dépasserait le payable et
 *   la réponse serait refusée.
 *
 * Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;

$cards = AbilityCharacteristics::inPlugin(__DIR__ . '/../../../src/Plugin/CyberpunkTCG', SetupCampaign::CORPUS);
$base = json_decode((string) file_get_contents(__DIR__ . '/states/setup-first-turn.json'), true, 512, JSON_THROW_ON_ERROR);
$base['seed'] = 7;
$base['turn'] = 3;
$base['phase'] = 'main';
$base['phaseStep'] = null;

/** Une carte d'un état écrit à la main. */
$card = static fn (string $id, string $slug, int $owner, bool $faceUp, ?string $state, bool $lag = false, ?string $to = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => $lag,
    'equippedTo' => $to,
];
/** Un dé d'un état écrit à la main. */
$die = static fn (int $owner, string $shape, int $value): array => ['owner' => $owner, 'shape' => $shape, 'value' => $value];
/** Des Eddies prêtes prises dans le deck du siège 0. */
$eddies = static function (array $state, int $count): array {
    $taken = array_splice($state['seats'][0]['zones']['deck'], 0, $count);
    foreach ($taken as &$eddie) {
        $eddie['state'] = 'ready';
        $eddie['faceUp'] = true;
    }
    unset($eddie);
    $state['seats'][0]['zones']['eddies'] = $taken;

    return $state;
};
/** Un Program tenu par ses effets : sa source est dans aucune zone (4.14.2, Held) — seat et zone null. */
$held = static fn (string $id, string $slug): array => [
    'id' => $id, 'card' => $slug, 'owner' => 0, 'seat' => null, 'zone' => null, 'faceUp' => true, 'power' => null,
];
/** Un effet en résolution : sa source, sa ligne, son déclencheur éventuel et ce que son événement a lié. */
$effect = static fn (int $id, array $source, int $line = 0): array => [
    'id' => $id, 'controller' => 0, 'source' => $source, 'line' => $line,
    'trigger' => null, 'node' => null, 'bound' => [],
];
/** Un état dont l'effet `$effect` résout au nœud `$next`, avec les liaisons `$done` déjà prises. */
$resolving = static fn (array $state, array $effect, string $next, array $done = []): array => array_merge(
    $state,
    ['effects' => array_merge($state['effects'], [
        'sequence' => $effect['id'],
        'resolving' => ['effect' => $effect, 'next' => $next, 'done' => $done],
        'resolver' => $effect['controller'],
    ])],
);
/** Une liaison écrite à la main, sur le patron des réponses du siège. */
$binding = static fn (string $at, array $cards = [], array $dice = [], ?int $amount = null, ?int $option = null): array => [
    'at' => $at, 'cards' => $cards, 'dice' => $dice, 'seats' => [], 'amount' => $amount, 'option' => $option,
];
/** L'effet à durée de nocturne-op55-n1 nommant `$legend` (« use {Go Solo} for -2 €$, to a minimum of 1 €$ »). */
$nocturneLasting = static fn (string $legend, string $source = 's0-m95'): array => [
    'source' => ['id' => $source, 'card' => 'nocturne-op55-n1', 'owner' => 0, 'seat' => 0, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0.options.2.effects.0', 'cards' => [$legend], 'amount' => null,
    'duration' => 'this_turn', 'while' => null, 'turn' => 3,
];

// ---- Les cas du pas `fight` (avancés par `advance`) ----

$fight = $base;
$fight['request'] = null;
$fight['attack'] = ['attacker' => 's0-m90', 'target' => 's1-m90', 'step' => 'fight', 'chosen' => []];
$fight['seats'][0]['zones']['hand'] = [];
$fight['seats'][1]['zones']['hand'] = [];

// johnny (8) attaquant contre sandayu (8, Arasaka/Corpo) : winsFight() le fait gagner à powers égales.
$johnnyCorpo = $fight;
$johnnyCorpo['seats'][0]['zones']['field'] = [$card('s0-m90', 'johnny-silverhand-never-stop-fighting', 0, true, 'spent')];
$johnnyCorpo['seats'][1]['zones']['field'] = [$card('s1-m90', 'sandayu-oda-hanako-s-guardian', 1, true, 'spent')];

// sandayu (8) attaquant contre johnny (8, défenseur) : winsFight() lu pour le défenseur (le `loses` de Fight::lost()).
$johnnyDefender = $fight;
$johnnyDefender['seats'][0]['zones']['field'] = [$card('s0-m90', 'sandayu-oda-hanako-s-guardian', 0, true, 'spent')];
$johnnyDefender['seats'][1]['zones']['field'] = [$card('s1-m90', 'johnny-silverhand-never-stop-fighting', 1, true, 'spent')];

// royce (6) portant deux Gears d'1 de power : le « for each » ajoute 2 par Gear — 12 contre 8, sans lui 8 contre 8.
$royceGears = $fight;
$royceGears['seats'][0]['zones']['field'] = [
    $card('s0-m90', 'royce-psycho-on-the-edge', 0, true, 'spent'),
    $card('s0-m93', 'kiroshi-optics', 0, true, null, false, 's0-m90'),
    $card('s0-m94', 'tetratronic-rippler', 0, true, null, false, 's0-m90'),
];
$royceGears['seats'][1]['zones']['field'] = [$card('s1-m90', 'rockn-rockerboy', 1, true, 'spent')];

// ---- Les cas de réponses (demande `main_phase` du siège 0) ----

$main = $base;
$main['request'] = ['seat' => 0, 'kind' => 'main_phase'];
$main['seats'][0]['zones']['hand'] = [];
$main['seats'][1]['zones']['hand'] = [];
$main['seats'][0]['zones']['field'] = [];
$main['seats'][1]['zones']['field'] = [];
$main['seats'][0]['zones']['legends'] = [];
$main['seats'][1]['zones']['legends'] = [];
$main['seats'][0]['zones']['gig'] = [];
$main['seats'][1]['zones']['gig'] = [];

// Riot Shield équipé à une Unit du rival : le péage +2 s'applique au go_solo d'Adam Smasher (9 $+2 = 11, payable 11).
$riotToll = $eddies($main, 10);
$riotToll['seats'][0]['zones']['legends'] = [$card('s0-l5', 'adam-smasher-ender-of-legends', 0, true, 'ready')];
$riotToll['seats'][1]['zones']['field'] = [
    $card('s1-m90', 'psycho-squad', 1, true, 'ready'),
    $card('s1-m91', 'riot-shield', 1, true, null, false, 's1-m90'),
];

// L'effet à durée de nocturne-op55-n1 nommant royce : « use {Go Solo} for -2€, to a minimum of 1€ » — 6 $-2 = 4.
// Ce cas prouve la LECTURE de l'effet à durée, PAS le plancher : 4 reste au-dessus du minimum 1, une formule sans
// plancher rendrait le même 4 (review 3.25, A2 — le plancher est prouvé par nocturne-floor-bites et
// nocturne-floor-held).
$nocturneMinimum = $eddies($main, 4);
$nocturneMinimum['seats'][0]['zones']['legends'] = [$card('s0-l2', 'royce-psycho-on-the-edge', 0, true, 'ready')];
$nocturneMinimum['effects']['lasting'][] = [
    'source' => ['id' => 's0-m95', 'card' => 'nocturne-op55-n1', 'owner' => 0, 'seat' => 0, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => 0, 'line' => 0, 'at' => 'effects.0.options.2.effects.0', 'cards' => ['s0-l2'], 'amount' => null,
    'duration' => 'this_turn', 'while' => null, 'turn' => 3,
];

// Adrenaline Converter équipé à Emergency Atlus (Lag), condition TENUE (2 Gigs rivaux contre 0) : {Adrenaline} eu,
// le Lag est levé, l'attaque est acceptée.
$adrenalineHeld = $main;
$adrenalineHeld['seats'][0]['zones']['field'] = [
    $card('s0-m90', 'animals-wrecker', 0, true, 'ready'),
    $card('s0-m91', 'emergency-atlus', 0, true, 'ready', true),
    $card('s0-m92', 'adrenaline-converter', 0, true, null, false, 's0-m91'),
];
$adrenalineHeld['seats'][1]['zones']['field'] = [
    $card('s1-m90', 'rockn-rockerboy', 1, true, 'spent'),
    $card('s1-m91', 'psycho-squad', 1, true, 'ready'),
];
$adrenalineHeld['seats'][1]['zones']['gig'] = [$die(1, 'd4', 3), $die(1, 'd6', 5)];

// we-gotta-live-together en main, condition TENUE (2 Gigs rivaux contre 0) : le coût est FIXÉ à 3, payable de 3.
$weGottaLive = $eddies($main, 3);
$weGottaLive['seats'][0]['zones']['hand'] = [$card('s0-m60', 'we-gotta-live-together', 0, false, null)];
$weGottaLive['seats'][1]['zones']['gig'] = [$die(1, 'd4', 3), $die(1, 'd6', 5)];

// A2.1 — le plancher MORD : trois effets à durée de nocturne empilés nommant royce (6) — 6 → 4 → 2 → (3e) brut 0,
// plancher min(2, 1) = 1 → payé 1 au lieu de 0. Sans le plancher, le brut 0 serait payé.
$floorBites = $eddies($main, 2);
$floorBites['seats'][0]['zones']['legends'] = [$card('s0-l2', 'royce-psycho-on-the-edge', 0, true, 'ready')];
foreach ([1, 2, 3] as $stack) {
    $floorBites['effects']['lasting'][] = $nocturneLasting('s0-l2');
}

// A2.2 — le payé DÉJÀ au minimum reste ce qu'il était : quatre effets empilés — 6 → 4 → 2 → 1 → (4e) brut −1,
// max(min(1, 1), −1) = 1 : la réduction ne descend pas sous le payé courant. Le cas strict (un coût imprimée déjà
// sous le minimum) est inatteignable : aucune Legend à {Go Solo} ne coûte moins de 5 et le seul péage est +2.
$floorHeld = $eddies($main, 2);
$floorHeld['seats'][0]['zones']['legends'] = [$card('s0-l2', 'royce-psycho-on-the-edge', 0, true, 'ready')];
foreach ([1, 2, 3, 4] as $stack) {
    $floorHeld['effects']['lasting'][] = $nocturneLasting('s0-l2');
}

// A6.1 — péage ET effet à durée combinés : riot-shield du rival (+2) puis nocturne (−2) sur adam-smasher (9) —
// 9 + 2 = 11 puis 11 − 2 = 9 payé. L'ordre ne change pas ce résultat (9 dans les deux ordres) : c'est le cas
// suivant qui le discrimine.
$tollAndNocturne = $eddies($main, 9);
$tollAndNocturne['seats'][0]['zones']['legends'] = [$card('s0-l5', 'adam-smasher-ender-of-legends', 0, true, 'ready')];
$tollAndNocturne['seats'][1]['zones']['field'] = [
    $card('s1-m90', 'psycho-squad', 1, true, 'ready'),
    $card('s1-m91', 'riot-shield', 1, true, null, false, 's1-m90'),
];
$tollAndNocturne['effects']['lasting'][] = $nocturneLasting('s0-l5');

// A6.1 — l'ORDRE « péage puis plancher » : riot-shield du rival (+2) et quatre nocturne empilés sur royce (6) —
// 8 → 6 → 4 → 2 → (4e) brut 0 < plancher 1 → payé 1. L'ordre inverse (les effets d'abord, le péage ensuite)
// rendrait 6 → 4 → 2 → 1 → 1 puis +2 = 3 : le cas échoue si l'ordre est cassé.
$tollNocturneOrder = $eddies($main, 2);
$tollNocturneOrder['seats'][0]['zones']['legends'] = [$card('s0-l2', 'royce-psycho-on-the-edge', 0, true, 'ready')];
$tollNocturneOrder['seats'][1]['zones']['field'] = [
    $card('s1-m90', 'psycho-squad', 1, true, 'ready'),
    $card('s1-m91', 'riot-shield', 1, true, null, false, 's1-m90'),
];
foreach ([1, 2, 3, 4] as $stack) {
    $tollNocturneOrder['effects']['lasting'][] = $nocturneLasting('s0-l2');
}

// A6.2 — le riot-shield du siège QUI PAIE : équipé à une Unit du siège 0, `useMore()` exige seat !== controller —
// pas de péage. go_solo de royce (6) sous un nocturne seul : payé 4, pas 6 (+2 −2).
$ownShieldNoToll = $eddies($main, 4);
$ownShieldNoToll['seats'][0]['zones']['legends'] = [$card('s0-l2', 'royce-psycho-on-the-edge', 0, true, 'ready')];
$ownShieldNoToll['seats'][0]['zones']['field'] = [
    $card('s0-m90', 'psycho-squad', 0, true, 'ready'),
    $card('s0-m91', 'riot-shield', 0, true, null, false, 's0-m90'),
];
$ownShieldNoToll['effects']['lasting'][] = $nocturneLasting('s0-l2');

// Chaîne `use` → `use_cost` (demande de rebase), maillon ÉCRITURE — le `use` de nocturne-op55-n1 (option 2 choisie,
// « may » appliqué, royce liée au rôle `actor`) résout : le pas rendu écrit l'effet à durée (royce nommée, amount
// nul) et le montre sous `used`.
$useAt = 'effects.0.options.2.effects.0';
$useWrites = $main;
$useWrites['request'] = null;
$useWrites['seats'][0]['zones']['legends'] = [$card('s0-l2', 'royce-psycho-on-the-edge', 0, true, 'ready')];
$useWrites = $eddies($useWrites, 3);
$useWrites = $resolving($useWrites, $effect(1, $held('s0-m95', 'nocturne-op55-n1')), $useAt, [
    $binding('effects.0', [], [], null, 2),
    $binding($useAt . '.modality'),
    $binding($useAt . '.actor', ['s0-l2']),
]);

$advances = [
    'johnny-corpo' => $johnnyCorpo,
    'johnny-defender' => $johnnyDefender,
    'royce-gears' => $royceGears,
    'use-writes-lasting' => $useWrites,
];
$answers = [
    'riot-toll' => [$riotToll, [[0, 'go_solo:s0-l5']]],
    'nocturne-minimum' => [$nocturneMinimum, [[0, 'go_solo:s0-l2']]],
    'nocturne-floor-bites' => [$floorBites, [[0, 'go_solo:s0-l2']]],
    'nocturne-floor-held' => [$floorHeld, [[0, 'go_solo:s0-l2']]],
    'toll-and-nocturne' => [$tollAndNocturne, [[0, 'go_solo:s0-l5']]],
    'toll-nocturne-order' => [$tollNocturneOrder, [[0, 'go_solo:s0-l2']]],
    'own-shield-no-toll' => [$ownShieldNoToll, [[0, 'go_solo:s0-l2']]],
    'adrenaline-held' => [$adrenalineHeld, [[0, 'attack:s0-m91,s1-gig']]],
    'we-gotta-live' => [$weGottaLive, [[0, 'play_program:s0-m60']]],
];

// Chaîne, maillon LECTURE — l'état d'entrée de `use-chained-go-solo` est la SORTIE rendue par le PHP du cas
// `use-writes-lasting` : le script rend ce cas, récupère l'état moved et le fait avancer par le PHP jusqu'à la
// demande `main_phase` (la résolution du Program se termine d'abord : le nocturne part au trash, puis la main
// phase s'ouvre) — un go_solo ne se répond que sur une demande ouverte. L'effet à durée écrit par le premier cas
// est dans cet état, et le go_solo de royce y est payé au coût changé.
$chained = GameState::fromArray($useWrites);
$chainedReferee = Referee::for($chained, null, $cards, $cards->abilities());
$first = $chainedReferee->advance($chained) ?? throw new LogicException('use-writes-lasting : aucun pas pris');
$moved = $first->state;
for ($kept = 0; $kept < 10 && null === $moved->toArray()['request']; $kept++) {
    $chainedReferee = Referee::for($moved, null, $cards, $cards->abilities());
    $moved = ($chainedReferee->advance($moved) ?? throw new LogicException('la chaîne ne rend pas la main phase'))->state;
}
null === $moved->toArray()['request'] && throw new LogicException('la chaîne ne rend pas la main phase');
$answers['use-chained-go-solo'] = [$moved->toArray(), [[0, 'go_solo:s0-l2']]];

$out = [];
foreach ($advances as $name => $payload) {
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $step = $referee->advance($state) ?? throw new LogicException("$name : aucun pas pris");
    $out[$name] = [
        'state' => $json,
        'advance' => ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
}
foreach ($answers as $name => [$payload, $asks]) {
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $case = ['state' => $json, 'answers' => []];
    foreach ($asks as [$seat, $action]) {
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
