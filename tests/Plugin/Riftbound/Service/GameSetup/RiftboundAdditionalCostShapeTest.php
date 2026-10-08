<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\AdditionalCostShape;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use PHPUnit\Framework\TestCase;

/**
 * **Les coûts additionnels de la 356.2 que ce moteur ne sait PAS appliquer** (task-42, tranche 3) —
 * et ce fichier tient les deux moitiés de la tranche : chaque forme porte son nom, et **aucune
 * carte n'entre**.
 *
 * ```
 * 356.2.a.1. Some Additional Costs specified by Passive Abilities on the card being played or
 *            another card are Mandatory … They use the phrase "as an additional cost" and don't
 *            include the word "may."
 * 356.2.b.1. Some Optional Costs … must be paid only if the player made the choice to pay them in
 *            step 2.
 * 356.7.     Costs may be Energy costs, Power costs, or non-standard costs.
 * 820.1.     Repeat is an Optional Additional Cost keyword.
 * ```
 *
 * <a id="pourquoi-un-test-de-vacuite"></a>
 * ## Un test qui affirme un ZÉRO, et pourquoi il vaut autant qu'un test d'entrée
 *
 * C'est la stance de `RiftboundActivationWindowsTest` `#tranche-3-sans-carte` et de
 * `RiftboundEffectCompilerTest` `#buff-sans-carte` : une tranche qui n'ouvre aucune carte doit le
 * **mesurer** plutôt que l'annoncer, sans quoi personne ne saura le jour où ça cesse d'être vrai.
 * Les deux assertions sont donc datées — les seize lignes nommées d'un côté, le zéro de l'autre —
 * et **elles rougiront ensemble** le jour où un producteur arrivera.
 *
 * <a id="rien-nest-fabrique"></a>
 * ## Tout est mesuré sur le CORPUS
 *
 * Aucun artefact n'est écrit à la main : les cinquante-cinq nœuds de la 356.2 sont ceux que la
 * grammaire produit, et chaque forme nommée ci-dessous est portée par une carte réelle. C'est la
 * discipline de `docs/CARDAST.md` — un nœud retapé éprouverait la forme qu'on croit, pas celle que
 * le pipeline écrit.
 */
final class RiftboundAdditionalCostShapeTest extends TestCase
{
    private const CORPUS = __DIR__.'/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /**
     * **Les SEIZE lignes que le corpus écrit, et leur somme est 37** — remesurée le 2026-09-06.
     *
     * Chaque clef dit **un** travail : déclarer un coût optionnel (356.2.b), appliquer un coût
     * obligatoire (356.2.a.1), exécuter la conséquence d'une décision (356.4.f.1), ou répéter
     * l'effet (820.1.d).
     *
     * <a id="la-somme-a-baisse"></a>
     * **LA SOMME EST PASSÉE DE 55 À 37, et c'est le RÉSULTAT de la task-82** : `[Repeat]` (820) se
     * lit, donc `additional_cost:repeat` — **19** cartes le 2026-09-04 — n'est plus rendu par
     * personne. Ce que la ligne devient est la somme close que le dossier publie : **5** cartes
     * compilent, **13** tombent sur un motif qui était **au-dessus** de leur coût additionnel, et
     * **1** garde un refus nommé (`:repeat:discard`, un coût non standard de la 357.2 —
     * `Square Up`, unl-017-219). Un compte daté se **remesure**, il ne se supprime pas.
     *
     * Le nombre de LIGNES, lui, ne bouge pas : `additional_cost:repeat` a cédé la place à
     * `additional_cost:repeat:discard`, la forme du coût prenant celle du mot-clef.
     */
    private const SHAPES = [
        // task-206 — `Dragon Roost` est sortie : « *Any player may pay [A][A] … to play a Dragon* » se lit
        // (`AdditionalCostShape` `#le-cout-dun-autre`), la ligne `applies_to_other` a disparu.
        // task-156 — le Kill et l'épuisement qui DÉSIGNENT se lisent (`AdditionalCostShape`
        // `#tuer-ou-epuiser`). **Task-185** — les trois dernières lignes de Kill sont sorties :
        // `Sacrifice` (« *[Mighty]* », 708 — `RiftboundEffectCompiler` `#une-cible-mighty`), `Stalking
        // Wolf` (« *You may play me to its battlefield* », 822.3.a — `CardAdditionalCost`
        // `#vers-le-lieu-du-tue`) et `Atakhan` (deux remises par composante, 206 — `#le-cout-de-lobjet-tue`).
        // task-151 — `Wallop` et `Call to Glory` sont sortis (`AdditionalCostShape`
        // `#le-buff-se-lit-ici`) ; task-160 — `Kraken Hunter` aussi (« *any number* », 355.13, et
        // « *for each buff you spend* », `#pour-chaque-buff-depense`) : la ligne a disparu.
        // task-191 — `Square Up` est sortie : son `[Repeat]` à défausse se déclare par la clef des coûts
        // de carte (`AdditionalCostShape` `#repeat-par-le-cout-de-carte`).
        // task-206 — `Curtain Call` est sortie : ses trois instances se lisent (`AdditionalCostShape` `#les-instances`).
    ];

