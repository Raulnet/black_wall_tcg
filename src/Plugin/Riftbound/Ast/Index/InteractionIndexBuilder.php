<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassifier;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\NormalizedCards;

/**
 * L'index inversé `provides` / `requires` sur tout le pool — `PROJECT_GUIDELINES.md` §5.3,
 * étape 12.
 *
 * **Une passe O(n) sur les artefacts, puis des lookups.** C'est le principe 6 du dossier :
 * indexer, ne jamais comparer exhaustivement. Un deck se lit ensuite en interrogeant l'index
 * avec ses seules cartes, sans jamais croiser 40 cartes deux à deux.
 *
 * **Il n'ajoute aucune connaissance de carte.** Tout ce qu'il contient vient de trois sources
 * et de rien d'autre : l'artefact CardAst pour ce que la carte fait, `EffectEventMap` pour
 * l'événement qu'un effet produit, `EffectZoneMap` pour la zone qu'il remplit. Les deux tables
 * sont du **règlement**, chaque ligne portant son numéro ; l'index n'en invente pas une.
 *
 * **Une clef de zone porte son côté, et `either` est une réponse.** `zone:*:trash` ne veut rien
 * dire : la règle 056.2 fait qu'un `kill` sur une unité adverse alimente la trash ADVERSE. Le
 * côté se dérive du filtre de contrôleur de la cible quand il existe — et il n'existe que sur
 * 11 des 42 nœuds `kill` du corpus. Les 31 autres sortent en `either`, ce qui est la vérité :
 * la carte peut tuer l'une ou l'autre. Les faire basculer vers `self` par défaut relierait des
 * producteurs à des consommateurs à travers les sièges, ce que l'étape interdit nommément.
 *
 * **Trois producteurs ne sont pas un producteur.** `kill`, `discard` et `burn` remplissent la
 * même pile en payant trois choses différentes — une présence, une carte jouable, une pioche
 * future. L'index garde donc la clef d'effet à côté de la clef de zone (`fills:kill:opponent`
 * autant que `zone:opponent:trash`), pour qu'un lecteur puisse compter la pile sans perdre ce
 * qu'elle a coûté.
 *
 * <a id="fromzone"></a>
 * **Une zone d'ORIGINE se lit comme une zone de cible — corrigé le 2026-08-16.** L'index ne
 * consultait que `target.zone` et ignorait `fromZone`, ce qui a été tarifé par l'intégration de
 * `kennen_miracle_yt` (`document/deck-analyse/limits.md#derivation-contre-guide-fromzone`) : **68
 * cartes** perdaient la zone dans laquelle elles puisent, dont **41 sur `zone:self:trash`** — donc
 * l'axe de récursion par la défausse était mesuré à environ un dixième de sa taille réelle.
 *
 * Deux choses à ne pas reperdre, toutes deux mesurées plutôt que supposées :
 *
 * - **les deux champs sont DISJOINTS** sur tout le corpus (73 nœuds portent un `fromZone`, aucun
 *   ne porte aussi un `target.zone`). La précédence écrite plus bas n'est donc pas exercée
 *   aujourd'hui ; elle est écrite pour que le premier nœud qui porterait les deux ne choisisse
 *   pas au hasard ;
 * - **la table des zones se tait là où le nœud parle**, et c'est une CORRECTION et pas un
 *   raffinement : `EffectZoneMap` fait vider la MAIN à un `play`, ce qui est faux d'un sort joué
 *   depuis la défausse. Sans ce silence, `Fizz, Trickster` demanderait une main dans laquelle il
 *   ne puise pas.
 *
 * <a id="effect-text"></a>
 * **L'Effect Text (136) est indexé, et il l'a été SANS QU'ON TOUCHE À CETTE CLASSE** — c'est la
 * découverte de la task-20 et elle vaut d'être écrite, parce qu'elle explique pourquoi le
 * `walk()` du bas prend l'artefact et non `abilities` : la descente part de la RACINE, donc la
 * section `effectTextAbilities` du schéma 2.151 y est entrée le jour où l'assembleur l'a écrite.
 * `ChainCeiling` et `ChainYield`, eux, nomment `abilities` et ont dû être repris dans le même
 * commit — sans quoi cet index aurait déclaré des fournisseurs à qui le plafond donnait zéro.
 *
 * Ce n'est pas un coup de chance : un index qui décide *par nœud* et jamais *par section* ne peut
 * pas rater une section. Le garder ainsi est ce qui rendra gratuite la prochaine.
 *
 * <a id="schema-1-3"></a>
 * **1.3 — la section `classification`** (E2 3.1, ⚖️ E2-1 et E2-2, ADR 0168). Une passe de plus sur le pool, après
 * celle des quatre autres sections et sans rien lui emprunter : chaque artefact est relu et remis à
 * {@see CardClassifier}, avec la carte que {@see NormalizedCards} fabrique du corpus normalisé — l'index reste
 * **sans base** (`NormalizedCards#sans-base`), et ses sources sont désormais les trois ci-dessus, le corpus normalisé
 * de `CardTypes`, et ce que le classeur lit (`EffectDictionary`, `RiftboundGroupResolver`). La section porte, dans
 * la forme de `ClassificationSection#forme` :
 *
 * - `cards` — la `CardClassification` de **chaque** carte du pool, clefée et triée par `cardId`, non classées
 *   comprises (c'est ce que `unclassified` doit égaler) ; une carte que le corpus normalisé ne porte pas n'a pas
 *   d'entrée — `classificationOf()` rend `null`, une réponse ;
 * - `unclassified` — la liste triée des cartes de `cards` dont `isUnclassified()` est vraie ;
 * - `medianEnergy` — la borne de coût médiane, calculée **une fois** sur le corpus (`NormalizedCards#mediane`), et
 *   passée telle quelle au classeur ;
 * - `byFamily` — un compte de **cartes** par famille rangée (la convention de la mesure 2.3) : une carte compte
 *   une fois dans chaque famille qu'au moins une de ses entrées porte ; toutes les familles rangées sont écrites,
 *   un zéro est une réponse, `unclassified` n'en est pas une ;
 * - `version` — `ClassificationVersion::fromSection(SCHEMA_VERSION, section sans version)`, le garde que
 *   `ClassificationSection#garde` rejoue à la lecture.
 *
 * **Les quatre autres sections sont inchangées par construction** : aucune ligne de leur code n'a bougé, la passe
 * de classification n'écrit dans aucune de leurs variables, et la mesure de la 3.1 le vérifie octet pour octet.
 */
