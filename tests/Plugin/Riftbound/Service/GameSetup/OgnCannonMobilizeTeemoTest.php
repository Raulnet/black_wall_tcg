<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\CombatStep;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\PoolCandidates;
use App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-150, tranches 1 et 2 — cinq lectures sans schéma.**
 *
 * | Carte | Ce qui l'ouvre |
 * |---|---|
 * | `Cannon Barrage` | `TargetRequirement` `#en-combat` (464.2.c.3) |
 * | `Mobilize`, `Catalyst of Aeons` | `ShortfallInstruction` (430.3, 430.5) |
 * | `Teemo, Strategist` ×4 | un compte sur le LOT révélé (`DerivedAmount` `#le-lot-revele`, 811.5) |
 * | `Riven, Shattered` ×2 | un compte par TAG et par ATTACHE (`TargetRequirement` `#attache-a-la-source`, 718) |
 * | `Wraith of Echoes` | un rang sur un sujet FILTRÉ (`RiftboundTriggerDetector` `#le-nieme-objet-filtre`, 383.1.b) |
 * | `Promising Future` | le lot de CHAQUE joueur puis un `play` par siège (`PlayCard` `#chaque-siege-regarde`, `#chaque-siege-joue`) |
 */
final class OgnCannonMobilizeTeemoTest extends KernelTestCase
{
    /** @return iterable<string, array{string}> */
    public static function entering(): iterable
    {
        foreach ([
            'Cannon Barrage' => 'ogn-127-298',
            'Mobilize' => 'ogn-134-298',
            'Catalyst of Aeons' => 'ogn-138-298',
            'Teemo, Strategist' => 'ogn-121-298',
            'Teemo, Strategist (a)' => 'ogn-121a-298',
            'Teemo, Strategist (SFD)' => 'sfd-230-221',
            'Teemo, Strategist (SFD star)' => 'sfd-230-star-221',
            'Riven, Shattered' => 'ven-041-166',
            'Riven, Shattered (171)' => 'ven-171-166',
            // T2 — un rang sur un sujet filtré (383.1.b) et le lot de CHAQUE joueur (436.1, 303.2.a).
            'Wraith of Echoes' => 'ogn-118-298',
            'Promising Future' => 'ogn-115-298',
        ] as $name => $cardId) {
            yield $name => [$cardId];
        }
    }

    #[DataProvider('entering')]
    public function test_the_card_compiles(string $cardId): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile($cardId);