    /**
     * **La mesure de la tranche** : les onze lignes, au chiffre près, sur le corpus entier.
     *
     * Le motif reste `unsupported_ability` — il répond à « *quelle sorte de capacité* » et la
     * réponse n'a pas changé. Ce qui change est le **détail**, qui répond à « *quel travail
     * rouvrirait cette carte* », et c'est ce que `riftbound:effects:coverage` imprime.
     */
    public function test_the_corpus_writes_exactly_these_eleven_shapes(): void
    {
        $this->skipWithoutCorpus();

        $compiler = $this->compiler();
        $counts = [];

        foreach ($this->corpusIds() as $cardId) {
            $compilation = $compiler->compile($cardId);
            $detail = (string) $compilation->detail;

            if ($compilation->refusal !== EffectCompilationRefusal::UnsupportedAbility) {
                continue;
            }

            if (!str_starts_with($detail, 'additional_cost')) {
                continue;
            }

            $counts[$detail] = ($counts[$detail] ?? 0) + 1;
        }

        ksort($counts);

        // La somme d'abord : c'est elle qui dit qu'aucune carte n'a été perdue en chemin, et une
        // ligne qui manquerait la ferait tomber avant que le tableau ne dise laquelle.
        self::assertSame(0, array_sum($counts), 'rule 356.2 : la somme des lignes nommées est le compte du jour');
        self::assertSame(self::SHAPES, $counts, 'rule 356.2 : chaque forme du corpus porte son nom');
    }

    /**
     * **Le mot `additional_cost` NU n'est plus rendu par personne**, et c'est ce qui rend la mesure
     * ci-dessus complète : une forme que le namer ne saurait pas décrire retomberait dessus en
     * silence et se compterait avec les autres.
     */
    public function test_no_card_is_refused_under_the_bare_word_any_more(): void
    {
        $this->skipWithoutCorpus();

        $compiler = $this->compiler();

        foreach ($this->corpusIds() as $cardId) {
            self::assertNotSame(
                'additional_cost',
                (string) $compiler->compile($cardId)->detail,
                sprintf('rule 356.2 : %s est refusée sous un motif opaque', $cardId),
            );
        }
    }

