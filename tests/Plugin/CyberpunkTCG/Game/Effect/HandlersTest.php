<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\KnowledgeAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\CompareCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\PlayTrigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\TestCase;

/**
 * The register of the handlers — cyberpunk E8/2.12: what it declares is what the register of the engine declares, and
 * a line the register calls executed is one the handlers read whole.
 */
final class HandlersTest extends TestCase
{
    /**
     * The lines the tracked register executes (E8/2.19: seventy; E8/2.20: 103, the persistent lines; E8/2.22: 137, the
     * effect keywords; E8/2.23.3: 188, the events and conditions left).
     */
    private const array EXECUTED = [
        '6th-street-recruits#0', 'adam-smasher-ender-of-legends#0', 'adam-smasher-ender-of-legends#1',
        'adam-smasher-metal-over-meat#0', 'adrenaline-converter#1', 'afterparty-at-lizzie-s#0', 'all-is-lost#0',
        'alt-cunningham-mother-of-daemons#0', 'alt-cunningham-mother-of-daemons#1',
        'alt-cunningham-soulkiller-architect#0', 'alt-cunningham-soulkiller-architect#1', 'appetite-for-destruction#0',
        'arasaka-emergency-radioport#1', 'augmented-negotiators#0', 'augmented-negotiators#1', 'bonnie-and-clyde#0',
        'bootleg-black-sapphire-show#0', 'bootleg-black-sapphire-show#1', 'caliber-totentanz-s-top-dog#0',
        'caliber-totentanz-s-top-dog#1', 'carnage-at-the-colosseum#0', 'carnage-at-the-colosseum#1', 'chrome-fang#0',
        'chrome-reverie#0', 'corpo-security#0', 'corpo-security#1', 'corporate-surveillance#0', 'cyberpsychosis#0',
        'deadman-transmitter#1', 'delamain-cab#0', 'delamain-rideshare-ai#0', 'detonate#0',
        'dexter-deshawn-off-the-grid#0', 'dexter-deshawn-off-the-grid#1', 'dexter-deshawn-off-the-grid#2',
        'dexter-deshawn-one-last-chance#0', 'dexter-deshawn-one-last-chance#1', 'don-t-fear-the-reaper#0',
        'dum-dum-maelstrom-triggerman#0', 'dum-dum-maelstrom-triggerman#1', 'dying-night-v-s-pistol#1',
        'el-sombrero-n-la-venganza-lenta#0', 'evelyn-parker-beautiful-enigma#0', 'evelyn-parker-beautiful-enigma#1',
        'evelyn-parker-scheming-siren#0', 'field-operator#0', 'floor-it#0', 'fool-on-the-hill#0', 'gilded-mato-n#0',
        'gorilla-arms#1', 'goro-takemura-hands-unclean#0', 'goro-takemura-hands-unclean#1',
        'goro-takemura-losing-his-way#0', 'goro-takemura-vengeful-bodyguard#0', 'goro-takemura-vengeful-bodyguard#1',
        'gunpoint-diplomacy#0', 'gunpoint-diplomacy#1', 'hacked-corpo#0', 'hanako-arasaka-daughter-of-the-emperor#0',
        'hanako-arasaka-daughter-of-the-emperor#1', 'hanako-arasaka-in-a-gilded-cage#0', 'heywood-ripperdoc#0',
        'industrial-assembly#0', 'jacked-in-voodoo-boy#0', 'jackie-welles-mama-s-favorite#0',
        'jackie-welles-mama-s-favorite#1', 'jackie-welles-pour-one-out-for-me#0', 'jackie-welles-ride-or-die-choom#0',
        'jackie-welles-ride-or-die-choom#1', 'japantown-jonin#0', 'johnny-silverhand-never-stop-fighting#0',
        'johnny-silverhand-never-stop-fighting#1', 'johnny-silverhand-rocking-renegade#0',
        'judy-a-lvarez-braindance-maestro#0', 'judy-a-lvarez-braindance-maestro#1', 'judy-a-lvarez-nothing-to-doubt#0',
        'kerry-eurodyne-axe-attitude-audience#0', 'kerry-eurodyne-axe-attitude-audience#1',
        'kerry-eurodyne-the-last-rockerboy#0', 'kiroshi-optics#1', 'la-llorona-ghost-of-the-past#0',
        'la-llorona-ghost-of-the-past#1', 'les-e-le-mens#0', 'live-with-the-aftermath#0',
        'lizzy-wizzy-delicate-weapon#0', 'lizzy-wizzy-delicate-weapon#1', 'lucyna-kushinada-fresh-beginnings#0',
        'maelstrom-goons#0', 'maelstrom-zealots#0', 'maman-brigitte-spirit-of-death#0', 'mandibular-upgrade#1',
        'maxtac-av#0', 'maxtac-heavy#0', 'maxtac-squadron#0', 'maxtac-suppression-team#0', 'memory-relapse#0',
        'meredith-stout-stone-cold-corpo#0', 'meredith-stout-stone-cold-corpo#1', 'meredith-stout-stone-cold-corpo#2',
        'minotaur#0', 'misty-olszewski-mender-of-broken-spirits#0', 'misty-olszewski-mender-of-broken-spirits#1',
        'modded-kusanagi#0', 'modded-kusanagi#1', 'modded-muramasa#0', 'mox-inciters#0', 'mox-inciters#1',
        'mt0d12-flathead#0', 'muamar-reyes-el-capita-n#0', 'muamar-reyes-el-capita-n#1', 'muamar-reyes-el-capita-n#2',
        'nadia-fighting-through-grief#0', 'netwatch-netdriver#1', 'nocturne-op55-n1#0', 'nocturne-op55-n1#1',
        'octant#0', 'offduty-malfini#0', 'over-the-edge#0', 'overwatch-panam-s-gift#1', 'pacifica-netrunner#0',
        'padre-man-of-the-cross#0', 'padre-man-of-the-cross#1', 'padre-man-of-the-cross#2',
        'panam-palmer-nomad-cavalry#0', 'panam-palmer-nomad-cavalry#1', 'panam-palmer-strength-through-family#0',
        'panam-palmer-strength-through-family#1', 'peace-offering#0', 'pepe-najarro-working-doubles#0',
        'placide-voodoo-sentinel#0', 'pyramid-song#0', 'pyramid-song#1', 'reboot-optics#0', 'riding-nomad#0',
        'riot-shield#1', 'riot-shield#2', 'rita-wheeler-no-stupid-questions#0', 'rita-wheeler-no-stupid-questions#1',
        'river-ward-detective-on-the-hunt#0', 'river-ward-detective-on-the-hunt#1', 'rogue-amendiares-preem-solo#0',
        'rogue-amendiares-preem-solo#1', 'rogue-amendiares-queen-of-the-afterlife#0',
        'rogue-amendiares-queen-of-the-afterlife#1', 'royce-don-t-call-me-simon#0', 'royce-psycho-on-the-edge#0',
        'royce-psycho-on-the-edge#1', 'ruthless-lowlife#0', 'saburo-arasaka-stubborn-patriarch#0', 'safety-override#0',
        'sandayu-oda-hanako-s-guardian#0', 'sandayu-oda-hanako-s-guardian#1', 'sandevistan#1',
        'sasha-yakovleva-won-t-let-you-down#0', 'sasha-yakovleva-won-t-let-you-down#1',
        'sasha-yakovleva-won-t-let-you-down#2', 'satori-sword-of-saburo#1', 'saul-bright-stormrider#0',
        'saul-bright-stormrider#1', 'screw-lovelorn-fool#0', 'secondhand-bombus#0', 'shattered-memories#0',
        'shattered-memories#1', 'sketchy-ripper#0', 'swordwise-huscle#0', 'synapse-burnout#0',
        't-bug-amateur-philosopher#0', 'take-control#0', 'tetratronic-rippler#1', 'the-heist#0',
        'the-relic-experimental-biochip#0', 'three-mouths-one-desire#0', 'towerfall#0', 'towerfall#1',
        'trauma-team-operatives#0', 'trust-no-one#0', 'tyger-s-whisper#0', 'unlikely-bond#0', 'v-corporate-exile#0',
        'v-roamer-of-the-badlands#0', 'v-roamer-of-the-badlands#1', 'v-streetkid#0', 'v-streetkid#1',
        'valentino-guerrera#0', 'valentino-street-racer#0', 'viktor-vektor-drop-your-illusions#0',
        'viktor-vektor-sit-down-and-relax#0', 'viktor-vektor-you-might-feel-a-little-pinch#0',
        'wakako-okada-peace-and-harmony#0', 'wakako-okada-peace-and-harmony#1', 'wakako-okada-peace-and-harmony#2',
        'we-gotta-live-together#0', 'we-gotta-live-together#1', 'westbrook-netrunner#0', 'wild-in-the-streets#0',
        'wraith-marauders#0', 'yorinobu-arasaka-embracing-destruction#0', 'yorinobu-arasaka-steel-dragon#0',
        'yorinobu-arasaka-steel-dragon#1', 'zetatech-berserk#0', 'zetatech-faceplate#1',
    ];

