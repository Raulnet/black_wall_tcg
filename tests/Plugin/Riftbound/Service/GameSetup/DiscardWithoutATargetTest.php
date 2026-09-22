<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **422.1 / 411.1 — une défausse SANS clause est celle du contrôleur** (task-127).
 *
 * ```
 * 422.1.   Discarding is the act of a player sending one or more cards from their hand to their
 *          Trash.
 * 422.1.a. The player who is performing the discard chooses which card(s) … to discard.
 * 422.5.   This action is formatted as "Discard X."
 * 411.1.   Some Game Actions are performed by a player … The player that performs the Game Action
 *          is responsible for it.
 * ```
 *
 * <a id="trois-formes-un-effet"></a>
 * ## Trois formes, et ce qui les sépare est ce que la carte NE dit PAS
 *
 * | Ce que la carte écrit | Ce que l'artefact porte | Ce que le pas devient |
 * |---|---|---|
 * | « *Discard 2* » | `amount: 2`, **aucun** `target`, aucun `source` | le contrôleur désigne deux cartes — la résolution s'ARRÊTE (422.1.a) |
 * | « *Each player discards their hand* » | `source: each_player`, `fromZone: hand`, **aucun** montant | les deux mains partent, **sans** question |
 * | « *…and they discard that card* » (424.3.a) | une **liaison** | la carte est désignée, rien à demander |
 *
 * Le refus `discard.target:none` comptait les deux premières sous un mot, en disant qu'une défausse
 * sans clause ne nomme ni qui choisit ni quoi — or la 422.1 nomme la zone (« *their hand* ») et la
 * 411.1 le responsable. Un `target` absent **EST** le contrôleur, comme un `source` absent est la
 * carte.
 */
final class DiscardWithoutATargetTest extends KernelTestCase
{
    /** `Jinx, Demolitionist` (ogn-030-298) — « *When you play me, discard 2* » (422.5). */
    private const COUNTED = 'ogn-030-298';

    /**
     * Le RANG de la capacité DÉCLENCHÉE dans le Rules Text (136,
     * {@see \App\Plugin\Riftbound\Game\Layers\AbilitySection} `#un-rang-ne-suffit-plus`) :
     * `Jinx` imprime deux mots-clefs avant sa phrase, donc un rang 0 par convention aurait compilé
     * un `keyword` en croyant lire le texte. Les deux SORTS passent par `compile()`, qui est le
     * chemin d'un `spell_effect` — la carte entière, jamais un rang.
     */
    private const TRIGGERED_ABILITY = 2;

    /** `Lunar Boon` (unl-125-219) — « *Discard 1, then draw 2* » : une SUITE et non un coût (135.2.b). */
    private const SEQUENCE = 'unl-125-219';

    /** `Invert Timelines` (ogn-201-298) — « *Each player discards their hand, then draws 4* » (107). */
    private const WHOLE_HAND = 'ogn-201-298';

    /** `Minah Swiftfoot` (ven-111-166) — « *Each player discards 1* », DEUX questions au même rang. */
    private const REFUSED = 'ven-111-166';

    /**
     * **422.5 — « *Discard 2* » compile en un pas qui porte le NOMBRE et rien d'autre.**
     *
     * Ni cible (355.9 — une défausse ne cible pas), ni liaison, ni siège : le contrôleur est le
     * défaut de la 411.1, donc l'absence est ce qui le dit.
     */
    public function test_a_counted_discard_carries_only_its_number(): void
    {
        $step = $this->onlyDiscardIn(self::COUNTED);

        self::assertSame(ExecutableEffect::Discard, $step->effect);
        self::assertSame(2, $step->amount, '422.5 : X est le paramètre de l’action');
        self::assertNull($step->requirement, '355.9 : une défausse ne cible pas');
        self::assertNull($step->boundToStep);
        self::assertNull($step->actorStep, '411.1 : le contrôleur est le défaut');
        self::assertFalse($step->byEachSeat);
        self::assertFalse($step->discardsWholeHand);
        self::assertTrue($step->choosesFromHand(), '422.1.a : le joueur choisit lesquelles');
    }

    /**
     * **135.2.b — « *Discard 1, then draw 2* » est une SUITE, pas un coût.**
     *
     * La grammaire l'écrit en `cost_gated` obligatoire, que le compilateur aplatit en deux rangs
     * (`src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md#un-cout-obligatoire-est-une-sequence`). Ce qui change avec cette task est
     * que le premier rang compile : sa clause absente ne le refuse plus.
     */
    public function test_a_nested_obligatory_discard_flattens_into_two_ranks(): void
    {
        $steps = $this->stepsOf(self::SEQUENCE);

        self::assertCount(2, $steps);
        self::assertSame(ExecutableEffect::Discard, $steps[0]->effect);
        self::assertSame(1, $steps[0]->amount);
        self::assertSame(ExecutableEffect::Draw, $steps[1]->effect);
        self::assertSame(2, $steps[1]->amount);
    }

