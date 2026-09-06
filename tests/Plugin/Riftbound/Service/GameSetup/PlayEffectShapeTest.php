<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Service\GameSetup\PlayEffectShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **419.3 — ce qu'un rejeu demande, carte par carte, et pourquoi la forme bornée est VIDE.**
 *
 * Ce fichier est **daté** au sens de `RiftboundPlayableCardsTest` : il publie une mesure du
 * 2026-09-04 et rougira le jour où un Set ou un correctif de grammaire la déplace. C'est son rôle —
 * la conclusion de la tranche 2 de la task-65 repose entièrement dessus.
 */
final class PlayEffectShapeTest extends KernelTestCase
{
    /** Les artefacts sont gitignorés : le test se saute plutôt que d'échouer sans eux. */
    private const CORPUS = __DIR__.'/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /**
     * **Les TROIS cartes du corpus que le compilateur refuse sur le nœud `play` lui-même.**
     *
     * @return iterable<string, array{string, string}>
     */
    public static function refusedOnThePlayNode(): iterable
    {
        // 356.5 — « *ignoring any and all costs* », deux montants différents et le même travail.
        yield 'ogn-198-298' => ['ogn-198-298', 'play:ignores_cost:energy'];
        yield 'ogn-107-298' => ['ogn-107-298', 'play:ignores_cost:all'];
        // La grammaire n'a enregistré aucune zone : `null` est un aveu, pas une absence.
        yield 'ogn-006-298' => ['ogn-006-298', 'play:from:unrecorded'];
    }

    #[DataProvider('refusedOnThePlayNode')]
    public function test_the_three_cards_refused_on_a_play_node_name_what_they_need(
        string $cardId,
        string $expected,
    ): void {
        $compilation = $this->compiler()->compile($cardId);

        self::assertFalse($compilation->isExecutable, $cardId);
        self::assertSame($expected, $compilation->detail, $cardId);
    }

    /**
     * <a id="zero-occupant"></a>
     * **LA MESURE QUI A BORNÉ LA TRANCHE : `play:self_from_trash` a TROIS nœuds et ZÉRO occupant.**
     *
     * ```
     * 419.3.  A player may be instructed to play a card during the resolution of an effect.
     * 829.1.b (« *play me from your trash* » — la forme que le ⚖️ n°2 de la task-65 bornait)
     * ```
     *
     * Les deux chiffres ne disent pas la même chose, et c'est tout l'objet de ce test : la forme
     * **existe** au corpus — trois artefacts la portent — et **aucun** compilateur ne l'atteint,
     * parce que chacune des trois cartes est refusée par un nœud placé plus haut
     * ({@see self::selfPlaysFromTrash()} les nomme une à une).
     *
     * Le ⚖️ n°2 attendait « *la majorité des 16* » exécutable ; la mesure dit **zéro**. Écrire
     * l'exécuteur aurait donc produit un mécanisme que rien n'atteint : une valeur de suspension,
     * une réponse de joueur, une politique CPU et une montée de schéma pour zéro carte jouable.
     * Ce test rougira le jour où l'un des trois obstacles tombera — c'est-à-dire le jour où la
     * tranche devient écrivable —, ce qui est exactement le signal qu'il doit donner.
     */
    public function test_the_bounded_form_has_three_nodes_and_no_reachable_card(): void
    {
        $carriers = [];

        foreach ($this->playNodes() as [$cardId, $node]) {
            if (PlayEffectShape::nameOf($node) === 'play:self_from_trash') {
                $carriers[$cardId] = true;
            }
        }

        self::assertSame(
            ['ogn-037-298', 'unl-025-219', 'unl-186-219'],
            array_keys($carriers),
            '419.3 — les porteuses de la forme bornée ont bougé : remesurez',
        );

        foreach (array_keys($carriers) as $cardId) {
            self::assertFalse(
                $this->compiler()->compile($cardId)->isExecutable,
                sprintf('%s est devenue exécutable : la tranche 2 de la task-65 est écrivable', $cardId),
            );
        }
    }

