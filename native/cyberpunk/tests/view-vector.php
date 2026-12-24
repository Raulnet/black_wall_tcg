<?php

/*
 * Le vecteur PHP de la vue d'un siège (cyberpunk E12/2.4), pour ce que le corpus de l'export n'exerce pas : une carte
 * que nomme un effet, partie dans une zone que le siège ne voit pas (la source d'une demande, d'un effet en attente,
 * différé ou suspendu, une carte liée, remplacée ou dite d'une première fois), le corps d'une attaque absent du field,
 * un coût `null` en main, les quatre fins, et une demande dont l'offre lève ; pour le plateau (E12/2.5), {Go Solo}, chaque
 * durée d'un montant, un vol réduit, et une attaque dont un corps n'a pas de power. Relu par `view_vector.rs`.
 *
 *   docker compose exec -T php php native/cyberpunk/tests/view-vector.php > native/cyberpunk/tests/view-vector.json
 *
 * Chaque état part d'un état enregistré, dont les cartes nommées sont déplacées à la main vers la main ou le dessous du
 * deck de leur propriétaire. Les clefs sont celles que la route `view` sert, écrites par les classes de la projection
 * dans l'ordre de `CyberpunkProjection::project()`, sans les textes qu'elle y ajoute. Aucun fichier de `Game/` ni de
 * `Service/GameSetup/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkAwaiting;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkBoard;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatReadings;

$cards = new CyberpunkCards();

$json = static fn (string $path): array => json_decode(
    (string) file_get_contents(__DIR__ . '/' . $path),
    true,
    512,
    JSON_THROW_ON_ERROR,
);

/** Le point nommé d'une fixture de l'e2e. */
$point = static function (string $fixture, string $name) use ($json): array {
    foreach ($json('../../../tests/js/e2e/fixtures/' . $fixture . '.json')['record']['points'] as $point) {
        if ($name === $point['name']) {
            return $point['state'];
        }
    }

    throw new LogicException(sprintf('No point %s in %s.', $name, $fixture));
};

/** L'état avec ces cartes à la fin de la zone `$to` de leur siège, telles que cette zone les tient, et rien équipé à elles. */
$moved = static function (array $payload, array $ids, string $to): array {
    foreach ($payload['seats'] as $index => $seat) {
        $gone = [];
        foreach (['hand', 'deck', 'field', 'legends', 'eddies', 'trash', 'removed'] as $zone) {
            $kept = [];
            foreach ($seat['zones'][$zone] as $card) {
                if (in_array($card['id'], $ids, true)) {
                    $gone[] = [
                        ...$card,
                        'faceUp' => 'trash' === $to, 'state' => null, 'lag' => false, 'equippedTo' => null,
                    ];
                    continue;
                }
                $kept[] = in_array($card['equippedTo'], $ids, true) ? [...$card, 'equippedTo' => null] : $card;
            }
            $payload['seats'][$index]['zones'][$zone] = $kept;
        }
        array_push($payload['seats'][$index]['zones'][$to], ...$gone);
    }

    return $payload;
};

/** Toute carte que les effets de cet état nomment. */
$named = static function (array $payload): array {
    $ids = [];
    array_walk_recursive($payload['effects'], static function (mixed $value) use (&$ids): void {
        if (is_string($value) && 1 === preg_match('/^s[01]-[a-z]\d+$/', $value)) {
            $ids[$value] = $value;
        }
    });

    return array_values($ids);
};

$served = static function (GameState $state, ?int $viewer) use ($cards): array {
    $abilities = $cards->abilities();
    $offer = LegalActions::offer($state, $cards->reader(), $abilities);
    $awaiting = CyberpunkAwaiting::of(
        $offer?->toArray()['request'],
        $state,
        $viewer,
        $cards->corpus(),
        $offer,
        $abilities,
    );
    unset($awaiting['effect']['arrivals']);
    $masked = null === $viewer ? $state->toArray() : CyberpunkSeatMask::state($state, $viewer, $abilities);
    $board = CyberpunkBoard::of($state, $cards->reader(), $abilities);
    $readings = CyberpunkSeatReadings::of($state, $viewer, $masked, $cards);

    return [
        'masked' => null !== $viewer,
        'viewer' => $viewer,
        'turn' => $state->turn,
        'phase' => $state->phase?->value,
        'firstPlayer' => $state->firstPlayer,
        'activeSeat' => $state->activeSeat,
        'awaiting' => $awaiting,
        'board' => null === $viewer ? $board : CyberpunkSeatMask::board($board, $state, $viewer, $abilities),
        'costs' => $readings['costs'],
        'result' => $readings['result'],
        'state' => $masked,
    ];
};

