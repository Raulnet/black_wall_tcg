<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\AdditionalCostShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCard;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatGestures;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **820 — `[Repeat] [coût]`, payé à l'ANNONCE et exécuté une fois de plus à la RÉSOLUTION.**
 *
 * ```
 * 820.1.     Repeat is an Optional Additional Cost keyword.
 * 820.1.c.1. The Cost is an Additional Cost to be paid during the steps of playing the spell or
 *            ability.
 * 820.1.d.   … "You may pay [Cost] as an additional cost as you play this. If you do, execute the
 *            instructions of this chain item one additional time during resolution."
 * 820.2.a.   Choices made for the additional execution do not have to be the same as the choices
 *            made for the initial execution.
 * 820.3.     Multiple instances of Repeat can be paid for separately.
 * ```
 *
 * Le modèle est `[Accelerate]` (805, task-42 T1) **mot pour mot**, à un écart près et il est le
 * sujet de cette tranche : **qui écrit le montant** ({@see AdditionalCost} `#qui-ecrit-le-montant`).
 *
 * Les artefacts lus ici sont ceux du CORPUS et non des formes retapées, la discipline de
 * `docs/CARDAST.md` : ce qui est éprouvé est ce que le pipeline écrit.
 */
final class RiftboundRepeatKeywordTest extends TestCase
{
    private const CORPUS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /** `Blood Rush` (sfd-003-221) — « *[Repeat] [1]* », puis « *Give a unit [Assault]* ». */
    private const BLOOD_RUSH = 'sfd-003-221';

    /** `Called Shot` (sfd-122-221) — le SEUL `[Repeat]` du corpus dont le coût soit un Power. */
    private const CALLED_SHOT = 'sfd-122-221';

    /** `Curtain Call` (unl-182-219) — la seule carte à PLUSIEURS `[Repeat]` (820.3). */
    private const THREE_REPEATS = 'unl-182-219';

    /**
     * **820.1.c — le montant est lu sur la CARTE**, en Energy comme en Power.
     *
     * C'est tout l'écart avec `[Accelerate]`, dont la 805.1.a écrit `[1][C]` dans la règle : ici le
     * moteur ne peut rien additionner sans avoir ouvert l'artefact, et c'est
     * `RiftboundEffectCompiler::repeatCostOf()` qui le fait pour `Game/` (§7.3).
     *
     * @param list<string> $domains
     */
    #[DataProvider('writtenAmounts')]
    public function test_the_repeat_amount_is_read_from_the_card(
        string $cardId,
        int $energy,
        int $power,
        array $domains,
    ): void {
        $this->skipWithoutCorpus();

        $cost = $this->compiler()->repeatCostOf($cardId);

        self::assertNotNull($cost, 'rule 820.1.c');
        self::assertSame($energy, $cost->energy, 'rule 163.1');
        self::assertSame($power, $cost->power, 'rule 163.2');
        self::assertSame($domains, $cost->domains);
    }

    /**
     * @return iterable<string, array{string, int, int, list<string>}>
     */
    public static function writtenAmounts(): iterable
    {
        yield 'un Energy (Blood Rush)' => [self::BLOOD_RUSH, 1, 0, []];
        yield 'un Power de domaine (Called Shot)' => [self::CALLED_SHOT, 0, 1, ['chaos']];
    }

    /**
     * **820.1.d — payer répète les instructions, et le compilateur les CONCATÈNE** (⚖️ n°2).
     *
     * `Blood Rush` donne `[Assault]` à une unité ; son `[Repeat]` payé le donne **deux** fois, à
     * deux rangs distincts. C'est ce qui rend la salve de choix de la 820.2.a gratuite : la table
     * des cibles est clefée par le rang, donc deux rangs demandent deux cibles.
     */
    public function test_a_paid_repeat_doubles_the_instructions_and_their_target_questions(): void
    {
        $this->skipWithoutCorpus();

        $compiler = $this->compiler();

        $bare = $compiler->compile(self::BLOOD_RUSH)->effect;
        $repeated = $compiler->compile(self::BLOOD_RUSH, [AdditionalCost::Repeat->value => true])->effect;

        self::assertNotNull($bare);
        self::assertNotNull($repeated);

        self::assertCount(1, $bare->steps, 'la forme NUE exécute une fois');
        self::assertCount(2, $repeated->steps, 'rule 820.1.d : une fois de plus');
        self::assertSame(
            $bare->steps[0]->effect->label(),
            $repeated->steps[1]->effect->label(),
            'rule 820.1.b : ce sont les MÊMES instructions',
        );
        self::assertSame(
            $repeated->steps[0]->effect->label(),
            $repeated->steps[1]->effect->label(),
        );

        // 820.2.a — « *Choices … do not have to be the same* » : deux rangs, donc deux cibles
        // demandées, et rien n'exclut de désigner deux fois la même (`Rocket Barrage`).
        self::assertCount(1, $bare->targetRequirements(), 'rule 355.5');
        self::assertCount(2, $repeated->targetRequirements(), 'rule 820.2.a');
    }

