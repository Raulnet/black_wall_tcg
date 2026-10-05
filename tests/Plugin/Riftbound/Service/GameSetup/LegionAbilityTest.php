<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\LegionAbility;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **812 — les `[Legion]` du corpus, forme par forme, sur les artefacts RÉELS.**
 *
 * La somme est **close et datée** (2026-09-14, 1 180 artefacts) : onze capacités du corpus portent
 * la condition `has_played_card_this_turn` sous un `static`, **huit** nichent une déclenchée et
 * trois nichent autre chose. Une entrante qui ajouterait un `[Legion]` fait rougir ce test, ce qui
 * est son rôle — la lecture du mot-clef ne peut pas grandir ni rétrécir en silence.
 *
 * **Une CINQUIÈME forme n'est pas une enveloppe du tout** : quatre capacités ACTIVÉES portent
 * `legion` dans `permissiveKeywordIds`, et elles sont refusées par leur nom
 * (`#les-quatre-permissifs`).
 *
 * Ce qui se lit AILLEURS, et pourquoi ce fichier ne le refait pas : **quand** la capacité part est
 * une question du détecteur, et les cinq cas de la 812.1.c y vivent
 * ({@see RiftboundTriggerDetectorTest} `test_a_legion_trigger_*`) — la première carte du tour, une
 * autre carte, une carte d'en face, un sort **contré**, et le tour d'avant.
 */
final class LegionAbilityTest extends KernelTestCase
{
    /** Les artefacts sont gitignorés : sans eux, la somme close ne mesure rien et le dit. */
    private const ARTIFACTS = '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /**
     * **Les huit `[Legion]` dont le `[Text]` est une capacité DÉCLENCHÉE.**
     *
     * Toutes écoutent `card_played` sur elles-mêmes (« *When you play me* ») : c'est ce que la
     * 812.1.b.1 produit quand la carte écrit son `[Text]` sous cette forme, et le corpus n'en écrit
     * pas d'autre.
     *
     * @return iterable<string, array{string}>
     */
    public static function triggeredLegions(): iterable
    {
        yield 'Dangerous Duo' => ['ogn-016-298'];
        yield 'Scrapyard Champion' => ['ogn-020-298'];
        yield 'Trifarian Gloryseeker' => ['ogn-217-298'];
        yield 'Vanguard Captain' => ['ogn-218-298'];
        yield 'Darius, Executioner' => ['ogn-243-298'];
        yield 'Darius, Executioner (alt)' => ['ogn-243a-298'];
        yield 'Darius, Executioner (sfd)' => ['sfd-236-221'];
        yield 'Darius, Executioner (sfd star)' => ['sfd-236-star-221'];
    }

    /**
     * **Les trois autres formes**, avec le refus que chacune garde — voir
     * {@see LegionAbility} `#un-text-qui-nest-pas-une-declenchee`.
     *
     * C'est un **écart nommé** au cadrage de la task-111, qui proposait de les renommer
     * `static:legion:{forme}` : le nom qu'elles portent dit déjà le travail que leur forme demande,
     * là où le mot-clef qui les enveloppe ne dirait que l'enveloppe.
     *
     * @return iterable<string, array{string, int}>
     */
    public static function otherLegions(): iterable
    {
        // **Task-144** : `Noxus Hopeful` (ogn-012-298 — la task-111 l'avait nommée « Trifarian
        // Assessor ») ENTRE — sa remise lit la 812.1.c au registre du tour
        // ({@see \App\Plugin\Riftbound\Service\GameSetup\TurnHistoryConditionShape}) — et
        // quitte cette liste pour {@see self::test_noxus_hopeful_reads_its_legion_on_its_cost()}.
        // **Task-158** : `Noxian Guillotine` (ogn-254-298 — nommée ici « Darius, Decimator » jusque-là)
        // ENTRE — « *[Legion] — Kill it now instead* » est le `[Text]` de l'effet du sort
        // ({@see \App\Plugin\Riftbound\Service\GameSetup\LegionAbility} `#kill-it-now-instead`) —
        // et quitte cette liste pour {@see TrashTriggerAndLegionInsteadTest}.
        // **Task-122** : la SECONDE grammaire d'une permission accordée se lit désormais
        // ({@see \App\Plugin\Riftbound\Service\GameSetup\OptionalPlayShape}), donc ce refus
        // est passé d'un mot de forme (`static:optional`) au CHANTIER qu'il demande : un coût
        // ALTERNATIF (829.1.c.1) sous la condition d'un `[Legion]` (812.1.c), qu'aucun
        // `AlternatePlayCost` ne sait porter.
        // **Task-179** : `Undying Legion` ENTRE à son tour — le Trash s'ouvre à son coût
        // (`OptionalPlayShape` `#legion-depuis-le-trash`, schéma 1.76). Les trois formes hors
        // déclenchée sont donc LUES, chacune par le lecteur de sa forme, et cette liste les garde
        // pour le dire.
        yield 'Noxus Hopeful' => ['ogn-012-298', 0];
        yield 'Undying Legion' => ['unl-025-219', 0];
    }

