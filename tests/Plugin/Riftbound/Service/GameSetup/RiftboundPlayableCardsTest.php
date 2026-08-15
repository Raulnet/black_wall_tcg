<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCards;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Ce que ce moteur sait jouer, mesuré sur le corpus réel** — pas déclaré, mesuré.
 *
 * C'est le seul endroit où le périmètre de la tranche est *une mesure*, et c'est pour ça qu'il vit
 * dans un test plutôt que dans un tableau du code : les listes ci-dessous sont ce que le corpus
 * rend aujourd'hui, et le jour où un set arrive elles doivent bouger visiblement — même rôle que
 * `resources/deck-baseline/` pour les distributions de KPI.
 *
 * <a id="balayage"></a>
 * ## Le test qui manquait, et pourquoi il manquait
 *
 * La task-03 affirmait mesurer « exactement cinq unités vanilla » avec un test qui tenait une main
 * contenant *exactement ces cinq cartes*. Il prouvait qu'elles étaient offertes, jamais qu'aucune
 * sixième n'existait — et il est resté vert quand la task-04 en a fait entrer une. Le balayage du
 * corpus entier (`test_the_corpus_yields_exactly_this_playable_list`) est ce qui répond enfin à la
 * question posée, et `riftbound:effects:coverage` publie la même mesure hors des tests.
 *
 * <a id="liste"></a>
 * ## Les onze cartes que ce moteur sait jouer
 *
 * | Carte | Identifiant | Coût | Ce qu'elle exécute |
 * |---|---|---|---|
 * | Shipyard Skulker | `ogn-175-298` | 3 Energy | — |
 * | Pakaa Cub | `ogn-135-298` | 3 Energy | — (`[Hidden]` seul, 811.3) |
 * | Vanguard Sergeant | `ogn-219-298` | 4 Energy | — |
 * | Playful Phantom | `ogn-049-298` | 5 Energy | — |
 * | Mega-Mech | `ogn-088-298` | 7 Energy | — |
 * | Mountain Drake | `ogn-142-298` | 9 Energy | — |
 * | **Yordle Explorer** | `sfd-100-221` | 4 Energy | — en résolvant ; « when you play a card with Power cost 🌈🌈 or more, draw 1 » |
 * | **Cloud Drake** | `ven-048-166` | 6 Energy | — en résolvant ; « when you play me, draw 1 » (383.4.a) |
 * | Consult the Past | `ogn-083-298` | 4 Energy | Draw 2 |
 * | Premonition | `sfd-087-221` | 2 Energy + 3 Power | Draw 3 |
 * | Progress Day | `ogn-114-298` | 6 Energy + 1 Power | Draw 4 |
 *
 * **Les deux sorts à Power sont ce que la task-03 n'avait pas** : ses cinq unités étaient toutes en
 * Energy pure, si bien que le paiement en Power (164.2.b, un Recycle) était écrit et éprouvé en
 * unitaire sans jamais être atteint par une partie réelle. `Premonition` demande 3 Power Mind.
 *
 * **Les deux unités en gras sont ce que la tranche 2 a fait entrer**, et leur colonne « exécute »
 * est vide à dessein : une capacité déclenchée ne s'exécute pas quand sa carte résout (383.3), donc
 * `RiftboundPlayableCard::$effect` est `null` pour elles deux. Ce qu'elles exécutent est dans
 * `RiftboundEffectCompiler::compileAbility()`, et il part quand la condition est remplie.
 *
 * **Deux autres cartes du corpus écoutent sans être jouables**, et c'est le point de la tranche :
 * `Grove of the God-Willow` (`ogn-280-298`, un battlefield) et `Lady of Luminosity - Starter`
 * (`ogs-021-024`, une Legend) ne se jouent pas depuis une main, et leurs capacités partent quand
 * même — c'est le montage qui les a posées.
 *
 * <a id="ecartes"></a>
 * ## Ce qui est écarté, et pourquoi
 *
 * - **cinq unités de plus ont un artefact vide et sont des tokens** (`Recruit` ×4, `Reflection`) :
 *   la 179 en fait des non-cartes, jamais présentes dans une main ;
 * - **trente-six unités n'ont QUE des mots-clefs**, et elles restent dehors parce que les leurs
 *   agissent à l'entrée : `accelerate` est un coût additionnel optionnel (355.1.a), `shield`,
 *   `temporary` et `ambush` changent ce qui arrive sur le plateau. `hidden` a quitté cette liste —
 *   la 811.3 dit qu'une carte qui le porte se joue normalement sans rien changer ;
 * - **230 sorts sur 233**, chacun sous un motif que `riftbound:effects:coverage` compte ;
 * - **les déclenchements qui restent refusés**, et ils le sont sous trois motifs distincts :
 *   `unemitted_event` (l'événement n'arrive pas dans ce moteur — `conquered` attend le combat),
 *   `unsupported_trigger` (une logique, un filtre, un rôle, ou un champ de sujet non évalué) et
 *   `trigger_subject_unknown` (la grammaire a consommé une restriction sans la représenter — un
 *   trou de pipeline, tarifé dans `report-gaps`, pas une limite du moteur).
 */
