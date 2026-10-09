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
 * 440.     Creating is the action of putting a new Game Object into a zone.
 * 440.2.b  If a zone is not specified by the effect, the Game Object will be created to the
 *          appropriate zone for its type.
 * 440.2.c  … under the control of the player who controlled the source.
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
        self::assertSame(ExecutableEffect::CreateObject, $step->effect, 'rule 440');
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
     * **440.2.b.1 / 359.3.f.1 — les DEUX destinations écrites par la task-96, et ce qui les
     * distingue est un drapeau chacune.**
     *
     * ```
     * 440.2.b.1. Permanents will be Created at any location on the Board that they can be played to.
     * 359.3.f.1. "Here" refers to the Location of the source of the effect.
     * ```
     *
     * Les deux formes sont celles de cartes réelles — `Recruit the Vanguard` (`ogs-015-024`) pour
     * la première, `Faithful Manufactor` (`ogn-211-298`) pour la seconde — et **elles sont
     * exclusives** : `EffectStep` `#deux-effets-une-question` refuse un pas qui porterait les deux.
     */
    public function test_the_two_written_destinations_compile(): void
    {
        $chosen = $this->createToken(['unit'], 'Recruit', 1);
        $chosen['destination'] = null;
        $this->artifact('chosen', [$this->spellEffect($chosen)]);

        $step = $this->compiler()->compile('chosen')->effect?->steps[0];

        self::assertNotNull($step);
        self::assertTrue($step->choosesLocation, '440.2.b.1 — la case est une question');
        self::assertFalse($step->derivesDestinationFromSource());

        $here = $this->createToken(['unit'], 'Recruit', 1);
        $here['destination'] = [
            'zoneId' => 'battlefield',
            'owner' => null,
            'location' => [
                'bindingId' => null,
                'determiner' => 'self',
                'quantity' => null,
                'filter' => [],
                'zone' => null,
                'reference' => ['role' => 'self'],
            ],
        ];
        $this->artifact('here', [$this->spellEffect($here)]);

        $step = $this->compiler()->compile('here')->effect?->steps[0];

        self::assertNotNull($step);
        self::assertFalse($step->choosesLocation, '359.3.f.1 — la carte a écrit où');
        self::assertTrue($step->derivesDestinationFromSource());
    }

    /**
     * **359.2.d — un Gear non-Unit n'a AUCUNE question, et c'est la même absence de destination.**
     *
     * Le pendant du premier cas ci-dessus : `destination: null` dit deux choses selon le TYPE
     * (`RiftboundEffectCompiler` `#ou-le-token-arrive`), et c'est la seule subtilité de la lecture.
     */
    public function test_a_gear_token_is_never_asked_where_it_enters(): void
    {
        $gear = $this->createToken(['gear'], 'Gold', null);
        $gear['destination'] = null;
        $this->artifact('gear', [$this->spellEffect($gear)]);

        $step = $this->compiler()->compile('gear')->effect?->steps[0];

        self::assertNotNull($step);
        self::assertFalse($step->choosesLocation, '359.2.d — la Base, et rien à demander');
        self::assertFalse($step->derivesDestinationFromSource());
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
     * | un Battlefield qui n'est pas « *here* » | une table qui rende un LIEU et non un rang de pas |
     * | un Gear non-Unit à un Battlefield (359.2.d) | rien : la règle le met à la Base, zéro occupant |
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

        // 142 (task-123) — une unité dont ni la carte ni la 187 ne disent la Might. La Reflection en a
        // été l'occupant jusqu'à la task-181 : la 187.6 lui donne 0, que le compilateur lit désormais
        // (`RiftboundTokenIdentity` `#la-might-de-la-regle`). Zéro occupant au corpus.
        yield 'une unité sans Might (142)'
            => [$base(['unit'], 'Spirit', null), 'create_token:undescribed_might:Spirit'];

        $typeless = $base(['unit'], 'Mech', 3);
        $typeless['token']['cardTypeIds'] = [];
        yield 'aucune classification (150)' => [$typeless, 'create_token:undescribed_types:Mech'];

        // 150.2 — un tag qui SUIT le nom doit être reconnu ; le slugifier sans le reconnaître
        // ferait une population vide, sans erreur et sans trace. Zéro occupant au corpus.
        $unknownTag = $base(['unit'], 'Mech', 3);
        $unknownTag['token']['tags'] = ['Mech', 'Zaunite Poro'];
        yield 'un tag hors dictionnaire (150.2)' => [$unknownTag, 'create_token:unknown_tag:Zaunite Poro'];

        // 440.2.b.1 / 359.3.f.1 — la destination CHOISIE et la destination « *here* » sont écrites
        // depuis la task-96 : elles ont quitté cette liste et sont éprouvées par
        // `test_the_two_written_destinations_compile()`.

        $named = $base(['unit'], 'Recruit', 1);
        $named['destination'] = [
            'zoneId' => 'battlefield',
            'owner' => null,
            'location' => [
                'bindingId' => null,
                'determiner' => 'a',
                'quantity' => null,
                'filter' => [],
                'zone' => null,
                'reference' => null,
            ],
        ];
        yield 'un Battlefield qui n’est pas « here » (359.3.f.1)'
            => [$named, 'create_token:destination:battlefield:none'];

        $gearHere = $base(['gear'], 'Gold', null);
        $gearHere['destination'] = [
            'zoneId' => 'battlefield',
            'owner' => null,
            'location' => [
                'bindingId' => null,
                'determiner' => 'self',
                'quantity' => null,
                'filter' => [],
                'zone' => null,
                'reference' => ['role' => 'self'],
            ],
        ];
        yield 'un Gear non-Unit à un Battlefield (359.2.d)'
            => [$gearHere, 'create_token:destination:battlefield:non_unit'];

        $foreign = $base(['unit'], 'Recruit', 1);
        $foreign['destination'] = ['zoneId' => 'base', 'owner' => ['role' => 'opponent']];
        yield 'la Base de quelqu’un d’autre (440.2.c)'
            => [$foreign, 'create_token:destination:base:owner:opponent'];
    }

    /**
     * **⚠️ LE GOLD EST CRÉÉ, ET SA PROPRE CARTE COMPILE DEPUIS LA TASK-112 — ce test a rougi, et
     * c'était la bonne nouvelle qu'il annonçait.**
     *
     * `sfd-t03` imprime « *Kill this, [Exhaust]: [Reaction] — [Add] {rainbow}* », c'est-à-dire un
     * coût non standard sur une carte **plus** un `add_resource` à Power **universel** (163.2.b).
     * Le premier a son chemin depuis la task-102 (`ActivationCost::Kill`, 429), le second depuis le
     * schéma 1.47 : le pool porte une colonne `universal` et le crédit a enfin où atterrir. Le token
     * posé sur le Board porte donc une capacité **vivante**, là où il portait une capacité inerte.
     *
     * **Ce que le test tient n'a pas changé de nature** : les deux moitiés du fait restent
     * mesurées côte à côte — la création (440) d'un côté, ce que la carte créée sait faire de
     * l'autre —, et c'est leur ÉCART qui était le sujet. Il vaut zéro aujourd'hui.
     *
     * **La stance, elle, reste entière** : si un jour un Gold cessait de compiler, la 440 ordonnerait
     * toujours de le poser (le précédent de `[Hidden]` 811.3 — le moteur applique **moins** que la
     * carte, jamais rien).
     */
    public function test_the_gold_token_is_created_and_its_own_card_now_compiles(): void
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

        self::assertTrue(
            $goldItself->isExecutable,
            'task-112 : la carte Gold compile — un `kill` sur soi (429) et un [Add] [A] (163.2.b)',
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

    /**
     * **440.2 — un token qu'aucune carte du corpus ne décrit compile, et PORTE ce que le nœud dit**
     * (task-123).
     *
     * La forme est celle des sept nœuds `Mech` du corpus (`Assembly Rig`, `Ferrous Forerunner`,
     * `Hextech Disc`, `Iterative Design`, `Rumble, Scrapper`) : un `unit` de 3 Might, tag `Mech`, à
     * la Base. L'identité est **dérivée** et les caractéristiques voyagent avec l'objet créé.
     */
    public function test_a_token_the_corpus_does_not_describe_compiles_with_its_declared_characteristics(): void
    {
        $this->artifact('assembly-rig', [$this->spellEffect([
            'kind' => 'create_token',
            'bindingId' => null,
            'token' => [
                'cardTypeIds' => ['unit'],
                'tags' => ['Mech'],
                'might' => 3,
                'domains' => [],
                'entersReady' => false,
                'grantedKeywordIds' => [],
            ],
            'copySource' => null,
            'destination' => ['zoneId' => 'base', 'owner' => ['role' => 'controller']],
        ])]);

        $effect = $this->compiler()->compile('assembly-rig')->effect;

        self::assertNotNull($effect);
        $steps = $effect->steps;
        self::assertCount(1, $steps);
        self::assertSame(ExecutableEffect::CreateObject, $steps[0]->effect);
        self::assertNotNull($steps[0]->token);
        self::assertSame('token:mech:unit:3', $steps[0]->token->cardId, '440.2');

        $declared = $steps[0]->token->declared;
        self::assertNotNull($declared, 'la 440.2 met les caractéristiques dans l’effet');
        self::assertSame(3, $declared->might);
        self::assertSame(['unit'], $declared->cardTypeIds);
        // 150.2 — l’`originId` du plateau et jamais l’étiquette imprimée : sans la traduction,
        // « *Your Mechs have +1 [M]* » ne compterait aucun Mech.
        self::assertSame(['mech'], $declared->tags);
    }

    /**
     * **Un token que le corpus DÉCRIT ne porte aucune caractéristique déclarée** (task-123).
     *
     * C'est la borne du ⚖️ n°2 : les quatorze cartes token gardent leur identité de corpus, donc
     * c'est la base qui répond pour elles — deux sources n'auraient aucun arbitre.
     */
    public function test_a_token_the_corpus_describes_declares_nothing(): void
    {
        $this->artifact('recruiter', [$this->spellEffect([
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
        ])]);

        $effect = $this->compiler()->compile('recruiter')->effect;

        self::assertNotNull($effect);
        $steps = $effect->steps;
        self::assertNotNull($steps[0]->token);
        self::assertSame('ogn-271-298', $steps[0]->token->cardId, 'rule 187.1');
        self::assertNull($steps[0]->token->declared);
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