$states = [];

// La source d'une demande d'effet, dans la main de son joueur puis au dessous de son deck.
$target = $point('cyberpunk-effects', 'gig-target');
$source = $target['effects']['resolving']['effect']['source']['id'];
$states['asked-source-in-hand'] = $moved($target, [$source], 'hand');
$states['asked-source-in-deck'] = $moved($target, [$source], 'deck');

// Une demande que l'état n'explique plus : son offre lève, et l'état n'a pas de vue.
$offers = $json('effects-vector.json')['offer'];
$number = json_decode($offers['offer-choose-number']['state'], true, 512, JSON_THROW_ON_ERROR);
$number['effects']['resolving']['done'] = [];
$states['offer-raises'] = $number;

// Une React Step dont l'attaquant n'est plus au field : nommé par son identité.
$react = $point('cyberpunk-turn', 'react');
$states['attacker-away'] = $moved($react, [$react['attack']['attacker']], 'trash');

// Ce que chaque liste des effets nomme, au dessous d'un deck : personne ne le voit.
$holds = $json('conditions-vector.json')['holds'];
$replacements = $json('replacements-vector.json')['advance'];
foreach ([
    'lasting' => $json('states/lasting-while.json'),
    'pending' => $point('cyberpunk-effects', 'effect-order'),
    'suspended' => json_decode($replacements['deadman-defeat-gear']['state'], true, 512, JSON_THROW_ON_ERROR),
] as $name => $payload) {
    // Ni la demande ni l'attaque ne se tiennent sur des cartes parties : seuls les effets de l'état sont lus.
    $payload['request'] = null;
    $payload['attack'] = null;
    $states[$name . '-in-deck'] = $moved($payload, $named($payload), 'deck');
}

// Un effet différé dont la source, que sa résolution ne tient dans aucune zone, a rejoint le deck, et qui lie une carte.
$delayed = $json('states/delayed-trigger.json');
$delayed['request'] = null;
$owner = $delayed['effects']['delayed'][0]['source']['owner'];
$delayed['seats'][$owner]['zones']['deck'][] = [
    ...$delayed['seats'][$owner]['zones']['deck'][0],
    'id' => $delayed['effects']['delayed'][0]['source']['id'],
    'card' => $delayed['effects']['delayed'][0]['source']['card'],
];
$bound = $delayed['seats'][0]['zones']['field'][0]['id'];
$delayed['effects']['delayed'][0]['bound'] = [
    ['at' => 'effects.0', 'cards' => [$bound], 'dice' => [], 'seats' => [], 'amount' => null, 'option' => null],
];
$states['delayed-in-deck'] = $moved($delayed, [$bound], 'deck');

// Un combat perdu gardé par sa marque : ses deux corps restent au field, la carte qui remplace n'y est plus.
$fight = json_decode($replacements['deadman-order-fight-finished']['state'], true, 512, JSON_THROW_ON_ERROR);
$fight['request'] = null;
$states['fight-kept'] = $moved($fight, [$fight['effects']['replaced'][0]['card']], 'deck');

// Une première fois passée : la carte marquée reste vue, celle dont la marque parle ne l'est plus.
$once = json_decode($holds['event-holder-marque-porteur']['state'], true, 512, JSON_THROW_ON_ERROR);
$once['request'] = null;
$states['once-about-in-deck'] = $moved($once, [$once['effects']['oncePerTurn'][0]['about']], 'deck');

// Une Legend en main : son coût imprimé est `null` (3.11.2).
$first = $json('states/setup-first-turn.json');
$states['cost-null'] = $moved($first, [$first['seats'][0]['zones']['legends'][0]['id']], 'hand');

