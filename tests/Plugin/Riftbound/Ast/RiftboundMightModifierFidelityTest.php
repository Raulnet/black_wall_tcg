<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use PHPUnit\Framework\TestCase;

/**
 * Les modificateurs de Might dont le texte imprimé porte une **échelle** ou une **condition**
 * que l'artefact ne porte pas — la liste complète, et elle doit rester celle-ci.
 *
 * **Ce garde existe parce que l'étape 9 s'est révélée fausse en se mesurant.** Elle avait été
 * cadrée sur « `condition` est `null` sur les 204 nœuds du corpus », ce qui était vrai et ne
 * voulait rien dire : la condition d'une capacité statique vit sur **l'ability**, pas sur le
 * nœud modifier qu'elle gouverne. Au bon niveau, 41 statiques portent leur condition, 125
 * autres capacités sont gardées par un déclencheur, un coût ou une résolution, et la famille
 * « pour chaque » est déjà écrite en `binary` / `count` / `stat_ref` — `Kayle, Justified`
 * comprise, dont [`limits.md`](../../../../src/Plugin/Riftbound/document/deck-analyse/limits.md#empower)
 * décrivait encore le défaut comme actuel.
 *
 * Il reste **trois cartes**, et le tarif de `docs/CARDAST.md` dit qu'un site à trois cartes
 * peut rester. Ce qu'il ne peut pas, c'est rester **silencieux** : aucune des trois ne laisse
 * de `_unparsedContext`, de diagnostic ni d'entrée au journal, si bien que l'artefact affirme
 * tranquillement quelque chose de faux. `Crimson Pigeons` a « +2 Might **while I'm attacking
 * with another unit** » et son artefact écrit un +2 permanent inconditionnel : la carte est à
 * +0 la plupart du temps.
 *
 * **La liste est comparée en entier, jamais carte par carte.** Une quatrième arrivée avec une
 * extension est couverte sans que personne y pense, et une correction de grammaire qui en
 * répare une fait rougir ce fichier — ce qui est le signal recherché, pas une gêne : c'est le
 * moment de retirer la carte d'ici et de la retirer de `limits.md`.
 *
 * Les artefacts sont gitignorés : sans eux le test **skippe** plutôt que d'échouer, comme
 * `RiftboundUnlimitedCopiesTest` et `CardAstSchemaContractTest`. Un run vert sur un clone frais
 * ne signifie donc pas que ce garde a tourné.
 */
final class RiftboundMightModifierFidelityTest extends TestCase
{
    private const CARDS = '/src/Plugin/Riftbound/Resources/Cards/cards.normalized.json';
    private const ARTIFACTS = '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /**
     * La **condition** perdue — une statique nue dont la phrase la portait pourtant.
     *
     * - `unl-154-219` `Crimson Pigeons` — « +2 Might **while I'm attacking with another
     *   unit** » : la condition est consommée sans être écrite nulle part, et la carte est à
     *   +0 la plupart du temps.
     * - `ven-018-166` `Rage Amplifier` — « Your units have +1. **If I'm [Empowered]**, they
     *   have +2 **instead** » : deux statiques inconditionnelles cohabitent, donc l'artefact
     *   promet +3 là où la carte donne +1, ou +2 une fois le coût payé. Le mot qui manque
     *   est « instead ».
     */
    private const UNGUARDED = ['unl-154-219', 'ven-018-166'];

    /**
     * L'**échelle** perdue — « pour chaque » rendu par une constante.
     *
     * - `unl-046-219` `Friendship` — « +1 Might this turn **for each of the following tags** ».
     *   Seule de sa famille : `Spiderling`, `Kayle`, `Ornn`, `Sett`, `Petal Pixie`, `Illaoi` et
     *   `Against the Odds` sont écrites en `binary`, `Dr. Mundo` en `count`, `Draven` en
     *   `stat_ref`. La grammaire sait donc l'exprimer, et ne le fait pas ici.
     */
    private const LOST_SCALE = ['unl-046-219'];

    /**
     * Deux défauts, deux listes, et les séparer n'est pas une commodité.
     *
     * Une première version de ce garde les cherchait d'un seul prédicat et n'en trouvait que
     * deux sur trois : `Friendship` est un `spell_effect`, donc gardé par sa propre
     * résolution — sa condition n'est pas perdue, son **échelle** l'est. Les deux défauts ne
     * se réparent pas au même endroit de la grammaire et ne se comptent pas ensemble.
     */
    public function test_the_unguarded_might_conditions_are_exactly_the_two_known_ones(): void
    {
        $found = $this->scan(fn (array $a, string $t): bool => $this->hasUnguardedCondition($a, $t));
        if ($found === null) {
            self::markTestSkipped('Aucun artefact CardAst — lancer `riftbound:ast:generate`.');
        }

        self::assertSame(
            self::UNGUARDED,
            $found,
            "La liste des conditions de Might perdues a changé.\n"
            . "Une en moins : la grammaire en a réparé une — retirer l'id d'ici et de "
            . "limits.md#might-infidele.\n"
            . "Une en plus : une forme nouvelle passe à travers.",
        );
    }

