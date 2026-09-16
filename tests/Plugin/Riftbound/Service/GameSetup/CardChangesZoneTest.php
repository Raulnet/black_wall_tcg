<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\PlacementDestination;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **108 / 124 — les DIX cartes du corpus qu'un changement de zone par instruction fait entrer**
 * (task-129).
 *
 * ```
 * 124.   A Game Object that changes zones to or from a Non-Board Zone becomes a new object …
 * 127.1. A card's owner is the player who started the game with that card in their deck.
 * ```
 *
 * Ce test lit le CORPUS et non des artefacts fabriqués : `RiftboundEffectCompilerTest` tient la
 * grammaire forme par forme, celui-ci tient que les cartes réelles la traversent — la stance de
 * {@see BoundObjectMatchesTest}.
 *
 * <a id="deux-verbes"></a>
 * Les deux verbes du corpus rendent le **même** handler, et c'est le point du ⚖️ n°1 : lire le mot
 * plutôt que la forme aurait fait de deux écritures d'un même fait deux mécaniques.
 */
final class CardChangesZoneTest extends KernelTestCase
{
    /** Les quatre « *return a … from your trash to your hand* » (355.9.a). */
    private const FROM_TRASH = [
        'ogs-010-024' => 'spell',
        'sfd-061-221' => 'gear',
        'ogn-165-298' => 'unit',
        'ogn-170-298' => 'unit',
    ];

    /**
     * **355.9.a — les quatre `return` du Trash désignent dans le Trash, et vont en main.**
     *
     * Trois sont des capacités déclenchées et la quatrième un SORT (`Morbid Return`) ; ce qui
     * compte est que les quatre portent la même contrainte — une zone balayée (task-88), une
     * classification, et une destination.
     */
    public function test_the_four_returns_from_the_trash_designate_there(): void
    {
        foreach (self::FROM_TRASH as $cardId => $cardTypeId) {
            $step = $this->onlyStepOf($cardId);

            $placement = $step->placement ?? self::fail($cardId . ' carries a destination');
            $requirement = $step->requirement ?? self::fail($cardId . ' designates a card');

            self::assertSame(ExecutableEffect::PlaceInZone, $step->effect, $cardId);
            self::assertSame(PlacementDestination::Hand, $placement->destination, $cardId);
            self::assertSame(TargetZone::Trash, $requirement->zone, $cardId . ' : rule 355.9.a');
            self::assertSame([$cardTypeId], $requirement->cardTypeIds, $cardId);
            // 108.2.d — le Trash est de l'Information Publique : rien à masquer.
            self::assertFalse($requirement->hidesItsCandidates(), $cardId . ' : rule 108.2.d');
        }
    }

    /**
     * **355.8 — un Trash sans carte admise rend le SORT injouable.**
     *
     * `Morbid Return` est le seul des quatre à être une carte qu'on joue, donc le seul où la 355.8
     * puisse se constater : « *a spell or ability cannot be played … unless a legal target
     * exists* ». Deux plateaux, un seul écart — une unité au Trash.
     */
    public function test_morbid_return_is_unplayable_on_a_trash_with_no_unit(): void
    {
        self::bootKernel();

        /** @var RiftboundTargetChoice $targets */
        $targets = self::getContainer()->get(RiftboundTargetChoice::class);

        $empty = Boardgame::newDuel('m-zone-empty', 'Alice', 'Bo', rngSeed: 3);
        self::assertFalse($targets->satisfiable($empty, 0, 'ogn-170-298'), 'rule 355.8');

        $stocked = Boardgame::newDuel('m-zone-full', 'Alice', 'Bo', rngSeed: 3);
        // `Cemetery Attendant` (ogn-165-298) est une unité du corpus : c'est elle que le Trash
        // porte, donc la contrainte a une candidate et la 355.8 est satisfaite.
        $stocked->player(0)->trash->add(
            new CardInstance('p0:trash:0', 'ogn-165-298', 0, 0, ZoneId::Trash),
        );
        self::assertTrue($targets->satisfiable($stocked, 0, 'ogn-170-298'), 'rule 355.8');
    }

    /**
     * **355.3 / 108.2 — les deux cartes qui envoient « *on the top or bottom* » compilent DEUX
     * modes.**
     *
     * `Altar of Memories` désigne dans sa propre MAIN (108.7, masquée) et `Keeper's Verdict` une
     * unité ennemie du **Board** que son PROPRIÉTAIRE repose (127.1, 411.1) — deux populations
     * opposées pour une même question, ce qui est exactement ce qu'un mode tranche.
     */
    public function test_the_two_top_or_bottom_cards_compile_both_ends(): void
    {
        foreach (['sfd-169-221' => 0, 'unl-204-219' => null] as $cardId => $abilityIndex) {
            $compilation = $this->compile($cardId, $abilityIndex);

            self::assertTrue($compilation->isExecutable, $cardId);
            self::assertNull($compilation->effect, $cardId . ' : rule 355.3');

            $mode = $compilation->mode ?? self::fail($cardId . ' : rule 355.3 asks for a mode');
            self::assertCount(2, $mode->modes, $cardId . ' : rule 108.2');

            $labels = array_map(
                static fn (array $steps): string => implode(',', $steps),
                $mode->modes,
            );
            self::assertStringContainsString('place_in_zone:deck_top', $labels[0], $cardId);
            self::assertStringContainsString('place_in_zone:deck_bottom', $labels[1], $cardId);
        }
    }

