<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use PHPUnit\Framework\TestCase;

/**
 * **416 / 355.9.a.1 — « *Ready 2 runes* » DÉSIGNE deux objets**, lu sur les artefacts RÉELS du
 * corpus (la stance de {@see RiftboundConditionalAmountTest} `#sur-le-corpus`).
 *
 * ```
 * 355.9.a.1. "Unit," "gear," and "rune" refer to objects on the Board unless specified otherwise.
 * 355.10.a.  … e.g., "Ready a legend" targets a legend, because the Legend Zone is Public.
 * 416.1.c.   If a Unit is instructed to be Readied while it is already Ready, nothing additional
 *            happens.
 * ```
 *
 * <a id="la-somme-close"></a>
 * ## Les DEUX cartes du corpus qui readient un nombre d'objets
 *
 * | Carte | `cardId` | Texte | Ce qui est lu |
 * |---|---|---|---|
 * | `Dark Child - Starter` | ogs-017-024 | *At the end of your turn, ready 2 runes.* | 2 runes, **les deux camps** |
 * | `Sona, Harmonious` | ogn-073-298 | *While I'm at a battlefield, ready 4 friendly runes at the end of your turn.* | 4 runes AMIES |
 *
 * **Dark Child n'écrit aucun camp, et c'est la lettre** : « *ready 2 runes* » peut désigner une
 * rune adverse, là où Sona écrit « *friendly* ». Les deux sont servis tels quels — le moteur offre
 * ce que la carte écrit, ni plus ni moins.
 */
final class ReadyNObjectsTest extends TestCase
{
    private const DARK_CHILD = 'ogs-017-024';
    private const SONA = 'ogn-073-298';

    /** **355.14 — « *ready 2 runes* » : un plancher ET un plafond, et aucun camp.** */
    public function test_the_dark_child_designates_exactly_two_runes_of_either_side(): void
    {
        $requirement = $this->readyRequirementOf(self::DARK_CHILD);

        self::assertSame(2, $requirement->minimum, 'rule 355.14');
        self::assertSame(2, $requirement->maximum);
        self::assertTrue($requirement->admitsType('rune'), 'rule 355.9.a.1');
        self::assertNull($requirement->controller, '« *ready 2 runes* » ne nomme aucun camp');
    }

    /** **740.1.a — « *ready 4 **friendly** runes* » borne le camp, et le plancher vaut 4.** */
    public function test_sona_designates_exactly_four_friendly_runes(): void
    {
        $requirement = $this->readyRequirementOf(self::SONA);

        self::assertSame(4, $requirement->minimum);
        self::assertSame(4, $requirement->maximum);
        self::assertSame(TargetController::Friendly, $requirement->controller, 'rule 740.1.a');
    }

    /**
     * **355.13 ne s'applique PAS à un plancher** — c'est toute la différence avec la task-132 :
     * « *up to N* » laisse désigner zéro objet, « *ready 2* » n'offre aucune façon de s'arrêter
     * avant deux ({@see TargetRequirement} `#zero-est-une-reponse`).
     */
    public function test_a_floor_never_lets_the_controller_stop_at_zero(): void
    {
        $requirement = $this->readyRequirementOf(self::DARK_CHILD);

        self::assertFalse($requirement->mayDesignateNone(), 'rule 355.13 lue à l’envers');
        self::assertFalse($requirement->mayStopAfter(0));
        self::assertFalse($requirement->mayStopAfter(1));
        self::assertTrue($requirement->mayStopAfter(2), 'le rang se referme de lui-même');

        // 355.13 — et la clause « *up to N* » de la task-132 garde exactement l'inverse.
        $upTo = new TargetRequirement(['unit'], maximum: 2);

        self::assertTrue($upTo->mayDesignateNone());
        self::assertTrue($upTo->mayStopAfter(0));
    }

    /**
     * **355.13 / 355.14 — un plancher et un plafond « *up to* » ne peuvent pas coexister**, et
     * l'invariant vit sur l'objet plutôt que dans un appelant.
     */
    public function test_a_floor_without_a_ceiling_is_refused(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('355.14');

        new TargetRequirement(['rune'], minimum: 2);
    }

    /** **416 — « ready 1 » reste la clause à cible unique que 532 cartes écrivent.** */
    public function test_a_single_object_is_not_a_bounded_clause(): void
    {
        $requirement = new TargetRequirement(['rune']);

        self::assertNull($requirement->minimum);
        self::assertNull($requirement->maximum);
        self::assertNull($requirement->remainingAfter(0), 'aucun `remaining` n’est servi');
    }

    /** La contrainte du pas `ready` de la capacité déclenchée de cette carte. */
    private function readyRequirementOf(string $cardId): TargetRequirement
    {
        $compiler = $this->compiler();
        $listeners = $compiler->listeners($cardId);

        self::assertNotSame([], $listeners, 'la capacité doit pouvoir partir');

        $compiled = $compiler->compileAbility($cardId, $listeners[0]->abilityIndex);

        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);

        foreach ($compiled->effect->steps as $step) {
            if ($step->effect === ExecutableEffect::Ready) {
                self::assertNull($step->amount, '416 — le nombre n’est pas un montant d’effet');
                self::assertNotNull($step->requirement);

                return $step->requirement;
            }
        }

        self::fail(sprintf('%s ne compile aucun pas `ready` — l’artefact a bougé.', $cardId));
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $knowledge = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

        return new RiftboundEffectCompiler(
            new RiftboundCardAstReader($knowledge),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            new RiftboundTokenIdentity(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'),
            new DeclaredCharacteristics(),
        );
    }
}