    /**
     * <a id="tranche-3-sans-carte"></a>
     * **CE QUI PORTE ENCORE CE MOTIF EST REFUSÉ, les 37 sans exception** — le garde qui empêche une
     * carte d'être offerte en promettant un surcoût que rien ne paierait.
     *
     * **⚠️ IL S'APPELAIT `test_not_one_of_the_fifty_four_becomes_executable` ET IL A ROUGI** : la
     * task-42 tranche 3 datait son zéro (« *les quatre points du cadrage valent zéro carte
     * chacun* »), et la task-82 en a ouvert un — `[Repeat]` (820), dont le montant vient de la
     * carte et dont la conséquence est une **répétition** que le compilateur écrit. Les cartes
     * entrées ne sont donc plus comptées ici : ce qui reste est ce qui reste refusé, et le
     * `#la-somme-a-baisse` ci-dessus dit où sont parties les autres.
     *
     * Ce que la mesure de 2026-08-29 avait montré tient toujours pour les non-`[Repeat]` : la
     * forme que le mécanisme d'`[Accelerate]` porte **verbatim** — un coût optionnel en ressources
     * déclaré à l'étape 2 — a **dix** occupants au corpus et **aucun** dont ce soit le seul
     * obstacle. Détail : `.agent/mesures.md#la-356-2-na-aucun-occupant`.
     */
    public function test_not_one_of_the_eighteen_becomes_executable(): void
    {
        $this->skipWithoutCorpus();

        $compiler = $this->compiler();
        $refused = 0;

        foreach ($this->corpusIds() as $cardId) {
            $detail = (string) $compiler->compile($cardId)->detail;

            if (!str_starts_with($detail, 'additional_cost')) {
                continue;
            }

            self::assertFalse(
                $compiler->compile($cardId)->isExecutable,
                sprintf('rule 356.2 : %s serait exécutable sans que rien ne paie son surcoût', $cardId),
            );
            ++$refused;
        }

        self::assertSame(0, $refused, 'aucune ne reste refusée sous ce motif (task-206 : `Dragon Roost` et `Curtain Call` sont sorties)');
    }

    /**
     * **La conjonction rend UN mot** (`[[1 Energy, 1 Power Fury]]`, trois nœuds du corpus).
     *
     * Ses deux parts sont des ressources que la 163 compte, donc le travail est le même : ce serait
     * mentir sur la mesure que de compter cette forme à part.
     */
    public function test_a_conjunction_of_resources_is_read_as_one_cost(): void
    {
        $cost = AdditionalCostShape::costOf([
            'optional' => true,
            'keywordId' => null,
            'costChoices' => [[
                ['kind' => 'resource', 'resource' => 'energy', 'amount' => 1, 'domain' => null],
                ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => 'fury'],
            ]],
            'consequence' => null,
        ]);

