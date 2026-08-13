<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\TurnDraw;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * Ce que **l'exécution d'un effet** fait au plateau — règles 413 à 418, plus les deux règles qui
 * décident de ce qui n'arrive PAS (359.3.e.6 et 417.1.e).
 *
 * Quatre des six handlers sont **inatteignables depuis un sort du corpus** tant que la 355.8 n'a pas
 * de producteur (`EffectExecutor` `#cibles`), et ils sont testés quand même — c'est ici qu'ils
 * existent, et les tasks 05 et 06 construiront des `EffectStep` avec cible exactement comme ces
 * tests le font.
 */
final class EffectExecutorTest extends TestCase
{
    /** 413 / 413.4 — piocher est la Game Action, pas un pas de la Draw Phase. */
    public function test_draw_takes_cards_from_the_main_deck_of_the_named_seat(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 5);
        $this->stock($game, 1, ZoneId::MainDeck, 5);

        $this->executor()->execute($game, 1, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 3),
        ]));

        self::assertSame(0, $game->player(0)->hand->count(), 'l’autre siège n’a rien pioché');
        self::assertSame(3, $game->player(1)->hand->count(), 'rule 413.1');
        self::assertSame(2, $game->player(1)->mainDeck->count());
    }

    /**
     * **413.4 — un sort qui pioche plus que le deck ne porte déclenche un Burn Out.**
     *
     * C'est ce que `TurnDraw::forSeat()` a été généralisé pour faire : la 315.4.b n'était que le
     * cas de la Draw Phase. Sans ça, `Progress Day` (« Draw 4 ») piocherait deux cartes en fin de
     * partie et n'en dirait rien.
     */
    public function test_drawing_past_the_deck_burns_out_and_finishes_the_draw(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 2);
        $this->stock($game, 0, ZoneId::Trash, 6);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 4),
        ]));

        self::assertSame(4, $game->player(0)->hand->count(), 'rule 413.4.c : la pioche est finie');
        self::assertSame(0, $game->player(0)->trash->count(), 'rule 431.2.a : le Trash a été recyclé');
        self::assertSame(1, $game->player(1)->points(), 'rule 431.2.c : le Burn Out donne un point à l’adversaire');
    }

    /** 430 / 430.4.b — « Players may also Channel runes when Game Effects direct them to do so ». */
    public function test_channel_moves_runes_from_the_rune_deck_to_the_base_readied(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::RuneDeck, 4);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Channel, 2),
        ]));

        self::assertSame(2, $game->player(0)->base->count());
        self::assertSame(2, $game->player(0)->runeDeck->count());

        foreach ($game->player(0)->base->cards() as $rune) {
            self::assertFalse($rune->isExhausted(), 'rule 430.2.a : channelées PRÊTES par défaut');
        }
    }

    /** 359.3.d — les instructions s'exécutent dans l'ordre du texte, de haut en bas. */
    public function test_steps_run_in_the_order_of_the_rules_text(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 1);
        $this->stock($game, 0, ZoneId::RuneDeck, 1);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 1),
            new EffectStep(ExecutableEffect::Channel, 1),
        ]));

        self::assertSame(1, $game->player(0)->hand->count());
        self::assertSame(1, $game->player(0)->base->count());
    }

    /** 414 / 415 — marquer un Game Object du plateau comme dépensé, ou disponible. */
    public function test_exhaust_and_ready_flip_the_status_of_a_targeted_card(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Exhaust, null, $card->instanceId),
        ]));
        self::assertTrue($card->isExhausted(), 'rule 414.1');

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Ready, null, $card->instanceId),
        ]));
        self::assertFalse($card->isExhausted(), 'rule 415');
    }

    /**
     * **359.3.e.6 — une instruction qu'on ne peut pas suivre est IGNORÉE.**
     *
     * La différence qui compte avec le chemin discrétionnaire : la 164.2 **refuse** au joueur
     * d'épuiser une rune déjà épuisée (`RefusalCode::CardAlreadyExhausted`), un effet ne refuse
     * rien. Confondre les deux ferait planter une résolution parfaitement légale.
     */
    public function test_an_instruction_that_cannot_be_followed_is_ignored_and_does_not_throw(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);
        $card->setExhausted(true);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Exhaust, null, $card->instanceId),
            new EffectStep(ExecutableEffect::Heal, null, $card->instanceId),
            new EffectStep(ExecutableEffect::Exhaust, null, 'une-carte-qui-n-existe-pas'),
        ]));

        self::assertTrue($card->isExhausted());
        self::assertSame(0, $card->damage());
    }

    /**
     * **359.3.e.2 / 359.3.e.5 — une cible qui a quitté le plateau n'est pas affectée.**
     *
     * L'exemple du règlement est `Void Seeker` : l'adversaire déplace l'unité en réaction, elle ne
     * subit aucun dégât, et le contrôleur pioche quand même. C'est la seconde moitié que ce test
     * mesure — l'instruction suivante s'exécute.
     */
    public function test_a_target_that_left_the_board_is_unaffected_and_the_rest_still_runs(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 1);
        $card = $this->onBoard($game, 0);
        $card->moveTo(ZoneId::Hand);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::DealDamage, 4, $card->instanceId),
            new EffectStep(ExecutableEffect::Draw, 1),
        ]));

        self::assertSame(0, $card->damage(), 'rule 359.3.e.5');
        self::assertSame(1, $game->player(0)->hand->count(), 'rule 359.3.e.5 : la suite s’exécute');
    }

    /** 417.1.b / 417.1.c — les dégâts se marquent et s'accumulent, unité par unité. */
    public function test_damage_is_marked_and_accumulates(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::DealDamage, 2, $card->instanceId),
            new EffectStep(ExecutableEffect::DealDamage, 3, $card->instanceId),
        ]));

        self::assertSame(5, $card->damage());
    }

    /** 417.1.e / 417.1.e.1 — seuls les **Valid Damage** sont infligés : `Deal 0` n'inflige rien. */
    public function test_zero_damage_is_not_dealt_at_all(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::DealDamage, 0, $card->instanceId),
        ]));

        self::assertSame(0, $card->damage());
    }

    /** 418.1 — sans quantité, tous les dégâts partent ; avec, seulement ce qu'elle dit. */
    public function test_heal_clears_all_damage_without_an_amount_and_part_of_it_with_one(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);
        $card->markDamage(5);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Heal, 2, $card->instanceId),
        ]));
        self::assertSame(3, $card->damage());

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Heal, null, $card->instanceId),
        ]));
        self::assertSame(0, $card->damage(), 'rule 418.1');
    }

    /**
     * **124.1 — franchir la frontière Board/Non-Board efface les dégâts.**
     *
     * « *A Game Object that changes zones to or from a Non-Board Zone becomes a NEW object* »
     * (124) : ce n'est pas un nettoyage de confort, c'est que ce n'est plus la même chose. Une
     * unité qui va au Trash et revient revient intacte.
     */
    public function test_leaving_the_board_clears_marked_damage(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);
        $card->markDamage(3);

        $card->moveTo(ZoneId::Trash);

        self::assertSame(0, $card->damage(), 'rule 124.1');
    }

    /** Board vers Board, en revanche, garde tout : une unité qui change de Location est la même. */
    public function test_moving_between_board_zones_keeps_the_damage(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);
        $card->markDamage(3);

        $card->moveTo(ZoneId::Battlefield);

        self::assertSame(3, $card->damage());
    }

    /**
     * Un pas incohérent est du **code moteur** qui s'est trompé, pas un joueur qui a mal cliqué —
     * d'où une `LogicException` et non un refus de règle (`EffectStep` `#coherence`).
     */
    public function test_an_incoherent_step_is_a_programming_error(): void
    {
        $this->expectException(\LogicException::class);

        new EffectStep(ExecutableEffect::DealDamage, 2);
    }

    /** Un effet compilé sans instruction n'est pas un effet — le compilateur rend `null`. */
    public function test_an_empty_compiled_effect_is_refused(): void
    {
        $this->expectException(\LogicException::class);

        new CompiledEffect([]);
    }

    private function executor(): EffectExecutor
    {
        return new EffectExecutor(new TurnDraw(new Draw(), new BurnOut(new Recycle())), new Channel());
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-effects', 'Alice', 'Bo', rngSeed: 11);
        $game->markMulliganed(0);
        $game->markMulliganed(1);

        return $game;
    }

    /** Une unité sur la Base d'un siège, la seule chose que ce moteur sache cibler. */
    private function onBoard(Boardgame $game, int $seat): CardInstance
    {
        $card = new CardInstance(sprintf('p%d:unit:0', $seat), 'ogn-175-298', $seat, $seat, ZoneId::Base);
        $game->player($seat)->base->add($card);

        return $card;
    }

    private function stock(Boardgame $game, int $seat, ZoneId $zone, int $count): void
    {
        $target = match ($zone) {
            ZoneId::MainDeck => $game->player($seat)->mainDeck,
            ZoneId::RuneDeck => $game->player($seat)->runeDeck,
            ZoneId::Trash => $game->player($seat)->trash,
            default => throw new \LogicException('zone non gérée par ce test'),
        };

        for ($i = 0; $i < $count; $i++) {
            $target->add(new CardInstance(
                sprintf('p%d:%s:%d', $seat, $zone->value, $i),
                'ogn-175-298',
                $seat,
                $seat,
                $zone,
            ));
        }
    }
}
