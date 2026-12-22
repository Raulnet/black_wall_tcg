<?php

/*
 * Le vecteur PHP de l'activation d'un effet (cyberpunk E11/3.28) : ce que le moteur PHP rend (`Engine\Referee`,
 * composé comme le harnais de parité) sur des états écrits à la main — les refus d'`activate` et de
 * `react_activate`, les activations acceptées (coûts payés dans l'ordre imprimé, carte dépensée, déclencheurs
 * `spend` entendus, effet ouvert aussitôt), et l'offre de la demande `react` quand une ligne {Quick} activée y a
 * sa place. Relu par `native/cyberpunk/tests/activate_vector.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/activate-vector.php \
 *       > native/cyberpunk/tests/activate-vector.json
 *
 * Les états partent du tour 1 suivi (`tests/states/setup-first-turn.json`), passé au tour 3. La Main Phase du
 * siège 0 porte au terrain la carte du cas, face visible et prête sauf mention ; la React Step du siège 1 suit
 * l'attaque de `s0-m90` au pas `react`, comme le vecteur de la 3.13. Les identités des cartes posées à la main
 * sont hors de celles du deck (`s0-m9x`, `s1-m9x`), et une carte mise dans l'Eddies area y est prélevée dans le
 * deck, comme une vente le fait. Une réponse marquée `notPorted` (ou une offre marquée `offerNotPorted`) est
 * rendue « non porté » par le Rust, la fiche nommée.
 *
 * Les cas servis : les refus (8.14 carte absente ou face cachée, arité, un Gear dont le porteur n'est pas dans la
 * même zone ; 10.18 pas de ligne activée ; 8.14 ligne non exécutée, wired-reaver ; 10.19.2 carte dépensée, ou le
 * porteur d'un Gear dépensé ; 8.14.1 Lag, ou le porteur d'un Gear en Lag ; 11.1.2 coût non payable, johnny-silverhand
 * et son « This effect costs -1 €$ for each friendly Gig with 8+ value » compté à zéro ; 11.30.1.2 hors du field et
 * du Legends area, ou un Gear du Legends area équipé à une Legend face cachée ; 11.30.1 pas de ligne {Quick}), et
 * les activations acceptées — kerry-eurodyne (dépense
 * d'elle-même, {Spend} seul), kerry entendue par zetatech-faceplate équipé (le déclencheur `spend` pend),
 * overwatch-panam-s-gift héritée de son porteur (1 €$ payé d'abord, le porteur dépensé avec elle, ADR 0559),
 * alt-cunningham (ligne sans rôle à choisir), judy-braindance et judy-nothing-to-doubt, river-ward en réaction
 * depuis le field puis depuis le Legends area (ADR 0801), overwatch depuis le Legends area (ADR 0810) — et
 * l'offre de `react` qui offre `react_activate` quand la ligne {Quick} est jugée acceptée.
 *
 * Le contrôle de validité lit les cibles depuis la fiche 3.20 (`EffectOffer::possible()`, réutilisé) : une
 * instruction seule qui ne trouve aucune pièce à choisir rend le refus 10.20.1 (dexter-deshawn, alt-cunningham L1,
 * goro-takemura en réaction), une qui en trouve rend l'activation acceptée (johnny-silverhand, ses Gigs 8+ comptés
 * dans le coût). Le cas `kerry-controlled-not-owned` épingle la lecture contrôleur/propriétaire : une carte
 * possédée par le rival mais tenue dans la zone du siège qui répond s'active depuis CETTE zone
 * (`GameState::controllerOf()`, jamais le propriétaire), la source de l'effet ouvert portant `owner` = le
 * propriétaire de la carte.
 * Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;

$cards = AbilityCharacteristics::inPlugin(dirname(__DIR__, 3) . '/src/Plugin/CyberpunkTCG', SetupCampaign::CORPUS);
$base = json_decode((string) file_get_contents(__DIR__ . '/states/setup-first-turn.json'), true, 512, JSON_THROW_ON_ERROR);
$base['seed'] = 7;
$base['turn'] = 3;
$base['activeSeat'] = 0;
$base['phase'] = 'main';
$base['phaseStep'] = null;
$base['attack'] = null;
$card = static fn (string $id, string $slug, int $owner, ?string $state, bool $faceUp = true, bool $lag = false, ?string $to = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => $lag,
    'equippedTo' => $to,
];
$die = static fn (int $owner, string $shape, int $value): array => ['owner' => $owner, 'shape' => $shape, 'value' => $value];

/** Une carte prélevée dans le deck du siège, posée prête dans son Eddies area — ce que `Pay` dépense en premier. */
$takeEddies = static function (array &$state, int $seat, array $ranks): void {
    rsort($ranks);
    foreach ($ranks as $rank) {
        $taken = array_splice($state['seats'][$seat]['zones']['deck'], $rank, 1)[0];
        $state['seats'][$seat]['zones']['eddies'][] = ['state' => 'ready'] + $taken;
    }
};

