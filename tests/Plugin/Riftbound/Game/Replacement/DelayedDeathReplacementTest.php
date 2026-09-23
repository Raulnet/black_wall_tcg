<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Replacement;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\Recall;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbility;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Replacement\DeathReplacements;
use App\Plugin\Riftbound\Game\Replacement\ReplacementInstruction;
use App\Plugin\Riftbound\Game\Replacement\ReplacementObject;
use App\Plugin\Riftbound\Game\Replacement\ReplacementVerb;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **390.3 / 370 — une mort remplacée par une capacité RETARDÉE**, sur un plateau monté à la main
 * et une recette DÉCLARÉE : la stance de {@see DeathReplacementTest}, dont ce fichier est le
 * jumeau pour la troisième sorte de la 390.
 *
 * ```
 * 390.3.   Delayed Replacements are Replacement Effects that can be recognized by specifying the
 *          effect they are replacing at a specific time, or "the [Nth] time" in the description …
 * 392.     Delayed Abilities … are executed … regardless of whether the source of the Delayed
 *          Ability is still on the board or not.
 * 455.     A Recall is when a Permanent is relocated from anywhere to its Base without it being a Move.
 * ```
 *
 * L'entrée déclarée est celle de `Highlander` mot pour mot : « *Choose a friendly unit. The next
 * time it dies this turn, recall it exhausted instead.* »
 */
final class DelayedDeathReplacementTest extends TestCase
{
    private const HIGHLANDER = 'ogs-020-024';
    private const UNIT = 'ogn-088-298';

    /**
     * **370.1.a.1 — la mort n'a PAS lieu**, donc aucun `permanent_killed` n'est crié : ni
     * Deathknell (808.1.d) ni « *when a friendly unit dies* ».
     *
     * Et l'unité revient à sa Base **exhausted** (455 + 414), là où le sort qui l'a posée a fini de
     * résoudre depuis longtemps (392).
     */
    public function test_a_delayed_replacement_recalls_instead_of_killing(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0);
        $this->inscribe($game, 0, $unit->instanceId);

        self::assertFalse($this->kill($game)->byInstruction($game, $unit), 'rule 370.1.c');

