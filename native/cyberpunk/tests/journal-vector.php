<?php

/*
 * Le vecteur PHP du journal d'une partie (cyberpunk E12/2.8), pour ce que le corpus de l'export n'exerce pas : une
 * concession, un refus, un retour arrière, une partie déclarée, un effet dont la source est cachée, et les gestes
 * qu'aucune partie mesurée ne joue. Relu par `journal_vector.rs`.
 *
 *   docker compose exec -T php php native/cyberpunk/tests/journal-vector.php > native/cyberpunk/tests/journal-vector.json
 *
 * `CyberpunkJournal` et `CyberpunkJournalSteps` sont APPELÉES, telles qu'elles sont, sur une session en mémoire (les
 * lecteurs de l'export, `Service/Native/Memory*.php`). Aucun fichier de `Game/` ni de `Service/GameSetup/` n'est modifié.
 *
 * Un cas est une petite partie. `ranks` dit chacun de ses rangs : un état écrit par un autre vecteur (`state`, son fichier
 * et son chemin), ce que les règles ou un siège y ont fait (`by`), ou la copie d'un rang par un retour arrière (`copy`) ;
 * `after` est le SHA-256 du dernier état. `rows` sont ses lignes stockées, `steps` les rangs vivants qu'un pas imposé a
 * écrits, `lines` et `told` ce que les deux classes en servent. Un cas de la même FORME qu'un cas déjà gardé — aux
 * identités, aux cartes, aux textes et aux nombres près — n'est pas gardé.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Service\DiscardedDecisionJournal;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Engine\Concession;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkDecisionRow;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournal;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournalSteps;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionEngine;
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

/** Une partie en mémoire, écrite rang par rang comme `CyberpunkSessionState::write()` l'écrit. */
final class SmallGame
{
    /** @var list<array<string, mixed>> */
    public array $ranks = [];

    /** @var list<GameSnapshot> */
    private array $snapshots = [];

    /** @var array<int, SessionDecision> */
    private array $accepted = [];

    /** @var list<SessionDecision> dans l'ordre où elles sont écrites */
    private array $lines = [];

    private readonly GameSession $session;

    /** @param array{0: string, 1: string} $from le fichier et le chemin de l'état du rang 0 */
    public function __construct(
        array $from,
        public GameState $state,
        private readonly CyberpunkCards $cards,
        private readonly ?Declaration $declaration = null,
    ) {
        $this->session = new GameSession();
        foreach ([0, 1] as $position) {
            $this->session->addSeat(NativeViewGame::seat($position, SeatController::Human, null));
        }
        $this->write(['state' => $from], $state);
    }

    public function referee(): Referee
    {
        return Referee::for($this->state, null, $this->cards->reader(), $this->cards->abilities());
    }

    /** @param array<string, mixed> $rank */
    public function write(array $rank, GameState $state, ?int $copied = null): GameSnapshot
    {
        $snapshot = (new GameSnapshot())->setSession($this->session)->setSequence(count($this->snapshots))
            ->setState($state->toArray())->setSchemaVersion(GameStateVersion::CURRENT);
        if (null !== $copied) {
            $snapshot->setRolledBackFrom($copied);
        }
        $this->ranks[] = $rank;
        $this->state = $state;

        return $this->snapshots[] = $snapshot;
    }

    /** Le pas que les règles imposent ; faux quand elles attendent un siège. */
    public function advance(): bool
    {
        $step = $this->referee()->advance($this->state);
        if (null !== $step) {
            $this->write(['by' => ['kind' => 'imposed']], $step->state);
        }

        return null !== $step;
    }

    /**
     * La réponse d'un siège : acceptée, un rang et sa ligne ; refusée, sa ligne seule.
     *
     * @param array{0: array{0: string, 1: string}, 1: GameState}|null $left l'état écrit à la main que le rang tient à la
     *                                                                       place de celui que la réponse laisse
     */
    public function answer(int $seat, string $action, ?array $left = null): bool
    {
        $offer = $this->referee()->offer($this->state);
        $answer = $this->referee()->answer($this->state, $seat, $action);
        $journal = new DiscardedDecisionJournal();
        if (null === $answer->fact || null === $offer) {
            $rule = (string) $answer->verdict->rule;
            $row = CyberpunkDecisionRow::refused($seat, SeatController::Human, $offer, $action, $rule);
            $reason = (string) $answer->verdict->reason;
            $this->lines[] = $journal->refuse($this->session, count($this->snapshots) - 1, $row, $reason, 'refused');

            return false;
        }
        $by = ['kind' => 'answer', 'seat' => $seat, 'action' => $action, 'decidedBy' => null];
        $snapshot = null === $left
            ? $this->write(['by' => $by], $answer->state)
            : $this->write(['state' => $left[0]], $left[1]);
        $row = CyberpunkDecisionRow::of($answer->fact, $offer, SeatController::Human, null);
        $this->accepted[$snapshot->getSequence()] = $this->lines[] = $journal->record($this->session, $snapshot, $row);

        return true;
    }

