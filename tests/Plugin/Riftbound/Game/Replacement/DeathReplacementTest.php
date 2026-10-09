<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Replacement;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\Recall;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Cleanup\SpecialCleanup;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Replacement\DeathReplacement;
use App\Plugin\Riftbound\Game\Replacement\DeathReplacements;
use App\Plugin\Riftbound\Game\Replacement\ReplacementInstruction;
use App\Plugin\Riftbound\Game\Replacement\ReplacementObject;
use App\Plugin\Riftbound\Game\Replacement\ReplacementVerb;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **370 — une mort qui n'a pas lieu**, éprouvée sur les DEUX causes du Kill (429.1.a).
 *
 * Le plateau est monté à la main et le corpus DÉCLARÉ ({@see DeclaredCharacteristics}), la stance
 * de `CleanupTest` : ce qui est éprouvé est le point d'interception, pas la lecture d'un artefact
 * — celle-là est tenue par {@see \App\Tests\Plugin\Riftbound\Service\GameSetup\DeathReplacementShapeTest}.
 *
 * Le Replacement déclaré est celui de `Zhonya's Hourglass` mot pour mot : « *The next time a
 * friendly unit would die, kill this instead. Recall that unit exhausted.* »
 */
final class DeathReplacementTest extends TestCase
{
    private const HOURGLASS = 'ogn-077-298';
    private const UNIT = 'ogn-088-298';

    /**
     * **370.1.a.1 / 370.1.c** — les Lethal Damage de la 323.4 ne tuent plus : Zhonya part au Trash
     * à sa place, l'unité revient à la Base **exhausted**, et **aucun `permanent_killed` n'est crié
     * pour elle** — donc aucun Deathknell (808.1.d) et aucun « *when a friendly unit dies* ».
     *
     * <a id="le-combat-cleanup"></a>
     * **Le Cleanup est celui d'un COMBAT (468.1), et ce n'est pas un détail de montage** : la 456
     * n'efface aucun dégât (`Recall` `#rien-ne-tombe`), donc ce qui sauve réellement l'unité est le
     * 3c de la 468.1.a.1, qui efface les dégâts du plateau entier dans le MÊME passage. C'est le
     * cas réel — des Lethal Damage arrivent par un Combat —, et la mort d'une unité recallée hors
     * de ce cas est mesurée par
     * {@see self::test_a_recalled_unit_keeps_its_lethal_damage_outside_a_combat_cleanup()}.
     */
    public function test_a_lethal_damage_death_is_replaced_and_never_announced(): void
    {
        $game = $this->board();
        $source = $this->cardInBase($game, 0, self::HOURGLASS);
        $unit = $this->cardInBase($game, 0, self::UNIT, damage: 3);

        $report = $this->cleanup($game)->invokeSpecial($game, SpecialCleanup::Combat);

        self::assertSame([$unit->instanceId], $report->replaced, 'rule 370.1.c');
        self::assertSame([], $report->deathTriggers, 'rule 370.1.a.1 — la mort n’a pas lieu');
        self::assertNotContains($unit->instanceId, $report->killed);

        self::assertTrue($game->player(0)->base->contains($unit->instanceId), 'rule 456');
        self::assertTrue($unit->isExhausted(), 'rule 415');
        self::assertTrue($game->player(0)->trash->contains($source->instanceId), 'rule 429.2');

        self::assertSame(
            [$source->instanceId],
            $this->killsCriedFor($game),
            'seul le remplaçant meurt, et lui s’annonce',
        );
    }

    /**
     * **429.1.a.1 — l'autre cause**, une Kill Instruction : le même point d'interception, le même
     * résultat, et `byInstruction()` rend `false` parce que rien n'est allé au Trash.
     */
    public function test_a_kill_instruction_is_replaced_too(): void
    {
        $game = $this->board();
        $source = $this->cardInBase($game, 0, self::HOURGLASS);
        $unit = $this->cardInBase($game, 0, self::UNIT);

        self::assertFalse($this->kill($game)->byInstruction($game, $unit));

        self::assertTrue($game->player(0)->base->contains($unit->instanceId));
        self::assertTrue($unit->isExhausted());
        self::assertTrue($game->player(0)->trash->contains($source->instanceId));
        self::assertSame([$source->instanceId], $this->killsCriedFor($game));
    }

