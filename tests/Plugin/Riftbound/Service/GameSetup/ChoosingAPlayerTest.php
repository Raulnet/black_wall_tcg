<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Play\TargetPlayerRole;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **355.9.a — un JOUEUR est une cible**, et le siège désigné ACCOMPLIT l'action (411.1) — task-97.
 *
 * ```
 * 355.9.a. A target is a valid choice if it meets all of the following requirements … It is a
 *          permanent or rune on the board, a spell or ability on the chain, A PLAYER or zone…
 * 411.1.   Some Game Actions are performed by a player … The player that performs the Game Action
 *          is responsible for it.
 * 740.2.a. An opponent is any player that is not you or your teammate.
 * ```
 *
 * <a id="deux-moities"></a>
 * ## Deux moitiés, et aucune ne suffit seule
 *
 * La première est la **désignation** : le CardAst dit quel joueur la carte laisse choisir (schéma
 * 2.160), la contrainte le porte, et l'énumération rend des SIÈGES au lieu d'objets du Board. La
 * seconde est ce qu'on en fait : le pas suivant lit ce rang et le siège désigné devient le
 * responsable de la Game Action. Sans la première, « *They [Burn 1]* » n'a personne à nommer ;
 * sans la seconde, le contrôleur brûlerait à sa place — c'est-à-dire quelqu'un que la carte ne
 * nomme pas.
 */
final class ChoosingAPlayerTest extends KernelTestCase
{
    /** `Blade Twirler` (ven-002-166) — « *choose a player. They [Burn 1]* » (440). */
    private const BURNER = 'ven-002-166';

    /** `Bewitching Spirit` (unl-121-219) — « *choose a player. They discard 1* » (422.1.a). */
    private const DISCARDER = 'unl-121-219';

    /** `Draven, Audacious` (sfd-148-221) — « *choose an opponent. They score 1 point* » (194.1.c). */
    private const SCORER = 'sfd-148-221';

    /**
     * Le rang de la capacité DÉCLENCHÉE qui porte la désignation, dans le Rules Text de chaque
     * carte : `Draven` porte d'abord son `[Deflect]` et son « *first time I win a combat* ».
     *
     * @var array<string, int>
     */
    private const ABILITY_INDEX = [
        self::BURNER => 0,
        self::DISCARDER => 0,
        self::SCORER => 2,
        self::REFUSED => 1,
    ];

    /** `Kharox` (ven-114-166) — un joueur désigné, puis un `play` depuis le Trash d'un AUTRE (entrée task-199). */
    private const REFUSED = 'ven-114-166';

    /**
     * **355.9.a** — la désignation compile, et elle porte le rôle que la carte écrit.
     *
     * « *a player* » et « *an opponent* » laissent le même filtre vide dans l'artefact : c'est le
     * champ `playerRole` du schéma 2.160 qui les sépare, et le confondre laisserait le contrôleur
     * se désigner lui-même là où dix impressions sur douze le lui interdisent.
     */
    public function test_the_designation_carries_the_role_the_card_writes(): void
    {
        self::assertSame(TargetPlayerRole::Any, $this->firstRequirementRole(self::BURNER));
        self::assertSame(TargetPlayerRole::Any, $this->firstRequirementRole(self::DISCARDER));
        self::assertSame(TargetPlayerRole::Opponent, $this->firstRequirementRole(self::SCORER));
    }

    /**
     * **411.1** — le pas suivant nomme le RANG de la désignation, pas un siège.
     *
     * Le siège est un choix de partie que la 355.15 fige dans l'item ; ce que la compilation peut
     * porter est l'adresse de la question, la stance exacte de `boundToStep`.
     */
    public function test_the_action_names_the_rank_of_the_designation(): void
    {
        foreach ([self::BURNER => ExecutableEffect::Burn, self::SCORER => ExecutableEffect::GainPoint] as $cardId => $effect) {
            $steps = $this->stepsOf((string) $cardId);
            $acting = null;

            foreach ($steps as $step) {
                if ($step->effect === $effect) {
                    $acting = $step;
                }
            }

            self::assertNotNull($acting, sprintf('%s exécute bien %s', $cardId, $effect->value));
            self::assertSame(0, $acting->actorStep, '411.1 : le rang du pas qui a désigné le joueur');
            self::assertTrue($acting->performedByAnotherSeat());
        }
    }

