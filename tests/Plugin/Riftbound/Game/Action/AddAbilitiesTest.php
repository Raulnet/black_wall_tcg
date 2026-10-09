<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * Rule 164.2 — les deux capacités de toute rune de base, et les deux annulations qui n'en sont
 * pas.
 *
 * Ce que ces tests gardent, dans l'ordre où ça compte :
 *
 * 1. **ce que la règle produit** — 1 Energy en épuisant, 1 Power du bon domaine en recyclant ;
 * 2. **où va la carte** — le fond du Rune Deck (417.1.b), pas la défausse ;
 * 3. **ce qui est repris et ce qui ne l'est pas** — une rune utilisée avant d'être recyclée est
 *    partie pour de bon, et c'est la seule chose que « flottante » veut dire.
 */
final class AddAbilitiesTest extends TestCase
{
    private const RUNE = 'p0:rune:0';

    public function testExhaustingARuneAddsOneEnergy(): void
    {
        $game = $this->gameWithARune();

        ($this->abilities())->exhaust($game, 0, self::RUNE, $this->runeEnergy());

        self::assertSame(1, $game->player(0)->energy(), 'rule 164.2.a');
        self::assertTrue($game->player(0)->base->find(self::RUNE)?->isExhausted());
    }

    public function testARuneCannotBeExhaustedTwice(): void
    {
        $game = $this->gameWithARune();
        $abilities = $this->abilities();
        $abilities->exhaust($game, 0, self::RUNE, $this->runeEnergy());

        $this->expectException(TurnRuleViolationException::class);

        $abilities->exhaust($game, 0, self::RUNE, $this->runeEnergy());
    }

    /** L'annulation reprend l'Energy qu'elle avait produite — sinon elle en fabriquerait. */
    public function testReadyingBackTakesTheEnergyOut(): void
    {
        $game = $this->gameWithARune();
        $abilities = $this->abilities();
        $abilities->exhaust($game, 0, self::RUNE, $this->runeEnergy());

        $abilities->readyBack($game, 0, self::RUNE, $this->runeEnergy());

        self::assertSame(0, $game->player(0)->energy());
        self::assertFalse($game->player(0)->base->find(self::RUNE)?->isExhausted());
    }

    /**
     * Le garde qui fait toute l'annulation : ce qui a été dépensé ne se défait pas.
     *
     * Rien ne dépense d'Energy dans ce moteur aujourd'hui — la dépense est simulée à la main
     * ici, ce qui est exactement le point : le jour où jouer une carte en dépensera, ce test
     * décrit déjà ce qui doit arriver.
     */
    public function testAnUndoIsRefusedOnceTheEnergyIsSpent(): void
    {
        $game = $this->gameWithARune();
        $abilities = $this->abilities();
        $abilities->exhaust($game, 0, self::RUNE, $this->runeEnergy());
        $game->player(0)->spendEnergy(1);

        $this->expectException(TurnRuleViolationException::class);

        $abilities->readyBack($game, 0, self::RUNE, $this->runeEnergy());
    }

    public function testRecyclingPutsTheRuneAtTheBottomOfItsRuneDeckAndAddsPower(): void
    {
        $game = $this->gameWithARune();
        $game->player(0)->runeDeck->add($this->rune('p0:other:0', ZoneId::RuneDeck));

        ($this->abilities())->recycle($game, 0, self::RUNE, 'body');

        $player = $game->player(0);
        self::assertSame(0, $player->base->count(), 'elle quitte le plateau');
        // 417.1 — le FOND, et le fond d'une zone ordonnée est la position 0.
        self::assertSame(self::RUNE, $player->runeDeck->cards()[0]->instanceId);
        self::assertSame(1, $player->powerAvailable('body'), 'rule 164.2.b.1');
        self::assertSame(['body' => 1], $game->recycledRunes(0));
    }

    /** Une rune recyclée sans avoir servi flotte : elle compte encore, et elle peut revenir. */
    public function testARuneRecycledUnusedFloatsAndComesBack(): void
    {
        $game = $this->gameWithARune();
        $abilities = $this->abilities();

        $abilities->recycle($game, 0, self::RUNE, 'body');
        self::assertSame([self::RUNE], $game->floatingRunes(0));

        $abilities->takeBack($game, 0, self::RUNE, 'body');

        self::assertSame([], $game->floatingRunes(0));
        self::assertSame(1, $game->player(0)->base->count(), 'elle est revenue sur le plateau');
        self::assertFalse($game->player(0)->base->find(self::RUNE)?->isExhausted(), 'et prête');
        self::assertSame(0, $game->player(0)->powerAvailable('body'), 'le Power est repris');
        self::assertSame([], $game->recycledRunes(0), 'le compteur aussi');
    }

