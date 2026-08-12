<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivatedAdds;
use PHPUnit\Framework\TestCase;

/**
 * Ce qu'une carte donne quand on l'épuise, lu dans le **CardAst** — la première fois que la
 * connaissance compilée hors ligne fait jouer une partie.
 *
 * Les artefacts sont **gitignorés** : ces tests sautent explicitement quand ils manquent, comme
 * `CardAstSchemaContractTest`. Un run vert sur une copie fraîche ne prouve donc pas qu'ils sont
 * passés — c'est le prix de ne pas suivre 1 180 fichiers générés.
 */
final class RiftboundActivatedAddsTest extends TestCase
{
    /** `Seal of Discord` — un **Gear**, et le premier non-rune à donner des ressources. */
    private const SEAL = 'ogn-204-298';

    /** `Body Rune` — 164.2 lui donne ses capacités sans les imprimer, son artefact est vide. */
    private const RUNE = 'ven-r04';

    /** Une carte dont le coût est `kill` **en plus** de l'épuisement. */
    private const COSTLY = 'ogn-113-298';

    public function testAGearAddsWhatItsTextSays(): void
    {
        $adds = $this->adds()->forCard(self::SEAL);

        self::assertNotNull($adds, 'Seal of Discord : `[E]: [Reaction] — [Add] [Chaos]`');
        self::assertSame(AddAbility::POWER, $adds->resource);
        self::assertSame('chaos', $adds->domain);
        self::assertSame(1, $adds->amount);
    }

    /**
     * **Une rune ne se lit pas ici, et son artefact vide est la preuve que c'est correct.** 164.2
     * lui donne deux capacités sans les imprimer sur la carte ; c'est la règle qui la sert
     * (`AddAbility::ruleGrantedRuneEnergy()`), et chercher dans le corpus ne rendrait jamais rien.
     */
    public function testARuneCarriesNoPrintedAbility(): void
    {
        self::assertNull($this->adds()->forCard(self::RUNE));
    }

    /**
     * Trois cartes du corpus demandent `kill` en plus de l'épuisement. Elles sont écartées **par
     * la forme du coût** et pas par une liste d'identifiants : tuer est un effet que rien
     * n'exécute, et n'en payer que la moitié donnerait des ressources gratuites.
     */
    public function testAnAbilityWhoseCostIsMoreThanAnExhaustIsSetAside(): void
    {
        self::assertNull($this->adds()->forCard(self::COSTLY));
    }

    /** Un artefact absent ne rend rien — une copie fraîche du dépôt n'en a aucun. */
    public function testAnUnknownCardAddsNothing(): void
    {
        self::assertNull($this->adds()->forCard('pas-dans-le-corpus'));
    }

    private function adds(): RiftboundActivatedAdds
    {
        $dir = \dirname(__DIR__, 5) . '/src/Plugin/Riftbound/Resources/Knowledge/CardAst';

        if (!is_file($dir . '/' . self::SEAL . '.json')) {
            self::markTestSkipped('Artefacts CardAst absents — `riftbound:ast:generate` d’abord.');
        }

        return new RiftboundActivatedAdds(new RiftboundCardAstReader($dir));
    }
}