    /** La concession d'un siège, refusée quand la partie est finie (`CyberpunkSessionConcede`). */
    public function concede(int $seat): void
    {
        $journal = new DiscardedDecisionJournal();
        $over = $this->state->result;
        if (null !== $over) {
            $row = CyberpunkDecisionRow::concession($seat, SeatController::Human, $over->cause->rule());
            $reason = sprintf('The game is over: seat %d has nothing to concede (1.16).', $seat);
            $this->lines[] = $journal->refuse($this->session, count($this->snapshots) - 1, $row, $reason, 'game_over');

            return;
        }
        $by = ['kind' => 'concession', 'seat' => $seat];
        $snapshot = $this->write(['by' => $by], Concession::of($this->state, $seat));
        $row = CyberpunkDecisionRow::concession($seat, SeatController::Human);
        $this->accepted[$snapshot->getSequence()] = $this->lines[] = $journal->record($this->session, $snapshot, $row);
    }

    /** `/rollback` : un rang de plus, la copie d'un rang plus tôt. */
    public function rollBack(int $rank): void
    {
        $this->write(['copy' => $rank], GameState::fromArray($this->snapshots[$rank]->getState()), $rank);
    }

    /** @return array<string, mixed> le cas, tel que les classes de l'écran le lisent */
    public function served(): array
    {
        $snapshots = new MemorySnapshots($this->snapshots);
        $rows = array_map(static fn (SessionDecision $line): array => [
            'sequence' => $line->getSequence(),
            'seat' => $line->getSeatIndex(),
            'controller' => $line->getController()->value,
            'kind' => $line->getKind(),
            'rule' => $line->getRule(),
            'actionId' => $line->getActionId(),
            'decidedBy' => $line->getDecidedBy(),
            'alternatives' => $line->getAlternatives(),
            'detail' => $line->getDetail(),
            'outcome' => $line->getOutcome()->value,
            'refusedReason' => $line->getRefusedReason(),
            'refusedCode' => $line->getRefusedCode(),
        ], $this->lines);
        $journal = new CyberpunkJournal($snapshots, $this->cards);
        $lines = [];
        foreach (['seat0' => 0, 'seat1' => 1, 'whole' => null] as $reader => $seat) {
            $lines[$reader] = array_map(ParityBodies::json(...), $journal->serve($this->session, $rows, $seat));
        }
        $steps = new CyberpunkJournalSteps(
            $snapshots,
            new MemoryDecisions($this->accepted),
            new CyberpunkSessionEngine($snapshots, new MemoryDeclarations($this->declaration), $this->cards),
        );
        $last = $snapshots->rank(count($this->snapshots) - 1);

        return [
            'ranks' => $this->ranks,
            'after' => hash('sha256', ParityBodies::json($this->state->toArray())),
            'declared' => $this->declaration?->toArray(),
            'rows' => array_map(ParityBodies::json(...), $rows),
            'steps' => $this->living(),
            'lines' => $lines,
            'told' => array_map(ParityBodies::json(...), $steps->of($this->session, $last, $this->state)),
        ];
    }

    /** @return list<int> les rangs vivants qu'un pas imposé a écrits : ceux qu'un retour a laissés n'y sont pas */
    private function living(): array
    {
        $living = [];
        for ($rank = count($this->snapshots) - 1; $rank > 0;) {
            $copied = $this->snapshots[$rank]->getRolledBackFrom();
            if (null === $copied && !isset($this->accepted[$rank])) {
                $living[] = $rank;
            }
            $rank = $copied ?? $rank - 1;
        }

        return array_reverse($living);
    }
}