    /**
     * **La séquence que les joueurs jouent vraiment, et son annulation** — épuiser pour 1 Energy
     * (164.2.a), recycler la MÊME rune pour 1 Power (164.2.b), puis tout défaire.
     *
     * C'est le défaut relevé en jouant (Raulnet, 2026-08-14) : cette rune-là ne flottait pas, donc
     * la seule séquence courante de la Main Phase était la seule qu'aucun clic ne pouvait reprendre.
     *
     * Ce que le test verrouille est la **composition** : chaque annulation reprend ce que SA
     * capacité a produit et rien d'autre. La reprise du recyclage rend le Power **et** rend la rune
     * COUCHÉE — sans quoi elle offrirait une seconde fois l'Energy qu'elle a déjà donnée —, et
     * c'est `readyBack()` qui reprend ensuite cette Energy-là.
     */
    public function testARuneExhaustedThenRecycledComesBackExhausted(): void
    {
        $game = $this->gameWithARune();
        $abilities = $this->abilities();

        $abilities->exhaust($game, 0, self::RUNE, $this->runeEnergy());
        $abilities->recycle($game, 0, self::RUNE, 'body');

        self::assertSame([self::RUNE], $game->floatingRunes(0), 'elle flotte comme les autres');
        self::assertSame(1, $game->player(0)->energy());
        self::assertSame(1, $game->player(0)->powerAvailable('body'));

        $abilities->takeBack($game, 0, self::RUNE, 'body');

        self::assertSame(0, $game->player(0)->powerAvailable('body'), 'le Power du recyclage, repris');
        self::assertSame(1, $game->player(0)->energy(), 'et l’Energy de l’épuisement, intacte');
        self::assertTrue(
            $game->player(0)->base->find(self::RUNE)?->isExhausted(),
            'elle revient dans l’état où elle est partie (164.2.a est toujours payée)',
        );

        $abilities->readyBack($game, 0, self::RUNE, $this->runeEnergy());

        self::assertSame(0, $game->player(0)->energy(), 'et la seconde annulation reprend la sienne');
        self::assertFalse($game->player(0)->base->find(self::RUNE)?->isExhausted());
    }

    /**
     * **La borne de l'annulation n'a pas bougé : ce que le geste a produit doit être intact.**
     *
     * Le Power du recyclage a payé quelque chose, donc le recyclage n'est plus défaisable — et
     * l'Energy de l'épuisement, elle, ne rentre pas dans cette question. C'est ce qui rend le
     * relâchement ci-dessus sûr : la garde porte sur la ressource, jamais sur l'état de la rune.
     */
    public function testTakingBackNeedsThePowerItProducedToBeUnspent(): void
    {
        $game = $this->gameWithARune();
        $abilities = $this->abilities();

        $abilities->exhaust($game, 0, self::RUNE, $this->runeEnergy());
        $abilities->recycle($game, 0, self::RUNE, 'body');
        $game->player(0)->spendPower('body', 1);

        $this->expectException(TurnRuleViolationException::class);

        $abilities->takeBack($game, 0, self::RUNE, 'body');
    }

    public function testARuneNobodyControlsCannotBeUsed(): void
    {
        $this->expectException(TurnRuleViolationException::class);

        ($this->abilities())->exhaust($this->gameWithARune(), 0, 'p0:nothing:0', $this->runeEnergy());
    }

    /** 164.2.a — ce qu'une rune de base ajoute, et que la règle lui donne sans l'imprimer. */
    private function runeEnergy(): AddAbility
    {
        return AddAbility::ruleGrantedRuneEnergy();
    }

    private function gameWithARune(): Boardgame
    {
        $game = Boardgame::newDuel('m-rune', 'Alice', 'Bo', rngSeed: 3);
        $game->player(0)->base->add($this->rune(self::RUNE, ZoneId::Base));

        return $game;
    }

    private function rune(string $instanceId, ZoneId $zone): CardInstance
    {
        return new CardInstance($instanceId, 'body-rune', 0, 0, $zone);
    }

    /**
     * **319.6 / 319.7** — `AddAbilities` rend un Cleanup Outstanding depuis la sous-tranche 5.1.1
     * de la task-19 (`AddAbilities` `#menage`), donc il en reçoit un.
     *
     * Rien de ce fichier ne l'observe : un Cleanup sur un plateau où seule une rune a changé de
     * statut ne constate rien et s'arrête au premier tour de la 322. C'est `CleanupTimingTest` qui
     * en prouve la présence, et il est ici pour que ces cas restent des cas d'`AddAbilities`.
     */
    private function abilities(): AddAbilities
    {
        return new AddAbilities(new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer())));
    }
}
