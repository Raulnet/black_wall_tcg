<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use PHPUnit\Framework\TestCase;

/**
 * **136.2.b — l'Effect Text est INACTIF hors attachement**, et le moteur ne l'atteint que par là.
 *
 * ```
 * 136.2.b. Effect Text is inactive unless the card with the Effect Text is Attached to another card.
 * 136.2.c. The abilities in the Effect Text section of a card are appended to the Rules Text of the
 *          card to which the card with the Effect Text is Attached.
 * 135.4.   A card's printed Rules Text is Inactive while that card is Attached to another card.
 * 718.3.   While in this state, Abilities in the card's Effect Text are appended to the Rules Text
 *          of the Top-Most Card.
 * ```
 *
 * <a id="le-fichier-a-change-de-nom"></a>
 * ## Ce fichier s'appelait `EffectTextIsNotCompiledTest`, et le nom est devenu faux
 *
 * Il tenait une propriété plus forte que la règle : « le moteur ne lit **jamais**
 * `effectTextAbilities` », vérifiée par un `assertStringNotContainsString` sur le fichier du
 * compilateur. C'était **exact tant que rien ne pouvait attacher** — la 136.2.b rendait la section
 * inactive pour toute la partie, donc l'ignorer et l'honorer revenaient au même — et son propre
 * docblock annonçait le jour où ça cesserait : « *Le jour où l'attachement sera écrit (716-721),
 * c'est justement cette section-là que le compilateur activera sur le porteur.* »
 *
 * Ce jour est la task-30. Le fichier est **renommé plutôt que supprimé**, parce que ce qu'il gardait
 * reste vrai sous une forme plus étroite : la section n'entre **pas** par le Rules Text. Un nom qui
 * dirait « jamais compilé » alors que `effectTextListeners()` la compile serait un nom faux, et ce
 * dépôt en refuse.
 *
 * <a id="deux-portes"></a>
 * ## Deux portes, et une seule mène à la section
 *
 * | Question | Méthode | Lit `effectTextAbilities` ? |
 * |---|---|---|
 * | « que fait cette carte en résolvant » | `compile()` | **non** (136.2.c : ça appartient au porteur) |
 * | « qu'écoute cette carte » | `listeners()` | **non** (135.4 : son Rules Text, et lui seul) |
 * | « qu'écoute son PORTEUR » | `effectTextListeners()` | **oui** (718.3) |
 * | « peut-on l'attacher sans mentir » | `effectTextIsHonoured()` | **oui** (`#effect-text-honore`) |
 *
 * Les deux premières lignes sont ce que ce fichier garde. Les mélanger ferait lire le
 * « *When I move* » d'`Eye of the Herald` comme le Move du gear lui-même, alors qu'un Equipment
 * attaché « *cannot be moved separately from the Top-Most Card* » (718.5.c).
 */
final class EffectTextIsInactiveUnlessAttachedTest extends TestCase
{
    /** `Eye of the Herald` — un `move_completed` en section 136 dont l'effet est un `create_token`. */
    private const GEAR = 'sfd-153-221';

    /** `Sacred Shears` — la SEULE carte du corpus dont la section 136 produise un écouteur valide. */
    private const LISTENS = 'sfd-172-221';

    /**
     * `Guardian Angel` — sa section 136 est un Replacement de la 370 que la grammaire laisse
     * `unresolved`, donc le moteur ne l'honore pas. **18 des 30 cartes à section 136 sont dans ce
     * cas**, mesuré : celle-ci est retenue parce que son refus est une mécanique nommée et non un
     * accident de grammaire.
     */
    private const UNRESOLVED = 'sfd-051-221';

