<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCards;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Ce que « une unité sans capacité » veut dire, mesuré sur le corpus réel.**
 *
 * C'est le seul endroit où le périmètre de la tranche est *une mesure* et non une déclaration, et
 * c'est pour ça qu'il vit dans un test plutôt que dans un tableau du code : la liste ci-dessous est
 * ce que le corpus rend aujourd'hui, et le jour où un set arrive elle doit bouger visiblement —
 * même rôle que `resources/deck-baseline/` pour les distributions de KPI.
 *
 * <a id="cinq"></a>
 * ## Les cinq unités que cette tranche sait jouer
 *
 * | Carte | Identifiant | Coût |
 * |---|---|---|
 * | Shipyard Skulker | `ogn-175-298` | 3 Energy |
 * | Vanguard Sergeant | `ogn-219-298` | 4 Energy |
 * | Playful Phantom | `ogn-049-298` | 5 Energy |
 * | Mega-Mech | `ogn-088-298` | 7 Energy |
 * | Mountain Drake | `ogn-142-298` | 9 Energy |
 *
 * Toutes en **Energy pure** : aucune n'a de coût en Power, ce qui n'est pas un choix mais ce que le
 * corpus rend — et c'est pourquoi le paiement en Power (164.2.b, un Recycle) est écrit et éprouvé
 * en unitaire sans être atteint par une partie réelle de cette tranche.
 *
 * <a id="ecartes"></a>
 * ## Ce qui est écarté, et pourquoi
 *
 * - **cinq unités de plus ont un artefact vide et sont des tokens** (`Recruit` ×4, `Reflection`) :
 *   la 179 en fait des non-cartes, jamais présentes dans une main ;
 * - **trente-sept unités n'ont QUE des mots-clefs**, et elles restent dehors parce que plusieurs de
 *   ces mots-clefs agissent à l'entrée : `accelerate` est un coût additionnel optionnel (355.1.a),
 *   `shield`, `temporary`, `hidden` et `ambush` changent ce qui arrive sur le plateau. Les trier
 *   demande un exécuteur d'effets — nommé dans `.agent/roadmap.md`, débloqué par la task-04.
 */
final class RiftboundPlayableCardsTest extends KernelTestCase
{
    /** Voir `#cinq` — la mesure, pas une déclaration. */
    private const VANILLA_UNITS = [
        'ogn-175-298' => 3,
        'ogn-219-298' => 4,
        'ogn-049-298' => 5,
        'ogn-088-298' => 7,
        'ogn-142-298' => 9,
    ];

    /** `Legion Rearguard` — `[Accelerate]`, un coût additionnel optionnel de la 355.1.a. */
    private const KEYWORD_ONLY_UNIT = 'ogn-010-298';

    /** `Abandon` — un sort, dont la résolution EST un effet (351.2). */
    private const A_SPELL = 'unl-131-219';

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

    /** 351.2 — un sort crée des effets de jeu, et rien ici ne les exécute (task-04). */
    public function test_a_spell_is_not_offered(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->boardHolding([self::A_SPELL]);

        self::assertSame([], $this->playables()->of($board, 0, $this->base($board)));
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
     * Un plateau où le siège 0 tient ces cartes en main et `$runes` runes Fury prêtes.
     *
     * @param list<string> $cardIds
     */
    private function boardHolding(array $cardIds, int $runes = 12): Boardgame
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
                new CardInstance(sprintf('p0:rune:%d', $i), 'ogn-007-298', 0, 0, ZoneId::Base),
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