    /**
     * **370.2 — « *can only be applied once to an event* »**, et la 363 fait le reste : deux morts
     * simultanées, une seule remplacée, parce que la source du Replacement s'est tuée elle-même et
     * n'est plus sur le Board quand la seconde est examinée.
     */
    public function test_two_simultaneous_deaths_get_one_replacement(): void
    {
        $game = $this->board();
        $this->cardInBase($game, 0, self::HOURGLASS);
        $first = $this->cardInBase($game, 0, self::UNIT, damage: 3);
        $second = $this->cardInBase($game, 0, self::UNIT, damage: 3);

        $report = $this->cleanup($game)->invokeSpecial($game, SpecialCleanup::Combat);

        self::assertSame([$first->instanceId], $report->replaced);
        self::assertContains($second->instanceId, $report->killed, 'rule 370.2');
        self::assertTrue($game->player(0)->trash->contains($second->instanceId));
    }

    /**
     * **740.1.a — « *a **friendly** unit* »** : la mort d'une unité ennemie n'est pas remplacée, et
     * le camp se lit relativement à la SOURCE.
     */
    public function test_an_enemy_death_is_not_replaced(): void
    {
        $game = $this->board();
        $source = $this->cardInBase($game, 0, self::HOURGLASS);
        $enemy = $this->cardInBase($game, 1, self::UNIT, damage: 3);

        $report = $this->cleanup($game)->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([], $report->replaced);
        self::assertSame([$enemy->instanceId], $report->killed);
        self::assertTrue($game->player(0)->base->contains($source->instanceId), 'rien ne l’a tuée');
    }

    /**
     * **363 — une source qui n'est plus sur le Board ne remplace plus**, sans qu'aucun chemin n'ait
     * eu à retirer quoi que ce soit (`DeathReplacement` `#rien-nest-stocke`).
     */
    public function test_a_source_in_the_trash_replaces_nothing(): void
    {
        $game = $this->board();
        $source = $this->cardInBase($game, 0, self::HOURGLASS);
        $game->player(0)->base->remove($source->instanceId);
        $source->moveTo(ZoneId::Trash);
        $game->player(0)->trash->add($source);

        $unit = $this->cardInBase($game, 0, self::UNIT, damage: 3);

        $report = $this->cleanup($game)->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([], $report->replaced);
        self::assertSame([$unit->instanceId], $report->killed);
    }

    /**
     * **La stance de `DeclaredCharacteristics`** : un plateau qui ne déclare aucun Replacement
     * laisse la 429 faire son geste — c'est le défaut de la règle, et c'est ce qu'un `Kill`
     * construit sans registre répond ({@see Kill} `#linterception`).
     */
    public function test_a_board_that_declares_no_replacement_kills_as_before(): void
    {
        $game = $this->board();
        $unit = $this->cardInBase($game, 0, self::UNIT);

        self::assertTrue((new Kill(new ZoneTransfer()))->byInstruction($game, $unit));
        self::assertTrue($game->player(0)->trash->contains($unit->instanceId));
    }

    /**
     * **458 — « *Recalling is not a Move* »** : aucun `move_completed` n'est crié, donc un « *when a
     * unit moves* » ne voit rien de ce que la 370 vient de faire.
     */
    public function test_the_recall_of_a_replacement_is_not_a_move(): void
    {
        $game = $this->board();
        $this->cardInBase($game, 0, self::HOURGLASS);
        $unit = $this->cardAtBattlefield($game, 0, self::UNIT);

        $this->kill($game)->byInstruction($game, $unit);

        self::assertTrue($game->player(0)->base->contains($unit->instanceId), 'rule 456');
        self::assertSame([], array_filter(
            $game->pendingEvents(),
            static fn (object $event): bool => $event->event === GameEvent::MoveCompleted,
        ), 'rule 458');
    }