        self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->refusal?->value . ' ' . $compiled->detail);
    }

    /**
     * **383.1 — `The Dreaming Tree` reste dehors, sous le nom de son LIEU** : « *a friendly unit
     * here* » passée peut avoir bougé depuis, donc le rang ne se relit pas sans supposer
     * (`RiftboundEffectCompiler` `#ordinal-et-filtre`).
     */
    public function test_the_dreaming_tree_is_refused_by_its_location(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile('ogn-292-298');

        self::assertFalse($compiled->isExecutable);
        self::assertSame('ordinal:filtered_subject:location', $compiled->detail);
    }

    /**
     * **464.2.c.3 — « *in combat* »** : au Battlefield du Combat courant ET désignée Attacker ou
     * Defender. Hors Combat, ou dans un Non-Combat Showdown, personne ne l'est.
     */
    public function test_in_combat_reads_the_current_combat_and_the_designation(): void
    {
        $game = $this->board();
        $attacker = new CardInstance('i-att', 'ogn-134-298', 1, 1, ZoneId::Battlefield);
        $bystander = new CardInstance('i-by', 'ogn-134-298', 1, 1, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($attacker);
        $game->battlefieldAt(0)->units->add($bystander);
        $requirement = new TargetRequirement(['unit'], TargetController::Enemy, inCombat: true);

        self::assertFalse($requirement->admitsCombat($game, $attacker), 'aucun Showdown ouvert');

        $game->beginShowdown(new Showdown(0));
        $attacker->addStatusMarker(Showdown::ATTACKER);
        self::assertFalse($requirement->admitsCombat($game, $attacker), '344.2 — un Non-Combat Showdown n’est pas un Combat');

        $game->endShowdown();
        $game->beginShowdown(new Showdown(0, CombatStep::Showdown, 1, 0));
        self::assertTrue($requirement->admitsCombat($game, $attacker), '464.2.c.3 — désignée, au lieu du Combat');
        self::assertFalse($requirement->admitsCombat($game, $bystander), '323.2 — sans désignation');
        self::assertTrue((new TargetRequirement(['unit']))->admitsCombat($game, $bystander), 'la clause ne demande rien');
    }

    /**
     * **430.3 / 430.5 — « *Channel 1 rune exhausted. If you can't, draw 1.* »** : un Rune Deck qui
     * porte la rune ne fait pas piocher ; un Rune Deck vide fait piocher.
     */
    public function test_mobilize_draws_only_when_the_rune_deck_falls_short(): void
    {
        $this->skipWithoutArtifacts();
        $effect = $this->compiler()->compile('ogn-134-298')->effect;
        self::assertNotNull($effect);

        $full = $this->board();
        $full->player(0)->runeDeck->add(new CardInstance('r-1', 'ogn-134-298', 0, 0, ZoneId::RuneDeck));
        $full->player(0)->mainDeck->add(new CardInstance('d-1', 'ogn-134-298', 0, 0, ZoneId::MainDeck));
        $this->executor()->execute($full, 0, $effect);

        self::assertCount(1, $full->player(0)->base->cards(), '430 — la rune est posée');
        self::assertTrue($full->player(0)->base->cards()[0]->isExhausted(), '430.2 — « exhausted »');
        self::assertCount(0, $full->player(0)->hand->cards(), 'rien à piocher : il a pu');

        $empty = $this->board();
        $empty->player(0)->mainDeck->add(new CardInstance('d-2', 'ogn-134-298', 0, 0, ZoneId::MainDeck));
        $this->executor()->execute($empty, 0, $effect);

        self::assertCount(1, $empty->player(0)->hand->cards(), '430.5 — il n’a pas pu, il pioche');
    }

    /** **430.3 — « *as many as possible* »** : une rune pour deux demandées est un manque. */
    public function test_catalyst_draws_when_it_channels_fewer_than_asked(): void
    {
        $this->skipWithoutArtifacts();
        $effect = $this->compiler()->compile('ogn-138-298')->effect;
        self::assertNotNull($effect);

        $game = $this->board();
        $game->player(0)->runeDeck->add(new CardInstance('r-1', 'ogn-134-298', 0, 0, ZoneId::RuneDeck));
        $game->player(0)->mainDeck->add(new CardInstance('d-1', 'ogn-134-298', 0, 0, ZoneId::MainDeck));
        $this->executor()->execute($game, 0, $effect);

        self::assertCount(1, $game->player(0)->base->cards());
        self::assertCount(1, $game->player(0)->hand->cards(), '1 < 2 — il pioche');
    }

    /** **811.5 / 424 — le lot révélé se compte par son mot-clef IMPRIMÉ**, dans ses N premières cartes. */
    public function test_a_revealed_lot_counts_its_printed_keyword(): void
    {
        $this->skipWithoutArtifacts();
        $game = $this->board();
        // Le dessus du Main Deck est la FIN de la liste.
        foreach (['ogn-121-298', 'ogn-134-298', 'ogn-121-298', 'ogn-121-298', 'ogn-134-298', 'ogn-121-298'] as $i => $cardId) {
            $game->player(0)->mainDeck->add(new CardInstance('m-' . $i, $cardId, 0, 0, ZoneId::MainDeck));
        }

        $pool = $this->service(PoolCandidates::class);
        self::assertSame(3, $pool->countWithKeyword($game, 0, 5, PrintedOnlyKeyword::Hidden), 'trois [Hidden] parmi les cinq du dessus');
        self::assertSame(1, $pool->countWithKeyword($game, 0, 1, PrintedOnlyKeyword::Hidden));
    }

    /** **718 / 150.2 — « *each Equipment attached to me* »** : l'attaché de la SOURCE, et lui seul. */
    public function test_a_count_reads_the_equipment_attached_to_the_source(): void
    {
        $this->skipWithoutArtifacts();
        $game = $this->board();
        $riven = new CardInstance('i-riven', 'ven-041-166', 0, 0, ZoneId::Battlefield);
        $mine = new CardInstance('i-sword-1', 'sfd-161-221', 0, 0, ZoneId::Battlefield);
        $loose = new CardInstance('i-sword-2', 'sfd-161-221', 0, 0, ZoneId::Battlefield);
        $mine->attachTo('i-riven');
        foreach ([$riven, $mine, $loose] as $card) {
            $game->battlefieldAt(0)->units->add($card);
        }

        // Le compte d'un pas de résolution passe par l'énumérateur de l'exécuteur (`AffectedObjects`).
        $found = $this->service(RiftboundTargetView::class)->matching(
            $game,
            0,
            new TargetRequirement([], tags: ['equipment'], attachedToSource: true),
            'i-riven',
        );

        self::assertSame(['i-sword-1'], array_map(static fn (CardInstance $c): string => $c->instanceId, $found));
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-150', 'Alice', 'Bo', rngSeed: 150, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('i-bf-0', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone), 0),
            new Battlefield(new CardInstance('i-bf-1', 'a-battlefield', 1, 1, ZoneId::BattlefieldZone), 1),
        ]);

        return $game;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read('ogn-127-298') === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
