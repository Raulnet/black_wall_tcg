<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Game\Decision\Mulligan\ChainDistanceCriterion;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckInteractions;
use InvalidArgumentException;

/**
 * Le pont entre l'**inventaire dérivé** de l'étape 12 et le **critère nommé** de l'étape 10.
 *
 * Une chaîne est un fait sur deux cartes, et l'index le produit sans que personne l'écrive.
 * *Laquelle* un deck joue est un plan, et le playbook la nomme. Cette classe fait la jonction et
 * rien d'autre : elle ne choisit aucune chaîne, elle en résout une nommée.
 *
 * **Ne jamais lui faire choisir, et c'est le contrat qui n'a pas bougé.** « La chaîne au plus haut
 * plafond » serait commode et serait un verdict — le premier interdit de l'étape 10. Ce qui a
 * changé le 2026-08-14 est **qui nomme** : un playbook est désormais dérivé de l'étude du deck
 * (`RiftboundPlaybookDeriver`) puis confronté, là où ce docblock disait « la raison même pour
 * laquelle un playbook est déclaré ». Le dériveur hérite du même interdit et le tient de la même
 * façon — quand plusieurs chaînes existent et qu'aucune mesure ne dit laquelle, il **refuse**
 * plutôt que d'en préférer une. Une clef absente reste donc une erreur bruyante qui liste ce que
 * le deck porte réellement, jamais un repli silencieux.
 *
 * **Elle rend une courbe, pas un critère.** La distance se publie sur toutes ses valeurs (`d0`,
 * `d1`, …), parce que couper la courbe demanderait un seuil et que le dossier n'autorise que des
 * seuils mesurés. La dernière valeur possible est exclue par `ChainDistanceCriterion` lui-même :
 * elle serait satisfaite par une main vide.
 */
final readonly class ChainCriteriaFactory
{
    public function __construct(private RiftboundDeckInteractions $interactions)
    {
    }

    /**
     * La chaîne nommée, résolue une fois — et **une seule**, parce que le critère et la politique
     * qui en sortent doivent décrire le même plan (`DerivedChain`).
     */
    public function resolve(Deck $deck, string $chainKey): DerivedChain
    {
        return new DerivedChain($chainKey, $this->rolesOf($deck, $chainKey));
    }

    /**
     * La courbe complète d'une chaîne nommée : un critère par distance, du plus exigeant au plus
     * lâche.
     *
     * @return list<ChainDistanceCriterion>
     */
    public function curveFor(Deck $deck, string $chainKey): array
    {
        return $this->resolve($deck, $chainKey)->criteria();
    }

    /**
     * Les deux extrémités de la chaîne, **telles que l'appariement les publie**.
     *
     * Les relire autrement — par exemple en réinterrogeant l'index carte par carte — ferait deux
     * dérivations du même fait, et l'étape 12 a payé deux fois pour apprendre qu'elles divergent
     * en silence.
     *
     * @return list<list<string>>
     */
    private function rolesOf(Deck $deck, string $chainKey): array
    {
        $derived = $this->interactions->derive($this->cardIdsOf($deck));

        foreach ($derived['pairings'] as $pairing) {
            if ($pairing['key'] === $chainKey) {
                return [$pairing['providers'], $pairing['consumers']];
            }
        }

        $available = [];
        foreach ($derived['pairings'] as $pairing) {
            $available[] = $pairing['key'];
        }

        throw new InvalidArgumentException(sprintf(
            'Deck "%s" carries no chain "%s". A declared chain a deck cannot run is a plan, not a '
            . 'measurement. It does carry: %s.',
            (string) $deck->getName(),
            $chainKey,
            $available === [] ? 'nothing at all' : implode(', ', $available),
        ));
    }

    /**
     * Les identifiants **corpus** des cartes du deck : la clef de l'index, et le seul pont entre
     * une liste en base et un artefact sur disque.
     *
     * @return list<string>
     */
    private function cardIdsOf(Deck $deck): array
    {
        $ids = [];
        foreach ($deck->getDeckCards() as $deckCard) {
            $originId = $deckCard->getCard()?->getOriginId();
            if ($originId !== null) {
                $ids[] = $originId;
            }
        }

        return $ids;
    }
}