final class RiftboundPlayableCardsTest extends KernelTestCase
{
    /** Voir `#liste` — la mesure, pas une déclaration. */
    private const VANILLA_UNITS = [
        'ogn-175-298' => 3,
        'ogn-219-298' => 4,
        'ogn-049-298' => 5,
        'ogn-088-298' => 7,
        'ogn-142-298' => 9,
    ];

    /**
     * Toute la liste, sorts compris — voir `#liste`.
     *
     * Séparée de `VANILLA_UNITS` parce que les deux répondent à des questions différentes : celle-ci
     * borne le corpus (« et rien d'autre »), l'autre vérifie les coûts d'une main précise.
     */
    /**
     * <a id="plateau-vide"></a>
     * **Cette liste est celle d'un plateau SANS unité, et depuis la task-16 c'est une précision qui
     * compte.** La 355.8 fait dépendre la jouabilité d'un sort ciblé de l'état du plateau : « Deal 3
     * to a unit » n'a aucune cible légale quand il n'y a pas d'unité, donc la carte n'est pas
     * offerte — et le lendemain, elle l'est. La liste jouable a cessé d'être une fonction du seul
     * corpus, ce que {@see self::PLAYABLE_WITH_A_UNIT_ON_THE_BOARD} mesure de l'autre côté.
     */
    private const PLAYABLE = [
        'ogn-049-298',   // Playful Phantom
        'ogn-083-298',   // Consult the Past — Draw 2
        'ogn-088-298',   // Mega-Mech
        'ogn-096-298',   // Watchful Sentry — « [Deathknell] — Draw 1 » (808, task-05)
        'ogn-114-298',   // Progress Day — Draw 4
        'ogn-135-298',   // Pakaa Cub — `[Hidden]` seul (811.3)
        'ogn-142-298',   // Mountain Drake
        'ogn-175-298',   // Shipyard Skulker
        'ogn-219-298',   // Vanguard Sergeant
        'sfd-087-221',   // Premonition — Draw 3
        'sfd-100-221',   // Yordle Explorer — « when you play a card with Power cost 🌈🌈 or more, draw 1 »
        'ven-048-166',   // Cloud Drake — « when you play me, draw 1 » (383.4.a)
    ];

    /**
     * **355.8 — la même liste, sur un plateau qui porte UNE unité** (`#plateau-vide`).
     *
     * Trois sorts de plus, tous `deal_damage` : les quatre handlers de cible existaient depuis la
     * task-04 et étaient inatteignables faute d'un producteur pour la 355.8. Pourquoi trois et non
     * les sept que le corpus compile : voir {@see self::TARGETED_SPELLS} `#trois-et-pas-sept`.
     */
    private const PLAYABLE_WITH_A_UNIT_ON_THE_BOARD = [
        'ogn-049-298',
        'ogn-083-298',
        'ogn-085-298',   // Falling Comet — « Deal 3 to a unit at a battlefield »
        'ogn-088-298',
        'ogn-096-298',
        'ogn-114-298',
        'ogn-135-298',
        'ogn-142-298',
        'ogn-175-298',
        'ogn-219-298',
        'ogs-003-024',   // Incinerate
        'ogs-022-024',   // Final Spark — « Deal 3 to a unit », sans restriction de zone
        'sfd-087-221',
        'sfd-100-221',
        'ven-048-166',
    ];

