<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\PlayForms;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.1 — the instruction `play` of an effect (ADR 0252: the card played by an effect does not pay its cost), on
 * REAL cards of the decks, one test per source: the trash (OP17-093 Luffy, ST27-003 Kuzan « rested »), no zone (the
 * [Déclenchement] « Play this card » of EB05-056 Nico Olvia), the limit of five (3.7.6.1), and what stays skipped.
 */
final class PlayByEffectTest extends TestCase
{
    private const string LUFFY = 'OP17-093';
    private const string OLVIA = 'EB05-056';
    private const string RAKUYO = 'OP17-016';

    /**
     * OP17-093 « [On Play] Draw 1 card and play up to 1 Character card with a cost of 2 or less from your trash. »:
     * Luffy played and paid (8 DON!! rested), his owner draws 1, then chooses among the trash's Characters of cost 2 or
     * less — EB05-056 Nico Olvia (cost 1), not OP17-016 Rakuyo (cost 3). Olvia enters the Character area ACTIVE, with
     * its turn of arrival, and not one DON!! moves; its own `[On Play]` opens (10.2.6.1).
     */
    public function test_luffy_plays_a_character_of_cost_two_or_less_from_the_trash_without_paying(): void
    {
        [$game, $luffy, $olvia, $rakuyo] = self::luffy(0);
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $asked = ResolveGames::play($game, $luffy);

        self::assertSame(RequestKind::Target, $asked->state->pending?->kind);
        self::assertSame(['choose_nothing', 'choose_target:' . $olvia], ResolveGames::ids($asked));
        self::assertSame($hand - 1 + 1, $asked->state->seat(0)->zone(ZoneKind::Hand)->count(), 'Luffy out, 1 drawn');
        $dons = self::dons($asked);

        $done = ResolveGames::answer($asked, 'choose_target:' . $olvia);

        $side = $done->state->seat(0);
        self::assertSame([$luffy, $olvia], $side->zone(ZoneKind::Character)->ids());
        $placed = self::card($side->zone(ZoneKind::Character)->cards, $olvia);
        self::assertSame([Orientation::Active, $done->state->turn], [$placed->orientation, $placed->arrivedOnTurn]);
        self::assertSame($dons, self::dons($done), 'no DON!! rested nor returned: the cost is not paid (ADR 0252)');
        self::assertSame([$rakuyo], $side->zone(ZoneKind::Trash)->ids());
        self::assertContains(['OP17-093', 'on_play', EffectOutcome::EXECUTED], self::outcomes($asked));
        self::assertContains(self::OLVIA, self::opened($done), 'Olvia\'s [On Play] opened once Luffy\'s resolved');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** « up to 1 »: the player may play nothing — Olvia stays in the trash, Luffy alone in the Character area. */
    public function test_up_to_one_may_play_nothing(): void
    {
        [$game, $luffy, $olvia] = self::luffy(0);

        $done = ResolveGames::answer(ResolveGames::play($game, $luffy), 'choose_nothing');

        self::assertSame([$luffy], $done->state->seat(0)->zone(ZoneKind::Character)->ids());
        self::assertContains($olvia, $done->state->seat(0)->zone(ZoneKind::Trash)->ids());
        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
    }

    /** A trash with no Character of cost 2 or less: nothing to choose, no request (1.3.2) — the effect is executed. */
    public function test_a_trash_with_no_eligible_card_asks_nothing(): void
    {
        [$game, $luffy, , $rakuyo] = self::luffy(0, withOlvia: false);

        $done = ResolveGames::play($game, $luffy);

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame([$luffy], $done->state->seat(0)->zone(ZoneKind::Character)->ids());
        self::assertSame([$rakuyo], $done->state->seat(0)->zone(ZoneKind::Trash)->ids());
        self::assertContains(['OP17-093', 'on_play', EffectOutcome::EXECUTED], self::outcomes($done));
    }

    /**
     * From the HAND: EB05-016 Nico Robin « [Your Turn] [On Play] Play up to 1 Character card with a cost of 5 or less
     * and the <Wisdom> attribute from your hand. » — EB05-055 Nami (Wisdom, cost 5) may be played, not OP16-045
     * Crocodile (Special): Nami enters active, nothing is paid, and her own `[On Play]` opens.
     */
    public function test_robin_plays_a_wisdom_character_from_the_hand(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->ids();
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            foreach (['EB05-016', 'EB05-055', 'OP16-045'] as $index => $number) {
                $data['zones']['hand'][$index]['card'] = $number;
            }

            return $data;
        });
        [$robin, $nami, $crocodile] = $hand;

        $asked = ResolveGames::play($game, $robin);
        $offer = ResolveGames::ids($asked);
        self::assertSame('choose_nothing', $offer[0]);
        self::assertContains('choose_target:' . $nami, $offer);
        self::assertNotContains('choose_target:' . $crocodile, $offer, 'Special, not Wisdom');
        self::assertNotContains('choose_target:' . $robin, $offer, 'Robin is on the field');
        foreach (array_slice($offer, 1) as $id) {
            $card = $asked->state->seat(0)->cardsById()[substr($id, strlen('choose_target:'))];
            $printed = SetupGames::corpus()->card($card->cardNumber);
            self::assertTrue(in_array('sagesse', $printed->attributes, true) && $printed->cost <= 5, $id);
        }
        $dons = self::dons($asked);
        $done = ResolveGames::answer($asked, 'choose_target:' . $nami);