    /**
     * **La section 136 n'entre pas par le Rules Text**, et `Eye of the Herald` est la carte qui le
     * montrerait le plus bruyamment si elle y entrait.
     *
     * Son Effect Text porte un déclenchement dont l'effet (`create_token`) appartient au
     * vocabulaire fermé : lue comme du Rules Text, elle compilerait — et compilerait quelque chose
     * de **faux**, un token posé quand le gear bouge alors que la 718.5.c lui interdit de bouger
     * seul.
     */
    public function test_an_effect_text_trigger_never_reaches_the_rules_text_path(): void
    {
        $compiler = $this->compiler();

        $compilation = $compiler->compile(self::GEAR);

        // 818 — exécutable depuis la tranche 2 : son `[Equip]` est une capacité activée.
        self::assertTrue($compilation->isExecutable);
        // 136.2.c — sa section 136 appartient au porteur et n'est pas un effet de jeu de la carte.
        self::assertNull($compilation->effect);
        // 135.4 — et elle n'écoute rien PAR ELLE-MÊME, ce que `listeners()` répond.
        self::assertSame([], $compiler->listeners(self::GEAR));
    }

    /**
     * **718.3 — la section écoute par l'autre porte, et pour le compte du porteur.**
     *
     * C'est la moitié que la task-30 ajoute, et elle se lit contre le test précédent : la MÊME
     * carte rend `[]` d'un côté et une liste de l'autre. Un seul appel les distingue.
     */
    public function test_an_effect_text_trigger_reaches_the_bearer_path(): void
    {
        $compiler = $this->compiler();

        self::assertSame([], $compiler->listeners(self::LISTENS), '135.4 — pas par son Rules Text');
        self::assertCount(1, $compiler->effectTextListeners(self::LISTENS), 'rule 718.3');
    }

    /**
     * **136.2.b / `#effect-text-honore` — une section que le moteur n'honore pas ferme l'`[Equip]`.**
     *
     * `Guardian Angel` en est le cas : sa section 136 est un **Replacement** de la 370
     * (« *would … instead* ») que la grammaire laisse `unresolved`, donc l'attacher réveillerait
     * (136.2.b) un texte que rien n'applique. `Sacred Shears`, dont la section entière écoute,
     * garde la sienne — les deux moitiés sur deux cartes réelles.
     *
     * <a id="eye-of-the-herald-a-change-de-cote"></a>
     * **⚠️ `Eye of the Herald` PORTAIT ce refus jusqu'à la task-96, et il a changé de côté.** Sa
     * section écrit « *play a 1 [M] Recruit token **here*** » — un `create_token` à destination
     * `battlefield` (440.2.c, 359.3.f.1) que le compilateur refusait —, donc son `[Equip]` n'était
     * pas offert. Il l'est depuis, et c'est la SEULE conséquence de la 96 qui ne se lise pas dans
     * `riftbound:effects:coverage` : la couverture compte le Rules Text, pas la section 136.
     */
    public function test_an_unhonoured_effect_text_closes_the_equip(): void
    {
        $compiler = $this->compiler();

        self::assertFalse($compiler->effectTextIsHonoured(self::UNRESOLVED), '370 — un Replacement');
        self::assertSame([], $compiler->activations(self::UNRESOLVED, 'i-1'), '818 — pas d’Equip offert');

        self::assertTrue($compiler->effectTextIsHonoured(self::LISTENS));
        self::assertCount(1, $compiler->activations(self::LISTENS, 'i-2'), 'son Equip reste offert');
    }

    /**
     * **440.2.c — la section 136 d'`Eye of the Herald` est HONORÉE depuis la task-96.**
     *
     * Le pendant daté du test ci-dessus, et il vaut d'être écrit séparément : rien d'autre du
     * dépôt ne mesure la section 136, donc ce gain-là serait passé sans trace.
     */
    public function test_a_here_token_makes_an_effect_text_honoured(): void
    {
        $compiler = $this->compiler();

        self::assertTrue($compiler->effectTextIsHonoured(self::GEAR), '439.2.c — « play … here »');
        self::assertCount(1, $compiler->activations(self::GEAR, 'i-3'), '818 — son Equip est offert');
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $artifacts = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';

        if (!is_file($artifacts . '/' . self::GEAR . '.json')) {
            self::markTestSkipped('Aucun artefact CardAst — lancer `riftbound:ast:generate` d\'abord.');
        }

        return new RiftboundEffectCompiler(new RiftboundCardAstReader($artifacts), new AmbushPermission(), new LayersResolver(new DeclaredCharacteristics()), new RiftboundTokenIdentity(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'), new DeclaredCharacteristics());
    }
}