/** La Main Phase du siège 0 : les zones de jeu vidées, le terrain, l'Eddies area et le Gig area par le cas. */
$main = static function (array $field, array $eddieRanks = [], array $gig = [], bool $broke = false) use ($base, $card, $takeEddies): array {
    $state = $base;
    $state['request'] = ['seat' => 0, 'kind' => 'main_phase'];
    foreach ([0, 1] as $seat) {
        foreach (['hand', 'field', 'eddies', 'trash', 'removed'] as $zone) {
            $state['seats'][$seat]['zones'][$zone] = [];
        }
    }
    // Les Legends du siège 0 : face cachées et dépensées, sauf la dernière, prête à payer face cachée.
    foreach ($state['seats'][0]['zones']['legends'] as &$legend) {
        $legend['faceUp'] = false;
        $legend['state'] = 'spent';
    }
    unset($legend);
    if (!$broke) {
        $state['seats'][0]['zones']['legends'][2]['state'] = 'ready'; // padre-man-of-the-cross paie, face cachée
    }
    $state['seats'][0]['zones']['field'] = $field;
    $state['seats'][0]['zones']['gig'] = $gig;
    $takeEddies($state, 0, $eddieRanks);

    return $state;
};

/** La React Step du siège 1 : l'attaque de `s0-m90` au pas `react`, le terrain et le Legends area par le cas. */
$react = static function (array $field, array $legends, array $eddieRanks = []) use ($base, $card, $takeEddies): array {
    $state = $base;
    $state['request'] = ['seat' => 1, 'kind' => 'react'];
    $state['attack'] = ['attacker' => 's0-m90', 'target' => null, 'step' => 'react', 'chosen' => []];
    foreach ([0, 1] as $seat) {
        foreach (['hand', 'field', 'eddies', 'trash', 'removed'] as $zone) {
            $state['seats'][$seat]['zones'][$zone] = [];
        }
    }
    $state['seats'][0]['zones']['field'] = [$card('s0-m90', 'animals-wrecker', 0, 'spent')];
    $state['seats'][1]['zones']['hand'] = [$card('s1-m96', 'detonate', 1, null, false)];
    $state['seats'][1]['zones']['field'] = $field;
    $state['seats'][1]['zones']['legends'] = $legends;
    $takeEddies($state, 1, $eddieRanks);

    return $state;
};

$cases = [];

// — Les refus d'`activate`, servis —