/** L'état qu'un vecteur suivi écrit à ce chemin ; un nom de cas peut porter un `/`, la plus courte clef l'emporte. */
$read = static function (array $from) use ($json): GameState {
    $node = $json($from[0]);
    $rest = explode('/', substr($from[1], 1));
    while ([] !== $rest) {
        for ($length = 1; $length <= count($rest); ++$length) {
            $key = implode('/', array_slice($rest, 0, $length));
            if (is_array($node) && array_key_exists($key, $node)) {
                $node = $node[$key];
                $rest = array_slice($rest, $length);
                continue 2;
            }
        }
        throw new LogicException($from[1]);
    }

    return GameState::fromArray(json_decode($node, true, 512, JSON_THROW_ON_ERROR));
};

/** La forme d'un cas : ce qui reste quand ses identités, ses cartes, ses textes et ses nombres sont effacés. */
$form = static function (array $case): string {
    $written = preg_replace(
        ['/"text":"(?:[^"\\\\]|\\\\.)*carte cach(?:[^"\\\\]|\\\\.)*"/', '/s[01]-[ml]\d+/',
            '/s[01]-(hand|deck|field|legends|eddies|trash|removed)-\d\d/', '/s[01]-d\d+/',
            '/"(card|at)":"[a-zA-Z0-9.-]+"/', '/"(text|label|refusedReason)":"(?:[^"\\\\]|\\\\.)*"/',
            '/"(actionId|id)":"([a-z_]+)[^"]*"/', '/-?\d+/'],
        ['"text":CACHÉE', 'ID', '$1', 'DIE', '"$1":"X"', '"$1":"T"', '"$1":"$2"', '0'],
        implode("\n", [...$case['lines']['seat0'], ...$case['lines']['seat1'], ...$case['told']]),
    );
    $written = (string) preg_replace('/"alternatives":\[.*?\],"detail"/', '"alternatives":[],"detail"', (string) $written);

    return (string) preg_replace('/("ID"|"DIE"|"[a-z]+"|0)(,\1)+/', '$1', $written);
};

$out = ['states' => [], 'cases' => []];
$forms = [];
$keep = static function (string $name, SmallGame $game, bool $always = false) use (&$out, &$forms, $form): void {
    $case = $game->served();
    $seen = $form($case);
    if (!$always && isset($forms[$seen])) {
        return;
    }
    $forms[$seen] = true;
    $out['cases'][$name] = $case;
};

/** Un état de ce fichier : écrit sous `states`, puis désigné comme ceux des autres vecteurs. */
$own = static function (string $name, array $payload) use (&$out): array {
    $state = GameState::fromArray($payload);
    $out['states'][$name] = ParityBodies::json($state->toArray());

    return [['journal-vector.json', '/states/' . $name], $state];
};

/** L'état avec cette carte sous le deck de son siège, où qu'elle ait été : plus personne ne la voit. */
$buried = static function (GameState $state, string $id): ?array {
    $payload = $state->toArray();
    foreach ($payload['seats'] as $index => $seat) {
        foreach (['hand', 'field', 'legends', 'eddies', 'trash', 'removed'] as $zone) {
            foreach ($seat['zones'][$zone] as $rank => $card) {
                if ($id === $card['id']) {
                    array_splice($payload['seats'][$index]['zones'][$zone], $rank, 1);
                    $payload['seats'][$index]['zones']['deck'][] = [
                        ...$card, 'faceUp' => false, 'state' => null, 'lag' => false, 'equippedTo' => null,
                    ];

                    return $payload;
                }
            }
        }
    }

    return null;
};

/** Le même, pour une source que l'effet tient hors des zones : une carte de plus sous le deck du siège 0. */
$sunk = static function (GameState $state): array {
    $payload = $state->toArray();
    $source = $state->effects->instances()[0]->source;
    $payload['seats'][0]['zones']['deck'][] = [
        'id' => $source->id, 'card' => $source->card, 'owner' => 0, 'faceUp' => false, 'state' => null, 'lag' => false,
        'equippedTo' => null,
    ];

    return $payload;
};

$steps = $json('step-vector.json')['cases'];

