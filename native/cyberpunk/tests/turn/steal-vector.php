<?php

/*
 * Le vecteur PHP du Steal Step (cyberpunk E11/3.15) : `open_steal_step`, l'offre et les réponses `steal_gig`, puis le
 * pas `steal`, rendus par le moteur PHP tel qu'il est (`Engine\Referee`, composé comme le harnais de parité) sur des
 * états écrits à la main. Relu par `native/cyberpunk/tests/steal.rs`. Il se rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/turn/steal-vector.php \
 *       > native/cyberpunk/tests/turn/steal-vector.json
 *
 * Les cas servis comparent les octets : power 0, un et deux choix, plafond ou Gig area vide, propriétaire conservé
 * y compris pour un dé d'un autre propriétaire, overtime et hors overtime, remplacements déjà refusés ou appliqués,
 * un vol mixte empêché/déplacé, un nouveau remplacement après un refus, marques déjà connues, filtre de power de
 * Rogue non rencontré et déclencheurs qui ne rencontrent pas le dé.
 * **Depuis la fiche 3.25**, la power persistante de l'attaquant et StealsFewer sont SERVIS et comparés à l'octet.
 * **Depuis la fiche 3.26**, les remplacements nouveaux ou en attente d'un `steal` ouvrent leur pas
 * `open_replacement`, servis et comparés à l'octet.
 * **Depuis la fiche 3.27**, l'interdiction de vol est LUE et servie, effet à durée comme ligne persistante :
 * `restriction`, `restriction-choice`, `restriction-legend`, `restriction-unit`, `restriction-legend-unit`,
 * et `restriction-fewer` / `restriction-fewer-capped` (croisement du rebase : restriction de vol ET
 * StealsFewer sur la même attaque, un cas discriminant chacun).
 * **Depuis la fiche 3.29**, déclencheurs entendus, marques `first_time_each_turn`, marques rétrospectives,
 * filtre de power rencontré et déclencheur créé sont SERVIS et comparés à l'octet. Aucun fichier de `Game/`
 * n'est modifié.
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
$base['request'] = null;
$base['attack'] = ['attacker' => 's0-m90', 'target' => null, 'step' => 'steal', 'chosen' => []];
$card = static fn (int $owner, string $id, string $slug, ?string $state, bool $faceUp = true, bool $lag = false, ?string $to = null): array => [
    'id' => $id, 'card' => $slug, 'owner' => $owner, 'faceUp' => $faceUp, 'state' => $state, 'lag' => $lag,
    'equippedTo' => $to,
];
$die = static fn (int $owner, string $shape, int $value): array => ['owner' => $owner, 'shape' => $shape, 'value' => $value];
$identity = static fn (int $owner, string $shape): array => ['owner' => $owner, 'shape' => $shape];
$lasting = static fn (string $id, string $slug, int $owner, int $seat, string $zone, array $cards, ?int $amount, string $at, string $duration, ?string $while = null, int $line = 0): array => [
    'source' => ['id' => $id, 'card' => $slug, 'owner' => $owner, 'seat' => $seat, 'zone' => $zone,
        'faceUp' => true, 'power' => null],
    'controller' => $seat, 'line' => $line, 'at' => $at, 'cards' => $cards, 'amount' => $amount,
    'duration' => $duration, 'while' => $while, 'turn' => 3,
];
$fixer0 = $base['seats'][0]['zones']['fixer'];
$fixer1 = $base['seats'][1]['zones']['fixer'];
foreach ($base['seats'] as &$seat) {
    foreach (['hand', 'deck', 'field', 'legends', 'eddies', 'trash', 'removed'] as $zone) {
        $seat['zones'][$zone] = [];
    }
}
unset($seat);
$base['seats'][0]['zones']['field'] = [$card(0, 's0-m90', 'psycho-squad', 'spent')];
$base['seats'][0]['zones']['fixer'] = $fixer0;
$base['seats'][0]['zones']['gig'] = [];
$base['seats'][1]['zones']['fixer'] = array_values(array_filter(
    $fixer1,
    static fn (array $one): bool => $one['shape'] !== 'd4',
));
$base['seats'][1]['zones']['gig'] = [$die(1, 'd4', 3)];

$makeBase = static function (int $power = 6) use ($base, $lasting): array {
    $state = $base;
    if ($power !== 6) {
        $state['effects']['lasting'][] = $lasting(
            's0-m95',
            'synapse-burnout',
            0,
            0,
            'trash',
            ['s0-m90'],
            $power - 6,
            'effects.0',
            'this_turn',
        );
    }

    return $state;
};
$withDice = static function (array $state, array $dice) use ($fixer1): array {
    $state['seats'][1]['zones']['gig'] = $dice;
    $state['seats'][1]['zones']['fixer'] = array_values(array_filter(
        $fixer1,
        static fn (array $one): bool => [] === array_filter(
            $dice,
            static fn (array $die): bool => $die['owner'] === $one['owner'] && $die['shape'] === $one['shape'],
        ),
    ));

    return $state;
};
$withChosen = static function (array $state, array $chosen): array {
    $state['attack']['chosen'] = $chosen;
    $state['request'] = null;

    return $state;
};
$withAttacker = static function (array $state, string $slug): array {
    $state['seats'][0]['zones']['field'][0]['card'] = $slug;

    return $state;
};

/** Ajoute un cas `advance` et rend l'état PHP après le pas, pour en dériver les choix suivants. */
$advanceCase = static function (
    array &$out,
    AbilityCharacteristics $cards,
    string $name,
    array $payload,
    ?string $notPorted = null,
    ?string $fragment = null,
): GameState {
    $state = GameState::fromArray($payload);
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $step = $referee->advance($state) ?? throw new LogicException("$name : aucun pas pris");
    $case = [
        'state' => ParityBodies::json($state->toArray()),
        'advance' => ParityBodies::stepTaken($step, ParityBodies::json($step->state->toArray())),
    ];
    if (null !== $notPorted) {
        $case['notPorted'] = $notPorted;
        $case['fragment'] = $fragment;
    }
    $out[$name] = $case;

    return $step->state;
};