    /**
     * **Les TROIS cartes dont l'effet joue `self` depuis le Trash, et ce qui les retient.**
     *
     * C'est l'autre moitié de `#zero-occupant`, et la plus utile : elle nomme, carte par carte, le
     * travail qui débloquerait la tranche. Aucune n'est refusée pour un **rang** — le bornage « la
     * dernière instruction » du ⚖️ n°2 n'a donc jamais eu l'occasion de mordre.
     *
     * `ogn-037-298` est `Immortal Phoenix`, celle que la 383.2.c.1 cite en exemple et que le ⚖️ n°4
     * (« le Trash ÉCOUTE ») visait : elle est retenue par le **sujet** de son déclenchement, un trou
     * de grammaire et non un trou de zone. Ouvrir le Trash aux écoutes n'aurait donc fait écouter
     * personne.
     *
     * **Et depuis la task-71 son refus NOMME ce qui manque** : « *When you kill a unit WITH A
     * SPELL* » n'est plus un `trigger_subject_unknown: unrecorded/any` — la grammaire lit son objet
     * (« *a unit* ») et range « *with a spell* » en `event_qualifier`, donc le motif est
     * `unsupported_trigger_restriction: event_qualifier` et il dit le travail : une charge utile
     * d'événement qui porte ce qui a causé le kill. Le camp du refus a changé, la carte non.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function selfPlaysFromTrash(): iterable
    {
        yield 'Immortal Phoenix' => ['ogn-037-298', 'event_qualifier'];
        yield 'une passive de rejeu' => ['unl-025-219', 'static:optional'];
        // Task-84 : son refus DIT désormais ce qui manque. « *if it **had** 3 [M] or less* » lit la
        // Might d'un objet **lié** — un *look-back* —, et `lastObservedMight` (schéma 1.19) ne peut
        // pas y répondre : `CardInstance::moveTo()` le remet à `null` au changement de zone
        // (124.1 / 709), c'est-à-dire sur la transition même que le `kill` provoque. Ce qui
        // débloquerait la carte est un INSTANTANÉ pris au moment du fait
        // (`ComparisonConditionShape` `#le-look-back-na-pas-de-memoire`).
        yield 'Death from Below' => ['unl-186-219', 'conditional:comparison:stat:might:target_binding'];
    }

    #[DataProvider('selfPlaysFromTrash')]
    public function test_a_self_replay_is_held_by_something_other_than_its_play_node(
        string $cardId,
        string $expected,
    ): void {
        $compilation = $this->compiler()->compile($cardId);

        self::assertFalse($compilation->isExecutable, $cardId);
        self::assertSame($expected, $compilation->detail, $cardId);
        self::assertStringStartsNotWith('play', (string) $compilation->detail, 'le nœud `play` n’est pas atteint');
    }

    /**
     * Tous les nœuds `play` du corpus, avec la carte qui les porte.
     *
     * @return list<array{string, array<string, mixed>}>
     */
    private function playNodes(): array
    {
        $nodes = [];

        foreach (glob(self::CORPUS.'/*.json') ?: [] as $file) {
            $artifact = json_decode((string) file_get_contents($file), true);

            if (!is_array($artifact)) {
                continue;
            }

            $cardId = is_string($artifact['cardId'] ?? null) ? $artifact['cardId'] : basename($file, '.json');

            foreach (self::walk($artifact) as $node) {
                if (($node['effectId'] ?? null) === 'play') {
                    $nodes[] = [$cardId, $node];
                }
            }
        }

        if ($nodes === []) {
            self::markTestSkipped('Les artefacts CardAst sont gitignorés : `make ast-generate` d’abord.');
        }

        return $nodes;
    }

    /**
     * @param array<string, mixed>|list<mixed> $tree
     *
     * @return iterable<array<string, mixed>>
     */
    private static function walk(array $tree): iterable
    {
        foreach ($tree as $value) {
            if (!is_array($value)) {
                continue;
            }

            yield from self::walk($value);
        }

        if (array_is_list($tree)) {
            return;
        }

        /** @var array<string, mixed> $tree */
        yield $tree;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        self::assertInstanceOf(RiftboundEffectCompiler::class, $compiler);

        return $compiler;
    }
}
