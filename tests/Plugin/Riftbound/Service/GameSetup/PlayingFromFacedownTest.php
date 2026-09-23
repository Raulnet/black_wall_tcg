<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCard;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCards;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\UnplayableHandCard;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **811.1.b — JOUER une carte depuis sa FACE CACHÉE**, la seconde moitié de la 811 que la task-134
 * avait nommée hors périmètre.
 *
 * ```
 * 811.1.b.     … Beginning on the next turn, this gains [Reaction] and you may play this, ignoring
 *              its base cost.
 * 811.1.d.1.   A hidden permanent must be played to that battlefield.
 * 811.1.d.1.a. This includes hidden gear, and overrides the normal restriction that gear have in
 *              only being allowed to be played to base.
 * 811.6.       A card that is Hidden gains Reaction while facedown or played from facedown, and may
 *              be played any time a card with Reaction may be played as a result.
 * 421.4.       If a facedown card would change zones or if the game ends, its owner reveals it.
 * ```
 *
 * <a id="pourquoi-un-fichier"></a>
 * ## Pourquoi un fichier à part de `RiftboundPlayableCardsTest`
 *
 * Celui-là mesure deux LISTES de corpus et rougit dès qu'une carte entre ; celui-ci monte un
 * plateau où une carte est déjà face cachée, ce qu'aucun balayage de corpus ne produit — la 421.1
 * demande un geste qu'aucune politique CPU ne fait (ADR 0065). Les deux questions sont disjointes,
 * et les mélanger ferait rougir la mesure du corpus à chaque test de geste.
 *
 * <a id="les-cartes"></a>
 * **Les trois cartes sont du corpus réel**, et chacune répond à une moitié de la règle :
 * `Pakaa Cub` (ogn-135-298) n'imprime QUE `[Hidden]` — donc ce qui se mesure sur elle est le
 * geste et rien d'autre —, `Edge of Night` (sfd-139-221) est un **gear** (811.1.d.1.a), et
 * `Blastcone Fae` (ogn-097-298) porte une déclenchée de pose qui CIBLE.
 */
final class PlayingFromFacedownTest extends KernelTestCase
{
    /** 811 — une unité qui n'imprime QUE `[Hidden]`, 3 Energy, domaine Body. */
    private const HIDDEN_UNIT = 'ogn-135-298';

    /** 811.1.d.1.a — un GEAR `[Hidden]`, 3 Energy, domaine Chaos. */
    private const HIDDEN_GEAR = 'sfd-139-221';

    /** Une rune de base, qui donne 1 Energy à n'importe qui (164.2.a). */
    private const MIND_RUNE = 'ogn-089-298';

    /**
     * **811.1.b — « *Beginning on the NEXT turn* »** : cachée au tour courant, la carte n'est pas
     * offerte, et ce n'est **pas** un verdict — c'est l'absence de question, la stance du Trash.
     */
    public function test_a_card_hidden_this_turn_is_not_offered(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT, hiddenAtTurn: $this->turnOf());