    public function test_the_lost_might_scales_are_exactly_the_one_known_one(): void
    {
        $found = $this->scan(fn (array $a, string $t): bool => $this->hasLostScale($a, $t));
        if ($found === null) {
            self::markTestSkipped('Aucun artefact CardAst — lancer `riftbound:ast:generate`.');
        }

        self::assertSame(self::LOST_SCALE, $found, 'La liste des échelles de Might perdues a changé.');
    }

    /**
     * Une **condition** est perdue quand une statique n'en porte aucune, que son montant est
     * une constante, et que la phrase imprimée dit « while » ou « instead ».
     *
     * Les trois comptent ensemble : une constante gardée par un déclencheur est juste
     * (`when I attack, give…`), et une phrase sans marqueur ne promet rien de plus.
     */
    private function hasUnguardedCondition(array $ability, string $text): bool
    {
        if (preg_match('/\bwhile\b|\binstead\b/i', $text) !== 1) {
            return false;
        }

        // Seule une statique est nue : un déclencheur, un coût ou une résolution de sort
        // portent leur propre garde, et le modificateur ne prétend pas s'appliquer en continu.
        if (($ability['kind'] ?? null) !== 'static' || ($ability['condition'] ?? null) !== null) {
            return false;
        }

        return $this->hasConstantMight($ability);
    }

    /**
     * Une **échelle** est perdue quand la ligne qui parle de Might dit « for each » et que le
     * montant est malgré tout une constante. La ligne, pas la carte : un « for each » ailleurs
     * dans le texte ne dit rien du modificateur.
     */
    private function hasLostScale(array $ability, string $text): bool
    {
        $promises = false;
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            if (stripos($line, 'for each') !== false && stripos($line, 'ight') !== false) {
                $promises = true;

                break;
            }
        }

        return $promises && $this->hasConstantMight($ability);
    }

    private function hasConstantMight(array $ability): bool
    {
        foreach ($this->mightModifiers($ability) as $modifier) {
            $amount = $modifier['amount'] ?? null;
            if (\is_array($amount) && ($amount['kind'] ?? null) === 'constant') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param callable(array<array-key, mixed>, string): bool $matches
     *
     * @return list<string>|null null quand les artefacts ne sont pas générés
     */
    private function scan(callable $matches): ?array
    {
        $directory = \dirname(__DIR__, 4) . self::ARTIFACTS;
        $files = is_dir($directory) ? glob($directory . '/*.json') : [];
        if ($files === false || $files === []) {
            return null;
        }

        $texts = $this->printedTexts();
        $found = [];
        foreach ($files as $file) {
            $artifact = json_decode((string) file_get_contents($file), true);
            if (!\is_array($artifact)) {
                continue;
            }

            $cardId = (string) ($artifact['cardId'] ?? '');
            $text = $texts[$cardId] ?? '';
            foreach ($artifact['abilities'] ?? [] as $ability) {
                if (\is_array($ability) && $matches($ability, $text)) {
                    $found[] = $cardId;

                    break;
                }
            }
        }

        $found = array_values(array_unique($found));
        sort($found);

        return $found;
    }

    /**
     * @param array<array-key, mixed> $ability
     */
    private function isUnguardedConstantMight(array $ability): bool
    {
        // Seule une statique est nue : un déclencheur, un coût ou une résolution de sort
        // portent leur propre garde, et le modificateur ne prétend pas s'appliquer en continu.
        if (($ability['kind'] ?? null) !== 'static' || ($ability['condition'] ?? null) !== null) {
            return false;
        }

        foreach ($this->mightModifiers($ability) as $modifier) {
            $amount = $modifier['amount'] ?? null;
            if (\is_array($amount) && ($amount['kind'] ?? null) === 'constant') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<array-key, mixed> $node
     *
     * @return iterable<array<array-key, mixed>>
     */
    private function mightModifiers(array $node): iterable
    {
        if (\in_array($node['operation'] ?? null, ['increase', 'decrease'], true)
            && ($node['attribute'] ?? null) === 'might') {
            yield $node;
        }

        foreach ($node as $child) {
            if (\is_array($child)) {
                yield from $this->mightModifiers($child);
            }
        }
    }

    /**
     * @return array<string, string> id de carte => texte de règles imprimé
     */
    private function printedTexts(): array
    {
        $payload = json_decode((string) file_get_contents(\dirname(__DIR__, 4) . self::CARDS), true);
        \assert(\is_array($payload));

        $texts = [];
        foreach ($payload as $card) {
            if (!\is_array($card)) {
                continue;
            }

            $rules = \is_array($card['rules'] ?? null) ? $card['rules'] : [];
            $texts[(string) ($card['id'] ?? '')] = (string) ($rules['text'] ?? '');
        }

        return $texts;
    }
}