/** Ajoute un cas `legal-actions` + `answer`, chaque réponse avec son résultat ou son refus PHP. */
$answerCase = static function (
    array &$out,
    AbilityCharacteristics $cards,
    string $name,
    array $payload,
    array $answers,
): void {
    $state = GameState::fromArray($payload);
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $case = [
        'state' => ParityBodies::json($state->toArray()),
        'offer' => ParityBodies::offer($referee->offer($state)),
        'answers' => [],
    ];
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
            $entry['fragment'] = $one[3] ?? null;
        }
        $case['answers'][] = $entry;
    }
    $out[$name] = $case;
};

/** L'état après une réponse acceptée, pour dériver le cas suivant sans écrire ses compteurs à la main. */
$answerState = static function (
    AbilityCharacteristics $cards,
    array $payload,
    int $seat,
    string $action,
): GameState {
    $state = GameState::fromArray($payload);
    $referee = Referee::for($state, null, $cards, $cards->abilities());
    $answer = $referee->answer($state, $seat, $action);
    if (null === $answer->fact) {
        throw new LogicException("$action refusé : " . $answer->verdict->reason);
    }

    return $answer->state;
};

$out = [];

$zero = $makeBase(0);
$advanceCase($out, $cards, 'zero-power', $zero);

$one = $makeBase(6);
$opened = $advanceCase($out, $cards, 'open-one', $one);
$answerCase($out, $cards, 'choice-one', $opened->toArray(), [
    [1, 'steal_gig:s1-d4'],
    [0, 'steal_gig'],
    [0, 'steal_gig:s1-d4,s1-d4'],
    [0, 'steal_gig:s1-d6'],
    [0, 'pass_turn'],
    [0, 'steal_gig:s1-d4'],
]);
$chosen = $answerState($cards, $opened->toArray(), 0, 'steal_gig:s1-d4');
$advanceCase($out, $cards, 'move-one', $chosen->toArray());

