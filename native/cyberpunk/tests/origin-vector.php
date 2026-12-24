<?php

/*
 * Le vecteur PHP de l'origine d'une partie (cyberpunk E12/2.1) : ce que `GameOrigin::of()` rend de deux listes, et ce
 * qui le refuse, écrits comme la route `origin` les rend. Relu par `native/cyberpunk/tests/origin_vector.rs`. Il se
 * rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/origin-vector.php \
 *       > native/cyberpunk/tests/origin-vector.json
 *
 * - `pairs` : les 81 paires ordonnées des listes suivies, chacune sur quatre graines dont celle de la mesure ; un état
 *   pesant une dizaine de kilooctets, le vecteur garde le SHA-256 du `result` attendu ;
 * - `fixtures` : l'origine sans graine de chaque partie de `tests/js/e2e/fixtures/cyberpunk-*.json`, et sa déclaration ;
 * - `written` : un `result` entier, pour lire un écart ;
 * - `refused` : une liste ou une déclaration refusée, dans l'ordre de `CyberpunkDeclaredGames::start()` — la forme de la
 *   déclaration, les listes, puis ses ordres contre l'origine —, et `ChanceSource::for()`, la graine OU la déclaration.
 *
 * Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Chance\ChanceSource;
use App\Plugin\CyberpunkTCG\Game\Deck\DeckRefused;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclarationRefused;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredSetupDraws;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredTops;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;

$root = dirname(__DIR__, 3);
$plugin = $root . '/src/Plugin/CyberpunkTCG';
$reader = new GameDeckReader(TrackedPrintedCorpus::fromFile($plugin . '/' . SetupCampaign::CORPUS));
$files = glob($plugin . '/' . SetupCampaign::DECKS . '/*.txt') ?: [];
sort($files);
$lists = [];
foreach ($files as $file) {
    $lists[basename($file, '.txt')] = (string) file_get_contents($file);
}
$tracked = array_keys($lists);
$titles = [];
foreach ($tracked as $name) {
    $titles[$reader->read($lists[$name])->title] = $name;
}

/** Le `result` de la route, une déclaration jugée contre l'origine quand il y en a une. */
$originated = static function (string $first, string $second, ?int $seed, ?Declaration $declaration) use (
    $reader,
    &$lists,
): string {
    $origin = GameOrigin::of($reader->read($lists[$first]), $reader->read($lists[$second]), $seed);
    if (null !== $declaration) {
        DeclaredGame::of($origin, $declaration);
    }

    return ParityBodies::originated(ParityBodies::json($origin->toArray()));
};

$pairs = [];
foreach ($tracked as $i => $first) {
    foreach ($tracked as $j => $second) {
        $seeds = [];
        foreach ([count($tracked) * $i + $j, -7, 20261224, PHP_INT_MAX] as $seed) {
            $seeds[] = ['seed' => $seed, 'sha256' => hash('sha256', $originated($first, $second, $seed, null))];
        }
        $pairs[] = ['decks' => [$first, $second], 'origins' => $seeds];
    }
}

$fixtures = [];
foreach (glob($root . '/tests/js/e2e/fixtures/cyberpunk-*.json') ?: [] as $file) {
    $fixture = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    $decks = array_map(
        static fn (string $title): string => $titles[$title] ?? throw new LogicException($title),
        $fixture['decks'],
    );
    $fixtures[] = [
        'name' => basename($file, '.json'),
        'decks' => $decks,
        'declared' => $fixture['declaration'],
        'sha256' => hash('sha256', $originated(
            $decks[0],
            $decks[1],
            null,
            Declaration::fromArray($fixture['declaration']),
        )),
    ];
}

// ─── Les refus ─────────────────────────────────────────────────────────────────────────────────────────────────────

$lists['two_legends'] = str_replace("1 Padre: Man of the Cross\n", '', $lists['gig_control_ggy']);
$lists['no_title'] = str_replace("# gig control GGY\n", '', $lists['gig_control_ggy']);
$refused = [];
$refuse = static function (string $name, array $decks, ?int $seed, ?array $declared) use (
    &$refused,
    &$lists,
    $reader,
    $originated,
): void {
    try {
        $declaration = null === $declared ? null : Declaration::fromArray($declared);
        if ((null === $seed) === (null === $declaration)) {
            $origin = GameOrigin::of($reader->read($lists[$decks[0]]), $reader->read($lists[$decks[1]]), $seed);
            ChanceSource::for($seed, null === $declaration
                ? null
                : new DeclaredSetupDraws($declaration, new DeclaredTops($declaration, $origin)));
        }
        $originated($decks[0], $decks[1], $seed, $declaration);
    } catch (DeckRefused $refusal) {
        $why = ['code' => 'deck_refused', 'rule' => $refusal->rules()[0] ?? null];
    } catch (DeclarationRefused | InvalidArgumentException $refusal) {
        $why = ['code' => 'bad_request'];
    }
    $refused[] = ['name' => $name, 'decks' => $decks, 'seed' => $seed, 'declared' => $declared]
        + ($why ?? throw new LogicException($name . ' : accepté.')) + ['message' => $refusal->getMessage()];
};
$both = ['gig_control_ggy', 'hanako_control_bbg'];
$shape = ['rolls' => [[3, 3]]];
$order = ['rolls' => [[14, 9]], 'decks' => [['nobody'], []]];

$refuse('deck-of-seat-0', ['two_legends', 'hanako_control_bbg'], 7, null);
$refuse('deck-of-seat-1', ['gig_control_ggy', 'two_legends'], 7, null);
$refuse('deck-of-seat-0-first', ['no_title', 'two_legends'], 7, null);
$refuse('deck-of-a-declared-game', ['gig_control_ggy', 'two_legends'], null, ['rolls' => [[14, 9]]]);
$refuse('no-seed-no-declaration', $both, null, null);
$refuse('seed-and-declaration', $both, 7, ['rolls' => [[14, 9]]]);
$refuse('declaration-empty', $both, null, []);
$refuse('declaration-unknown-key', $both, null, ['rolls' => [[14, 9]], 'dice' => []]);
$refuse('declaration-tie', $both, null, $shape);
$refuse('declaration-gigs', $both, null, ['rolls' => [[14, 9]], 'gigs' => [[21], []]]);
$refuse('order-of-an-unknown-card', $both, null, $order);
$refuse('order-of-another-pile', $both, null, ['rolls' => [[14, 9]], 'decks' => [[], ['s0-m01']]]);
$refuse('order-past-the-list', $both, null, ['rolls' => [[14, 9]], 'mulligans' => [['s0-m41'], []]]);
$refuse('order-twice', $both, null, ['rolls' => [[14, 9]], 'legends' => [[], ['s1-l2', 's1-l2']]]);
$refuse('order-too-many-copies', $both, null, [
    'rolls' => [[14, 9]],
    'decks' => [array_fill(0, 4, 'corpo-security'), []],
]);
$refuse('shape-before-the-decks', ['two_legends', 'hanako_control_bbg'], null, $shape);
$refuse('decks-before-the-orders', ['two_legends', 'hanako_control_bbg'], null, $order);

// Une déclaration vide est `[]` en PHP, `{}` sur la route.
$refused = array_map(
    static fn (array $case): array => [...$case, 'declared' => [] === $case['declared']
        ? new stdClass()
        : $case['declared']],
    $refused,
);

echo json_encode(
    [
        'lists' => $lists,
        'pairs' => $pairs,
        'fixtures' => $fixtures,
        'written' => ['decks' => $both, 'seed' => 1, 'result' => $originated($both[0], $both[1], 1, null)],
        'refused' => $refused,
    ],
    JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
), "\n";
