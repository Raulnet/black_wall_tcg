<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\ChainLink;
use App\Plugin\Riftbound\Ast\Index\ChainYield;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Ast\Index\ReplayChain;
use App\Plugin\Riftbound\Ast\Index\ReplayRoute;

/**
 * Les appariements qu'un deck porte **en propre**, dérivés par lookup dans l'index inversé
 * (étape 12).
 *
 * **Aucune carte n'est comparée à une autre.** Pour chaque clef que l'index connaît, on
 * intersecte deux listes déjà construites avec les cartes du deck : les demandeurs, les
 * fournisseurs. Le coût est proportionnel au nombre de clefs, pas au carré du nombre de
 * cartes — c'est le principe 6, et croiser 40 cartes deux à deux « marcherait » tout en étant
 * le mauvais code au mauvais endroit.
 *
 * **Un appariement n'est pas une chaîne jouable, et cette classe ne prétend pas le contraire.**
 * Que les deux cartes soient dans la même liste ne dit ni qu'on les tirera ensemble, ni qu'on
 * pourra payer les deux, ni que le plateau s'y prêtera. Ce qui est rendu est un **plafond**,
 * exactement comme `maxUses` et le plancher de coût — et le vocabulaire le dit : `pairings`,
 * jamais `combos`.
 *
 * **Les cinq natures restent cinq colonnes.** Aucune somme, aucune moyenne, aucun score de
 * synergie : c'est le troisième interdit du dossier, et le seul chiffre agrégé produit ici est
 * un compte par nature.
 *
 * <a id="lien-pratique"></a>
 * **Et depuis 14.1, un appariement dit à quel NIVEAU il lie ses deux bouts.** Partager une clef
 * d'événement ne veut pas dire se déclencher l'un l'autre : `ChainLink` confronte ce que le
 * fournisseur produit aux restrictions de l'écouteur (`TriggerNode.subject`) et rend `practical`,
 * `nominal` ou `indeterminate` par paire. Le niveau **n'écarte rien** — un lien nominal reste
 * publié, parce que du vocabulaire partagé est un signal de construction —, il empêche seulement
 * de le lire comme un déclenchement. Le champ est `null` hors des clefs d'événement : une clef de
 * zone ou de ressource n'a aucun déclenchement dont on puisse confronter le sujet, et lui coller
 * `practical` par défaut inventerait une mesure.
 *
 * Le champ porte **trois lectures d'une seule confrontation** depuis 14.4 : le résumé de la ligne,
 * les comptes par niveau, et le niveau de chaque extrémité prise à part
 * ([`linkFor()` #par-extremite](#par-extremite)). La troisième est ce que la boucle jetait, pas une
 * mesure de plus — c'est elle que le graphe biparti pose sur ses arêtes, une arête étant exactement
 * une extrémité dans un rôle.
 */
