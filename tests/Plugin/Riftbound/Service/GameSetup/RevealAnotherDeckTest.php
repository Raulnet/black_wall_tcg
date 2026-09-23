<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **424 — révéler le deck d'un AUTRE** : les deux cartes qui restent dehors, chacune sous son nom
 * (task-144, T3 — `RiftboundEffectCompiler` `#le-deck-dun-autre`).
 *
 * | Carte | Refus | Ce qu'il faudrait |
 * |---|---|---|
 * | `Blind Fury` (ogn-025-298) | `reveal.target:zone:owner:target_binding` | la GRAMMAIRE d'abord (`#blind-fury-perd-sa-prise`), puis le lot de la 136 chez l'adversaire |
 * | `Twisted Fate, Gambler` (ogn-200-298) | `reveal.target:zone:rune_deck` | ⚖️ n°4, option A : la Rune Deck comme zone (108.4), un recyclage de rune, un mode dérivé |
 */
final class RevealAnotherDeckTest extends KernelTestCase
{
    private const BLIND_FURY = 'ogn-025-298';
    private const TWISTED_FATE = 'ogn-200-298';

    public function test_both_keep_a_refusal_that_names_their_zone(): void
    {
        $this->skipWithoutArtifacts();

        $fury = $this->compiler()->compile(self::BLIND_FURY);
        self::assertSame(EffectCompilationRefusal::UnsupportedField, $fury->refusal);
        self::assertSame('reveal.target:zone:owner:target_binding', $fury->detail, 'rule 127.1');

        $fate = $this->compiler()->compile(self::TWISTED_FATE);
        self::assertSame(EffectCompilationRefusal::UnsupportedField, $fate->refusal);
        self::assertSame('reveal.target:zone:rune_deck', $fate->detail, 'rule 108.4, ⚖️ n°4');
    }

    /**
     * <a id="blind-fury-perd-sa-prise"></a>
     * **DATÉ — la grammaire PERD la prise de `Blind Fury`, sans un diagnostic** (mesuré le
     * 2026-09-23). « *Choose one and banish it, then play it, ignoring its cost.* » devient un
     * `choose` VIDE — aucun `banish`, aucun `play` —, et « *their Main Deck* » est lié à la liaison
     * de ce `choose`. Le cadrage supposait l'inverse (« *le pas LIÉ ouvre la zone* »), et c'est ce
     * qui renvoie la carte à un travail de grammaire. Ce test rougira le jour où la grammaire écrira
     * la prise : il faudra alors relire le refus ci-dessus.
     */
    public function test_blind_fury_s_artifact_carries_no_banish_and_no_play(): void
    {
        $this->skipWithoutArtifacts();

        $json = json_encode($this->reader()->read(self::BLIND_FURY)['abilities'] ?? []);
        self::assertIsString($json);

        self::assertStringNotContainsString('"effectId":"banish"', $json);
        self::assertStringNotContainsString('"effectId":"play"', $json);
        self::assertStringContainsString('"kind":"choose"', $json);
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function reader(): RiftboundCardAstReader
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        return $reader;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->reader()->read(self::BLIND_FURY) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
