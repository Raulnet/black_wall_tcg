<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\ComparisonConditionShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\TriggerConditionShape;
use App\Plugin\Riftbound\Service\GameSetup\UnreadableExistence;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **383.2.a — le « *if* » d'une déclenchée, et les formes que la task-118 fait entrer.**
 *
 * Trois questions distinctes, et chacune a son fichier de référence ailleurs : ce que le détecteur
 * en fait vit dans `RiftboundTriggerDetectorTest`, ce que la couverture en compte vit dans le
 * dossier de la task. Ici, on tient la **grammaire** — quelle forme est lue, sous quel nom l'autre
 * est refusée — plus les deux prédicats que cette task écrit.
 */
final class RiftboundTriggerConditionTest extends KernelTestCase
{
    /**
     * **355.9 / 740.1.a — « *If you control fewer runes than an opponent* »** : DEUX populations
     * confrontées (`Forsaken Baccai` ven-005-166, `Oasis Raider` ven-006-166).
     *
     * Les trois plateaux sont les trois réponses possibles, et le test les pose dans l'ordre où le
     * compte monte : moins, autant, plus. Sans les deux derniers, un prédicat qui répondrait
     * toujours `true` passerait.
     */
    public function test_a_comparison_of_two_counts_reads_both_sides(): void
    {
        $predicate = ComparisonConditionShape::read(
            $this->fewerRunesThanAnOpponent(),
            new DeclaredCharacteristics(typesByCardId: ['a-rune' => ['rune']]),
            null,
        );

        self::assertSame('counts:less_than', $predicate->label());
        self::assertSame('355.9', $predicate->rule());

        $game = $this->duel();
        $this->channel($game, 1, 2);

        self::assertTrue($predicate->isSatisfiedBy($game, 0, null), '0 < 2');

        $this->channel($game, 0, 2);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), '2 n’est pas < 2');

        $this->channel($game, 0, 1);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), '3 n’est pas < 2');
    }

    /**
     * **740.1.a — les deux côtés sont lus relativement au MÊME siège**, donc le prédicat répond à
     * l'envers pour l'autre joueur sur le même plateau.
     *
     * C'est ce qui distingue `CountsCompare` d'une lecture par siège figé : le siège arrive à
     * l'évaluation, jamais à la compilation.
     */
    public function test_both_sides_turn_with_the_seat_that_asks(): void
    {
        $predicate = ComparisonConditionShape::read(
            $this->fewerRunesThanAnOpponent(),
            new DeclaredCharacteristics(typesByCardId: ['a-rune' => ['rune']]),
            null,
        );

        $game = $this->duel();
        $this->channel($game, 1, 2);

        self::assertTrue($predicate->isSatisfiedBy($game, 0, null));
        self::assertFalse($predicate->isSatisfiedBy($game, 1, null), 'rule 740.1.a');
    }

    /**
     * **Chaque forme que ce lecteur ne lit pas est refusée par SON nom**, et jamais sous le mot
     * `condition` ({@see TriggerConditionShape} `#ce-qui-reste-refuse`).
     *
     * @param array<string, mixed> $condition
     */
    #[DataProvider('unreadableTriggerConditions')]
    public function test_an_unreadable_trigger_condition_is_refused_by_its_form(
        array $condition,
        string $detail,
    ): void {
        $this->expectException(UnreadableExistence::class);
        $this->expectExceptionMessage($detail);

        TriggerConditionShape::read($condition, new DeclaredCharacteristics(), null);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function unreadableTriggerConditions(): iterable
    {
        // `Forgotten Library` (unl-211-219) — « *While you control this battlefield* » : la
        // grammaire n'écrit ni le contrôleur ni le lieu, seulement une existence de SOI. La lire
        // ferait partir la capacité quand la carte dit qu'elle dort.
        yield 'une existence de soi' => [
            ['kind' => 'existence', 'negated' => false, 'target' => ['determiner' => 'self']],
            'existence:determiner:self',
        ];

        // 740 — un « et » de plateau n'a aucun occupant sur cette famille.
        yield 'un « et » de conditions' => [
            ['kind' => 'logical', 'op' => 'and', 'conditions' => []],
            'logical:and',
        ];

        // La négation ne connaît qu'un membre : deux demanderaient de dire « ni l'un ni l'autre »
        // ou « pas les deux ».
        yield 'une négation à deux membres' => [
            ['kind' => 'logical', 'op' => 'not', 'conditions' => [[], []]],
            'logical:not:members',
        ];

        // Un nom que le dictionnaire de la source ne connaît pas.
        yield 'un nom inconnu' => [
            ['kind' => 'named', 'conditionId' => 'is_mighty', 'of' => ['reference' => ['role' => 'self']]],
            'named:is_mighty',
        ];

        // Un genre entier que ce moteur ne lit nulle part.
        yield 'un genre inconnu' => [['kind' => 'event_occurred'], 'event_occurred'];
    }

    /**
     * **`null` n'est pas un refus** — une capacité sans condition en porte `null`, et c'est la
     * réponse la plus fréquente du corpus.
     */
    public function test_an_absent_condition_reads_as_no_predicate(): void
    {
        self::assertNull(TriggerConditionShape::read(null, new DeclaredCharacteristics(), null));
    }

    /**
     * **ADR 0052 — « *unless* » est « *while NOT* »**, et la négation se lit dans l'aiguilleur
     * ({@see TriggerConditionShape} `#la-negation`).
     */
    public function test_a_negated_condition_is_read_through(): void
    {
        $predicate = TriggerConditionShape::read([
            'kind' => 'logical',
            'op' => 'not',
            'conditions' => [[
                'kind' => 'named',
                'conditionId' => 'is_at_battlefield',
                'of' => ['reference' => ['role' => 'self']],
            ]],
        ], new DeclaredCharacteristics(), null);

        self::assertNotNull($predicate);
        self::assertSame('!is_at_battlefield', $predicate->label());
    }

    /**
     * <a id="la-carte-dun-lieu"></a>
     * **359.3.f.1 — la carte d'un BATTLEFIELD résout « *here* » à son propre index**, côté CIBLAGE.
     *
     * ```
     * 141.1.a.1. An object on the board is either at a player's Base or at a Battlefield.
     * 359.3.f.1. … words like "here," "my," or "its."
     * ```
     *
     * Le défaut a été trouvé par la task-117 et mesuré sur `Dusk Rose Lab` (unl-209-219, « *you may
     * kill a unit you control **here** to draw 1* ») : sa déclenchée partait 45 fois et était
     * retirée 45 fois sous `chain:no_legal_target`, parce que `Boardgame::locationOf()` ne cherche
     * que les **occupants** d'un lieu — or une carte de Battlefield n'est dans la garnison de
     * personne, elle EST le lieu. C'est la lecture que
     * {@see \App\Plugin\Riftbound\Game\Layers\PermissionRestrictions} faisait déjà côté PASSIVES
     * pour `Vilemaw's Lair` (task-89), écrite ici côté ciblage
     * ({@see RiftboundTargetView} `#la-carte-dun-lieu-est-le-lieu`).
     */
    public function test_the_card_of_a_battlefield_resolves_here_to_its_own_index(): void
    {
        $game = $this->duel();
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 1, 1, ZoneId::Battlefield)),
        ]);
        $game->battlefieldAt(0)->units->add(
            new CardInstance('p0:near', self::A_UNIT, 0, 0, ZoneId::Battlefield),
        );
        $game->battlefieldAt(1)->units->add(
            new CardInstance('p0:far', self::A_UNIT, 0, 0, ZoneId::Battlefield),
        );

        $requirement = new TargetRequirement(['unit'], atSourceLocation: true);

        $here = $this->view()->legalFor($game, 0, $requirement, 'bf:0');

        self::assertSame(['p0:near'], array_map(
            static fn (array $candidate): string => (string) $candidate['instanceId'],
            $here,
        ), 'rule 359.3.f.1 : le « here » du lieu est le lieu lui-même');

        self::assertSame(['p0:far'], array_map(
            static fn (array $candidate): string => (string) $candidate['instanceId'],
            $this->view()->legalFor($game, 0, $requirement, 'bf:1'),
        ), 'l’autre lieu ne voit que sa propre garnison');
    }

    /**
     * **Une source hors du Board n'a toujours AUCUNE candidate** — le correctif ci-dessus ouvre la
     * carte d'un lieu et rien d'autre (`RiftboundTargetView` `#source-introuvable`).
     */
    public function test_a_source_outside_the_board_still_admits_nothing(): void
    {
        $game = $this->duel();
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $game->battlefieldAt(0)->units->add(
            new CardInstance('p0:near', self::A_UNIT, 0, 0, ZoneId::Battlefield),
        );

        self::assertSame([], $this->view()->legalFor(
            $game,
            0,
            new TargetRequirement(['unit'], atSourceLocation: true),
            'p0:in-hand',
        ), 'rule 359.3.f.2.a');
    }

    /** `Adaptatron` (ogn-056-298), une Unit du corpus — la vue lit le corpus, pas un déclaré. */
    private const A_UNIT = 'ogn-056-298';

    /**
     * La condition de `Forsaken Baccai` telle que la grammaire l'écrit — deux `count` dont les
     * populations ne diffèrent que par leur camp.
     *
     * @return array<string, mixed>
     */
    private function fewerRunesThanAnOpponent(): array
    {
        return [
            'kind' => 'comparison',
            'operator' => 'less_than',
            'left' => $this->runesOf('friendly'),
            'right' => $this->runesOf('enemy'),
        ];
    }

    /** @return array<string, mixed> */
    private function runesOf(string $controller): array
    {
        return [
            'kind' => 'count',
            'of' => [
                'bindingId' => null,
                'determiner' => 'each',
                'quantity' => null,
                'filter' => [
                    'cardTypeIds' => ['rune'],
                    'tags' => [],
                    'lacksTags' => [],
                    'controller' => $controller,
                    'namedConditions' => [],
                    'lacksNamedConditions' => [],
                    'hasKeywordIds' => [],
                    'excludes' => null,
                    'statComparisons' => [],
                    'hasNamedTag' => null,
                ],
                'zone' => null,
                'reference' => null,
            ],
        ];
    }

    /** 431.1 — une rune channelée vit à la Base, donc le balayage du Board la trouve. */
    private function channel(Boardgame $game, int $seatIndex, int $count): void
    {
        for ($i = 0; $i < $count; ++$i) {
            $game->player($seatIndex)->base->add(new CardInstance(
                'p'.$seatIndex.':rune:'.uniqid('', true),
                'a-rune',
                $seatIndex,
                $seatIndex,
                ZoneId::Base,
            ));
        }
    }

    private function duel(): Boardgame
    {
        return Boardgame::newDuel('m-118', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
    }

    private function view(): RiftboundTargetView
    {
        self::bootKernel();

        /** @var RiftboundTargetView $view */
        $view = self::getContainer()->get(RiftboundTargetView::class);

        return $view;
    }
}
