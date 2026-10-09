<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Damage;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Damage\BonusDamage;
use App\Plugin\Riftbound\Game\Damage\BonusDamageModifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbility;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **712-715 — le Bonus Damage lu à chaque Deal**, sur un plateau monté à la main et un corpus
 * DÉCLARÉ ({@see DeclaredCharacteristics}), la stance de `DeathReplacementTest` : ce qui est
 * éprouvé est le **lecteur**, pas la lecture d'un artefact — celle-là est tenue par
 * {@see \App\Tests\Plugin\Riftbound\Service\GameSetup\BonusDamageShapeTest}.
 *
 * Les deux modificateurs déclarés sont ceux du corpus mot pour mot : `Annie, Fiery` (« *Your spells
 * and abilities deal 1 Bonus Damage* ») et `Void Gate` (« *Spells and abilities affecting units
 * here each deal 1 Bonus Damage* »).
 */
final class BonusDamageTest extends TestCase
{
    private const ANNIE = 'ogs-001-024';
    private const VOID_GATE = 'ogn-296-298';
    private const UNIT = 'ogn-088-298';

    /** « *[Exhaust]: The next spell you play this turn deals 1 Bonus Damage.* » */
    private const TOME = 'ogn-032-298';

    /** Un sort quelconque : ce que la fenêtre du Tome nomme est un TYPE, jamais une carte. */
    private const SPELL = 'ogn-089-298';

    /** **740.1.a — « *YOUR* spells and abilities » : le camp se lit sur le siège qui résout.** */
    public function test_a_friendly_source_adds_to_its_controllers_deals_only(): void
    {
        $game = $this->board();
        $this->cardInBase($game, 0, self::ANNIE);
        $target = $this->cardAtBattlefield($game, 1, self::UNIT);

        self::assertSame(1, $this->bonusDamage()->forDeal($game, 0, null, $target));
        self::assertSame(0, $this->bonusDamage()->forDeal($game, 1, null, $target), 'rule 740.1.a');
    }

    /**
     * **714 — « *all instances are summed and applied once* »** : deux `Annie, Fiery` donnent 2, et
     * le premier trouvé ne gagne pas (la stance opposée à celle de la 370.2).
     */
    public function test_two_instances_are_summed(): void
    {
        $game = $this->board();
        $this->cardInBase($game, 0, self::ANNIE);
        $this->cardInBase($game, 0, self::ANNIE);
        $target = $this->cardAtBattlefield($game, 1, self::UNIT);

        self::assertSame(2, $this->bonusDamage()->forDeal($game, 0, null, $target), 'rule 714');
    }

    /**
     * **359.3.f.1 / 715.2 — « *affecting units **here*** » se lit sur la CIBLE**, et la carte du
     * LIEU est la source : `Void Gate` n'est ni à une Base ni dans une garnison, elle EST le
     * Battlefield.
     *
     * Les deux camps en bénéficient (`sourceController: null`), ce qu'aucun accord de
     * `LayersResolver::friendlyGrants()` ne sait faire.
     */
    public function test_a_battlefield_adds_only_to_deals_against_units_there(): void
    {
        $game = $this->board();
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::VOID_GATE, 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);

        $here = $this->cardAtBattlefield($game, 1, self::UNIT, 0);
        $elsewhere = $this->cardAtBattlefield($game, 1, self::UNIT, 1);
        $atBase = $this->cardInBase($game, 1, self::UNIT);

