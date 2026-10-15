<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Simulation;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\Riftbound\Ast\Index\CardCosts;
use App\Plugin\Riftbound\Ast\Index\CardTypes;
use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\ChainYield;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use App\Plugin\Riftbound\Ast\Index\ReplayChain;
use App\Plugin\Riftbound\Ast\Index\ReplayRoute;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckInteractions;
use App\Plugin\Riftbound\Service\Simulation\ChainCriteriaFactory;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Le pont entre l'inventaire **dérivé** de l'étape 12 et le critère **déclaré** de l'étape 10.
 *
 * La chose à protéger ici est une frontière, pas un calcul : cette classe résout une chaîne
 * nommée, et ne doit jamais en choisir une. « La chaîne au plus haut plafond » serait commode et
 * serait un verdict — le premier interdit de l'étape 10.
 */
final class ChainCriteriaFactoryTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge';

    private string $indexPath;

    private string $emptyArtifactDir;

    protected function setUp(): void
    {
        $this->indexPath = sys_get_temp_dir() . '/chain-criteria-' . uniqid() . '.json';
        $this->emptyArtifactDir = sys_get_temp_dir() . '/chain-criteria-ast-' . uniqid();
        mkdir($this->emptyArtifactDir);
    }

    protected function tearDown(): void
    {
        if (is_file($this->indexPath)) {
            unlink($this->indexPath);
        }

        if (is_dir($this->emptyArtifactDir)) {
            rmdir($this->emptyArtifactDir);
        }
    }

    /**
     * **Une courbe, pas un critère.** Une chaîne à deux extrémités rend deux points — `d0` et
     * `d1` — et jamais un troisième : `d2` serait satisfaite par une main vide. C'est la même
     * retenue que le critère lui-même applique, vérifiée ici au niveau où la courbe se construit.
     */
    public function test_a_two_ended_chain_yields_two_points_and_not_three(): void
    {
        $curve = $this->factory()->curveFor($this->deck('mover', 'watcher'), 'event:move_completed');

        self::assertCount(2, $curve);
        self::assertSame('chain_distance:event:move_completed:d0', $curve[0]->name());
        self::assertSame('chain_distance:event:move_completed:d1', $curve[1]->name());
        self::assertSame(2, $curve[0]->roleCount());
    }

    /**
     * **Une chaîne déclarée que le deck ne porte pas est une erreur bruyante**, et le message
     * liste ce qu'il porte vraiment. Se rabattre en silence sur une autre chaîne mesurerait un
     * plan que personne n'a déclaré, et le nom du critère l'aurait dit sans que personne le lise.
     */
    public function test_a_chain_the_deck_does_not_carry_is_refused_by_name(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/carries no chain "event:card_played"/');
        $this->expectExceptionMessageMatches('/It does carry: event:move_completed/');

        $this->factory()->curveFor($this->deck('mover', 'watcher'), 'event:card_played');
    }

    /** Un deck qui n'apparie rien du tout le dit aussi, plutôt que de rendre une courbe vide. */
    public function test_a_deck_with_no_chain_at_all_says_so(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/nothing at all/');

        $this->factory()->curveFor($this->deck('watcher'), 'event:move_completed');
    }

    private function factory(): ChainCriteriaFactory
    {
        file_put_contents($this->indexPath, (string) json_encode([
            'provides' => ['event:move_completed' => ['mover']],
            'requires' => ['event:move_completed' => ['watcher']],
        ]));

        return new ChainCriteriaFactory(new RiftboundDeckInteractions(
            new InteractionIndex($this->indexPath),
            new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'), new NodeEffect()),
            new ChainYield(),
            new RiftboundCardAstReader($this->emptyArtifactDir),
            new ChainLink(new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'), new NodeEffect()), new CardTypes(self::KNOWLEDGE . '/../Cards/cards.normalized.json')),
            new ReplayChain(new ReplayRoute(new NodeEffect()), new CardTypes(self::KNOWLEDGE . '/../Cards/cards.normalized.json'), new CardCosts(self::KNOWLEDGE . '/../Cards/cards.normalized.json'), new ChainYield()),
        ));
    }

    private function deck(string ...$originIds): Deck
    {
        $deck = new Deck();
        $deck->setName('fixture');

        foreach ($originIds as $originId) {
            $card = new CardRiftbound();
            $card->setName($originId)->setOriginId($originId);

            $deckCard = new DeckCard();
            $deckCard->setCard($card)->setQuantity(1)->setSection('main');
            $deck->addDeckCard($deckCard);
        }

        return $deck;
    }
}
