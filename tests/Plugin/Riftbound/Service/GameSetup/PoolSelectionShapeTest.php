<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\PlacementDestination;
use App\Plugin\Riftbound\Game\Effect\PoolRest;
use App\Plugin\Riftbound\Game\Play\LimitedPlayDestination;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **424 / 436 / 355.3 — les CINQ cartes qui choisissent dans un lot regardé** (task-136).
 *
 * La somme est CLOSE et elle est mesurée sur les artefacts : quatre grammaires, cinq cartes, et
 * **un seul pas** chacune ({@see \App\Plugin\Riftbound\Game\Effect\PoolSelection} `#un-seul-rang`).
 * Elle rougira le jour où un Set ou un correctif de grammaire la déplace, et c'est son rôle.
 *
 * | Carte | Le regard | La prise | Le reste |
 * |---|---|---|---|
 * | `Rek'Sai, Swarm Queen` ×2 | un `reveal` sous un « you may » | un `play` vers « *here* » (359.3.f.1) | `recycle` |
 * | `Void Burrower` | un `reveal` sous un coût (`exhaust`) | un `play` | `recycle` |
 * | `Void Rush` | un `reveal` nu | un `play` remisé de `[2]` (356.4.a) | **`draw`** |
 * | `Stacked Deck` | un `predict` — un regard PRIVÉ (108.2.a) | un `place_in_zone` vers la MAIN (124) | `recycle` |
 */
final class PoolSelectionShapeTest extends KernelTestCase
{
    /**
     * **Rek'Sai (sfd-170-221, -a) — « *you may reveal … you may play one … play it here* ».**
     *
     * Trois faits en un pas : le lot est PUBLIC (424.1), la prise est OPTIONNELLE (le `keep` est
     * offert), et la case est celle de la SOURCE — la seule du corpus sur un `play` en résolution.
     */
    public function test_reksai_folds_the_whole_text_into_one_optional_step(): void
    {
        foreach (['sfd-170-221', 'sfd-170a-221'] as $cardId) {
            $step = $this->onlyStep($cardId, 0);
            $pool = $step->fromPool;
            $play = $step->play;

            self::assertNotNull($pool, $cardId);
            self::assertNotNull($play, $cardId);
            self::assertSame(ExecutableEffect::Play, $step->effect, $cardId);
            self::assertTrue($step->isOptional(), $cardId . ' : rule 383.3.a.3 — « *you may reveal* »');
            self::assertSame(2, $pool->size, $cardId);
            self::assertTrue($pool->public, $cardId . ' : rule 424.1 — un lot RÉVÉLÉ');
            self::assertTrue($pool->optional, $cardId . ' : « *You may play one* »');
            self::assertSame(PoolRest::Recycle, $pool->rest, $cardId);
            self::assertSame(
                LimitedPlayDestination::SourceLocation,
                $play->destination,
                $cardId . ' : rule 359.3.f.1 — « *play it here* »',
            );
            self::assertTrue($play->fromPool, $cardId . ' : rule 419.1.a — la SIXIÈME origine');
        }
    }

    /**
     * **Void Burrower (sfd-187-221) — « *you may EXHAUST ME to reveal …* ».**
     *
     * La porte de tête porte un COÛT, donc le pas est un {@see CostGatedInstruction} dont l'unique
     * `then` désigne dans le lot : décliner ne montre rien et ne recycle rien.
     */
    public function test_void_burrower_puts_the_pool_behind_a_cost_gate(): void
    {
        $step = $this->onlyStep('sfd-187-221', 0);

        self::assertInstanceOf(CostGatedInstruction::class, $step->effect, 'rule 383.3.a.3');
        self::assertNull($step->fromPool, 'le lot vit dans le `then` de la porte');

        $inner = $step->poolSelectionStep();

        self::assertNotNull($inner, 'rule 436.1 : la porte porte le pas qui désigne');

        $pool = $inner->fromPool;
        $play = $inner->play;

        self::assertNotNull($pool);
        self::assertNotNull($play);
        self::assertSame(ExecutableEffect::Play, $inner->effect);
        self::assertSame(2, $pool->size);
        self::assertTrue($pool->public, 'rule 424.1');
        self::assertSame(PoolRest::Recycle, $pool->rest);
        self::assertNull($play->cost->waiver, 'rule 356 : Void Burrower n’ignore RIEN');
        self::assertSame(0, $play->cost->reduction, 'elle paie le prix imprimé');
    }

