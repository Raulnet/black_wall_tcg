<?php

/*
 * Le vecteur PHP de `play_unit` (cyberpunk E11/3.7) : les verdicts de réponses refusées et le résultat de réponses
 * acceptées à la demande `main_phase`, rendus par le moteur PHP tel qu'il est (`Engine\Referee`, composé comme le
 * harnais de parité compose une partie mesurée) sur deux états écrits à la main, relu par
 * `native/cyberpunk/tests/play_unit.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/play-unit-vector.php \
 *       > native/cyberpunk/tests/turn/play-unit-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`), passé au tour 3 du siège 0, la Main Phase
 * ouverte : `main` a deux Eddies prêtes (`s0-m02`, `s0-m03`) et la Legend face cachée `s0-l3` prête, soit 3 €$
 * payables ; `broke` n'a que `s0-l3` ; `octant` est `main` dont la première carte de la main est Octant, qui
 * imprime « Play this Unit for -1 €$ for each … » — son coût changée est lu par `ProgramCost::of()`, servi
 * depuis la fiche 3.25. S'y ajoutent, servis depuis la fiche 3.25 et comparés à l'octet : `maxtac-heavy`
 * (« for each of a Rival's Units », compté par `Counting::count()` — trois Units rivales au terrain, payé 4),
 * `trauma-team` (« for each Unit in your trash » — deux Units au trash, payé 4), `octant-gigs` (deux Gigs
 * amicaux de valeur 8+ qui comptent, payé 5) et `octant-floor` (huit Gigs 8+ : le brut descend sous 1, le
 * plancher `minimum` de `ProgramCost::changed()` mord — rendu 1). Aucun fichier de `Game/` n'est modifié.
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
$broke = $base;
$main = $base;
$deck = $main['seats'][0]['zones']['deck'];
$eddies = array_map(static fn (array $card): array => ['state' => 'ready'] + $card, array_splice($deck, 0, 2));
$main['seats'][0]['zones']['deck'] = $deck;
$main['seats'][0]['zones']['eddies'] = array_map(
    static fn (array $card): array => array_merge($card, ['state' => 'ready']),
    $eddies,
);
// Octant en tête de main : « Play this Unit for -1 €$ for each … », le coût changé lu par `ProgramCost::of()`
// (fiche 3.25) — servi depuis elle, rendu par le PHP et comparé à l'octet.
$octant = $main;
$octant['seats'][0]['zones']['hand'][0]['card'] = 'octant';

/** Une carte d'un état écrit à la main. */
$card = static fn (string $id, string $slug, int $owner, bool $faceUp, ?string $state, ?string $to = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => false,
    'equippedTo' => $to,
];
/** Un dé d'un état écrit à la main. */
$die = static fn (int $owner, string $shape, int $value): array => ['owner' => $owner, 'shape' => $shape, 'value' => $value];
/** L'état avec `$count` Eddies prêtes prises dans le deck du siège 0. */
$withEddies = static function (array $state, int $count): array {
    $deck = $state['seats'][0]['zones']['deck'];
    $taken = array_splice($deck, 0, $count);
    $state['seats'][0]['zones']['deck'] = $deck;
    $state['seats'][0]['zones']['eddies'] = array_map(
        static fn (array $card): array => array_merge($card, ['state' => 'ready']),
        $taken,
    );

    return $state;
};

// MaxTac Heavy (`s0-m41`, 7 €$) : « Play this Unit for -1 €$ for each of a Rival's Units, to a minimum of 1 €$
// » — trois Units du rival au terrain comptent (`Counting::count()` sur `forEach.owner: rival`, fiche 3.25) :
// payé 4, payable de trois Eddies prêtes et de `s0-l3`.
$maxtacHeavy = $withEddies($base, 3);
$maxtacHeavy['seats'][0]['zones']['hand'][] = $card('s0-m41', 'maxtac-heavy', 0, false, null);
$maxtacHeavy['seats'][1]['zones']['field'] = [
    $card('s1-m41', 'rockn-rockerboy', 1, true, 'ready'),
    $card('s1-m42', 'psycho-squad', 1, true, 'ready'),
    $card('s1-m43', 'corpo-security', 1, true, 'ready'),
];
// Trauma Team Operatives (`s0-m42`, 6 €$) : « for each Unit in your trash » (`forEach.zone: trash`, compté par
// `Counting::count()`) — deux Units au trash du siège 0 comptent : payé 4.
$traumaTeam = $withEddies($base, 3);
$traumaTeam['seats'][0]['zones']['hand'][] = $card('s0-m42', 'trauma-team-operatives', 0, false, null);
$traumaTeam['seats'][0]['zones']['trash'] = [
    $card('s0-m43', 'corpo-security', 0, false, null),
    $card('s0-m44', 'maxtac-av', 0, false, null),
];
// Octant (`s0-m41`) avec deux Gigs amicaux de valeur 8+ qui comptent (`ProgramCost::gigsBy()`) : payé 5,
// payable de quatre Eddies prêtes et de `s0-l3`.
$octantGigs = $withEddies($base, 4);
$octantGigs['seats'][0]['zones']['hand'][] = $card('s0-m41', 'octant', 0, false, null);
$octantGigs['seats'][0]['zones']['gig'] = [$die(0, 'd8', 8), $die(0, 'd10', 9)];
// Octant avec huit Gigs amicaux 8+ : le brut descend sous 1 (7 - 8 = -1), le plancher `minimum` de
// `ProgramCost::changed()` mord — rendu 1, payable de la seule Legend `s0-l3` (fiche 3.25).
$octantFloor = $broke;
$octantFloor['seats'][0]['zones']['hand'][] = $card('s0-m41', 'octant', 0, false, null);
$octantFloor['seats'][0]['zones']['gig'] = [
    $die(0, 'd8', 8), $die(0, 'd10', 8), $die(0, 'd10', 9), $die(0, 'd12', 8),
    $die(0, 'd12', 9), $die(0, 'd20', 8), $die(0, 'd20', 9), $die(0, 'd20', 10),
];

$cases = [
    'main' => [$main, [
        [1, 'play_unit:s0-m01'],
        [0, 'play_unit'],
        [0, 'play_unit:s0-m01,s0-m04'],
        [0, 'play_unit:s0-m05'],
        [0, 'play_unit:s1-m01'],
        [0, 'play_unit:s0-m19'],
        [0, 'play_unit:s0-m34'],
        [0, 'play_unit:s0-m09'],
        [0, 'play_unit:s0-m01'],
        [0, 'play_unit:s0-m04'],
    ]],
    'broke' => [$broke, [
        [0, 'play_unit:s0-m01'],
    ]],
    'octant' => [$octant, [
        [0, 'play_unit:s0-m01'],
    ]],
    'maxtac-heavy' => [$maxtacHeavy, [
        [0, 'play_unit:s0-m41'],
    ]],
    'trauma-team' => [$traumaTeam, [
        [0, 'play_unit:s0-m42'],
    ]],
    'octant-gigs' => [$octantGigs, [
        [0, 'play_unit:s0-m41'],
    ]],
    'octant-floor' => [$octantFloor, [
        [0, 'play_unit:s0-m41'],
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