        self::assertSame([$robin, $nami], $done->state->seat(0)->zone(ZoneKind::Character)->ids());
        self::assertNotContains($nami, $done->state->seat(0)->zone(ZoneKind::Hand)->ids());
        self::assertSame($dons, self::dons($done));
        self::assertContains('EB05-055', self::opened($done));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * 3.7.6.1 — Luffy is the fifth Character: playing Olvia asks which of the five goes first (`discard_character`,
     * the request the action poses). OP17-012 Blenheim discarded is no K.O. (3.7.6.1.1, 10.2.1.3): its `[On K.O.]`
     * does not open. Olvia is then placed, and her `[On Play]` opens.
     */
    public function test_at_five_characters_one_is_discarded_first_and_it_is_no_ko(): void
    {
        [$game, $luffy, $olvia] = self::luffy(0, onField: ['OP17-012', 'OP09-086', 'OP11-083', 'OP11-083']);
        $blenheim = $game->state->seat(0)->zone(ZoneKind::Character)->ids()[0];

        $asked = ResolveGames::answer(ResolveGames::play($game, $luffy), 'choose_target:' . $olvia);

        self::assertSame([RequestKind::DiscardCharacter, [$olvia]], [$asked->state->pending?->kind,
            $asked->state->pending?->about]);
        self::assertCount(5, ResolveGames::ids($asked));
        self::assertContains($olvia, $asked->state->seat(0)->zone(ZoneKind::Trash)->ids(), 'not placed before');

        $done = ResolveGames::answer($asked, 'discard_character:' . $blenheim);

        $side = $done->state->seat(0);
        self::assertSame($blenheim, $side->zone(ZoneKind::Trash)->ids()[0]);
        self::assertContains($olvia, $side->zone(ZoneKind::Character)->ids());
        self::assertCount(5, $side->zone(ZoneKind::Character)->cards);
        self::assertNotContains('OP17-012', self::opened($done), 'a discard for a sixth is no K.O.');
        self::assertContains(self::OLVIA, self::opened($done));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * EB05-056 Nico Olvia « [Trigger] Play this card. » (10.1.5.3 « sauf indication contraire »): revealed and
     * activated, the card leaves no zone for its owner's Character area — not the trash —, active, and its `[On Play]`
     * opens.
     */
    public function test_a_trigger_play_this_card_places_it_instead_of_the_trash(): void
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $defender = 1 - $attacker;
        $edit = static function (array $data): array {
            $data['zones']['life'][0]['card'] = self::OLVIA;

            return $data;
        };
        $game = PlayGames::arranged(BattleGames::withoutCounters($game, $defender), $defender, $edit);
        $card = $game->state->seat($defender)->zone(ZoneKind::Life)->ids()[0];
        $declared = PlayGames::answer($game, 'declare_attack:' . sprintf('s%d-c00', $attacker));
        $asked = BattleGames::leaderActionDeclined(
            PlayGames::answer($declared, 'attack_target:' . sprintf('s%d-c00', $defender)),
        );
        while (RequestKind::Trigger !== $asked->state->pending?->kind) {
            $asked = PlayGames::answer($asked, PlayGames::ids($asked)[0]);
        }

        $done = PlayGames::answer($asked, 'reveal_trigger:' . $card);

        $side = $done->state->seat($defender);
        self::assertContains($card, $side->zone(ZoneKind::Character)->ids());
        self::assertNotContains($card, $side->zone(ZoneKind::Trash)->ids(), '10.1.5.3: the « indication contraire »');
        self::assertSame([], $done->state->resolution->outside);
        self::assertSame(Orientation::Active, self::card($side->zone(ZoneKind::Character)->cards, $card)->orientation);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * ST27-003 Kuzan « [On K.O.] Play up to 1 {Blackbeard Pirates} type Character card with a cost of 5 or less from
     * your trash rested. »: K.O.'d in a battle, its owner plays OP09-083 Van Augur (Blackbeard Pirates, cost 5) from
     * the trash, RESTED — not Kuzan itself, now in the trash (cost 6).
     */
    public function test_an_on_ko_plays_from_the_trash_rested(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::TEACH);
        [$game, $augur] = self::toTrash($game, 1, 'OP09-083');
        [$game, $kuzan] = FieldGames::place($game, 1, 'ST27-003', 'rested');
        $game = BattleGames::withoutCounters($game, 1);
        [$game] = FieldGames::give($game, 0, 's0-c00');

        $declared = PlayGames::answer($game, 'declare_attack:s0-c00');
        $asked = BattleGames::declined(PlayGames::answer($declared, 'attack_target:' . $kuzan));

        self::assertSame([RequestKind::Target, 1], [$asked->state->pending?->kind, $asked->state->pending?->seat]);
        self::assertSame(['choose_nothing', 'choose_target:' . $augur], ResolveGames::ids($asked));
        $done = ResolveGames::answer($asked, 'choose_target:' . $augur);

        $side = $done->state->seat(1);
        self::assertSame(Orientation::Rested, self::card($side->zone(ZoneKind::Character)->cards, $augur)->orientation);
        self::assertSame($kuzan, $side->zone(ZoneKind::Trash)->ids()[0]);
    }

