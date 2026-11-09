<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\Index\CardTypes;
use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\ChainYield;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassifier;
use App\Plugin\Riftbound\Ast\Index\Classification\NormalizedCards;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePowerReader;
use App\Plugin\Riftbound\Ast\Index\Classification\ResourceSourceReader;
use App\Plugin\Riftbound\Ast\Index\EffectEventMap;
use App\Plugin\Riftbound\Ast\Index\EffectZoneMap;
use App\Plugin\Riftbound\Ast\Index\InteractionIndexBuilder;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use App\Plugin\Riftbound\Ast\Index\ReplayRoute;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundGroupResolver;
use PHPUnit\Framework\TestCase;

/**
 * L'index inversé `provides`/`requires` (étape 12), éprouvé sur le **corpus réel**.
 *
 * Ce que ces tests protègent n'est pas la mécanique de la passe — elle est triviale — mais les
 * trois décisions qui font que l'index dit quelque chose de vrai :
 *
 *  1. **le côté d'une zone n'est jamais défaulté** : `either` est une réponse, `self` par
 *     commodité relierait des producteurs à des consommateurs à travers les sièges (056.2) ;
 *  2. **un coût est un verbe de jeu** : `discard` est un effet sur 14 cartes et un coût sur 12
 *     autres, et les deux remplissent la même trash ;
 *  3. **trois producteurs restent trois** : la clef d'effet survit à côté de la clef de zone.
 *
 * Les artefacts étant gitignorés, leur absence saute les tests plutôt que de les peindre en
 * vert sur zéro fichier — même raison que `CardAstSchemaContractTest`.
 */
final class InteractionIndexTest extends TestCase
{
    private const KNOWLEDGE = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Knowledge';

    /** @var array{cards: int, provides: array<string, list<string>>, requires: array<string, list<string>>, selfReplays: array<string, list<array{route: string, gesture: string, cost: bool}>>} */
    private static array $index;

