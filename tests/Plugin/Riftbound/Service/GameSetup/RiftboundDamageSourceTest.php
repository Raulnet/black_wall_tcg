<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use PHPUnit\Framework\TestCase;

/**
 * **418 / 359.3.f.1 — QUI inflige les dégâts, et ce que ça change au MONTANT** (task-121).
 *
 * ```
 * 418.       Deal — Spells, Units, Abilities, and other game effects may Deal Damage to units.
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities,
 *            or from one or more targets of a spell or ability. This can usually be recognized by
 *            the presence of words like "here," "my," or "its."
 * 820.2.a.   Choices made for the additional execution do not have to be the same as the choices
 *            made for the initial execution.
 * ```
 *
 * <a id="ce-quil-tient"></a>
 * Ce fichier tient la **GRAMMAIRE** — ce que le compilateur lit du champ `source` d'un
 * `deal_damage`, et sous quel NOM il refuse le reste. Ce que le duel **fait** au plateau est
 * éprouvé chez {@see \App\Tests\Plugin\Riftbound\Game\Effect\EffectExecutorTest}
 * `#les-deux-might-dun-duel`.
 *
 * Les artefacts sont **synthétiques**, la stance de {@see RiftboundRepeatNodeTest} : ce qui est
 * éprouvé est la FORME que la grammaire écrit, et chaque forme est celle d'une carte réelle du
 * corpus, nommée à côté de son cas. Le relevé de la tranche — 17 nœuds `deal_damage` à `source`,
 * 10 cartes — est publié dans `docs/tasks/task-121-la-source-des-degats.md`.
 */
