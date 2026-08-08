<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Ast\Index\ChainCeiling;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;

/**
 * Les appariements qu'un deck porte **en propre**, dérivés par lookup dans l'index inversé
 * (étape 12 tâche 2).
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
 */
final readonly class RiftboundDeckInteractions
{
    public function __construct(
        private InteractionIndex $index,
        private ChainCeiling $ceiling,
        private RiftboundCardAstReader $astReader,
    ) {
    }

    /**
     * @param list<string> $cardIds identifiants corpus des cartes du deck, doublons compris ou
     *                              non : l'appariement porte sur la présence, pas sur le nombre
     *                              de copies
     *
     * @return array{
     *     pairings: list<array{key: string, nature: ?string, providers: list<string>,
     *                            consumers: list<string>, ceiling: ?int}>,
     *     selfPairings: list<array{key: string, nature: ?string, cards: list<string>}>,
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

            $pairings[] = [
                'key' => $key,
                'nature' => $nature,
                'providers' => $providers,
                'consumers' => $across === [] ? $consumers : $across,
                'ceiling' => $this->ceilingFor($key, $providers),
            ];

            if ($nature !== null) {
                ++$byNature[$nature];
            }
        }

        return [
            'pairings' => $pairings,
            'selfPairings' => $selfPairings,
            'byNature' => $byNature,
            'unindexed' => $this->unindexed($pairings),
        ];
    }

    /**
     * Combien de fois l'événement d'une clef peut survenir, **au plus**, avec les
     * fournisseurs présents dans ce deck (étape 12 tâche 3).
     *
     * `null` hors des clefs d'événement : un plafond de déclenchements n'a aucun sens sur une
     * zone ou une ressource, et rendre 0 le laisserait lire comme « aucun ».
     *
     * La somme porte sur les fournisseurs d'**une même clef** — même événement, même nature.
     * Additionner deux clefs produirait le score de synergie que le dossier interdit, et cette
     * méthode n'en offre pas le moyen : elle est appelée une fois par appariement.
     *
     * @param list<string> $providers
     */
    private function ceilingFor(string $key, array $providers): ?int
    {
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
     * Les clefs appariées qu'aucune nature ne réclame — vide aujourd'hui, et c'est le but :
     * un préfixe de clef ajouté à l'index sans être rattaché à une des cinq colonnes de §5.2
     * disparaîtrait du compte sans rien signaler.
     *
     * @param list<array{key: string, nature: ?string, providers: list<string>,
     *                    consumers: list<string>, ceiling: ?int}> $pairings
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
