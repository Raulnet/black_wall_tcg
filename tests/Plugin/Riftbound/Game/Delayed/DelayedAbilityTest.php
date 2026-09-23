<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Delayed;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbility;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostDirection;
use App\Plugin\Riftbound\Game\Play\CostModifier;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Tests\Plugin\Riftbound\Game\Effect\DeclaredAffectedObjects;
use PHPUnit\Framework\TestCase;

/**
 * **390 — le PORTEUR d'une capacité retardée, et ses deux lecteurs** (task-86).
 *
 * Ces tests se jouent **sans corpus et sans base** : le lecteur est un doublure qui rend
 * l'instruction qu'on lui déclare, exactement comme `DeclaredCharacteristics` déclare ce qu'une
 * carte imprime. Ce qu'ils vérifient est donc le **plateau** et les deux **lectures**, jamais la
 * grammaire — celle-ci a ses propres tests, sur des nœuds du corpus.
 */
final class DelayedAbilityTest extends TestCase
{
    /**
     * **Le contrat de sérialisation** — un snapshot porte la RECETTE et rien de compilé.
     *
     * La VERSION n'est pas assertée ici : `Boardgame::SCHEMA_VERSION` est une constante, donc une
     * comparaison littérale serait une tautologie que l'analyse statique signale. Ce que ce test
     * garde est le contrat qui l'a fait monter — l'entrée traverse le payload sans rien perdre.
     */
    public function test_an_entry_survives_a_round_trip_through_the_snapshot(): void
    {
        $game = $this->board();
        $entry = $game->addDelayedAbility(
            1,
            new EffectAddress('a-spell', AbilitySection::EffectText, 2, ['mode:0' => 1]),
            3,
            DelayedWindow::ThisTurn,
            DelayedQuantifier::First,
            'i-bound-1',
        );

        $reread = Boardgame::fromArray(json_decode(json_encode($game, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR));
        $back = $reread->delayedAbilities()[0];

        self::assertEquals($entry, $back, '390 — la recette est recopiée champ par champ');
    }

    /**
     * **La relecture LÈVE sur une fenêtre inconnue** — la stance de `SuspensionStage::from()` : une
     * fenêtre qu'un moteur plus récent sait tenir ne doit pas se relire comme celle du tour.
     */
    public function test_an_unknown_window_is_never_read_as_this_turn(): void
    {
        $this->expectException(\ValueError::class);

        DelayedAbility::fromArray([
            'id' => 'd:0',
            'controllerIndex' => 0,
            'cardId' => 'a-spell',
            'section' => 'rules_text',
            'abilityIndex' => null,
            'choices' => [],
            'stepIndex' => 0,
            // `until_next_main_phase` est une valeur RÉELLE depuis la task-90 : l'inconnue de ce
            // test est donc une fenêtre qu'aucun moteur ne porte, et le point reste le même.
            'window' => 'until_the_end_of_the_game',
            'quantifier' => 'each',
        ]);
    }

    /**
     * **L'identifiant est MONOTONE** : une entrée retirée ne libère pas son rang, sans quoi un
     * lecteur qui l'aurait mémorisé lirait une autre capacité.
     */
    public function test_a_removed_entry_never_frees_its_identifier(): void
    {
        $game = $this->board();
        $first = $game->addDelayedAbility(0, $this->address(), 0, DelayedWindow::ThisTurn, DelayedQuantifier::First);
        $game->removeDelayedAbility($first->id);
        $second = $game->addDelayedAbility(0, $this->address(), 0, DelayedWindow::ThisTurn, DelayedQuantifier::Each);

        self::assertNotSame($first->id, $second->id);
        self::assertCount(1, $game->delayedAbilities());

        // Retirer un identifiant absent est SILENCIEUX : deux lecteurs peuvent consommer la même
        // entrée dans le même pas, et faire lever le second ferait d'un ordre d'appel une règle.
        $game->removeDelayedAbility($first->id);
        self::assertCount(1, $game->delayedAbilities());
    }

    /** **317.2.c** — la fenêtre se referme au 3d du ménage de fin de tour. */
    public function test_the_window_closes_at_the_expiration_step(): void
    {
        $game = $this->board();
        $game->addDelayedAbility(0, $this->address(), 0, DelayedWindow::ThisTurn, DelayedQuantifier::Each);
        $game->addDelayedAbility(1, $this->address(), 0, DelayedWindow::ThisTurn, DelayedQuantifier::First);

        self::assertCount(2, $game->expireDelayedAbilities());
        self::assertSame([], $game->delayedAbilities());
    }

    /**
     * **390.4 — « *Units you play this turn enter ready* »**, et l'entrée `each` reste.
     */
    public function test_a_window_writes_the_entry_state_and_each_keeps_it(): void
    {
        $game = $this->board();
        $entry = $game->addDelayedAbility(0, $this->address(), 0, DelayedWindow::ThisTurn, DelayedQuantifier::Each);
        $resolver = $this->entryStateResolver([$entry->id => $this->entersReady(['unit'])]);

        $unit = new CardInstance('i-unit-0', 'a-unit', 0, 0, ZoneId::Hand);

        self::assertTrue($resolver->writtenFor($game, 0, $unit, false), '390.4');
        self::assertCount(1, $game->delayedAbilities(), 'un `each` sert autant de fois que la fenêtre dure');
    }

    /** **390 — « *The **next** unit you play this turn* »** : l'entrée `first` est consommée. */
    public function test_a_first_window_is_spent_by_the_object_it_served(): void
    {
        $game = $this->board();
        $entry = $game->addDelayedAbility(0, $this->address(), 0, DelayedWindow::ThisTurn, DelayedQuantifier::First);
        $resolver = $this->entryStateResolver([$entry->id => $this->entersReady(['unit'])]);

        $unit = new CardInstance('i-unit-0', 'a-unit', 0, 0, ZoneId::Hand);

        self::assertTrue($resolver->writtenFor($game, 0, $unit, false));
        self::assertSame([], $game->delayedAbilities(), 'elle ne s’applique qu’une fois');
        self::assertNull($resolver->writtenFor($game, 0, $unit, false), 'et le défaut de la 359.2.c reprend');
    }

    /**
     * **740.1.a / 355.9.b — la fenêtre ne dépasse ni son siège ni sa population.**
     */
    public function test_a_window_reaches_neither_the_other_seat_nor_another_type(): void
    {
        $game = $this->board();
        $entry = $game->addDelayedAbility(0, $this->address(), 0, DelayedWindow::ThisTurn, DelayedQuantifier::Each);
        $resolver = $this->entryStateResolver([$entry->id => $this->entersReady(['unit'])]);

        $foreign = new CardInstance('i-unit-1', 'a-unit', 1, 1, ZoneId::Hand);
        $gear = new CardInstance('i-gear-0', 'a-gear', 0, 0, ZoneId::Hand);

        self::assertNull($resolver->writtenFor($game, 1, $foreign, false), '740.1.a — « *units **you** play* »');
        self::assertNull($resolver->writtenFor($game, 0, $gear, false), '355.9.b — la classification décrite');
        self::assertCount(1, $game->delayedAbilities(), 'rien n’a servi, donc rien n’est consommé');
    }

    /**
     * **356.4.a — « *the next spell you play this turn costs [5] less* »**, et l'offre ne la dépense
     * PAS : seul le paiement consomme (`CostResolver` `#consommer-une-fenetre`).
     */
    public function test_a_window_discounts_the_next_card_and_only_the_payment_spends_it(): void
    {
        $game = $this->board();
        $entry = $game->addDelayedAbility(0, $this->address(), 0, DelayedWindow::ThisTurn, DelayedQuantifier::First);
        $resolver = $this->costResolver([$entry->id => $this->discounts(['spell'], 5)]);

        $spell = new CardInstance('i-spell-0', 'a-spell', 0, 0, ZoneId::Chain);

        self::assertSame(2, $resolver->totalFor($game, 0, new CardCost(7, 0), $spell)->energy, '356.4');
        self::assertSame(2, $resolver->totalFor($game, 0, new CardCost(7, 0), $spell)->energy, 'chiffrer ne dépense pas');
        self::assertCount(1, $game->delayedAbilities());

        $resolver->consumeDelayedDiscounts($game, 0, $spell);
        self::assertSame([], $game->delayedAbilities());
        self::assertSame(7, $resolver->totalFor($game, 0, new CardCost(7, 0), $spell)->energy, 'la fenêtre a servi');
    }

    /** Une carte que la fenêtre ne décrit pas paie plein tarif, et ne la consomme pas. */
    public function test_a_window_discounts_only_what_it_describes(): void
    {
        $game = $this->board();
        $entry = $game->addDelayedAbility(0, $this->address(), 0, DelayedWindow::ThisTurn, DelayedQuantifier::First);
        $resolver = $this->costResolver([$entry->id => $this->discounts(['spell'], 5)]);

        $unit = new CardInstance('i-unit-0', 'a-unit', 0, 0, ZoneId::Chain);

        self::assertSame(7, $resolver->totalFor($game, 0, new CardCost(7, 0), $unit)->energy);
        $resolver->consumeDelayedDiscounts($game, 0, $unit);
        self::assertCount(1, $game->delayedAbilities());
    }

    /** Un plateau DÉCLARÉ ne rejoue rien, et c'est la réponse exacte. */
    public function test_a_declared_board_replays_nothing(): void
    {
        $game = $this->board();
        $entry = $game->addDelayedAbility(0, $this->address(), 0, DelayedWindow::ThisTurn, DelayedQuantifier::Each);

        self::assertNull((new NoDelayedAbilities())->read($entry));
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-delayed', 'Alice', 'Bo', rngSeed: 86, firstPlayerIndex: 0);
    }

    private function address(): EffectAddress
    {
        return new EffectAddress('a-source');
    }

    /** @param list<string> $types */
    private function entersReady(array $types): DelayedInstruction
    {
        return new DelayedInstruction(
            DelayedWindow::ThisTurn,
            DelayedQuantifier::Each,
            new TargetRequirement($types, TargetController::Friendly),
            entersReady: true,
        );
    }

    /** @param list<string> $types */
    private function discounts(array $types, int $energy): DelayedInstruction
    {
        return new DelayedInstruction(
            DelayedWindow::ThisTurn,
            DelayedQuantifier::First,
            new TargetRequirement($types, TargetController::Friendly),
            costModifier: new CostModifier(CostDirection::Decrease, $energy, 0),
        );
    }

    /** @param array<string, DelayedInstruction> $declared */
    private function entryStateResolver(array $declared): EntryStateResolver
    {
        return new EntryStateResolver($this->characteristics(), new DeclaredDelayedAbilities($declared));
    }

    /** @param array<string, DelayedInstruction> $declared */
    private function costResolver(array $declared): CostResolver
    {
        return new CostResolver(
            $this->characteristics(),
            new DeclaredAffectedObjects(),
            new DeclaredDelayedAbilities($declared),
            new LayersResolver(new DeclaredCharacteristics()),
        );
    }

    private function characteristics(): DeclaredCharacteristics
    {
        return new DeclaredCharacteristics(typesByCardId: [
            'a-unit' => ['unit'],
            'a-gear' => ['gear'],
            'a-spell' => ['spell'],
        ]);
    }
}

/**
 * **Le lecteur d'un plateau DÉCLARÉ** — il rend l'instruction qu'on lui a nommée par identifiant
 * d'entrée, sans ouvrir un artefact. Le pendant de `DeclaredCharacteristics` pour la 390.
 */
final readonly class DeclaredDelayedAbilities implements DelayedAbilityReader
{
    /** @param array<string, DelayedInstruction> $byEntryId */
    public function __construct(private array $byEntryId)
    {
    }

    public function read(DelayedAbility $entry): ?DelayedInstruction
    {
        return $this->byEntryId[$entry->id] ?? null;
    }
}
