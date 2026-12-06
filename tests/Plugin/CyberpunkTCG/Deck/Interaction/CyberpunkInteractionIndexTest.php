<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Interaction;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkCardInteractions;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionDemand;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionProvision;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionSide;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionUnread;
use PHPUnit\Framework\TestCase;

/**
 * **`CyberpunkInteractionIndex`** (cyberpunk E5/2.9): a card's CardAst, compiled in memory from the tracked corpus,
 * and its printed characteristics → its demands, its provisions and what the CardAst does not let it read. Each case
 * is a card of the corpus whose text is quoted in the test, so the expected key reads from the card itself.
 */
final class CyberpunkInteractionIndexTest extends TestCase
{
    private CorpusOf $corpus;

    protected function setUp(): void
    {
        $this->corpus = new CorpusOf();
    }

    /** Every entry of the vocabulary is read on its demand witness. */
    public function testEveryWitnessDemandsItsKey(): void
    {
        $file = json_decode((string) file_get_contents(CorpusOf::ROOT.'/src/Plugin/CyberpunkTCG/Resources/Dictionary/interactions.json'), true);
        foreach (\is_array($file) ? $file['keys'] : [] as $entry) {
            $read = $this->read($entry['demand']['card']);
            $keys = array_map(static fn (CyberpunkInteractionDemand $d): string => $d->key, $read->demands);
            $matches = array_filter($keys, static fn (string $key): bool => $key === $entry['id']
                || (isset($entry['parameter']) && str_starts_with($key, $entry['id'].':')));
            self::assertNotSame([], $matches, $entry['id'].' on '.$entry['demand']['card']);
        }
    }

    /** « When a friendly Unit uses {Blocker} » / « When this Unit uses {Blocker} » / « Give … {Blocker} ». */
    public function testAKeywordIsReadOnItsSideAndAGivenKeywordIsProvided(): void
    {
        $goro = $this->read('goro-takemura-vengeful-bodyguard');
        self::assertSame([CyberpunkInteractionSide::Own], $this->sides($goro, 'keyword:blocker'));
        self::assertSame(['give'], $this->forms($goro, 'keyword:blocker'));

        self::assertSame([CyberpunkInteractionSide::Self], $this->sides($this->read('la-llorona-ghost-of-the-past'), 'keyword:blocker'));
        $riot = $this->read('riot-shield');
        self::assertSame([CyberpunkInteractionSide::Rival], $this->sides($riot, 'rival:keyword:go_solo'));
        self::assertSame(['printed'], $this->forms($riot, 'keyword:blocker'));
        self::assertSame([CyberpunkInteractionSide::Own], $this->sides($this->read('nocturne-op55-n1'), 'keyword:go_solo'));
    }

    /** « The first time you play a Blue Unit or Blue Gear each turn … If it becomes a min Gig, draw 1. » */
    public function testACharacteristicIsDemandedWithTheTypesItNames(): void
    {
        $jackie = $this->read('jackie-welles-pour-one-out-for-me');
        self::assertSame(['gear', 'unit'], $jackie->demandsOf('color:blue')[0]->accepts);
        self::assertNotSame([], $jackie->demandsOf('type:unit_played'));
        self::assertNotSame([], $jackie->demandsOf('type:gear_played'));
        // « it » is the friendly Gig the card decreased (ADR 0603): a min Gig of the deck, after a change.
        self::assertSame([], $jackie->unread);
        self::assertSame(['changed_gig'], array_map(static fn ($d) => $d->form, $jackie->demandsOf('gig:min_max')));

        $judy = $this->read('judy-a-lvarez-braindance-maestro');
        self::assertSame(['program'], $judy->demandsOf('tag:BRAINDANCE')[0]->accepts);
        self::assertSame([CyberpunkInteractionSide::Own], $this->sides($this->read('river-ward-detective-on-the-hunt'), 'type:gear_equipped'));
    }

    /**
     * « If that Unit is an AI, DRONE, or VEHICLE », « wins all fights against CORPO Units », « with {Blocker} »: the
     * side the CardAst says — a pronoun's antecedent, the rule's side of an attack or a fight (cyberpunk E2/2.8, ADR
     * 0603) — is read, never forced.
     */
    public function testASideTheCardAstSaysIsRead(): void
    {
        $take = $this->read('take-control');
        self::assertSame([], $take->unread);
        foreach (['rival:tag:AI', 'rival:tag:DRONE', 'rival:tag:VEHICLE'] as $key) {
            self::assertSame([CyberpunkInteractionSide::Rival], $this->sides($take, $key), $key);
        }
        $johnny = $this->read('johnny-silverhand-never-stop-fighting');
        self::assertSame([], $johnny->unread);
        self::assertSame([CyberpunkInteractionSide::Rival], $this->sides($johnny, 'rival:tag:CORPO'));
        self::assertSame([CyberpunkInteractionSide::Rival], $this->sides($this->read('valentino-guerrera'), 'rival:keyword:blocker'));
        self::assertSame([CyberpunkInteractionSide::Self], $this->sides($this->read('maelstrom-goons'), 'type:gear_equipped'));
        self::assertSame([CyberpunkInteractionSide::Own], $this->sides($this->read('arasaka-emergency-radioport'), 'tag:ARASAKA'));
        self::assertNotSame('', (new CyberpunkInteractionUnread(CyberpunkInteractionUnread::REFERENCE, 'tag:AI', 'that Unit'))->need());
    }

