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
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\PayableAction;
use App\Plugin\Riftbound\Game\Play\PaymentMode;
use App\Plugin\Riftbound\Game\Play\PaymentSolver;
use App\Plugin\Riftbound\Game\Play\PaymentSource;
use App\Plugin\Riftbound\Game\Play\PurposeClause;
use App\Plugin\Riftbound\Game\Play\ResourcePurpose;
use App\Plugin\Riftbound\Game\Player;
use PHPUnit\Framework\TestCase;

/**
 * **LE POWER UNIVERSEL AJOUTÉ AU POOL** (163.2.b, « *[Add] [A]* » — schéma 1.47, ADR 0067).
 *
 * ```
 * 163.2.b. Universal Power … may be spent as Power of any Domain.
 * ```
 *
 * Quatre textes du corpus l'écrivent — `Daughter of the Void` ×3 (fléché « *only to play spells* »),
 * `Fire Below the Mountain` ×2 (fléché « *gear* »), le token `Gold` ×2 (libre, payé d'un `kill`) et
 * `Jhin, Murderous Artist` ×2 (une Energy ET un universel, par une déclenchée) — et ce fichier
 * tient ce que les uns et les autres produisent, ENSEMBLE, parce que le seul défaut qu'une
 * ressource fongible puisse produire est que deux de ses lecteurs cessent de s'accorder :
 *
 * 1. **où elle ATTERRIT** — une colonne `universal` du pool, une poche quand la carte la flèche ;
 * 2. **ce que la couverture COMPTE** — un renfort de la couleur demandée, jamais son remplaçant ;
 * 3. **ce que l'OFFRE dit** — `PaymentSolver` et `CardCost::coveredBy()` répondent pareil ;
 * 4. **l'ORDRE de la dépense** (⚖️ n°2) — le domaine d'abord, l'universel en dernier ;
 * 5. **les deux `[A]`** — celui qu'une carte IMPRIME (135.2.e.5) payé par celui qu'un `[Add]`
 *    PRODUIT (163.2.b), les deux ne se rencontrant qu'au paiement ;
 * 6. **l'annulation qui suit la ressource** — `AddAbility::stillInPool()` lit la bonne colonne ;
 * 7. **ce qu'un payload 1.46 signifie** — aucun Power universel n'a jamais été ajouté.
 */
