<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use PHPUnit\Framework\TestCase;

/**
 * Le moteur de partie **ne lit pas** `effectTextAbilities`, et c'est une règle et non une
 * économie.
 *
 * La 136.2.b est explicite : les capacités d'un Effect Text sont « *inactive unless the card with
 * the Effect Text is Attached* », et la 718.2 ajoute que le Rules Text imprimé d'une carte
 * attachée est lui-même Inactive (720). Compiler la section 136 comme si elle était du Rules Text
 * ferait exactement le faux silencieux que la doctrine interdit : `Eye of the Herald` deviendrait
 * une carte qui pose un token quand *elle* bouge, alors qu'un Equipment attaché « *cannot be moved
 * separately from the Top-Most Card* » (718.5.c).
 *
 * <a id="attache-ecrite"></a>
 * ## L'ATTACHEMENT EST ÉCRIT depuis la task-30, et ce test reste vrai
 *
 * Son motif d'origine disait « *ce moteur n'a **aucun attachement** — `[Equip]` est refusé sous
 * `unsupported_keyword*` » ; les deux moitiés sont fausses depuis la tranche 2 (434, 818), et le
 * test tient quand même — c'est ce qui en fait un garde et non une constatation d'époque. Ce qui a
 * changé est **une** assertion : `Eye of the Herald` est désormais **exécutable**, parce que son
 * `[Equip]` compile. Ce qui n'a pas changé est tout le reste — elle n'a **aucun effet de jeu**
 * (sa section 136 n'est pas son Rules Text) et **n'écoute rien** (son `move_completed` d'Effect
 * Text n'est pas enregistré).
 *
 * La section deviendra active **sur le porteur** à la tranche 3 (718.3, « *appended to the Rules
 * Text of the Top-Most Card* »), et c'est pour ça qu'elle est à part plutôt que mélangée. Ce test
 * est ce qui garantit qu'entre-temps rien ne l'a activée par accident — et le jour où elle le
 * sera, c'est `listeners()` qui bougera ici, pas `isExecutable`.
 *
 * Deux façons de le tenir, parce qu'aucune ne suffit seule :
 *
 * - **sur le corpus** — la carte qui porterait le plus visiblement l'erreur ne compile rien ;
 * - **sur le fichier** — le compilateur ne mentionne nulle part le nom de la section. Un
 *   `$artifact['effectTextAbilities']` ajouté un jour de distraction rougirait ici même si le
 *   corpus n'avait, ce jour-là, aucune carte pour le montrer.
 */
final class EffectTextIsNotCompiledTest extends TestCase
{
    private const COMPILER = '/src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php';
    private const READER = '/src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundCardAstReader.php';

    public function testTheCompilerRefusesTheGearWhoseEffectTextWouldOtherwiseCompile(): void
    {
        $artifacts = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';
        if (!is_file($artifacts . '/sfd-153-221.json')) {
            self::markTestSkipped('Aucun artefact CardAst — lancer `riftbound:ast:generate` d\'abord.');
        }

        $compiler = new RiftboundEffectCompiler(new RiftboundCardAstReader($artifacts), new AmbushPermission());

        // `Eye of the Herald` porte, dans sa section 136, un déclenchement `move_completed` dont
        // l'effet (`create_token`) est du vocabulaire que le compilateur connaît. Si la section
        // était lue, cette carte compilerait — et compilerait quelque chose de faux.
        $compilation = $compiler->compile('sfd-153-221');

        // 818 — exécutable depuis la tranche 2 de la task-30 : son `[Equip]` est une capacité
        // activée que ce moteur sait offrir (`#attache-ecrite`).
        self::assertTrue($compilation->isExecutable);
        // 136.2.c — sa section 136 appartient au PORTEUR et n'est pas un effet de jeu de la carte.
        self::assertNull($compilation->effect);
        // 136.2.b — et son `move_completed` d'Effect Text n'écoute toujours rien : c'est
        // l'assertion que la tranche 3 déplacera, et elle seule.
        self::assertSame([], $compiler->listeners('sfd-153-221'));
    }

    public function testNeitherTheCompilerNorTheReaderEverNamesTheSection(): void
    {
        $root = \dirname(__DIR__, 5);

        foreach ([self::COMPILER, self::READER] as $path) {
            self::assertStringNotContainsString(
                'effectTextAbilities',
                (string) file_get_contents($root . $path),
                'Le moteur ne doit pas atteindre la section 136 : elle est inactive hors attachement (136.2.b).',
            );
        }
    }
}