    public function test_the_engine_declares_what_its_handlers_execute(): void
    {
        self::assertSame(
            [
                'condition:all', 'condition:any', 'condition:becomes', 'condition:compare', 'condition:control',
                'condition:control_more', 'condition:empty', 'condition:event', 'condition:has', 'condition:is',
                'condition:named', 'duration:next_turn', 'duration:this_turn', 'duration:turn_played',
                'duration:until_your_next_turn', 'duration:while_attacking', 'duration:while_fighting', 'event:adjust',
                'event:attack', 'event:defeat', 'event:fight', 'event:lose_fight', 'event:play', 'event:roll',
                'event:roll_in', 'event:spend', 'event:steal', 'event:swap', 'event:trash', 'event:use',
                'event:win_fight', 'genre:activated', 'genre:choice_options',
                'genre:keyword', 'genre:persistent', 'genre:program_effect', 'genre:replacement', 'genre:triggered',
                'keyword:adrenaline', 'keyword:blocker', 'keyword:go_solo', 'keyword:quick', 'node:choice',
                'node:delayed', 'trigger:attack', 'trigger:call', 'trigger:defeated', 'trigger:end_of_your_turn',
                'trigger:first_time_each_turn', 'trigger:play', 'trigger:start_of_your_turn', 'trigger:when',
                'verb:add', 'verb:adjust', 'verb:attack', 'verb:bottom_deck', 'verb:call', 'verb:choose', 'verb:cost',
                'verb:decrease', 'verb:defeat', 'verb:discard', 'verb:draw', 'verb:equip', 'verb:gain_power',
                'verb:give', 'verb:have', 'verb:ignore', 'verb:increase', 'verb:look_at', 'verb:lose_power',
                'verb:move', 'verb:pay', 'verb:play',
                'verb:ready', 'verb:reroll', 'verb:return', 'verb:reveal', 'verb:search', 'verb:sell', 'verb:set',
                'verb:spend', 'verb:steal', 'verb:swap', 'verb:trash', 'verb:use',
            ],
            EngineCapabilities::declared()->names(),
        );
        self::assertSame(
            [
                'genre' => ['triggered'],
                'trigger' => ['end_of_your_turn', 'first_time_each_turn', 'play', 'start_of_your_turn', 'when'],
                'event' => [
                    'adjust', 'attack', 'defeat', 'fight', 'lose_fight', 'play', 'roll', 'roll_in', 'spend', 'steal',
                    'swap', 'trash', 'use', 'win_fight',
                ],
            ],
            Handlers::of([], [], [new PlayTrigger()])->capabilities(),
        );
        self::assertSame(['condition' => ['compare']], Handlers::of([], [new CompareCondition()], [])->capabilities());
    }