final readonly class RiftboundDeckInteractions
{
    public function __construct(
        private InteractionIndex $index,
        private ChainCeiling $ceiling,
        private ChainYield $yield,
        private RiftboundCardAstReader $astReader,
        private ChainLink $link,
        private ReplayChain $replay,
    ) {
    }

    /**
     * @param list<string> $cardIds identifiants corpus des cartes du deck, doublons compris ou
     *                              non : l'appariement porte sur la présence, pas sur le nombre
     *                              de copies
     *
     * @return array{
     *     pairings: list<array{key: string, nature: ?string, providers: list<string>,
     *                            consumers: list<string>, ceiling: ?int,
     *                            yield: array{gains: array<string, int>, costs: array<string, int>,
     *                                          unpriced: array<string, int>}|null,
     *                            link: array{level: string, pairs: array<string, int>,
     *                                         byProvider: array<string, string>,
     *                                         byConsumer: array<string, string>}|null}>,
     *     selfPairings: list<array{key: string, nature: ?string, cards: list<string>}>,
     *     selfReplays: list<array{card: string, route: string, gesture: string, cost: bool}>,
     *     byNature: array<string, int>,
     *     unindexed: list<string>,
     * }
     */
    public function derive(array $cardIds): array
    {
        $deck = array_flip(array_unique($cardIds));
        $pairings = [];
        $selfPairings = [];
        $byNature = array_fill_keys(array_keys(InteractionIndex::NATURES), 0);

        foreach ($this->index->demandedKeys() as $key) {
            $consumers = $this->inDeck($this->index->consumersOf($key), $deck);
            if ($consumers === []) {
                continue;
            }

            $providers = $this->inDeck($this->index->providersOf($key), $deck);
            if ($providers === []) {
                continue;
            }

            $nature = $this->index->natureOf($key);

            // Une carte qui alimente sa propre demande est un fait réel — `Ride the Wind`
            // bouge une unité puis la redresse — mais ce n'est pas un appariement ENTRE deux
            // cartes. La compter avec les autres gonflerait le plafond d'un deck sans qu'une
            // seule interaction de plus soit possible, donc les deux sont rendues à part.
            $both = array_values(array_intersect($providers, $consumers));
            $across = array_values(array_diff($consumers, $providers));

            if ($both !== []) {
                $selfPairings[] = ['key' => $key, 'nature' => $nature, 'cards' => $both];
            }

            if ($across === [] && \count($providers) === \count($both)) {
                continue;
            }

            $listed = $across === [] ? $consumers : $across;
            $ceiling = $this->ceilingFor($key, $providers, $consumers);

            $pairings[] = [
                'key' => $key,
                'nature' => $nature,
                'providers' => $providers,
                'consumers' => $listed,
                'ceiling' => $ceiling,
                'yield' => $this->yieldFor($key, $listed, $ceiling, $providers),
                'link' => $this->linkFor($key, $providers, $listed),
            ];

            if ($nature !== null) {
                ++$byNature[$nature];
            }
        }

        return [
            'pairings' => $pairings,
            'selfPairings' => $selfPairings,
            'selfReplays' => $this->selfReplays(array_keys($deck)),
            'byNature' => $byNature,
            'unindexed' => $this->unindexed($pairings),
        ];
    }

    /**
     * Combien de fois l'événement d'une clef peut survenir, **au plus**, avec les
     * fournisseurs présents dans ce deck (étape 12).
     *
     * `null` hors des clefs d'événement : un plafond de déclenchements n'a aucun sens sur une
     * zone ou une ressource, et rendre 0 le laisserait lire comme « aucun ».
     *
     * La somme porte sur les fournisseurs d'**une même clef** — même événement, même nature.
     * Additionner deux clefs produirait le score de synergie que le dossier interdit, et cette
     * méthode n'en offre pas le moyen : elle est appelée une fois par appariement.
     *
     * **Une clef de rejeu a un plafond** (task-233) : combien de fois la carte peut revenir, compté sur les gestes
     * du DÉPLACEUR (`ReplayChain#plafond`) — c'est ce qui la fait concourir comme plan à côté des événements.
     *
     * @param list<string> $providers
     * @param list<string> $consumers
     */
    private function ceilingFor(string $key, array $providers, array $consumers = []): ?int
    {
        if (ReplayRoute::isReplayKey($key)) {
            return $this->replay->ceiling($key, $providers, $consumers, $this->astReader->read(...));
        }

        if (!str_starts_with($key, 'event:')) {
            return null;
        }

        $eventId = substr($key, \strlen('event:'));
        $total = 0;
        foreach ($providers as $cardId) {
            $artifact = $this->astReader->read($cardId);
            if ($artifact !== null) {
                $total += $this->ceiling->forEvent($artifact, $eventId)['ceiling'];
            }
        }

        return $total;
    }

    /**
     * Ce que l'appariement **rend**, en unités comptables et sur toute la hauteur du plafond
     * (étape 12).
     *
     * Chaque consommateur se déclenche à **chaque** occurrence de l'événement, donc son
     * rendement par déclenchement est multiplié par le même plafond, puis les consommateurs
     * s'additionnent **unité par unité** : trois pioches de deux cartes différentes restent des
     * pioches. Ce qui n'est jamais additionné, c'est deux unités distinctes — `gains` et `costs`
     * sont deux colonnes, et une défausse payée n'annule pas une pioche gagnée.
     *
     * `null` hors des clefs d'événement, pour la même raison que le plafond : une zone ou une
     * ressource n'a pas de rendement par déclenchement, et rendre `[]` se lirait « rien ».
     *
     * @param list<string> $consumers
     * @param list<string> $providers les fournisseurs — lus par le seul rendement d'un REJEU (`ReplayChain#rendement`)
     *
     * @return array{gains: array<string, int>, costs: array<string, int>,
     *                unpriced: array<string, int>}|null
     */
    private function yieldFor(string $key, array $consumers, ?int $ceiling, array $providers = []): ?array
    {
        if ($ceiling === null) {
            return null;
        }

        if (ReplayRoute::isReplayKey($key)) {
            return $this->replay->yieldFor($key, $providers, $consumers, $this->astReader->read(...), $ceiling);
        }

        $eventId = substr($key, \strlen('event:'));
        $totals = ['gains' => [], 'costs' => [], 'unpriced' => []];

        foreach ($consumers as $cardId) {
            $artifact = $this->astReader->read($cardId);
            if ($artifact === null) {
                continue;
            }

            $rendered = $this->yield->forTrigger($artifact, $eventId, $ceiling);
            foreach (['gains', 'costs'] as $column) {
                $totals[$column] = $this->merge($totals[$column], $rendered['total'][$column]);
            }

            $totals['unpriced'] = $this->merge($totals['unpriced'], $rendered['unpriced']);
        }

        return $totals;
    }

    /**
     * À quel **niveau** cet appariement lie ses deux bouts (14.1).
     *
     * Chaque couple (fournisseur, écouteur) est confronté séparément, et le résumé de la ligne est
     * le **plus fort** des niveaux obtenus : une seule paire qui se déclenche suffit à faire de
     * l'appariement une chaîne réelle, tandis qu'une ligne entièrement `nominal` est une ligne dont
     * la mesure démontre qu'aucune de ses cartes n'en déclenche une autre. Les comptes par niveau
     * voyagent à côté du résumé parce que « 1 pratique sur 6 » et « 6 sur 6 » ne se lisent pas
     * pareil, et qu'aucun des deux ne se déduit de l'étiquette seule.
     *
     * `null` hors des clefs d'événement, pour la raison qui vaut déjà au plafond et au rendement :
     * une clef de zone ou de ressource n'a pas de sujet de déclenchement à confronter, et rendre
     * `practical` par défaut affirmerait une compatibilité que rien n'a mesurée.
     *
     * <a id="par-extremite"></a>
     * **`byProvider` / `byConsumer` — le même verdict à la maille d'UNE extrémité (14.4).** La
     * boucle ci-dessous confrontait déjà chaque couple et n'en gardait que la somme ; ces deux
     * cartes sont ce qu'elle jetait, rangé par carte. Ce n'est donc pas une seconde mesure : c'est
     * la **même**, résumée par `strongest()` — la règle de lecture que le résumé de ligne applique
     * déjà, « jamais une moyenne » ({@see ChainLink::LEVELS}). Le résumé de la ligne reste d'ailleurs
     * le plus fort de ces deux cartes, donc les trois lectures ne peuvent pas diverger.
     *
     * **Ce que la vue du graphe en fait, et pourquoi la maille est celle-là.** Un graphe biparti a
     * pour arêtes `fournisseur → clef` et `clef → écouteur` : une arête est exactement une
     * extrémité dans un rôle, jamais un couple. Servir les couples n'aurait donc rien à colorer, et
     * les recomposer dans le navigateur serait la seconde dérivation que tout cet écran refuse.
     *
     * **Ce que ces cartes NE disent PAS**, et la légende du graphe le répète : `practical` sur une
     * arête veut dire « cette carte prend part à au moins un couple que rien n'interdit », jamais
     * « ce couple-ci fonctionne ». Seul `nominal` reste une démonstration — une carte `nominal` est
     * une carte dont AUCUN couple ne se déclenche, et c'est le renseignement utile : ce sont les
     * quatre écouteurs inertes d'`event:card_played` sur `Zed Lex 1`.
     *
     * **Une extrémité absente de ces cartes est une extrémité non confrontée**, pas une extrémité
     * pratique : un artefact illisible fait sauter le couple entier (les deux `continue`
     * ci-dessous), et l'écran doit alors dire « la question ne se pose pas » comme il le fait déjà
     * pour une clef de zone. Les clefs sont donc posées **dans** la boucle des couples, jamais
     * pré-remplies.
     *
     * @param list<string> $providers
     * @param list<string> $consumers
     *
     * @return array{
     *     level: string,
     *     pairs: array<string, int>,
     *     byProvider: array<string, string>,
     *     byConsumer: array<string, string>,
     * }|null
     */
    private function linkFor(string $key, array $providers, array $consumers): ?array
    {
        $replay = ReplayRoute::isReplayKey($key);
        if (!$replay && !str_starts_with($key, 'event:')) {
            return null;
        }

        $eventId = substr($key, \strlen('event:'));
        $pairs = array_fill_keys(ChainLink::LEVELS, 0);
        $level = ChainLink::NOMINAL;
        $byProvider = [];
        $byConsumer = [];

        // Une clef de rejeu se confronte par le lien de la famille (`ReplayChain#lien`), mêmes trois issues — et
        // lit les artefacts à la demande, seulement le bout dont elle a besoin (`ReplayChain#lecture-paresseuse`).
        if ($replay) {
            foreach ($providers as $providerId) {
                foreach ($consumers as $consumerId) {
                    $pair = $this->replay->between($this->astReader->read(...), $providerId, $consumerId, $key);
                    ++$pairs[$pair];
                    $level = $this->link->strongest($level, $pair);
                    $byProvider[$providerId] = $this->raise($byProvider, $providerId, $pair);
                    $byConsumer[$consumerId] = $this->raise($byConsumer, $consumerId, $pair);
                }
            }

            return ['level' => $level, 'pairs' => $pairs, 'byProvider' => $byProvider, 'byConsumer' => $byConsumer];
        }

        foreach ($providers as $providerId) {
            $provider = $this->astReader->read($providerId);
            if ($provider === null) {
                continue;
            }

            foreach ($consumers as $consumerId) {
                $consumer = $this->astReader->read($consumerId);
                if ($consumer === null) {
                    continue;
                }

                $pair = $this->link->between($provider, $providerId, $consumer, $consumerId, $eventId);
                ++$pairs[$pair];
                $level = $this->link->strongest($level, $pair);
                $byProvider[$providerId] = $this->raise($byProvider, $providerId, $pair);
                $byConsumer[$consumerId] = $this->raise($byConsumer, $consumerId, $pair);
            }
        }

        return [
            'level' => $level,
            'pairs' => $pairs,
            'byProvider' => $byProvider,
            'byConsumer' => $byConsumer,
        ];
    }

    /**
     * Le niveau d'une extrémité, relevé par un couple de plus — `NOMINAL` étant le plancher que
     * `strongest()` fait monter, exactement comme le résumé de ligne part de lui.
     *
     * @param array<string, string> $levels
     */
    private function raise(array $levels, string $cardId, string $level): string
    {
        return $this->link->strongest($levels[$cardId] ?? ChainLink::NOMINAL, $level);
    }

    /**
     * @param array<string, int> $into
     * @param array<string, int> $from
     *
     * @return array<string, int>
     */
    private function merge(array $into, array $from): array
    {
        foreach ($from as $unit => $count) {
            $into[$unit] = ($into[$unit] ?? 0) + $count;
        }

        ksort($into);

        return $into;
    }

    /**
     * Les clefs appariées qu'aucune nature ne réclame — vide aujourd'hui, et c'est le but :
     * un préfixe de clef ajouté à l'index sans être rattaché à une des cinq colonnes de §5.2
     * disparaîtrait du compte sans rien signaler.
     *
     * @param list<array{key: string, nature: ?string, providers: list<string>,
     *                    consumers: list<string>, ceiling: ?int,
     *                    yield: array{gains: array<string, int>, costs: array<string, int>,
     *                                  unpriced: array<string, int>}|null,
     *                    link: array{level: string, pairs: array<string, int>,
     *                                 byProvider: array<string, string>,
     *                                 byConsumer: array<string, string>}|null}> $pairings
     *
     * @return list<string>
     */
    private function unindexed(array $pairings): array
    {
        $keys = [];
        foreach ($pairings as $pairing) {
            if ($pairing['nature'] === null) {
                $keys[] = $pairing['key'];
            }
        }

        return $keys;
    }

    /**
     * Les cartes du deck qui se déplacent ELLES-MÊMES — un fait de la carte, publié à côté des appariements et
     * jamais parmi eux (⚖️ n°5 C) : aucune chaîne n'est tentée, aucun compteur ne le lit.
     *
     * @param list<string> $cardIds
     *
     * @return list<array{card: string, route: string, gesture: string, cost: bool}>
     */
    private function selfReplays(array $cardIds): array
    {
        $facts = [];
        foreach ($cardIds as $cardId) {
            foreach ($this->index->selfReplaysOf((string) $cardId) as $fact) {
                $facts[] = ['card' => (string) $cardId, ...$fact];
            }
        }

        return $facts;
    }

    /**
     * @param list<string>      $cardIds
     * @param array<string,int> $deck
     *
     * @return list<string>
     */
    private function inDeck(array $cardIds, array $deck): array
    {
        return array_values(array_filter($cardIds, static fn (string $id): bool => isset($deck[$id])));
    }
}
