<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Combat\CombatStep;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **466.2.c.3 / 383.4.e-f — gagner une désignation de Combat, et le crier une seule fois.**
 *
 * ```
 * 466.2.c.3.   The attacker and defender gain the Attacker or Defender designation now… Units at
 *              the Contested Battlefield controlled by the Attacker or Defender gain the Attacker
 *              or Defender designation now, as appropriate.
 * 466.2.c.3.a. If a Unit … becomes present at this Battlefield after this moment, it will gain the
 *              designation during the Cleanup phase following the action that caused it to become
 *              present.
 * 383.4.e.     Attack Triggers … trigger when a Unit or Player gains the Attacker designation for
 *              the FIRST TIME during a combat.
 * 383.4.e.2.a. These triggers will only have their condition checked once per combat, despite a
 *              Unit being able to gain and lose the Attacker designation multiple times in the
 *              same combat.
 * ```
 *
 * <a id="pourquoi-un-fichier"></a>
 * ## Pourquoi un fichier à part de `CleanupTest`
 *
 * `CleanupTest` éprouve ce que la 323.2 **pose** — quel marqueur atterrit sur quelle unité —, et
 * son montage n'a besoin d'aucun événement. Celui-ci éprouve ce qu'elle **crie**, ce qui demande
 * exactement l'inverse : des Cleanups enchaînés, une file lue entre chacun, et des Combats qui
 * s'ouvrent et se referment. C'est le partage que `BecameMightyTest` `#pourquoi-un-fichier` a déjà
 * fait pour la 709, et pour la même raison — la moitié des constantes de l'un ne servirait pas à
 * l'autre.
 *
 * @see \App\Plugin\Riftbound\Game\Cleanup\Cleanup::assignCombatDesignations() la sous-étape, et ses arbitrages
 * @see \App\Plugin\Riftbound\Game\Trigger\GameEvent::GainsAttackerDesignation  pourquoi la transition EST « la première fois »
 */
final class CombatDesignationsTest extends TestCase
{
    /** Une unité quelconque : la 323.2 ne regarde ni la Might ni le type, seulement la présence. */
    private const UNIT = 'a-unit';

    /**
     * **466.2.c.3 puis 383.4.e.2.a** — elle crie en étant désignée, et **jamais deux fois**.
     *
     * Les deux moitiés sont un seul test parce que la seconde n'a de sens qu'après la première :
     * un émetteur qui crierait à chaque Cleanup passerait la moitié « elle crie » sans qu'on le
     * voie, et un Combat en traverse plusieurs.
     */
    public function test_a_unit_at_the_contested_battlefield_shouts_once_per_combat(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, seat: 0);

