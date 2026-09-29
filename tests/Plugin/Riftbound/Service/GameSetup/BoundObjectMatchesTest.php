<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoundObjectMatches;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **359.3.e.14 / 355.9 — « *if it's a gear* », « *if it was an enemy unit* »** (task-127).
 *
 * ```
 * 359.3.e.14. Some instructions may reference Game Objects affected by … other instructions in a
 *             card. The referenced and referencing instructions are called "linked instructions."
 * 424.1.a.2.  [Revealing] does not cause the card to leave the zone it is in.
 * 189.        [le contrôleur d'un objet ne change pas en changeant de zone]
 * ```
 *
 * <a id="deux-sujets-une-lecture"></a>
 * ## Deux sujets, et le second n'est dans aucune table de cibles
 *
 * Une cible **tuée** (`Blood Money`) a été désignée à l'étape 2 : elle vit dans la table de la
 * 355.15, et son rang suffit. Une carte **révélée** (`Apprentice Smith`) n'a été désignée par
 * personne — la 424.1.a.2 la laisse où elle est —, donc « elle » se RELIT au dessus du Main Deck
 * ({@see ConditionalInstruction} `#le-sujet-est-le-dessus-du-deck`). Les deux passent par le même
 * prédicat et le même filtre : ce qui change est d'où vient le sujet.
 *
 * <a id="le-camp-survit"></a>
 * **Le camp SURVIT au changement de zone** (189), et c'est ce qui rend « *If it **was** an enemy
 * unit* » lisible sur une carte que le `kill` vient d'envoyer au Trash — là où un état binaire ne
 * le serait pas (124.1 le fait tomber, `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md#le-sujet-est-un-objet`).
 */
final class BoundObjectMatchesTest extends KernelTestCase
{
    /** `Blood Money` (sfd-162-221) — « *Kill a unit… If it was an enemy unit, play a Gold…* ». */
    private const KILLED = 'sfd-162-221';

    /** `Apprentice Smith` (sfd-041-221) — « *reveal the top card… If it's a gear, draw it* ». */
    private const REVEALED = 'sfd-041-221';

    /** `Veiled Temple` (sfd-221-221) — « *…If it's an Equipment, you may detach it* » (435). */
    private const NO_HANDLER = 'sfd-221-221';

    /**
     * `Pakaa Protector` (ven-033-166) — « *…Otherwise, put it in your trash* ».
     *
     * Elle nommait un `place_in_zone` sans handler ; la task-129 l'écrit, donc elle compile. Le nom
     * de la constante garde la trace de ce qu'elle a mesuré ici.
     */
    private const NO_ZONE_HANDLER = 'ven-033-166';

    /**
     * **355.9 — la condition d'une cible TUÉE lit son camp**, et le sujet est le rang du `kill`.
     *
     * Les deux `conditional` de `Blood Money` lisent la **même** liaison sous deux camps opposés,
     * donc une seule branche s'exécute — et aucune ne relit le dessus d'un deck.
     */
    public function test_a_killed_target_is_qualified_by_the_rank_of_the_kill(): void
    {
        $steps = $this->spellStepsOf(self::KILLED);

        self::assertSame(ExecutableEffect::Kill, $steps[0]->effect, '428 : la cible est désignée au rang 0');

        foreach ([1, 2] as $rank) {
            $conditional = $steps[$rank]->effect;
            self::assertInstanceOf(ConditionalInstruction::class, $conditional);
            self::assertInstanceOf(BoundObjectMatches::class, $conditional->condition);
            self::assertSame(0, $conditional->subjectStep, '359.3.e.14 : le rang du pas lié');
            self::assertFalse(
                $conditional->subjectIsTopOfMainDeck,
                '355.15 : une cible tuée vit dans la table, elle ne se relit pas',
            );
            self::assertSame('matches_filter:unit', $conditional->condition->label());
        }

        $enemy = $steps[1]->effect;
        $friendly = $steps[2]->effect;
        self::assertInstanceOf(ConditionalInstruction::class, $enemy);
        self::assertInstanceOf(ConditionalInstruction::class, $friendly);

        self::assertSame(
            [1, 2],
            [count($enemy->then), count($friendly->then)],
            '740.2.a : un Gold pour une ennemie, deux pour une amie',
        );
    }

