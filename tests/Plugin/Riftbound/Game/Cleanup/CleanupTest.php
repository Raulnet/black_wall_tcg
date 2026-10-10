<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Cleanup\SpecialCleanup;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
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
     * **323.1 / 474 — la victoire se constate dans un Cleanup, et c'est désormais ici.**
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
     * 474 — « *and if they have **more points than any opponent*** ». À égalité, personne ne gagne,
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
     * **323.4 (3a) / 142.4 / 429.2** — une unité à Lethal Damage part au Trash de son propriétaire.
     */
    public function test_a_unit_with_lethal_damage_is_killed_and_trashed(): void
    {
        $game = $this->board();
        $unit = $this->unitInBase($game, 0, self::BIG, damage: 3);

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([$unit->instanceId], $report->killed);
        self::assertFalse($game->player(0)->base->contains($unit->instanceId));
        self::assertTrue($game->player(0)->trash->contains($unit->instanceId), 'rule 429.2');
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
        self::assertSame(2, $unit->damage(), 'les dégâts restent marqués (418.1.b)');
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

        $report = (new Cleanup(new LayersResolver(new DeclaredCharacteristics(['zero-might' => 0])), new Kill(new ZoneTransfer())))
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

        $report = (new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer())))->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([], $report->killed);
        self::assertTrue($game->player(0)->base->contains($rune->instanceId));
    }

    /**
     * **808.1.d.2 avant 323.4 (3a)** — la mort est annoncée **avant** que la carte ne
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

        self::assertSame([$sentry->instanceId], $report->deathTriggers, 'rule 808.1.d.2');
        self::assertSame([$sentry->instanceId], $report->killed, 'rule 323.4');

        // 319.6 — la sortie du Board est un second fait, crié APRÈS le déplacement
        // (`ZoneTransfer` `#quitter-le-board`, task-155) : l'annonce de la mort vient d'abord.
        $events = $game->drainEvents();
        self::assertCount(2, $events);
        self::assertSame(GameEvent::PermanentKilled, $events[0]->event);
        self::assertSame(GameEvent::LeftBoard, $events[1]->event);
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
     * qui court pendant qu'un item est Pending, ce que la 445 produit à chaque paiement.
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

            public function of(Boardgame $game, CardInstance $card): ?int
            {
                $this->nested ??= $this->cleanup
                    ?->becomesOutstanding($this->game, CleanupTrigger::StateChanged)
                    ->iterations;

                return null;
            }

            // 815, sans rapport avec ce test de réentrance du Cleanup — le double n'a qu'à
            // satisfaire l'interface `UnitMight`, jamais interrogé par `Cleanup::observeMight()`.
            public function hasTank(Boardgame $game, CardInstance $card): bool
            {
                return false;
            }

            // 826, idem (task-148).
            public function hasBackline(Boardgame $game, CardInstance $card): bool
            {
                return false;
            }

            // 807.2, idem (task-164).
            public function keywordValueOf(Boardgame $game, CardInstance $card, MightKeyword|AdditionalCostKeyword|TriggeredKeyword $keyword): int
            {
                return 0;
            }

            // 142.4.c, idem (task-193).
            public function killedByAnyDamageOf(Boardgame $game, CardInstance $unit, int $seat): bool
            {
                return false;
            }

            // 815.1.c, idem (task-194).
            public function ignoresAssignmentKeyword(
                Boardgame $game,
                int $seat,
                int $battlefieldIndex,
                \App\Plugin\Riftbound\Game\Layers\AssignmentKeyword $keyword,
            ): bool {
                return false;
            }
        };

        $reentrant->cleanup = new Cleanup($reentrant, new Kill(new ZoneTransfer()));
        $this->unitInBase($game, 0, self::BIG, damage: 3);

        $reentrant->cleanup->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame(0, $reentrant->nested, 'rule 322.1: absorbé, pas imbriqué');
    }

    /**
     * **322 — le plafond LÈVE**, et le cas construit est le vrai défaut qu'il attrape : une unité
     * dont le Cleanup annonce la mort à chaque tour sans pouvoir l'emporter.
     *
     * Un battlefield n'est dans aucune zone (`Battlefield::$card`), donc rien ne peut l'en retirer.
     * Le prix comme une Unit à Lethal Damage, et la 808.1.d.2 le réannonce indéfiniment : c'est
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

        (new Cleanup(new LayersResolver(new DeclaredCharacteristics(['a-battlefield' => 1])), new Kill(new ZoneTransfer())))
            ->becomesOutstanding($game, CleanupTrigger::BoardChanged);
    }

    /**
     * **317.2.b (3c) après 317.2.d… non : après 3a** — soigner vient après le Kill, et l'ordre
     * décide de qui survit à la fin d'un tour.
     *
     * C'est le seul endroit de la task-05 où la **numérotation** du règlement change un
     * comportement plutôt qu'une organisation : soigner d'abord sauverait exactement les unités que
     * la 323.4 vient de condamner.
     */
    public function test_the_end_of_turn_cleanup_kills_before_it_heals(): void
    {
        $game = $this->board();
        $doomed = $this->unitInBase($game, 0, self::BIG, damage: 3);
        $scratched = $this->unitInBase($game, 1, self::BIG, damage: 1);

        $report = $this->cleanup()->invokeSpecial($game, SpecialCleanup::EndOfTurn);

        self::assertSame([$doomed->instanceId], $report->killed, '3a');
        self::assertSame([$scratched->instanceId], $report->healed, '3c');
        self::assertSame(0, $scratched->damage(), 'rule 419.1');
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
     * **317.2.c (3d)** — un effet « ce tour » expire, et **rien d'autre** ne le retire.
     *
     * L'exemple est celui de la 710 : « *When that effect expires at the end of the turn, it will
     * no longer be Mighty.* » Un effet `permanent` posé au même endroit reste, ce qui est la moitié
     * du test sans laquelle « la 3d vide la liste » se lirait aussi bien.
     */
    public function test_the_end_of_turn_cleanup_expires_this_turn_effects_and_only_those(): void
    {
        $game = $this->board();
        $unit = $this->unitInBase($game, 0, self::BIG, damage: 0);
        $game->addActiveEffect($this->effect($unit, ModifierOperation::Increase, 2, EffectDuration::ThisTurn));
        $game->addActiveEffect($this->effect($unit, ModifierOperation::Increase, 1, EffectDuration::Permanent));

        self::assertSame(6, $this->might()->of($game, $unit), '3 imprimés, +2 ce tour, +1 permanent');

        $this->cleanup()->invokeSpecial($game, SpecialCleanup::EndOfTurn);

        self::assertCount(1, $game->activeEffects(), 'rule 317.2.c');
        self::assertSame(EffectDuration::Permanent, $game->activeEffects()[0]->duration);
        self::assertSame(4, $this->might()->of($game, $unit));
    }

    /**
     * **317.2.c APRÈS 317.2.b, et c'est ce que la numérotation décide** — une unité blessée sous un
     * bonus qui va expirer **survit** à la fin du tour.
     *
     * Trois Might imprimés, `+2 [M] this turn`, **4 dégâts** marqués. La question est réelle et son
     * issue dépend entièrement de l'ordre des insertions de la 317.2 :
     *
     * | Sous-étape | Ce qu'elle voit | Effet |
     * |---|---|---|
     * | 3a (323.4) | Might **5**, 4 dégâts | 4 < 5, la 142.4.b n'est pas atteinte |
     * | 3c (317.2.b) | 4 dégâts | effacés (419.1) |
     * | **3d** (317.2.c) | l'effet | il expire, la Might redescend à 3 |
     *
     * Le seul ordre qui la tuerait est 3d avant 3a, que le règlement exclut ; et la 322 ne rattrape
     * rien, le 3c ayant effacé les dégâts avant que l'effet ne tombe. C'est le pendant exact de
     * {@see self::test_the_end_of_turn_cleanup_kills_before_it_heals()}, une insertion plus loin.
     */
    public function test_a_wounded_unit_under_an_expiring_bonus_survives_the_end_of_the_turn(): void
    {
        $game = $this->board();
        $unit = $this->unitInBase($game, 0, self::BIG, damage: 4);
        $game->addActiveEffect($this->effect($unit, ModifierOperation::Increase, 2, EffectDuration::ThisTurn));

        $report = $this->cleanup()->invokeSpecial($game, SpecialCleanup::EndOfTurn);

        self::assertSame([], $report->killed, '3a — 4 dégâts contre 5 Might');
        self::assertSame([$unit->instanceId], $report->healed, '3c');
        self::assertSame(ZoneId::Base, $unit->zone());
        self::assertSame(0, $unit->damage());
        self::assertSame(3, $this->might()->of($game, $unit), '3d — le bonus est parti');
    }

    /**
     * **424.1.a.2 — le 3d retire AUSSI le statut Stunned**, et c'est la seconde règle du même pas.
     *
     * ```
     * 424.1.a.2. Stunned Units lose the Stunned status during step 3d of the end of turn cleanup.
     * ```
     *
     * La règle **nomme le pas** de la 317.2.c, donc les deux gestes vivent dans la même méthode
     * (`Cleanup` `#le-3d-a-deux-regles`). Ce que ce test tient est que l'unité est stunnée pendant
     * **tout** le tour et ne l'est plus après : la seconde moitié est ci-dessous
     * ({@see self::test_an_ordinary_cleanup_leaves_a_stunned_unit_stunned()}).
     */
    public function test_the_end_of_turn_cleanup_clears_the_stunned_status(): void
    {
        $game = $this->board();
        $unit = $this->unitInBase($game, 0, self::BIG, damage: 0);
        $unit->stun();

        $this->cleanup()->invokeSpecial($game, SpecialCleanup::EndOfTurn);

        self::assertFalse($unit->isStunned(), 'rule 424.1.a.2');
    }

    /**
     * **424.1.a.2 lue par son autre bout** — un ménage ORDINAIRE ne dé-stunne rien, donc une unité
     * stunnée le reste pendant tout le tour, Showdown compris.
     *
     * Sans lui, « le 3d dé-stunne » se lirait « un Cleanup dé-stunne », et le statut disparaîtrait
     * au premier ménage — c'est-à-dire aussitôt, la 319 en rendant un Outstanding après chaque Move
     * et chaque résolution. Le Stun ne durerait alors littéralement rien, et la 424.1.b n'aurait
     * jamais l'occasion de retirer une Might d'une somme de Combat.
     */
    public function test_an_ordinary_cleanup_leaves_a_stunned_unit_stunned(): void
    {
        $game = $this->board();
        $unit = $this->unitInBase($game, 0, self::BIG, damage: 0);
        $unit->stun();

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertTrue($unit->isStunned(), 'rule 424.1.a.2 : « end of turn cleanup »');
    }

    /**
     * **Et un COMBAT Cleanup n'en retire pas non plus** : la 468.1 a bien un 3d à lui — le rappel
     * des Repelled Attackers (468.1.a.2) —, et la 424.1.a.2 écrit « *the **end of turn** cleanup* ».
     *
     * La conséquence est jouable : une unité stunnée au premier Combat d'un tour l'est encore au
     * second, donc elle n'ajoute rien aux deux sommes de la 467.2.
     */
    public function test_a_combat_cleanup_leaves_a_stunned_unit_stunned(): void
    {
        $game = $this->board();
        $unit = $this->unitInBase($game, 0, self::BIG, damage: 0);
        $unit->stun();

        $this->cleanup()->invokeSpecial($game, SpecialCleanup::Combat);

        self::assertTrue($unit->isStunned(), 'rule 424.1.a.2 : le 3d de la 468.1 n’est pas celui-là');
    }

    /**
     * **Le MÊME plateau au milieu d'un tour ne perd rien**, et c'est l'autre moitié : la 3d est une
     * **insertion** de l'Ending Special Cleanup (317.2.c), pas une sous-étape de la 323.
     *
     * Sans ce test, « la 3d expire les effets » se lirait comme « un Cleanup expire les effets »,
     * et un `+2 [M] this turn` disparaîtrait au premier ménage — c'est-à-dire aussitôt, la 319 en
     * rendant un Outstanding après chaque résolution.
     */
    public function test_an_ordinary_cleanup_expires_nothing(): void
    {
        $game = $this->board();
        $unit = $this->unitInBase($game, 0, self::BIG, damage: 0);
        $game->addActiveEffect($this->effect($unit, ModifierOperation::Increase, 2, EffectDuration::ThisTurn));

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertCount(1, $game->activeEffects());
        self::assertSame(5, $this->might()->of($game, $unit));
    }

    /**
     * **124.1** — ce que le ménage tue cesse de porter ses Temporary Modifications, effet actif
     * compris.
     *
     * La lecture était déjà juste sans ce retrait (la 711 rend l'imprimée dès que l'objet quitte le
     * Board) ; ce qu'il empêche est la **résurrection** — un `instanceId` survit à un changement de
     * zone dans ce moteur, donc un effet laissé dans la liste se rallumerait si l'objet revenait.
     */
    public function test_a_killed_unit_stops_carrying_its_active_effects(): void
    {
        $game = $this->board();
        // 4 dégâts contre 3 imprimés **+1 permanent** : la 142.4.b est atteinte tout juste, et le
        // détour par l'effet est ce qui rend le montage lisible — 3 dégâts ne suffiraient plus.
        $doomed = $this->unitInBase($game, 0, self::BIG, damage: 4);
        $survivor = $this->unitInBase($game, 1, self::BIG, damage: 0);
        $game->addActiveEffect($this->effect($doomed, ModifierOperation::Increase, 1, EffectDuration::Permanent));
        $game->addActiveEffect($this->effect($survivor, ModifierOperation::Increase, 1, EffectDuration::Permanent));

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([$doomed->instanceId], $report->killed);
        self::assertSame([$survivor->instanceId], array_map(
            static fn (ActiveEffect $effect): string => $effect->targetInstanceId,
            $game->activeEffects(),
        ));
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
     * **323.6 (5)** — « *all Permanents and Runes in Bases other than their controller's* » sont
     * rappelés.
     *
     * Ne constate rien en partie réelle — rien ne change de contrôleur (189) — et s'écrit quand
     * même, parce qu'ici la condition est **fausse** faute de producteur, là où la 323.5 serait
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
     * **323.6 (5), sa PREMIÈRE moitié — écrite le 2026-08-26 (task-38, 149.3), et elle constate
     * pour de bon.**
     *
     * ```
     * 149.3. If an unattached non-Unit Gear is at a Battlefield for any reason during a cleanup,
     *        then it is recalled to its controller's Base as a corrective action.
     * ```
     *
     * Le montage est le seul chemin qui produise cet état, et il tient en trois gestes : une unité
     * porte un gear (718, task-30), tous deux sont au Battlefield (719.3 — « *at the same
     * location* »), et l'unité **meurt**. La 719.5 coupe le lien à la sous-étape 3, la 323.6 rappelle
     * le gear à la 5, **dans la même passe**.
     *
     * **Trois assertions et chacune répond à une règle différente** : le gear est à la Base de son
     * contrôleur (149.3), il est encore sur le Board (« *recalled* » n'est pas « *killed* » — 456,
     * donc pas de 124.1 sur ses dégâts), et l'unité morte est au Trash. La quatrième compte autant :
     * le Battlefield est **vide**, ce qui rend vraie la 190.4.c pour le Cleanup suivant — un gear
     * orphelin laissé là aurait tenu le lieu à la place d'une unité qui n'existe plus.
     *
     * **Le gear n'a pas de Might déclarée et c'est délibéré** : la première rédaction de cette
     * sous-étape lisait `UnitMight::of() === null` pour dire « non-Unit », et onze tests du dépôt
     * ont rougi parce que la moitié des plateaux montent des identifiants que
     * `DeclaredCharacteristics` ne décrit pas. Le prédicat retenu ne demande rien au corpus — voir
     * `Cleanup::recallMisplaced()` `#pas-la-might`.
     */
    public function test_a_gear_whose_bearer_died_is_recalled_from_the_battlefield(): void
    {
        $game = $this->board();
        $battlefield = new Battlefield(new CardInstance('bf-0', 'a-battlefield', 0, 0, ZoneId::Battlefield));
        $battlefield->setController(0);

        $bearer = new CardInstance('p0:bearer:0', self::SENTRY, 0, 0, ZoneId::Battlefield);
        $bearer->markDamage(1);   // 142.4.b — Might 1, donc la 323.4 l'emporte
        $gear = new CardInstance('p0:gear:0', 'a-gear', 0, 0, ZoneId::Battlefield);
        $gear->attachTo($bearer->instanceId);   // 718.5.d — un seul Top-Most
        $battlefield->units->add($bearer);
        $battlefield->units->add($gear);        // 719.3 — le porteur ET l'attaché au même endroit
        $game->setBattlefields([$battlefield]);

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertContains($gear->instanceId, $report->recalled, 'rule 149.3 : rappelé');
        self::assertTrue($game->player(0)->base->contains($gear->instanceId), 'à la Base de son contrôleur');
        self::assertSame(ZoneId::Base, $gear->zone(), 'Board → Board : un Recall n’est pas un Kill (456)');
        self::assertNull($gear->attachedToInstanceId(), 'rule 719.5 : détaché à la sous-étape 3');
        self::assertTrue($game->player(0)->trash->contains($bearer->instanceId), 'rule 323.4 : le porteur est mort');
        self::assertSame([], $battlefield->units->cards(), 'rule 190.4.c : le lieu est vide pour de bon');
    }

    /**
     * **La contrepartie : un gear ENCORE attaché ne bouge pas** — « *Unattached* », 323.6.
     *
     * Sans elle, « le gear rentre à la Base » se lirait aussi bien « ce Cleanup renvoie tout gear
     * qu'il trouve », ce qui casserait la 719.3 à chaque Move : un porteur qui marche emmène son
     * équipement (719.3.a), et le Cleanup qui suit ne doit pas le lui reprendre.
     */
    public function test_a_gear_still_attached_stays_with_its_bearer(): void
    {
        $game = $this->board();
        $battlefield = new Battlefield(new CardInstance('bf-0', 'a-battlefield', 0, 0, ZoneId::Battlefield));
        $battlefield->setController(0);

        $bearer = new CardInstance('p0:bearer:0', self::BIG, 0, 0, ZoneId::Battlefield);
        $gear = new CardInstance('p0:gear:0', 'a-gear', 0, 0, ZoneId::Battlefield);
        $gear->attachTo($bearer->instanceId);
        $battlefield->units->add($bearer);
        $battlefield->units->add($gear);
        $game->setBattlefields([$battlefield]);

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([], $report->recalled, 'rule 323.6 : « Unattached » — celui-ci ne l’est pas');
        self::assertTrue($battlefield->units->contains($gear->instanceId), 'rule 719.3 : il suit son porteur');
        self::assertSame($bearer->instanceId, $gear->attachedToInstanceId());
    }

    /**
     * **323.6 (5), sa DERNIÈRE moitié** — « *Remove all Hidden cards from all Battlefields that are
     * not controlled by the same player and place them in their owner's Trash.* »
     */
    public function test_a_hidden_card_at_someone_elses_battlefield_goes_to_its_owners_trash(): void
    {
        $game = $this->board();
        $battlefield = new Battlefield(new CardInstance('bf-0', 'a-battlefield', 0, 0, ZoneId::Battlefield));
        $battlefield->setController(0);
        $hidden = new CardInstance('p1:hidden:0', self::BIG, 1, 1, ZoneId::FacedownZone);
        $hidden->markHiddenAt(1);
        $battlefield->facedownZone->add($hidden);
        $game->setBattlefields([$battlefield]);

        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([$hidden->instanceId], $report->recalled);
        self::assertTrue($game->player(1)->trash->contains($hidden->instanceId));
        // 811.1.b — elle n'est plus cachée nulle part, donc le tour d'arrivée cesse d'être un fait
        // de cet objet (`CardInstance` `#le-tour-ou-elle-a-ete-cachee`).
        self::assertNull($hidden->hiddenAtTurn());
    }

    /**
     * **422.4 — « *If a facedown card would change zones … its owner reveals it* »**, et c'est le
     * seul cri de cette routine qui ne dise pas une mort (task-134, {@see Cleanup} `#la-421-4`).
     *
     * Trois choses, et chacune est une phrase :
     *
     * - le fait est **`reveal`** (425) et non un genre de plus : la 422.4 décrit une carte qui
     *   devient temporairement connue, ce que la 425.1 nomme déjà ;
     * - le siège est le **PROPRIÉTAIRE** (127.1, « *its owner* ») et non le contrôleur du lieu —
     *   ici le siège 1, alors que le siège 0 contrôle le Battlefield ;
     * - la carte voyage en **participant** et la source est `null`, la forme du Reveal
     *   ({@see \App\Plugin\Riftbound\Game\Trigger\GameEvent::Reveal} `#une-fois-pour-n-cartes`).
     */
    public function test_a_facedown_card_that_leaves_its_zone_is_revealed(): void
    {
        $game = $this->board();
        $battlefield = new Battlefield(new CardInstance('bf-0', 'a-battlefield', 0, 0, ZoneId::Battlefield));
        $battlefield->setController(0);
        $hidden = new CardInstance('p1:hidden:0', self::BIG, 1, 1, ZoneId::FacedownZone);
        $hidden->markHiddenAt(1);
        $battlefield->facedownZone->add($hidden);
        $game->setBattlefields([$battlefield]);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::BoardChanged);
        $events = array_values(array_filter(
            $game->drainEvents(),
            static fn (EmittedEvent $event): bool => $event->event === GameEvent::Reveal,
        ));

        self::assertCount(1, $events, 'rule 422.4');
        self::assertSame(1, $events[0]->seatIndex, 'rule 127.1 : « *its OWNER reveals it* »');
        self::assertNull($events[0]->sourceInstanceId);
        self::assertSame([$hidden->instanceId], $events[0]->participantInstanceIds);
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
        return new Cleanup(new LayersResolver(new DeclaredCharacteristics([self::SENTRY => 1, self::BIG => 3])), new Kill(new ZoneTransfer()));
    }

    private function might(): LayersResolver
    {
        return new LayersResolver(new DeclaredCharacteristics([self::SENTRY => 1, self::BIG => 3]));
    }

    private function effect(
        CardInstance $target,
        ModifierOperation $operation,
        int $amount,
        EffectDuration $duration,
    ): ActiveEffect {
        return new ActiveEffect(
            'i-source',
            $target->instanceId,
            EffectLayer::Arithmetic,
            $operation,
            $amount,
            $duration,
        );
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