    /**
     * What stays skipped, named: OP16-048 « play up to 1 [Prisoner of Impel Down] card » and OP17-012 « Play up to 1
     * card with a cost of 1 … » — a selector of the category `card`, which an Event of the decks could match (4.7.1);
     * OP16-025's « If you have [Antlerkov] » is a condition the engine does not read, not the `play`.
     */
    public function test_what_stays_skipped_names_its_own_gap(): void
    {
        $check = new EffectCheck(FieldGames::readers()->conditions, new EffectActivation(self::texts()));
        $gaps = ['OP16-048' => null, 'OP17-012' => null, 'OP16-025' => null];
        foreach (['OP16-048' => 't0', 'OP17-012' => 't1', 'OP16-025' => 't0'] as $number => $id) {
            foreach (self::texts()->effects($number) as $effect) {
                if ($id === $effect->id()) {
                    $gaps[$number] = $check->gap($effect)?->missing;
                }
            }
        }

        self::assertSame(PlayForms::CARD_QUESTION, $gaps['OP16-048']);
        self::assertSame(PlayForms::CARD_QUESTION, $gaps['OP17-012']);
        self::assertStringNotContainsString('play', (string) $gaps['OP16-025']);
    }

    /**
     * Turn 5, seat `$seat` asked `main` with every DON!! active; OP17-016 Rakuyo (cost 3) and, unless told otherwise,
     * EB05-056 Nico Olvia (cost 1) on top of its trash; `$onField` placed; OP17-093 Luffy in its hand.
     *
     * @param list<string> $onField
     *
     * @return array{0: LiveGame, 1: string, 2: string, 3: string} the game, Luffy, Olvia (or ''), Rakuyo
     */
    private static function luffy(int $seat, bool $withOlvia = true, array $onField = []): array
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), $seat);
        $game = ResolveGames::keep($game, $seat, 'trash', 0);
        [$game, $rakuyo] = self::toTrash($game, $seat, self::RAKUYO);
        $olvia = '';
        if ($withOlvia) {
            [$game, $olvia] = self::toTrash($game, $seat, self::OLVIA);
        }
        foreach ($onField as $number) {
            [$game] = FieldGames::place($game, $seat, $number);
        }
        [$game, $luffy] = ResolveGames::inHand($game, $seat, self::LUFFY);

        return [$game, $luffy, $olvia, $rakuyo];
    }

    /**
     * The first card of `$seat`'s hand becomes `$number` and goes on top of its trash.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function toTrash(LiveGame $game, int $seat, string $number): array
    {
        $id = $game->state->seat($seat)->zone(ZoneKind::Hand)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $card = array_shift($data['zones']['hand']);
            unset($card['state'], $card['faceUp']);
            $card['card'] = $number;
            array_unshift($data['zones']['trash'], $card);

            return $data;
        });

        return [$game, $id];
    }

    /** @return array<string, string> each DON!! of both seats and its state */
    private static function dons(LiveGame $game): array
    {
        $dons = [];
        foreach ([0, 1] as $seat) {
            foreach ($game->state->seat($seat)->dons as $don) {
                $dons[$don->id] = $don->state->value . ($don->holder ?? '');
            }
        }

        return $dons;
    }

    /** @param list<CardInstance> $cards */
    private static function card(array $cards, string $id): CardInstance
    {
        foreach ($cards as $card) {
            if ($card->id === $id) {
                return $card;
            }
        }
        self::fail(sprintf('Card %s is not there.', $id));
    }

    /** @return list<array{0: string, 1: string, 2: string}> number, window and status of the last fact's outcomes */
    private static function outcomes(LiveGame $game): array
    {
        return array_map(
            static fn (EffectOutcome $outcome): array => [$outcome->number, $outcome->window, $outcome->status],
            $game->state->resolution->outcomes,
        );
    }

    /**
     * The cards whose effects the last fact opened: written as an outcome, waiting in the queue, resolving, or asking.
     *
     * @return list<string>
     */
    private static function opened(LiveGame $game): array
    {
        $resolution = $game->state->resolution;
        $numbers = array_map(static fn (EffectOutcome $outcome): string => $outcome->number, $resolution->outcomes);
        foreach ($resolution->queue as $queued) {
            $numbers[] = $queued->number;
        }
        if (null !== $resolution->current) {
            $numbers[] = $resolution->current->effect->number;
        }

        return $numbers;
    }

    private static function texts(): CompiledTexts
    {
        return new ArtefactFiles();
    }
}