    /**
     * **127.1 / 411.1 — `Keeper's Verdict` fait poser la carte par son PROPRIÉTAIRE.**
     *
     * Le lecteur est celui de « *Its owner channels* » (task-107) : un RANG voyage, jamais un
     * siège, et c'est le pas `choose` du rang 0 qui l'a désigné.
     */
    public function test_keepers_verdict_is_performed_by_the_owner_of_the_chosen_unit(): void
    {
        $effect = $this->compile('unl-204-219', null, ['mode:0' => 0])->effect
            ?? self::fail('unl-204-219 should compile once its mode is chosen');
        $steps = $effect->steps;

        self::assertSame(0, $steps[1]->ownerOfStep, 'rule 127.1');
        self::assertSame(PlacementDestination::DeckTop, $steps[1]->placement?->destination);
    }

    /**
     * **424.1.a.2 — les deux cartes qui REDISENT la carte révélée ne désignent rien.**
     *
     * `Pakaa Protector` l'envoie au Trash, `Ravenbloom Conservatory` en main ; les deux la relisent
     * au dessus du Main Deck, parce que le `reveal` du rang d'avant ne l'a pas déplacée.
     */
    public function test_the_two_revealed_cards_are_read_from_the_top_of_the_deck(): void
    {
        foreach (['ven-033-166' => PlacementDestination::Trash, 'sfd-215-221' => PlacementDestination::Hand] as $cardId => $destination) {
            $effect = $this->compile($cardId, 0)->effect ?? self::fail($cardId . ' should compile');
            $placement = $this->placementIn($effect->steps);

            self::assertSame($destination, $placement->destination, $cardId);
            self::assertTrue($placement->fromTopOfMainDeck, $cardId . ' : rule 424.1.a.2');
        }
    }

    /**
     * **La somme CLOSE : ce qui entre, et ce qui reste refusé par son nom.**
     *
     * **`Stacked Deck` est ENTRÉE avec la task-136**, et ce qui la faisait sortir est nommé
     * autrement depuis : « *Put 1 into your hand* » ne désigne toujours RIEN — ni cible, ni liaison
     * vers le lot que le `predict` a fait regarder —, mais sa PLACE dans la séquence le dit, entre
     * le regard et « *the rest* » ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
     * `#choisir-dans-un-lot`). Le refus `place_in_zone:pool_selection` reste écrit et n'a **plus
     * aucun occupant** : un `place_in_zone` sans cible hors de cet idiome reste dehors.
     *
     * `Shadows of the Past` est donc le SEUL des onze nœuds `place_in_zone` du corpus à rester
     * dehors, et son motif est une GRAMMAIRE : son `fromZone` n'a aucun propriétaire écrit, et en
     * inventer un dirait plus que la carte.
     */
    public function test_what_stays_out_names_its_workshop(): void
    {
        self::assertSame(
            [
                'ogn-183-298' => null,
                'ven-103-166' => 'return:from:trash:owner:none',
            ],
            [
                'ogn-183-298' => $this->compile('ogn-183-298', null)->detail,
                'ven-103-166' => $this->compile('ven-103-166', null)->detail,
            ],
        );
    }

    /**
     * La destination du seul pas de placement d'une liste de pas, en descendant dans les branches
     * d'un `conditional` — les deux cartes révélées écrivent la leur dans un `else` ou un `then`.
     *
     * @param list<\App\Plugin\Riftbound\Game\Effect\EffectStep> $steps
     */
    private function placementIn(array $steps): \App\Plugin\Riftbound\Game\Effect\CardPlacement
    {
        foreach ($steps as $step) {
            if ($step->placement !== null) {
                return $step->placement;
            }

            $instruction = $step->effect;

            if ($instruction instanceof \App\Plugin\Riftbound\Game\Effect\ConditionalInstruction) {
                foreach ([$instruction->then, $instruction->else] as $branch) {
                    foreach ($branch as $inner) {
                        if ($inner->placement !== null) {
                            return $inner->placement;
                        }
                    }
                }
            }
        }

        self::fail('no placement step found');
    }

    private function onlyStepOf(string $cardId): \App\Plugin\Riftbound\Game\Effect\EffectStep
    {
        // 353 — un SORT compile par la carte, une déclenchée par sa capacité : les quatre cartes
        // écrivent la même instruction sous les deux formes, donc le test lit celle qui répond.
        $effect = $this->compile($cardId, null)->effect
            ?? $this->compile($cardId, 0)->effect
            ?? self::fail($cardId . ' should compile');
        $steps = $effect->steps;

        self::assertCount(1, $steps, $cardId);

        return $steps[0];
    }

    /**
     * @param array<string, mixed> $choices
     */
    private function compile(
        string $cardId,
        ?int $abilityIndex,
        array $choices = [],
    ): \App\Plugin\Riftbound\Service\GameSetup\EffectCompilation {
        self::bootKernel();

        /** @var RiftboundEffectCompiler $compiler */
        $compiler = self::getContainer()->get(RiftboundEffectCompiler::class);

        return $abilityIndex === null
            ? $compiler->compile($cardId, $choices)
            : $compiler->compileAbility($cardId, $abilityIndex, choices: $choices);
    }
}