        foreach ([0, 1] as $seatIndex) {
            self::assertSame(1, $this->bonusDamage()->forDeal($game, $seatIndex, null, $here), 'rule 359.3.f.1');
            self::assertSame(0, $this->bonusDamage()->forDeal($game, $seatIndex, null, $elsewhere));
            self::assertSame(0, $this->bonusDamage()->forDeal($game, $seatIndex, null, $atBase));
        }
    }

    /**
     * **715.2 — « *individually and separately* »** : le même pas frappant deux cibles à deux
     * Locations n'ajoute le Bonus du lieu qu'à celle qui y est. C'est la raison pour laquelle la
     * question est posée par cible et jamais par pas ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor}
     * `#le-bonus-est-par-cible`).
     */
    public function test_the_bonus_is_read_per_target(): void
    {
        $game = $this->board();
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::VOID_GATE, 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $this->cardInBase($game, 0, self::ANNIE);

        $here = $this->cardAtBattlefield($game, 1, self::UNIT, 0);
        $elsewhere = $this->cardAtBattlefield($game, 1, self::UNIT, 1);

        self::assertSame(2, $this->bonusDamage()->forDeal($game, 0, null, $here), 'rules 714 + 715.2');
        self::assertSame(1, $this->bonusDamage()->forDeal($game, 0, null, $elsewhere), 'rule 715.2');
    }

    /**
     * **363 — une source qui n'est plus sur le Board n'ajoute plus**, sans qu'aucun chemin n'ait eu
     * à retirer quoi que ce soit ({@see BonusDamageModifier} `#rien-nest-stocke`).
     */
    public function test_a_source_in_the_trash_adds_nothing(): void
    {
        $game = $this->board();
        $annie = $this->cardInBase($game, 0, self::ANNIE);
        $target = $this->cardAtBattlefield($game, 1, self::UNIT);

        $game->player(0)->base->remove($annie->instanceId);
        $annie->moveTo(ZoneId::Trash);
        $game->player(0)->trash->add($annie);

        self::assertSame(0, $this->bonusDamage()->forDeal($game, 0, null, $target), 'rule 363');
    }

    /**
     * **La stance de `DeclaredCharacteristics`** : un plateau qui ne déclare aucun Bonus laisse le
     * Deal infliger ce que l'instruction imprime — le défaut de la 418.
     */
    public function test_a_board_that_declares_no_bonus_adds_nothing(): void
    {
        $game = $this->board();
        $target = $this->cardAtBattlefield($game, 1, self::UNIT);

        $bonus = new BonusDamage(new DeclaredCharacteristics([self::UNIT => 3]), new NoDelayedAbilities());

        self::assertSame(0, $bonus->forDeal($game, 0, null, $target));
    }

    /**
     * <a id="la-fenetre-se-consomme-au-play"></a>
     * **391.4 / 713 — la fenêtre du Tome se consomme au PLAY, et le sort la porte jusqu'à ses
     * Deals** (⚖️ n°1 de la task-142, tranché en T1 sur le texte : « *the **next spell you play**
     * this turn* » nomme la carte par l'acte de la jouer).
     *
     * Trois choses sont éprouvées ensemble parce qu'elles sont la même décision : l'entrée `first`
     * quitte le plateau, le Bonus est noté sur le Chain Item, et un SECOND sort n'en reçoit plus.
     */
    public function test_a_window_is_spent_at_play_and_carried_by_that_spell(): void
    {
        $game = $this->board();
        $spell = $this->cardInBase($game, 0, self::SPELL);
        $target = $this->cardAtBattlefield($game, 1, self::UNIT);

        $game->addDelayedAbility(
            0,
            new EffectAddress(self::TOME, AbilitySection::RulesText, 0),
            0,
            DelayedWindow::ThisTurn,
            DelayedQuantifier::First,
        );

        $bonus = new BonusDamage(
            new DeclaredCharacteristics([self::UNIT => 3], typesByCardId: [self::SPELL => ['spell']]),
            new TomeWindow(),
        );

        $item = new ChainItem($spell->instanceId, 0, ChainItemKind::Spell);
        $game->chain()->push($item);

        $bonus->grantDelayedTo($game, 0, $spell, $item);

        self::assertSame([], $game->delayedAbilities(), '« *the NEXT spell* » : l’entrée a servi');
        self::assertSame('1', $item->choice(BonusDamage::GRANTED_CHOICE), 'rule 713');
        self::assertSame(1, $bonus->forDeal($game, 0, $spell->instanceId, $target));

        // Un second sort n'a plus de fenêtre à porter, et ce qui le dit est l'ABSENCE de la clef :
        // `forDeal()` rend 0 sans que rien n'ait été écrit sur son item.
        $second = $this->cardInBase($game, 0, self::SPELL);
        $secondItem = new ChainItem($second->instanceId, 0, ChainItemKind::Spell);
        $game->chain()->push($secondItem);
        $bonus->grantDelayedTo($game, 0, $second, $secondItem);

        self::assertNull($secondItem->choice(BonusDamage::GRANTED_CHOICE));
        self::assertSame(0, $bonus->forDeal($game, 0, $second->instanceId, $target));
    }

    /** **714.1 — un Bonus Damage nul ou négatif n'existe pas**, et c'est l'invariant de l'objet. */
    public function test_a_non_positive_modifier_is_refused_at_construction(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('714.1');

        new BonusDamageModifier(0);
    }

    private function bonusDamage(): BonusDamage
    {
        return new BonusDamage(
            new DeclaredCharacteristics([self::UNIT => 3], bonusDamageByCardId: [
                self::ANNIE => [new BonusDamageModifier(1, friendlySource: true)],
                self::VOID_GATE => [new BonusDamageModifier(1, atSourceLocation: true)],
            ]),
            new NoDelayedAbilities(),
        );
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-bonus', 'Alice', 'Bo', rngSeed: 142, firstPlayerIndex: 0);
        $game->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);

        return $game;
    }

    private function cardInBase(Boardgame $game, int $seat, string $cardId): CardInstance
    {
        $card = new CardInstance(
            sprintf('p%d:%s:%d', $seat, $cardId, $game->player($seat)->base->count()),
            $cardId,
            $seat,
            $seat,
            ZoneId::Base,
        );
        $game->player($seat)->base->add($card);

        return $card;
    }

    private function cardAtBattlefield(Boardgame $game, int $seat, string $cardId, int $index = 0): CardInstance
    {
        $card = new CardInstance(
            sprintf('p%d:bf%d:%s', $seat, $index, $cardId),
            $cardId,
            $seat,
            $seat,
            ZoneId::Battlefield,
        );
        $game->battlefieldAt($index)->units->add($card);

        return $card;
    }
}

/**
 * Le lecteur d'une fenêtre DÉCLARÉE — celle du `Ravenborn Tome`, rejouée sans le compilateur.
 *
 * Le pendant de {@see \App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics} pour la
 * recette d'une capacité retardée : ce que ce fichier éprouve est la CONSOMMATION, pas la lecture
 * de l'artefact — celle-là est tenue par
 * {@see \App\Tests\Plugin\Riftbound\Service\GameSetup\BonusDamageShapeTest}.
 */
final readonly class TomeWindow implements DelayedAbilityReader
{
    public function read(DelayedAbility $entry): DelayedInstruction
    {
        return new DelayedInstruction(
            $entry->window,
            $entry->quantifier,
            new TargetRequirement(['spell']),
            bonusDamage: 1,
        );
    }
}
