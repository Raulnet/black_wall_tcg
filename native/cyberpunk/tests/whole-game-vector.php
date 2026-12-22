<?php

/*
 * Le vecteur PHP de la partie entière (cyberpunk E11/4.2) : ce que le harnais de parité, qui n'envoie que les neuf
 * listes suivies et `trace: false`, n'atteint pas. Relu par `native/cyberpunk/tests/whole_game_vector.rs`. Il se
 * rejoue dans le conteneur php :
 *
 *   docker compose exec -T php php native/cyberpunk/tests/whole-game-vector.php \
 *       > native/cyberpunk/tests/whole-game-vector.json
 *
 * - `decks` : des textes de liste lus par `GameDeckReader` — acceptés (le titre, les cartes par exemplaire) ou refusés
 *   (le message entier de `DeckRefused`, sa première règle). `renamed` renomme des cartes du corpus, pour la règle
 *   3.9.3 qu'aucun nom imprimé n'exerce aujourd'hui (l'esperluette) ;
 * - `games` : des parties rejouées avec leur trace ENTIÈRE, sur des graines hors des 81 mesurées ; le vecteur garde le
 *   SHA-256 du `result` attendu, dont la trace pèse plusieurs mégaoctets.
 * - `raises` : une partie sur laquelle le PHP LÈVE — Adam Smasher: Metal Over Meat vainc toutes les Units d'en face,
 *   Jackie Welles: Mama's Favorite est vaincue à la place de l'une d'elles, et le remplacement qu'elle offrait encore
 *   aux autres ne se retrouve dans aucune aire. Un défaut du moteur PHP, rapporté par la fiche 4.2 et reproduit tel quel.
 *
 * Aucun fichier de `Game/` n'est modifié.
 */

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\PrintedCard;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Deck\DeckRefused;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityBodies;
use App\Plugin\CyberpunkTCG\Native\Parity\ParityReplay;

$plugin = dirname(__DIR__, 3) . '/src/Plugin/CyberpunkTCG';
$cards = AbilityCharacteristics::inPlugin($plugin, SetupCampaign::CORPUS);
$corpus = json_decode((string) file_get_contents($plugin . '/' . SetupCampaign::CORPUS), true, 512, JSON_THROW_ON_ERROR);
$list = static fn (string $name): string
    => (string) file_get_contents($plugin . '/' . SetupCampaign::DECKS . '/' . $name . '.txt');

$decks = [];
$deck = static function (string $name, string $text, array $renamed = []) use (&$decks, $corpus): void {
    foreach ($corpus['cards'] as $index => $card) {
        $corpus['cards'][$index]['name'] = $renamed[$card['slug']] ?? $card['name'];
    }
    $entry = ['text' => $text, 'renamed' => (object) $renamed];
    try {
        $read = (new GameDeckReader(TrackedPrintedCorpus::fromArray($corpus)))->read($text);
        $slugs = static fn (array $cards): array => array_map(static fn (PrintedCard $card): string => $card->slug, $cards);
        $entry += ['title' => $read->title, 'legends' => $slugs($read->legends), 'main' => $slugs($read->main)];
    } catch (DeckRefused $refused) {
        $entry += ['refused' => $refused->getMessage(), 'rule' => $refused->rules()[0] ?? null];
    }
    $decks[$name] = $entry;
};

$gig = $list('gig_control');
$swap = static function (string $from, string $to) use ($gig): string {
    str_contains($gig, $from) || throw new LogicException($from);

    return str_replace($from, $to, $gig);
};

// ─── Des listes acceptées, la forme du texte changée ───────────────────────────────────────────────────────────────

$deck('accepted', $gig);
$deck('accepted-sideboard', $list('ola_rrg'));
$deck('accepted-crlf-bom', "\u{FEFF}" . str_replace("\n", "\r\n", $gig));
$deck('accepted-unicode-breaks', strtr($gig, ["\n3 Riot" => "\u{2028}3 Riot", "\n2 MaxTac S" => "\x0C2 MaxTac S"]));
$deck('accepted-case-and-spaces', $swap('3 Corpo Security', "  3\u{A0} \tcORPO sECURITY\t"));
$deck('accepted-accents-case', strtr($gig, ['3 Corpo Security' => '3 GILDED MATÓN']));
$deck('accepted-colon-spacing', $swap('Sandayu Oda: Hanako', 'Sandayu Oda  :Hanako'));
$deck('accepted-headings', strtr($gig, ['// Units (15)' => '//uNITS', '// Gears (12)' => '//  Gears( 99 )', '// Legends (3)' => "// Legends\u{A0}"]));
$deck('accepted-comments', "// comment first, the title after\n// (3)\n" . $swap('// Gears (12)', "// sided in against Gigs\n//\n// Éa! no\n// 3 cards\n// \u{2160}\n// Gears (12)"));
$deck('accepted-quantity-zeros', $swap('3 Riot Shield', '003 Riot Shield'));