$two = $withDice($makeBase(12), [$die(1, 'd4', 3), $die(1, 'd6', 5)]);
$opened = $advanceCase($out, $cards, 'open-two', $two);
$answerCase($out, $cards, 'choice-first', $opened->toArray(), [[0, 'steal_gig:s1-d6']]);
$first = $answerState($cards, $opened->toArray(), 0, 'steal_gig:s1-d6');
$answerCase($out, $cards, 'choice-second', $first->toArray(), [
    [0, 'steal_gig:s1-d6'],
    [0, 'steal_gig:s1-d4'],
]);
$second = $answerState($cards, $first->toArray(), 0, 'steal_gig:s1-d4');
$advanceCase($out, $cards, 'move-two', $second->toArray());

$crossOwner = $withDice($makeBase(6), [$die(0, 'd6', 5)]);
$opened = $advanceCase($out, $cards, 'open-cross-owner', $crossOwner);
$answerCase($out, $cards, 'choice-cross-owner', $opened->toArray(), [[0, 'steal_gig:s0-d6']]);
$chosen = $answerState($cards, $opened->toArray(), 0, 'steal_gig:s0-d6');
$advanceCase($out, $cards, 'move-cross-owner', $chosen->toArray());

$advanceCase($out, $cards, 'capped-by-area', $makeBase(25));
$advanceCase($out, $cards, 'empty-area-positive-power', $withDice($makeBase(6), []));

$sixGigs = $makeBase(6);
$sixGigs['seats'][0]['zones']['gig'] = array_map(
    static fn (array $one): array => $die($one['owner'], $one['shape'], 1),
    $fixer0,
);
$sixGigs['seats'][0]['zones']['fixer'] = [];
$overtime = $sixGigs;
$overtime['emptyFixerTurns'] = 2;
$overtime['overtime'] = true;
$advanceCase($out, $cards, 'overtime-win', $withChosen($overtime, [$identity(1, 'd4')]));
$advanceCase($out, $cards, 'seven-outside-overtime', $withChosen($sixGigs, [$identity(1, 'd4')]));

$fewer = $makeBase(12);
$fewer['effects']['lasting'][] = $lasting(
    's1-m95',
    'take-control',
    1,
    1,
    'trash',
    ['s0-m90'],
    null,
    'effects.0',
    'this_turn',
);
$opened = $advanceCase($out, $cards, 'fewer', $fewer);
$answerCase($out, $cards, 'fewer-choice', $opened->toArray(), [
    [0, 'steal_gig:s1-d4'],
]);

