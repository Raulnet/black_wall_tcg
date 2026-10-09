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
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Replacement\DeathReplacements;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoices;
use App\Plugin\Riftbound\Game\Replacement\ReplacementCost;
use App\Plugin\Riftbound\Game\Replacement\ReplacementInstruction;
use App\Plugin\Riftbound\Game\Replacement\ReplacementObject;
use App\Plugin\Riftbound\Game\Replacement\ReplacementQuestion;
use App\Plugin\Riftbound\Game\Replacement\ReplacementVerb;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **371.2 / 371.2.a — un Replacement OPTIONNEL au point d'interception** (task-160, schéma 1.67) :
 * `Unlicensed Armory` — « *The next time it dies this turn, you may pay [Fury] to recall it exhausted
 * instead* » —, la recette rejouée sans le compilateur. Ce fichier éprouve `Kill` ; le chemin de
 * session (la question, le rejeu, le siège CPU) est tenu par `GameSessionOptionalReplacementTest`.
 */
final class OptionalDeathReplacementTest extends TestCase
{
    private const ARMORY = 'ogn-023-298';
    private const UNIT = 'ogn-088-298';

    public function test_without_a_decision_the_step_stops_to_ask_the_replacements_controller(): void
    {
        [$game, $unit] = $this->armed();

        try {
            $this->kill()->byInstruction($game, $unit);
            self::fail('rule 371.2.a : le moteur ne répond jamais à la place du joueur');
        } catch (ReplacementChoiceRequired $required) {
            self::assertSame($unit->instanceId, $required->instanceId);
            self::assertSame(0, $required->seatIndex, 'rule 374 : le contrôleur du Replacement');
            self::assertSame(['fury'], $required->cost?->resources->domains);
        }

        self::assertTrue($game->battlefieldAt(0)->units->contains($unit->instanceId), 'rule 370.1.c : rien n’a eu lieu');
    }

    public function test_a_declined_replacement_lets_the_unit_die(): void
    {
        [$game, $unit] = $this->armed();
        $game->replacementChoices()->decide($unit->instanceId, false);

        $this->kill()->byInstruction($game, $unit);

        self::assertTrue($game->player(0)->trash->contains($unit->instanceId), 'rule 371.2 : décliné');
        self::assertCount(1, $game->delayedAbilities(), 'rule 371.2.b : décliné, il n’a pas été appliqué');
    }

    public function test_an_accepted_replacement_pays_from_the_pool_and_recalls_exhausted(): void
    {
        [$game, $unit] = $this->armed();
        $game->player(0)->addPower('fury', 1);
        $game->replacementChoices()->decide($unit->instanceId, true);

        self::assertFalse($this->kill()->byInstruction($game, $unit), 'rule 370.1.c');

        self::assertTrue($game->player(0)->base->contains($unit->instanceId), 'rule 457');
        self::assertTrue($unit->isExhausted(), 'rule 415');
        self::assertSame(0, $game->player(0)->powerAvailable('fury'), 'rule 445.1 : [Fury] payé');
        self::assertSame([], $game->delayedAbilities(), '« *next time* » : l’entrée a servi');
        self::assertTrue($game->replacementChoices()->isEmpty(), 'la décision est consommée');
    }

    public function test_an_accepted_replacement_the_pool_cannot_pay_lets_the_unit_die(): void
    {
        [$game, $unit] = $this->armed();
        $game->replacementChoices()->decide($unit->instanceId, true);

        $this->kill()->byInstruction($game, $unit);

        self::assertTrue($game->player(0)->trash->contains($unit->instanceId), 'rule 445.1');
    }

    public function test_the_choices_survive_a_snapshot_and_an_unknown_shape_is_refused(): void
    {
        $choices = new ReplacementChoices();
        $choices->ask(new ReplacementQuestion('p0:unit', 1, 'reaction:pass', 0));
        $choices->decide('p0:other', false);

        /** @var array<string, mixed> $json */
        $json = json_decode((string) json_encode($choices), true);
        $read = ReplacementChoices::fromArray($json, 2);

        $question = $read->question();
        self::assertNotNull($question);
        self::assertSame('p0:unit', $question->instanceId);
        self::assertSame(1, $question->seatIndex);
        self::assertSame('reaction:pass', $question->replayActionId);
        self::assertFalse($read->consume('p0:other'));
        self::assertTrue(ReplacementChoices::fromArray(null, 2)->isEmpty(), 'un état 1.66 : aucune question');

        $this->expectException(\UnexpectedValueException::class);
        ReplacementChoices::fromArray(['decisions' => ['p0:unit' => 3]], 2); // 1.70 : un booléen ou une clef (372), jamais autre chose
    }

    public function test_answering_retains_the_decision_and_hands_over_the_gesture_to_replay(): void
    {
        $choices = new ReplacementChoices();
        $choices->ask(new ReplacementQuestion('p0:unit', 0, 'reaction:pass', 1));

        $choices->answer(true);

        self::assertNull($choices->question());
        self::assertSame(['actionId' => 'reaction:pass', 'seatIndex' => 1], $choices->takeReplay());
        self::assertTrue($choices->consume('p0:unit'));
        self::assertTrue($choices->isEmpty());
    }

    /** @return array{Boardgame, CardInstance} */
    private function armed(): array
    {
        $game = Boardgame::newDuel('m-optional-replacement', 'Alice', 'Bo', rngSeed: 160, firstPlayerIndex: 0);
        $game->setBattlefields([new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield))]);
        $unit = new CardInstance('p0:chosen', self::UNIT, 0, 0, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($unit);
        $game->addDelayedAbility(
            0,
            new EffectAddress(self::ARMORY, AbilitySection::RulesText, 0),
            1,
            DelayedWindow::ThisTurn,
            DelayedQuantifier::First,
            $unit->instanceId,
        );

        return [$game, $unit];
    }

    private function kill(): Kill
    {
        $zones = new ZoneTransfer();

        return new Kill(
            $zones,
            new DeathReplacements(new DeclaredCharacteristics([self::UNIT => 3]), new ArmoryWindow()),
            new Recall($zones),
        );
    }
}

/** La recette d'`Unlicensed Armory` — « *you may pay [Fury] to recall it exhausted instead* ». */
final readonly class ArmoryWindow implements DelayedAbilityReader
{
    public function read(DelayedAbility $entry): DelayedInstruction
    {
        return new DelayedInstruction(
            $entry->window,
            $entry->quantifier,
            null,
            bound: true,
            replacement: [new ReplacementInstruction(ReplacementVerb::Recall, ReplacementObject::DyingObject, exhausted: true)],
            replacementCost: new ReplacementCost(new CardCost(0, 1, ['fury'])),
        );
    }
}