    public static function setUpBeforeClass(): void
    {
        if ((glob(self::KNOWLEDGE . '/CardAst/*.json') ?: []) === []) {
            self::markTestSkipped('No generated CardAst artifacts - run `riftbound:ast:generate` first.');
        }

        self::$index = (new InteractionIndexBuilder(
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
    }

    /**
     * Le cas de référence de l'étape, et la raison d'être de l'index : deux cartes reliées
     * par **lookup**, sans les avoir comparées.
     *
     * `Ride the Wind` bouge une unité, `Traveling Merchant` se déclenche sur un mouvement
     * achevé (455). Aucune des deux ne nomme l'autre ; l'index les fait se rencontrer sur une
     * clef que le règlement a écrite.
     */
    public function test_the_reference_pair_meets_on_a_single_key(): void
    {
        self::assertContains('ogn-173-298', self::$index['provides']['event:move_completed']);
        self::assertContains('ogn-185-298', self::$index['requires']['event:move_completed']);
    }

    /**
     * **056.2, le piège de l'étape.** Un `kill` sur une unité adverse alimente la trash
     * ADVERSE. Le corpus contient les trois cas, et les trois doivent exister séparément —
     * une clef `zone:self:trash` qui absorberait les 39 nœuds sans filtre de contrôleur ferait
     * croire à un moteur de trash personnelle là où la carte peut viser l'un ou l'autre.
     */
    public function test_a_zone_key_carries_its_side_and_never_defaults_to_self(): void
    {
        foreach (['zone:self:trash', 'zone:opponent:trash', 'zone:either:trash'] as $key) {
            self::assertArrayHasKey($key, self::$index['provides'], $key);
            self::assertNotEmpty(self::$index['provides'][$key]);
        }

        // Le côté indéterminé est le cas MAJORITAIRE des kills, pas une queue de distribution :
        // c'est ce qui rend le défaut si tentant, et si faux.
        self::assertGreaterThan(
            \count(self::$index['provides']['fills:kill:opponent']),
            \count(self::$index['provides']['fills:kill:either']),
        );
    }

    /**
     * Trois producteurs remplissent la trash en payant trois choses différentes — une présence
     * sur le plateau, une carte jouable, une pioche future. Les additionner dirait qu'un deck
     * « alimente sa trash » sans dire ce qu'il y laisse.
     */
    public function test_the_three_trash_producers_stay_distinguishable(): void
    {
        $producers = [];
        foreach (array_keys(self::$index['provides']) as $key) {
            if (str_starts_with($key, 'fills:')) {
                $producers[explode(':', $key)[1]] = true;
            }
        }

        foreach (['kill', 'discard', 'burn'] as $producer) {
            self::assertArrayHasKey($producer, $producers);
        }
    }

    /**
     * Un coût porte son verbe dans `kind`, pas dans `effectId`. Le manquer coûtait 25 des 39
     * cartes qui défaussent — soit deux tiers d'un producteur, absents sans qu'aucun rapport
     * ne s'en aperçoive.
     */
    public function test_a_cost_counts_as_a_producer(): void
    {
        // `Trash Talk` (ogn-134-298) défausse en COÛT d'une capacité activée : elle n'existe
        // sur cette clef que parce que les coûts sont lus.
        self::assertGreaterThanOrEqual(20, \count(self::$index['provides']['fills:discard:self']));
    }

    /**
     * **L'axe Cost-enabling, celui qui a motivé la réparation de grammaire.**
     *
     * `Vi, Destructive` paie « Recycle 1 from your trash » : elle EXIGE une trash garnie, donc
     * elle doit se retrouver en face des cartes qui l'alimentent. Tant que la zone d'origine
     * d'un coût n'était pas lue, elle ne demandait rien du tout et l'exemple que le dossier
     * donne de cet axe était le seul que l'index ne savait pas produire.
     */
    public function test_a_cost_puts_its_source_zone_on_the_requires_side(): void
    {
        $demand = self::$index['requires']['zone:self:trash'] ?? [];

        self::assertContains('ven-167-166', $demand, 'Vi, Destructive paie depuis sa trash.');
        self::assertContains('sfd-019-221', $demand, 'Assembly Rig aussi.');

        // Et la rencontre a lieu : les fournisseurs de cette pile sont dans l'index en face.
        $supply = array_merge(
            self::$index['provides']['zone:self:trash'] ?? [],
            self::$index['provides']['zone:either:trash'] ?? [],
        );
        self::assertGreaterThan(\count($demand), \count($supply));
    }

    /**
     * **La zone d'ORIGINE d'un effet est une demande, au même titre que celle d'un coût.**
     *
     * Le pendant exact du test ci-dessus, et le correctif du 2026-08-16
     * (`limits.md#derivation-contre-guide-fromzone`) : l'index ne lisait que `target.zone` et
     * ignorait `fromZone`, donc **42 cartes** puisaient dans leur défausse sans que rien ne le
     * compte — l'axe de récursion était mesuré à un dixième de sa taille.
     *
     * Les trois cartes citées couvrent les trois FORMES que prend « depuis la défausse », et
     * aucune n'était sur cette clef avant :
     *
     * - `Fizz, Trickster` rejoue un **autre** sort (420.1) ;
     * - `Immortal Phoenix` se rejoue **lui-même**, et la règle 383.2.c.1 le cite ;
     * - `Brittle Steel` porte `[Flow]` (829), un `alternate_play_cost` — un genre de nœud que
     *   le filtre d'effet écartait entièrement, faute d'être un verbe du vocabulaire.
     */
    public function test_a_from_zone_puts_its_origin_on_the_requires_side(): void
    {
        $demand = self::$index['requires']['zone:self:trash'] ?? [];

        self::assertContains('sfd-140-221', $demand, 'Fizz joue un sort DEPUIS sa défausse.');
        self::assertContains('ogn-037-298', $demand, 'Immortal Phoenix s\'y rejoue lui-même.');
        self::assertContains('ven-003-166', $demand, 'Brittle Steel : [Flow] se paie depuis la défausse.');
    }

    /**
     * **Et la table se tait là où le nœud parle** — sans quoi le correctif ci-dessus aurait
     * AJOUTÉ une demande fausse au lieu d'en corriger une.
     *
     * `EffectZoneMap` fait vider la **main** à un `play`, ce qui est vrai du geste ordinaire et
     * faux de celui-ci : Fizz ne puise pas dans une main, et Phoenix est déjà au Trash. La zone
     * écrite sur le nœud REMPLACE celle du verbe, elle ne s'y ajoute pas.
     *
     * L'inverse est vérifié dans le même geste : `Here to Help` écrit « *play a unit from hand* »
     * **sans propriétaire**, et la 353 ne laisse jouer que depuis la sienne — le côté retombe
     * alors sur ce que la table dit du verbe (`side: actor`), jamais sur `either`. C'est un fait
     * de règle que le correctif devait garder et non perdre.
     */
    public function test_a_declared_origin_replaces_what_the_table_says_of_the_verb(): void
    {
        $hand = self::$index['requires']['zone:self:hand'] ?? [];

        self::assertNotContains('sfd-140-221', $hand, 'Fizz ne puise dans aucune main.');
        self::assertNotContains('ogn-037-298', $hand, 'Immortal Phoenix se joue depuis le Trash.');

        self::assertContains('sfd-111-221', $hand, 'Here to Help joue bien depuis SA main (353).');
    }

    /**
     * **Les deux dérivations doivent rester d'accord.** L'index dit qu'une carte fournit un
     * événement ; le plafond dit combien de fois. Si l'un compte une occurrence que l'autre
     * ignore, un appariement s'affiche « ≤0 » — un appariement que la mesure elle-même déclare
     * impossible.
     *
     * C'est arrivé : l'index lisait les verbes payés en **coût** (`Poro Snax` tue pour payer,
     * `Gust Monk` bannit pour payer) et le plafond ne lisait que les effets joués. Deux
     * appariements du corpus sont sortis à zéro, et rien d'autre ne les signalait.
     */
    public function test_every_event_provider_has_a_ceiling_of_at_least_one(): void
    {
        $ceiling = new ChainCeiling(new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json'), new NodeEffect());
        $checked = 0;

        foreach (self::$index['provides'] as $key => $cardIds) {
            if (!str_starts_with($key, 'event:')) {
                continue;
            }

            $eventId = substr($key, \strlen('event:'));
            foreach ($cardIds as $cardId) {
                $raw = json_decode(
                    (string) file_get_contents(self::KNOWLEDGE . '/CardAst/' . $cardId . '.json'),
                    true,
                );
                self::assertIsArray($raw);

                /** @var array<string, mixed> $raw */
                self::assertGreaterThanOrEqual(
                    1,
                    $ceiling->forEvent($raw, $eventId)['ceiling'],
                    sprintf('%s est fournisseur de %s avec un plafond nul.', $cardId, $key),
                );
                ++$checked;
            }
        }

        self::assertGreaterThan(100, $checked, 'Le balayage doit porter sur tout le pool.');
    }

    /**
     * **Le versant demande du même accord, et il a coûté la même erreur.** L'index déclare une
     * carte consommatrice dès qu'un nœud, **où qu'il soit dans l'artefact**, porte
     * `trigger.events`. `ChainYield` ne lisait d'abord que les capacités déclenchées de premier
     * niveau : deux appariements du corpus affichaient un plafond de 2 ou 5 pour un rendement
     * vide — `Baccai Witherclaw` et `Noxian Emissary`, dont le `[Deathknell]` vit sous une
     * capacité `static` conditionnée par `[Empowered]`.
     *
     * Le balayage compare les deux dérivations **par leur résultat** (`watchers`), et non en
     * refaisant le repérage ici : un test qui redérive la règle qu'il vérifie ne vérifie que
     * lui-même.
     */
    public function test_every_event_consumer_is_visible_to_the_yield(): void
    {
        $blind = [];
        foreach ($this->eventConsumers() as [$cardId, $eventId, $rendered]) {
            if ($rendered['watchers'] < 1) {
                $blind[] = $cardId . ' / ' . $eventId;
            }
        }

        self::assertSame([], $blind, 'L\'index les dit consommateurs, le rendement ne les voit pas.');
    }

    /**
     * **Ce qui ne rend rien du tout est un ensemble nommé, pas une exception tolérée.**
     *
     * Deux consommateurs sur les 617 du corpus ne rendent aucune unité et ne nomment aucune
     * raison : `The List` et `Fallen Feline`, dont la capacité déclenchée *nomme* un tag ou un
     * sort. Nommer n'est pas une unité comptable et ce qui dépend du nom vit dans une capacité
     * statique — c'est une réponse juste.
     *
     * L'ensemble est écrit ici en valeur plutôt que sauté par une règle : un troisième
     * consommateur muet fera rougir ce test, et quelqu'un décidera s'il est du même genre ou
     * s'il est une perte. C'est le contrat de `report-gaps`, qui vaut 2 et non 0 pour la même
     * raison.
     */
    public function test_the_only_consumers_that_render_nothing_are_the_two_that_name_a_card(): void
    {
        $mute = [];
        foreach ($this->eventConsumers() as [$cardId, $eventId, $rendered]) {
            $said = $rendered['perOccurrence']['gains'] + $rendered['perOccurrence']['costs'] + $rendered['unpriced'];
            if ($said === []) {
                $mute[] = $cardId;
            }
        }

        // **task-188** — `Neeko, Blending In` (rad-167-167) : « *If Neeko is in your deck, choose 3 different
        // legends* », une règle de construction de deck que rien ne rend. Radiance est un Set partiel.
        self::assertSame(['rad-167-167', 'unl-138-219', 'ven-132-166'], array_values(array_unique($mute)));
    }

    /**
     * Chaque couple (carte, événement) que l'index déclare demandeur, avec ce que le rendement
     * en dit — 617 sur le corpus courant.
     *
     * @return \Generator<array{0: string, 1: string, 2: array{
     *     watchers: int,
     *     occurrences: int,
     *     perOccurrence: array{gains: array<string, int>, costs: array<string, int>},
     *     total: array{gains: array<string, int>, costs: array<string, int>},
     *     unpriced: array<string, int>,
     * }}>
     */
    private function eventConsumers(): \Generator
    {
        $yield = new ChainYield();
        $checked = 0;

        foreach (self::$index['requires'] as $key => $cardIds) {
            if (!str_starts_with($key, 'event:')) {
                continue;
            }

            $eventId = substr($key, \strlen('event:'));
            foreach ($cardIds as $cardId) {
                $raw = json_decode(
                    (string) file_get_contents(self::KNOWLEDGE . '/CardAst/' . $cardId . '.json'),
                    true,
                );
                self::assertIsArray($raw);

                /** @var array<string, mixed> $raw */
                yield [$cardId, $eventId, $yield->forTrigger($raw, $eventId, 1)];
                ++$checked;
            }
        }

        self::assertGreaterThan(100, $checked, 'Le balayage doit porter sur tout le pool.');
    }

    /**
     * **14.2 — un token créé est un objet créé, et l'index le voyait passer sans rien en dire.**
     *
     * La grammaire produit un genre de nœud dédié (`create_token`) là où le vocabulaire fermé dit
     * `create_object` ; `ChainYield` faisait la traduction, l'index non. Résultat : les cartes qui
     * créent un token ne fournissaient **rien**, alors que le rendement les comptait — deux
     * dérivations d'un même fait qui divergent en silence, ce que l'étape 12 a payé deux fois.
     *
     * Ce test **aurait rougi** avant `NodeEffect` : `event:entered_board` n'avait aucun
     * fournisseur sur les 1 180 artefacts, et `Treasure Hunter` n'apparaissait dans aucune clef
     * de `provides`.
     */
    public function test_a_created_token_is_credited_as_a_created_object(): void
    {
        $creators = [];
        foreach (glob(self::KNOWLEDGE . '/CardAst/*.json') ?: [] as $path) {
            $artifact = json_decode((string) file_get_contents($path), true);
            if (!\is_array($artifact) || !\is_string($artifact['cardId'] ?? null)) {
                continue;
            }

            if (str_contains((string) file_get_contents($path), '"create_token"')) {
                $creators[] = $artifact['cardId'];
            }
        }

        self::assertNotEmpty($creators, 'Le corpus porte des nœuds `create_token`.');

        // 440.1 + 351.1 : créer produit un Game Object sur le plateau — ce que `create_object` dit
        // dans les deux tables de règles, et donc ce que la carte fournit.
        foreach ($creators as $cardId) {
            self::assertContains(
                $cardId,
                self::$index['provides']['event:entered_board'],
                sprintf('%s crée un token, donc fait entrer un objet sur le plateau.', $cardId),
            );
            self::assertContains($cardId, self::$index['provides']['zone:self:battlefield']);
        }
    }

    /**
     * **Et jamais `card_played`** — la règle 185 s'appelle « *Tokens are not cards* ».
     *
     * C'est le seul point où 14.2 contredit son propre énoncé de cadrage, qui attendait de
     * `Treasure Hunter` (« *When I move, play a Gold gear token* ») qu'il devienne fournisseur de
     * `event:card_played` comme `Fizz, Trickster`. Fizz rejoue une **carte** (420.1) ; un token
     * joué n'en est pas une, et l'`EventDictionary` exige un paramètre `card` pour cet événement.
     * Les relier ferait se déclencher « quand tu joues une carte » sur un geste qui n'en joue
     * aucune.
     */
    public function test_a_created_token_is_never_credited_as_a_played_card(): void
    {
        self::assertContains('sfd-140-221', self::$index['provides']['event:card_played'], 'Fizz rejoue une carte.');
        self::assertNotContains(
            'sfd-130-221',
            self::$index['provides']['event:card_played'],
            'Treasure Hunter joue un TOKEN : la règle 185 en fait autre chose qu\'une carte.',
        );
    }

    /** L'index ne connaît que le pool : chaque identifiant listé est un artefact réel. */
    public function test_every_indexed_card_exists(): void
    {
        $listed = [];
        foreach ([self::$index['provides'], self::$index['requires']] as $facet) {
            foreach ($facet as $cards) {
                foreach ($cards as $cardId) {
                    $listed[$cardId] = true;
                }
            }
        }

        self::assertNotEmpty($listed);
        foreach (array_keys($listed) as $cardId) {
            self::assertFileExists(self::KNOWLEDGE . '/CardAst/' . $cardId . '.json');
        }
    }

    /**
     * **L'axe `keyword_composition` a enfin son côté offre** (task-20, 2026-08-17).
     *
     * L'[étape 12](../document/deck-analyse/roadmap.md#etape-12) écrivait que cet axe « *en a
     * côté offre (`grantedKeywordId`)* ». C'était **faux depuis toujours** : la lecture du champ
     * était placée après le `continue` qui écarte tout nœud sans `effectId` connu de la table des
     * zones — or un octroi de mot-clef est un `modifier`, qui n'en a jamais. La ligne était donc
     * inatteignable, aucune clef `keyword:*` n'existait, et **112 nœuds sur 92 cartes** sortaient
     * de l'index sans rien offrir.
     *
     * Ce test tient le fait, pas l'implémentation : il exige des clefs, et il en exige une par son
     * nom — `weaponmaster`, que la Legend du deck de contrôle donne à ses tokens (821.1.b) et qui
     * est précisément ce qui relie les tokens aux Equipment dans ce deck.
     */
    public function test_a_granted_keyword_is_offered_on_the_provides_side(): void
    {
        $keys = array_filter(
            array_keys(self::$index['provides']),
            static fn (string $key): bool => str_starts_with($key, 'keyword:'),
        );

        self::assertNotSame([], $keys, 'Aucune clef `keyword:*` — la lecture de `grantedKeywordId` est de nouveau inatteignable.');
        self::assertContains('sfd-197-221', self::$index['provides']['keyword:weaponmaster'] ?? []);
    }

    /**
     * L'autre moitié de la même mesure, et elle est un **aveu** plutôt qu'un succès : personne
     * n'**exige** de mot-clef, donc la colonne `keyword` de `riftbound:deck:interactions` reste à
     * zéro sur les 36 decks malgré les douze clefs offertes.
     *
     * C'est ce que l'étape 12 a toujours écrit du côté demande, et le correctif ci-dessus ne le
     * change pas : un axe n'apparie que si ses deux côtés existent. Le test est là pour que le
     * jour où une carte exigera un mot-clef, on sache que c'est un fait neuf et non un correctif
     * de plus.
     */
    public function test_no_card_requires_a_keyword_today(): void
    {
        $keys = array_filter(
            array_keys(self::$index['requires']),
            static fn (string $key): bool => str_starts_with($key, 'keyword:'),
        );

        self::assertSame([], array_values($keys));
    }

    /**
     * **383.2.c.3 — quitter le plateau est un événement que trois verbes produisent** (task-233, T1).
     *
     * L'index 1.0 rendait `left_board` à zéro fournisseur : la table faisait produire `returned` au `return`,
     * `permanent_killed` au `kill`, `banish` au `banish`, et rien ne quittait jamais le plateau. `Pack of Wonders`
     * (rendre un gear ami en main) ↔ `Treasure Trove` (« *when this leaves the board* ») est la chaîne qu'il ne
     * voyait pas.
     */
    public function test_a_permanent_that_is_returned_killed_or_banished_leaves_the_board(): void
    {
        self::assertContains('ogn-181-298', self::$index['provides']['event:left_board'] ?? []);
        self::assertContains('ogn-186-298', self::$index['requires']['event:left_board'] ?? []);
    }

    /**
     * **L'origine écrite décide, pas le verbe** : un `return` depuis la trash, un `banish` du dessus du Main Deck
     * ne font quitter le plateau à rien — `EffectEventMap#origine`, la précédence `#fromzone` portée aux événements.
     */
    public function test_an_object_that_was_never_on_the_board_does_not_leave_it(): void
    {
        $map = new EffectEventMap(self::KNOWLEDGE . '/EffectEventMap.json');

        self::assertContains('left_board', $map->producedBy('return', ['target' => ['zone' => null]]));
        self::assertContains('left_board', $map->producedBy('return', ['target' => ['zone' => ['zoneId' => 'battlefield']]]));
        self::assertNotContains('left_board', $map->producedBy('return', ['fromZone' => ['zoneId' => 'trash']]));
        self::assertSame(['banish'], $map->producedBy('banish', ['target' => ['zone' => ['zoneId' => 'main_deck']]]));
        self::assertContains('returned', $map->producedBy('return', ['fromZone' => ['zoneId' => 'trash']]));
    }

    /**
     * **Un « *when X or when Y* » écoute X et Y** (task-233, T1, `TriggerListening#alternatives`) : `Teemo,
     * Strategist` écoute `card_played` par son alternative, `Runeblade Anvil` `left_board`.
     */
    /**
     * **La route main du rejeu** (task-233, T2) : un `return` d'un permanent ami vers la main FOURNIT — en effet
     * (`Pack of Wonders`) comme en coût (`Ekko, Ingenious`) —, l'unité qui écoute sa propre entrée DEMANDE
     * (`Scuttle Crab`), et un `return` sans contrôleur reste `either` (`Gust`, ⚖️ n°2 A).
     */
    public function test_the_hand_route_meets_on_a_replay_key(): void
    {
        self::assertContains('ogn-181-298', self::$index['provides'][ReplayRoute::HAND_SELF] ?? []);
        self::assertContains('rad-061-167', self::$index['provides'][ReplayRoute::HAND_SELF]);
        self::assertContains('unl-053-219', self::$index['requires'][ReplayRoute::HAND_SELF] ?? []);
        self::assertContains('ogn-169-298', self::$index['provides'][ReplayRoute::HAND_EITHER] ?? []);
        self::assertNotContains('ogn-169-298', self::$index['provides'][ReplayRoute::HAND_SELF]);
    }

    /**
     * **La route trash, typée par le filtre du rejoueur** (T3) : un sort y FOURNIT par règle (351.2) ; Fizz ne réclame
     * que des sorts ; `Remember the Fallen` réclame unités et gears, une clef par chemin (⚖️ n°3 C).
     */
    public function test_the_trash_route_is_typed_by_the_replayer_filter(): void
    {
        self::assertContains('ogn-169-298', self::$index['provides'][ReplayRoute::TRASH_SPELL] ?? []);
        self::assertContains('sfd-140-221', self::$index['requires'][ReplayRoute::TRASH_SPELL] ?? []);
        self::assertNotContains('sfd-140-221', self::$index['requires']['replay:trash:unit:kill'] ?? []);

        foreach ([...ReplayRoute::trashPermanentKeys('unit'), ...ReplayRoute::trashPermanentKeys('gear')] as $key) {
            self::assertContains('rad-135-167', self::$index['requires'][$key] ?? [], $key);
        }
    }

    /**
     * **⚖️ n°3 C — un permanent arrive à la trash par un CHEMIN que le deck écrit, jamais par une intention** : tout
     * fournisseur d'une clef `replay:trash:{unit,gear}:{chemin}` est un fournisseur de la clef `fills:` du même chemin.
     */
    public function test_a_permanent_reaches_the_trash_only_by_a_path_the_index_already_carries(): void
    {
        foreach (ReplayRoute::PATHS as $path) {
            $fills = [
                ...(self::$index['provides']['fills:' . $path . ':self'] ?? []),
                ...($path === 'kill' ? (self::$index['provides']['fills:kill:either'] ?? []) : []),
            ];

            foreach (['unit', 'gear'] as $type) {
                $key = 'replay:trash:' . $type . ':' . $path;
                self::assertNotSame([], self::$index['provides'][$key] ?? [], $key);
                self::assertSame([], array_values(array_diff(self::$index['provides'][$key], $fills)), $key);
            }
        }
    }

    /**
     * **La route deck** (T3 bis) : `Forge of the Future` recycle depuis la trash, `Runeblade Anvil` bannit le dessus
     * du deck et autorise à le jouer (⚖️ n°4 A) ; `Ekko, Recurrent` se recycle LUI-MÊME — un fait de la carte, pas une
     * clef (⚖️ n°5 C).
     */
    public function test_the_deck_route_and_the_card_that_moves_itself(): void
    {
        self::assertContains('ogn-212-298', self::$index['provides'][ReplayRoute::DECK] ?? []);
        self::assertContains('rad-012-167', self::$index['provides'][ReplayRoute::DECK]);
        self::assertNotContains('ogn-110-298', self::$index['provides'][ReplayRoute::DECK]);
        self::assertSame(
            [['route' => 'deck', 'gesture' => 'recycle', 'cost' => true]],
            self::$index['selfReplays']['ogn-110-298'] ?? [],
        );
    }

    /**
     * **L'invariant « tout fournisseur a un plafond », étendu à la famille** : chaque carte que l'index range du côté
     * du DÉPLACEUR d'une clef de rejeu porte au moins un geste de cette clef — l'index et le plafond lisent la même
     * réponse ({@see ReplayRoute::movesOf()}), et ce test le tient sur tout le pool.
     */
    public function test_every_replay_mover_has_a_move_of_its_key(): void
    {
        $route = new ReplayRoute(new NodeEffect());
        $checked = 0;

        foreach (['provides', 'requires'] as $side) {
            foreach (self::$index[$side] as $key => $cardIds) {
                if (!ReplayRoute::isReplayKey($key) || ReplayRoute::moverSide($key) !== $side) {
                    continue;
                }

                foreach ($cardIds as $cardId) {
                    $raw = json_decode((string) file_get_contents(self::KNOWLEDGE . '/CardAst/' . $cardId . '.json'), true);
                    self::assertIsArray($raw);
                    /** @var array<string, mixed> $raw */
                    $moves = array_filter($route->movesOf($raw), static fn (array $m): bool => $m['key'] === $key);
                    self::assertNotSame([], $moves, sprintf('%s est déplaceur de %s sans un geste.', $cardId, $key));
                    ++$checked;
                }
            }
        }

        self::assertGreaterThan(30, $checked);
    }

    public function test_an_alternative_trigger_is_a_requirement_too(): void
    {
        self::assertContains('ogn-121-298', self::$index['requires']['event:card_played'] ?? []);
        self::assertContains('rad-012-167', self::$index['requires']['event:left_board'] ?? []);
        self::assertContains('sfd-232-221', self::$index['requires']['event:conquered'] ?? []);
    }
}
