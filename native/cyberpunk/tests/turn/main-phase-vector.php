<?php

/*
 * Le vecteur PHP de l'offre de la Main Phase (cyberpunk E11/4.1) : ce que `Engine\Referee::offer()` rend sur des
 * états écrits à la main — les cas de l'inventaire D.1 de la fiche, cartes réelles du corpus et contre-cas compris —,
 * relu à l'octet par `native/cyberpunk/tests/main_phase_vector.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/main-phase-vector.php \
 *       > native/cyberpunk/tests/turn/main-phase-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`), passé au tour 3, la demande `main_phase`
 * du siège 0 ouverte, les zones de jeu vidées puis remplies par le cas. Les identités posées à la main sont hors de
 * celles du deck (`s0-m9x`, `s1-m9x`, `s0-l9x`) ; une carte mise dans l'Eddies area y est prélevée dans le deck,
 * comme une vente le fait. Chaque cas ne porte que la clef `offer` : l'offre entière rendue par le PHP, comparée à
 * l'octet — les assertions du test Rust épinglent en plus, cas par cas, l'action qui doit y figurer ou n'y figurer
 * pas. Aucun fichier de `Game/` n'est modifié.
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
$base['activeSeat'] = 0;
$base['phase'] = 'main';
$base['phaseStep'] = null;
$base['attack'] = null;
$base['request'] = ['seat' => 0, 'kind' => 'main_phase'];
$card = static fn (string $id, string $slug, int $owner, ?string $state, bool $faceUp = true, bool $lag = false, ?string $to = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => $lag,
    'equippedTo' => $to,
];
$die = static fn (int $owner, string $shape, int $value): array => ['owner' => $owner, 'shape' => $shape, 'value' => $value];

/** Une carte prélevée dans le deck du siège, posée prête dans son Eddies area — ce que `Pay` dépense en premier. */
$takeEddies = static function (array &$state, int $seat, int $count): void {
    $taken = array_splice($state['seats'][$seat]['zones']['deck'], 0, $count);
    foreach ($taken as &$eddie) {
        $eddie['state'] = 'ready';
        $eddie['faceUp'] = true;
    }
    unset($eddie);
    $state['seats'][$seat]['zones']['eddies'] = [...$state['seats'][$seat]['zones']['eddies'], ...$taken];
};

/** L'état nu : zones de jeu vidées, Legends et Gig areas du cas, la demande `main_phase` du siège 0 ouverte. */
$blank = static function () use ($base): array {
    $state = $base;
    foreach ([0, 1] as $seat) {
        foreach (['hand', 'field', 'legends', 'eddies', 'trash', 'removed', 'gig'] as $zone) {
            $state['seats'][$seat]['zones'][$zone] = [];
        }
    }

    return $state;
};

$cases = [];

// — `sell_for_turn` : la Sell Tag discrimine, une vente déjà faite lève tout —

$sell = $blank();
$sell['seats'][0]['zones']['hand'] = [
    $card('s0-m90', 'take-control', 0, null, false),   // Program, Sell Tag
    $card('s0-m91', 'corpo-security', 0, null, false),  // Unit, sans Sell Tag
];
$cases['sell-corpo-sans-tag'] = $sell;

$sold = $sell;
$sold['seats'][0]['soldThisTurn'] = 's0-m90';
$cases['sell-deja-fait'] = $sold;

// — `call_legend` gratuit : Panam chez soi (vecteur `call`, cas `panam`), chez le RIVAL ici —
// La Legend face cachée est DÉPENSÉE : elle ne peut pas payer son propre appel (5.7.2), et sans Panam chez soi
// le 1 €$ ne se paie pas (0 €$ à l'Eddies area).
$panamRival = $blank();
$panamRival['seats'][0]['zones']['legends'] = [$card('s0-l1', 'hanako-arasaka-daughter-of-the-emperor', 0, 'spent', false)];
$panamRival['seats'][1]['zones']['field'] = [$card('s1-m50', 'panam-palmer-strength-through-family', 1, 'ready')];
$cases['call-panam-rival'] = $panamRival;

// — `play_gear` : ni le Gear équipé, ni la Legend face cachée, ni une Unit du rival ne sont porteurs —

$gear = $blank();
$gear['seats'][0]['zones']['hand'] = [$card('s0-m90', 'mantis-blades', 0, null, false)];
$gear['seats'][0]['zones']['field'] = [
    $card('s0-m91', 'animals-wrecker', 0, 'ready'),
    $card('s0-m92', 'riot-shield', 0, null, true, false, 's0-m91'), // équipé : pas un porteur
];
$gear['seats'][0]['zones']['legends'] = [
    $card('s0-l1', 'kerry-eurodyne-axe-attitude-audience', 0, 'ready'),   // face visible : porteur
    $card('s0-l2', 'padre-man-of-the-cross', 0, 'spent', false),          // face cachée : pas un porteur
];
$gear['seats'][1]['zones']['field'] = [$card('s1-m90', 'corpo-security', 1, 'spent')]; // du rival : pas un porteur
$takeEddies($gear, 0, 1); // 1 €$ : le coût 1 de Mantis Blades se paie
$cases['gear-porteurs-discrimines'] = $gear;