    /**
     * <a id="la-somme-close"></a>
     * **La somme CLOSE des cinq cartes que `conditional:matches_filter` comptait sous un mot.**
     *
     * Deux ENTRENT — le camp d'une cible tuée (189) et le type d'une carte révélée (424.1.a.2) —
     * et les trois autres descendent d'une couche : le filtre compile, et ce qui bute est l'EFFET
     * que la branche contient. Aucune ne reste sous le motif de départ, et chacune nomme son
     * chantier plutôt qu'une famille (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`).
     */
    public function test_the_five_matches_filter_cards_are_closed(): void
    {
        self::assertSame(
            [
                // ENTRÉES — le filtre est lu, et la carte exécute ses deux branches.
                'sfd-041-221' => null,
                'sfd-162-221' => null,
                // 124 — DEUX de plus depuis la task-129 : l'effet qu'elles nommaient est écrit,
                // donc « *put it in your trash* » et « *put it in your hand* » résolvent.
                'sfd-215-221' => null,
                'ven-033-166' => null,
                // 435 — ENTRÉE à la task-164 : le `detach` qu'elle nommait a son handler.
                'sfd-221-221' => null,
            ],
            [
                'sfd-041-221' => $this->compilationOf(self::REVEALED, 0)->detail,
                'sfd-162-221' => $this->spellDetailOf(self::KILLED),
                'sfd-215-221' => $this->spellDetailOf('sfd-215-221'),
                'ven-033-166' => $this->compilationOf(self::NO_ZONE_HANDLER, 0)->detail,
                'sfd-221-221' => $this->compilationOf(self::NO_HANDLER, 0)->detail,
            ],
            'les cinq, et rien d’autre : `conditional:matches_filter` n’a plus d’occupant',
        );
    }

    /** 353 — le refus d'un SORT, qui n'a pas de rang. */
    private function spellDetailOf(string $cardId): ?string
    {
        self::bootKernel();

        /** @var RiftboundEffectCompiler $compiler */
        $compiler = self::getContainer()->get(RiftboundEffectCompiler::class);

        return $compiler->compile($cardId)->detail;
    }

    /**
     * **424.1.a.2 — la carte RÉVÉLÉE se relit au dessus du Main Deck.**
     *
     * Et les deux branches redisent l'objet de l'action : « *draw it* » prend UNE carte, celle du
     * dessus (413.1), « *recycle it* » recycle la même (416). La clause n'est donc pas une seconde
     * cible, c'est la 430.1 lue pour un autre geste
     * ({@see RiftboundEffectCompiler} `#la-carte-revelee-est-lobjet-de-laction`).
     */
    public function test_a_revealed_card_is_read_from_the_top_of_the_deck(): void
    {
        $steps = $this->stepsOf(self::REVEALED, 0);

        self::assertSame(ExecutableEffect::Reveal, $steps[0]->effect);
        self::assertSame(1, $steps[0]->amount, '424.3 : une carte');

        $conditional = $steps[1]->effect;
        self::assertInstanceOf(ConditionalInstruction::class, $conditional);
        self::assertSame(0, $conditional->subjectStep);
        self::assertTrue($conditional->subjectIsTopOfMainDeck, '424.1.a.2 : rien n’a bougé, donc rien n’est stocké');
        self::assertSame('matches_filter:gear', $conditional->condition->label());

        self::assertSame(
            [ExecutableEffect::Draw, 1],
            [$conditional->then[0]->effect, $conditional->then[0]->amount],
            '413.1 : une carte, celle du dessus',
        );
        self::assertSame(
            [ExecutableEffect::Recycle, 1],
            [$conditional->else[0]->effect, $conditional->else[0]->amount],
            '416 : la même',
        );
    }

    /**
     * **Le filtre compile, et ce qui bute est SOUS lui** — un refus qui a changé de couche.
     *
     * Les deux cartes nomment désormais leur chantier réel : un `detach` (435) et un
     * `place_in_zone`, deux effets **sans handler**. C'est ce que ce dossier appelle descendre d'une
     * couche — le camp ne change pas, le travail nommé oui
     * (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`).
     */
    public function test_what_still_refuses_names_the_effect_and_not_the_condition(): void
    {
        // 435 — `Veiled Temple` a cessé d'être un occupant de ce paragraphe : la task-164 écrit le
        // `detach` qu'elle nommait (`EffectStep` `#entre-deux-designes`).
        self::assertNull($this->compilationOf(self::NO_HANDLER, 0)->detail, 'rule 435');

        // 124 — `Pakaa Protector` a cessé d'être un occupant de ce paragraphe : la task-129 écrit
        // le `place_in_zone` qu'elle nommait, donc la carte compile ses deux branches.
        self::assertNull($this->compilationOf(self::NO_ZONE_HANDLER, 0)->detail, 'rule 124');
    }

    /**
     * 353 — un SORT n'a pas de rang : ce qu'il exécute est le texte de la carte entière, et
     * `Blood Money` imprime un mot-clef avant sa phrase.
     *
     * @return list<EffectStep>
     */
    private function spellStepsOf(string $cardId): array
    {
        self::bootKernel();

        /** @var RiftboundEffectCompiler $compiler */
        $compiler = self::getContainer()->get(RiftboundEffectCompiler::class);

        $effect = $compiler->compile($cardId)->effect
            ?? self::fail(sprintf('%s should compile', $cardId));

        return $effect->steps;
    }

    /** @return list<EffectStep> */
    private function stepsOf(string $cardId, int $index): array
    {
        $effect = $this->compilationOf($cardId, $index)->effect
            ?? self::fail(sprintf('%s should compile', $cardId));

        return $effect->steps;
    }

    private function compilationOf(string $cardId, int $index): EffectCompilation
    {
        self::bootKernel();

        /** @var RiftboundEffectCompiler $compiler */
        $compiler = self::getContainer()->get(RiftboundEffectCompiler::class);

        return $compiler->compileAbility($cardId, $index);
    }
}