foreach (['seven_gigs', 'overtime', 'empty_deck', 'concession'] as $rank => $cause) {
    $states['ended-' . $cause] = [...$first, 'result' => ['winner' => $rank % 2, 'cause' => $cause]];
}

// Le plateau (fiche E12/2.5) : ce que ni les parties mesurées ni celles de fixture ne posent. Un tour principal sans demande,
// chaque field posé à la main, un effet à durée écrit comme le moteur l'écrit.
$card = static fn (string $id, string $slug, array $as = []): array => [
    'id' => $id, 'card' => $slug, 'owner' => (int) $id[1], 'faceUp' => true, 'state' => 'ready', 'lag' => false,
    'equippedTo' => null, ...$as,
];
$lasting = static fn (string $id, string $slug, string $at, array $cards, ?int $amount, array $as = []): array => [
    'source' => [
        'id' => $id, 'card' => $slug, 'owner' => (int) $id[1], 'seat' => null, 'zone' => null, 'faceUp' => true,
        'power' => null,
    ],
    'controller' => (int) $id[1], 'line' => 0, 'at' => $at, 'cards' => $cards, 'amount' => $amount,
    'duration' => 'this_turn', 'while' => null, 'turn' => 3, ...$as,
];
$board = static function (array $fields, array $lasting = [], array $as = []) use ($first): array {
    $payload = [...$first, 'turn' => 3, 'phase' => 'main', 'phaseStep' => null, 'activeSeat' => 0, 'request' => null];
    foreach ($fields as $seat => $field) {
        $payload['seats'][$seat]['zones']['field'] = $field;
    }
    $payload['effects']['lasting'] = $lasting;

    return [...$payload, ...$as];
};
$solo = $card('s0-l90', 'royce-psycho-on-the-edge', ['lag' => true]);
$soloed = $lasting('s0-l90', 'royce-psycho-on-the-edge', 'keywords.0', ['s0-l90'], null);
$rival = $card('s1-m90', 'rockn-rockerboy', ['state' => 'spent', 'lag' => true]);

// Une Legend jouée par {Go Solo} : son badge, son Lag levé, +2 par Gear pendant son tour — dont un Gear face cachée.
$states['go-solo'] = $board([[
    $solo,
    $card('s0-m91', 'adrenaline-converter', ['state' => null, 'equippedTo' => 's0-l90']),
    $card('s0-m92', 'adrenaline-converter', ['state' => null, 'equippedTo' => 's0-l90', 'faceUp' => false]),
], [$rival]], [$soloed]);

// La même sous « can't attack until your next turn » : l'interdiction l'emporte, et le badge se tait.
$states['go-solo-barred'] = $board([[$solo], [$rival]], [
    $soloed,
    $lasting('s1-m93', 'chrome-reverie', 'effects.0', ['s0-l90'], null, ['duration' => 'until_your_next_turn']),
]);

// Le {Go Solo} d'une autre Legend lève le Lag de celle qu'il nomme, sans badge ; une Legend sur le field de l'autre siège,
// une autre retirée du jeu.
$elsewhere = $board([
    [$solo, $card('s1-l91', 'v-streetkid')],
    [$rival],
], [$lasting('s0-l92', 'royce-psycho-on-the-edge', 'keywords.0', ['s0-l90'], null)]);
$elsewhere['seats'][0]['zones']['removed'] = [
    $card('s0-l92', 'royce-psycho-on-the-edge', ['state' => null]),
    $card('s0-m94', 'rockn-rockerboy', ['state' => null]),
];
$states['legends-away'] = $elsewhere;

// Chaque durée d'un montant ; un montant qui ne nomme personne, ou dont le moment n'est pas là, n'en est pas un.
$amounts = [];
$durations = ['until_your_next_turn', 'turn_played', 'during_your_turn', 'next_turn', 'next_time_this_turn'];
foreach ($durations as $rank => $duration) {
    $amounts[] = $lasting('s0-m95', 'synapse-burnout', 'effects.0', ['s0-m96'], $rank - 5, ['duration' => $duration]);
}
$amounts[] = $lasting('s0-m95', 'synapse-burnout', 'effects.0', [], 7);
$amounts[] = $lasting('s0-m95', 'synapse-burnout', 'effects.0', ['s1-m90'], 3, ['while' => 'while_attacking']);
$amounts[] = $lasting('s0-m95', 'synapse-burnout', 'effects.0', ['s0-m96'], 2);
$states['modifiers'] = $board([[$card('s0-m96', 'chrome-fang')], [$rival]], $amounts);