// — `play_program` à coût changé : les Gigs amis 8+ comptent, ceux du rival non, la borne 7 non plus —

$carnage = $blank();
$carnage['seats'][0]['zones']['hand'] = [$card('s0-m90', 'carnage-at-the-colosseum', 0, null, false)];
$carnage['seats'][0]['zones']['gig'] = [$die(0, 'd20', 8), $die(0, 'd12', 9)];
$takeEddies($carnage, 0, 4); // 4 €$ : 6 − 2 = 4 se paie
$cases['carnage-gigs-amis'] = $carnage;

$carnageRival = $carnage;
$carnageRival['seats'][0]['zones']['gig'] = [];
$carnageRival['seats'][1]['zones']['gig'] = [$die(1, 'd20', 8), $die(1, 'd12', 9)];
$cases['carnage-gigs-rival'] = $carnageRival;

$carnageBorne = $carnage;
$carnageBorne['seats'][0]['zones']['gig'] = [$die(0, 'd20', 7), $die(0, 'd12', 8)]; // un seul 8+ : 6 − 1 = 5 > 4
$cases['carnage-borne-7'] = $carnageBorne;

// — `go_solo` : V: Streetkid paie lui-même comprise, Riot Shield du rival ajoute 2 €$, chez soi rien —
// Riot Shield n'applique sa ligne « Rivals must pay +2 €$ to use {Go Solo} » qu'ÉQUIPÉ : c'est une ligne héritée
// (bearer `equipped_card`, 4.11.3), portée par son porteur — un Gear équipé à rien n'a aucune ligne active
// (`Persistents::active()`, `holder()`). Le porteur est une Unit du camp visé.
$goSolo = static function (int $eddies, array $field0 = [], array $field1 = []) use ($blank, $card, $takeEddies): array {
    $state = $blank();
    $state['seats'][0]['zones']['legends'] = [$card('s0-l1', 'v-streetkid', 0, 'ready')]; // 5 €$, {Go Solo}
    $state['seats'][0]['zones']['field'] = $field0;
    $state['seats'][1]['zones']['field'] = $field1;
    $takeEddies($state, 0, $eddies);

    return $state;
};
$riotRival = static fn (): array => [
    $card('s1-m90', 'corpo-security', 1, 'ready'),
    $card('s1-m91', 'riot-shield', 1, null, true, false, 's1-m90'), // équipée à l'Unit du rival
];
$riotHome = static fn (): array => [
    $card('s0-m90', 'animals-wrecker', 0, 'ready'),
    $card('s0-m91', 'riot-shield', 0, null, true, false, 's0-m90'), // équipée à une Unit de soi
];
$cases['go-solo-v-5'] = $goSolo(4); // 4 Eddies + V elle-même (1 $€$, Sell Tag) = 5 : offert
$cases['go-solo-riot-rival-5'] = $goSolo(4, [], $riotRival()); // 5 + 2 = 7 > 5 : non offert
$cases['go-solo-riot-rival-7'] = $goSolo(6, [], $riotRival()); // 7 payable : offert
$cases['go-solo-riot-chez-soi'] = $goSolo(4, $riotHome()); // le contrôleur est soi : aucun effet

$sansKeyword = $blank();
$sansKeyword['seats'][0]['zones']['legends'] = [$card('s0-l1', 'padre-man-of-the-cross', 0, 'ready')]; // sans {Go Solo}
$takeEddies($sansKeyword, 0, 5);
$cases['go-solo-sans-keyword'] = $sansKeyword;

// — `go_solo` réduit par l'option 2 de Nocturne OP55-N1 : l'effet à durée nomme la Legend, ou une autre —

$nocturne = static function (array $cards) use ($goSolo): array {
    $state = $goSolo(2); // 2 Eddies + V elle-même = 3 €$
    $state['effects']['lasting'][] = [
        'source' => [
            'id' => 's0-m90', 'card' => 'nocturne-op55-n1', 'owner' => 0,
            'seat' => 0, 'zone' => 'trash', 'faceUp' => true, 'power' => null,
        ],
        'controller' => 0, 'line' => 0, 'at' => 'effects.0.options.2.effects.0', 'cards' => $cards,
        'amount' => null, 'duration' => 'this_turn', 'while' => null, 'turn' => 3,
    ];

    return $state;
};
$cases['nocturne-o2-nomme'] = $nocturne(['s0-l1']); // 5 − 2 = 3 (min 1) : offert
$autre = $nocturne(['s0-l2']);
$autre['seats'][0]['zones']['legends'][] = $card('s0-l2', 'padre-man-of-the-cross', 0, 'ready');
$cases['nocturne-o2-autre-legende'] = $autre; // l'effet nomme une autre Legend : 5 > 3, non offert

$out = [];
foreach ($cases as $name => $payload) {
    $state = GameState::fromArray($payload);
    $json = ParityBodies::json($state->toArray());
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $offer = $referee->offer($state);
    $out[$name] = [
        'state' => $json,
        'offer' => null === $offer ? null : ParityBodies::offer($offer),
    ];
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
