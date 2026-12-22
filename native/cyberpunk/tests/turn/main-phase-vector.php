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
use App\Plugin\CyberpunkTCG\Game\Chance\DrawList;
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

// — Review 4.1 (P2) : l'état du contrat `pass_turn` (tests/pass_turn_contract.rs), son offre rendue ici —
// plus recopiée à la main dans le test Rust. L'état est celui de `main_phase()` du contrat : le fichier suivi
// tel quel (graine nulle comprise), tour 3, phase `main`, la demande ouverte, la première carte de la main
// posée au terrain.
$contract = json_decode((string) file_get_contents(__DIR__ . '/../states/setup-first-turn.json'), true, 512, JSON_THROW_ON_ERROR);
$contract['turn'] = 3;
$contract['phase'] = 'main';
$contract['phaseStep'] = null;
$contract['request'] = ['seat' => 0, 'kind' => 'main_phase'];
$posed = $contract['seats'][0]['zones']['hand'][0];
$contract['seats'][0]['zones']['field'] = [$posed];
$contract['seats'][0]['zones']['hand'] = array_slice($contract['seats'][0]['zones']['hand'], 1);
$cases['pass-turn-contract-offre'] = $contract;

// — Review 4.1 (P1) : le BALAYAGE des cartes du corpus absentes des neuf listes. La liste des absentes est
// CALCULÉE ici (jamais recopiée) : chaque carte de `native/cyberpunk/data/cards.json` dont le nom complet
// (name + subname) n'apparaît dans aucune ligne des neuf fichiers de `Resources/Decks/`. Chaque absente est
// posée là où son type le permet, une fois par place : en main avec assez d'€$ pour être jouée (Unit, Gear,
// Program), au terrain (Unit), équipée à une Unit amie (Gear), au Legends area face cachée puis face visible
// (Legend) — chaque état avec le siège actif en `main_phase`, une Unit rivale au terrain et un Gig rival pour
// que les cibles existent. Si la lecture Rust d'une de leurs lignes est plus étroite que celle du PHP,
// l'offre ENTIÈRE rend 501 : le test Rust assert (servies, non servies) == (N, 0).
$corpus = json_decode((string) file_get_contents(__DIR__ . '/../../data/cards.json'), true, 512, JSON_THROW_ON_ERROR);
$listed = [];
foreach (glob(__DIR__ . '/../../../../src/Plugin/CyberpunkTCG/Resources/Decks/*.txt') as $file) {
    foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
        $line = trim($line);
        if ('' === $line || str_starts_with($line, '#') || str_starts_with($line, '//')) {
            continue;
        }
        if (1 === preg_match('/^\d+\s+(.+)$/', $line, $m)) {
            $listed[trim($m[1])] = true;
        }
    }
}
$absent = [];
foreach ($corpus['cards'] as $entry) {
    $printed = $entry['printed'];
    $full = $printed['name'] . (null !== ($printed['subname'] ?? null) ? ': ' . $printed['subname'] : '');
    if (!isset($listed[$full])) {
        $absent[] = $printed;
    }
}

/** L'état du balayage : zones vidées, la demande `main_phase` du siège 0, une Unit rivale et un Gig rival. */
$sweep = static function () use ($blank, $card, $die): array {
    $state = $blank();
    $state['seats'][1]['zones']['field'] = [$card('s1-x90', 'corpo-security', 1, 'ready')];
    $state['seats'][1]['zones']['gig'] = [$die(1, 'd6', 4)];

    return $state;
};

$balayage = ['absentes' => count($absent), 'cas' => []];
foreach ($absent as $printed) {
    $slug = $printed['slug'];
    $type = $printed['card_type'];
    $cost = $printed['cost'] ?? 0;
    $poses = match ($type) {
        'Unit' => ['main', 'terrain'],
        'Gear' => ['main', 'equipee'],
        'Legend' => ['face-cachee', 'face-visible'],
        'Program' => ['main'],
        default => throw new LogicException("type inattendu : $type ($slug)"),
    };
    foreach ($poses as $pose) {
        $state = $sweep();
        $id = 's0-x01';
        switch ($pose) {
            case 'main':
                $state['seats'][0]['zones']['hand'] = [$card($id, $slug, 0, null, false)];
                if ('Gear' === $type) {
                    // un porteur amy pour que le Gear soit offert
                    $state['seats'][0]['zones']['field'] = [$card('s0-x91', 'corpo-security', 0, 'ready')];
                }
                $takeEddies($state, 0, $cost);
                break;
            case 'terrain':
                $state['seats'][0]['zones']['field'] = [$card($id, $slug, 0, 'ready')];
                break;
            case 'equipee':
                $state['seats'][0]['zones']['field'] = [
                    $card('s0-x91', 'corpo-security', 0, 'ready'),
                    $card($id, $slug, 0, null, true, false, 's0-x91'),
                ];
                break;
            case 'face-cachee':
                $state['seats'][0]['zones']['legends'] = [$card($id, $slug, 0, 'ready', false)];
                $takeEddies($state, 0, 1); // l'appel coûte 1 $€
                break;
            case 'face-visible':
                $state['seats'][0]['zones']['legends'] = [$card($id, $slug, 0, 'ready')];
                break;
        }
        $name = "balayage-$slug-$pose";
        $balayage['cas'][$name] = ['state' => $state, 'carte' => $slug, 'pose' => $pose];
    }
}

$out = [];
// P2 : l'état du contrat `pass_turn` a sa graine NULLE — le référé se compose sur une déclaration vide
// (DrawList), comme le corps `declared` du contrat ; l'offre ne tire jamais.
$contractState = GameState::fromArray($cases['pass-turn-contract-offre']);
$contractReferee = Referee::for($contractState, new DrawList([]), $cards, $cards->abilities());
$contractOffer = $contractReferee->offer($contractState);
$out['pass-turn-contract-offre'] = [
    'state' => ParityBodies::json($contractState->toArray()),
    'offer' => null === $contractOffer ? null : ParityBodies::offer($contractOffer),
];
unset($cases['pass-turn-contract-offre']);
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
foreach ($balayage['cas'] as $name => $case) {
    $state = GameState::fromArray($case['state']);
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $offer = $referee->offer($state);
    $balayage['cas'][$name] = [
        'state' => ParityBodies::json($state->toArray()),
        'offer' => null === $offer ? null : ParityBodies::offer($offer),
        'carte' => $case['carte'],
        'pose' => $case['pose'],
    ];
}
$out['balayage'] = $balayage;

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
