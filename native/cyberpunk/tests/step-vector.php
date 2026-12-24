<?php

/*
 * Le vecteur PHP du pas d'un rang (cyberpunk E12/2.7), pour ce que le corpus de l'export n'exerce pas : une concession,
 * un rang dont l'état ne se retrouve pas, une partie sans graine dont la déclaration manque, un humain qui répond, et les
 * verbes, gestes et sources cachées qu'aucune partie mesurée ne joue. Relu par `step_vector.rs`.
 *
 *   docker compose exec -T php php native/cyberpunk/tests/step-vector.php > native/cyberpunk/tests/step-vector.json
 *
 * `CyberpunkStepReplay` est APPELÉE, telle qu'elle est, sur une session en mémoire de deux rangs (les lecteurs de l'export,
 * `Service/Native/Memory*.php`) ; `chosenNames` et `about.name`, les noms que la route laisse au PHP, sont retirés. Aucun
 * fichier de `Game/` ni de `Service/GameSetup/` n'est modifié.
 *
 * Les états d'avant sont ceux de TOUS les vecteurs suivis, nommés par leur fichier et leur chemin et jamais recopiés, plus
 * quelques-uns écrits ici (`states`). Chacun donne le pas que les règles y imposent, ou une réponse de chaque genre que sa
 * demande offre. L'état d'après est dit par son SHA-256. Un pas de la même FORME qu'un pas déjà gardé — mêmes clefs, mêmes
 * `null`, mêmes zones nommées, aux identités, aux cartes et aux nombres près — n'est pas gardé.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\RecordedDecision;
use App\Core\Session\Service\DiscardedDecisionJournal;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Engine\Concession;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkDecisionRow;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionEngine;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepReplay;
use App\Plugin\CyberpunkTCG\Service\Native\MemoryDecisions;
use App\Plugin\CyberpunkTCG\Service\Native\MemoryDeclarations;
use App\Plugin\CyberpunkTCG\Service\Native\MemorySnapshots;
use App\Plugin\CyberpunkTCG\Service\Native\NativeViewGame;

$cards = new CyberpunkCards();

$json = static fn (string $path): array => json_decode(
    (string) file_get_contents(__DIR__ . '/' . $path),
    true,
    512,
    JSON_THROW_ON_ERROR,
);

/** Le pas du rang 1 d'une session de deux rangs, pour chaque lecteur : la clef `step` de la projection, sans ses noms. */
$steps = static function (
    GameState $before,
    GameState $after,
    array $by,
    ?Declaration $declaration = null,
) use ($cards): array {
    $session = new GameSession();
    foreach ([0, 1] as $position) {
        $session->addSeat(NativeViewGame::seat($position, SeatController::Human, null));
    }
    $ranks = [];
    foreach ([$before, $after] as $rank => $state) {
        $ranks[] = $snapshot = (new GameSnapshot())->setSession($session)->setSequence($rank)
            ->setState($state->toArray())->setSchemaVersion(GameStateVersion::CURRENT);
        (new ReflectionProperty(GameSnapshot::class, 'id'))->setValue($snapshot, $rank + 1);
    }
    $snapshots = new MemorySnapshots($ranks);
    $line = null;
    if ('answer' === $by['kind']) {
        $action = LegalAction::parse($by['action']);
        $line = new RecordedDecision(
            seatIndex: $by['seat'],
            controller: SeatController::Human,
            kind: $action->kind->request()->value,
            rule: '',
            actionId: $by['action'],
            decidedBy: $by['decidedBy'],
            detail: ['fact' => (new Fact($by['seat'], $action->kind->request(), $action))->toArray()],
        );
    } elseif ('concession' === $by['kind']) {
        $line = CyberpunkDecisionRow::concession($by['seat'], SeatController::Human);
    }
    $lines = null === $line ? [] : [1 => (new DiscardedDecisionJournal())->record($session, $ranks[1], $line)];
    $replay = new CyberpunkStepReplay(
        $snapshots,
        new MemoryDecisions($lines),
        new CyberpunkSessionEngine($snapshots, new MemoryDeclarations($declaration), $cards),
        $cards,
    );
    $served = [];
    foreach (['seat0' => 0, 'seat1' => 1, 'whole' => null] as $reader => $viewer) {
        $step = $replay->of($session, $ranks[1], $after, $viewer);
        unset($step['chosenNames'], $step['about']['name']);
        $served[$reader] = ParityBodies::json($step);
    }

    return $served;
};

/** La forme d'un pas : ce qui reste quand ses identités, ses cartes et ses nombres sont effacés. */
$form = static function (array $served): string {
    $written = preg_replace(
        ['/s[01]-[ml]\d+/', '/s[01]-(hand|deck|field|legends|eddies|trash|removed)-\d\d/', '/s[01]-d\d+/',
            '/"(printed|card|at)":"[a-z0-9.-]+"/', '/"(actionId":"[a-z_]+)[^"]*"/', '/-?\d+/'],
        ['ID', '$1', 'DIE', '"$1":"X"', '$1"', '0'],
        implode("\n", $served),
    );

    return (string) preg_replace('/("ID"|"DIE"|"[a-z]+"|0)(,\1)+/', '$1', (string) $written);
};

