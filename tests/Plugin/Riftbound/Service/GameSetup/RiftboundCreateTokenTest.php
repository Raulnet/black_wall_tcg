<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **180-187 — ce que le compilateur fait d'un nœud `create_token`, et ce qu'il REFUSE par son nom.**
 *
 * ```
 * 439.     Creating is the action of putting a new Game Object into a zone.
 * 439.2.b  If a zone is not specified by the effect, the Game Object will be created to the
 *          appropriate zone for its type.
 * 439.2.c  … under the control of the player who controlled the source.
 * 187.     Standard Tokens — la règle écrit leurs caractéristiques.
 * ```
 *
 * Les artefacts sont **synthétiques**, comme dans {@see RiftboundEffectCompilerTest} : ce qui est
 * éprouvé est la FORME que la grammaire écrit, et chaque forme est celle d'une carte réelle du
 * corpus, nommée à côté de son cas. Les chiffres de la tranche (29 = 12 + 6 + 11) sont publiés dans
 * `docs/tasks/task-55-create-token.md` et remesurés par `riftbound:effects:coverage`.
 */
final class RiftboundCreateTokenTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rb-create-token-' . bin2hex(random_bytes(6));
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
     * **187.5 / 184.1 — le Gold compile, et il entre ÉPUISÉ parce que la carte le dit.**
     *
     * La forme est celle des 32 nœuds Gold du corpus (`sfd-069-221`, `Plundering Poro`) : aucune
     * destination — un gear va à la Base par la 359.2.d —, aucune Might (150.4), et
     * `entersReady: false` que **trente** de ces cartes impriment en toutes lettres.
     *
     * L'identité vient du corpus (`sfd-t03`) et les statistiques de la règle : c'est l'appariement
     * que {@see RiftboundTokenIdentityTest} tient de l'autre côté.
     */
    public function test_a_gold_token_compiles_to_a_create_object_step(): void
    {
        $this->artifact('gold', [$this->spellEffect($this->createToken(['gear'], 'Gold', null))]);

        $effect = $this->compiler()->compile('gold')->effect;

        self::assertNotNull($effect);
        $step = $effect->steps[0];
        self::assertSame(ExecutableEffect::CreateObject, $step->effect, 'rule 439');
        self::assertNotNull($step->token);
        self::assertSame('sfd-t03', $step->token->cardId, '187.5 — l’identité vient du corpus');
        self::assertFalse($step->token->entersReady, '184.1 — la carte imprime « exhausted »');
    }

    /**
     * **187.7 — le Bird compile AVEC son `[Deflect]`, et c'est le mot-clef qui décide.**
     *
     * La 185.2.d fait suivre à un token « *all rules for their type* », donc un mot-clef accordé par
     * la 187 pose la MÊME question qu'un mot-clef imprimé — et le contrôle passe par la liste fermée
     * de ceux que le moteur sait appliquer, jamais par un littéral tenu ici
     * (`RiftboundEffectCompiler` `#le-mot-clef-est-la-meme-question`). `[Deflect]` a un lecteur
     * depuis la task-42, donc il passe.
     */
    public function test_a_bird_token_compiles_because_deflect_has_a_reader(): void
    {
        $node = $this->createToken(['unit'], 'Bird', 1, ['deflect']);
        $node['destination'] = ['zoneId' => 'base', 'owner' => ['role' => 'controller']];
        $this->artifact('bird', [$this->spellEffect($node)]);

        $effect = $this->compiler()->compile('bird')->effect;

        self::assertSame('unl-t02', $effect?->steps[0]->token?->cardId, 'rule 187.7');
    }

    /**
     * **⚠️ LE SPRITE ÉTAIT REFUSÉ ET IL ENTRE — `[Temporary]` (816) a un lecteur depuis la
     * task-57**, et ce test est retourné plutôt que retiré.
     *
     * Il s'appelait `test_a_sprite_is_refused_by_the_keyword_nobody_applies` et affirmait le
     * contraire, sous un motif qui a cessé d'être vrai : `TriggeredKeyword` est la cinquième
     * famille de `GrantableKeywords`, donc le **même** contrôle qui laissait passer `[Deflect]`
     * laisse passer `[Temporary]`. Le refus tombe parce qu'un lecteur existe
     * (`KeywordsResolver::has()`), jamais parce qu'on aurait relâché le contrôle.
     *
     * **La crainte que l'ancienne rédaction portait est ce que la task LÈVE** : « *créer un Sprite
     * sans son `[Temporary]` poserait sur le Board une unité de 3 Might **permanente*** ». Elle ne
     * l'est plus — le token porte le mot-clef (`CreateToken` `#les-mots-clefs-du-token`) et la
     * 816.1.b le tue au Beginning Phase suivant de son contrôleur.
     */
    public function test_a_sprite_compiles_and_carries_its_temporary(): void
    {
        $node = $this->createToken(['unit'], 'Sprite', 3, ['temporary']);
        $node['destination'] = ['zoneId' => 'base', 'owner' => ['role' => 'controller']];
        $this->artifact('sprite', [$this->spellEffect($node)]);

        $token = $this->compiler()->compile('sprite')->effect?->steps[0]->token;

        self::assertNotNull($token, 'rule 187.7');
        self::assertSame(
            [TriggeredKeyword::Temporary],
            $token->grantedKeywords,
            'rule 184.3: the effect grants them, the token card prints nothing',
        );
    }

    /**
     * **Chaque forme hors périmètre est refusée PAR SON NOM**, et le nom dit le travail qui la
     * rouvrirait.
     *
     * | Forme | Ce qu'il faudrait |
     * |---|---|
     * | une **copie** (185.3.a.2) | copier les caractéristiques d'un autre objet |
     * | un `battlefield` créé (107.2) | une **zone** de plus sur le Board, pas un objet à la Base |
     * | « *only if there is no …* » | une condition d'existence évaluée au rang de l'instruction |
     * | aucun `tag` | un nom, sans quoi rien ne s'apparie |
     * | aucune carte du corpus (187) | une carte token, pas une ligne de code |
     * | une destination CHOISIE (439.2.b.1) | une attente que rien ne sert |
     * | une destination liée à une Location | résoudre la Location de la source |
     *
     *
     * @param array<string, mixed> $node
     */
    #[DataProvider('namedRefusals')]
    public function test_a_form_outside_the_perimeter_is_refused_by_its_name(array $node, string $detail): void
    {
        $this->artifact('outside', [$this->spellEffect($node)]);

        $this->assertRefused('outside', EffectCompilationRefusal::UnsupportedNode, $detail);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function namedRefusals(): iterable
    {
        $base = static function (array $types, string $name, ?int $might): array {
            return [
                'kind' => 'create_token',
                'bindingId' => null,
                'token' => [
                    'cardTypeIds' => $types,
                    'tags' => [$name],
                    'might' => $might,
                    'domains' => [],
                    'entersReady' => false,
                    'grantedKeywordIds' => [],
                ],
                'copySource' => null,
                'destination' => ['zoneId' => 'base', 'owner' => ['role' => 'controller']],
            ];
        };

        $copy = $base(['unit'], 'Reflection', null);
        $copy['copySource'] = ['determiner' => 'a', 'filter' => []];
        yield 'une copie (185.3.a.2)' => [$copy, 'create_token:copy'];

        $battlefield = $base(['battlefield'], 'Baron Pit', null);
        $battlefield['destination'] = ['zoneId' => 'board', 'owner' => null];
        yield 'un battlefield créé (107.2)' => [$battlefield, 'create_token:battlefield'];

        $conditional = $base(['unit'], 'Recruit', 1);
        $conditional['onlyIfAbsent'] = ['determiner' => 'a', 'filter' => []];
        yield 'une condition d’existence' => [$conditional, 'create_token:only_if_absent'];

        $unnamed = $base(['unit'], 'Recruit', 1);
        $unnamed['token']['tags'] = [];
        yield 'aucun nom' => [$unnamed, 'create_token:unnamed'];

        yield 'aucune carte du corpus (187)'
            => [$base(['unit'], 'Mech', 3), 'create_token:no_corpus_card:Mech'];

        $choice = $base(['unit'], 'Recruit', 1);
        $choice['destination'] = null;
        yield 'une destination CHOISIE (439.2.b.1)' => [$choice, 'create_token:destination:choice'];

        $here = $base(['unit'], 'Recruit', 1);
        $here['destination'] = ['zoneId' => 'battlefield', 'owner' => ['role' => 'controller']];
        yield 'une destination liée à une Location'
            => [$here, 'create_token:destination:battlefield'];

        $foreign = $base(['unit'], 'Recruit', 1);
        $foreign['destination'] = ['zoneId' => 'base', 'owner' => ['role' => 'opponent']];
        yield 'la Base de quelqu’un d’autre (439.2.c)'
            => [$foreign, 'create_token:destination:base:owner:opponent'];
    }

    /**
     * **⚠️ LE GOLD EST CRÉÉ ALORS QUE SA PROPRE CARTE NE COMPILE PAS — daté, et c'est le côté sûr.**
     *
     * `sfd-t03` imprime « *Kill this, [Exhaust]: [Reaction] — [Add] {rainbow}* », c'est-à-dire un
     * coût non standard sur une carte **plus** un `add_resource` à Power universel (163.2.b), dont
     * aucun n'a de chemin dans ce moteur. Le token posé sur le Board porte donc une capacité inerte.
     *
     * **C'est le précédent de `[Hidden]` (811.3) et d'Ambessa** : le moteur applique **moins** que
     * la carte, ce qui est sûr, là où refuser la création ferait disparaître un objet que la 439
     * ordonne de poser. Le jour où cette activation compilera, ce test rougira — et ce sera la
     * bonne nouvelle.
     */
    public function test_the_gold_token_card_is_itself_refused_and_the_token_is_created_anyway(): void
    {
        $this->artifact('gold', [$this->spellEffect($this->createToken(['gear'], 'Gold', null))]);

        self::assertSame(
            'sfd-t03',
            $this->compiler()->compile('gold')->effect?->steps[0]->token?->cardId,
            'le token est créé',
        );

        $goldItself = (new RiftboundEffectCompiler(
            new RiftboundCardAstReader(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst'),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            $this->tokens(),
            new DeclaredCharacteristics(),
        ))->compile('sfd-t03');

        self::assertFalse(
            $goldItself->isExecutable,
            'daté : la carte Gold est elle-même refusée (429.1 / 357.2), et le token est posé quand même',
        );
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

    /**
     * @param list<string> $types
     * @param list<string> $granted
     *
     * @return array<string, mixed>
     */
    private function createToken(array $types, string $name, ?int $might, array $granted = []): array
    {
        return [
            'kind' => 'create_token',
            'bindingId' => null,
            'token' => [
                'cardTypeIds' => $types,
                'tags' => [$name],
                'might' => $might,
                'domains' => [],
                'entersReady' => false,
                'grantedKeywordIds' => $granted,
            ],
            'copySource' => null,
            'destination' => null,
        ];
    }

    private function assertRefused(string $cardId, EffectCompilationRefusal $refusal, string $detail): void
    {
        $compilation = $this->compiler()->compile($cardId);

        self::assertFalse($compilation->isExecutable, $cardId);
        self::assertSame($refusal, $compilation->refusal, $cardId);
        self::assertSame($detail, $compilation->detail, $cardId);
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return new RiftboundEffectCompiler(
            new RiftboundCardAstReader($this->dir),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            $this->tokens(),
            new DeclaredCharacteristics(),
        );
    }

    private function tokens(): RiftboundTokenIdentity
    {
        return new RiftboundTokenIdentity(
            __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json',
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
