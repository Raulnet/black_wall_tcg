<?php

/*
 * LA DÉCLARATION D'UNE PARTIE JOUÉE À GRAINE — l'outil d'AUTEUR des parties de fixture One Piece (task 242).
 *
 * Une partie de fixture se crée sous une graine nulle, ses tirages et les réponses des deux sièges déclarés (ADR 0493,
 * 0495) : elle est écrite pour atteindre la position voulue. Les positions que les scénarios e2e jouaient jusqu'ici
 * étaient atteintes par une partie à GRAINE, conduite par une politique de routes fixe ; ce script relit une telle
 * partie, déjà jouée dans une base, et en écrit la déclaration qui la rejoue sans graine :
 *
 *   - les tirages, dans l'ordre du moteur (E5/5.4 `#declarer-une-partie`) : rang 0 et 1 l'ordre des deux decks après
 *     leur mélange (5.2.1.2), rang 2 le siège à qui `first_or_second` est posée (5.2.1.4), puis un ordre par repioche
 *     (5.2.1.6.1). Un mélange d'effet (« shuffle your deck ») n'est pas relu : le script s'arrête et le dit ;
 *   - les réponses de chaque siège CPU, dans l'ordre (`session_decisions.detail.answers`, un jeu et son paiement
 *     comptent deux), et les gestes de chaque siège humain (`action_id` des lignes acceptées) ;
 *   - les identités : un ordre déclaré nomme des NUMÉROS, et le moteur prend la première copie restante d'un numéro
 *     (`DeclaredDraws::ordered()`). Deux copies d'une même carte peuvent donc changer d'identité entre la partie à
 *     graine et la partie déclarée ; le script rejoue ce choix et réécrit chaque identité des réponses.
 *
 * Il ne lit que des lignes (PDO), ne joue rien et n'écrit rien en base : la partie déclarée est jouée, et ses points
 * affirmés, par `app:e2e:fixture:record` sous `APP_ENV=test`. Une partie qui porte un retour arrière est refusée — sa
 * suite n'est pas une seule ligne de jeu.
 *
 * Usage, dans le conteneur php :
 *   php tools/e2e/onepiece/declaration-from-session.php "$DATABASE_URL" <sessionId> [<lastRank>]
 * Écrit sur la sortie standard la définition d'une fixture (`E2eFixtureFile#fichier`), ses `points` vides. Avec
 * `lastRank` (le dernier point de la fixture), les gestes du siège humain s'arrêtent à ce rang : ceux d'après sont
 * ceux que le scénario joue lui-même depuis son point, et certains ne se rejouent pas par les routes seules (un geste
 * du tampon de paiement n'écrit ni rang ni décision). Les réponses du CPU, elles, sont toutes gardées.
 */

declare(strict_types=1);

if (!\in_array($argc, [3, 4], true)) {
    fwrite(STDERR, "usage: declaration-from-session.php <database-url> <session-id> [<last-rank>]\n");
    exit(2);
}
$until = 4 === $argc ? (int) $argv[3] : null;