$out = ['states' => [], 'cases' => []];
$forms = [];
$keep = static function (string $name, array $from, array $by, GameState $after, array $served, array $more = []) use (
    &$out,
    &$forms,
    $form,
): void {
    $seen = $form($served);
    if ([] === $more && isset($forms[$seen])) {
        return;
    }
    $forms[$seen] = true;
    $out['cases'][$name] = [
        'state' => $from,
        'by' => $by,
        'after' => hash('sha256', ParityBodies::json($after->toArray())),
        ...$more,
        'steps' => $served,
    ];
};

/** Ce qu'un état donne : son pas imposé, ou une réponse de chaque genre offert. */
$play = static function (string $name, array $from, GameState $before) use ($cards, $steps, $keep): void {
    if (null === $before->seed) {
        return; // sa déclaration n'est pas dans ces vecteurs
    }
    $referee = Referee::for($before, null, $cards->reader(), $cards->abilities());
    try {
        $step = $referee->advance($before);
        if (null !== $step) {
            $by = ['kind' => 'imposed'];
            $keep($name, $from, $by, $step->state, $steps($before, $step->state, $by));

            return;
        }
        $offer = $referee->offer($before);
    } catch (Throwable) {
        return; // un état que le PHP refuse n'a pas de pas : les vecteurs d'où il vient tiennent son refus
    }
    $kinds = [];
    foreach ($offer->actions ?? [] as $action) {
        $rank = $kinds[$action->kind->value] = ($kinds[$action->kind->value] ?? -1) + 1;
        if ($rank > 3) {
            continue;
        }
        $seat = $offer->request->seat;
        $by = ['kind' => 'answer', 'seat' => $seat, 'action' => $action->id, 'decidedBy' => 0 === $seat ? 'baseline' : null];
        try {
            $after = $referee->answer($before, $seat, $action->id)->state;
            $keep($name . ' ' . $action->id, $from, $by, $after, $steps($before, $after, $by));
        } catch (Throwable) {
            continue;
        }
    }
};

/** @return iterable<string, GameState> chaque état d'un vecteur, par son chemin */
$states = static function (mixed $node, string $path) use (&$states): iterable {
    if (!is_array($node)) {
        return;
    }
    if (is_string($node['state'] ?? null) && str_starts_with($node['state'], '{')) {
        try {
            yield $path . '/state' => GameState::fromArray(json_decode($node['state'], true, 512, JSON_THROW_ON_ERROR));
        } catch (InvalidArgumentException) {
            // un état illisible, tenu par son propre vecteur
        }
    }
    foreach ($node as $key => $child) {
        yield from $states($child, $path . '/' . $key);
    }
};

/** Un état de ce fichier : écrit sous `states`, puis désigné comme ceux des autres vecteurs. */
$own = static function (string $name, array $payload) use (&$out): array {
    $state = GameState::fromArray($payload);
    $out['states'][$name] = ParityBodies::json($state->toArray());

    return [['step-vector.json', '/states/' . $name], $state];
};

/** L'état avec la source de cet effet sous le deck de son siège, où qu'elle ait été : plus personne ne la voit. */
$buried = static function (array $payload, array $source): array {
    $id = $source['id'];
    $found = false;
    foreach ($payload['seats'] as $index => $seat) {
        foreach (['hand', 'field', 'legends', 'eddies', 'trash', 'removed'] as $zone) {
            foreach ($seat['zones'][$zone] as $rank => $card) {
                if ($id === $card['id']) {
                    $found = true;
                    array_splice($payload['seats'][$index]['zones'][$zone], $rank, 1);
                    $payload['seats'][$index]['zones']['deck'][] = [
                        ...$card, 'faceUp' => false, 'state' => null, 'lag' => false, 'equippedTo' => null,
                    ];
                }
            }
        }
    }
    if (!$found) {
        $payload['seats'][$source['owner']]['zones']['deck'][] = [
            'id' => $id, 'card' => $source['card'], 'owner' => $source['owner'], 'faceUp' => false, 'state' => null,
            'lag' => false, 'equippedTo' => null,
        ];
    }

    return $payload;
};

// 1. La concession : chaque cas de son vecteur, ses refus compris (une partie déjà finie, un siège qui n'existe pas).
foreach ($json('concession-vector.json') as $name => $case) {
    $before = GameState::fromArray(json_decode($case['state'], true, 512, JSON_THROW_ON_ERROR));
    $by = ['kind' => 'concession', 'seat' => $case['seat']];
    $after = isset($case['result']) ? Concession::of($before, $case['seat']) : $before;
    $from = ['concession-vector.json', '/' . $name . '/state'];
    $keep('concession ' . $name, $from, $by, $after, $steps($before, $after, $by), ['why' => 'concession']);
}

