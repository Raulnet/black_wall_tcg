<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **135.2.b — « exécuter N fois » se DÉROULE à la compilation, en N instructions.**
 *
 * ```
 * 135.2.b. If a number is written out as a word, it is treated as that number.
 * 439.1.   Create is the action of creating a new Game Object that did not exist before.
 * ```
 *
 * Les artefacts sont **synthétiques**, la stance de {@see RiftboundCreateTokenTest} : ce qui est
 * éprouvé est la FORME que la grammaire écrit, et chaque forme est celle d'une carte réelle du
 * corpus, nommée à côté de son cas. Le relevé de la tranche (19 nœuds : 11 × 2, 3 × 3, 3 × 4, un
 * `for each` et un `until`) est publié dans `docs/tasks/task-82-executer-n-fois.md`.
 *
 * **Ce que ce fichier tient dans les deux sens** : le déroulé produit exactement N pas — pas un pas
 * qui porterait un montant —, et les deux N que le déroulé ne sait pas écrire portent leur nom.
 */
final class RiftboundRepeatNodeTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rb-repeat-' . bin2hex(random_bytes(6));
        mkdir($this->dir, 0o777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*.json') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->dir);
    }

    /**
     * **`Machine Evangel` (ogn-239-298) — « *Create three 1 [M] Recruit unit tokens* » fait TROIS
     * pas.**
     *
     * Chaque copie est une instruction à part entière, et c'est ce que le rang porte : trois pas de
     * même effet, et non un pas qui compterait jusqu'à trois
     * (`RiftboundEffectCompiler` `#pourquoi-pas-un-montant`).
     */
    #[DataProvider('constantCounts')]
    public function test_a_constant_repeat_unrolls_into_that_many_steps(int $times): void
    {
        $this->artifact('recruits', [$this->spellEffect($this->repeat($times, $this->recruit()))]);

        $effect = $this->compiler()->compile('recruits')->effect;

        self::assertNotNull($effect);
        self::assertCount($times, $effect->steps, 'rule 135.2.b');

        foreach ($effect->steps as $step) {
            self::assertSame(ExecutableEffect::CreateObject, $step->effect, 'rule 439.1');
            self::assertSame('ogn-271-298', $step->token?->cardId, 'rule 187.1');
            // Aucun pas ne porte de montant : le nombre est dans la SUITE des rangs, pas dans un
            // champ, ce qui est précisément ce que le déroulé achète.
            self::assertNull($step->amount, 'le nombre vit dans les rangs, jamais dans un champ');
        }
    }

    /**
     * Les trois N que le corpus écrit (11 nœuds à 2, 3 à 3, 3 à 4).
     *
     * @return iterable<string, array{int}>
     */
    public static function constantCounts(): iterable
    {
        yield 'deux (Noxian Emissary, ven-128-166)' => [2];
        yield 'trois (Machine Evangel, ogn-239-298)' => [3];
        yield 'quatre (Recruit the Vanguard, ogs-015-024)' => [4];
    }

    /**
     * **Le déroulé garde ce qui suit le `repeat`, et aux rangs qu'il faut.**
     *
     * Une carte qui crée deux Recruits **puis** pioche a trois pas dans cet ordre : le déroulé
     * insère ses copies **à la place** du nœud, il ne les ajoute pas en fin de séquence. Sans ce
     * test, une implémentation qui empilerait les copies après coup passerait le précédent.
     */
    public function test_the_unrolled_copies_keep_their_place_in_the_sequence(): void
    {
        $this->artifact('recruits_then_draw', [$this->spellEffect([
            'kind' => 'sequence',
            'steps' => [
                $this->repeat(2, $this->recruit()),
                [
                    'kind' => 'action',
                    'effectId' => 'draw',
                    'amount' => ['kind' => 'constant', 'amount' => 1],
                    'target' => null,
                ],
            ],
        ])]);

        $effect = $this->compiler()->compile('recruits_then_draw')->effect;

        self::assertNotNull($effect);
        self::assertSame(
            [ExecutableEffect::CreateObject, ExecutableEffect::CreateObject, ExecutableEffect::Draw],
            array_map(static fn ($step) => $step->effect, $effect->steps),
            'les copies prennent la place du nœud',
        );
    }

    /**
     * **Les deux N que le déroulé ne sait pas écrire portent leur NOM**, et le nom dit le travail.
     *
     * | Forme | Ce qu'il faudrait |
     * |---|---|
     * | « *for each Equipment you control* » hors d'un token (`Arise!` compile, task-170) | un N **lu au plateau** à la résolution |
     * | « *until you reveal a unit* » (`Dazzling Aurora`, ogn-160-298) | une boucle à **condition** |
     *
     * @param array<string, mixed> $node
     */
    #[DataProvider('namedRefusals')]
    public function test_a_repeat_the_unrolling_cannot_write_is_refused_by_its_name(
        array $node,
        string $detail,
    ): void {
        $this->artifact('outside', [$this->spellEffect($node)]);

        $compilation = $this->compiler()->compile('outside');

        self::assertFalse($compilation->isExecutable, $detail);
        self::assertSame(EffectCompilationRefusal::UnsupportedNode, $compilation->refusal, $detail);
        self::assertSame($detail, $compilation->detail);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function namedRefusals(): iterable
    {
        // `Arise!` (sfd-198-221) : la grammaire enveloppe le `count` dans une arithmétique, et ce
        // qui bloque est le `count` — jamais la multiplication. **Autour d'un `create_token` il
        // compile depuis la task-170** (`RiftboundEffectCompiler` `#des-tokens-comptes`) ; autour de
        // toute autre instruction il garde son nom, et c'est ce que ce témoin tient désormais.
        $forEach = [
            'kind' => 'repeat',
            'times' => [
                'kind' => 'binary',
                'op' => 'multiply',
                'left' => ['kind' => 'constant', 'amount' => 1],
                'right' => ['kind' => 'count', 'of' => ['determiner' => 'each', 'filter' => ['tags' => ['Equipment']]]],
            ],
            'effect' => ['kind' => 'action', 'effectId' => 'draw', 'amount' => ['kind' => 'constant', 'amount' => 1]],
        ];
        yield '« for each Equipment », hors d’un token' => [$forEach, 'repeat:times:for_each'];

        // `Dazzling Aurora` (ogn-160-298) : `times` est NUL et la condition vit à côté.
        $until = [
            'kind' => 'repeat',
            'times' => null,
            'until' => ['kind' => 'revealed', 'filter' => ['cardTypeIds' => ['unit']]],
            'effect' => self::staticRecruit(),
        ];
        yield '« until you reveal a unit » (ogn-160-298)' => [$until, 'repeat:times:until'];

        // Aucune carte du corpus : un `times` nul SANS condition ne décrit rien, et il porte son
        // propre nom plutôt que celui d'une boucle qu'il n'est pas.
        $none = ['kind' => 'repeat', 'times' => null, 'effect' => self::staticRecruit()];
        yield 'un nombre absent, sans condition' => [$none, 'repeat:times:none'];

        // Zéro copie se lirait « la carte ne fait rien », une affirmation et pas une lecture.
        $zero = ['kind' => 'repeat', 'times' => ['kind' => 'constant', 'amount' => 0], 'effect' => self::staticRecruit()];
        yield 'zéro fois' => [$zero, 'repeat:times:malformed'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function staticRecruit(): array
    {
        return [
            'kind' => 'create_token',
            'bindingId' => null,
            'token' => [
                'cardTypeIds' => ['unit'],
                'tags' => ['Recruit'],
                'might' => 1,
                'domains' => [],
                'entersReady' => false,
                'grantedKeywordIds' => [],
            ],
            'copySource' => null,
            'destination' => ['zoneId' => 'base', 'owner' => ['role' => 'controller']],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function recruit(): array
    {
        return self::staticRecruit();
    }

    /**
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    private function repeat(int $times, array $effect): array
    {
        return [
            'kind' => 'repeat',
            'times' => ['kind' => 'constant', 'amount' => $times],
            'effect' => $effect,
        ];
    }

    /**
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    private function spellEffect(array $effect): array
    {
        return [
            'kind' => 'spell_effect',
            'permissiveKeywordIds' => [],
            'effect' => $effect,
            'additionalCost' => null,
        ];
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return new RiftboundEffectCompiler(
            new RiftboundCardAstReader($this->dir),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            new RiftboundTokenIdentity(
                __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json',
            ),
            new DeclaredCharacteristics(),
        );
    }

    /**
     * @param list<array<string, mixed>> $abilities
     */
    private function artifact(string $cardId, array $abilities): void
    {
        file_put_contents(
            $this->dir . '/' . $cardId . '.json',
            (string) json_encode(['schemaVersion' => '2.149', 'cardId' => $cardId, 'abilities' => $abilities]),
        );
    }
}