// 1. Une partie qui revient en arrière : la mise en place, deux tours, le retour au rang 22, et une autre suite. Les rangs
//    abandonnés gardent leurs lignes de décision et perdent leurs lignes de pas.
$game = new SmallGame(['step-vector.json', '/states/mulligan'], $read(['step-vector.json', '/states/mulligan']), $cards);
$play = static function (SmallGame $game, int $until, bool $last): void {
    while (count($game->ranks) < $until && ($game->advance() || null !== $game->state->request)) {
        if (null !== $game->state->request && count($game->ranks) < $until) {
            $offer = $game->referee()->offer($game->state);
            $actions = $offer->actions;
            $game->answer($offer->request->seat, ($last ? end($actions) : $actions[0])->id);
        }
    }
};
$play($game, 52, false);
$game->answer(0, 'pass_turn');
$game->answer(1, 'pass_turn');
$game->rollBack(22);
$play($game, 72, true);
$game->concede(1);
$game->concede(0);
$keep('un retour arrière, une autre suite, une concession', $game, true);

// 2. Chaque réponse du vecteur des pas : tous les genres de demande et de geste, une fois par forme.
$answers = array_filter($steps, static fn (array $step): bool => 'answer' === $step['by']['kind']);
foreach ($answers as $name => $step) {
    $game = new SmallGame($step['state'], $read($step['state']), $cards);
    if ($game->answer($step['by']['seat'], $step['by']['action'])) {
        $keep($name, $game);
    }
}

// 3. Les mêmes, la source de l'effet, ou celle de l'effet choisi, sous un deck : le siège ne la voit ni avant ni après.
foreach ($answers as $name => $step) {
    $state = $read($step['state']);
    $effects = $state->effects;
    $held = array_map(static fn ($effect): string => $effect->source->id, $effects->instances());
    foreach (array_unique([...$held, ...array_map(static fn ($mark): string => $mark->card, $effects->replaced)]) as $id) {
        $payload = $buried($state, $id);
        if (null === $payload) {
            continue;
        }
        try {
            $game = new SmallGame(['journal-vector.json', '/states/buried ' . $name], GameState::fromArray($payload), $cards);
            if (!$game->answer($step['by']['seat'], $step['by']['action'])) {
                continue;
            }
            $before = count($out['cases']);
            $keep('buried ' . $name, $game);
            if (count($out['cases']) > $before) {
                $own('buried ' . $name, $payload);
            }
        } catch (Throwable) {
            // sans sa source sur le field, le PHP ne sait pas répondre : ce n'est pas un état d'une partie
        }
        break;
    }
}

//    Et une carte que la réponse recache : son joueur la voyait avant, elle est nommée par son identité, personne ne la
//    voit après. Aucun geste ne le fait aujourd'hui, l'état d'après est écrit à la main.
$step = $steps['events/answer/play-jackie-hand play_unit:s0-m01'];
$game = new SmallGame($step['state'], $read($step['state']), $cards);
$game->answer(0, 'play_unit:s0-m01', $own('play_unit, la carte recachée', $buried($game->state, 's0-m01')));
$keep('play_unit, la carte recachée', $game, true);

//    L'inverse : la source d'un effet, sous un deck quand son siège répond, au field après. Et un tour qui change avec la
//    réponse : la ligne garde celui où elle a été donnée.
$name = 'effects/offer/offer-order-effects resolve_effect:e1';
$payload = $sunk($read($steps[$name]['state']));
$buriedState = $own('resolve_effect, la source sous un deck', $payload);
$game = new SmallGame(...[...$buriedState, $cards]);
$game->answer(0, 'resolve_effect:e1');
$keep('resolve_effect, la source sous un deck', $game, true);
$game = new SmallGame(...[...$buriedState, $cards]);
$shown = new SmallGame($steps[$name]['state'], $read($steps[$name]['state']), $cards);
$shown->answer(0, 'resolve_effect:e1');
$game->answer(0, 'resolve_effect:e1', $own('resolve_effect, la source montrée après', $shown->state->toArray()));
$keep('resolve_effect, la source montrée après', $game, true);
$step = $steps['events/answer/play-jackie-hand play_unit:s0-m01'];
$game = new SmallGame($step['state'], $read($step['state']), $cards);
$next = $game->state->toArray();
$game->answer(0, 'pass_turn', $own('pass_turn, le tour suivant', [...$next, 'turn' => $next['turn'] + 1]));
$keep('pass_turn, le tour suivant', $game, true);

//    L'option choisie d'un effet dont la source est cachée : `detail.effect` tait la carte et le texte, la phrase dit
//    l'option quand même.
$step = $steps['effects/offer/offer-choose-option choose_option:o0'];
$payload = $sunk($read($step['state']));
$game = new SmallGame(...[...$own('choose_option, la source sous un deck', $payload), $cards]);
$game->answer(0, 'choose_option:o0');
$keep('choose_option, la source sous un deck', $game, true);