// 2. Un rang dont l'état ne se retrouve pas : pas de pas, quelle que soit la façon dont le rang a été écrit.
[$from, $draw] = $own('ready', [...$json('states/setup-first-turn.json'), 'seed' => 7]);
$referee = Referee::for($draw, null, $cards->reader(), $cards->abilities());
$taken = $referee->advance($draw)->state;
$other = GameState::fromArray([...$taken->toArray(), 'emptyFixerTurns' => 1]);
$imposed = ['kind' => 'imposed'];
$lost = static function (string $name, array $from, GameState $before, GameState $after, array $by) use (
    $steps,
    $keep,
): void {
    $keep($name, $from, $by, $after, $steps($before, $after, $by), ['payload' => ParityBodies::json($after->toArray())]);
};
$lost('un pas imposé vers un autre état', $from, $draw, $other, $imposed);
$lost('un pas imposé vers son état', $from, $draw, $taken, $imposed);
$lost('une concession vers un autre état', $from, $draw, $taken, ['kind' => 'concession', 'seat' => 0]);
$answers = $json('effects-vector.json')['answer'];
$asked = array_key_first($answers);
$from = ['effects-vector.json', '/answer/' . $asked . '/state'];
$before = GameState::fromArray(json_decode($answers[$asked]['state'], true, 512, JSON_THROW_ON_ERROR));
$by = ['kind' => 'answer', 'seat' => $answers[$asked]['seat'], 'action' => $answers[$asked]['action'], 'decidedBy' => null];
$lost('une réponse vers un autre état', $from, $before, $before, $by);
$lost('une réponse que la règle refuse', $from, $before, $before, [...$by, 'seat' => 1 - $by['seat']]);
$lost('un pas imposé alors qu\'un siège est demandé', $from, $before, $before, $imposed);

// 3. Une partie sans graine : sa déclaration, absente ou refusée contre son origine, ne donne aucun tirage.
$fixture = $json('../../../tests/js/e2e/fixtures/cyberpunk-setup.json');
$declared = $fixture['declaration'];
$decided = $fixture['record']['points'];
$first = array_values(array_filter($decided, static fn (array $point): bool => 1 === $point['rank']))[0]['state'];
[$from, $origin] = $own('declared-origin', [...$first, 'randomDraws' => 0, 'request' => null]);
$after = GameState::fromArray($first);
foreach ([
    'avec sa déclaration' => $declared,
    'sans déclaration' => null,
    'une déclaration refusée contre l\'origine' => [...$declared, 'decks' => [['no-such-card'], []]],
] as $name => $given) {
    $declaration = null === $given ? null : Declaration::fromArray($given);
    $keep('sans graine, ' . $name, $from, $imposed, $after, $steps($origin, $after, $imposed, $declaration), [
        'payload' => ParityBodies::json($after->toArray()),
        'declared' => $given,
    ]);
}
$conceded = Concession::of($origin, 1);
$by = ['kind' => 'concession', 'seat' => 1];
$keep('sans graine ni déclaration, une concession', $from, $by, $conceded, $steps($origin, $conceded, $by), [
    'why' => 'une concession ne tire pas',
]);

// 4. Une source que le siège ne voit ni avant ni après : un effet à durée, sous un deck, qui finit avec le tour.
foreach ($json('events-vector.json')['advance'] as $name => $case) {
    $payload = json_decode($case['state'], true, 512, JSON_THROW_ON_ERROR);
    foreach ($payload['effects']['lasting'] as $lasting) {
        [$from, $before] = $own('buried-' . $name, $buried($payload, $lasting['source']));
        $play('buried ' . $name, $from, $before);
        break;
    }
}

// 5. Un mulligan pris (7.9.3) : la main rendue sur le deck, puis le pas qui la remélange et repioche.
[$from, $asked] = $own('mulligan', [...$json('states/setup-mulligan.json'), 'seed' => 7]);
$play('mulligan', $from, $asked);
$referee = Referee::for($asked, null, $cards->reader(), $cards->abilities());
$returned = $referee->answer($asked, $asked->request->seat, 'use_mulligan')->state;
[$from, $returned] = $own('mulligan-returned', $returned->toArray());
$play('mulligan returned', $from, $returned);

// 6. Ce que tous les autres vecteurs savent jouer, une fois par forme.
$files = [...glob(__DIR__ . '/*-vector.json') ?: [], ...glob(__DIR__ . '/turn/*-vector.json') ?: []];
foreach ($files as $path) {
    $file = substr($path, strlen(__DIR__) + 1);
    if ('step-vector.json' === $file) {
        continue;
    }
    foreach ($states($json($file), '') as $at => $before) {
        $play(substr($file, 0, -strlen('-vector.json')) . substr($at, 0, -strlen('/state')), [$file, $at], $before);
    }
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), "\n";