    /**
     * **Void Rush (sfd-188-221) — « *reducing its cost by [2] … Draw any you did not play* ».**
     *
     * Les deux termes de la 419.3.b que le ⚖️ n°2 fait entrer par des champs qui existaient : une
     * remise de la 356.4.a, et un « reste » qui se PIOCHE au lieu de se recycler.
     */
    public function test_void_rush_reduces_the_cost_and_draws_the_rest(): void
    {
        $step = $this->onlyStep('sfd-188-221');

        $pool = $step->fromPool;
        $play = $step->play;

        self::assertNotNull($pool);
        self::assertNotNull($play);
        self::assertSame(ExecutableEffect::Play, $step->effect);
        self::assertFalse($step->isOptional(), 'le regard n’est pas un « you may » : il a lieu');
        self::assertTrue($pool->optional, '« *You may play one of them* »');
        self::assertSame(PoolRest::Draw, $pool->rest, 'rule 413.1');
        self::assertSame(2, $play->cost->reduction, 'rule 356.4.a');
        self::assertNull($play->cost->waiver, 'rule 356.1.b : une remise n’est pas un zéro');
    }

    /**
     * **Stacked Deck (ogn-183-298) — « *Look at the top 3. Put 1 into your hand and recycle the
     * rest.* »**
     *
     * Le seul des cinq dont le lot soit PRIVÉ (108.2.a) et dont la prise ne soit pas un acte de
     * jeu, et le seul où « aucune » n'est **pas** une réponse : « *Put 1* » ne se décline pas.
     */
    public function test_stacked_deck_looks_privately_and_puts_a_card_in_hand(): void
    {
        $step = $this->onlyStep('ogn-183-298');

        $pool = $step->fromPool;

        self::assertNotNull($pool);
        self::assertSame(ExecutableEffect::PlaceInZone, $step->effect);
        self::assertSame(3, $pool->size);
        self::assertFalse($pool->public, 'rule 108.2.a : on REGARDE, on ne révèle pas');
        self::assertFalse($pool->optional, 'rule 422.4 par analogie : « *Put 1* » ne se décline pas');
        self::assertSame(PoolRest::Recycle, $pool->rest);
        self::assertSame(PlacementDestination::Hand, $step->placement?->destination, 'rule 124');
    }

    /**
     * **La somme CLOSE : ces cinq cartes et pas une de plus** — et rien du lot n'est stocké, donc
     * aucun schéma ne monte.
     *
     * Ce que le corpus porte ailleurs sous un `fromAmong` garde son refus : `play:pool_selection`
     * et `place_in_zone:pool_selection` restent écrits, sans occupant.
     */
    public function test_exactly_five_cards_select_from_a_looked_at_pool(): void
    {
        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        self::assertSame(
            ['ogn-183-298', 'sfd-170-221', 'sfd-170a-221', 'sfd-187-221', 'sfd-188-221'],
            array_values(array_filter(
                ['ogn-183-298', 'sfd-170-221', 'sfd-170a-221', 'sfd-187-221', 'sfd-188-221', 'ogn-102-298', 'unl-184-219'],
                static function (string $cardId) use ($compiler): bool {
                    // Le Spell Effect ET les deux premiers rangs de capacité : ce qui désigne dans
                    // un lot vit sur l'un ou sur l'autre selon la carte (383, 359.3).
                    foreach ([null, 0, 1] as $abilityIndex) {
                        $compilation = $abilityIndex === null
                            ? $compiler->compile($cardId)
                            : $compiler->compileAt(new EffectAddress($cardId, AbilitySection::RulesText, $abilityIndex));

                        foreach ($compilation->effect->steps ?? [] as $step) {
                            if ($step->poolSelectionStep() !== null) {
                                return true;
                            }
                        }
                    }

                    return false;
                },
            )),
        );
    }

    /** Le pas UNIQUE que ces cartes compilent — la démonstration de `#un-seul-rang`. */
    private function onlyStep(string $cardId, ?int $abilityIndex = null): EffectStep
    {
        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        // 383 — Rek'Sai et Void Burrower portent leur texte sur une DÉCLENCHÉE, les deux autres
        // sur un sort : le rang de la capacité dit lequel, et `null` est le Spell Effect.
        $compilation = $abilityIndex === null
            ? $compiler->compile($cardId)
            : $compiler->compileAt(new EffectAddress($cardId, AbilitySection::RulesText, $abilityIndex));

        self::assertTrue($compilation->isExecutable, $cardId . ' : ' . $compilation->detail);

        $steps = $compilation->effect->steps ?? [];

        self::assertCount(1, $steps, $cardId . ' : le regard, la prise et « le reste » sur UN rang');

        return $steps[0];
    }
}
