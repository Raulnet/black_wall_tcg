<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Cleanup\SpecialCleanup;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **La routine du Cleanup** (318-324) — ce qu'elle constate, dans quel ordre, et jusqu'où elle
 * recommence.
 *
 * Le plateau est construit à la main plutôt que monté par `RiftboundGameSetup` : ce qui est
 * éprouvé ici est la 323, pas le Setup Process, et une unité à Lethal Damage n'arrive sur aucun
 * plateau que ce moteur sache produire aujourd'hui (rien n'inflige de dégâts en partie réelle tant
 * que la 355.8 n'a pas de producteur). Le corpus, lui, est déclaré (`DeclaredCharacteristics`), exactement
 * comme `GameScenarioRunner` déclare un Total Cost — voir `UnitMight` `#pourquoi-une-couture`.
 */
final class CleanupTest extends TestCase
{
    /** `Watchful Sentry` — « [Deathknell] — Draw 1 », Might 1 : la seule Deathknell exécutable du corpus. */
    private const SENTRY = 'ogn-096-298';

    /** Une unité quelconque du corpus, Might 3, qui sert de voisine à tuer ou à laisser vivre. */
    private const BIG = 'ogn-088-298';

    /**
     * **323.1 / 472 — la victoire se constate dans un Cleanup, et c'est désormais ici.**
     *
     * `ScoreHolds` ne la demande plus ; ce test est la moitié « elle est bien demandée ailleurs »
     * du déplacement, et `ScoreHoldsTest` garde l'autre.
     */
    public function test_the_victory_check_is_the_first_thing_a_cleanup_does(): void
    {
        $game = $this->board();
        $game->player(0)->addPoints($game->victoryScore);

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertTrue($report->concluded, 'rule 323.1');
        self::assertTrue($game->isGameOver());
        self::assertSame(0, $game->winnerIndex());
    }

    /**
     * 472 — « *and if they have **more points than any opponent*** ». À égalité, personne ne gagne,
     * et le Cleanup ne conclut donc rien.
     */
    public function test_a_tie_at_the_victory_score_concludes_nothing(): void
    {
        $game = $this->board();
        $game->player(0)->addPoints($game->victoryScore);
        $game->player(1)->addPoints($game->victoryScore);

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertFalse($report->concluded);
        self::assertFalse($game->isGameOver());
    }

    /**
     * **323.5 (3b) / 142.4 / 428.2** — une unité à Lethal Damage part au Trash de son propriétaire.
     */
    public function test_a_unit_with_lethal_damage_is_killed_and_trashed(): void
    {
        $game = $this->board();
        $unit = $this->unitInBase($game, 0, self::BIG, damage: 3);

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([$unit->instanceId], $report->killed);
        self::assertFalse($game->player(0)->base->contains($unit->instanceId));
        self::assertTrue($game->player(0)->trash->contains($unit->instanceId), 'rule 428.2');
        self::assertSame(ZoneId::Trash, $unit->zone());
        // 124.1 — franchir la frontière Board/Non-Board fait un NOUVEL objet, sans ses dégâts.
        self::assertSame(0, $unit->damage());
    }

    /**
     * **142.4.b** — les dégâts doivent atteindre le Might, et pas seulement l'approcher.
     */
    public function test_damage_below_might_kills_nothing(): void
    {
        $game = $this->board();
        $unit = $this->unitInBase($game, 0, self::BIG, damage: 2);

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([], $report->killed);
        self::assertTrue($game->player(0)->base->contains($unit->instanceId));
        self::assertSame(2, $unit->damage(), 'les dégâts restent marqués (417.1.b)');
    }