        self::assertSame([], $this->playsFromFacedown($board), 'rule 811.1.b');
        self::assertSame(
            [],
            array_map(
                static fn (UnplayableHandCard $verdict): string => $verdict->instanceId,
                $this->playables()->verdicts($board, 0, $this->base($board))['unplayable'],
            ),
            'aucun verdict : il n’en existe que pour la main, le Chosen Champion et une activation',
        );
    }

    /** **811.1.b** — cachée à un tour ANTÉRIEUR, elle est offerte. */
    public function test_a_card_hidden_on_an_earlier_turn_is_offered(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT);
        $plays = $this->playsFromFacedown($board);

        self::assertCount(1, $plays, 'rule 811.1.b');
        self::assertSame(self::HIDDEN_UNIT, $plays[0]->cardId);
        self::assertTrue($plays[0]->fromFacedown, '419.1.a — la cinquième origine');
    }

    /**
     * **811.1.b — « *ignoring its base cost* »** (356.1.b) : le coût de base tombe à ZÉRO, et il se
     * DÉRIVE de l'origine au site unique du Total Cost plutôt que de voyager en argument.
     */
    public function test_the_base_cost_is_set_to_zero(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT);
        $play = $this->playsFromFacedown($board)[0];

        self::assertSame(0, $play->cost->energy, '356.1.b — pas « moins beaucoup », ZÉRO');
        self::assertSame(0, $play->cost->power);

        // La MÊME carte depuis la main se paie son prix imprimé : c'est l'ORIGINE qui décide, et
        // rien d'autre n'a changé entre les deux lectures.
        $fromHand = $this->boardHolding([self::HIDDEN_UNIT]);
        self::assertSame(3, $this->playables()->of($fromHand, 0, $this->base($fromHand))[0]->cost->energy);
    }

    /**
     * **811.6 — « *gains Reaction … played from facedown* »**, dérivé de l'état et jamais stocké.
     *
     * Les deux drapeaux, parce que la 813.1 les emboîte : `[Reaction]` autorise un Closed State
     * (813.1.c.1), `[Action]` un Showdown (308.1.a).
     */
    public function test_the_card_gains_reaction_while_facedown(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT);
        $play = $this->playsFromFacedown($board)[0];

        self::assertTrue($play->isReaction, 'rule 811.6');
        self::assertTrue($play->isAction, 'rule 813.1 — une Reaction est une Action en Showdown');

        // La même carte en MAIN ne l'a pas : la 811.3 la laisse se jouer normalement, et la 811.6
        // ne donne la permission que face cachée.
        $fromHand = $this->boardHolding([self::HIDDEN_UNIT]);
        self::assertFalse($this->playables()->of($fromHand, 0, $this->base($fromHand))[0]->isReaction);
    }

    /** **811.6 / 338.1.a** — la fenêtre de Réaction la porte donc, sans une ligne de plus. */
    public function test_the_card_is_offered_in_a_reaction_window(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT);
        $offer = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($offer instanceof RiftboundSeatOffer);

        $reactions = array_map(
            static fn (RiftboundPlayableCard $play): string => $play->cardId,
            $offer->reactions($offer->of($board, 0)),
        );

        self::assertContains(self::HIDDEN_UNIT, $reactions, 'rules 811.6 / 338.1.a');
    }

    /**
     * **811.1.d.1** — « *A hidden permanent must be played to **that** battlefield* » : une seule
     * case, celle où la carte était cachée, et jamais la Base que la 355.2.a donne sans condition.
     */
    public function test_a_hidden_unit_has_exactly_one_location(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT, battlefieldIndex: 1);
        $play = $this->playsFromFacedown($board)[0];

        self::assertSame(
            ['battlefield:1'],
            array_map(static fn (PlayLocation $l): string => $l->id(), $play->locations()),
            'rule 811.1.d.1',
        );
    }

    /**
     * **811.1.d.1.a** — « *This includes hidden gear, and **overrides** the normal restriction that
     * gear have in only being allowed to be played to base* » (149.2, 359.2.d).
     */
    public function test_a_hidden_gear_goes_to_the_battlefield_and_not_to_base(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_GEAR);
        $play = $this->playsFromFacedown($board)[0];

        self::assertTrue($play->isNonUnitGear(), '149.3 — c’est bien un Non-Unit Gear');
        self::assertSame(
            ['battlefield:0'],
            array_map(static fn (PlayLocation $l): string => $l->id(), $play->locations()),
            'rule 811.1.d.1.a — la Base est écartée par la règle elle-même',
        );
    }

    /**
     * **419.1.a / schéma 1.51** — l'item porte `facedown_zone`, et la carte est sur la Chain, donc
     * décrite aux DEUX sièges (328, 421.4).
     */
    public function test_the_chain_item_carries_the_facedown_origin(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT);
        $item = $this->play($board);

        self::assertSame(ZoneId::FacedownZone, $item->origin, 'schéma 1.51');
        self::assertSame(ChainItemKind::Permanent, $item->kind);
        self::assertNotNull($board->chain()->zone->find((string) $item->instanceId), 'rule 328');
        self::assertSame(0, $board->battlefieldAt(0)->facedownZone->count(), 'la zone est vidée');
    }

    /** **811.1.d.1** — jouer la carte ailleurs qu'à SON Battlefield est refusé. */
    public function test_playing_it_to_another_location_is_refused(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT);

        $this->expectExceptionMessageMatches('/811\.1\.d\.1/');

        $this->play($board, PlayLocation::base());
    }

    /**
     * **358.5 / 444.2.a** — une reprise rend la carte à SA Facedown Zone, et la zone est retrouvée
     * par la Location que l'item porte (355.15) plutôt que par une zone vide du plateau.
     */
    public function test_withdrawing_returns_the_card_face_down(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT, battlefieldIndex: 1);
        $item = $this->play($board);

        $withdrawn = static::getContainer()->get(\App\Plugin\Riftbound\Game\Play\PlayCard::class);
        \assert($withdrawn instanceof \App\Plugin\Riftbound\Game\Play\PlayCard);
        $withdrawn->withdraw($board, 0, (string) $item->instanceId);

        self::assertSame(1, $board->battlefieldAt(1)->facedownZone->count(), 'rule 419.1.a');
        self::assertSame(0, $board->battlefieldAt(0)->facedownZone->count(), 'pas l’autre zone');
        self::assertSame(0, $board->chain()->zone->count());
    }

    /**
     * **421.4 — « *If a facedown card **would change zones**, its owner reveals it* »**, crié AVANT
     * le déplacement et sous la forme du Reveal de la 424 (source `null`, la carte en participant).
     */
    public function test_playing_a_facedown_card_reveals_it(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT);
        $item = $this->play($board);

        $revealed = array_values(array_filter(
            $board->pendingEvents(),
            static fn (object $event): bool => $event->event->value === 'reveal',
        ));

        self::assertCount(1, $revealed, 'rule 421.4');
        self::assertSame([$item->instanceId], $revealed[0]->participantInstanceIds);
        self::assertNull($revealed[0]->sourceInstanceId, 'la forme du Reveal de la 424');
    }

    /**
     * **811.1.d.2 — « *those targets must be chosen from among options at that battlefield* »**, et
     * la 811.1.d.2.a « *each target … separately* » est vraie par construction : chaque rang appelle
     * l'énumérateur pour son propre compte.
     *
     * La borne est lue sur l'ITEM — son origine plus sa Location —, donc elle survit à un item resté
     * Pending le temps d'une question. Ce test la pose sur un plateau où DEUX unités existent, une à
     * chaque Battlefield : sans la borne, les deux seraient candidates.
     */
    public function test_a_targets_candidates_are_bounded_to_that_battlefield(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT, battlefieldIndex: 0);
        $item = $this->play($board);

        $view = static::getContainer()->get(\App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView::class);
        \assert($view instanceof \App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView);

        $requirement = new \App\Plugin\Riftbound\Game\Play\TargetRequirement(['unit']);

        $bounded = $view->legalFor(
            $board,
            0,
            $requirement,
            null,
            null,
            0,
            [],
            [],
            \App\Plugin\Riftbound\Service\GameSetup\RiftboundCardLocator::at(ZoneId::Battlefield, 0),
        );

        self::assertSame(
            ['p0:garrison:0'],
            array_map(static fn (array $c): string => (string) $c['instanceId'], $bounded),
            'rule 811.1.d.2',
        );

        // Sans la borne, les deux garnisons sont candidates : c'est l'ÉCART qui est la mesure.
        self::assertCount(2, $view->legalFor($board, 0, $requirement), '355.9 sans la 811.1.d.2');

        self::assertSame(ZoneId::FacedownZone, $item->origin);
    }

    /**
     * **811.1.d.2, clause « *unless … makes this impossible* »** — une contrainte qui désigne un
     * item de la Chain (355.9.a.2), une carte d'une zone hors Board (355.9.a) ou un JOUEUR n'a
     * aucune Location, donc la borne ne s'y applique pas.
     */
    public function test_a_contraint_without_a_location_is_never_bounded(): void
    {
        $onChain = new \App\Plugin\Riftbound\Game\Play\TargetRequirement(['spell'], onChain: true);
        $inAZone = new \App\Plugin\Riftbound\Game\Play\TargetRequirement(
            ['unit'],
            zone: \App\Plugin\Riftbound\Game\Play\TargetZone::Trash,
        );
        $aPlayer = new \App\Plugin\Riftbound\Game\Play\TargetRequirement(
            [],
            playerRole: \App\Plugin\Riftbound\Game\Play\TargetPlayerRole::Any,
        );

        self::assertFalse($onChain->admitsALocationBound(), 'rule 355.9.a.2');
        self::assertFalse($inAZone->admitsALocationBound(), 'rule 355.9.a');
        self::assertFalse($aPlayer->admitsALocationBound(), 'rule 355.9.a — un joueur n’est nulle part');
        self::assertTrue((new \App\Plugin\Riftbound\Game\Play\TargetRequirement(['unit']))->admitsALocationBound());
    }

    /** **107.3.c** — la zone d'un lieu qu'on ne contrôle plus n'offre rien. */
    public function test_a_battlefield_this_seat_no_longer_controls_offers_nothing(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT);
        $board->battlefieldAt(0)->setController(1);

        self::assertSame([], $this->playsFromFacedown($board), 'rule 107.3.c');
    }

    /** « *Your opponents' [Hidden] cards can't be revealed here.* » (task-144) */
    private const NOXUS_SABOTEUR = 'ogn-018-298';

    /**
     * <a id="revealed-here"></a>
     * **054.1 / 811.1.b — `Noxus Saboteur` d'en face retire le jeu depuis la face cachée À SON
     * LIEU** (task-144, ⚖️ n°3 option A : jouer depuis la face cachée, et rien d'autre).
     */
    public function test_an_enemy_saboteur_here_removes_the_play_from_facedown(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT);
        $board->battlefieldAt(0)->units->add(
            new CardInstance('p1:saboteur', self::NOXUS_SABOTEUR, 1, 1, ZoneId::Battlefield),
        );

        self::assertSame([], $this->playsFromFacedown($board), 'rule 054.1 : « *Can\'t beats Can* »');
    }

    /** **359.3.f.1 — « *here* »** : le Saboteur d'un AUTRE lieu ne retire rien. */
    public function test_a_saboteur_elsewhere_removes_nothing(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT);
        $board->battlefieldAt(1)->units->add(
            new CardInstance('p1:saboteur', self::NOXUS_SABOTEUR, 1, 1, ZoneId::Battlefield),
        );

        self::assertCount(1, $this->playsFromFacedown($board), 'rule 359.3.f.1');
    }

    /** **740.1.a — « *your opponents'* »** : un Saboteur AMI ne retire rien à son contrôleur. */
    public function test_a_friendly_saboteur_removes_nothing(): void
    {
        $board = $this->boardWithAHiddenCard(self::HIDDEN_UNIT);
        $board->battlefieldAt(0)->units->add(
            new CardInstance('p0:saboteur', self::NOXUS_SABOTEUR, 0, 0, ZoneId::Battlefield),
        );

        self::assertCount(1, $this->playsFromFacedown($board), 'rule 740.1.a');
    }

    /**
     * Le plateau : deux Battlefields contrôlés par le siège 0, une carte face cachée au
     * Battlefield nommé, et de quoi payer un surcoût s'il y en avait un.
     */
    private function boardWithAHiddenCard(
        string $cardId,
        int $battlefieldIndex = 0,
        ?int $hiddenAtTurn = null,
    ): Boardgame {
        $board = $this->boardHolding([]);

        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield), controllerIndex: 0),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 0, 0, ZoneId::Battlefield), controllerIndex: 0),
        ]);

        // 190.4.c / 323.6 — **une garnison par lieu, et ce n'est pas du décor** : le Cleanup retire
        // le contrôle d'un Battlefield qu'aucune Unit n'occupe, et il tourne à chaque pose et à
        // chaque reprise (319). Sans elles, la 107.3.d retirerait la carte cachée au premier
        // passage et la RÉVÉLERAIT (421.4) — ce qui est exactement ce que le Cleanup doit faire,
        // mais pas ce que ces tests mesurent.
        foreach ([0, 1] as $index) {
            $board->battlefieldAt($index)->units->add(
                new CardInstance(sprintf('p0:garrison:%d', $index), self::HIDDEN_UNIT, 0, 0, ZoneId::Battlefield),
            );
        }

        $hidden = new CardInstance('p0:hidden', $cardId, 0, 0, ZoneId::FacedownZone);
        $hidden->markHiddenAt($hiddenAtTurn ?? ($this->turnOf() - 1));
        $board->battlefieldAt($battlefieldIndex)->facedownZone->add($hidden);

        return $board;
    }

    /** Le tour courant d'un plateau fraîchement monté — lu et jamais supposé. */
    private function turnOf(): int
    {
        return $this->boardHolding([])->turnNumber();
    }

    /** @param list<string> $cardIds */
    private function boardHolding(array $cardIds): Boardgame
    {
        $board = Boardgame::newDuel('m-facedown', 'Alice', 'Bo', rngSeed: 5);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        foreach ($cardIds as $position => $cardId) {
            $board->player(0)->hand->add(
                new CardInstance(sprintf('p0:hand:%d', $position), (string) $cardId, 0, 0, ZoneId::Hand),
            );
        }

        for ($i = 0; $i < 12; ++$i) {
            $board->player(0)->base->add(
                new CardInstance(sprintf('p0:rune:%d', $i), self::MIND_RUNE, 0, 0, ZoneId::Base),
            );
        }

        return $board;
    }

    /**
     * Les cartes offertes qui viennent d'une Facedown Zone — l'offre entière filtrée, jamais une
     * seconde énumération.
     *
     * @return list<RiftboundPlayableCard>
     */
    private function playsFromFacedown(Boardgame $board): array
    {
        return array_values(array_filter(
            $this->playables()->of($board, 0, $this->base($board)),
            static fn (RiftboundPlayableCard $play): bool => $play->fromFacedown,
        ));
    }

    /** Pose la carte cachée sur la Chain, à la Location que la 811.1.d.1 force (ou à celle qu'on donne). */
    private function play(Boardgame $board, ?PlayLocation $location = null): \App\Plugin\Riftbound\Game\Chain\ChainItem
    {
        $play = $this->playsFromFacedown($board)[0];
        $service = static::getContainer()->get(\App\Plugin\Riftbound\Game\Play\PlayCard::class);
        \assert($service instanceof \App\Plugin\Riftbound\Game\Play\PlayCard);

        return $service->begin(
            $board,
            0,
            $play->instanceId,
            $play->kind,
            $location ?? $play->locations()[0],
            $play->isReaction,
            $play->carriesAmbush,
            $play->isNonUnitGear(),
            fromFacedown: true,
        );
    }

    private function playables(): RiftboundPlayableCards
    {
        $service = static::getContainer()->get(RiftboundPlayableCards::class);
        \assert($service instanceof RiftboundPlayableCards);

        return $service;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        $view = static::getContainer()->get(RiftboundBaseView::class);
        \assert($view instanceof RiftboundBaseView);

        return $view->of($board, 0);
    }
}
