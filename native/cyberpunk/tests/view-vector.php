<?php

/*
 * Le vecteur PHP de la vue d'un siège (cyberpunk E12/2.4), pour ce que le corpus de l'export n'exerce pas : une carte
 * que nomme un effet, partie dans une zone que le siège ne voit pas (la source d'une demande, d'un effet en attente,
 * différé ou suspendu, une carte liée, remplacée ou dite d'une première fois), le corps d'une attaque absent du field,
 * un coût `null` en main, les quatre fins, et une demande dont l'offre lève. Relu par `view_vector.rs`.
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
    $readings = CyberpunkSeatReadings::of($state, $viewer, $masked, $cards);

    return [
        'masked' => null !== $viewer,
        'viewer' => $viewer,
        'turn' => $state->turn,
        'phase' => $state->phase?->value,
        'firstPlayer' => $state->firstPlayer,
        'activeSeat' => $state->activeSeat,
        'awaiting' => $awaiting,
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