    /** ADR 0600: « When this Unit steals a Gig » is on the card itself; the discard read by the card that discards too. */
    public function testADemandOnTheCardItself(): void
    {
        self::assertSame([CyberpunkInteractionSide::Self], $this->sides($this->read('v-roamer-of-the-badlands'), 'event:steal'));
        foreach (['caliber-totentanz-s-top-dog', 'overwatch-panam-s-gift', 'shattered-memories'] as $slug) {
            self::assertSame([CyberpunkInteractionSide::Self], $this->sides($this->read($slug), 'event:discard'), $slug);
        }
        self::assertSame([CyberpunkInteractionSide::Self], $this->sides($this->read('padre-man-of-the-cross'), 'call:legend'));
        $relic = $this->read('the-relic-experimental-biochip');
        self::assertSame([CyberpunkInteractionSide::Own], $this->sides($relic, 'event:defeated'), 'the equipped card');
        self::assertNotSame([], $relic->demandsOf('zone:trash'));
    }

    /** ADR 0601: the rival's steal, the rival's Gig, a Rival changing a friendly Gig. */
    public function testADemandOnTheRival(): void
    {
        self::assertSame([CyberpunkInteractionSide::Rival], $this->sides($this->read('alt-cunningham-mother-of-daemons'), 'rival:event:steal'));
        self::assertSame([CyberpunkInteractionSide::Rival], $this->sides($this->read('meredith-stout-stone-cold-corpo'), 'rival:gig:change'));
        $arms = $this->read('gorilla-arms');
        self::assertSame([CyberpunkInteractionSide::Rival], $this->sides($arms, 'rival:gig:value'));
        self::assertSame([CyberpunkInteractionSide::Own], $this->sides($arms, 'event:steal'), 'this Unit of a Gear');
        self::assertSame(['steal'], $this->forms($arms, 'event:steal'));
    }

    /** « it also steals a Gig » provides; « A rival Unit steals 1 fewer Gig » does not; « A Rival discards 1 » is the rival's. */
    public function testTextProvisions(): void
    {
        self::assertSame(['steal'], $this->forms($this->read('appetite-for-destruction'), 'event:steal'));
        self::assertSame([], $this->read('take-control')->provisionsOf('event:steal'));
        $caliber = $this->read('caliber-totentanz-s-top-dog');
        self::assertSame([], $caliber->provisionsOf('zone:trash'));
        self::assertNotSame([], $caliber->provisionsOf('zone:trash', true));
        $padre = $this->read('padre-man-of-the-cross');
        foreach (['gig:value_pair', 'gig:street_cred', 'gig:die_event'] as $key) {
            self::assertSame(['set'], $this->forms($padre, $key), $key);
        }
    }

    public function testCharacteristicProvisions(): void
    {
        $upgrade = $this->corpus->card('mandibular-upgrade');
        $keys = array_map(static fn ($p): string => $p->key, CorpusOf::index()->of($upgrade)->provisions);
        foreach (['tag:CYBERWARE', 'type:gear_equipped', 'type:gear_played', 'color:'.mb_strtolower((string) $upgrade->color?->value)] as $key) {
            self::assertContains($key, $keys);
        }
    }

    /** A node the compiler left `unparsed` and a key outside the vocabulary are named, never read. */
    public function testAnUnparsedNodeAndAnUnknownKeyAreUnread(): void
    {
        $ast = ['status' => 'partial', 'lines' => [[
            'genre' => 'triggered',
            'ability' => ['effects' => [
                ['kind' => 'unparsed', 'text' => 'Something new.'],
                ['kind' => 'instruction', 'verb' => 'ready', 'target' => ['tags' => ['NOT A TAG'], 'types' => ['unit']], 'text' => 'Ready a NOT A TAG Unit.'],
            ]],
        ]]];
        $card = new CyberpunkPopulationCard('x', 'x', 1, 'Program', null, 1, null, null, true, $ast);
        $read = CorpusOf::index()->of($card);

        self::assertSame([], $read->demands);
        self::assertSame(
            [CyberpunkInteractionUnread::UNPARSED, CyberpunkInteractionUnread::OUTSIDE],
            array_map(static fn ($u) => $u->reason, $read->unread),
        );
    }

    public function testTheIndexIsAPureFunction(): void
    {
        $card = $this->corpus->card('zetatech-faceplate');
        self::assertEquals(CorpusOf::index()->of($card), CorpusOf::index()->of($card));
    }

    private function read(string $slug): CyberpunkCardInteractions
    {
        return CorpusOf::index()->of($this->corpus->card($slug));
    }

    /** @return list<CyberpunkInteractionSide> */
    private function sides(CyberpunkCardInteractions $card, string $key): array
    {
        return array_values(array_unique(
            array_map(static fn (CyberpunkInteractionDemand $d) => $d->side, $card->demandsOf($key)),
            \SORT_REGULAR,
        ));
    }

    /** @return list<string> */
    private function forms(CyberpunkCardInteractions $card, string $key): array
    {
        return array_values(array_unique(
            array_map(static fn (CyberpunkInteractionProvision $p) => $p->form, $card->provisionsOf($key)),
        ));
    }
}