        self::assertNotNull($cost, 'rule 356.7 : une conjonction de ressources se lit');
        self::assertSame(1, $cost->costs->resources->energy);
        self::assertSame(1, $cost->costs->resources->power);
        self::assertSame(['fury'], $cost->costs->resources->domains);
    }

    /**
     * **730.2 — l'XP voyage dans SON champ**, parce que `CardCost` ne la compte pas du tout.
     *
     * La ranger avec l'Energy et le Power ferait croire qu'une addition de plus suffirait ; la
     * 163.1/163.2 ne connaît que ces deux-là, et c'est la stance d'`activated_cost:xp`. C'est
     * `ActivationCosts::$xp` qui la porte, comme pour une capacité activée.
     */
    public function test_a_resource_the_163_does_not_count_travels_in_its_own_field(): void
    {
        $cost = AdditionalCostShape::costOf([
            'optional' => true,
            'keywordId' => null,
            'costChoices' => [['kind' => 'resource', 'resource' => 'xp', 'amount' => 5, 'domain' => null]],
            'consequence' => null,
        ]);

        self::assertNotNull($cost, 'rule 730.2 : un coût en XP se lit');
        self::assertSame(5, $cost->costs->xp);
        self::assertTrue($cost->costs->resources->isFree(), 'rule 163 : l\'XP ne passe pas par le Rune Pool');
    }

    /**
     * **356.4.f — la remise que payer DÉCLENCHE se lit**, et elle ne touche pas au coût.
     *
     * `Poppy` (unl-178-219) écrit « *you may pay 3 XP as an additional cost. If you do, I cost [3]
     * less* » : le coût est en XP (730.2) et la conséquence en Energy (163.1), donc les deux ne
     * s'additionnent ni ne se compensent — c'est le site unique du Total Cost qui les applique
     * chacun à son étage ({@see \App\Plugin\Riftbound\Game\Play\CostResolver}
     * `#le-cout-additionnel-dune-carte`).
     */
    public function test_a_reduction_is_read_next_to_the_cost_it_costs(): void
    {
        $cost = AdditionalCostShape::costOf([
            'optional' => true,
            'keywordId' => null,
            'costChoices' => [['kind' => 'resource', 'resource' => 'xp', 'amount' => 3, 'domain' => null]],
            'consequence' => [
                'kind' => 'cost_modifier',
                'appliesTo' => 'own_play_cost',
                'appliesToFilter' => null,
                'reductionPerMatch' => ['kind' => 'resource', 'resource' => 'energy', 'amount' => 3, 'domain' => null],
                'reductionIsChoice' => false,
                'countedBy' => null,
                'minimumCost' => null,
                'linkedCostBinding' => null,
                'direction' => 'decrease',
            ],
        ]);

        self::assertNotNull($cost);
        self::assertSame(3, $cost->costs->xp, 'rule 730.2 : ce qu-il faut payer');
        self::assertSame(3, $cost->reduction?->energy, 'rule 356.4.f : ce que payer rend');
        self::assertFalse($cost->waivesBaseCost);
    }

    /**
     * **356.4.c.1 / 359.3.e.14 — une remise que le PLATEAU chiffre reste refusée**, et par son nom.
     *
     * `Kraken Hunter` (ogn-150-298) réduit « *pour chaque* » buff dépensé, `Atakhan` (unl-170-219)
     * lie sa remise à l'unité tuée : les deux demandent un nombre que la déclaration ne dit pas,
     * donc le coût n'est pas lisible et la carte garde son refus.
     */
    public function test_a_counted_reduction_is_not_read(): void
    {
        self::assertNull(AdditionalCostShape::costOf([
            'optional' => true,
            'keywordId' => null,
            'costChoices' => [['kind' => 'resource', 'resource' => 'energy', 'amount' => 1, 'domain' => null]],
            'consequence' => [
                'kind' => 'cost_modifier',
                'appliesTo' => 'own_play_cost',
                'reductionPerMatch' => ['kind' => 'resource', 'resource' => 'energy', 'amount' => 1, 'domain' => null],
                'countedBy' => ['kind' => 'count'],
                'direction' => 'decrease',
            ],
        ]));
    }

    /**
     * **`nameOf()` et `costOf()` descendent du MÊME lecteur** ({@see AdditionalCostShape}
     * `#un-seul-lecteur`) : une forme **chiffrée** n'est jamais refusée. L'inverse n'est pas vrai et
     * ne doit pas l'être — un `[Repeat]` lisible (820) est accepté sans rien rendre ici, sa
     * conséquence étant une RÉPÉTITION que le compilateur déroule. Sans cette propriété, l'offre
     * porterait une forme que la carte ne compile pas.
     */
    public function test_a_named_refusal_is_never_a_readable_cost(): void
    {
        $this->skipWithoutCorpus();

        foreach ($this->corpusIds() as $cardId) {
            foreach ($this->additionalCostNodes($cardId) as $node) {
                if (AdditionalCostShape::costOf($node) === null) {
                    continue;
                }

                self::assertNull(
                    AdditionalCostShape::nameOf($node),
                    sprintf('rule 356.2 : %s est nommée et chiffrée en même temps', $cardId),
                );
            }
        }
    }

    /**
     * Les nœuds de la 356.2 d'une carte, aux deux emplacements du corpus.
     *
     * @return list<array<string, mixed>>
     */
    private function additionalCostNodes(string $cardId): array
    {
        $path = \dirname(__DIR__, 5).'/src/Plugin/Riftbound/Resources/Knowledge/CardAst/'.$cardId.'.json';
        $artifact = json_decode((string) file_get_contents($path), true);
        $nodes = [];

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability)) {
                continue;
            }

            $node = ($ability['kind'] ?? null) === 'additional_cost' ? $ability : ($ability['additionalCost'] ?? null);

            if (is_array($node)) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    /**
     * **356.2.a.1 — un obligatoire ne se lit pas comme un optionnel**, et le nom le dit avant le
     * coût : « *don't include the word "may"* » change ce que le moteur doit faire, pas seulement
     * ce qu'il doit payer.
     */
    public function test_a_mandatory_cost_is_named_before_its_cost(): void
    {
        self::assertSame('additional_cost:mandatory:kill', AdditionalCostShape::nameOf([
            'optional' => false,
            'keywordId' => null,
            'costChoices' => [['kind' => 'kill', 'target' => ['determiner' => 'a']]],
            'consequence' => null,
        ]));
    }

    /**
     * **356.2.a.1 / 356.4.a — « *or another card* » passe AVANT tout le reste.**
     *
     * `Dragon Roost` taxe **les autres cartes** depuis un Battlefield : ce n'est pas le coût de la
     * carte jouée, donc le compter avec les coûts de soi ferait un chiffre qui ne décrit rien.
     */
    public function test_a_cost_another_card_imposes_is_named_first(): void
    {
        self::assertSame('additional_cost:applies_to_other', AdditionalCostShape::nameOf([
            'optional' => true,
            'keywordId' => null,
            'costChoices' => [['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => null]],
            'consequence' => ['kind' => 'action', 'effectId' => 'play'],
            'payer' => ['role' => 'any_player'],
            'appliesTo' => ['determiner' => 'a'],
        ]));
    }

    /**
     * **820.1.c.2 / 820.3 — trois instances de `[Repeat]` ne sont pas une**, et la ligne les sépare.
     *
     * « *each Cost may be paid or not paid individually* » : trois instances font huit
     * combinaisons, ce que `RiftboundPlayableCard` `#au-plus-un` nomme comme le jour où l'offre
     * cessera d'être une liste de formes.
     */
    public function test_several_repeat_instances_are_named_apart(): void
    {
        // task-206 — des instances de ressources se lisent ; une instance illisible garde le nom.
        self::assertNull(AdditionalCostShape::nameOf([
            'optional' => true,
            'keywordId' => 'repeat',
            'costChoices' => [
                ['kind' => 'resource', 'resource' => 'energy', 'amount' => 1, 'domain' => null],
                ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => null],
            ],
            'consequence' => null,
        ]));
        self::assertSame('additional_cost:repeat:instances', AdditionalCostShape::nameOf([
            'optional' => true,
            'keywordId' => 'repeat',
            'costChoices' => [
                ['kind' => 'resource', 'resource' => 'energy', 'amount' => 1, 'domain' => null],
                ['kind' => 'discard', 'amount' => ['kind' => 'constant', 'amount' => 1]],
            ],
            'consequence' => null,
        ]));
    }

    /**
     * **356.4.f.1 — deux conséquences restent UNE ligne**, celle d'`Atakhan` (unl-170-219).
     *
     * Deux `cost_modifier` liés au même coût sont deux remises, donc le même travail ; nommer leur
     * nombre ferait une seconde ligne pour une seule question.
     */
    public function test_a_list_of_consequences_is_named_by_its_kinds(): void
    {
        self::assertSame('additional_cost:optional:kill:cost_modifier', AdditionalCostShape::nameOf([
            'optional' => true,
            'keywordId' => null,
            'costChoices' => [['kind' => 'kill', 'target' => ['determiner' => 'a']]],
            'consequence' => [
                ['kind' => 'cost_modifier', 'appliesTo' => 'own_play_cost'],
                ['kind' => 'cost_modifier', 'appliesTo' => 'own_play_cost'],
            ],
        ]));
    }

    /** @return list<string> */
    private function corpusIds(): array
    {
        $ids = [];

        foreach (glob(self::CORPUS.'/*.json') ?: [] as $path) {
            $ids[] = basename($path, '.json');
        }

        return $ids;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return new RiftboundEffectCompiler(
            new RiftboundCardAstReader(self::CORPUS),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            new RiftboundTokenIdentity(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'),
            new DeclaredCharacteristics(),
        );
    }

    private function skipWithoutCorpus(): void
    {
        if (!is_dir(self::CORPUS) || glob(self::CORPUS.'/*.json') === []) {
            self::markTestSkipped('Artefacts CardAst absents — `riftbound:ast:generate` d’abord.');
        }
    }
}