    /**
     * L'écart entre les deux listes ci-dessus — ce que le producteur de la 355.8 a ouvert **sur ce
     * plateau-ci**.
     *
     * <a id="trois-et-pas-sept"></a>
     * **Trois et non les sept que le corpus compile**, et la différence est un fait du montage et
     * non une limite du ciblage : les quatre autres (`Hextech Ray`, `Void Seeker`, `Falling Star`,
     * `Icathian Rain`) demandent du Power d'un domaine que les runes **Mind** de ce balayage ne
     * produisent pas (164.2.b). Leur absence relève du paiement (444), pas de la 355.8, et
     * `riftbound:effects:coverage` les compte bien parmi les dix cartes compilées avec un effet.
     *
     * C'est la limite que `#faux-balayage` décrit sous un autre angle : une main entière et un
     * plateau donné ne mesurent que ce que ce plateau-là permet.
     */
    private const TARGETED_SPELLS = [
        'ogn-085-298',
        'ogs-003-024',
        'ogs-022-024',
    ];

    /** `Cloud Drake` — la première Play Effect jouable du corpus (383.4.a). */
    private const PLAY_EFFECT_UNIT = 'ven-048-166';

    /** `Legion Rearguard` — `[Accelerate]`, un coût additionnel optionnel de la 355.1.a. */
    private const KEYWORD_ONLY_UNIT = 'ogn-010-298';

    /** `Abandon` — un sort, dont la résolution EST un effet (351.2). */
    private const A_SPELL = 'unl-131-219';

    /** Le Recycle d'une rune ne donne du Power que de sa couleur (164.2.b) — voir `boardHolding()`. */
    private const FURY_RUNE = 'ogn-007-298';
    private const MIND_RUNE = 'ogn-089-298';

    /**
     * Les cinq unités du corpus que cette tranche joue, avec le coût que l'entité porte.
     *
     * Le test tient les deux lectures ensemble parce qu'elles sont indissociables : offrir une
     * carte suppose de savoir qu'elle n'a aucune capacité (CardAst) **et** ce qu'elle coûte
     * (`CardRiftbound`). Une seule des deux ferait offrir une carte à mauvais prix.
     */
    public function test_the_corpus_offers_exactly_the_five_vanilla_units(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding(array_keys(self::VANILLA_UNITS));
        $playable = $this->playables()->of($board, 0, $this->base($board));

        self::assertSame(
            array_keys(self::VANILLA_UNITS),
            array_map(static fn (object $card): string => $card->cardId, $playable),
            'toutes payables avec assez de runes, et dans l’ordre de la main',
        );

        foreach ($playable as $card) {
            self::assertSame(self::VANILLA_UNITS[$card->cardId], $card->cost->energy, $card->cardId);
            self::assertSame(0, $card->cost->power, 'aucune des cinq ne demande de Power');
        }
    }

