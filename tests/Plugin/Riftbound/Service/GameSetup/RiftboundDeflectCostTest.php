<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword;
use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundDeflectCost;
use PHPUnit\Framework\TestCase;

/**
 * **809.1.c / 809.2 — le surcoût se lit sur le PLATEAU et non sur la carte imprimée** (task-91).
 *
 * ```
 * 809.1.b.3. If X is omitted, it is presumed to be 1.
 * 809.1.c.   "Spells and abilities an opponent controls that target [me] cost an amount of Power
 *            equal to [Deflect Value] more to play as an additional cost for each time they
 *            choose [me]."
 * 809.2.     If a Game Object has Deflect, or has been granted Deflect, and is granted Deflect by
 *            an additional source, the Deflect Value of all granted Deflect keywords is summed.
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities …
 *            words like "here," "my," or "its."
 * ```
 *
 * Le scénario est celui du cadrage, monté à la main et sans corpus : `Allay, Eager Admirer` écrit
 * « *While I'm at a battlefield, your **other** units here have [Deflect]* », donc une unité voisine
 * ne taxe rien tant que la source est à la Base, et taxe une rune dès qu'elles sont au **même**
 * Battlefield. C'est la seule des six sources continues du résolveur qui dépende d'un déplacement,
 * et c'est ce qui rend le test observable sans jouer un tour.
 *
 * `DeclaredCharacteristics` est la source ici, la stance de `LayersResolverTest` : ce qui est
 * éprouvé est la **somme** de la 809.2 et le camp de la 809.1.c, jamais la lecture d'un artefact —
 * celle-là est tenue par `RiftboundPlayableCardsTest`, qui a une base.
 */
final class RiftboundDeflectCostTest extends TestCase
{
    /** La source de la passive — « *your other units here have [Deflect]* » (unl-041-219). */
    private const ALLAY = 'a-deflect-granter';

    /** Une unité nue : tout son Deflect lui vient d'ailleurs. */
    private const PLAIN = 'a-plain-unit';

    /** Une unité qui IMPRIME `[Deflect 2]` — les huit cartes du corpus dans ce cas. */
    private const PRINTED_TWO = 'a-printed-deflect-two';

    /**
     * **809.1.c — une unité voisine d'`Allay` taxe une rune, et cesse de la taxer quand `Allay`
     * rentre à la Base.**
     *
     * Les deux moitiés d'une seule mesure : le chiffre monte parce qu'une passive s'applique
     * (363), et redescend parce que la source a changé de Location (359.3.f.1). Rien n'a été
     * retiré, rien n'a expiré — le résolveur relit, ce qui est le régime de `ContinuousGrant`
     * `#derive-jamais-stocke`.
     */
    public function test_a_granted_deflect_is_charged_and_stops_when_the_source_leaves_the_location(): void
    {
        $game = $this->board();
        $granter = $this->place($game, self::ALLAY, battlefield: 0);
        $neighbour = $this->place($game, self::PLAIN, battlefield: 0);

        // Le siège 1 vise l'unité du siège 0 : « *Spells and abilities an OPPONENT controls* ».
        self::assertSame(1, $this->cost()->valueOf($game, 1, $neighbour), 'rule 809.1.b.3');

        // La source quitte le Battlefield : la passive dit « *here* », donc elle cesse d'atteindre.
        $game->battlefieldAt(0)->units->remove($granter->instanceId);
        $game->player(0)->base->add($granter);

        self::assertSame(0, $this->cost()->valueOf($game, 1, $neighbour), 'rule 359.3.f.1');
    }

    /**
     * **809.2 — deux sources se SOMMENT**, et c'est ce qui distingue cette famille des quatre
     * redondantes (810.2, 815.2, 816.2, 822.2).
     *
     * L'unité imprime `[Deflect 2]` et reçoit celui d'`Allay` : le surcoût est **3**, pas 2 et pas
     * 1. Un booléen aurait rendu la même réponse dans les trois cas.
     */
    public function test_a_printed_and_a_granted_deflect_are_summed(): void
    {
        $game = $this->board();
        $this->place($game, self::ALLAY, battlefield: 0);
        $printed = $this->place($game, self::PRINTED_TWO, battlefield: 0);

        self::assertSame(3, $this->cost()->valueOf($game, 1, $printed), 'rule 809.2');
    }

    /**
     * **809.1.c — viser sa PROPRE unité est gratuit**, accord compris.
     *
     * Le camp se lit sur le contrôleur de l'item qui paie (`RiftboundDeflectCost` `#opponent`), et
     * l'accord n'y change rien : ce que la task-91 a déplacé est la **valeur**, jamais le camp.
     */
    public function test_a_friendly_target_costs_nothing_even_when_it_has_been_granted_deflect(): void
    {
        $game = $this->board();
        $this->place($game, self::ALLAY, battlefield: 0);
        $neighbour = $this->place($game, self::PLAIN, battlefield: 0);

        self::assertSame(0, $this->cost()->valueOf($game, 0, $neighbour), 'rule 809.1.c');
    }

    /**
     * **809.1.c — « *for each time they choose [me]* » : une SOMME sur les choix**, et l'accord y
     * entre comme l'imprimé.
     *
     * `surchargeOn()` compte les désignations et non les objets distincts
     * (`RiftboundDeflectCost` `#pour-chaque-fois`) : viser deux fois la même unité accordée en
     * doit deux.
     */
    public function test_the_surcharge_counts_each_choice(): void
    {
        $game = $this->board();
        $this->place($game, self::ALLAY, battlefield: 0);
        $neighbour = $this->place($game, self::PLAIN, battlefield: 0);

        self::assertSame(
            2,
            $this->cost()->surchargeOn($game, 1, [$neighbour->instanceId, $neighbour->instanceId]),
            'rule 809.1.c',
        );
    }

    private function cost(): RiftboundDeflectCost
    {
        return new RiftboundDeflectCost(new LayersResolver($this->printed()));
    }

    private function printed(): DeclaredCharacteristics
    {
        return new DeclaredCharacteristics(
            [self::ALLAY => 2, self::PLAIN => 3, self::PRINTED_TWO => 3],
            // 809.1.b.2 — la valeur imprimée, lue à la couche 0 par la même map que `[Assault X]`.
            [self::PRINTED_TWO => [AdditionalCostKeyword::Deflect->value => 2]],
            friendlyGrantsByCardId: [
                self::ALLAY => [new FriendlyGrant(
                    new ContinuousGrant(
                        EffectLayer::Ability,
                        ModifierOperation::GrantKeyword,
                        AdditionalCostKeyword::Deflect,
                        1,
                    ),
                    unitsOnly: true,
                    excludesSource: true,
                    atSourceLocation: true,
                )],
            ],
        );
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-deflect', 'Alice', 'Bo', rngSeed: 91, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('i-bf-0', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('i-bf-1', 'a-battlefield', 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $game;
    }

    private function place(Boardgame $game, string $cardId, int $battlefield): CardInstance
    {
        $card = new CardInstance('i-' . $cardId, $cardId, 0, 0, ZoneId::Battlefield);
        $game->battlefieldAt($battlefield)->units->add($card);

        return $card;
    }
}