    /**
     * **456 / 143.3.b — un Recall n'efface AUCUN dégât**, et le règlement ne les efface qu'à deux
     * moments : la fin de tour (317.2.b) et un Combat Cleanup (468.1.a.1).
     *
     * Hors de ces deux-là, l'unité revient à la Base avec ses Lethal Damage marqués et **meurt au
     * tour de boucle suivant** de la 322 — la source, elle, s'est tuée et ne remplace plus rien
     * (363). C'est la lettre, et c'est aussi ce qui fait TERMINER le point fixe
     * ({@see \App\Plugin\Riftbound\Game\Cleanup\Cleanup} `#le-point-fixe-termine`) : le corpus
     * écrit « *heal it* » sur les cartes qui veulent réellement sauver l'unité (`Soraka, Wanderer`,
     * `Altar of Blood`, `Tactical Retreat`) et l'omet sur celles qui ne le veulent pas.
     */
    public function test_a_recalled_unit_keeps_its_lethal_damage_outside_a_combat_cleanup(): void
    {
        $game = $this->board();
        $source = $this->cardInBase($game, 0, self::HOURGLASS);
        $unit = $this->cardInBase($game, 0, self::UNIT, damage: 3);

        $report = $this->cleanup($game)->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        self::assertSame([$unit->instanceId], $report->replaced, 'la 370 a bien remplacé');
        self::assertSame([$unit->instanceId], $report->killed, 'rule 322 — le passage suivant');
        self::assertTrue($game->player(0)->trash->contains($source->instanceId));
        self::assertSame(3, $report->iterations, 'rule 322 — remplacer, tuer, constater');
    }

    /**
     * Les `instanceId` dont une mort a été criée (808.1.d.2).
     *
     * @return list<string|null>
     */
    private function killsCriedFor(Boardgame $game): array
    {
        return array_values(array_map(
            static fn (object $event): ?string => $event->sourceInstanceId,
            array_filter(
                $game->pendingEvents(),
                static fn (object $event): bool => $event->event === GameEvent::PermanentKilled,
            ),
        ));
    }

    private function cleanup(Boardgame $game): Cleanup
    {
        return new Cleanup($this->resolver(), $this->kill($game));
    }

    private function kill(Boardgame $game): Kill
    {
        $zones = new ZoneTransfer();

        return new Kill($zones, new DeathReplacements($this->characteristics()), new Recall($zones));
    }

    private function resolver(): LayersResolver
    {
        return new LayersResolver($this->characteristics());
    }

    /** Le corpus DÉCLARÉ : la Might des deux cartes, et le Replacement de `Zhonya's Hourglass`. */
    private function characteristics(): DeclaredCharacteristics
    {
        return new DeclaredCharacteristics(
            [self::UNIT => 3],
            deathReplacementsByCardId: [self::HOURGLASS => [new DeathReplacement(
                [
                    new ReplacementInstruction(ReplacementVerb::Kill, ReplacementObject::Source),
                    new ReplacementInstruction(
                        ReplacementVerb::Recall,
                        ReplacementObject::DyingObject,
                        exhausted: true,
                    ),
                ],
                friendlyOnly: true,
            )]],
        );
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-replacement', 'Alice', 'Bo', rngSeed: 120, firstPlayerIndex: 0);
        $game->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);

        return $game;
    }

    private function cardInBase(Boardgame $game, int $seat, string $cardId, int $damage = 0): CardInstance
    {
        $card = new CardInstance(
            sprintf('p%d:%s:%d', $seat, $cardId, $game->player($seat)->base->count()),
            $cardId,
            $seat,
            $seat,
            ZoneId::Base,
        );
        $card->markDamage($damage);
        $game->player($seat)->base->add($card);

        return $card;
    }

    private function cardAtBattlefield(Boardgame $game, int $seat, string $cardId): CardInstance
    {
        $card = new CardInstance(sprintf('p%d:bf:%s', $seat, $cardId), $cardId, $seat, $seat, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($card);

        return $card;
    }
}