final readonly class InteractionIndexBuilder
{
    /**
     * **1.1 depuis la task-233** : la famille `replay:` (`ReplayRoute#trajectoire`, la sixième nature) et le champ
     * `selfReplays` — une clef d'une famille nouvelle et un champ nouveau, rien de retiré ni de renommé.
     *
     * **1.2 depuis la task-234** : la section `mechanics` (`MechanicFacet#facette`) — une entrée par nœud et un index
     * inversé par dimension, À CÔTÉ de `provides` / `requires` / `selfReplays`, qui ne bougent pas d'une ligne.
     *
     * **1.3 depuis E2 3.1** : la section `classification` (`#schema-1-3`) — une section de plus, rien de retiré ni de
     * renommé ; un index 1.2 se lit toujours (`ClassificationSection#absente`).
     */
    public const SCHEMA_VERSION = '1.3';

    /** Le côté d'une zone quand rien ne permet de trancher — jamais `self` par défaut. */
    public const SIDE_EITHER = 'either';

    /** Les dimensions de la facette et le nom de leur index inversé dans la section `mechanics`. */
    public const MECHANIC_INDEXES = [
        'verb' => 'byVerb',
        'as' => 'byAs',
        'whose' => 'byWhose',
        'what' => 'byWhat',
        'from' => 'byFrom',
        'to' => 'byTo',
    ];

    private MechanicFacet $facet;

    public function __construct(
        private string $cardAstDir,
        private EffectEventMap $events,
        private EffectZoneMap $zones,
        private NodeEffect $nodeEffect,
        private CardTypes $cardTypes,
        private ReplayRoute $replay,
        private CardClassifier $classifier,
        private NormalizedCards $corpus,
    ) {
        // Construite ici et non injectée : elle ne lit que les trois tables que l'index a déjà, et la signature du
        // constructeur reste celle que la commande et les tests appellent.
        $this->facet = new MechanicFacet($zones, $nodeEffect, $replay);
    }

    /**
     * @return array{
     *     schemaVersion: string,
     *     generatedAt: string,
     *     cards: int,
     *     provides: array<string, list<string>>,
     *     requires: array<string, list<string>>,
     *     selfReplays: array<string, list<array{route: string, gesture: string, cost: bool}>>,
     *     mechanics: array<string, mixed>,
     *     classification: array<string, mixed>,
     * }
     */
    public function build(): array
    {
        $provides = [];
        $requires = [];
        $selfReplays = [];
        $entries = [];
        $cards = 0;

        foreach (glob($this->cardAstDir . '/*.json') ?: [] as $path) {
            $artifact = json_decode((string) file_get_contents($path), true);
            if (!\is_array($artifact) || !\is_string($artifact['cardId'] ?? null)) {
                continue;
            }

            ++$cards;
            $this->indexCard($artifact, $artifact['cardId'], $provides, $requires);
            $this->indexReplay($artifact, $artifact['cardId'], $provides, $requires);

            // ⚖️ n°5 C : la carte qui se déplace ELLE-MÊME est un fait de la carte, rangé à part, jamais une clef.
            $facts = $this->replay->selfReplaysOf($artifact);
            if ($facts !== []) {
                $selfReplays[$artifact['cardId']] = $facts;
            }

            $facet = $this->facet->entriesOf($artifact, $this->cardTypes->of($artifact['cardId']));
            if ($facet !== []) {
                $entries[$artifact['cardId']] = $facet;
            }
        }

        ksort($selfReplays);
        ksort($entries);

        return [
            'schemaVersion' => self::SCHEMA_VERSION,
            'generatedAt' => (new \DateTimeImmutable())->format(\DATE_ATOM),
            'cards' => $cards,
            'provides' => $this->sorted($provides),
            'requires' => $this->sorted($requires),
            'selfReplays' => $selfReplays,
            'mechanics' => ['entries' => $entries, ...$this->mechanicIndexes($entries)],
            'classification' => $this->classification(),
        ];
    }

    /**
     * `#schema-1-3` — la section `classification`, une passe à part sur le pool.
     *
     * @return array<string, mixed>
     */
    private function classification(): array
    {
        $median = $this->corpus->medianEnergy();
        $cards = [];
        foreach (glob($this->cardAstDir . '/*.json') ?: [] as $path) {
            $artifact = json_decode((string) file_get_contents($path), true);
            if (!\is_array($artifact) || !\is_string($artifact['cardId'] ?? null)) {
                continue;
            }
            $card = $this->corpus->of($artifact['cardId']);
            if (null !== $card && null !== $median) {
                $cards[$artifact['cardId']] = $this->classifier->classify($artifact, $card, $median);
            }
        }
        ksort($cards, \SORT_STRING);

        $section = [
            'cards' => $cards,
            'unclassified' => array_keys(array_filter(
                $cards,
                static fn (CardClassification $card): bool => $card->isUnclassified(),
            )),
            'byFamily' => self::byFamily($cards),
        ];
        if (null !== $median) {
            $section['medianEnergy'] = $median;
        }

        return ['version' => (string) ClassificationVersion::fromSection(self::SCHEMA_VERSION, $section)] + $section;
    }

    /**
     * Un compte de CARTES par famille rangée — `#schema-1-3`.
     *
     * @param array<string, CardClassification> $cards
     *
     * @return array<string, int>
     */
    private static function byFamily(array $cards): array
    {
        /** @var array<string, int> $counts */
        $counts = [];
        foreach (EffectFamily::cases() as $family) {
            if (EffectFamily::Unclassified !== $family) {
                $counts[$family->value] = 0;
            }
        }
        foreach ($cards as $card) {
            $families = [];
            foreach ($card->effects as $effect) {
                $families[$effect->family->value] = true;
            }
            foreach (array_keys($families) as $family) {
                ++$counts[$family];
            }
        }
        ksort($counts, \SORT_STRING);

        return $counts;
    }

    /**
     * Un index inversé par dimension et par valeur (⚖️ n°1 A) : `byVerb[return]`, `byWhose[friendly]`… L'intersection
     * se fait à la requête (`InteractionIndex::cardsWithMechanic()`), jamais une clef composée. Une zone `null` n'a
     * pas de liste : « aucune zone » n'est pas une valeur qu'on filtre.
     *
     * @param array<string, list<array<string, mixed>>> $entries
     *
     * @return array<string, array<string, list<string>>>
     */
    private function mechanicIndexes(array $entries): array
    {
        $buckets = array_fill_keys(array_values(self::MECHANIC_INDEXES), []);

        foreach ($entries as $cardId => $cardEntries) {
            foreach ($cardEntries as $entry) {
                foreach (self::MECHANIC_INDEXES as $dimension => $index) {
                    $values = \is_array($entry[$dimension]) ? $entry[$dimension] : [$entry[$dimension]];
                    foreach ($values as $value) {
                        if (\is_string($value)) {
                            $buckets[$index][$value][$cardId] = true;
                        }
                    }
                }
            }
        }

        return array_map($this->sorted(...), $buckets);
    }

    /**
     * La famille `replay:` d'une carte — ce qu'elle EST (un sort passe par la trash, un permanent qui écoute son
     * entrée se rejoue) et ce qu'elle FAIT (chaque geste de déplacement), lus par `ReplayRoute`, la seule réponse à
     * « *qui déplace quoi ?* » que le plafond et le lien relisent.
     *
     * @param array<string, mixed>              $artifact
     * @param array<string, array<string, true>> $provides
     * @param array<string, array<string, true>> $requires
     */
    private function indexReplay(array $artifact, string $cardId, array &$provides, array &$requires): void
    {
        $byNature = $this->replay->cardKeys($artifact, $this->cardTypes->of($cardId));
        foreach ($byNature['provides'] as $key) {
            $provides[$key][$cardId] = true;
        }

        foreach ($byNature['requires'] as $key) {
            $requires[$key][$cardId] = true;
        }

        foreach ($this->replay->movesOf($artifact) as $move) {
            if ($move['side'] === ReplayRoute::MOVER_PROVIDES) {
                $provides[$move['key']][$cardId] = true;
            } else {
                $requires[$move['key']][$cardId] = true;
            }
        }
    }

    /**
     * @param array<string, mixed>              $artifact
     * @param array<string, array<string, true>> $provides
     * @param array<string, array<string, true>> $requires
     */
    private function indexCard(array $artifact, string $cardId, array &$provides, array &$requires): void
    {
        foreach ($this->walk($artifact) as $node) {
            // Ce qu'une capacité SURVEILLE : le seul `requires` que l'AST écrit noir sur blanc.
            foreach ($this->trigger($node) as $eventId) {
                $requires['event:' . $eventId][$cardId] = true;
            }

            // Lu ici et pas plus bas : l'effet ne SERT qu'à nommer le côté d'une zone dont le
            // propriétaire n'est pas écrit, il ne conditionne pas la lecture.
            $effectId = $this->effectOf($node);

            // `fromZone` se lit AVANT le filtre d'effet, et sur sa propre évidence : le champ
            // n'existe que sur des nœuds qui SORTENT un objet d'une zone. Mesuré sur le corpus —
            // il n'apparaît que sur des `action` porteuses d'un `effectId` et sur les 15
            // `alternate_play_cost` du mot-clef `[Flow]` (829, « you may play this from your
            // trash »), jamais sur les `existence`, `choose` et `modifier` qui portent un
            // `target.zone` en ne faisant que LIRE la zone. C'est toute la raison pour laquelle
            // les deux champs ne se gardent pas pareil : `target.zone` a besoin de la table pour
            // distinguer « consomme » de « regarde », `fromZone` porte son verbe dans son nom.
            $declaredFrom = $this->fromZone($node, $effectId);
            if ($declaredFrom !== null) {
                $requires['zone:' . $declaredFrom['side'] . ':' . $declaredFrom['zoneId']][$cardId] = true;
            }

            // <a id="keyword"></a>
            // **Lu AVANT le `continue`, et c'est un correctif** (2026-08-17). Un octroi de
            // mot-clef est un `modifier`, donc un nœud sans `effectId` connu de la table des
            // zones : la lecture, placée en fin de boucle, était **inatteignable** et aucune clef
            // `keyword:*` n'a jamais été écrite. L'étape 12 affirmait pourtant que
            // `keyword_composition` « en a côté offre (`grantedKeywordId`) » — un côté déclaré et
            // jamais produit, ce qui est un défaut de texte autant que de code.
            //
            // Mesuré au moment du correctif : **112 nœuds sur 92 cartes** portent un
            // `grantedKeywordId` et sortaient de l'index sans rien offrir.
            //
            // Sa place est ici et pas plus haut : ce que la carte **surveille** (le `trigger`) et
            // la zone qu'elle nomme se lisent sur leur propre évidence, un octroi aussi — il porte
            // son verbe dans son champ, exactement comme `fromZone` porte le sien dans son nom.
            $granted = $node['grantedKeywordId'] ?? null;
            if (\is_string($granted)) {
                $provides['keyword:' . $granted][$cardId] = true;
            }

            if ($effectId === null) {
                continue;
            }

            // Un coût de ressource est le versant `requires` de l'axe Cost-enabling : ce
            // qu'un `add_resource` fournit, une carte chère le demande.
            if ($effectId === 'resource') {
                $resource = $node['resource'] ?? null;
                if (\is_string($resource)) {
                    $requires['resource:' . $resource][$cardId] = true;
                }

                continue;
            }

            $side = $this->side($node, $effectId);

            $resource = $node['resource'] ?? null;
            if ($effectId === 'add_resource' && \is_string($resource)) {
                $provides['resource:' . $resource][$cardId] = true;
            }

            // Par NŒUD et non par verbe depuis la task-233 : `left_board` dépend de l'origine de l'objet
            // (`EffectEventMap#origine`, 383.2.c.3), et le plafond lit la même méthode.
            foreach ($this->events->producedBy($effectId, $node) as $eventId) {
                $provides['event:' . $eventId][$cardId] = true;
            }

            $fills = $this->zones->fills($effectId);
            if ($fills !== null) {
                $provides['zone:' . $side . ':' . $fills][$cardId] = true;
                // La clef d'effet à côté de la clef de zone : la pile sans le prix payé
                // dirait qu'un deck « alimente sa trash » sans dire ce qu'il y laisse.
                $provides['fills:' . $effectId . ':' . $side][$cardId] = true;

                // ⚖️ n°3 C : un permanent arrive à la trash par un CHEMIN que le deck écrit — ces clefs-ci, et
                // aucune intention. La route trash d'une unité porte donc le chemin (`replay:trash:unit:kill`).
                foreach ($this->replay->pathKeys($effectId, $side, $node) as $key) {
                    $provides[$key][$cardId] = true;
                }
            }

            // Un `fromZone` écrit sur le nœud REMPLACE ce que la table dit du verbe, il ne s'y
            // ajoute pas — c'est la doctrine de `declaredZone()` appliquée au second champ, et
            // ici elle corrige plutôt qu'elle ne précise. La table donne `play` → vide la MAIN,
            // ce qui est vrai du geste ordinaire et faux de celui-ci : `Fizz, Trickster` joue un
            // sort depuis la défausse et `Immortal Phoenix` s'y joue lui-même, sans qu'aucune
            // main soit touchée. Les additionner aurait fait demander à Fizz une zone dans
            // laquelle il ne puise pas.
            $empties = $this->zones->empties($effectId);
            if ($empties !== null && $declaredFrom === null) {
                $requires['zone:' . $side . ':' . $empties][$cardId] = true;
            }

            // La zone ÉCRITE sur le nœud l'emporte sur la table, et c'est le seul cas où
            // l'une des deux tables se tait volontairement : `Recycle 1 from your trash`
            // prend dans une pile que la règle 417.6 laisse nommer par la carte, donc rien
            // ne peut la déduire — il faut la lire. C'est ce qui met enfin `Vi, Destructive`
            // en face des 39 cartes qui alimentent cette pile.
            $declared = $this->declaredZone($node);
            if ($declared !== null) {
                $requires['zone:' . $declared['side'] . ':' . $declared['zoneId']][$cardId] = true;
            }
        }
    }

    /**
     * L'effet d'un nœud, **qu'il soit joué ou payé**, puis le filtre que cet index seul applique.
     *
     * La traduction elle-même a quitté ce fichier : elle vit dans {@see NodeEffect}, partagée avec
     * `ChainCeiling` et `ChainYield`, parce que l'écrire trois fois l'avait fait dire trois choses
     * différentes — le rendement traduisait `create_token` en `create_object`, cet index non, et
     * 96 cartes qui créent un token ne fournissaient donc rien du tout (14.2).
     *
     * Un coût porte son verbe dans `kind` et non dans `effectId`, et le manquer coûtait la
     * moitié d'un axe : `discard` est un effet sur 14 cartes et un **coût** sur 12 autres, et
     * les deux remplissent la même trash. `Vi, Destructive` est tout entière dans ce cas — son
     * `recycle 1 from your trash` est un coût, donc sans cette lecture elle ne demandait rien
     * du tout, alors qu'elle est l'exemple même de l'axe Cost-enabling.
     *
     * **Ce qui reste ici est le filtre, et il est propre à l'index** : un `kind` connu de la table
     * des zones est un verbe de jeu, là où les `kind` de structure (`action`, `cost_gated`,
     * `sequence`) n'y figurent pas et sont donc ignorés. Un `effectId` écrit noir sur blanc, lui,
     * n'a rien à prouver — c'est déjà le vocabulaire.
     *
     * @param array<string, mixed> $node
     */
    private function effectOf(array $node): ?string
    {
        $effectId = $this->nodeEffect->of($node);
        if ($effectId === null) {
            return null;
        }

        if (\is_string($node['effectId'] ?? null) || $effectId === 'resource') {
            return $effectId;
        }

        return $this->zones->knows($effectId) ? $effectId : null;
    }

    /**
     * Le côté de la zone touchée, selon ce que la table dit de l'effet et ce que le nœud dit
     * de sa cible.
     *
     * `actor` est le seul cas sûr : le joueur qui agit touche ses propres zones (417.1.c le dit
     * mot pour mot du Recycle). `target` dépend du filtre de contrôleur, qui est absent trois
     * fois sur quatre — d'où `either`, et surtout pas un défaut.
     *
     * @param array<string, mixed> $node
     */
    private function side(array $node, string $effectId): string
    {
        return match ($this->zones->side($effectId)) {
            'actor' => 'self',
            'target' => $this->controllerSide($node),
            default => self::SIDE_EITHER,
        };
    }

    /**
     * La zone que le nœud nomme lui-même, avec son côté lu sur le propriétaire.
     *
     * `role: controller` est le joueur qui exécute — donc `self`. Tout le reste
     * (`all_opponents`, un binding non résolu, rien du tout) sort en `either` : un
     * propriétaire qu'on ne sait pas nommer n'est pas le sien par défaut, c'est la même
     * discipline que le côté d'un `kill`.
     *
     * @param array<string, mixed> $node
     *
     * @return array{zoneId: string, side: string}|null
     */
    private function declaredZone(array $node): ?array
    {
        $target = $node['target'] ?? null;

        return $this->zoneWithSide(\is_array($target) ? ($target['zone'] ?? null) : null);
    }

    /**
     * La zone d'où le nœud SORT l'objet — « play a spell **from your trash** », « [Flow] », un
     * `move` qui quitte un battlefield.
     *
     * C'est un `requires` et jamais un `provides`, dans les neuf familles que le corpus porte :
     * sortir un objet d'une pile suppose qu'il s'y trouve, donc la carte **puise** dans cette
     * zone. C'est la lecture que `RiftboundRecursionProfiler::isTrashPlay()` faisait déjà seule
     * dans son coin — « *playing a card takes it out of the trash by definition* » — et l'index
     * la rejoint au lieu d'en inventer une seconde.
     *
     * **Un `fromZone` nomme sa zone bien plus souvent que son propriétaire**, et c'est là que la
     * table reprend la parole : `Here to Help` écrit « *play a unit **from hand*** » avec
     * `owner: null`, or la 353 ne laisse jouer que depuis SA main — ce que `EffectZoneMap` dit
     * déjà du verbe (`play`, `side: actor`). Retomber sur `either` faute d'un propriétaire écrit
     * perdrait un fait de règle que l'index tenait avant ce correctif ; l'ordre est donc
     * **propriétaire du nœud, puis côté du verbe, puis `either`**.
     *
     * @param array<string, mixed> $node
     *
     * @return array{zoneId: string, side: string}|null
     */
    private function fromZone(array $node, ?string $effectId): ?array
    {
        $zone = $node['fromZone'] ?? null;
        if (!\is_array($zone) || !\is_string($zone['zoneId'] ?? null)) {
            return null;
        }

        if (\is_array($zone['owner'] ?? null)) {
            return $this->zoneWithSide($zone);
        }

        return [
            'zoneId' => $zone['zoneId'],
            'side' => $effectId === null ? self::SIDE_EITHER : $this->side($node, $effectId),
        ];
    }

    /**
     * Le côté d'une zone nommée, lu sur son propriétaire — l'unique dérivation, partagée par les
     * deux champs pour qu'ils ne puissent pas répondre différemment sur un même `owner`.
     *
     * `role: controller` est le joueur qui exécute — donc `self`. Tout le reste
     * (`all_opponents`, `each_player`, un binding non résolu, rien du tout) sort en `either` :
     * un propriétaire qu'on ne sait pas nommer n'est pas le sien par défaut, c'est la même
     * discipline que le côté d'un `kill`.
     *
     * @param mixed $zone
     *
     * @return array{zoneId: string, side: string}|null
     */
    private function zoneWithSide(mixed $zone): ?array
    {
        if (!\is_array($zone) || !\is_string($zone['zoneId'] ?? null)) {
            return null;
        }

        $owner = $zone['owner'] ?? null;
        $role = \is_array($owner) ? ($owner['role'] ?? null) : null;

        return [
            'zoneId' => $zone['zoneId'],
            'side' => match ($role) {
                'controller' => 'self',
                'all_opponents' => 'opponent',
                default => self::SIDE_EITHER,
            },
        ];
    }

    /** @param array<string, mixed> $node */
    private function controllerSide(array $node): string
    {
        $target = $node['target'] ?? null;
        $controller = \is_array($target) && \is_array($target['filter'] ?? null)
            ? ($target['filter']['controller'] ?? null)
            : null;

        return match ($controller) {
            'friendly' => 'self',
            'enemy' => 'opponent',
            default => self::SIDE_EITHER,
        };
    }

    /**
     * Les événements qu'un nœud de déclenchement surveille — **ses `alternatives` comprises** depuis la task-233
     * (`TriggerListening#alternatives` : un « *when X or when Y* » écoute X et Y).
     *
     * @param array<string, mixed> $node
     *
     * @return list<string>
     */
    private function trigger(array $node): array
    {
        return TriggerListening::events($node['trigger'] ?? null);
    }

    /**
     * Tous les nœuds de l'artefact, en profondeur.
     *
     * Un artefact mêle objets et listes ; seuls les objets sont des nœuds, une liste n'étant
     * qu'un contenant. D'où le `array_is_list` : la même récursion traverse les deux, mais
     * n'en rend qu'un.
     *
     * @param array<mixed> $node
     *
     * @return \Generator<array<string, mixed>>
     */
    private function walk(array $node): \Generator
    {
        if (!array_is_list($node)) {
            /** @var array<string, mixed> $node */
            yield $node;
        }

        foreach ($node as $value) {
            if (\is_array($value)) {
                yield from $this->walk($value);
            }
        }
    }

    /**
     * @param array<string, array<string, true>> $buckets
     *
     * @return array<string, list<string>>
     */
    private function sorted(array $buckets): array
    {
        ksort($buckets);

        return array_map(static function (array $cards): array {
            $ids = array_keys($cards);
            sort($ids);

            return $ids;
        }, $buckets);
    }
}
