<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\Condition\EventFactIs;
use App\Plugin\Riftbound\Game\Effect\Condition\StatComparison;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\EventQualifier;
use PHPUnit\Framework\TestCase;

/**
 * **Les QUATRE cartes de la task-98, à l'endroit où leur règle se décide** — la circonstance du
 * fait (`EventQualifier`) et le nombre qu'il porte ({@see EventFactIs}).
 *
 * Chaque cas est écrit dans les deux sens, parce que c'est la seule façon de distinguer un lecteur
 * d'un `true` constant : `Revna` part sur un sort à 4 et **pas** à 3, `Yeti Brawler` sur un excédent
 * de 3 et **pas** de 2, `Yone` sur un lieu ouvert et **pas** occupé, `Jae Medarda` sur un choix
 * fait par un sort et **pas** par une capacité.
 *
 * <a id="le-plateau-ne-repond-pas"></a>
 * **Le `Boardgame` passé au prédicat n'est jamais interrogé**, et c'est le point : ces deux
 * conditions ne posent aucune question au plateau ({@see EventFactIs} `#pourquoi-pas-le-plateau`).
 */
final class EventQualifierTest extends TestCase
{
    /** 356.7 / 445.1 — `Revna the Lorekeeper` : « *When you play a spell, if you spent [4] or more, ready me* ». */
    public function testRevnaReadsTheEnergyOfThatPlayAndNotOneLess(): void
    {
        $condition = new EventFactIs(EventFact::EnergySpent, StatComparison::GreaterThanOrEqual, 4);

        self::assertTrue($this->satisfies($condition, EventFact::EnergySpent, 4));
        self::assertFalse($this->satisfies($condition, EventFact::EnergySpent, 3));
        // 420.4.a — le cri d'un permanent part à la POSE, avant tout paiement : la clef est absente,
        // et une clef absente ne satisfait rien ({@see EventFactIs} `#absente-repond-non`).
        self::assertFalse($condition->isSatisfiedBy($this->board(), 0, null, EventFacts::none()));
    }

    /** 467.2.c.4 — `Yeti Brawler` : « *When I conquer, if you assigned 3 or more excess damage* ». */
    public function testYetiBrawlerReadsTheExcessAndNotOneLess(): void
    {
        $condition = new EventFactIs(EventFact::ExcessDamage, StatComparison::GreaterThanOrEqual, 3);

        self::assertTrue($this->satisfies($condition, EventFact::ExcessDamage, 3));
        self::assertFalse($this->satisfies($condition, EventFact::ExcessDamage, 2));
        // Un Conquer SANS Combat n'assigne rien : « personne n'a assigné » n'est pas « zéro
        // excédent », et les deux répondent `false` pour deux raisons différentes.
        self::assertFalse($condition->isSatisfiedBy($this->board(), 0, null, EventFacts::none()));
        self::assertFalse($this->satisfies($condition, EventFact::ExcessDamage, 0));
    }

    /** 170.11.c — `Yone, Blademaster` : « *When I conquer an open battlefield* ». */
    public function testYoneWantsAnOpenBattlefieldAndNotAnOccupiedOne(): void
    {
        $open = EventFacts::none()->with(EventFact::OpenBattlefield, true);
        $occupied = EventFacts::none()->with(EventFact::OpenBattlefield, false);

        self::assertTrue(EventQualifier::OpenBattlefield->isSatisfiedBy($open));
        self::assertFalse(EventQualifier::OpenBattlefield->isSatisfiedBy($occupied));
        self::assertFalse(EventQualifier::OpenBattlefield->isSatisfiedBy(EventFacts::none()));
    }

    /** 355.9.a.2 — `Jae Medarda` : « *When you choose me with a spell, draw 1* ». */
    public function testJaeMedardaWantsASpellAndNotAnAbility(): void
    {
        $bySpell = EventFacts::none()->with(EventFact::CauseKind, ChainItemKind::Spell->value);
        $byAbility = EventFacts::none()->with(EventFact::CauseKind, ChainItemKind::Ability->value);

        self::assertTrue(EventQualifier::WithSpell->isSatisfiedBy($bySpell));
        self::assertFalse(EventQualifier::WithSpell->isSatisfiedBy($byAbility));
        // 323.4 — un Kill par dégâts LÉTAUX n'a aucune cause : le sort a infligé des dégâts, il n'a
        // pas tué, donc « *with a spell* » ne part pas. C'est la lettre du ⚖️ n°4.
        self::assertFalse(EventQualifier::WithSpell->isSatisfiedBy(EventFacts::none()));
    }

    /** 466.2.c — `Tryndamere` et `Sivir, Ambitious` : « *When I conquer after an attack* ». */
    public function testAfterAnAttackIsMeasuredInBothDirections(): void
    {
        self::assertTrue(EventQualifier::AfterAttack->isSatisfiedBy(
            EventFacts::none()->with(EventFact::AfterAttack, true),
        ));
        // Le défenseur qui repousse un assaut et prend le lieu a MESURÉ `false`.
        self::assertFalse(EventQualifier::AfterAttack->isSatisfiedBy(
            EventFacts::none()->with(EventFact::AfterAttack, false),
        ));
    }

    /** 708 — `Sunken Temple` : « *When you conquer here with one or more [Mighty] units* ». */
    public function testSunkenTempleWantsAtLeastOneMightyParticipant(): void
    {
        self::assertTrue(EventQualifier::WithMightyUnits->isSatisfiedBy(
            EventFacts::none()->with(EventFact::MightyParticipants, 1),
        ));
        self::assertFalse(EventQualifier::WithMightyUnits->isSatisfiedBy(
            EventFacts::none()->with(EventFact::MightyParticipants, 0),
        ));
    }

    private function satisfies(EventFactIs $condition, EventFact $fact, int $value): bool
    {
        return $condition->isSatisfiedBy($this->board(), 0, null, EventFacts::none()->with($fact, $value));
    }

    /** Un plateau que rien n'interroge — voir `#le-plateau-ne-repond-pas`. */
    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-facts', 'Alice', 'Bo', rngSeed: 7);
    }
}