    /**
     * <a id="les-huit"></a>
     * **812.1.b.1 — le `[Text]` déclenché se compile, et il ÉCOUTE sous sa condition.**
     *
     * Les deux assertions sont nécessaires et disent deux choses : `inspectAbility()` répond « ce
     * moteur saurait exécuter cette capacité » (donc la carte est jouable), `listeners()` répond
     * « elle est inscrite comme écouteur » — et l'inscription porte `requiresLegion`, sans quoi la
     * capacité partirait à chaque carte jouée, c'est-à-dire **plus** que la carte.
     */
    #[DataProvider('triggeredLegions')]
    public function test_a_triggered_legion_compiles_and_listens_under_its_condition(string $cardId): void
    {
        $compiler = $this->compiler();

        $compilation = $compiler->inspectAbility($cardId, 0);
        self::assertNull($compilation->refusal, $cardId . ' : rule 812.1.b.1');

        $listeners = array_values(array_filter(
            $compiler->listeners($cardId),
            static fn (object $l): bool => $l->abilityIndex === 0,
        ));

        self::assertCount(1, $listeners, $cardId . ' : un écouteur au rang de la capacité ENGLOBANTE');
        self::assertTrue($listeners[0]->requiresLegion, $cardId . ' : rule 812.1.c');
        self::assertFalse($listeners[0]->requiresEmpowered, $cardId . ' : 812 n’est pas 828');
    }

    /**
     * **Le `[Text]` qui n'est pas une déclenchée garde son refus, et ce refus NOMME son travail.**
     */
    #[DataProvider('otherLegions')]
    public function test_a_legion_whose_text_is_not_a_trigger_is_read_by_its_own_form(
        string $cardId,
        int $abilityIndex,
    ): void {
        $compilation = $this->compiler()->inspectAbility($cardId, $abilityIndex);

        self::assertNull($compilation->refusal, $cardId . ' : ' . $compilation->detail);
    }

    /**
     * **La somme est CLOSE** : onze capacités `[Legion]`-formées au corpus, huit déclenchées et
     * trois autres, et pas une de plus.
     */
    public function test_the_corpus_carries_exactly_eleven_legion_shaped_abilities(): void
    {
        $triggered = [];
        $others = [];

        foreach (glob(\dirname(__DIR__, 5) . self::ARTIFACTS . '/*.json') ?: [] as $file) {
            $artifact = json_decode((string) file_get_contents($file), true);
            self::assertIsArray($artifact);
            $cardId = (string) ($artifact['cardId'] ?? '');

            foreach ($artifact['abilities'] ?? [] as $index => $ability) {
                if (!is_array($ability) || !LegionAbility::isDependentAbility($ability)) {
                    continue;
                }

                if (LegionAbility::triggeredIn($ability) === null) {
                    $others[] = $cardId . '#' . $index;

                    continue;
                }

                $triggered[] = $cardId;
            }
        }

        sort($triggered);
        sort($others);

        self::assertSame(
            array_values(array_map(static fn (array $r): string => $r[0], iterator_to_array(self::triggeredLegions()))),
            $triggered,
            'les huit déclenchées, mesurées le 2026-09-14',
        );
        self::assertSame(['ogn-012-298#0', 'ogn-254-298#1', 'unl-025-219#0'], $others);
    }

    /**
     * **`Darius, Executioner` — la déclenchée DÉPENDANTE et la passive INDÉPENDANTE coexistent.**
     *
     * La carte écrit deux capacités : « *[Legion] > When you play me, ready me* » (rang 0, active
     * seulement sous la 812.1.c) et « *Other friendly units have +1 [M] here* » (rang 1, une passive
     * de la 363 qui s'applique **toujours**). Les confondre — ou faire descendre la condition du
     * mot-clef sur la seconde — appliquerait moins que la carte.
     */
    public function test_darius_carries_a_dependent_trigger_and_an_independent_passive(): void
    {
        $abilities = $this->reader()->read('ogn-243-298')['abilities'] ?? [];

        self::assertCount(2, $abilities);
        self::assertTrue(LegionAbility::isDependentAbility($abilities[0]), 'rang 0 : le [Legion]');
        self::assertFalse(LegionAbility::isDependentAbility($abilities[1]), 'rang 1 : une passive de la 363');

        $compiler = $this->compiler();
        self::assertNull($compiler->inspectAbility('ogn-243-298', 0)->refusal);
        self::assertNull($compiler->inspectAbility('ogn-243-298', 1)->refusal, 'rule 363');

        $listeners = $compiler->listeners('ogn-243-298');
        self::assertCount(1, $listeners, 'seule la déclenchée écoute');
        self::assertTrue($listeners[0]->requiresLegion);
    }