    /**
     * **355.15 — un choix NON déclaré ne répète rien**, et l'absence est le défaut.
     *
     * La 356.2.b.1 fait de l'absence de déclaration le cas par défaut, donc un `choices` vide, une
     * clef absente ou un `false` rendent tous la forme nue. C'est ce qui laisse un snapshot écrit
     * avant cette tranche se relire exactement — aucun schéma ne monte.
     *
     * @param array<string, mixed> $choices
     */
    #[DataProvider('undeclaredChoices')]
    public function test_an_undeclared_repeat_leaves_the_instructions_alone(array $choices): void
    {
        $this->skipWithoutCorpus();

        $effect = $this->compiler()->compile(self::BLOOD_RUSH, $choices)->effect;

        self::assertNotNull($effect);
        self::assertCount(1, $effect->steps);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function undeclaredChoices(): iterable
    {
        yield 'aucun choix' => [[]];
        yield 'une autre clef' => [['location' => 'base']];
        yield 'déclinée explicitement' => [['repeat' => false]];
    }

    /**
     * **Les DEUX formes que ce moteur ne sait pas chiffrer portent leur nom** — mesurées, une carte
     * chacune, et la somme des vingt est close dans le dossier de la task-82.
     */
    #[DataProvider('namedRefusals')]
    public function test_a_repeat_outside_the_perimeter_is_refused_by_its_name(string $cardId, string $detail): void
    {
        $this->skipWithoutCorpus();

        $compilation = $this->compiler()->compile($cardId);

        self::assertFalse($compilation->isExecutable, $cardId);
        self::assertSame($detail, $compilation->detail);
        self::assertNull($this->compiler()->repeatCostOf($cardId), 'et aucun montant n’est chiffré');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function namedRefusals(): iterable
    {
        // 357.2 — un coût non standard pose une QUESTION à l'étape 2, qu'aucun coût additionnel de
        // ce moteur ne sait poser.
        // 820.3 — trois instances font huit combinaisons, et l'offre est une liste de FORMES.
        yield 'plusieurs instances (Curtain Call)' => [self::THREE_REPEATS, 'additional_cost:repeat:instances'];
    }

    /**
     * **La 820 ne réserve rien aux unités, et l'identifiant d'action en porte la trace.**
     *
     * `[Accelerate]` est une capacité d'unité (805.1) et toute unité a une Location (355.2), donc
     * `play:{id}:accelerate` sans destination est **refusé** par `playActionId()`. Un `[Repeat]`
     * sur un **sort** n'entre nulle part (359.3.d) : sa forme déclarée a donc deux segments, et
     * l'aller-retour par `parsePlay()` la rend telle quelle.
     */
    public function test_a_repeat_spell_offers_a_declared_form_without_a_location(): void
    {
        $offered = (new RiftboundTurnActions())->forMainPhase(
            RiftboundTurnActions::NOTHING,
            [$this->repeatingSpell()],
            [],
            [],
        );

        $ids = array_column(
            array_values(array_filter(
                $offered,
                static fn (array $action): bool => ($action['instanceId'] ?? null) === 'p0:rush:0',
            )),
            'id',
        );

        self::assertSame(['play:p0:rush:0', 'play:p0:rush:0:repeat'], $ids, 'rule 820.1.c.1');

        self::assertSame(
            ['instanceId' => 'p0:rush:0', 'destination' => null, 'additionalCost' => null, 'provenances' => []],
            RiftboundTurnActions::parsePlay($ids[0]),
        );
        self::assertSame(
            ['instanceId' => 'p0:rush:0', 'destination' => null, 'additionalCost' => 'repeat', 'provenances' => []],
            RiftboundTurnActions::parsePlay($ids[1]),
            'la queue reconnue est le VOCABULAIRE des coûts, pas un littéral',
        );

        // Le refus d'`[Accelerate]` sans Location n'a pas bougé : la borne est portée par le COÛT.
        $this->expectException(\LogicException::class);
        RiftboundTurnActions::playActionId('p0:accel:0', null, AdditionalCost::Accelerate->value);
    }

    /**
     * **`gestures.repeat` est servi PAR PRÉSENCE**, sans une ligne écrite pour lui.
     *
     * `RiftboundTurnActions::playActions()` pose `$action[$declared->value] = true` — la clef est le
     * coût lui-même — et `RiftboundSeatGestures` balaie `AdditionalCost::cases()`. Un coût de plus
     * traverse donc les deux couches sans qu'aucune ne le nomme, et c'est ce que ce test vérifie.
     */
    public function test_the_gestures_carry_the_repeat_key_by_presence(): void
    {
        $offered = (new RiftboundTurnActions())->forMainPhase(
            RiftboundTurnActions::NOTHING,
            [$this->repeatingSpell()],
            [],
            [],
        );
        $gestures = (new RiftboundSeatGestures())->of($offered, []);

        self::assertCount(2, $gestures['p0:rush:0'], '820.1 : le coût est OPTIONNEL, donc deux coups légaux');
        [$bare, $declared] = $gestures['p0:rush:0'];

        self::assertSame(['kind', 'rule', 'unavailable'], array_keys($bare), '359.3.d : un sort n’entre nulle part');
        self::assertSame(['kind', 'rule', 'unavailable', 'repeat'], array_keys($declared));
        self::assertTrue($declared['repeat']);
        self::assertSame($bare['kind'], $declared['kind'], 'c’est le même Process of Play');
    }

    /**
     * **356.2 — le Total Cost de la forme déclarée additionne le montant de la CARTE.**
     *
     * Et il le fait par la **même** fonction que `PlayCard::complete()` et que l'attente `pay`
     * ({@see AdditionalCost} `#un-seul-calcul`) : `Blood Rush` coûte 1 Energy et son `[Repeat]` 1
     * de plus, donc la forme déclarée en vaut 2.
     */
    public function test_the_declared_total_adds_the_amount_written_on_the_card(): void
    {
        $playable = $this->repeatingSpell();

        self::assertSame(1, $playable->totalCost()->energy, 'la forme NUE');
        self::assertSame(
            2,
            $playable->withDeclared(AdditionalCost::Repeat)->totalCost()->energy,
            'rule 820.1.c : le montant vient de la carte',
        );
    }

    /**
     * **Un `[Repeat]` déclaré SANS montant lève**, plutôt que de chiffrer une pose gratuite.
     *
     * C'est la contrepartie du fait que le montant arrive en argument : un appelant qui l'oublierait
     * offrirait la répétition pour rien. Bruyant plutôt que muet.
     */
    public function test_a_repeat_without_its_written_amount_raises(): void
    {
        $this->expectException(\LogicException::class);
        AdditionalCost::Repeat->appliedTo(new CardCost(1, 0));
    }

    /**
     * **Le namer et le chiffreur répondent de la MÊME forme** (`#jamais-deux-listes`).
     *
     * `nameOf()` rend `null` exactement quand `repeatCostOf()` rend un coût : deux verdicts
     * séparés auraient laissé l'offre chiffrer une carte que le compilateur refuse, ou l'inverse.
     * Vérifié sur les vingt nœuds `[Repeat]` du corpus plutôt que sur un cas choisi.
     */
    public function test_the_namer_and_the_amount_agree_on_every_repeat_node_of_the_corpus(): void
    {
        $this->skipWithoutCorpus();

        $seen = 0;

        foreach (glob(self::CORPUS . '/*.json') ?: [] as $file) {
            $artifact = json_decode((string) file_get_contents($file), true);

            foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
                $node = is_array($ability) && ($ability['kind'] ?? null) === 'additional_cost'
                    ? $ability
                    : (is_array($ability) ? ($ability['additionalCost'] ?? null) : null);

                if (!is_array($node) || ($node['keywordId'] ?? null) !== AdditionalCost::Repeat->value) {
                    continue;
                }

                ++$seen;
                // task-191 — un `[Repeat]` à coût non standard est lisible SANS montant : il passe par
                // la clef des coûts de carte (`AdditionalCostShape` `#repeat-par-le-cout-de-carte`).
                self::assertSame(
                    AdditionalCostShape::nameOf($node) === null,
                    AdditionalCostShape::repeatCostOf($node) !== null
                        || (AdditionalCostShape::isRepeatPaidByTheCardPath($node) && AdditionalCostShape::costOf($node) !== null),
                    basename($file, '.json') . ' : le refus et le montant nomment la même forme',
                );
            }
        }

        self::assertSame(20, $seen, 'les 20 nœuds `[Repeat]` du corpus, mesurés le 2026-09-06');
    }

    /**
     * Le sort `[Repeat]` tel que l'offre le construit : aucune Location (359.3.d), une façon de
     * payer chaque forme, et le montant que la carte écrit.
     */
    private function repeatingSpell(): RiftboundPlayableCard
    {
        return new RiftboundPlayableCard(
            'p0:rush:0',
            self::BLOOD_RUSH,
            ['instanceId' => 'p0:rush:0', 'cardId' => self::BLOOD_RUSH],
            new CardCost(1, 0, ['fury']),
            ChainItemKind::Spell,
            [new PaymentOption()],
            locations: [],
            additionalCosts: [AdditionalCost::Repeat],
            additionalOptions: ['repeat' => [new PaymentOption()]],
            additionalWritten: ['repeat' => new CardCost(1, 0)],
        );
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return new RiftboundEffectCompiler(
            new RiftboundCardAstReader(self::CORPUS),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            new RiftboundTokenIdentity(
                __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json',
            ),
            new DeclaredCharacteristics(),
        );
    }

    private function skipWithoutCorpus(): void
    {
        if ((glob(self::CORPUS . '/*.json') ?: []) === []) {
            self::markTestSkipped('Les artefacts CardAst ne sont pas générés (riftbound:ast:generate).');
        }
    }
}