//    Et une offre que ses places rangent autrement que ses identités : les Legends face cachée à l'envers.
foreach ($answers as $name => $step) {
    $payload = $read($step['state'])->toArray();
    $seat = $step['by']['seat'];
    $legends = $payload['seats'][$seat]['zones']['legends'];
    $down = array_filter($legends, static fn (array $legend): bool => !$legend['faceUp']);
    if (!str_starts_with($step['by']['action'], 'call_legend:') || count($down) < 2) {
        continue;
    }
    usort($legends, static fn (array $one, array $other): int => $other['id'] <=> $one['id']);
    $payload['seats'][$seat]['zones']['legends'] = $legends;
    $game = new SmallGame(...[...$own('call_legend, les Legends à l\'envers', $payload), $cards]);
    if ($game->answer($seat, $step['by']['action'])) {
        $keep('call_legend, les Legends à l\'envers', $game, true);
        break;
    }
}

// 4. Les refus. Pour chaque genre de demande : l'autre siège qui prend la réponse, puis le siège demandé qui nomme une carte
//    de la main du Rival, une de son deck, une Legend, un dé et une action d'un autre genre.
$kinds = [];
foreach ($answers as $name => $step) {
    $state = $read($step['state']);
    $kind = $state->request?->kind->value;
    if (null === $kind || isset($kinds[$kind])) {
        continue;
    }
    $kinds[$kind] = true;
    $seat = $state->request->seat;
    $seats = $state->toArray()['seats'];
    $hidden = static fn (int $of, string $zone): string => $seats[$of]['zones'][$zone][0]['id'] ?? 's0-m99';
    foreach ([
        'du siège qui n\'est pas demandé' => [1 - $seat, $step['by']['action']],
        'une carte de la main du Rival' => [$seat, 'play_unit:' . $hidden(1 - $seat, 'hand')],
        'une carte de son propre deck' => [$seat, 'play_gear:' . $hidden($seat, 'deck') . ',' . $hidden($seat, 'field')],
        'une Legend du Rival attaquée' => [$seat, 'attack:' . $hidden($seat, 'field') . ',' . $hidden(1 - $seat, 'legends')],
        'un dé' => [$seat, 'steal_gig:s0-d6'],
        'un identifiant qui ne se lit pas' => [$seat, 'play_unit:' . $hidden(1 - $seat, 'hand') . ',,'],
    ] as $why => [$by, $action]) {
        $game = new SmallGame($step['state'], $state, $cards);
        if (!$game->answer($by, $action)) {
            $keep("refusé, $kind, $why", $game);
        }
    }
}
$step = $steps['un pas imposé vers son état'];
$game = new SmallGame($step['state'], $read($step['state']), $cards);
$game->answer(0, 'pass_turn');
$keep('refusé, rien n\'est demandé', $game, true);

// 5. La concession, pendant la mise en place, au tour, et d'une partie déjà finie.
foreach ($json('concession-vector.json') as $name => $case) {
    if (in_array($case['seat'], [0, 1], true)) {
        $from = ['concession-vector.json', '/' . $name . '/state'];
        $game = new SmallGame($from, $read($from), $cards);
        $game->concede($case['seat']);
        $keep('concession ' . $name, $game);
    }
}

// 6. Les lignes d'un pas imposé, une fois par forme ; puis un rang dont l'état ne se retrouve pas, et une partie sans
//    graine, sa déclaration donnée, absente ou refusée contre son origine.
foreach ($steps as $name => $step) {
    if ('imposed' !== $step['by']['kind']) {
        continue;
    }
    $before = $read($step['state']);
    $given = $step['declared'] ?? null;
    if (isset($step['payload'])) {
        $game = new SmallGame($step['state'], $before, $cards, null === $given ? null : Declaration::fromArray($given));
        $from = ['step-vector.json', '/cases/' . $name . '/payload'];
        $game->write(['state' => $from], $read($from));
        $keep($name, $game, true);
    } elseif (null !== $before->seed) {
        $game = new SmallGame($step['state'], $before, $cards);
        $game->advance();
        $keep($name, $game);
    }
}

$step = $steps['mulligan returned'];
$game = new SmallGame($step['state'], $read($step['state']), $cards);
$game->write(['state' => $step['state']], $game->state);
$keep('un pas qui raconte, vers un autre état', $game, true);

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), "\n";