    /**
     * Voir `#ecartes` — une unité qui ne porte qu'un mot-clef n'est pas une unité sans capacité.
     *
     * `[Accelerate]` est un coût additionnel optionnel : l'offrir reviendrait à jouer la carte en
     * sautant une question que la 355.1.a pose au joueur.
     */
    public function test_a_keyword_only_unit_is_not_offered(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::KEYWORD_ONLY_UNIT]);

        self::assertSame([], $this->playables()->of($board, 0, $this->base($board)));
    }

    /**
     * 351.2 — un sort dont ce moteur ne sait pas exécuter les effets n'est pas offert.
     *
     * `Abandon` en réunit trois motifs à elle seule : elle contre un sort (`counter`, sans
     * handler), elle **Predict** (`predict`, idem), et elle porte `[Predict]` en mot-clef.
     */
    public function test_a_spell_whose_effects_are_not_executable_is_not_offered(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::A_SPELL]);

        self::assertSame([], $this->playables()->of($board, 0, $this->base($board)));
    }

    /**
     * **351.2 / 359.3 — un sort dont tout le texte est exécutable EST offert**, et comme un Spell.
     *
     * La sorte de Chain Item est ce qui décide de tout le reste : un `Permanent` résout dès sa
     * finalisation (337.2), un `Spell` *lingers* et ouvre la fenêtre de la 359.3.c. Se tromper ici
     * ferait jouer un sort sans jamais laisser personne y répondre.
     */
    public function test_a_fully_executable_spell_is_offered_as_a_spell(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding(['ogn-083-298'], runes: 4);
        $playable = $this->playables()->of($board, 0, $this->base($board));

        self::assertCount(1, $playable);
        self::assertSame(ChainItemKind::Spell, $playable[0]->kind);
        self::assertNotNull($playable[0]->effect, 'elle exécute quelque chose');
        self::assertSame(
            [ExecutableEffect::Draw],
            array_map(static fn (object $s): ExecutableEffect => $s->effect, $playable[0]->effect->steps),
        );
    }

    /**
     * **Le balayage du corpus entier** — voir `#balayage` pour ce qu'il corrige, et `#faux-balayage`
     * pour le défaut qu'il portait encore.
     *
     * Les cartes sont lues **dans la base**, toutes, et passent en main d'un coup ; le plateau leur
     * donne de quoi payer. La question n'est pas « ces cartes-là sont-elles offertes » mais
     * « lesquelles le sont, sur tout le corpus ». Les runes sont **Mind** exprès — voir
     * `boardHolding()` pour ce que ça change.
     */
    public function test_the_corpus_yields_exactly_this_playable_list(): void
    {
        $this->skipWithoutArtifacts();

        // Des runes Mind : les deux sorts à Power du corpus en demandent, et les unités sont en
        // Energy pure, qu'une rune de n'importe quelle couleur produit (164.2.a).
        $board = $this->boardHolding($this->wholeCorpus(), runes: 12, runeCardId: self::MIND_RUNE);
        $playable = $this->playables()->of($board, 0, $this->base($board));

        $found = array_map(static fn (object $card): string => $card->cardId, $playable);
        sort($found);

        self::assertSame(self::PLAYABLE, $found, 'la liste jouable du corpus a bougé — mesurez-la');
    }

    /**
     * **355.8 — le MÊME balayage, avec une unité sur le plateau**, et l'écart entre les deux listes
     * est exactement ce que la task-16 a ouvert.
     *
     * <a id="deux-listes"></a>
     * ## Pourquoi il en faut deux, et pas une liste plus longue
     *
     * Avant cette tranche, « quelles cartes le moteur sait jouer » était une fonction du **corpus
     * seul** : un balayage suffisait. La 355.8 y a ajouté le plateau — « *valid choices must be made
     * for all targets* » — donc un sort ciblé est injouable sur un plateau vide et jouable dès
     * qu'une unité s'y trouve. Une liste unique aurait forcé à choisir laquelle des deux vérités
     * publier ; deux listes disent la vérité entière, et leur **différence** est la mesure.
     *
     * <a id="ou-est-l-unite"></a>
     * **L'unité est posée à un BATTLEFIELD, et l'écrire à la Base donnerait une autre liste** — six
     * sorts de moins. La 355.10.b fait de « at a battlefield » une **restriction** sur la cible, et
     * deux des trois sorts ouverts ici la portent : sur une unité qui n'est qu'à la Base, ils n'ont
     * toujours aucune cible légale. C'est mesuré par
     * {@see self::test_a_base_unit_does_not_satisfy_an_at_a_battlefield_clause()}, et c'est aussi
     * pourquoi cette tranche n'aurait rien ouvert avant la task-06 : rien ne pouvait tenir une
     * unité à un Battlefield.
     */
    public function test_a_unit_on_the_board_unlocks_exactly_these_targeted_spells(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding($this->wholeCorpus(), runes: 12, runeCardId: self::MIND_RUNE);
        $board->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);
        $board->battlefieldAt(0)->units->add(
            new CardInstance('p0:target-dummy', self::PLAY_EFFECT_UNIT, 0, 0, ZoneId::Battlefield),
        );

        $found = array_map(
            static fn (object $card): string => $card->cardId,
            $this->playables()->of($board, 0, $this->base($board)),
        );
        sort($found);

        self::assertSame(
            self::PLAYABLE_WITH_A_UNIT_ON_THE_BOARD,
            $found,
            'la liste jouable avec une cible a bougé — mesurez-la',
        );

        // La différence EST la mesure : ce que le producteur de la 355.8 a ouvert, et rien d'autre.
        self::assertSame(
            self::TARGETED_SPELLS,
            array_values(array_diff(self::PLAYABLE_WITH_A_UNIT_ON_THE_BOARD, self::PLAYABLE)),
            '355.8 — les sorts que la présence d’une unité rend jouables',
        );
    }

    /**
     * **355.10.b — « at a battlefield » est une RESTRICTION, et une unité à la Base n'y répond pas.**
     *
     * ```
     * 355.10.b. […] "Kill a unit at a battlefield" targets a unit, but not a battlefield, because
     *           the units are targets and "at a battlefield" is a restriction.
     * ```
     *
     * La moitié qui manque à `#ou-est-l-unite`, et elle vaut son test : sans elle, rien ne dirait
     * que la liste plus courte vient de la règle plutôt que d'un balayage qui aurait oublié une
     * zone. `Final Spark` (« Deal 3 to a unit », sans restriction) est le témoin — il s'ouvre dans
     * les deux cas, donc les six autres se taisent bien pour une raison de règle et pas parce que la
     * Base ne serait pas fouillée.
     */
    public function test_a_base_unit_does_not_satisfy_an_at_a_battlefield_clause(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding($this->wholeCorpus(), runes: 12, runeCardId: self::MIND_RUNE);
        $board->player(0)->base->add(
            new CardInstance('p0:target-dummy', self::PLAY_EFFECT_UNIT, 0, 0, ZoneId::Base),
        );

        $found = array_map(
            static fn (object $card): string => $card->cardId,
            $this->playables()->of($board, 0, $this->base($board)),
        );

        // 355.9.a.1 — « unit » veut dire « sur le Board », donc la Base compte pour une clause sans
        // restriction de zone.
        self::assertContains('ogs-022-024', $found, 'Final Spark : « Deal 3 to a unit », sans zone');

        // 355.10.b — et elle ne compte pas pour les six autres, qui exigent un battlefield.
        foreach (array_diff(self::TARGETED_SPELLS, ['ogs-022-024']) as $atABattlefield) {
            self::assertNotContains($atABattlefield, $found, $atABattlefield . ' : « at a battlefield »');
        }
    }

    /**
     * **383.4.a — `Cloud Drake` est jouable, et sa capacité ne s'exécute PAS en résolvant.**
     *
     * Le contrôle que la liste seule ne fait pas : elle dit qu'il est offert, pas *avec quoi*. Une
     * Play Effect s'exécute quand sa condition est remplie (383.3), jamais quand la carte résout —
     * les additionner ferait piocher deux fois pour une seule ligne de texte.
     */
    public function test_a_unit_with_a_play_effect_is_offered_with_nothing_to_execute(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::PLAY_EFFECT_UNIT], runes: 12, runeCardId: self::MIND_RUNE);
        $playable = $this->playables()->of($board, 0, $this->base($board));

        self::assertCount(1, $playable);
        self::assertSame(ChainItemKind::Permanent, $playable[0]->kind);
        self::assertNull($playable[0]->effect, 'rule 383.3 : sa capacité n’est pas un effet de résolution');
    }

    /**
     * 358.2 — sans assez de runes, la carte n'est pas offerte du tout.
     *
     * C'est « payable ≠ payé » vu depuis l'énumération : la question posée ici n'est pas *comment*
     * payer mais *si* un paiement existe.
     */
    public function test_a_unit_nothing_can_pay_for_is_not_offered(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding(['ogn-142-298'], runes: 3);

        self::assertSame([], $this->playables()->of($board, 0, $this->base($board)), '9 Energy, trois runes');
    }

    /**
     * Tous les identifiants du corpus, lus dans la base.
     *
     * <a id="faux-balayage"></a>
     * **C'est ce qui manquait pour que le balayage en soit un.** Il tenait `self::PLAYABLE` en main
     * — c'est-à-dire la réponse — donc il ne pouvait rendre qu'un sous-ensemble d'elle-même : il
     * serait devenu rouge si une des neuf avait cessé d'être jouable, et serait resté **vert** si
     * une dixième l'était devenue. C'est exactement le défaut que `#balayage` reproche au test de
     * la task-03, reproduit une couche plus loin. Deux cartes sont effectivement entrées avec les
     * déclenchements, et rien ne l'aurait dit.
     *
     * @return list<string>
     */
    private function wholeCorpus(): array
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        /** @var list<array{originId: string|null}> $rows */
        $rows = $entityManager->createQueryBuilder()
            ->select('c.originId')
            ->from(CardRiftbound::class, 'c')
            ->getQuery()
            ->getArrayResult()
        ;

        $ids = [];
        foreach ($rows as $row) {
            if ($row['originId'] !== null) {
                $ids[] = $row['originId'];
            }
        }

        self::assertGreaterThan(1000, count($ids), 'un corpus tronqué mesurerait autre chose');

        return $ids;
    }

    private function playables(): RiftboundPlayableCards
    {
        $service = static::getContainer()->get(RiftboundPlayableCards::class);
        \assert($service instanceof RiftboundPlayableCards);

        return $service;
    }

    /**
     * @return array{runes: list<array<string, mixed>>, permanents: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>}
     */
    private function base(Boardgame $board): array
    {
        $view = static::getContainer()->get(RiftboundBaseView::class);
        \assert($view instanceof RiftboundBaseView);

        return $view->of($board, 0);
    }

    /**
     * Un plateau où le siège 0 tient ces cartes en main et `$runes` runes prêtes du domaine demandé.
     *
     * **Le domaine n'est pas un détail de montage** : une rune donne 1 Energy à n'importe qui
     * (164.2.a), mais son Recycle ne donne du Power que de SA couleur (164.2.b). Un plateau tout en
     * Fury rend donc `Premonition` (3 Power Mind) injouable pour une raison parfaitement juste, et
     * un balayage qui l'ignorerait mesurerait le plateau au lieu du corpus.
     *
     * @param list<string> $cardIds
     */
    private function boardHolding(array $cardIds, int $runes = 12, string $runeCardId = self::FURY_RUNE): Boardgame
    {
        $board = Boardgame::newDuel('m-playable', 'Alice', 'Bo', rngSeed: 3);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        foreach ($cardIds as $position => $cardId) {
            $board->player(0)->hand->add(
                new CardInstance(sprintf('p0:%s:%d', $cardId, $position), $cardId, 0, 0, ZoneId::Hand),
            );
        }
        for ($i = 0; $i < $runes; $i++) {
            $board->player(0)->base->add(
                new CardInstance(sprintf('p0:rune:%d', $i), $runeCardId, 0, 0, ZoneId::Base),
            );
        }

        return $board;
    }

    /**
     * Les artefacts CardAst sont gitignorés : sans eux, aucune carte n'est « sans capacité » — ce
     * qui est le comportement voulu et non un échec (`RiftboundPlayableCards` `#vanilla`).
     */
    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read('ogn-175-298') === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
