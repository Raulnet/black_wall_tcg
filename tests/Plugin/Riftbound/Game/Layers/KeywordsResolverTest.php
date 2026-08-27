<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **« Cet objet a-t-il ce mot-clef ? »** (810.3) — l'imprimé, l'accordé, et la 810.2 qui refuse de
 * les compter.
 *
 * Sans base de données, comme `LayersResolverTest` et pour la même raison : ce qui est éprouvé est
 * la **somme des deux sources**, jamais la lecture du corpus — celle-là est tenue par
 * `RiftboundPlayableCardsTest`, qui a une base.
 */
final class KeywordsResolverTest extends TestCase
{
    private const GANKER = 'ganking-unit';

    private const PLAIN = 'plain-unit';

    /** 828.1.b.1 — « *[Empowered] > I have [Ganking]* » (`Kinkou Lifeblade`, ven-093-166). */
    private const EMPOWERED_GANKER = 'empowered-ganking-unit';

    /** 810.1.a — le mot-clef **imprimé**, la couche 0. */
    public function test_a_printed_keyword_is_read(): void
    {
        $game = $this->board();

        self::assertTrue($this->resolver()->has($game, $this->unit(self::GANKER), MoveKeyword::Ganking));
        self::assertFalse($this->resolver()->has($game, $this->unit(self::PLAIN), MoveKeyword::Ganking));
    }

    /** 477.2 — le mot-clef **accordé**, lu sur les effets actifs que la 3d retirera. */
    public function test_a_granted_keyword_is_read(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN);

        self::assertFalse($this->resolver()->has($game, $unit, MoveKeyword::Ganking));

        $game->addActiveEffect($this->granted($unit->instanceId));

        self::assertTrue($this->resolver()->has($game, $unit, MoveKeyword::Ganking));
    }

    /**
     * **810.2 — « *Multiple instances of Ganking are redundant* »**, et la réponse reste un booléen.
     *
     * Imprimé **et** accordé : c'est le cas où la 807.2 rendrait 2 pour un mot-clef de Might, et
     * c'est exactement ce que la famille interdit ici. Le test existe parce que la faute naturelle
     * est de recopier `abilityLayer()`, qui somme.
     */
    public function test_printed_and_granted_together_stay_a_single_permission(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::GANKER);
        $game->addActiveEffect($this->granted($unit->instanceId));

        self::assertTrue($this->resolver()->has($game, $unit, MoveKeyword::Ganking));
    }

    /**
     * **Un effet qui vise QUELQU'UN D'AUTRE ne compte pas** — la recherche est par cible
     * (`ActiveEffect::$targetInstanceId`), comme celle du `LayersResolver`.
     */
    public function test_an_effect_aimed_elsewhere_is_ignored(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN);
        $game->addActiveEffect($this->granted('someone-else'));

        self::assertFalse($this->resolver()->has($game, $unit, MoveKeyword::Ganking));
    }

    /**
     * **Un effet d'ARITHMÉTIQUE n'accorde aucun mot-clef**, même posé sur la bonne unité.
     *
     * La garde est `layer === Ability` et non l'absence de `keyword` : les deux disent la même
     * chose aujourd'hui (`ActiveEffect` `#coherence` les tient d'accord), et lire la couche est ce
     * qui reste juste le jour où une troisième en arrive.
     */
    public function test_an_arithmetic_effect_grants_nothing(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::PLAIN);
        $game->addActiveEffect(new ActiveEffect(
            null,
            $unit->instanceId,
            EffectLayer::Arithmetic,
            ModifierOperation::Increase,
            2,
            EffectDuration::ThisTurn,
        ));

        self::assertFalse($this->resolver()->has($game, $unit, MoveKeyword::Ganking));
    }

    /**
     * **828.1.c — la TROISIÈME source, et elle n'existe que sous le statut.**
     *
     * Sept nœuds du corpus disent « *[Empowered] > I have [Ganking]* » (`Kinkou Lifeblade`,
     * `Brutal Hunter`…). Le test tient les **deux** bords sur le même objet, ce qu'aucune des deux
     * autres sources ne peut faire : une carte imprime son mot-clef ou non, un effet actif est posé
     * ou non, mais celle-ci s'allume et s'éteint avec un booléen de l'objet.
     */
    public function test_a_continuous_grant_is_read_only_while_empowered(): void
    {
        $game = $this->board();
        $unit = $this->unit(self::EMPOWERED_GANKER);

        self::assertFalse($this->resolver()->has($game, $unit, MoveKeyword::Ganking));

        $unit->empower();

        self::assertTrue($this->resolver()->has($game, $unit, MoveKeyword::Ganking));
    }

    /**
     * **828.1.b.1 — « *this card gains* »** : le statut d'une unité n'accorde rien à sa voisine.
     *
     * Les deux portent la **même** carte, donc la même Dependent Ability : seul le statut les
     * sépare. Une lecture qui balaierait le plateau passerait le test ci-dessus.
     */
    public function test_a_continuous_grant_never_reaches_a_neighbour(): void
    {
        $game = $this->board();
        $empowered = $this->unit(self::EMPOWERED_GANKER);
        $empowered->empower();

        self::assertTrue($this->resolver()->has($game, $empowered, MoveKeyword::Ganking));
        self::assertFalse($this->resolver()->has($game, $this->unit(self::EMPOWERED_GANKER), MoveKeyword::Ganking));
    }

    private function resolver(): KeywordsResolver
    {
        return new KeywordsResolver(new DeclaredCharacteristics(
            [],
            [self::GANKER => [MoveKeyword::Ganking->value => 1]],
            [],
            // 828.1.b.1 — ce que le `[Empowered] >` accorde. Le statut, lui, vit sur l'objet.
            [self::EMPOWERED_GANKER => [new ContinuousGrant(
                EffectLayer::Ability,
                ModifierOperation::GrantKeyword,
                MoveKeyword::Ganking,
                0,
            )]],
        ));
    }

    private function granted(string $target): ActiveEffect
    {
        return new ActiveEffect(
            'i-source',
            $target,
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            0,
            EffectDuration::ThisTurn,
            MoveKeyword::Ganking,
        );
    }

    private function unit(string $cardId): CardInstance
    {
        return new CardInstance('i-' . $cardId, $cardId, 0, 0, ZoneId::Battlefield);
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-kw', 'Alice', 'Bo', rngSeed: 1);
    }
}