final class RiftboundDamageSourceTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rb-damage-source-' . bin2hex(random_bytes(6));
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
     * **`Challenge` (ogn-128-298) — « *They deal damage equal to their Mights to each other* » est
     * DEUX pas, chacun avec SA source** (⚖️ n°1 de la task-121, option A).
     *
     * La grammaire écrit déjà le duel en deux nœuds `deal_damage` ; ce que la task ajoute est que
     * le compilateur les LIT. Chacun vise l'autre extrémité (`boundToStep`) et lit la Might de la
     * sienne (`stat:might:bound:{rang}`) — les deux recettes sont donc **croisées**, et c'est la
     * seule chose qui distingue un duel de deux coups dans le même sens.
     */
    public function test_a_duel_compiles_into_two_steps_whose_sources_are_crossed(): void
    {
        $this->artifact('challenge', [$this->spellEffect(['kind' => 'sequence', 'steps' => [
            $this->choose('binding_50', 'friendly'),
            $this->choose('binding_51', 'enemy'),
            ['kind' => 'sequence', 'steps' => [
                $this->duelBlow('binding_50', 'binding_51'),
                $this->duelBlow('binding_51', 'binding_50'),
            ]],
        ]])]);

        $effect = $this->compiler()->compile('challenge')->effect;

        self::assertNotNull($effect);
        self::assertCount(4, $effect->steps, 'deux désignations, puis deux coups');

        [$first, $second] = [$effect->steps[2], $effect->steps[3]];

        self::assertSame(ExecutableEffect::DealDamage, $first->effect, 'rule 418');
        self::assertSame(1, $first->boundToStep, 'A frappe B');
        self::assertSame('stat:might:bound:0', $first->derivedAmount?->describe(), 'avec la Might de A');

        self::assertSame(0, $second->boundToStep, 'B frappe A');
        self::assertSame('stat:might:bound:1', $second->derivedAmount?->describe(), 'avec la Might de B');

        self::assertNull($first->amount, 'rule 359.3.f.4 — rien n’est chiffré à la compilation');
        self::assertNull($second->amount, 'rule 359.3.f.4');
    }

    /**
     * **`Last Breath` (ogn-260-298) — « *It deals damage equal to **its** Might* » lit le
     * FRAPPEUR**, et la grammaire écrit pourtant `role: self`.
     *
     * La 359.3.f.1 met « *my* » et « *its* » dans la même phrase et leur donne deux référents
     * possibles : la source de la capacité, **ou une cible**. Ici le sujet de la phrase est
     * l'unité redressée, donc « *its* » la désigne — suivre `role: self` à la lettre aurait lu la
     * Might du SORT, qui n'en a aucune, et la carte aurait été jouable en ne faisant jamais rien
     * (359.3.f.2.a).
     */
    public function test_an_unmarked_its_reads_the_designated_striker(): void
    {
        $this->artifact('last-breath', [$this->spellEffect(['kind' => 'sequence', 'steps' => [
            $this->ready('binding_158'),
            [
                'kind' => 'action',
                'effectId' => 'deal_damage',
                'amount' => self::statOf(['role' => 'self']),
                'target' => $this->filterTarget('enemy'),
                'source' => ['role' => 'target_binding', 'targetBindingId' => 'binding_158'],
                '_unparsedContext' => [],
            ],
        ]])]);

        $effect = $this->compiler()->compile('last-breath')->effect;

        self::assertNotNull($effect);
        self::assertSame('stat:might:bound:0', $effect->steps[1]->derivedAmount?->describe(), 'rule 359.3.f.1');
    }

    /**
     * **`Carnivorous Snapvine` (ogn-149-298) — « *We deal damage … to each other* » : la source de
     * la capacité frappe, et « *our* » la désigne** (359.3.f.1, la forme non marquée sans frappeur
     * lié).
     *
     * C'est le seul des 17 nœuds du corpus dont le `source` vaut `self`, et le compilateur doit y
     * rendre exactement ce qu'il rendait avant la task : la Might de la SOURCE.
     */
    public function test_a_source_that_strikes_itself_reads_the_ability_source(): void
    {
        $this->artifact('snapvine', [$this->spellEffect(['kind' => 'sequence', 'steps' => [
            $this->choose('binding_48', 'enemy'),
            [
                'kind' => 'action',
                'effectId' => 'deal_damage',
                'amount' => self::statOf(['role' => 'self']),
                'target' => self::boundTarget('binding_48'),
                'source' => ['role' => 'self'],
                '_unparsedContext' => [],
            ],
        ]])]);

        $effect = $this->compiler()->compile('snapvine')->effect;

        self::assertNotNull($effect);
        self::assertSame('stat:might:source', $effect->steps[1]->derivedAmount?->describe(), 'rule 359.3.f.1');
    }

    /**
     * **`Marching Orders` (sfd-114-221) — un `[Repeat]` PAYÉ décale les rangs cités** (820.2.a).
     *
     * Le dédoublement des pas rend la salve de choix gratuite ({@see RiftboundEffectCompiler}
     * `#repeat-paye`) ; ce que la task-121 a dû ajouter est que les pas qui CITENT un rang citent
     * celui de LEUR moitié. Sans le décalage, le second duel frapperait les cibles du premier,
     * c'est-à-dire exactement les mêmes choix que la 820.2.a dit de ne pas imposer.
     *
     * **Zéro occupant avant cette task, mesuré** : les 43 cartes à `[Repeat]` du corpus
     * compilaient toutes sans un seul rang posé.
     */
    public function test_a_paid_repeat_shifts_the_ranks_its_second_half_cites(): void
    {
        $this->artifact('marching', [$this->spellEffect(['kind' => 'sequence', 'steps' => [
            $this->choose('binding_168', 'friendly'),
            $this->choose('binding_169', 'enemy'),
            ['kind' => 'sequence', 'steps' => [
                $this->duelBlow('binding_168', 'binding_169'),
                $this->duelBlow('binding_169', 'binding_168'),
            ]],
        ]])]);

        $effect = $this->compiler()->compile('marching', ['repeat' => true])->effect;

        self::assertNotNull($effect);
        self::assertCount(8, $effect->steps, 'rule 820.1.d — les instructions, une seconde fois');

        self::assertSame(1, $effect->steps[2]->boundToStep, 'la première moitié cite ses propres rangs');
        self::assertSame('stat:might:bound:0', $effect->steps[2]->derivedAmount?->describe());

        self::assertSame(5, $effect->steps[6]->boundToStep, 'rule 820.2.a — la seconde cite les SIENS');
        self::assertSame('stat:might:bound:4', $effect->steps[6]->derivedAmount?->describe());
        self::assertSame(4, $effect->steps[7]->boundToStep, 'rule 820.2.a');
        self::assertSame('stat:might:bound:5', $effect->steps[7]->derivedAmount?->describe());
    }

    /**
     * **Sans `[Repeat]` déclaré, rien ne bouge** — le décalage est un geste du coût payé et non une
     * réécriture permanente (356.2.b.1, « *l'absence de déclaration est le cas par défaut* »).
     */
    public function test_an_undeclared_repeat_leaves_every_rank_alone(): void
    {
        $this->artifact('marching', [$this->spellEffect(['kind' => 'sequence', 'steps' => [
            $this->choose('binding_168', 'friendly'),
            $this->choose('binding_169', 'enemy'),
            ['kind' => 'sequence', 'steps' => [
                $this->duelBlow('binding_168', 'binding_169'),
                $this->duelBlow('binding_169', 'binding_168'),
            ]],
        ]])]);

        $effect = $this->compiler()->compile('marching')->effect;

        self::assertNotNull($effect);
        self::assertCount(4, $effect->steps);
        self::assertSame('stat:might:bound:0', $effect->steps[2]->derivedAmount?->describe());
    }

    /**
     * **Un frappeur désigné sous un montant IMPRIMÉ est refusé par son nom**
     * ({@see RiftboundEffectCompiler} `#qui-frappe`).
     *
     * La source ne décide alors plus rien que ce moteur observe — elle ne nommerait que l'émetteur
     * d'un événement de dégâts, qu'aucune des 1 180 cartes n'écoute. La laisser passer l'effacerait
     * en silence. **Zéro occupant au corpus** : les 17 nœuds à `source` écrivent tous un `stat_ref`.
     */
    public function test_a_designated_striker_under_a_printed_amount_is_refused_by_its_name(): void
    {
        $this->artifact('printed', [$this->spellEffect(['kind' => 'sequence', 'steps' => [
            $this->choose('binding_1', 'friendly'),
            [
                'kind' => 'action',
                'effectId' => 'deal_damage',
                'amount' => ['kind' => 'constant', 'amount' => 3],
                'target' => $this->filterTarget('enemy'),
                'source' => ['role' => 'target_binding', 'targetBindingId' => 'binding_1'],
                '_unparsedContext' => [],
            ],
        ]])]);

        $this->assertRefused('printed', 'deal_damage.source:printed_amount');
    }

    /**
     * **Un `source` qui nomme un JOUEUR est refusé** : la 418 fait infliger les dégâts par un objet
     * du jeu, et un joueur n'a pas de Might (710).
     */
    public function test_a_source_that_names_a_player_is_refused_by_its_name(): void
    {
        $this->artifact('player-source', [$this->spellEffect(['kind' => 'sequence', 'steps' => [
            [
                'kind' => 'choose',
                'target' => [
                    'bindingId' => 'binding_1',
                    'determiner' => 'a',
                    'filter' => ['cardTypeIds' => [], 'role' => 'player'],
                    'reference' => ['role' => 'player'],
                ],
            ],
            [
                'kind' => 'action',
                'effectId' => 'deal_damage',
                'amount' => self::statOf(['role' => 'target_binding', 'targetBindingId' => 'binding_1']),
                'target' => $this->filterTarget('enemy'),
                'source' => ['role' => 'target_binding', 'targetBindingId' => 'binding_1'],
                '_unparsedContext' => [],
            ],
        ]])]);

        $result = $this->compiler()->compile('player-source');

        self::assertNull($result->effect, 'un joueur ne frappe pas (418)');
    }

    /**
     * **Une liaison que rien n'a posée est refusée** : `push()` ne retient un `bindingId` qu'une
     * fois son pas poussé, donc une référence en AVANT ne pointe sur rien à l'exécution.
     */
    public function test_a_forward_reference_is_refused_by_its_name(): void
    {
        $this->artifact('forward', [$this->spellEffect([
            'kind' => 'action',
            'effectId' => 'deal_damage',
            'amount' => self::statOf(['role' => 'target_binding', 'targetBindingId' => 'binding_ghost']),
            'target' => $this->filterTarget('enemy'),
            'source' => ['role' => 'target_binding', 'targetBindingId' => 'binding_ghost'],
            '_unparsedContext' => [],
        ])]);

        $this->assertRefused('forward', 'deal_damage.source:unbound');
    }

    /**
     * **Tout autre effet continue de refuser `source`**, et `kill.source` (2 cartes du corpus) en
     * est la preuve vivante : la consommation est bornée au seul effet dont la 418 nomme un auteur.
     */
    public function test_another_effect_still_refuses_the_source_field(): void
    {
        $this->artifact('killer', [$this->spellEffect(['kind' => 'sequence', 'steps' => [
            $this->choose('binding_1', 'friendly'),
            [
                'kind' => 'action',
                'effectId' => 'kill',
                'amount' => null,
                'target' => $this->filterTarget('enemy'),
                'source' => ['role' => 'target_binding', 'targetBindingId' => 'binding_1'],
                '_unparsedContext' => [],
            ],
        ]])]);

        $this->assertRefused('killer', 'kill.source');
    }

    /**
     * **323.4 / 355.9.a.2 — la mort qui SUIT un duel n'a AUCUNE cause**, et la source des dégâts
     * n'en devient pas une (⚖️ n°2 de la task-121).
     *
     * ```
     * 323.4.     (les Units à Lethal Damage sont Killed)
     * 355.9.a.2. "Spell" and "ability" refer to objects on the Chain unless specified otherwise.
     * ```
     *
     * `cause_kind` nomme l'item qui RÉSOUT, et un Kill par dégâts létaux passe par
     * `Kill::announce()` **sans item du tout** : le sort a infligé des dégâts, il n'a pas tué
     * ({@see \App\Plugin\Riftbound\Game\Action\Kill} `#avec-un-sort`). Y faire porter l'unité qui
     * frappe aurait affirmé une cause que la 323.4 n'écrit pas — et rendu vrai un « *when you kill
     * a unit with a spell* » que la règle laisse faux.
     *
     * Le test vit ici plutôt que chez `CleanupTest` parce que c'est l'invariant de CETTE task : ce
     * qu'il garde est qu'une source de dégâts ne déplace pas la clef.
     */
    public function test_a_death_that_follows_a_duel_carries_no_cause(): void
    {
        $game = Boardgame::newDuel('m-duel', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
        $doomed = new CardInstance('p1:duel:0', 'card:b', 1, 1, ZoneId::Base);
        // 142.4.b — 2 de Might imprimée, 2 de dégâts marqués : la 323.4 l'emporte.
        $doomed->markDamage(2);
        $game->player(1)->base->add($doomed);

        $might = new LayersResolver(new DeclaredCharacteristics(['card:b' => 2]));
        (new Cleanup($might, new Kill(new ZoneTransfer())))
            ->becomesOutstanding($game, CleanupTrigger::BoardChanged);

        $killed = array_values(array_filter(
            $game->drainEvents(),
            static fn (EmittedEvent $event): bool => $event->event === GameEvent::PermanentKilled,
        ));

        self::assertCount(1, $killed, 'rule 323.4 — elle meurt');
        self::assertNull($killed[0]->facts->causeKind(), 'rule 355.9.a.2 — un dégât létal n’a pas de cause');
    }

    private function assertRefused(string $cardId, string $detail): void
    {
        $result = $this->compiler()->compile($cardId);

        self::assertNull($result->effect, 'la carte aurait dû être refusée');
        self::assertSame(EffectCompilationRefusal::UnsupportedField, $result->refusal);
        self::assertSame($detail, $result->detail);
    }

    /**
     * Un coup de duel : il frappe `$victim` et lit la Might de `$striker`, les deux par liaison —
     * la forme que 13 des 17 nœuds du corpus écrivent.
     *
     * @return array<string, mixed>
     */
    private function duelBlow(string $striker, string $victim): array
    {
        return [
            'kind' => 'action',
            'effectId' => 'deal_damage',
            'amount' => self::statOf(['role' => 'target_binding', 'targetBindingId' => $striker]),
            'target' => self::boundTarget($victim),
            'source' => ['role' => 'target_binding', 'targetBindingId' => $striker],
            '_unparsedContext' => [],
        ];
    }

    /** @return array<string, mixed> */
    private function choose(string $bindingId, string $controller): array
    {
        return ['kind' => 'choose', 'target' => [
            'bindingId' => $bindingId,
            'determiner' => 'a',
            'quantity' => null,
            'filter' => self::filter($controller),
            'zone' => null,
            'reference' => null,
        ]];
    }

    /** @return array<string, mixed> */
    private function ready(string $bindingId): array
    {
        return [
            'kind' => 'action',
            'effectId' => 'ready',
            'amount' => null,
            'target' => [
                'bindingId' => $bindingId,
                'determiner' => 'a',
                'quantity' => null,
                'filter' => self::filter('friendly'),
                'zone' => null,
                'reference' => null,
            ],
            'source' => null,
            '_unparsedContext' => [],
        ];
    }

    /** @return array<string, mixed> */
    private function filterTarget(string $controller): array
    {
        return [
            'bindingId' => null,
            'determiner' => 'a',
            'quantity' => null,
            'filter' => self::filter($controller),
            'zone' => null,
            'reference' => null,
        ];
    }

    /**
     * 359.3.e.14 — la forme que `TargetNodeFactory::forReference()` écrit : le « *it* » d'un pas
     * antérieur, sans filtre ni zone.
     *
     * @return array<string, mixed>
     */
    private static function boundTarget(string $bindingId): array
    {
        return [
            'bindingId' => null,
            'determiner' => 'self',
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => 'target_binding', 'targetBindingId' => $bindingId],
        ];
    }

    /**
     * @param array<string, mixed> $reference
     *
     * @return array<string, mixed>
     */
    private static function statOf(array $reference): array
    {
        return [
            'kind' => 'stat_ref',
            'stat' => 'might',
            'of' => [
                'bindingId' => null,
                'determiner' => 'self',
                'quantity' => null,
                'filter' => [],
                'zone' => null,
                'reference' => $reference,
            ],
            'aggregation' => null,
        ];
    }

    /** @return array<string, mixed> */
    private static function filter(string $controller): array
    {
        return [
            'cardTypeIds' => ['unit'],
            'tags' => [],
            'lacksTags' => [],
            'controller' => $controller,
            'namedConditions' => [],
            'lacksNamedConditions' => [],
            'hasKeywordIds' => [],
            'excludes' => null,
            'statComparisons' => [],
            'hasNamedTag' => null,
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

    /** @param list<array<string, mixed>> $abilities */
    private function artifact(string $cardId, array $abilities): void
    {
        file_put_contents(
            $this->dir . '/' . $cardId . '.json',
            (string) json_encode(['schemaVersion' => '2.161', 'cardId' => $cardId, 'abilities' => $abilities]),
        );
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
}