// ─── Refusées par le format du texte ───────────────────────────────────────────────────────────────────────────────

$deck('empty', '');
$deck('blank', "\n");
$deck('no-title', $swap("# gig control\n", ''));
$deck('empty-title', $swap('# gig control', '#  '));
$deck('second-title', $swap('// Units (15)', "# again\n// Units (15)"));
$deck('second-title-empty', $swap('// Units (15)', "#\n// Units (15)"));
$deck('unknown-heading', $swap('// Gears (12)', '// Eddies (5)'));
$deck('unknown-heading-accent', $swap('// Gears (12)', '// Équipements'));
$deck('unknown-heading-counted-by-a-word', $swap('// Gears (12)', '// Eddies (x)'));
$deck('malformed-heading-no-parenthesis', $swap('// Gears (12)', '// Gears 12'));
$deck('malformed-heading-word', $swap('// Gears (12)', '// Gears (x)'));
$deck('malformed-heading-empty', $swap('// Gears (12)', '// Gears ()'));
$deck('malformed-heading-tail', $swap('// Gears (12)', '// Gears (12) x'));
$deck('malformed-heading-open', $swap('// Gears (12)', '// Gears (12'));
$deck('malformed-heading-digits', $swap('// Gears (12)', "// Gears (\u{0661})"));
$deck('no-heading', $swap("// Legends (3)\n", ''));
$deck('quantity-missing', $swap('3 Corpo Security', 'Corpo Security'));
$deck('quantity-x3', $swap('3 Corpo Security', 'x3 Corpo Security'));
$deck('quantity-3x', $swap('3 Corpo Security', '3x Corpo Security'));
$deck('quantity-decimal', $swap('3 Corpo Security', '2.5 Corpo Security'));
$deck('quantity-arabic-digit', $swap('3 Corpo Security', "\u{0663} Corpo Security"));
$deck('quantity-superscript', $swap('3 Corpo Security', "\u{00B3} Corpo Security"));
$deck('quantity-zero', $swap('3 Corpo Security', '00 Corpo Security'));
$deck('quantity-zero-no-name', $swap('3 Corpo Security', '0'));
$deck('leading-nbsp', $swap('3 Corpo Security', "\u{A0}3 Corpo Security"));
$deck('name-missing', $swap('3 Corpo Security', '3'));
$deck('name-missing-before-heading', "# t\n3");
$deck('name-half', $swap('Sandayu Oda: Hanako\'s Guardian', 'Sandayu Oda:'));
$deck('name-other-half', $swap('Sandayu Oda: Hanako\'s Guardian', ': Hanako\'s Guardian'));
$deck('several-format-faults', "3 Corpo Security\n# late\n// Eddies (5)\n1 a\n// Units (x)\n2.5 b\n");

// ─── Refusées par un nom ───────────────────────────────────────────────────────────────────────────────────────────

$deck('unknown-cards', strtr($gig, ['Corpo Security' => 'Corpo Securité', '3 Riot Shield' => '3 Riot: Shield: Again']));
$deck('unknown-in-sideboard', $gig . "\n// Sideboard (1)\n1 Nobody\n");

// Une quantité qui déborde l'entier du PHP n'est pas un cas : la somme de son en-tête y lève une `TypeError`.

// ─── Refusées par 7.3 ──────────────────────────────────────────────────────────────────────────────────────────────