$cases['refused-not-friendly'] = [$main([$card('s0-m91', 'corpo-security', 0, 'ready', false)]), null, [
    [0, 'activate:s0-m91,l0'],
    [0, 'activate:s0-m91'],
    [0, 'activate'],
]];
$cases['refused-no-line'] = [$main([$card('s0-m91', 'corpo-security', 0, 'ready')]), null, [
    [0, 'activate:s0-m91,l0'],
    [0, 'activate:s0-m91,x'],
]];
$cases['refused-coverage'] = [$main([$card('s0-m91', 'wired-reaver', 0, 'ready')]), null, [
    [0, 'activate:s0-m91,l0'],
]];
$cases['refused-spent'] = [$main([$card('s0-m91', 'kerry-eurodyne-the-last-rockerboy', 0, 'spent')]), null, [
    [0, 'activate:s0-m91,l0'],
]];
$cases['refused-lag'] = [$main([$card('s0-m91', 'kerry-eurodyne-the-last-rockerboy', 0, 'ready', true, true)]), null, [
    [0, 'activate:s0-m91,l0'],
]];
$cases['refused-shortfall'] = [$main([$card('s0-m91', 'goro-takemura-vengeful-bodyguard', 0, 'ready')], broke: true), null, [
    [0, 'activate:s0-m91,l0'],
]];
// Un Gear du field dont le porteur n'y est pas : pas une carte amie (8.14), le PHP le refuse.
$cases['refused-gear-holder-elsewhere'] = [$main(
    [$card('s0-m91', 'overwatch-panam-s-gift', 0, 'ready', true, false, 's0-l3')],
    eddieRanks: [0],
), null, [
    [0, 'activate:s0-m91,l1'],
]];
// Le dépensé d'un Gear est son porteur (11.19.1, ADR 0559) : porteur dépensé ou en Lag, le Gear prêt, le PHP refuse.
$cases['refused-gear-holder-spent'] = [$main(
    [
        $card('s0-m91', 'panam-palmer-nomad-cavalry', 0, 'spent'),
        $card('s0-m92', 'overwatch-panam-s-gift', 0, 'ready', true, false, 's0-m91'),
    ],
    eddieRanks: [0],
), null, [
    [0, 'activate:s0-m92,l1'],
]];
$cases['refused-gear-holder-lag'] = [$main(
    [
        $card('s0-m91', 'panam-palmer-nomad-cavalry', 0, 'ready', true, true),
        $card('s0-m92', 'overwatch-panam-s-gift', 0, 'ready', true, false, 's0-m91'),
    ],
    eddieRanks: [0],
), null, [
    [0, 'activate:s0-m92,l1'],
]];

// — Le contrôle de validité lit les cibles (fiche 3.20 réutilisée) : aucune pièce à choisir, le refus 10.20.1 —

$cases['refused-invalid'] = [$main([$card('s0-m91', 'dexter-deshawn-off-the-grid', 0, 'ready')]), null, [
    [0, 'activate:s0-m91,l2'],
]];
$cases['alt-cunningham-l1'] = [$main([$card('s0-m91', 'alt-cunningham-soulkiller-architect', 0, 'ready')]), null, [
    [0, 'activate:s0-m91,l1'],
]];

// — Les activations acceptées, comparées à l'octet —

$cases['kerry'] = [$main([$card('s0-m91', 'kerry-eurodyne-the-last-rockerboy', 0, 'ready')]), null, [
    [0, 'activate:s0-m91,l0'],
    // `Designation::indexOf()` lit `l00` comme 0, mais `Offer::judge()` n'accepte que l'identifiant de l'offre :
    // refus générique de la demande, mot pour mot (review 3.28, remarque 1).
    [0, 'activate:s0-m91,l00'],
]];
$cases['kerry-heard-spent'] = [$main([
    $card('s0-m91', 'kerry-eurodyne-the-last-rockerboy', 0, 'ready'),
    $card('s0-m92', 'zetatech-faceplate', 0, 'ready', true, false, 's0-m91'),
]), null, [
    [0, 'activate:s0-m91,l0'],
]];
$cases['overwatch'] = [$main(
    [
        $card('s0-m91', 'panam-palmer-nomad-cavalry', 0, 'ready'),
        $card('s0-m92', 'overwatch-panam-s-gift', 0, 'ready', true, false, 's0-m91'),
    ],
    eddieRanks: [0],
), null, [
    [0, 'activate:s0-m92,l1'],
]];
$cases['alt-cunningham'] = [$main([$card('s0-m91', 'alt-cunningham-soulkiller-architect', 0, 'ready')]), null, [
    [0, 'activate:s0-m91,l0'],
]];
$cases['judy-braindance'] = [$main([$card('s0-m91', 'judy-a-lvarez-braindance-maestro', 0, 'ready')]), null, [
    [0, 'activate:s0-m91,l1'],
]];
$cases['judy-nothing-to-doubt'] = [$main(
    [$card('s0-m91', 'judy-a-lvarez-nothing-to-doubt', 0, 'ready')],
    eddieRanks: [0],
), null, [
    [0, 'activate:s0-m91,l0'],
]];