// Depuis la fiche 3.27, l'interdiction de vol d'un effet à durée est LUE (`Restrictions::barsSteal()` et
// `StealFilter`, classe lue des caractéristiques). Review 3.27 (C1) : les dés y DISCRIMINENT chaque lecture
// fausse du filtre — le compte seul (`toChoose`) ne sépare pas toujours deux lectures, aussi chaque bras a
// ses configurations. Bras `gt` (chrome-fang, power 12, deux vols) : `restriction` (d20=20, d12=12 — la
// valeur égale à la power reste volable, FAQ A59 ; lu `ge`, le d12 serait barré et `toChoose` tomberait à
// 0, lu `lt` rien ne le serait et il monterait à 2) ; `restriction-gt-mixed` (d4=3, d12=12, d20=20 — lu
// `le` ou `ge`, le d12 serait barré et `toChoose` tomberait à 1) ; `restriction-gt-low` (d4=3, d20=20 —
// lu `eq`, rien ne serait barré et `toChoose` monterait à 2). Bras `lt` (westbrook-netrunner, power 12) :
// `restriction-legend` (d4=3, d12=12, d20=20 avec une Legend attaquante — lu `le` ou `ge`, le d12 serait
// barré et `toChoose` tomberait à 1) et `restriction-legend-low` (d4=3, d6=4, d20=20 — lu `gt`, c'est le
// d20 qui serait barré et non le couple 3/4, et `toChoose` monterait à 2). `restriction-unit` : la classe
// « rival Legends » ne couvre pas une Unit attaquante ; `restriction-legend-unit` : une Legend du field
// est une Unit (4.2.1). Review 3.27 (C5) : `restriction-no-filters` — le nœud `steal`/`cannot` SANS
// filtres d'alt-cunningham-mother-of-daemons (L1, `effects.1`) nommant l'attaquant barre TOUT dé
// (`?? []` du PHP) : `toChoose` 0, le pas va droit au déplacement. Les candidats de l'offre ne sont PAS
// filtrés (le PHP fait foi, les restrictions limitent le compte à choisir) : choisir le dé barré reste
// accepté (`restriction-choice`).
$chromeFang = static function (array $state) use ($lasting): array {
    $state['effects']['lasting'][] = $lasting(
        's1-m95',
        'chrome-fang',
        1,
        1,
        'trash',
        [],
        null,
        'effects.0',
        'until_your_next_turn',
    );

    return $state;
};
$chrome = $chromeFang($withDice($makeBase(12), [$die(1, 'd20', 20), $die(1, 'd12', 12)]));
$opened = $advanceCase($out, $cards, 'restriction', $chrome);
$answerCase($out, $cards, 'restriction-choice', $opened->toArray(), [
    [0, 'steal_gig:s1-d12'],
    [0, 'steal_gig:s1-d20'],
]);
$advanceCase(
    $out,
    $cards,
    'restriction-gt-mixed',
    $chromeFang($withDice($makeBase(12), [$die(1, 'd4', 3), $die(1, 'd12', 12), $die(1, 'd20', 20)])),
);
$advanceCase(
    $out,
    $cards,
    'restriction-gt-low',
    $chromeFang($withDice($makeBase(12), [$die(1, 'd4', 3), $die(1, 'd20', 20)])),
);

// Croisement né du rebase (fiche 3.27, exigence C) : restriction de vol (chrome-fang, bras `gt`) ET
// StealsFewer (take-control, fiche 3.25) sur la même attaque. `toChoose` vaut
// `max(0, min(steals(power) - StealsFewer, volables))` (`AttackReading::toSteal()`) : les deux mécanismes ne
// peuvent pas lier en même temps, aussi le croisement a deux cas, chacun discriminant l'un pendant que
// l'autre est actif. `restriction-fewer` : power 12 (2 vols), StealsFewer 1, trois dés dont le d20 barré
// (20 > 12) — deux volables, `toChoose` 1 au pas `open_steal_step` ; StealsFewer cassé, il monterait à 2.
// `restriction-fewer-capped` : power 12, StealsFewer 1, le seul dé d20 barré — aucun volable, `toChoose` 0
// et le pas va droit au déplacement (`steal`, `stolen` vide) ; la restriction cassée, il ouvrirait le choix
// (`open_steal_step`, `toChoose` 1).
$advanceCase(
    $out,
    $cards,
    'restriction-fewer',
    $chromeFang($withDice($fewer, [$die(1, 'd20', 20), $die(1, 'd12', 12), $die(1, 'd4', 3)])),
);
$advanceCase(
    $out,
    $cards,
    'restriction-fewer-capped',
    $chromeFang($withDice($fewer, [$die(1, 'd20', 20)])),
);

