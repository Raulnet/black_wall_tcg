<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\PayableAction;
use App\Plugin\Riftbound\Game\Play\PurposeClause;
use App\Plugin\Riftbound\Game\Play\PurposeWindow;
use App\Plugin\Riftbound\Game\Play\ResourcePurpose;
use PHPUnit\Framework\TestCase;

/**
 * **Les POCHES FLÉCHÉES du Rune Pool** (377.2.b, 429.1, 316.3, 002 — schéma 1.45, ADR 0063).
 *
 * Ce que ce fichier tient, et il les tient ENSEMBLE parce que le seul défaut qu'une poche puisse
 * produire est que deux de ses lecteurs cessent de s'accorder :
 *
 * 1. **ce qu'une borne ADMET** — un type, une action, un moment ;
 * 2. **ce que la couverture COMPTE** — le pool libre plus les poches applicables, jamais les autres ;
 * 3. **l'ORDRE de la dépense** (054) — les poches d'abord, et le joueur ne choisit pas ;
 * 4. **ce que la 316.3 emporte** — tout, poches comprises ;
 * 5. **l'annulation qui suit la ressource** — `AddAbility::stillInPool()` lit SA poche ;
 * 6. **ce qu'un payload 1.44 signifie** — aucune poche, tout librement dépensable.
 */
final class RunePocketTest extends TestCase
{
    /** `Lux, Crownguard` — « *[Add] [2]. Use only to play spells.* » */
    private function spellsOnly(): ResourcePurpose
    {
        return new ResourcePurpose([new PurposeClause(PayableAction::Play, ['spell'])]);
    }

    /** `Fire Below the Mountain` — « *Use only to play gear or use gear abilities.* » */
    private function gearOnly(): ResourcePurpose
    {
        return new ResourcePurpose([
            new PurposeClause(PayableAction::Play, ['gear']),
            new PurposeClause(PayableAction::ActivateAbility, ['gear']),
        ]);
    }

    /** `Scorn of the Moon` — « *Spend this Energy only during showdowns.* » */
    private function showdownOnly(): ResourcePurpose
    {
        return new ResourcePurpose([new PurposeClause(window: PurposeWindow::Showdown)]);
    }