final class UniversalPowerTest extends TestCase
{
    private function abilities(): AddAbilities
    {
        return new AddAbilities(
            new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer())),
        );
    }

    private function game(): Boardgame
    {
        return Boardgame::newDuel('m-universal', 'Alice', 'Bo', rngSeed: 7);
    }

    /** `Daughter of the Void` — « *[Add] [A]. Use only to play spells.* » */
    private function spellsOnly(): ResourcePurpose
    {
        return new ResourcePurpose([new PurposeClause(PayableAction::Play, ['spell'])]);
    }

    /** Le `[Add] [A]` du token `Gold` et de `Jhin` — libre. */
    private function universal(int $amount = 1, ?ResourcePurpose $purpose = null): AddAbility
    {
        return new AddAbility(AddAbility::POWER, null, $amount, $purpose);
    }

    /**
     * **Il entre sous SON nom et jamais réparti sur un domaine** (163.2.b) — la clef
     * qu'{@see AddAbility::poolKey()} rendait depuis la task-33 et qu'aucun pool ne portait.
     */
    public function test_an_add_of_universal_power_lands_in_its_own_column(): void
    {
        $game = $this->game();
        $this->abilities()->add($game, 0, $this->universal());

        $player = $game->player(0);

        self::assertSame([AddAbility::UNIVERSAL_POWER => 1], $player->powerPool());
        self::assertSame(0, $player->powerAvailable('fury'), 'aucun domaine ne l’a reçu');
    }

    /** **Jhin ajoute les deux dans le MÊME pas** — « *When I move, [Add] [1][A]* » (430.5). */
    public function test_jhin_adds_one_energy_and_one_universal_power(): void
    {
        $game = $this->game();
        $this->abilities()->add($game, 0, new AddAbility(AddAbility::ENERGY, null));
        $this->abilities()->add($game, 0, $this->universal());

        self::assertSame(1, $game->player(0)->energy());
        self::assertSame(1, $game->player(0)->powerAvailable(AddAbility::UNIVERSAL_POWER));
    }

    /**
     * **163.2.b — il paie la couleur demandée**, ce que le pool seul ne pouvait pas dire.
     */
    public function test_it_pays_a_domain_cost(): void
    {
        $game = $this->game();
        $this->abilities()->add($game, 0, $this->universal());
        $player = $game->player(0);

        $cost = new CardCost(0, 1, ['fury']);

        self::assertTrue($cost->coveredBy(0, $player->spendablePower(Payable::playing(['spell']))), '163.2.b');
        self::assertTrue($player->spendPowerFor('fury', 1, Payable::playing(['spell'])));
        self::assertSame(0, $player->powerAvailable(AddAbility::UNIVERSAL_POWER), 'il est parti');
        self::assertSame(0, $player->powerAvailable('fury'), 'et aucune colonne fabriquée à côté');
    }

    /**
     * **⚖️ n°2 — le domaine d'abord, l'universel en DERNIER**, et personne ne le demande.
     *
     * C'est ce qui garde au contrôleur la ressource la plus libre pour le coup suivant : la
     * dépenser avant un Power de domaine le priverait d'un choix futur sans rien lui rendre.
     */
    public function test_the_named_domain_is_spent_before_the_universal_one(): void
    {
        $game = $this->game();
        $player = $game->player(0);
        $player->addPower('fury', 1);
        $this->abilities()->add($game, 0, $this->universal());

        self::assertTrue($player->spendPowerFor('fury', 1, Payable::playing(['unit'])));

        self::assertSame(0, $player->powerAvailable('fury'), 'la couleur demandée a payé');
        self::assertSame(1, $player->powerAvailable(AddAbility::UNIVERSAL_POWER), 'l’universel est intact');
    }

    /** Et quand le domaine ne suffit pas, l'universel complète — jamais plus que le reste dû. */
    public function test_the_universal_power_only_covers_what_the_domain_could_not(): void
    {
        $game = $this->game();
        $player = $game->player(0);
        $player->addPower('calm', 1);
        $this->abilities()->add($game, 0, $this->universal(2));

        self::assertTrue($player->spendPowerFor('calm', 2, Payable::playing(['unit'])));

        self::assertSame(0, $player->powerAvailable('calm'));
        self::assertSame(1, $player->powerAvailable(AddAbility::UNIVERSAL_POWER), 'un seul a été pris');
    }

    /** Un pool qui ne couvre pas ne paie **rien** (358.2) — jamais à moitié. */
    public function test_a_pool_that_does_not_cover_pays_nothing(): void
    {
        $game = $this->game();
        $player = $game->player(0);
        $this->abilities()->add($game, 0, $this->universal());

        self::assertFalse($player->spendPowerFor('fury', 2, Payable::playing(['unit'])));
        self::assertSame(1, $player->powerAvailable(AddAbility::UNIVERSAL_POWER), 'rien n’a bougé');
    }

    /**
     * **Les DEUX `[A]` se rencontrent au paiement** : le symbole qu'une carte IMPRIME
     * (135.2.e.5, `CardCost::$anyPower`, task-102) payé par la ressource que la 163.2.b produit.
     */
    public function test_a_printed_any_power_cost_is_paid_by_universal_power(): void
    {
        $game = $this->game();
        $player = $game->player(0);
        $this->abilities()->add($game, 0, $this->universal());

        $cost = new CardCost(0, 0, [], anyPower: 1);

        self::assertTrue($cost->coveredBy(0, $player->spendablePower(Payable::playing(['spell']))));
        self::assertNotSame(
            [],
            (new PaymentSolver())->options($cost, [], 0, $player->spendablePower(Payable::playing(['spell']))),
            '809.1.c.1 / 135.2.e.5 — le solveur le compte aussi',
        );
    }

    /**
     * **L'OFFRE et la COUVERTURE répondent pareil** (`#jamais-deux-listes` posé sur un nombre) :
     * `PaymentSolver::options()` décide si la carte est offerte, `CardCost::coveredBy()` si le
     * paiement ira jusqu'au bout. Un désaccord serait une carte offerte que la pose refuserait.
     */
    public function test_the_solver_and_the_coverage_agree_on_a_domain_cost(): void
    {
        $game = $this->game();
        $player = $game->player(0);
        $this->abilities()->add($game, 0, $this->universal());

        $pool = $player->spendablePower(Payable::playing(['unit']));
        $cost = new CardCost(0, 1, ['fury']);

        self::assertTrue($cost->coveredBy(0, $pool));
        self::assertSame([[]], array_map(
            static fn ($option): array => $option->sources,
            (new PaymentSolver())->options($cost, [], 0, $pool),
        ), 'le pool couvre seul : une option SANS aucune source');
    }

    /**
     * **Le domaine ET le surcoût ensemble** (809.1.c.1) : un Power universel qui doit servir les
     * deux ne peut en servir qu'un — la répartition qui échoue n'est pas offerte.
     */
    public function test_one_universal_power_cannot_serve_both_the_colour_and_the_surcharge(): void
    {
        $pool = [AddAbility::UNIVERSAL_POWER => 1];
        $solver = new PaymentSolver();

        $one = new CardCost(0, 1, ['fury']);
        self::assertNotSame([], $solver->options($one, [], 0, $pool), 'la couleur seule, oui');

        $both = (new CardCost(0, 1, ['fury']))->withAnyPower(1);
        self::assertSame([], $solver->options($both, [], 0, $pool), 'les deux, non');
        self::assertFalse($both->coveredBy(0, $pool), 'et la couverture le dit pareil');
    }

    /** Une rune Fury à côté suffit alors, et le solveur trouve la répartition. */
    public function test_a_rune_plus_one_universal_power_covers_a_colour_and_a_surcharge(): void
    {
        $source = new PaymentSource(
            'p0:rune:0',
            'rune-fury',
            PaymentMode::Recycle,
            AddAbility::recycledRunePower('fury'),
            'fury',
        );

        $both = (new CardCost(0, 1, ['fury']))->withAnyPower(1);

        self::assertNotSame(
            [],
            (new PaymentSolver())->options($both, [$source], 0, [AddAbility::UNIVERSAL_POWER => 1]),
        );
    }

    /**
     * **Une poche fléchée porte le sien** (377.2.b, task-104) : `Daughter of the Void` ajoute un
     * Power universel « *only to play spells* », donc une unité ne le voit pas.
     */
    public function test_a_flagged_universal_power_pays_a_spell_and_not_a_unit(): void
    {
        $game = $this->game();
        $this->abilities()->add($game, 0, $this->universal(purpose: $this->spellsOnly()));

        $player = $game->player(0);

        self::assertSame([], $player->powerPool(), 'le pool LIBRE n’a rien reçu');
        self::assertSame(1, $player->pockets()[0]->anyPower(), '`RunePocket` `#une-seule-place`');
        self::assertSame(
            [AddAbility::UNIVERSAL_POWER => 1],
            $player->spendablePower(Payable::playing(['spell'])),
        );
        self::assertSame([], $player->spendablePower(Payable::playing(['unit'])), '054');
    }

    /** Et il paie la couleur d'un sort depuis sa poche, sans passer par le pool libre. */
    public function test_a_flagged_universal_power_pays_a_domain_cost_of_a_spell(): void
    {
        $game = $this->game();
        $this->abilities()->add($game, 0, $this->universal(purpose: $this->spellsOnly()));
        $player = $game->player(0);

        self::assertTrue($player->spendPowerFor('chaos', 1, Payable::playing(['spell'])));

        self::assertSame(0, $player->pockets()[0]->anyPower(), 'la poche a payé');
        self::assertSame([], $player->powerPool(), 'et le pool libre n’a pas de colonne fabriquée');
    }

    /**
     * **`#lannulation-suit-la-ressource`** — `stillInPool()` interroge la POCHE de sa capacité, et
     * la colonne `universal` y est adressée comme un domaine.
     */
    public function test_the_undo_follows_the_universal_resource(): void
    {
        $game = $this->game();
        $free = $this->universal();
        $flagged = $this->universal(purpose: $this->spellsOnly());

        $this->abilities()->add($game, 0, $free);
        $this->abilities()->add($game, 0, $flagged);

        $player = $game->player(0);

        self::assertTrue($free->stillInPool($player));
        self::assertTrue($flagged->stillInPool($player));

        self::assertTrue($player->spendPowerFor('fury', 1, Payable::playing(['spell'])));

        // 054 — la poche applicable a payé d'abord, donc c'est ELLE qui n'est plus annulable.
        self::assertFalse($flagged->stillInPool($player));
        self::assertTrue($free->stillInPool($player), 'le libre est intact');
    }

    /** **316.3 — le Rune Pool se vide, colonne universelle et poche comprises.** */
    public function test_the_expiration_step_empties_the_universal_column(): void
    {
        $game = $this->game();
        $this->abilities()->add($game, 0, $this->universal());
        $this->abilities()->add($game, 0, $this->universal(purpose: $this->spellsOnly()));

        $game->player(0)->clearExpiringResources();

        self::assertSame([], $game->player(0)->powerPool());
        self::assertSame([], $game->player(0)->pockets());
    }

    /**
     * **Schéma 1.47 — un aller-retour**, et ce qu'un payload 1.46 signifie : aucun Power universel
     * n'a jamais été ajouté. `Player::fromArray()` ne lève sur aucune clef de `powerPool` — ce
     * n'est pas un vocabulaire fermé, à la différence de {@see \App\Plugin\Riftbound\Game\Play\ResourcePurpose}.
     */
    public function test_the_universal_column_survives_a_round_trip(): void
    {
        $game = $this->game();
        $this->abilities()->add($game, 0, $this->universal(2));
        $this->abilities()->add($game, 0, $this->universal(purpose: $this->spellsOnly()));

        $read = Boardgame::fromArray(json_decode((string) json_encode($game), true));

        self::assertSame(2, $read->player(0)->powerAvailable(AddAbility::UNIVERSAL_POWER));
        self::assertSame(1, $read->player(0)->pockets()[0]->anyPower(), 'la poche aussi');
    }

    /** Un payload SANS la colonne se relit « aucun Power universel », ce qui est exact. */
    public function test_a_payload_without_the_column_reads_as_none(): void
    {
        $game = $this->game();
        $payload = json_decode((string) json_encode($game), true);

        self::assertSame([], Player::fromArray($payload['players'][0])->powerPool());
        self::assertSame(0, Player::fromArray($payload['players'][0])->powerAvailable(AddAbility::UNIVERSAL_POWER));
    }
}
