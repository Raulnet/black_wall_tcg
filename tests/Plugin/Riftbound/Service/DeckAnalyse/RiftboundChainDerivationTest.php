<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Ast\Index\CardCosts;
use App\Plugin\Riftbound\Ast\Index\CardTypes;
use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\ChainYield;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassifier;
use App\Plugin\Riftbound\Ast\Index\Classification\NormalizedCards;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePowerReader;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceSourceReader;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\EffectZoneMap;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Ast\Index\InteractionIndexBuilder;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use App\Plugin\Riftbound\Ast\Index\ReplayChain;
use App\Plugin\Riftbound\Ast\Index\ReplayRoute;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckInteractions;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundGroupResolver;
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

    /** `Scuttle Crab` (unl-053-219, 2 Energy) — « *When you play me, draw 1* ». */
    private const SCUTTLE_CRAB = 'unl-053-219';

    /** `Ekko, Ingenious` (rad-061-167) — « *As an additional cost to play me, return a friendly unit …* ». */
    private const EKKO_INGENIOUS = 'rad-061-167';

    /** `Pack of Wonders` (ogn-181-298) — « *Exhaust: Return another friendly gear, unit, or [Hidden] card …* ». */
    private const PACK_OF_WONDERS = 'ogn-181-298';

    /** `Bewitching Spirit` (unl-121-219) — une unité qui écoute sa propre entrée. */
    private const BEWITCHING_SPIRIT = 'unl-121-219';

    /** `Gust` (ogn-169-298, 1 Energy) — « *Return a unit at a battlefield …* » : un sort, et un `return` sans contrôleur. */
    private const GUST = 'ogn-169-298';

    /** `Fizz, Trickster` (sfd-140-221) — « *play a spell from your trash with Energy cost no more than 3* ». */
    private const FIZZ = 'sfd-140-221';

    /** `Falling Comet` (ogn-085-298, 5 Energy) — un sort hors de la portée de Fizz. */
    private const FALLING_COMET = 'ogn-085-298';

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
            new CardTypes(self::KNOWLEDGE . '/../Cards/cards.normalized.json'),
            new ReplayRoute(new NodeEffect()),
            new CardClassifier(
                self::KNOWLEDGE . '/EffectDictionary.json',
                new ResourceSourceReader(
                    self::KNOWLEDGE . '/EffectDictionary.json',
                    new EffectZoneMap(self::KNOWLEDGE . '/EffectZoneMap.json'),
                ),
                new ReplaceablePowerReader(),
                new RiftboundGroupResolver(),
            ),
            new NormalizedCards(self::KNOWLEDGE . '/../Cards/cards.normalized.json'),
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
     * **L'exemple canonique de Raulnet (2026-10-14), le premier test de la route main** (task-233, T2) : « *je joue
     * Scuttle Crab, THEN je joue Ekko, Ingenious et remonte le Scuttle en main, puis je le rejoue une deuxième fois,
     * ce qui me permet de piocher 2 fois* ». Aucun des 38 decks ne porte les deux : la liste est synthétique.
     *
     * Ekko paie son coût additionnel en rendant une unité amie (un `return` payé en COÛT, 1 par jeu) ; Scuttle,
     * rejouée, est un nouvel objet (124) et sa déclenchée d'entrée repart : **+1 pioche**, contre les **2 Energy**
     * de Scuttle repayées (420.3) — deux colonnes, jamais un net.
     */
    public function test_ekko_ingenious_replays_scuttle_crab_for_one_more_draw(): void
    {
        $pairing = $this->pairingOn(ReplayRoute::HAND_SELF, [self::SCUTTLE_CRAB, self::EKKO_INGENIOUS]);

        self::assertSame(InteractionIndex::REPLAY, $pairing['nature']);
        self::assertSame([self::EKKO_INGENIOUS], $pairing['providers']);
        self::assertSame([self::SCUTTLE_CRAB], $pairing['consumers']);
        self::assertSame(1, $pairing['ceiling']);
        self::assertSame('practical', $pairing['link']['level'] ?? null);
        self::assertSame(['draw' => 1], $pairing['yield']['gains']);
        self::assertSame(['resource:energy' => 2], $pairing['yield']['costs']);
    }

    /**
     * `Pack of Wonders` rend « *gear, unit* » : Bewitching Spirit (une unité) est à sa portée, un sort ne l'est
     * jamais — le lien le DÉMONTRE (`nominal`), il ne le suppose pas.
     */
    public function test_pack_of_wonders_reaches_a_unit_and_never_a_spell(): void
    {
        $chain = $this->replayChain();
        $read = (new RiftboundCardAstReader(self::KNOWLEDGE . '/CardAst'))->read(...);

        self::assertSame(
            'practical',
            $chain->between($read, self::PACK_OF_WONDERS, self::BEWITCHING_SPIRIT, ReplayRoute::HAND_SELF),
        );
        self::assertSame('nominal', $chain->between($read, self::PACK_OF_WONDERS, self::GUST, ReplayRoute::HAND_SELF));
    }

    /**
     * **⚖️ n°2 A** : `Gust` rend une unité sans dire de qui — la clef `either` est publiée, jamais `self`.
     */
    public function test_a_return_without_a_controller_is_published_either(): void
    {
        $keys = array_column($this->derive([self::GUST, self::BEWITCHING_SPIRIT])['pairings'], 'key');

        self::assertContains(ReplayRoute::HAND_EITHER, $keys);
        self::assertNotContains(ReplayRoute::HAND_SELF, $keys);
    }

    /**
     * **La route trash d'un sort** (T3) : tout sort y passe par règle (351.2) et FOURNIT ; Fizz le réclame dans les
     * bornes qu'il écrit — Gust (1 Energy) `practical`, Falling Comet (5 Energy) `nominal`. Le rendement est l'effet
     * du sort, et Fizz remettant l'Energy (« *ignoring its Energy cost* »), aucune Energy n'est repayée.
     */
    public function test_fizz_replays_a_spell_within_its_energy_bound(): void
    {
        $pairing = $this->pairingOn(ReplayRoute::TRASH_SPELL, [self::FIZZ, self::GUST, self::FALLING_COMET]);

        self::assertSame([self::FIZZ], $pairing['consumers']);
        self::assertSame(1, $pairing['ceiling']);
        self::assertSame('practical', $pairing['link']['byProvider'][self::GUST] ?? null);
        self::assertSame('nominal', $pairing['link']['byProvider'][self::FALLING_COMET] ?? null);
        self::assertArrayNotHasKey('resource:energy', $pairing['yield']['costs']);
        self::assertArrayHasKey('return', $pairing['yield']['gains']);
    }

    /**
     * **⚖️ n°5 C** : `Ekko, Recurrent` se recycle lui-même — un FAIT de la carte, jamais un appariement.
     */
    public function test_a_card_that_moves_itself_is_a_fact_of_the_card(): void
    {
        $derived = $this->derive(['ogn-110-298']);

        self::assertSame([], array_filter(
            $derived['pairings'],
            static fn (array $pairing): bool => ReplayRoute::isReplayKey($pairing['key']),
        ));
        self::assertSame(
            [['card' => 'ogn-110-298', 'route' => 'deck', 'gesture' => 'recycle', 'cost' => true]],
            $derived['selfReplays'],
        );
    }

    private function replayChain(): ReplayChain
    {
        $corpus = self::KNOWLEDGE . '/../Cards/cards.normalized.json';

        return new ReplayChain(new ReplayRoute(new NodeEffect()), new CardTypes($corpus), new CardCosts($corpus), new ChainYield());
    }

    /**
     * @param list<string> $cardIds
     *
     * @return array{key: string, nature: ?string, providers: list<string>, consumers: list<string>,
     *                ceiling: ?int, yield: array{gains: array<string, int>, costs: array<string, int>,
     *                                             unpriced: array<string, int>},
     *                link: array{level: string, pairs: array<string, int>, byProvider: array<string, string>,
     *                            byConsumer: array<string, string>}|null}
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
     *                                         unpriced: array<string, int>}|null,
     *                           link: array{level: string, pairs: array<string, int>,
     *                                       byProvider: array<string, string>,
     *                                       byConsumer: array<string, string>}|null}>,
     *     selfPairings: list<array{key: string, nature: ?string, cards: list<string>}>,
     *     selfReplays: list<array{card: string, route: string, gesture: string, cost: bool}>,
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
            new ReplayChain(new ReplayRoute(new NodeEffect()), new CardTypes(self::KNOWLEDGE . '/../Cards/cards.normalized.json'), new CardCosts(self::KNOWLEDGE . '/../Cards/cards.normalized.json'), new ChainYield()),
        ))->derive($cardIds);
    }
}
