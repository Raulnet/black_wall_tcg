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
 * de `_unparsedContext` ni de diagnostic, si bien que l'artefact affirme tranquillement
 * quelque chose de faux. `Crimson Pigeons` a « +2 Might **while I'm attacking with another
 * unit** » et son artefact écrit un +2 permanent inconditionnel : la carte est à +0 la plupart
 * du temps.
 *
 * > **⚠️ « ni d'entrée au journal » a CESSÉ D'ÊTRE VRAI le 2026-08-25 (task-27), et c'est le
 * > reproche de ce docblock qui a été entendu.** Le site `ModifierGrantParser::trailingClause`
 * > tarife désormais exactement cette perte — une queue de phrase consommée après le montant
 * > sans être représentée — et **deux des trois cartes de ce fichier y figurent** :
 * > `Crimson Pigeons` (« *while i'm attacking with another unit* ») et `Friendship` (« *for
 * > each of the following tags…* »). La troisième, `Rage Amplifier`, n'y est pas : son
 * > « *instead* » est une SECONDE statique et non une queue de grant, donc elle se perd
 * > ailleurs. Les listes ci-dessous ne bougent pas d'un identifiant — tarifer une perte n'est
 * > pas la réparer, et c'est précisément la distinction que `docs/CARDAST.md` §3 pose.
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
     * L'**échelle** perdue — « pour chaque » rendu par une constante. **VIDE depuis la task-58.**
     *
     * - `unl-046-219` `Friendship` — « +1 Might this turn **for each of the following tags** » —
     *   était la seule de sa famille : `Spiderling`, `Kayle`, `Ornn`, `Sett`, `Petal Pixie`,
     *   `Illaoi` et `Against the Odds` sont écrites en `binary`, `Dr. Mundo` en `count`,
     *   `Draven` en `stat_ref`. La grammaire savait donc l'exprimer, et ne le faisait pas ici.
     *
     * **Réparée par la T1 de la task-58** (2026-09-03) : `ModifierGrantParser::
     * matchTagCoverageScale()` rend la clause à un `tag_coverage_count`, le nœud que le schéma
     * porte depuis la **2.124** pour `Daisy!` (unl-196-219) — dont le texte écrit ce même
     * « *for each of the following tags among your units* » sur une réduction de coût. Deux
     * sites, un idiome, une sorte de nœud, et **aucun schéma ne monte**.
     *
     * **La liste vide est le garde, pas son absence** : une échelle perdue d'une SIXIÈME forme
     * ferait rougir ce test au premier artefact qui la porte, ce qu'un test supprimé ne ferait
     * plus. C'est la stance de `HERE_BOUND`, qui garde ses cinq identifiants réparés.
     *
     * @var list<string>
     */
    private const LOST_SCALE = [];

    /**
     * Le **lieu** rendu — « *Other friendly units have +1 [M] **here*** », la cinquième famille
     * de ce fichier et la seule qui perdait dans l'autre sens.
     *
     * Les quatre `Darius, Executioner` et `Garen, Commander` écrivaient `zone: null` avec un
     * filtre nu, c'est-à-dire un bonus **GLOBAL** là où la carte le borne à une Location : le
     * moteur y appliquerait **PLUS** que la carte, quand les trois cartes ci-dessus lui en font
     * appliquer **MOINS**. C'est ce que `.agent/mesures.md#trailing-clause-tarife` nomme comme la
     * trouvaille du site — « *un site peut tarifer des pertes de sens OPPOSÉ* » — et c'est
     * pourquoi elles ne pouvaient pas entrer dans les deux listes ci-dessus.
     *
     * Réparé par la task-43 tranche 1 : le « here » postposé au montant est retiré de la queue
     * et rendu à la CIBLE, sous le prédicat `is_at_my_battlefield` que le corpus porte déjà sur
     * 102 artefacts et que le moteur lit depuis la task-40 tranche 3.
     */
    private const HERE_BOUND = ['ogn-243-298', 'ogn-243a-298', 'ogs-013-024', 'sfd-236-221', 'sfd-236-star-221'];

    /**
     * Le prédicat de TEXTE qui définit la famille, et la position du mot est tout.
     *
     * « *units **here** have +1 [M]* » (postnominal) est lu depuis toujours par
     * `TargetPhraseParser` ; « *units have +1 [M] **here*** » (postposé au montant) tombait
     * après la cible déjà consommée, donc dans la queue du grant, où rien ne le lisait. Les
     * deux phrases disent la même chose et se perdaient à deux endroits différents — d'où un
     * motif ancré sur le symbole plutôt que sur le mot seul : `here` nu remonte **67** lignes
     * du corpus, dont 62 que la grammaire honorait déjà.
     */
    private const HERE_AFTER_THE_AMOUNT = '/:rb_might:\s*here\b/i';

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

        self::assertSame(
            self::LOST_SCALE,
            $found,
            "La liste des échelles de Might perdues a changé.\n"
            . "Elle est VIDE depuis la task-58 : une entrée qui revient est une régression de "
            . "`ModifierGrantParser::matchTagCoverageScale()`, une entrée NOUVELLE est une "
            . "sixième forme de « pour chaque » que la grammaire aplatit en constante.",
        );
    }

    /**
     * La **quatrième** carte de cette famille, celle qui en est SORTIE (task-27, 2026-08-25).
     *
     * `En Garde` (ogn-046-298) lit « *Give a friendly unit +1 [M] this turn, **then an
     * additional +1 [M] this turn if it is the only unit you control there*** » et son artefact
     * ne portait que le premier `+1` — zéro diagnostic, `_unparsedContext` vide, les trois
     * rapports muets. Elle appartenait donc à ce fichier par sa nature ; elle n'y entre pas,
     * parce que la même tranche qui l'a tarifée l'a réparée.
     *
     * **Ce test affirme les DEUX moitiés du lien, et pas seulement le compte des pas.** Un
     * `sequence` à deux entrées serait satisfait par deux `+1` sans rapport l'un avec l'autre ;
     * ce que la 359.3.e.14 impose est que la seconde instruction DÉSIGNE l'objet de la
     * première (« *it* »), et la 740.2.a que la condition porte sur le lieu de CE même objet
     * (« *there* »). Les trois références sont donc comparées au `bindingId` du premier pas
     * plutôt qu'à un littéral : un identifiant recopié à la main passerait un test qui ne
     * vérifierait rien (`docs/CARDAST.md` §4, corollaire pour les tests).
     */
    public function test_en_garde_carries_its_second_linked_instruction(): void
    {
        $directory = \dirname(__DIR__, 4) . self::ARTIFACTS;
        $file = $directory . '/ogn-046-298.json';
        if (!is_file($file)) {
            self::markTestSkipped('Aucun artefact CardAst — lancer `riftbound:ast:generate`.');
        }

        $artifact = json_decode((string) file_get_contents($file), true);
        self::assertIsArray($artifact);

        $effect = null;
        foreach ($artifact['abilities'] ?? [] as $ability) {
            if (\is_array($ability) && ($ability['kind'] ?? null) === 'spell_effect') {
                $effect = $ability['effect'] ?? null;
            }
        }

        self::assertIsArray($effect);
        self::assertSame('sequence', $effect['kind'] ?? null, "Les deux instructions d'En Garde ne sont plus une séquence.");
        self::assertCount(2, $effect['steps'] ?? [], 'En Garde a perdu (ou gagné) une instruction.');

        [$first, $second] = $effect['steps'];

        // Le premier `+1` doit être NOMMABLE, sinon « it » et « there » n'ont pas d'antécédent.
        $binding = $first['target']['bindingId'] ?? null;
        self::assertIsString($binding);
        self::assertNotSame('', $binding);
        self::assertSame('modifier', $first['kind'] ?? null);
        self::assertSame(1, $first['amount']['amount'] ?? null);

        self::assertSame('conditional', $second['kind'] ?? null);
        // `array_key_exists` et non `?? null` : une référence pendante EST un null, donc la
        // forme coalescente ne distingue pas « la clef vaut null » de « la clef est absente »
        // — et c'est exactement ce qu'on veut séparer ici (`docs/CARDAST.md` §6).
        self::assertArrayHasKey('else', $second, '`else` est REQUIS par le schéma, même à null.');
        self::assertNull($second['else'], "La carte ne dit rien du cas contraire : `else` vaut null.");

        // « it » — la seconde instruction porte sur l'unité que la première a buffée (359.3.e.14).
        self::assertSame(1, $second['then']['amount']['amount'] ?? null);
        self::assertSame($binding, $second['then']['target']['reference']['targetBindingId'] ?? null);

        // « the only unit you control » — aucune AUTRE unité amie (740.2.a).
        $condition = $second['condition'] ?? [];
        self::assertSame('existence', $condition['kind'] ?? null);
        self::assertTrue($condition['negated'] ?? false, 'La condition doit être NIÉE : « seule » veut dire « aucune autre ».');
        self::assertSame('friendly', $condition['target']['filter']['controller'] ?? null);
        self::assertSame($binding, $condition['target']['filter']['excludes']['targetBindingId'] ?? null);

        // « there » — au lieu qu'occupe cette unité-là, et non un battlefield que la phrase
        // aurait nommé : `location_of_binding`, l'idiome d'`Heroic Charge` pour « at its location ».
        $location = $condition['target']['zone']['location']['reference'] ?? [];
        self::assertSame('location_of_binding', $location['role'] ?? null);
        self::assertSame($binding, $location['targetBindingId'] ?? null);
    }

    /**
     * Le « here » postposé au montant borne le grant au lieu de la SOURCE — les deux bouts.
     *
     * **Les deux moitiés sont affirmées séparément, et c'est ce qui rend le garde utile.** La
     * première dérive la population du TEXTE imprimé : si une extension ajoute une sixième
     * carte qui écrit « *+1 [M] here* », elle rougit ici avant que personne n'y pense. La
     * seconde lit l'ARTEFACT de chacune : si la grammaire cesse de retirer la queue, le
     * prédicat disparaît et elle rougit aussi. Une seule des deux laisserait passer l'autre
     * défaut — une liste tenue à la main ne voit pas arriver une carte, une valeur affirmée
     * sans sa population ne voit pas qu'il en manque une.
     *
     * **`is_at_my_battlefield` et non un `zone`, et le choix est mesuré.** Le schéma définit ce
     * prédicat mot pour mot comme « *shares the SAME battlefield location as the ability's own
     * source* », `TargetPhraseParser` y envoie déjà tout « here » postnominal, et le moteur le
     * lit (`.agent/mesures.md#ici-lit-une-location`, où la 141.1.a.1 lui fait lire une Location
     * — Battlefield ou Base). La forme `location_of_binding` que le cadrage annonçait dit autre
     * chose : « *là où CET objet-là est* », et demande un binding que la source d'une `static`
     * n'a pas.
     */
    public function test_the_postposed_here_binds_the_grant_to_the_source_location(): void
    {
        $texts = $this->printedTexts();

        $promised = [];
        foreach ($texts as $cardId => $text) {
            if ($cardId !== '' && preg_match(self::HERE_AFTER_THE_AMOUNT, $text) === 1) {
                $promised[] = $cardId;
            }
        }
        sort($promised);

        self::assertSame(
            self::HERE_BOUND,
            $promised,
            "La famille « +N [M] here » a changé de taille.\n"
            . "Une en plus : une extension écrit la forme — vérifier que son artefact la porte.\n"
            . "Une en moins : le corpus a perdu une carte, retirer l'id d'ici.",
        );

        $directory = \dirname(__DIR__, 4) . self::ARTIFACTS;
        if (!is_dir($directory) || glob($directory . '/*.json') === []) {
            self::markTestSkipped('Aucun artefact CardAst — lancer `riftbound:ast:generate`.');
        }

        foreach (self::HERE_BOUND as $cardId) {
            $file = $directory . '/' . $cardId . '.json';
            self::assertFileExists($file);

            $artifact = json_decode((string) file_get_contents($file), true);
            self::assertIsArray($artifact);

            $bound = false;
            foreach ($this->mightModifiers($artifact['abilities'] ?? []) as $modifier) {
                $conditions = $modifier['target']['filter']['namedConditions'] ?? null;
                if (\is_array($conditions) && \in_array('is_at_my_battlefield', $conditions, true)) {
                    $bound = true;

                    break;
                }
            }

            self::assertTrue(
                $bound,
                $cardId . ' : le « here » du grant est reperdu — le bonus redevient GLOBAL, '
                . 'donc le moteur applique PLUS que la carte.',
            );
        }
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
