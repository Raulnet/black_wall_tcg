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
 * | `Blind Fury` (ogn-025-298) | **aucun depuis la task-161** | la grammaire écrit la prise (`#blind-fury-ecrit-sa-prise`), et le lot de la 136 se regarde chez l'adversaire (`PoolSelection` `#le-lot-dun-autre`) |
 * | `Twisted Fate, Gambler` (ogn-200-298) | `reveal.target:zone:rune_deck` | ⚖️ n°4, option A : la Rune Deck comme zone (108.4), un recyclage de rune, un mode dérivé |
 */
final class RevealAnotherDeckTest extends KernelTestCase
{
    private const BLIND_FURY = 'ogn-025-298';
    private const TWISTED_FATE = 'ogn-200-298';

    public function test_blind_fury_compiles_and_twisted_fate_keeps_the_refusal_of_its_zone(): void
    {
        $this->skipWithoutArtifacts();

        $fury = $this->compiler()->compile(self::BLIND_FURY);
        self::assertTrue($fury->isExecutable, (string) $fury->detail);

        $fate = $this->compiler()->compile(self::TWISTED_FATE);
        self::assertSame(EffectCompilationRefusal::UnsupportedField, $fate->refusal);
        self::assertSame('reveal.target:zone:rune_deck', $fate->detail, 'rule 108.4, ⚖️ n°4');
    }

    /**
     * <a id="blind-fury-ecrit-sa-prise"></a>
     * **La grammaire écrit la prise de `Blind Fury` depuis la task-161.** « *Choose one and banish
     * it, then play it, ignoring its cost.* » devenait un `choose` VIDE, sans un diagnostic ; il est
     * normalisé en « *Banish one, then play it, …* » (`SequenceEffectParser::chooseOneAndActOnIt()`)
     * et la prise est OBLIGATOIRE (355.5) — `determiner: a`, jamais le « *up to one* » d'un « you
     * may ».
     */
    public function test_blind_fury_s_artifact_banishes_then_plays_the_one_it_chose(): void
    {
        $this->skipWithoutArtifacts();

        $json = json_encode($this->reader()->read(self::BLIND_FURY)['abilities'] ?? []);
        self::assertIsString($json);

        self::assertStringContainsString('"kind":"banish"', $json);
        self::assertStringContainsString('"effectId":"play"', $json);
        self::assertStringContainsString('"ignoresCost":"all"', $json);
        self::assertStringNotContainsString('"kind":"choose"', $json);
        self::assertStringNotContainsString('"determiner":"up_to"', $json, 'rule 355.5 : choisir n’est pas un « you may »');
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