$deck('two-legends', $swap("1 Padre: Man of the Cross\n", ''));
$deck('no-legend', "# t\n// Units\n3 Corpo Security\n");
$deck('unit-in-legends', $swap('1 Padre: Man of the Cross', '1 Corpo Security'));
$deck('legend-in-main', $swap('2 Sandayu Oda: Hanako\'s Guardian', '2 Padre: Man of the Cross'));
$deck('main-39', $swap('3 Corpo Security', '2 Corpo Security'));
$deck('accepted-main-50', $gig . "\n3 Gilded Matón\n3 Corporate Surveillance\n3 Cyberpsychosis\n1 Kiroshi Optics\n");
$deck('main-51', $gig . "\n3 Gilded Matón\n3 Corporate Surveillance\n3 Cyberpsychosis\n2 Kiroshi Optics\n");
$deck('four-copies', $swap('3 Corpo Security', '4 Corpo Security'));
$deck('four-copies-in-two-lines', $swap('3 Riot Shield', "2 Riot Shield\n1 Mantis Blades\n2 riot shield"));
$deck('four-copies-with-sideboard', $gig . "\n// Sideboard (3)\n2 Take Control\n1 Memory Relapse\n2 Corpo Security\n");
$deck('huge-quantity', $swap('3 Corpo Security', '9000000000 Corpo Security'));
$deck('one-legend-twice', strtr($gig, ['1 Hanako Arasaka: Daughter of the Emperor' => '2 Hanako Arasaka: Daughter of the Emperor', "1 Padre: Man of the Cross\n" => '']));
$deck('two-legends-one-name', strtr($gig, ['Hanako Arasaka: Daughter of the Emperor' => 'V: Corporate Exile', 'Padre: Man of the Cross' => 'V: Streetkid']));
$slug = static fn (string $name): string => (new TrackedPrintedCorpus(array_values(array_map(
    static fn (array $c): PrintedCard => $cards->corpus()->card($c['slug']),
    $corpus['cards'],
))))->named($name)?->slug ?? throw new LogicException($name);
$padre = $slug('Padre: Man of the Cross');
$deck('ampersand-first-half', strtr($gig, ['Hanako Arasaka: Daughter of the Emperor' => 'V: Streetkid', 'Padre:' => 'Padre & V:']), [$padre => 'Padre & V']);
$deck('ampersand-no-shared-half', $swap('Padre:', 'Padre & V:'), [$padre => 'Padre & V']);
$deck('ram-over', strtr($gig, ['Hanako Arasaka: Daughter of the Emperor' => 'V: Streetkid', 'Kerry Eurodyne: Axe, Attitude, Audience' => 'Jackie Welles: Pour One Out For Me']));
$deck('ram-none', strtr($gig, ['Padre: Man of the Cross' => 'Rebecca: Having a Moment', '3 Riot Shield' => '3 Guts: Rebecca\'s Carnage']));
$deck('ram-none-in-sideboard', $gig . "\n// Sideboard\n1 Guts: Rebecca's Carnage\n1 Padre: Man of the Cross\n");
$deck('every-rule', "# all\n// Legends\n2 V: Streetkid\n1 Corpo Security\n// Units\n5 Guts: Rebecca's Carnage\n1 Padre: Man of the Cross\n");

// ─── Des parties entières, leur trace gardée ───────────────────────────────────────────────────────────────────────

$raises = [];
$games = [];
foreach ([['ola_rrg_jackie', 'relic_smasher', 5610], ['gig_control', 'hanako_control', 1001], ['ideal_blue_mono', 'yyr', -7], ['relic_smasher', 'ola_rrg', PHP_INT_MAX]] as [$first, $second, $seed]) {
    $reader = new GameDeckReader($cards->corpus());
    $origin = GameOrigin::of($reader->read($list($first)), $reader->read($list($second)), $seed);
    $referee = Referee::for($origin, null, $cards, $cards->abilities());
    $replay = new ParityReplay($origin);
    $trace = [];
    while (null === $replay->state->result) {
        try {
            $step = $referee->advance($replay->state);
        } catch (LogicException $raised) {
            $raises[] = [
                'decks' => [['name' => $first, 'list' => $list($first)], ['name' => $second, 'list' => $list($second)]],
                'seed' => $seed,
                'turn' => $replay->state->turn,
                'message' => $raised->getMessage(),
                'state' => $replay->state->toArray(),
            ];
            continue 2;
        }
        if (null !== $step) {
            [$state, $fact, $moved] = [$step->state, null, '{"step":' . ParityBodies::json($step->toArray())];
        } else {
            $offer = $referee->offer($replay->state) ?? throw new LogicException('Rien de demandé.');
            $action = CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
            $answer = $referee->answer($replay->state, $offer->request->seat, $action);
            $fact = $answer->fact ?? throw new LogicException((string) $answer->verdict->reason);
            [$state, $moved] = [$answer->state, '{"fact":' . ParityBodies::json($fact->toArray())];
        }
        $json = ParityBodies::json($state->toArray());
        $trace[] = $moved . ',"state":' . $json . '}';
        $replay->moved($state, $json, $trace[array_key_last($trace)], $fact);
    }
    $untraced = ParityBodies::played(
        $replay->origin,
        '[' . implode(',', $replay->facts) . ']',
        $replay->json,
        $replay->fingerprint(),
    );
    $games[] = [
        'decks' => [['name' => $first, 'list' => $list($first)], ['name' => $second, 'list' => $list($second)]],
        'seed' => $seed,
        'turn' => $replay->state->turn,
        'result' => $replay->state->result->toArray(),
        'entries' => count($trace),
        'fingerprint' => $replay->fingerprint(),
        'traced' => hash('sha256', substr($untraced, 0, -strlen('null}')) . '[' . implode(',', $trace) . ']}'),
        'untraced' => hash('sha256', $untraced),
    ];
}

echo json_encode(
    ['decks' => $decks, 'games' => $games, 'raises' => $raises],
    JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
), "\n";