$url = parse_url($argv[1]);
$pdo = new PDO(
    sprintf('pgsql:host=%s;port=%d;dbname=%s', $url['host'], $url['port'] ?? 5432, ltrim($url['path'], '/')),
    $url['user'],
    $url['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);
$session = (int) $argv[2];

$row = $pdo->query("SELECT rng_seed FROM game_sessions WHERE id = {$session}")->fetch(PDO::FETCH_ASSOC)
    ?: fail("no session {$session}");
$seats = $pdo->query(
    "SELECT s.position, s.controller, s.behaviour, s.display_name, d.name AS deck
     FROM game_session_seats s LEFT JOIN deck d ON d.id = s.deck_id
     WHERE s.session_id = {$session} ORDER BY s.position",
)->fetchAll(PDO::FETCH_ASSOC);
$snapshots = $pdo->query(
    "SELECT sequence, state, rolled_back_from FROM game_snapshots WHERE session_id = {$session} ORDER BY sequence",
)->fetchAll(PDO::FETCH_ASSOC);
$decisions = $pdo->query(
    "SELECT sequence, seat_index, controller, action_id, detail FROM session_decisions
     WHERE session_id = {$session} AND outcome = 'accepted' ORDER BY sequence, id",
)->fetchAll(PDO::FETCH_ASSOC);

$states = [];
foreach ($snapshots as $snapshot) {
    if (null !== $snapshot['rolled_back_from']) {
        fail(sprintf('rank %d is a rollback: the game is not one line of play', $snapshot['sequence']));
    }
    $states[(int) $snapshot['sequence']] = json_decode($snapshot['state'], true, flags: JSON_THROW_ON_ERROR);
}
$byRank = [];
foreach ($decisions as $decision) {
    $byRank[(int) $decision['sequence']] = $decision;
}

$numbers = [];
foreach ($states as $state) {
    foreach ($state['seats'] as $seat) {
        foreach ($seat['zones'] as $cards) {
            foreach ($cards as $card) {
                $numbers[$card['id']] = $card['card'];
            }
        }
    }
}

$sigma = [];
$draws = [];
$ranks = array_keys($states);
for ($i = 1, $n = count($ranks); $i < $n; ++$i) {
    $before = $states[$ranks[$i - 1]];
    $after = $states[$ranks[$i]];
    if ($after['draws'] === $before['draws']) {
        continue;
    }
    if (0 === $before['draws']) {
        foreach ([0, 1] as $seat) {
            $draws[] = shuffled($sigma, $numbers, ids($before, $seat, 'deck'), ids($after, $seat, 'deck'));
        }
        $draws[] = $after['pending']['seat'] ?? fail('no first_or_second after the setup draws');
        if (3 !== $after['draws']) {
            fail(sprintf('rank %d draws %d times at the setup', $ranks[$i], $after['draws']));
        }
        continue;
    }
    $decision = $byRank[$ranks[$i]] ?? null;
    $seat = null === $decision ? null : (int) $decision['seat_index'];
    if (null === $seat || 1 !== $after['draws'] - $before['draws'] || 0 !== $after['turn']) {
        fail(sprintf('rank %d draws outside a redraw of the setup: not read by this script', $ranks[$i]));
    }
    $draws[] = shuffled(
        $sigma,
        $numbers,
        [...ids($before, $seat, 'deck'), ...ids($before, $seat, 'hand')],
        [...ids($after, $seat, 'hand'), ...ids($after, $seat, 'deck')],
    );
}

$answers = [[], []];
$acts = [];
foreach ($decisions as $decision) {
    $seat = (int) $decision['seat_index'];
    $detail = json_decode((string) $decision['detail'], true, flags: JSON_THROW_ON_ERROR);
    if ('human' === $decision['controller']) { // the answers that led to its fact, each one a gesture of the routes
        if (null !== $until && (int) $decision['sequence'] > $until) {
            continue;
        }
        foreach ($detail['answers'] ?? [$decision['action_id']] as $one) {
            $acts[] = [$seat, renamed($sigma, $one)];
        }
        continue;
    }
    $cpu = $detail['answers'] ?? fail(sprintf('rank %d: a CPU line without its answers', $decision['sequence']));
    foreach ($cpu as $one) {
        $answers[$seat][] = renamed($sigma, $one);
    }
}

echo json_encode([
    'game' => 'one_piece',
    'decks' => array_column($seats, 'deck'),
    'seats' => array_map(static fn (array $seat): array => 'human' === $seat['controller']
        ? ['controller' => 'human', 'user' => 'player', 'name' => $seat['display_name']]
        : ['controller' => 'cpu', 'behaviour' => $seat['behaviour'], 'name' => $seat['display_name']], $seats),
    'declaration' => ['draws' => $draws, 'answers' => $answers],
    'acts' => $acts,
    'points' => [],
    'harvestedFrom' => ['session' => $session, 'seed' => $row['rng_seed'], 'ranks' => max($ranks)],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";

/** @return list<string> */
function ids(array $state, int $seat, string $zone): array
{
    return array_column($state['seats'][$seat]['zones'][$zone], 'id');
}

/**
 * The order to declare for one shuffle, and the identities the declared game gives: `DeclaredDraws::ordered()` takes,
 * for each number of the order, the first copy of it left in its input — the input of the declared game being the
 * seeded input renamed by `$sigma`.
 *
 * @param array<string, string> $sigma   seeded identity => declared identity
 * @param list<string>          $input   seeded identities, in the order the engine hands them to the shuffle
 * @param list<string>          $output  seeded identities, in the order the shuffle gave
 *
 * @return list<string>
 */
function shuffled(array &$sigma, array $numbers, array $input, array $output): array
{
    $left = array_map(static fn (string $id): string => $sigma[$id] ?? $id, $input);
    $renamed = [];
    foreach ($output as $id) {
        foreach ($left as $index => $candidate) {
            if ($numbers[$candidate] === $numbers[$id]) {
                $renamed[$id] = $candidate;
                unset($left[$index]);
                continue 2;
            }
        }
        fail("no copy of {$numbers[$id]} left for {$id}");
    }
    foreach ($renamed as $id => $declared) {
        $sigma[$id] = $declared;
    }

    return array_map(static fn (string $id): string => $numbers[$id], $output);
}

function renamed(array $sigma, string $answer): string
{
    $rename = static fn (array $m): string => $sigma[$m[0]] ?? $m[0];

    return (string) preg_replace_callback('/s[01]-c\d+/', $rename, $answer);
}

function fail(string $message): never
{
    fwrite(STDERR, "refused: {$message}\n");
    exit(1);
}