    /**
     * <a id="les-quatre-permissifs"></a>
     * **812.1 — les QUATRE `[Legion]` que la grammaire range dans `permissiveKeywordIds`**, et qui
     * sont LUS depuis la task-144 comme une condition d'usage (377.2.b).
     *
     * La task-111 les avait refusés par leur nom (`activated:dependent_keyword:legion`) : la
     * grammaire écrit tout mot-clef d'après le « : » d'une activée dans ce champ, `[Legion]`
     * compris, et ses deux lecteurs n'en tiraient que `[Reaction]`/`[Action]` (813.1, 806.1). La
     * condition se lit désormais ({@see ActivationRestriction::Legion}), donc la capacité est
     * offerte exactement quand la carte le dit.
     *
     * @return iterable<string, array{string, int}>
     */
    public static function permissiveLegions(): iterable
    {
        yield 'Sun Disc' => ['ogn-021-298', 0];
        yield 'Hand of Noxus (ogn-253)' => ['ogn-253-298', 0];
        yield 'Hand of Noxus (ogn-302)' => ['ogn-302-298', 0];
        yield 'Hand of Noxus (ogn-302-star)' => ['ogn-302-star-298', 0];
    }

    #[DataProvider('permissiveLegions')]
    public function test_a_legion_on_an_activated_ability_is_its_use_restriction(
        string $cardId,
        int $abilityIndex,
    ): void {
        $compilation = $this->compiler()->inspectAbility($cardId, $abilityIndex);

        self::assertNull($compilation->refusal, $cardId . ' : ' . (string) $compilation->detail);

        $activations = array_values(array_filter(
            $this->compiler()->activations($cardId, 'p0:source'),
            static fn (object $a): bool => $a->abilityIndex === $abilityIndex,
        ));
        self::assertCount(1, $activations, $cardId);
        self::assertSame(ActivationRestriction::Legion, $activations[0]->restriction, $cardId . ' : rule 812.1.c');
    }

    /** **812.1.c sur un coût** — la remise de `Noxus Hopeful` compile, sous la condition `[Legion]`. */
    public function test_noxus_hopeful_reads_its_legion_on_its_cost(): void
    {
        self::assertNull($this->compiler()->inspectAbility('ogn-012-298', 0)->refusal, 'rule 812.1.c');
    }

    /**
     * **La somme des PERMISSIFS est close aussi** : quatre capacités activées du corpus portent
     * `legion` dans `permissiveKeywordIds`, et pas une de plus.
     */
    public function test_the_corpus_carries_exactly_four_permissive_legions(): void
    {
        $found = [];

        foreach (glob(\dirname(__DIR__, 5) . self::ARTIFACTS . '/*.json') ?: [] as $file) {
            $artifact = json_decode((string) file_get_contents($file), true);
            self::assertIsArray($artifact);

            foreach ($artifact['abilities'] ?? [] as $index => $ability) {
                if (!is_array($ability) || ($ability['kind'] ?? null) !== 'activated') {
                    continue;
                }

                if (in_array('legion', $ability['permissiveKeywordIds'] ?? [], true)) {
                    $found[] = (string) ($artifact['cardId'] ?? '') . '#' . $index;
                }
            }
        }

        sort($found);

        self::assertSame(
            ['ogn-021-298#0', 'ogn-253-298#0', 'ogn-302-298#0', 'ogn-302-star-298#0'],
            $found,
            'mesuré le 2026-09-14',
        );
    }

    /**
     * **812.3 — le mot-clef est une caractéristique de l'item, et il n'en COMPILE pas la capacité.**
     *
     * `synthesizesItsAbility()` est la question que les trois lecteurs de `sourceKeyword` posent
     * depuis la task-111 ({@see TriggeredKeyword} `#ecrite-sur-la-carte`) : `false` ici et `true`
     * pour les cinq mots-clefs dont le règlement dicte le texte.
     */
    public function test_legion_does_not_synthesize_its_own_ability(): void
    {
        self::assertFalse(TriggeredKeyword::Legion->synthesizesItsAbility());
        self::assertSame('812', TriggeredKeyword::Legion->rule());
        self::assertFalse(TriggeredKeyword::Legion->carriesAmount(), 'rule 812.2 : redondant');

        foreach ([TriggeredKeyword::Temporary, TriggeredKeyword::Hunt, TriggeredKeyword::QuickDraw, TriggeredKeyword::Vision, TriggeredKeyword::Weaponmaster] as $written) {
            self::assertTrue($written->synthesizesItsAbility(), $written->value);
        }
    }

    /** **Demander au mot-clef de compiler une capacité qu'il n'écrit pas LÈVE** (812.1.b.1). */
    public function test_compiling_a_legion_from_the_keyword_throws(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/812\.1\.b\.1/');

        $this->compiler()->compileKeywordAbility(TriggeredKeyword::Legion, 'ogn-016-298');
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        self::assertInstanceOf(RiftboundEffectCompiler::class, $compiler);

        return $compiler;
    }

    private function reader(): RiftboundCardAstReader
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        self::assertInstanceOf(RiftboundCardAstReader::class, $reader);

        return $reader;
    }
}