    /**
     * **107 / 411.1 / 422.1 — « *Each player discards their hand, then draws 4* »**, et les DEUX
     * pas nomment le même responsable.
     *
     * La main entière est l'OBJET de l'action et non un montant : le pas ne porte donc aucun
     * nombre, et il ne suspend pas — la 422.1.a donne le choix *desquelles*, ce que « toutes » ne
     * laisse pas ({@see EffectStep} `#la-main-entiere`).
     */
    public function test_each_player_discards_a_whole_hand_then_draws(): void
    {
        $steps = $this->stepsOf(self::WHOLE_HAND);

        self::assertCount(2, $steps);

        self::assertSame(ExecutableEffect::Discard, $steps[0]->effect);
        self::assertTrue($steps[0]->discardsWholeHand, '422.1 : la main est l’objet de l’action');
        self::assertTrue($steps[0]->byEachSeat, '411.1 / 303.2.a : une fois par siège');
        self::assertNull($steps[0]->amount, '422.5 : aucun nombre à fabriquer');
        self::assertFalse($steps[0]->needsAmount());
        self::assertFalse($steps[0]->choosesFromHand(), 'une question à réponse unique ne se pose pas');

        self::assertSame(ExecutableEffect::Draw, $steps[1]->effect);
        self::assertSame(4, $steps[1]->amount);
        self::assertTrue($steps[1]->byEachSeat, '413.1 : chacun sur SON Main Deck');
    }

    /**
     * **422.1.a / 419.3 — « *Each player discards 1* » reste REFUSÉE, par son nom.**
     *
     * Deux sièges qui choisissent sont DEUX questions, et un arrêt de résolution porte un siège et
     * un rang ({@see \App\Plugin\Riftbound\Game\Play\SuspendedResolution}). La laisser passer ferait
     * défausser le seul contrôleur en prétendant avoir suivi la carte — silencieusement faux, ce
     * que `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` interdit.
     */
    public function test_a_per_seat_discard_that_still_chooses_is_refused_by_its_name(): void
    {
        $compilation = $this->compilationOf(self::REFUSED, 0);

        self::assertNull($compilation->effect, 'la carte reste refusée');
        self::assertSame(
            'choice:mode:0:unsupported_field:discard.source:each_player:chooses',
            $compilation->detail,
            '355.3 : le refus porte le RANG du mode qui l’écrit, jamais le seul nom du champ',
        );
    }

    /**
     * <a id="la-somme-close"></a>
     * **La somme CLOSE des cinq cartes que `discard.target:none` comptait sous un mot.**
     *
     * Les CINQ entrent, et c'est ce qui distingue cette moitié de l'autre : le refus ne disait
     * rien d'un chantier, il disait qu'une valeur par DÉFAUT n'était pas lue — la 422.1 nomme la
     * zone (« *their hand* ») et la 411.1 le responsable. Il ne reste donc aucun occupant, et le
     * voisin qui refuse encore refuse pour une AUTRE raison : `Minah Swiftfoot` fait choisir DEUX
     * sièges au même rang, ce qu'un arrêt de résolution ne porte pas.
     */
    public function test_the_five_discard_cards_are_closed(): void
    {
        $entered = [];

        foreach ([self::COUNTED, 'ogn-030a-298', 'ven-168-166', self::SEQUENCE, self::WHOLE_HAND] as $cardId) {
            $compilation = $cardId === self::WHOLE_HAND || $cardId === self::SEQUENCE
                ? $this->spellOf($cardId)
                : $this->compilationOf($cardId, self::TRIGGERED_ABILITY);

            $entered[$cardId] = $compilation->detail;
        }

        self::assertSame(
            [
                self::COUNTED => null,
                'ogn-030a-298' => null,
                'ven-168-166' => null,
                self::SEQUENCE => null,
                self::WHOLE_HAND => null,
            ],
            $entered,
            'les cinq, et rien d’autre : `discard.target:none` n’a plus d’occupant',
        );
    }

    private function onlyDiscardIn(string $cardId): EffectStep
    {
        foreach ($this->stepsOf($cardId) as $step) {
            if ($step->effect === ExecutableEffect::Discard) {
                return $step;
            }
        }

        self::fail(sprintf('%s should compile a discard', $cardId));
    }

    /** @return list<EffectStep> */
    private function stepsOf(string $cardId): array
    {
        $effect = ($cardId === self::COUNTED
            ? $this->compilationOf($cardId, self::TRIGGERED_ABILITY)
            : $this->spellOf($cardId))->effect
            ?? self::fail(sprintf('%s should compile', $cardId));

        return $effect->steps;
    }

    /** 353 — un SORT n'a pas de rang : ce qu'il exécute est le texte de la carte entière. */
    private function spellOf(string $cardId): EffectCompilation
    {
        self::bootKernel();

        /** @var RiftboundEffectCompiler $compiler */
        $compiler = self::getContainer()->get(RiftboundEffectCompiler::class);

        return $compiler->compile($cardId);
    }

    private function compilationOf(string $cardId, int $index): EffectCompilation
    {
        self::bootKernel();

        /** @var RiftboundEffectCompiler $compiler */
        $compiler = self::getContainer()->get(RiftboundEffectCompiler::class);

        return $compiler->compileAbility($cardId, $index);
    }
}