    private function abilities(): AddAbilities
    {
        return new AddAbilities(new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer())));
    }

    private function game(): Boardgame
    {
        return Boardgame::newDuel('m-pocket', 'Alice', 'Bo', rngSeed: 3);
    }

    /**
     * **Lux ajoute 2 Energy qu'une UNITÉ ne peut pas payer et qu'un SORT paie d'abord** (377.2.b).
     */
    public function test_a_spell_only_pocket_covers_a_spell_and_not_a_unit(): void
    {
        $game = $this->game();
        $this->abilities()->add($game, 0, new AddAbility(AddAbility::ENERGY, null, 2, $this->spellsOnly()));

        $player = $game->player(0);

        self::assertSame(0, $player->energy(), 'le pool LIBRE n’a rien reçu');
        self::assertSame(2, $player->spendableEnergy(Payable::playing(['spell'])), '377.2.b');
        self::assertSame(0, $player->spendableEnergy(Payable::playing(['unit'])), '054 — la poche ne l’admet pas');
        self::assertSame(0, $player->spendableEnergy(null), 'un lecteur qui ne paie rien voit le pool libre seul');
    }

    /** **Ornn paie un gear ET une capacité de gear, jamais un sort** (377.2.b). */
    public function test_a_gear_pocket_admits_both_the_play_and_the_ability(): void
    {
        $purpose = $this->gearOnly();

        self::assertTrue($purpose->admits(Payable::playing(['gear'])));
        self::assertTrue($purpose->admits(Payable::activating(['gear'])));
        self::assertFalse($purpose->admits(Payable::playing(['spell'])));
        self::assertFalse($purpose->admits(Payable::activating(['unit'])));
        self::assertFalse($purpose->admits(Payable::other()), '383.3.b — un coût de base n’est ni l’un ni l’autre');
    }

    /** **Scorn ne paie rien hors d’un Showdown** (308). */
    public function test_a_window_pocket_pays_only_inside_a_showdown(): void
    {
        $game = $this->game();
        $this->abilities()->add($game, 0, new AddAbility(AddAbility::ENERGY, null, 1, $this->showdownOnly()));

        $player = $game->player(0);

        self::assertSame(0, $player->spendableEnergy(Payable::playing(['unit'], inShowdown: false)));
        self::assertSame(1, $player->spendableEnergy(Payable::playing(['unit'], inShowdown: true)));
        self::assertSame(1, $player->spendableEnergy(Payable::other(inShowdown: true)), '383.3.b sous un Showdown');
    }

    /**
     * **054 — la poche applicable paie EN PREMIER**, et le joueur n'a rien à répondre.
     *
     * La poche part avant le libre parce que le libre paie tout : dépenser le fléché d'abord ne
     * coûte jamais rien au contrôleur et lui garde ce qui est encore négociable.
     */
    public function test_an_applicable_pocket_is_spent_before_the_free_pool(): void
    {
        $game = $this->game();
        $player = $game->player(0);
        $player->setEnergy(2);
        $this->abilities()->add($game, 0, new AddAbility(AddAbility::ENERGY, null, 2, $this->spellsOnly()));

        self::assertTrue($player->spendEnergyFor(2, Payable::playing(['spell'])));

        self::assertSame(2, $player->energy(), 'le pool libre est intact');
        self::assertSame(0, $player->pockets()[0]->energy(), 'la poche a tout payé');
    }

    /** Une poche ne paie jamais ce qu'elle n'admet pas, même quand le libre ne suffit pas. */
    public function test_a_pocket_that_does_not_admit_is_never_spent(): void
    {
        $game = $this->game();
        $player = $game->player(0);
        $this->abilities()->add($game, 0, new AddAbility(AddAbility::ENERGY, null, 2, $this->spellsOnly()));

        self::assertFalse($player->spendEnergyFor(1, Payable::playing(['unit'])));
        self::assertSame(2, $player->pockets()[0]->energy(), 'rien n’en est sorti');
    }

    /** **316.3 — « *Each player's Rune Pool empties* »**, poches comprises. */
    public function test_the_expiration_step_empties_the_pockets_too(): void
    {
        $game = $this->game();
        $player = $game->player(0);
        $player->setEnergy(1);
        $this->abilities()->add($game, 0, new AddAbility(AddAbility::ENERGY, null, 2, $this->spellsOnly()));

        $player->clearExpiringResources();

        self::assertSame(0, $player->energy());
        self::assertSame([], $player->pockets(), '316.3 ne distingue pas le fléché du libre');
    }

    /**
     * **L'annulation suit la ressource** (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`) : la
     * garde interroge la POCHE de la capacité et jamais le pool libre.
     */
    public function test_an_undo_reads_the_pocket_of_its_own_ability(): void
    {
        $game = $this->game();
        $player = $game->player(0);
        $adds = new AddAbility(AddAbility::ENERGY, null, 2, $this->spellsOnly());

        self::assertFalse($adds->stillInPool($player), 'rien n’a encore été ajouté');

        $this->abilities()->add($game, 0, $adds);
        self::assertTrue($adds->stillInPool($player));

        $player->spendEnergyFor(1, Payable::playing(['spell']));
        self::assertFalse($adds->stillInPool($player), 'la moitié est partie, le geste n’est plus entier');
    }

    /** Une poche libre du pool ne répond pas pour une autre borne. */
    public function test_two_bounds_are_two_pockets(): void
    {
        $game = $this->game();
        $abilities = $this->abilities();
        $abilities->add($game, 0, new AddAbility(AddAbility::ENERGY, null, 1, $this->spellsOnly()));
        $abilities->add($game, 0, new AddAbility(AddAbility::ENERGY, null, 1, $this->gearOnly()));
        $abilities->add($game, 0, new AddAbility(AddAbility::ENERGY, null, 1, $this->spellsOnly()));

        $player = $game->player(0);

        self::assertCount(2, $player->pockets(), 'deux bornes, deux poches — et jamais trois');
        self::assertSame(2, $player->spendableEnergy(Payable::playing(['spell'])), 'les deux Add de même borne se rejoignent');
        self::assertSame(1, $player->spendableEnergy(Payable::playing(['gear'])));
    }

    /** **Un payload 1.44 se relit « tout est librement dépensable »** — aucune poche. */
    public function test_a_1_44_payload_reads_back_with_no_pocket(): void
    {
        $game = $this->game();
        $payload = json_decode((string) json_encode($game), true);
        self::assertIsArray($payload);
        self::assertArrayNotHasKey('pockets', $payload['players'][0], 'la clef est ABSENTE quand il n’y en a aucune');

        $reread = Boardgame::fromArray($payload);

        self::assertSame([], $reread->player(0)->pockets());
    }

    /** Une poche traverse un snapshot avec sa borne, et une borne inconnue LÈVE. */
    public function test_a_pocket_survives_a_snapshot_and_an_unknown_bound_throws(): void
    {
        $game = $this->game();
        $this->abilities()->add($game, 0, new AddAbility(AddAbility::ENERGY, null, 2, $this->showdownOnly()));

        $payload = json_decode((string) json_encode($game), true);
        self::assertIsArray($payload);

        $reread = Boardgame::fromArray($payload);
        $pocket = $reread->player(0)->pockets()[0] ?? null;

        self::assertNotNull($pocket);
        self::assertSame(2, $pocket->energy());
        self::assertTrue($pocket->purpose->admits(Payable::other(inShowdown: true)));

        $payload['players'][0]['pockets'][0]['purpose'] = [['window' => 'combat']];

        $this->expectException(\ValueError::class);
        Boardgame::fromArray($payload);
    }
}
