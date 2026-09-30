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
use App\Plugin\Riftbound\Game\Replacement\ReplacementVerb;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **372 / 370.2 / 371.2.b — plusieurs Replacements sur la MÊME mort** (task-175, T2) : le contrôleur de
 * l'objet choisit lequel s'applique, parmi ceux qui restent ; un optionnel décliné n'est pas consommé.
 * `Unlicensed Armory` (optionnel, [Fury]) et `Tactical Retreat` (obligatoire), recettes rejouées sans
 * le compilateur.
 */
final class OrderedDeathReplacementsTest extends TestCase
{
    private const ARMORY = 'ogn-023-298';
    private const RETREAT = 'unl-175-219';
    private const UNIT = 'ogn-088-298';

    public function test_two_replacements_on_one_death_ask_the_controller_of_the_dying_object_which_applies(): void
    {
        [$game, $unit, $armory, $retreat] = $this->armed();

        try {
            $this->kill()->byInstruction($game, $unit);
            self::fail('rule 372 : l’ordre est au contrôleur de l’objet');
        } catch (ReplacementChoiceRequired $required) {
            self::assertSame($unit->instanceId, $required->instanceId);
            self::assertSame(0, $required->seatIndex, 'rule 372 : le contrôleur de l’objet');
            self::assertSame([$armory, $retreat], $required->options, 'l’ordre servi : les retardés, puis les imprimés');
            self::assertNull($required->cost, 'une question d’ordre ne porte pas un coût à elle seule');
        }

        self::assertTrue($game->battlefieldAt(0)->units->contains($unit->instanceId), 'rule 370.1.c : rien n’a eu lieu');
    }

    public function test_the_chosen_mandatory_replacement_applies_and_the_other_stays(): void
    {
        [$game, $unit, $armory, $retreat] = $this->armed();
        $game->replacementChoices()->decide($unit->instanceId, $retreat);

        self::assertFalse($this->kill()->byInstruction($game, $unit), 'rule 370.1.c');

        self::assertTrue($game->player(0)->base->contains($unit->instanceId), 'rule 455');
        self::assertSame([$armory], array_map(static fn (DelayedAbility $entry): string => $entry->id, $game->delayedAbilities()), 'rule 371.2.b : l’Armory n’a pas servi');
    }

    public function test_the_chosen_optional_replacement_is_paid_and_applies(): void
    {
        [$game, $unit, $armory, $retreat] = $this->armed();
        $game->player(0)->addPower('fury', 1);
        $game->replacementChoices()->decide($unit->instanceId, $armory);

        $this->kill()->byInstruction($game, $unit);

        self::assertTrue($game->player(0)->base->contains($unit->instanceId));
        self::assertSame(0, $game->player(0)->powerAvailable('fury'), 'rule 444.1');
        self::assertSame([$retreat], array_map(static fn (DelayedAbility $entry): string => $entry->id, $game->delayedAbilities()));
    }

    public function test_declining_every_optional_replacement_lets_the_unit_die(): void
    {
        [$game, $unit] = $this->armed(retreat: false, armories: 2);
        $game->replacementChoices()->decide($unit->instanceId, false);

        $this->kill()->byInstruction($game, $unit);

        self::assertTrue($game->player(0)->trash->contains($unit->instanceId), 'rule 371.2');
        self::assertCount(2, $game->delayedAbilities(), 'rule 371.2.b');
    }

    public function test_a_chosen_replacement_survives_a_snapshot(): void
    {
        $choices = new ReplacementChoices();
        $choices->decide('p0:unit', 'd:1');

        /** @var array<string, mixed> $json */
        $json = json_decode((string) json_encode($choices), true);

        self::assertSame('d:1', ReplacementChoices::fromArray($json, 2)->consume('p0:unit'), 'schéma 1.70');
    }

    /** @return array{Boardgame, CardInstance, string, string} */
    private function armed(bool $retreat = true, int $armories = 1): array
    {
        $game = Boardgame::newDuel('m-ordered-replacements', 'Alice', 'Bo', rngSeed: 175, firstPlayerIndex: 0);
        $game->setBattlefields([new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield))]);
        $unit = new CardInstance('p0:chosen', self::UNIT, 0, 0, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($unit);

        for ($i = 0; $i < $armories; ++$i) {
            $game->addDelayedAbility(0, new EffectAddress(self::ARMORY, AbilitySection::RulesText, 0), 1, DelayedWindow::ThisTurn, DelayedQuantifier::First, $unit->instanceId);
        }

        if ($retreat) {
            $game->addDelayedAbility(0, new EffectAddress(self::RETREAT, AbilitySection::RulesText, 0), 1, DelayedWindow::ThisTurn, DelayedQuantifier::First, $unit->instanceId);
        }

        $ids = array_map(static fn (DelayedAbility $entry): string => $entry->id, $game->delayedAbilities());

        return [$game, $unit, $ids[0], $ids[1] ?? ''];
    }

    private function kill(): Kill
    {
        $zones = new ZoneTransfer();

        return new Kill(
            $zones,
            new DeathReplacements(new DeclaredCharacteristics([self::UNIT => 3]), new TwoWindows()),
            new Recall($zones),
        );
    }
}

/** L'Armory (optionnelle, [Fury]) et la Retraite (obligatoire), lues par la carte de l'adresse. */
final readonly class TwoWindows implements DelayedAbilityReader
{
    public function read(DelayedAbility $entry): DelayedInstruction
    {
        $recall = [new ReplacementInstruction(ReplacementVerb::Recall, ReplacementObject::DyingObject, exhausted: true)];

        return new DelayedInstruction(
            $entry->window,
            $entry->quantifier,
            null,
            bound: true,
            replacement: $recall,
            replacementCost: $entry->address->cardId === 'ogn-023-298' ? new ReplacementCost(new CardCost(0, 1, ['fury'])) : null,
        );
    }
}