$westbrook = static function (array $state) use ($lasting): array {
    $state['effects']['lasting'][] = $lasting(
        's1-m96',
        'westbrook-netrunner',
        1,
        1,
        'trash',
        [],
        null,
        'effects.0',
        'until_your_next_turn',
    );

    return $state;
};
$advanceCase(
    $out,
    $cards,
    'restriction-legend',
    $westbrook($withDice($withAttacker($makeBase(12), 'v-streetkid'), [$die(1, 'd4', 3), $die(1, 'd12', 12), $die(1, 'd20', 20)])),
);
$advanceCase(
    $out,
    $cards,
    'restriction-legend-low',
    $westbrook($withDice($withAttacker($makeBase(12), 'v-streetkid'), [$die(1, 'd4', 3), $die(1, 'd6', 4), $die(1, 'd20', 20)])),
);
$advanceCase(
    $out,
    $cards,
    'restriction-unit',
    $westbrook($withDice($makeBase(12), [$die(1, 'd4', 3), $die(1, 'd20', 20)])),
);
$advanceCase(
    $out,
    $cards,
    'restriction-legend-unit',
    $chromeFang($withDice($withAttacker($makeBase(12), 'v-streetkid'), [$die(1, 'd20', 20), $die(1, 'd12', 12)])),
);

// Review 3.27 (C5) : le nœud `steal`/`cannot` SANS filtres — « the Gig isn't stolen » d'alt-cunningham-
// mother-of-daemons (L1, `effects.1`, passive) nommant l'attaquant : `StealFilter::matches()` ne lit
// aucun filtre (`?? []`) et barre tout dé de l'acteur couvert — `toChoose` 0, personne n'est demandé.
$noFilters = static function (array $state) use ($lasting): array {
    $state['effects']['lasting'][] = $lasting(
        's1-m97',
        'alt-cunningham-mother-of-daemons',
        1,
        1,
        'trash',
        ['s0-m90'],
        null,
        'effects.1',
        'until_your_next_turn',
        null,
        1,
    );

    return $state;
};
$advanceCase($out, $cards, 'restriction-no-filters', $noFilters($makeBase(6)));

$saburo = $withAttacker($makeBase(6), 'saburo-arasaka-stubborn-patriarch');
$advanceCase($out, $cards, 'persistent-power', $saburo);