// — Le changement de coût de johnny-silverhand, compté sur les Gigs —

$cases['johnny-refused-shortfall'] = [$main(
    [$card('s0-m91', 'johnny-silverhand-rocking-renegade', 0, 'ready')],
    broke: true,
), null, [
    [0, 'activate:s0-m91,l0'],
]];
$cases['johnny-accepted'] = [$main(
    [$card('s0-m91', 'johnny-silverhand-rocking-renegade', 0, 'ready')],
    eddieRanks: [0, 1],
    gig: [$die(0, 'd20', 8), $die(0, 'd12', 9)],
), null, [
    [0, 'activate:s0-m91,l0'],
]];
// Le contrôleur n'est pas le propriétaire : une carte du rival tenue dans la zone du siège qui répond s'active
// depuis CETTE zone, la source de l'effet ouvert portant owner = le propriétaire de la carte.
$cases['kerry-controlled-not-owned'] = [$main([
    $card('s0-m91', 'kerry-eurodyne-the-last-rockerboy', 1, 'ready'),
]), null, [
    [0, 'activate:s0-m91,l0'],
]];

// — `react_activate` : les refus servis —

$cases['react-refused-zone'] = [$react([], $base['seats'][1]['zones']['legends']), null, [
    [1, 'react_activate:s1-m96,l0'],
]];
$cases['react-refused-not-quick'] = [$react(
    [$card('s1-m91', 'kerry-eurodyne-the-last-rockerboy', 1, 'ready')],
    $base['seats'][1]['zones']['legends'],
), null, [
    [1, 'react_activate:s1-m91,l0'],
]];
// Un Gear du Legends area équipé à une Legend face cachée : hors du zonage (11.30.1.2), le PHP le refuse.
$cases['react-refused-holder-face-down'] = [$react(
    [],
    [
        $card('s1-l1', 'hanako-arasaka-daughter-of-the-emperor', 1, 'ready', false),
        $card('s1-l2', 'overwatch-panam-s-gift', 1, 'ready', true, false, 's1-l1'),
    ],
    eddieRanks: [0],
), null, [
    [1, 'react_activate:s1-l2,l1'],
]];

// — `react_activate` accepté : le field, puis le Legends area (ADR 0801, ADR 0810) —

$cases['react-river-ward-field'] = [$react(
    [$card('s1-m91', 'river-ward-detective-on-the-hunt', 1, 'ready')],
    $base['seats'][1]['zones']['legends'],
), null, [
    [1, 'react_activate:s1-m91,l0'],
    // Même trou pour `react_activate` : `l00` lu comme 0, refus générique de la demande `react` (review 3.28).
    [1, 'react_activate:s1-m91,l00'],
]];
$cases['react-river-ward-legends'] = [$react(
    [],
    [$card('s1-l1', 'river-ward-detective-on-the-hunt', 1, 'ready')],
), null, [
    [1, 'react_activate:s1-l1,l0'],
]];
$cases['react-overwatch-legends'] = [$react(
    [],
    [
        $card('s1-l1', 'panam-palmer-nomad-cavalry', 1, 'ready'),
        $card('s1-l2', 'overwatch-panam-s-gift', 1, 'ready', true, false, 's1-l1'),
    ],
    eddieRanks: [0],
), null, [
    [1, 'react_activate:s1-l2,l1'],
]];

// — L'offre de `react` avec une ligne {Quick} activée : servie quand le jugement la sert, « non portée » sinon —

$cases['react-offer-river-ward'] = [$react(
    [$card('s1-m91', 'river-ward-detective-on-the-hunt', 1, 'ready')],
    $base['seats'][1]['zones']['legends'],
), null, [
    [1, 'react_activate:s1-m91,l0'],
    [1, 'end_react_step'],
]];
$cases['react-goro-refused'] = [$react(
    [$card('s1-m91', 'goro-takemura-vengeful-bodyguard', 1, 'ready')],
    $base['seats'][1]['zones']['legends'],
    eddieRanks: [0],
), null, [
    [1, 'react_activate:s1-m91,l0'],
]];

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

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