    /**
     * The guard: the register's verdict and the handlers never part — every line `executed` in the tracked register
     * is read whole by the handlers, and a `{PLAY}` it executes is a Unit's.
     */
    public function test_every_executed_line_of_the_corpus_is_read_whole_and_a_play_is_a_unit_s(): void
    {
        $register = json_decode(
            (string) file_get_contents(Corpus::ROOT . '/' . EngineCoverage::PATH),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
        self::assertIsArray($register);
        $abilities = KnowledgeAbilities::inPlugin(Corpus::ROOT . '/src/Plugin/CyberpunkTCG');
        $corpus = Corpus::tracked();
        $handlers = Handlers::standard();
        $executed = [];
        foreach ($register['cards'] as $card) {
            $states = array_column($card['lines'], 'state', 'index'); // E8/2.17: an option has its choice's verdict
            foreach ($abilities->abilities($card['card'])->lines as $line) {
                if ('executed' !== ($states[$line->index] ?? null)) {
                    continue;
                }
                self::assertNull($handlers->unread($line), $card['card'] . ' line ' . $line->index);
                if (true === $line->ability?->triggersOn('play')) {
                    self::assertNotSame(CardType::Program, $corpus->printed($card['card'])->type, $card['card']);
                }
                $executed[] = $card['card'] . '#' . $line->index;
            }
        }

        self::assertSame(self::EXECUTED, $executed);
    }

    public function test_a_form_no_handler_reads_is_named(): void
    {
        $handlers = Handlers::standard();

        self::assertNull($handlers->unread(self::line([LineAbilities::draw(2)])));
        $actor = self::line([LineAbilities::draw(1, ['actor' => ['x']])]);
        self::assertSame('draw: its actor « ? »', $handlers->unread($actor));
        self::assertSame('the verb « attack »', $handlers->unread(self::line([
            ['kind' => 'instruction', 'verb' => 'attack', 'text' => 'd'],
        ])));
        self::assertSame('steal: its target « ? », not rival Gigs', $handlers->unread(self::line([
            ['kind' => 'instruction', 'verb' => 'steal', 'text' => 'd'],
        ])));
        self::assertSame('defeat: its target', $handlers->unread(self::line([
            ['kind' => 'instruction', 'verb' => 'defeat', 'text' => 'd'],
        ])));
        self::assertSame('compare: its left side', $handlers->unread(self::line([LineAbilities::draw(1)], [
            'kind' => 'condition', 'test' => 'compare', 'comparison' => 'eq', 'value' => 2,
            'left' => ['property' => 'cost', 'of' => ['ref' => 'its']],
        ])));
        self::assertStringContainsString('its link or its modality', (string) $handlers->unread(self::line([
            LineAbilities::draw(1, ['link' => 'after']),
        ])));
    }

    /**
     * @param list<array<string, mixed>> $effects
     * @param array<string, mixed>|null  $condition
     */
    private static function line(array $effects, ?array $condition = null): AbilityLine
    {
        return (new LineAbilities(['c' => [LineAbilities::play(0, $effects, $condition)]]))->abilities('c')->lines[0];
    }
}