        $game->beginShowdown($this->combat());
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame(
            [GameEvent::GainsAttackerDesignation->value => [$unit->instanceId]],
            $this->drain($game),
            '464.2.c.3',
        );

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame([], $this->drain($game), '383.4.e.2.a — une fois par combat');
    }

    /**
     * **466.2.c.3.a** — une unité qui arrive **après** l'ouverture crie au Cleanup qui la désigne.
     *
     * C'est la sous-règle qui fait de la 323.2 le seul écrivain (`Cleanup`
     * `#elle-crie-la-transition`) : `CombatProcess::open()` ne désigne que les *joueurs*, donc une
     * unité posée ou arrivée en cours de Combat n'a personne d'autre pour la marquer. Le test met
     * les deux unités sur le même Battlefield, à deux Cleanups d'écart, pour que le second cri se
     * lise comme un second cri et non comme une répétition du premier.
     */
    public function test_a_unit_that_arrives_during_the_combat_shouts_at_the_cleanup_that_designates_it(): void
    {
        $game = $this->board();
        $first = $this->unitAtBattlefield($game, seat: 0);

        $game->beginShowdown($this->combat());
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame(
            [GameEvent::GainsAttackerDesignation->value => [$first->instanceId]],
            $this->drain($game),
        );

        $late = $this->addUnit($game, seat: 0, suffix: 'late');
        $game->battlefieldAt(0)->units->add($late);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame(
            [GameEvent::GainsAttackerDesignation->value => [$late->instanceId]],
            $this->drain($game),
            '464.2.c.3.a — et la première ne recrie pas',
        );
    }

    /**
     * **466.2.c.2 / 383.4.f** — le défenseur crie **son** événement, et le siège est le sien.
     *
     * Les deux unités sont au même Battlefield, ce que la 141.1.a.1 autorise et qui est même le cas
     * normal d'un Combat. Ce qui décide de la désignation est le **contrôle** (189) et non la
     * localité : lire l'Attacker du Combat aurait marqué les deux unités du même côté, ce qu'un
     * plateau à une seule unité n'aurait pas montré.
     */
    public function test_each_side_shouts_its_own_event_under_its_own_seat(): void
    {
        $game = $this->board();
        $attacking = $this->unitAtBattlefield($game, seat: 0);
        $defending = $this->addUnit($game, seat: 1, suffix: 'def');
        $game->battlefieldAt(0)->units->add($defending);

        $game->beginShowdown($this->combat());
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        $events = $game->drainEvents();
        $bySeat = [];
        foreach ($events as $event) {
            $bySeat[$event->seatIndex] = [$event->event, $event->sourceInstanceId];
        }

        self::assertSame([GameEvent::GainsAttackerDesignation, $attacking->instanceId], $bySeat[0] ?? null);
        self::assertSame([GameEvent::GainsDefenderDesignation, $defending->instanceId], $bySeat[1] ?? null);
    }

    /**
     * **468.7.a puis 466.2.c.3** — un second Combat crie de nouveau.
     *
     * « *For the first time **during a combat*** » borne la première fois **au Combat**, pas à la
     * partie : la fin du premier retire les désignations (323.2 n'en justifie plus aucune), donc la
     * transition se refait. C'est la même lecture que `BecameMightyTest` fait de la 709 avec son
     * seuil refranchi, et elle se vérifie de la même façon — trois Cleanups, dont celui du milieu
     * ne dit rien.
     */
    public function test_a_second_combat_shouts_again(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, seat: 0);

        $game->beginShowdown($this->combat());
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertNotSame([], $this->drain($game));

        $game->endShowdown();
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        self::assertSame([], $this->drain($game), '323.2.c — perdre une désignation ne crie pas');

        $game->beginShowdown($this->combat());
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame(
            [GameEvent::GainsAttackerDesignation->value => [$unit->instanceId]],
            $this->drain($game),
            '383.4.e — un second combat, une seconde première fois',
        );
    }

    /**
     * **Aucun Combat, aucun cri** — et c'est plus qu'une évidence.
     *
     * La 323.2.c tourne à **chaque** Cleanup, y compris hors Combat (`Cleanup`
     * `#assignCombatDesignations`), parce qu'elle nettoie ce qui traîne ailleurs. Un émetteur posé
     * du mauvais côté de cette boucle crierait donc à chaque ménage de la partie, sur toutes les
     * unités du plateau — le contraire exact d'« une fois par combat ».
     */
    public function test_no_combat_no_shout(): void
    {
        $game = $this->board();
        $this->unitAtBattlefield($game, seat: 0);

        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertSame([], $this->drain($game));
    }

    /**
     * <a id="le-joueur-ne-crie-pas"></a>
     * **Le fait du JOUEUR (466.2.c.1) n'est pas crié, et ce test le VERROUILLE.**
     *
     * La 383.4.e dit « *a Unit **or Player*** » et `CombatProcess::open()` désigne bien les deux
     * joueurs ; ce cri-là n'est pourtant pas écrit, et le motif complet est sur
     * `GameEvent::GainsAttackerDesignation` `#le-joueur-ne-crie-pas` — **zéro** carte du corpus
     * porte la forme qui l'entendrait (`any/any` + `role: controller`), et l'émettre à côté des
     * cris d'unités ferait partir une telle capacité N+1 fois au lieu d'une.
     *
     * Ce qu'un test peut en dire est ce qui est vérifiable ici : **tout événement de désignation
     * porte un objet**, donc aucun n'est le fait sans objet d'un joueur. Le jour où le
     * `participantInstanceIds` du ⚖️ n°1 (tranche 2) arrivera, c'est cette assertion-là qu'il
     * faudra relire — et elle sera au bon endroit pour être relue.
     */
    public function test_no_designation_event_is_shouted_without_an_object(): void
    {
        $game = $this->board();
        $this->unitAtBattlefield($game, seat: 0);
        $defending = $this->addUnit($game, seat: 1, suffix: 'def');
        $game->battlefieldAt(0)->units->add($defending);

        $game->beginShowdown($this->combat());
        $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        $events = array_filter(
            $game->drainEvents(),
            static fn (EmittedEvent $event): bool => in_array($event->event, [
                GameEvent::GainsAttackerDesignation,
                GameEvent::GainsDefenderDesignation,
            ], true),
        );

        self::assertCount(2, $events, 'les deux unités du Battlefield, et rien de plus');
        foreach ($events as $event) {
            self::assertNotNull($event->sourceInstanceId, '464.2.c.1 — le joueur ne crie pas');
        }
    }

    /**
     * **322 — le point fixe ne fait pas crier deux fois**, et la garde est structurelle.
     *
     * Un Cleanup qui constate quelque chose rejoue sa séquence entière, donc la 323.2 repasse sur
     * un marqueur qu'elle vient de poser. Rien n'est écrit pour ça : `$had` est vrai à la seconde
     * passe, exactement comme `observeMight()` `#ne-fait-pas-boucler` relit sa mémoire.
     *
     * Le rebouclage est forcé par un vrai constat — une unité à Lethal Damage meurt à la première
     * passe (323.4) —, sans quoi le test serait vert sur un Cleanup à une seule itération.
     */
    public function test_the_fixed_point_does_not_shout_twice(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, seat: 0);

        $doomed = $this->addUnit($game, seat: 0, suffix: 'doomed');
        $doomed->markDamage(9);
        $game->player(0)->base->add($doomed);

        $game->beginShowdown($this->combat());
        $report = $this->cleanup()->becomesOutstanding($game, CleanupTrigger::PhaseChanged);

        self::assertGreaterThan(1, $report->iterations, 'le montage doit vraiment faire reboucler la 322');
        self::assertSame(
            [GameEvent::GainsAttackerDesignation->value => [$unit->instanceId]],
            $this->drain($game),
            'un seul cri pour une seule transition',
        );
    }

    /**
     * Les désignations criées, groupées par événement et **en vidant** la file.
     *
     * @return array<string, list<string>>
     */
    private function drain(Boardgame $game): array
    {
        $shouted = [];

        foreach ($game->drainEvents() as $event) {
            if (!in_array($event->event, [
                GameEvent::GainsAttackerDesignation,
                GameEvent::GainsDefenderDesignation,
            ], true)) {
                continue;
            }

            $shouted[$event->event->value][] = (string) $event->sourceInstanceId;
        }

        return $shouted;
    }

    private function cleanup(): Cleanup
    {
        return new Cleanup(new LayersResolver(new DeclaredCharacteristics([self::UNIT => 3], [])), new Kill(new ZoneTransfer()));
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-designations', 'Alice', 'Bo', rngSeed: 464, firstPlayerIndex: 0);
        $game->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);

        return $game;
    }

    /** Une unité **à** un Battlefield (141.1.a.1) — la seule Location où la 323.2 désigne. */
    private function unitAtBattlefield(Boardgame $game, int $seat): CardInstance
    {
        $card = $this->addUnit($game, $seat, 'first');
        $game->battlefieldAt(0)->units->add($card);

        return $card;
    }

    private function addUnit(Boardgame $game, int $seat, string $suffix): CardInstance
    {
        return new CardInstance(
            sprintf('p%d:%s:%s', $seat, self::UNIT, $suffix),
            self::UNIT,
            $seat,
            $seat,
            ZoneId::Battlefield,
        );
    }

    /** 467 — un Combat au Battlefield 0, dont le siège 0 est l'Attacker (466.2.c.1). */
    private function combat(): Showdown
    {
        return new Showdown(0, CombatStep::Showdown, attackerIndex: 0, defenderIndex: 1);
    }
}