$alt = $makeBase(6);
$alt['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'alt-cunningham-mother-of-daemons', 'ready')];
$advanceCase(
    $out,
    $cards,
    'replacement-new-open',
    $withChosen($alt, [$identity(1, 'd4')]),
);
$mark = [
    'card' => 's1-m90',
    'line' => 1,
    'verb' => 'steal',
    'cards' => [],
    'dice' => [$identity(1, 'd4')],
    'applied' => null,
];
$waiting = $alt;
$waiting['effects']['replaced'][] = $mark;
$advanceCase(
    $out,
    $cards,
    'replacement-waiting-open',
    $withChosen($waiting, [$identity(1, 'd4')]),
);
$prevented = $waiting;
$prevented['effects']['replaced'][0]['applied'] = true;
$advanceCase($out, $cards, 'replacement-prevented', $withChosen($prevented, [$identity(1, 'd4')]));
$declined = $waiting;
$declined['effects']['replaced'][0]['applied'] = false;
$advanceCase($out, $cards, 'replacement-declined', $withChosen($declined, [$identity(1, 'd4')]));
$secondAlt = $declined;
$secondAlt['seats'][1]['zones']['field'][] = $card(1, 's1-m91', 'alt-cunningham-mother-of-daemons', 'ready');
$advanceCase(
    $out,
    $cards,
    'replacement-declined-then-new-open',
    $withChosen($secondAlt, [$identity(1, 'd4')]),
);
$mixed = $withDice($makeBase(12), [$die(1, 'd4', 3), $die(1, 'd6', 5)]);
$mixed['seats'][1]['zones']['field'] = [$card(1, 's1-m90', 'alt-cunningham-mother-of-daemons', 'ready')];
$preventedMark = $mark;
$preventedMark['applied'] = true;
$declinedMark = $mark;
$declinedMark['dice'] = [$identity(1, 'd6')];
$declinedMark['applied'] = false;
$mixed['effects']['replaced'] = [$preventedMark, $declinedMark];
$advanceCase(
    $out,
    $cards,
    'replacement-mixed',
    $withChosen($mixed, [$identity(1, 'd4'), $identity(1, 'd6')]),
);

$own = $withAttacker($makeBase(6), 'v-roamer-of-the-badlands');
$advanceCase(
    $out,
    $cards,
    'own-trigger',
    $withChosen($own, [$identity(1, 'd4')]));

$other = $withDice($makeBase(6), [$die(1, 'd4', 3), $die(1, 'd6', 5)]);
$other['seats'][0]['zones']['field'][] = $card(0, 's0-m91', '6th-street-recruits', 'ready');
$advanceCase(
    $out,
    $cards,
    'other-trigger-d6',
    $withChosen($other, [$identity(1, 'd6')]));
$advanceCase($out, $cards, 'other-trigger-d4-served', $withChosen($other, [$identity(1, 'd4')]));

$rogue = $withDice($makeBase(4), [$die(1, 'd6', 5)]);
$rogue['seats'][0]['zones']['field'][] = $card(0, 's0-m91', 'rogue-amendiares-queen-of-the-afterlife', 'ready');
$advanceCase($out, $cards, 'rogue-filter-not-met-served', $withChosen($rogue, [$identity(1, 'd6')]));
$rogueMet = $withDice($makeBase(6), [$die(1, 'd6', 5)]);
$rogueMet['seats'][0]['zones']['field'][] = $card(0, 's0-m91', 'rogue-amendiares-queen-of-the-afterlife', 'ready');
$advanceCase(
    $out,
    $cards,
    'rogue-filter-met',
    $withChosen($rogueMet, [$identity(1, 'd6')]));

$gorilla = $makeBase(6);
$gorilla['seats'][0]['zones']['field'][] = $card(0, 's0-m93', 'gorilla-arms', null, true, false, 's0-m90');
$advanceCase(
    $out,
    $cards,
    'first-time',
    $withChosen($gorilla, [$identity(1, 'd4')]));
$known = $gorilla;
$known['effects']['oncePerTurn'][] = [
    'card' => 'gorilla-arms',
    'line' => 1,
    'seat' => 0,
    'about' => 's0-m90',
    'turn' => 3,
];
$advanceCase($out, $cards, 'first-time-known-served', $withChosen($known, [$identity(1, 'd4')]));

$lookedBack = $withAttacker($makeBase(6), 'delamain-cab');
$advanceCase(
    $out,
    $cards,
    'looked-back',
    $withChosen($lookedBack, [$identity(1, 'd4')]));
$known = $lookedBack;
$known['effects']['oncePerTurn'][] = [
    'card' => 'delamain-cab',
    'line' => 0,
    'seat' => 0,
    'about' => 's0-m90',
    'turn' => 3,
];
$advanceCase($out, $cards, 'looked-back-known-served', $withChosen($known, [$identity(1, 'd4')]));

$delayed = $makeBase(6);
$delayed['effects']['delayed'][] = [
    'source' => ['id' => 's0-m95', 'card' => 'cyberpsychosis', 'owner' => 0, 'seat' => 0, 'zone' => 'trash',
        'faceUp' => true, 'power' => null],
    'controller' => 0,
    'line' => 0,
    'at' => 'effects.0',
    'timing' => 'next_time_this_turn',
    'turn' => 3,
    'bound' => [],
];
$advanceCase(
    $out,
    $cards,
    'delayed',
    $withChosen($delayed, [$identity(1, 'd4')]));

$evelyn = $makeBase(6);
$evelyn['seats'][0]['zones']['legends'] = [
    $card(0, 's0-l1', 'evelyn-parker-beautiful-enigma', 'ready'),
];
$advanceCase($out, $cards, 'tag-not-matched-served', $withChosen($evelyn, [$identity(1, 'd4')]));
$evelyn = $withAttacker($evelyn, '6th-street-recruits');
$advanceCase(
    $out,
    $cards,
    'tag-matched',
    $withChosen($evelyn, [$identity(1, 'd4')]));

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
