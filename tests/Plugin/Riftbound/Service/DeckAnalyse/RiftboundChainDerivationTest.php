<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Ast\Index\CardTypes;
use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\ChainYield;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\EffectZoneMap;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Ast\Index\InteractionIndexBuilder;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckInteractions;
use PHPUnit\Framework\TestCase;

/**
 * **La chaîne entière, de bout en bout, sur le corpus réel** (étape 12).
 *
 * Les autres tests de l'étape éprouvent un maillon chacun : l'index apparie
 * (`InteractionIndexTest`), le plafond compte (`ChainCeilingTest`), le rendement chiffre
 * (`ChainYieldTest`), la dérivation de deck intersecte sur fixture
 * (`RiftboundDeckInteractionsTest`). **Aucun ne vérifie que les quatre s'accordent**, et c'est
 * précisément là que l'étape s'est trompée deux fois : deux dérivations du même artefact qui ne
 * partagent pas leur règle divergent en silence, sans qu'un seul test unitaire rougisse.
 *
 * Ce test-ci part donc de deux identifiants de cartes et ne demande **que** le résultat final :
 * 3 pioches et 3 défausses, le chiffre écrit dans le cadrage avant qu'une ligne de code existe.
 *
 * L'index est reconstruit en mémoire plutôt que lu depuis
 * `Resources/Knowledge/InteractionIndex.json` : ce fichier est un artefact généré, donc
 * possiblement périmé, et un garde qui passe au vert sur un index d'hier ne garde rien.
 */
final class RiftboundChainDerivationTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge';

    /** `Ride the Wind` — bouge une unité, puis redresse celle qu'il vient de bouger. */
    private const RIDE_THE_WIND = 'ogn-173-298';

    /** `Traveling Merchant` — « When I move, discard 1, then draw 1. » */
    private const TRAVELING_MERCHANT = 'ogn-185-298';

    /** `Tideturner` — échange sa place avec une unité amie : deux mouvements, aucun `ready`. */
    private const SECOND_MOVER = 'ogn-199-298';

    private static string $indexPath;

    public static function setUpBeforeClass(): void
    {
        if ((glob(self::KNOWLEDGE . '/CardAst/*.json') ?: []) === []) {
            self::markTestSkipped('No generated CardAst artifacts - run `riftbound:ast:generate` first.');
        }

        $index = (new InteractionIndexBuilder(
            self::KNOWLEDGE . '/CardAst',
            new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'),
            new EffectZoneMap(self::KNOWLEDGE . '/EffectZoneMap.json'),
            new NodeEffect(),
        ))->build();

        self::$indexPath = sys_get_temp_dir() . '/chain-derivation-' . uniqid() . '.json';
        file_put_contents(self::$indexPath, (string) json_encode($index));
    }

    public static function tearDownAfterClass(): void
    {
        if (is_file(self::$indexPath)) {
            unlink(self::$indexPath);
        }
    }

    /**
     * **Le garde en valeur du couple de référence.**
     *
     * Deux cartes, aucune ne nommant l'autre. L'index les fait se rencontrer sur
     * `event:move_completed` (455), le plafond dit trois mouvements (1 le Standard Move que
     * l'unité avait déjà + 1 celui du sort + 1 celui que le `ready` rembourse), et le rendement
     * dit ce que ces trois déclenchements produisent : **3 pioches, 3 défausses**.
     *
     * Les deux nombres sont vérifiés **séparément**. Un rendement net de zéro serait faux deux
     * fois, et il aurait l'air juste.
     */
    public function test_the_reference_couple_renders_three_draws_and_three_discards(): void
    {
        $pairing = $this->pairingOn('event:move_completed', [self::RIDE_THE_WIND, self::TRAVELING_MERCHANT]);

        self::assertSame([self::RIDE_THE_WIND], $pairing['providers']);
        self::assertSame([self::TRAVELING_MERCHANT], $pairing['consumers']);
        self::assertSame(3, $pairing['ceiling']);
        self::assertSame(['draw' => 3], $pairing['yield']['gains']);
        self::assertSame(['discard' => 3], $pairing['yield']['costs']);
        self::assertSame([], $pairing['yield']['unpriced']);
    }

    /**
     * **Un second fournisseur de la même clef s'ajoute, et le rendement suit.** `Tideturner`
     * bouge deux fois sans rien redresser : le plafond passe de 3 à 5, et les pioches avec —
     * le consommateur se déclenche à chaque occurrence, d'où qu'elle vienne.
     *
     * La somme porte sur les fournisseurs d'**une même clef**. Additionner deux clefs
     * produirait le score de synergie que le dossier interdit, et la méthode n'en offre pas le
     * moyen : le rendement est calculé par appariement, jamais par deck.
     */
    public function test_a_second_provider_of_the_same_key_raises_the_same_two_numbers(): void
    {
        $pairing = $this->pairingOn(
            'event:move_completed',
            [self::RIDE_THE_WIND, self::SECOND_MOVER, self::TRAVELING_MERCHANT],
        );

        self::assertSame(5, $pairing['ceiling']);
        self::assertSame(['draw' => 5], $pairing['yield']['gains']);
        self::assertSame(['discard' => 5], $pairing['yield']['costs']);
    }

    /**
     * Sans le fournisseur, il n'y a pas de chaîne — et donc **aucun rendement**, pas un
     * rendement nul. `Traveling Merchant` seul se déclencherait sur les mouvements que la
     * partie apporte, ce qu'aucune analyse statique ne sait compter : c'est la limite que
     * l'étape assume depuis son cadrage.
     */
    public function test_a_consumer_alone_derives_no_chain_at_all(): void
    {
        self::assertSame([], $this->derive([self::TRAVELING_MERCHANT])['pairings']);
    }

    /**
     * @param list<string> $cardIds
     *
     * @return array{key: string, nature: ?string, providers: list<string>, consumers: list<string>,
     *                ceiling: ?int, yield: array{gains: array<string, int>, costs: array<string, int>,
     *                                             unpriced: array<string, int>}}
     */
    private function pairingOn(string $key, array $cardIds): array
    {
        foreach ($this->derive($cardIds)['pairings'] as $pairing) {
            if ($pairing['key'] === $key) {
                // Une clef d'événement rend toujours un compte : `null` est réservé aux clefs
                // de zone et de ressource, où un plafond de déclenchements n'a pas de sens.
                self::assertNotNull($pairing['yield']);

                return [...$pairing, 'yield' => $pairing['yield']];
            }
        }

        self::fail(sprintf('Aucun appariement sur %s pour %s.', $key, implode(', ', $cardIds)));
    }

    /**
     * @param list<string> $cardIds
     *
     * @return array{
     *     pairings: list<array{key: string, nature: ?string, providers: list<string>,
     *                           consumers: list<string>, ceiling: ?int,
     *                           yield: array{gains: array<string, int>, costs: array<string, int>,
     *                                         unpriced: array<string, int>}|null}>,
     *     selfPairings: list<array{key: string, nature: ?string, cards: list<string>}>,
     *     byNature: array<string, int>,
     *     unindexed: list<string>,
     * }
     */
    private function derive(array $cardIds): array
    {
        return (new RiftboundDeckInteractions(
            new InteractionIndex(self::$indexPath),
            new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'), new NodeEffect()),
            new ChainYield(),
            new RiftboundCardAstReader(self::KNOWLEDGE . '/CardAst'),
            new ChainLink(new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'), new NodeEffect()), new CardTypes(self::KNOWLEDGE . '/../Cards/cards.normalized.json')),
        ))->derive($cardIds);
    }
}