        self::assertTrue($game->player(0)->base->contains($unit->instanceId), 'rule 455');
        self::assertTrue($unit->isExhausted(), 'rule 414');
        self::assertFalse($game->player(0)->trash->contains($unit->instanceId));
        self::assertSame([], $this->killsCriedFor($game), 'rule 370.1.a.1');
    }

    /**
     * **« *The **next** time* » — l'entrée quitte le plateau dès qu'elle a servi**, et la SECONDE
     * mort a lieu.
     *
     * C'est la stance de la remise de la task-86 : ce qui consomme une fenêtre est le chemin qui
     * l'APPLIQUE, et lui seul.
     */
    public function test_a_first_entry_is_spent_and_the_second_death_happens(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0);
        $this->inscribe($game, 0, $unit->instanceId);

        $this->kill($game)->byInstruction($game, $unit);

        self::assertSame([], $game->delayedAbilities(), '« *the NEXT time* »');

        self::assertTrue($this->kill($game)->byInstruction($game, $unit), 'la seconde mort a lieu');
        self::assertTrue($game->player(0)->trash->contains($unit->instanceId), 'rule 428.2');
    }

    /**
     * **359.3.e.14 — l'entrée NOMME son objet** : la mort d'une AUTRE unité amie n'est pas
     * remplacée, là où une passive décrirait une population.
     */
    public function test_it_names_its_object_and_no_other(): void
    {
        $game = $this->board();
        $chosen = $this->unitAtBattlefield($game, 0);
        $other = $this->unitAtBattlefield($game, 0, 'other');
        $this->inscribe($game, 0, $chosen->instanceId);

        self::assertTrue($this->kill($game)->byInstruction($game, $other), '359.3.e.14');
        self::assertTrue($game->player(0)->trash->contains($other->instanceId));
        self::assertCount(1, $game->delayedAbilities(), 'l’entrée n’a pas servi');
    }

    /**
     * **317.2.c — la fenêtre tombe à l'Expiration Step**, avec les effets « *this turn* » : une
     * unité qui meurt au tour suivant meurt pour de bon.
     */
    public function test_the_window_expires_with_the_turn(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0);
        $this->inscribe($game, 0, $unit->instanceId);

        $game->expireDelayedAbilities();

        self::assertSame([], $game->delayedAbilities(), 'rule 317.2.c');
        self::assertTrue($this->kill($game)->byInstruction($game, $unit));
    }

    /**
     * **La stance de `NoDelayedAbilities`** : un plateau qui ne rejoue aucune recette laisse la 428
     * faire son geste — le défaut de la règle.
     */
    public function test_a_board_without_a_reader_kills_as_before(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0);
        $this->inscribe($game, 0, $unit->instanceId);

        $zones = new ZoneTransfer();
        $kill = new Kill($zones, new DeathReplacements($this->characteristics()), new Recall($zones));

        self::assertTrue($kill->byInstruction($game, $unit));
    }

    /**
     * **427 — « *banish it instead* »** (`Smite`, task-144) : l'unité va au Bannissement et non au
     * Trash, et **aucun** `permanent_killed` n'est crié (370.1.a.1, 427.2.a).
     */
    public function test_a_delayed_replacement_can_banish_instead_of_killing(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0);
        $this->inscribe($game, 0, $unit->instanceId);

        $zones = new ZoneTransfer();
        $kill = new Kill(
            $zones,
            new DeathReplacements($this->characteristics(), new SmiteWindow()),
            new Recall($zones),
        );

        self::assertFalse($kill->byInstruction($game, $unit), 'rule 370.1.c');
        self::assertTrue($game->player(0)->banishment->contains($unit->instanceId), 'rule 427');
        self::assertFalse($game->player(0)->trash->contains($unit->instanceId), 'rule 427.2.a');
        self::assertSame([], $this->killsCriedFor($game), 'rule 370.1.a.1');
        self::assertSame([], $game->delayedAbilities(), '« *first* » : l’entrée a servi');
    }

    /** 390.3 — l'entrée que `Highlander` inscrit, rejouée sans le compilateur. */
    private function inscribe(Boardgame $game, int $seat, string $instanceId): void
    {
        $game->addDelayedAbility(
            $seat,
            new EffectAddress(self::HIGHLANDER, AbilitySection::RulesText, 1),
            1,
            DelayedWindow::ThisTurn,
            DelayedQuantifier::First,
            $instanceId,
        );
    }

    /** @return list<string|null> */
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

    private function kill(Boardgame $game): Kill
    {
        $zones = new ZoneTransfer();

        return new Kill(
            $zones,
            new DeathReplacements($this->characteristics(), new HighlanderWindow()),
            new Recall($zones),
        );
    }

    private function characteristics(): DeclaredCharacteristics
    {
        return new DeclaredCharacteristics([self::UNIT => 3]);
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-delayed-replacement', 'Alice', 'Bo', rngSeed: 142, firstPlayerIndex: 0);
        $game->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);

        return $game;
    }

    private function unitAtBattlefield(Boardgame $game, int $seat, string $suffix = 'chosen'): CardInstance
    {
        $card = new CardInstance(
            sprintf('p%d:%s', $seat, $suffix),
            self::UNIT,
            $seat,
            $seat,
            ZoneId::Battlefield,
        );
        $game->battlefieldAt(0)->units->add($card);

        return $card;
    }
}

/**
 * Le lecteur d'une recette DÉCLARÉE — celle de `Highlander`, rejouée sans le compilateur.
 *
 * Le pendant de {@see DeclaredCharacteristics} pour la 390.3 : ce que ce fichier éprouve est le
 * point d'interception, pas la lecture de l'artefact — celle-là est tenue par
 * {@see \App\Tests\Plugin\Riftbound\Service\GameSetup\DelayedAbilityShapeTest}.
 */
final readonly class HighlanderWindow implements DelayedAbilityReader
{
    public function read(DelayedAbility $entry): DelayedInstruction
    {
        return new DelayedInstruction(
            $entry->window,
            $entry->quantifier,
            null,
            bound: true,
            replacement: [new ReplacementInstruction(
                ReplacementVerb::Recall,
                ReplacementObject::DyingObject,
                exhausted: true,
            )],
        );
    }
}

/** Le lecteur de la recette de `Smite` — « *If it would die this turn, banish it instead* ». */
final readonly class SmiteWindow implements DelayedAbilityReader
{
    public function read(DelayedAbility $entry): DelayedInstruction
    {
        return new DelayedInstruction(
            $entry->window,
            $entry->quantifier,
            null,
            bound: true,
            replacement: [new ReplacementInstruction(ReplacementVerb::Banish, ReplacementObject::DyingObject)],
        );
    }
}
