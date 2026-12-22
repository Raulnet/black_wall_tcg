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
 * Rust, la fiche nommée, il n'en reste aucune dans ce vecteur. S'y ajoutent, servis depuis la fiche 3.25 et
 * comparés à l'octet : `carnage-gigs` (deux Gigs amicaux 8+ qui comptent, payé 4), `nocturne-fixer-empty` et
 * `nocturne-fixer-full` (Nocturne Op55 N1, « If your fixer area is empty, play this Program for 1 €$ » : coût
 * FIXÉ à 1 l'area vide, imprimé 3 l'area pleine), `we-gotta-live-not-held` (la condition « at least 2 more
 * Gigs » non tenue — un Gig rival de plus seulement —, payé l'imprimé 5), `next-program-twice` (DEUX effets
 * « your next Program » cumulés, la somme des réductions tenue au minimum du nœud) et `next-program-rival`
 * (un effet contrôlé par l'autre siège, filtré — pas de réduction). Chaque Program accepté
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
/** Un effet à durée « your next Program » écrit à la main (fiche 3.25) : contrôleur, source, montant compté. */
$nextProgramEffect = static fn (int $controller, array $source, int $amount): array => [
    'source' => $source, 'controller' => $controller, 'line' => 0, 'at' => 'effects.0', 'cards' => [],
    'amount' => $amount, 'duration' => 'this_turn', 'while' => null, 'turn' => 3,
];

// Carnage at the Colosseum (`s0-m41`, 6 €$) avec deux Gigs amicaux de valeur 8+ qui comptent
// (`ProgramCost::gigsBy()`) : payé 4, payable de trois Eddies prêtes et de `s0-l3` (fiche 3.25).
$carnageGigs = $withEddies($base, 3);
$carnageGigs['seats'][0]['zones']['hand'][] = $card('s0-m41', 'carnage-at-the-colosseum', 0, false, null);
$carnageGigs['seats'][0]['zones']['gig'] = [$die(0, 'd8', 8), $die(0, 'd10', 9)];
// Nocturne Op55 N1 (`s0-m41`, 3 €$) : « If your fixer area is empty, play this Program for 1 €$. » — l'area
// fixer du siège 0 est VIDE, la condition tient et le coût est FIXÉ à 1 (`amount.value`, early-return de
// `ProgramCost::changed()`), payable de la seule Legend `s0-l3` (fiche 3.25).
$nocturneEmpty = $broke;
$nocturneEmpty['seats'][0]['zones']['hand'][] = $card('s0-m41', 'nocturne-op55-n1', 0, false, null);
$nocturneEmpty['seats'][0]['zones']['fixer'] = [];
// Le même Program, l'area fixer NON vide (les six dés du suivi) : la condition ne tient pas, le coût reste
// l'imprimé 3 — payable de deux Eddies prêtes et de `s0-l3`.
$nocturneFull = $main;
$nocturneFull['seats'][0]['zones']['hand'][] = $card('s0-m41', 'nocturne-op55-n1', 0, false, null);
// We Gotta Live Together (`s0-m41`, 5 €$) : « If a Rival controls at least 2 more Gigs than you, play this
// Program for 3 €$. » — le rival ne contrôle qu'UN Gig de plus (la margin 2 ne tient pas) : payé l'imprimé 5,
// payable de quatre Eddies prêtes et de `s0-l3` (fiche 3.25).
$weGottaLiveNotHeld = $withEddies($base, 4);
$weGottaLiveNotHeld['seats'][0]['zones']['hand'][] = $card('s0-m41', 'we-gotta-live-together', 0, false, null);
$weGottaLiveNotHeld['seats'][1]['zones']['gig'] = [$die(1, 'd4', 3)];
// DEUX effets « your next Program » cumulés (deux activations de la L0 d'Alt Cunningham, réductions comptées
// à la résolution : -2 et -3) : Wild in the Streets (`s0-m41`, 5 €$) est joué avec la SOMME des réductions,
// tenue au minimum du nœud — 5 - 5 = 0, rendu 1, payable de la seule Legend `s0-l3` (`Gestures::playCost()`,
// fiche 3.25) ; les deux effets sont dépensés par le Program joué (`Gestures::played()`).
$nextProgramTwice = $broke;
$nextProgramTwice['seats'][0]['zones']['hand'][] = $card('s0-m41', 'wild-in-the-streets', 0, false, null);
$nextProgramTwice['seats'][0]['zones']['legends'][0]['card'] = 'alt-cunningham-soulkiller-architect';
$nextProgramTwice['seats'][0]['zones']['legends'][0]['faceUp'] = true;
$nextProgramTwice['seats'][0]['zones']['legends'][0]['state'] = 'spent';
$altSource = ['id' => 's0-l1', 'card' => 'alt-cunningham-soulkiller-architect', 'owner' => 0, 'seat' => 0,
    'zone' => 'legends', 'faceUp' => true, 'power' => null];
$nextProgramTwice['effects']['lasting'][] = $nextProgramEffect(0, $altSource, -2);
$nextProgramTwice['effects']['lasting'][] = $nextProgramEffect(0, $altSource, -3);
// Un effet « your next Program » contrôlé par l'AUTRE siège (source `s1-l1`, l'Alt Cunningham du siège 1) :
// filtré dans `Gestures::next()`, Take Control (`s0-m37`, 2 €$) paie l'imprimé — refusé, payable de la seule
$nextProgramRival = $broke;
$nextProgramRival['seats'][1]['zones']['legends'][0]['faceUp'] = true;
$nextProgramRival['seats'][1]['zones']['legends'][0]['state'] = 'spent';
$rivalSource = ['id' => 's1-l1', 'card' => 'alt-cunningham-soulkiller-architect', 'owner' => 1, 'seat' => 1,
    'zone' => 'legends', 'faceUp' => true, 'power' => null];
$nextProgramRival['effects']['lasting'][] = $nextProgramEffect(1, $rivalSource, -1);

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
    'carnage-gigs' => [$carnageGigs, [
        [0, 'play_program:s0-m41'],
    ]],
    'nocturne-fixer-empty' => [$nocturneEmpty, [
        [0, 'play_program:s0-m41'],
    ]],
    'nocturne-fixer-full' => [$nocturneFull, [
        [0, 'play_program:s0-m41'],
    ]],
    'we-gotta-live-not-held' => [$weGottaLiveNotHeld, [
        [0, 'play_program:s0-m41'],
    ]],
    'next-program-twice' => [$nextProgramTwice, [
        [0, 'play_program:s0-m41'],
    ]],
    'next-program-rival' => [$nextProgramRival, [
        [0, 'play_program:s0-m37'],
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