    /**
     * **411.1** — et c'est ce rang que l'exécution résout en siège.
     *
     * Les deux replis rendent le contrôleur, et c'est la stance de `chosenFor()` : une désignation
     * ignorée (359.3.e.14.a) ne fait pas lever, elle laisse l'action à celui qui résout.
     */
    public function test_the_rank_resolves_to_the_seat_that_was_chosen(): void
    {
        $steps = $this->stepsOf(self::BURNER);
        $burn = $steps[1];

        self::assertSame(1, $burn->actingSeat(0, [0 => 'player:1']), '411.1 : le siège désigné');
        self::assertSame(0, $burn->actingSeat(0, []), '359.3.e.14.a : une désignation ignorée rend le contrôleur');
        self::assertSame(0, $burn->actingSeat(0, [0 => 'p1:main-3:0']), 'un objet n’est pas un siège');
    }

    /**
     * **740.2.a** — « *an opponent* » n'offre que l'autre siège, « *a player* » les deux.
     *
     * En Duel la première n'a donc **qu'une** réponse, ce que la 355.10.d.2 fait poser sans
     * demander ; c'est la seconde seule qui ouvre une attente.
     */
    public function test_an_opponent_is_the_other_seat_and_a_player_is_both(): void
    {
        $board = Boardgame::newDuel('m-355-9-a', 'Alice', 'Bo', rngSeed: 97, firstPlayerIndex: 0);
        $view = $this->targetView();

        $opponent = $view->legalFor($board, 0, $this->firstRequirement(self::SCORER));
        $any = $view->legalFor($board, 0, $this->firstRequirement(self::BURNER));

        self::assertSame([1], array_column($opponent, 'seatIndex'), '740.2.a : pas le contrôleur');
        self::assertSame([1, 0], array_column($any, 'seatIndex'), 'l’adversaire d’abord, un aveu assumé');
        // 355.9.a — trois `null` ENSEMBLE : un joueur n'a ni carte, ni nom, ni Location.
        self::assertSame([null, null, null], [$any[0]['cardId'], $any[0]['name'], $any[0]['location']]);
        self::assertSame('player:1', $any[0]['instanceId']);
    }

    /**
     * **411.1 lue à l'envers** : un effet que ce moteur ne sait pas faire accomplir par un autre
     * siège est refusé **par son nom**, jamais laissé au contrôleur.
     *
     * `Kharox` bute plus haut que ce refus-là — son « *you may* » enveloppe une séquence —, donc ce
     * qui est vérifié ici est que la carte reste refusée **et** que sa désignation de joueur a
     * cessé d'être le motif : la couverture la compte désormais sous le chantier qui la rouvrirait.
     */
    public function test_a_card_whose_next_obstacle_moved_stays_refused_under_the_new_name(): void
    {
        $compilation = $this->compilationOf(self::REFUSED);

        // task-199 — `Kharox` ENTRE : son « *you may do this:* » est un Reflexive Trigger (387.1) dont la branche
        // joue depuis le Trash d'en face (`PlayCard` `#le-trash-dun-autre`). Le `choose` de joueur du rang 0
        // reste ce que ce test mesurait : il n'est plus aucun motif.
        self::assertNotNull($compilation->effect, 'la carte entre (task-199)');
        self::assertNull($compilation->refusal);
    }

    private function firstRequirementRole(string $cardId): ?TargetPlayerRole
    {
        return $this->firstRequirement($cardId)->playerRole;
    }

    private function firstRequirement(string $cardId): \App\Plugin\Riftbound\Game\Play\TargetRequirement
    {
        $steps = $this->stepsOf($cardId);

        return $steps[0]->requirement
            ?? self::fail(sprintf('%s should designate a player at rank 0', $cardId));
    }

    /** @return list<\App\Plugin\Riftbound\Game\Effect\EffectStep> */
    private function stepsOf(string $cardId): array
    {
        $effect = $this->compilationOf($cardId)->effect
            ?? self::fail(sprintf('%s should compile', $cardId));

        return $effect->steps;
    }

    private function compilationOf(string $cardId): \App\Plugin\Riftbound\Service\GameSetup\EffectCompilation
    {
        return $this->compiler()->compileAbility($cardId, self::ABILITY_INDEX[$cardId]);
    }

    private function compiler(): RiftboundEffectCompiler
    {
        self::bootKernel();

        /** @var RiftboundEffectCompiler $compiler */
        $compiler = self::getContainer()->get(RiftboundEffectCompiler::class);

        return $compiler;
    }

    private function targetView(): RiftboundTargetView
    {
        self::bootKernel();

        /** @var RiftboundTargetView $view */
        $view = self::getContainer()->get(RiftboundTargetView::class);

        return $view;
    }
}