    /**
     * **142.4.b, son propre exemple** — « *A unit has 0 [M]. In order to have lethal damage marked
     * on it, it must have at least 1 damage marked on it.* »
     *
     * Le « non-zero » de la règle, qui sans lui ferait mourir d'exister toute unité à 0 Might.
     */
    public function test_a_zero_might_unit_dies_of_one_damage_and_not_of_none(): void
    {
        $game = $this->board();
        $intact = $this->unitInBase($game, 0, 'zero-might', damage: 0);
        $hurt = $this->unitInBase($game, 0, 'zero-might', damage: 1);

        $report = (new Cleanup(new LayersResolver(new DeclaredCharacteristics(['zero-might' => 0])), new Kill()))
            ->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([$hurt->instanceId], $report->killed);
        self::assertTrue($game->player(0)->base->contains($intact->instanceId));
    }

    /**
     * **`UnitMight` `#null`** — ce dont on ignore le Might n'est pas tué sur une supposition.
     *
     * C'est la stance de `RiftboundTriggerDetector` `#introuvable` appliquée au Kill : une rune, un
     * battlefield, ou une carte que le corpus ne connaît pas rendent tous `null`, et `null` veut
     * dire « ce n'est pas une Unit ».
     */
    public function test_an_object_without_a_might_is_never_lethal(): void
    {
        $game = $this->board();
        $rune = $this->unitInBase($game, 0, 'a-rune', damage: 99);

        $report = (new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill()))->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([], $report->killed);
        self::assertTrue($game->player(0)->base->contains($rune->instanceId));
    }

    /**
     * **323.4 (3a) avant 323.5 (3b) / 808.1.d.2** — la mort est annoncée **avant** que la carte ne
     * bouge, et l'annonce nomme l'objet mort (808.1.d.3).
     *
     * L'annonce est un événement et non un item de Chain, ce qui est la seule répartition possible
     * et sert deux règles à la fois — voir `Cleanup::deathTriggers()` `#par-evenement`. Ce que ce
     * test tient, c'est que l'événement existe, qu'il porte le bon objet, et que la carte est bien
     * partie ensuite.
     */
    public function test_a_death_is_announced_before_the_kill_and_names_the_dead(): void
    {
        $game = $this->board();
        $sentry = $this->unitInBase($game, 1, self::SENTRY, damage: 1);

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([$sentry->instanceId], $report->deathTriggers, 'rule 323.4');
        self::assertSame([$sentry->instanceId], $report->killed, 'rule 323.5');

        $events = $game->drainEvents();
        self::assertCount(1, $events);
        self::assertSame(GameEvent::PermanentKilled, $events[0]->event);
        self::assertSame($sentry->instanceId, $events[0]->sourceInstanceId);
        self::assertSame(1, $events[0]->seatIndex, 'le contrôleur de l’unité morte');

        // 808.1.d.2 : l'annonce d'abord, le déplacement ensuite — et le déplacement a bien eu lieu.
        self::assertTrue($game->player(1)->trash->contains($sentry->instanceId));
    }

    /**
     * **320 / 320.1 — un Cleanup ne touche pas à la Chain, et n'y déplace aucun droit.**
     *
     * Ce n'est pas une vérification que la classe fait, c'est une propriété de sa forme : elle ne
     * connaît pas `ChainProcess`. Le test l'exerce là où la question se pose vraiment — un Cleanup
     * qui court pendant qu'un item est Pending, ce que la 444 produit à chaque paiement.
     */
    public function test_a_cleanup_leaves_the_chain_and_priority_alone(): void
    {
        $game = $this->board();
        $item = new ChainItem('p0:spell:0', 0, ChainItemKind::Spell);
        $game->pushChainItem($item);
        $game->grantPriorityTo(1);
        $this->unitInBase($game, 0, self::BIG, damage: 3);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PendingItemAdded);

        self::assertFalse($game->chainIsEmpty(), 'rule 320: rien n’a résolu');
        self::assertSame($item, $game->chain()->oldestPending(), 'rule 320: rien n’a été finalisé');
        self::assertSame(1, $game->priorityIndex(), 'rule 320.1: Priority n’a pas bougé');
    }

    /**
     * **322 / 322.1** — un Cleanup rendu Outstanding **pendant** un Cleanup est un tour de boucle
     * de plus, jamais un second Cleanup imbriqué.
     *
     * Le rapport de l'appel absorbé porte `iterations: 0`, qui se lit comme ce qu'il est.
     */
    public function test_a_cleanup_asked_for_during_a_cleanup_is_absorbed(): void
    {
        $game = $this->board();

        // Un `UnitMight` qui redemande un Cleanup pendant qu'on l'interroge : le seul collaborateur
        // que la routine appelle, donc le seul endroit d'où l'on puisse rentrer dedans.
        $reentrant = new class ($game) implements UnitMight {
            public ?Cleanup $cleanup = null;
            public ?int $nested = null;

            public function __construct(private readonly Boardgame $game)
            {
            }

            public function of(CardInstance $card): ?int
            {
                $this->nested ??= $this->cleanup
                    ?->becomesOutstanding($this->game, CleanupTrigger::StateChanged)
                    ->iterations;

                return null;
            }
        };

        $reentrant->cleanup = new Cleanup($reentrant, new Kill());
        $this->unitInBase($game, 0, self::BIG, damage: 3);

        $reentrant->cleanup->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame(0, $reentrant->nested, 'rule 322.1: absorbé, pas imbriqué');
    }

    /**
     * **322 — le plafond LÈVE**, et le cas construit est le vrai défaut qu'il attrape : une unité
     * dont le Cleanup annonce la mort à chaque tour sans pouvoir l'emporter.
     *
     * Un battlefield n'est dans aucune zone (`Battlefield::$card`), donc rien ne peut l'en retirer.
     * Le prix comme une Unit à Lethal Damage, et la 323.4 le réannonce indéfiniment : c'est
     * exactement la non-convergence que le plafond existe pour rendre bruyante plutôt que pour
     * geler la partie.
     */
    public function test_a_cleanup_that_never_converges_raises(): void
    {
        $game = $this->board();
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf-0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $game->battlefields()[0]->card->markDamage(5);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Rule 322');

        (new Cleanup(new LayersResolver(new DeclaredCharacteristics(['a-battlefield' => 1])), new Kill()))
            ->becomesOutstanding($game, CleanupTrigger::BoardChanged);
    }

    /**
     * **317.2.b (3c) après 317.2.d… non : après 3b** — soigner vient après le Kill, et l'ordre
     * décide de qui survit à la fin d'un tour.
     *
     * C'est le seul endroit de la task-05 où la **numérotation** du règlement change un
     * comportement plutôt qu'une organisation : soigner d'abord sauverait exactement les unités que
     * la 323.5 vient de condamner.
     */
    public function test_the_end_of_turn_cleanup_kills_before_it_heals(): void
    {
        $game = $this->board();
        $doomed = $this->unitInBase($game, 0, self::BIG, damage: 3);
        $scratched = $this->unitInBase($game, 1, self::BIG, damage: 1);

        $report = $this->cleanup()->invokeSpecial($game, SpecialCleanup::EndOfTurn);

        self::assertSame([$doomed->instanceId], $report->killed, '3b');
        self::assertSame([$scratched->instanceId], $report->healed, '3c');
        self::assertSame(0, $scratched->damage(), 'rule 418.1');
        self::assertTrue($game->player(0)->trash->contains($doomed->instanceId));
    }

    /**
     * **317.2.d (3e)** — chaque Rune Pool se vide, **pour chaque siège** et pas seulement celui du
     * tour.
     */
    public function test_the_end_of_turn_cleanup_empties_every_rune_pool(): void
    {
        $game = $this->board();
        $game->player(0)->setEnergy(3);
        $game->player(1)->addPower('fury', 2);

        $report = $this->cleanup()->invokeSpecial($game, SpecialCleanup::EndOfTurn);

        self::assertSame([0, 1], $report->poolsEmptied);
        self::assertSame(0, $game->player(0)->energy());
        self::assertSame([], $game->player(1)->powerPool());
    }

    /**
     * **324.2** — « *a normal Cleanup is invoked, not another iteration of the Special Cleanup* ».
     *
     * Le tour de boucle supplémentaire que le soin (3c) provoque est un Cleanup **ordinaire** :
     * s'il rejouait les insertions, un joueur qui aurait rempli son pool entre-temps le perdrait
     * deux fois. Le test le lit sur ce qui est observable — les pools ne sont vidés qu'une fois,
     * alors que la boucle a bien tourné deux fois.
     */
    public function test_the_inserted_steps_of_a_special_cleanup_run_once(): void
    {
        $game = $this->board();
        $this->unitInBase($game, 0, self::BIG, damage: 1);

        $report = $this->cleanup()->invokeSpecial($game, SpecialCleanup::EndOfTurn);

        self::assertSame(2, $report->iterations, 'le soin a changé l’état, donc 322 recommence');
        self::assertSame([0, 1], $report->poolsEmptied, 'rule 324.2: une seule fois');
    }

    /**
     * **323.7 (5)** — « *all Permanents and Runes in Bases other than their controller's* » sont
     * rappelés.
     *
     * Ne constate rien en partie réelle — rien ne change de contrôleur (189) — et s'écrit quand
     * même, parce qu'ici la condition est **fausse** faute de producteur, là où la 323.6 serait
     * **vraie** faute de donnée. La première se laisse écrire, la seconde non.
     */
    public function test_a_permanent_in_the_wrong_base_is_recalled(): void
    {
        $game = $this->board();
        $stray = new CardInstance('p0:stray:0', self::BIG, 0, 1, ZoneId::Base);
        $game->player(0)->base->add($stray);

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([$stray->instanceId], $report->recalled);
        self::assertFalse($game->player(0)->base->contains($stray->instanceId));
        self::assertTrue($game->player(1)->base->contains($stray->instanceId));
        self::assertSame(ZoneId::Base, $stray->zone(), 'Board → Board : ce n’est pas un Trash');
    }

    /**
     * **323.7 (5), sa seconde moitié** — « *Remove all Hidden cards from all Battlefields that are
     * not controlled by the same player and place them in their owner's Trash.* »
     */
    public function test_a_hidden_card_at_someone_elses_battlefield_goes_to_its_owners_trash(): void
    {
        $game = $this->board();
        $battlefield = new Battlefield(new CardInstance('bf-0', 'a-battlefield', 0, 0, ZoneId::Battlefield));
        $battlefield->setController(0);
        $hidden = new CardInstance('p1:hidden:0', self::BIG, 1, 1, ZoneId::FacedownZone);
        $battlefield->facedownZone->add($hidden);
        $game->setBattlefields([$battlefield]);

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([$hidden->instanceId], $report->recalled);
        self::assertTrue($game->player(1)->trash->contains($hidden->instanceId));
    }

    /**
     * Un Cleanup qui ne constate rien ne raconte rien — le no-op imposé et invisible de la task-05.
     *
     * Une clef `cleanup: {}` sur chaque pas de chaque partie serait exactement le bruit que
     * `docs/getdesign.md` §12.12 cherche à éviter.
     */
    public function test_a_cleanup_that_notices_nothing_reports_nothing(): void
    {
        $report = $this->cleanup()->becomesOutstanding($this->board(), CleanupTrigger::StateChanged);

        self::assertSame(1, $report->iterations);
        self::assertFalse($report->changedAnything());
        self::assertSame([], $report->toArray());
    }

    /** Le Might des deux cartes que ces tests emploient, déclaré comme le corpus l'imprime. */
    private function cleanup(): Cleanup
    {
        return new Cleanup(new LayersResolver(new DeclaredCharacteristics([self::SENTRY => 1, self::BIG => 3])), new Kill());
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-cleanup', 'Alice', 'Bo', rngSeed: 4242, firstPlayerIndex: 0);
    }

    private function unitInBase(Boardgame $game, int $seat, string $cardId, int $damage): CardInstance
    {
        $instanceId = sprintf('p%d:%s:%d', $seat, $cardId, $game->player($seat)->base->count());
        $card = new CardInstance($instanceId, $cardId, $seat, $seat, ZoneId::Base);
        $card->markDamage($damage);
        $game->player($seat)->base->add($card);

        return $card;
    }
}