// Le même, sa source au dessous du deck : nommée par sa place, sa carte tue, son montant servi.
$buried = $states['modifiers'];
$buried['seats'][0]['zones']['deck'][] = $card('s0-m95', 'synapse-burnout', ['faceUp' => false, 'state' => null]);
$states['modifiers-source-in-deck'] = $buried;

// Un combat : un montant « while fighting » qui compte, un « while attacking » qui ne compte pas, puis le « while fighting a
// Legend » persistant de Meredith.
$legend = $card('s1-l90', 'v-streetkid', ['state' => 'spent']);
$states['modifiers-fight'] = $board(
    [[$card('s0-m97', 'meredith-stout-stone-cold-corpo', ['state' => 'spent'])], [$legend]],
    [
        $lasting('s0-m95', 'synapse-burnout', 'effects.0', ['s0-m97'], 3, ['while' => 'while_fighting']),
        $lasting('s0-m95', 'synapse-burnout', 'effects.0', ['s1-l90'], 3, ['while' => 'while_attacking']),
    ],
    ['attack' => ['attacker' => 's0-m97', 'target' => 's1-l90', 'step' => 'fight', 'chosen' => []]],
);

// Un vol à 16 de power contre trois Gigs : deux ; un de moins sous Take Control ; un seul quand Chrome Fang garde les deux
// au-dessus de sa power.
$steals = static function (array $lasting) use ($board, $card, $rival): array {
    $payload = $board([[$card('s0-m98', 'chrome-fang', ['state' => 'spent'])], [$rival]], $lasting, [
        'attack' => ['attacker' => 's0-m98', 'target' => null, 'step' => 'react', 'chosen' => []],
    ]);
    foreach ([[1, 'd4', 1], [1, 'd20', 17], [0, 'd20', 18]] as [$owner, $shape, $value]) {
        $fixer = $payload['seats'][$owner]['zones']['fixer'];
        $left = array_filter($fixer, static fn (array $die): bool => $shape !== $die['shape']);
        $payload['seats'][$owner]['zones']['fixer'] = array_values($left);
        $payload['seats'][1]['zones']['gig'][] = ['owner' => $owner, 'shape' => $shape, 'value' => $value];
    }

    return $payload;
};
$gained = $lasting('s0-m95', 'synapse-burnout', 'effects.0', ['s0-m98'], 10);
$fewer = $lasting('s1-m93', 'take-control', 'effects.0', ['s0-m98'], null);
$fang = $lasting('s1-m99', 'chrome-fang', 'effects.0', [], null, ['duration' => 'until_your_next_turn']);
$states['steals-two'] = $steals([$gained]);
$states['steals-fewer'] = $steals([$gained, $fewer]);
$states['steals-barred'] = $steals([$gained, $fang]);

// Une attaque dont un corps n'a pas de power : le PHP lève, et l'état n'a pas de vue.
$states['attacker-nowhere'] = [...$states['steals-two'], 'attack' => [
    'attacker' => 's0-m00-gone', 'target' => null, 'step' => 'react', 'chosen' => [],
]];
$program = $board([[$card('s0-m89', 'synapse-burnout')], [$rival]]);
$states['attacker-program'] = [...$program, 'attack' => [
    'attacker' => 's0-m89', 'target' => 's1-m90', 'step' => 'react', 'chosen' => [],
]];

$out = [];
foreach ($states as $name => $payload) {
    $state = GameState::fromArray($payload);
    $entry = ['state' => ParityBodies::json($state->toArray())];
    try {
        foreach (['seat0' => 0, 'seat1' => 1, 'whole' => null] as $reader => $viewer) {
            $entry['views'][$reader] = ParityBodies::json($served($state, $viewer));
        }
    } catch (LogicException $raised) {
        $entry['error'] = $raised->getMessage();
    }
    $out[$name] = $entry;
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
