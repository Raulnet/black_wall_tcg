<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\CardInstance;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Une main rendue lisible par un navigateur : l'instance, la carte, et ce qu'il faut pour la
 * dessiner.
 *
 * **Les données de carte viennent du corpus, pas de la liste de deck** — et c'est la différence
 * avec `MulliganViewFactory`, qui les résout dans `RiftboundDeckComposition`. La raison n'est pas
 * une préférence : `{jeu}:decks:import` réécrit chaque deck importé à chaque `make db`, donc une
 * main relue depuis sa liste après une remise à zéro décrirait des cartes qui ne sont plus les
 * mêmes. Un snapshot est autonome et nomme ses cartes par `Card::$originId` précisément pour
 * survivre à cela ; c'est ce nom que l'on résout ici.
 *
 * Rien de secret n'en sort : le corpus est public, `/cards` le publie. Le masquage est en amont —
 * l'appelant décide *de quelle main* il demande la description, et ne demande jamais celle d'en
 * face.
 *
 * **Une carte introuvable est décrite quand même**, avec son seul identifiant. C'est l'inverse du
 * choix de `MulliganViewFactory`, qui refuse, et les deux sont justes : une politique d'IA qui
 * lirait une carte à coût zéro déciderait pour une raison fausse, là où une interface qui refuse
 * d'afficher une main rend la partie injouable pour un défaut d'affichage.
 */
final readonly class RiftboundHandView
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param list<CardInstance> $cards
     *
     * @return list<array<string, mixed>>
     */
    public function describe(array $cards): array
    {
        $known = $this->resolve(array_map(static fn (CardInstance $c): string => $c->cardId, $cards));

        $described = [];
        foreach ($cards as $position => $instance) {
            $card = $known[$instance->cardId] ?? null;
            $described[] = [
                // La position dans la main, parce que c'est ce qu'une action de 117.1 nomme.
                'position' => $position,
                'instanceId' => $instance->instanceId,
                'cardId' => $instance->cardId,
                'name' => $card?->getName() ?? $instance->cardId,
                'energy' => $card?->getEnergy(),
                'power' => $card?->getPower(),
                // 479.2.a (task-220) — un objet dont un effet a POSÉ les types et la Base Might est décrit avec eux
                // (`BecameType` `#sur-lobjet`) : l'offre du Move (144) et la désignation (355.9) lisent ces types-ci.
                'might' => $instance->becameType()->baseMight ?? $card?->getMight(),
                'convertedCost' => $card?->getConvertedCost(),
                'domains' => $card === null ? [] : $this->domainIds($card),
                'types' => $instance->becameType()->cardTypeIds ?? ($card === null ? [] : $this->typeIds($card)),
                'imgUrl' => $card?->getImgUrl(),
            ];
        }

        return $described;
    }

    /**
     * Le NOM de chaque carte de corpus demandée, en une requête — pour une source qui n'a aucune
     * instance à décrire (une fenêtre posée par un sort résolu, task-177). Une carte inconnue du
     * corpus garde son identifiant, la stance de `describe()`.
     *
     * @param list<string> $cardIds
     *
     * @return array<string, string>
     */
    public function namesOf(array $cardIds): array
    {
        $known = $this->resolve($cardIds);
        $names = [];
        foreach ($cardIds as $cardId) {
            $names[$cardId] = ($known[$cardId] ?? null)?->getName() ?? $cardId;
        }

        return $names;
    }

    /**
     * @param list<string> $originIds
     *
     * @return array<string, CardRiftbound>
     */
    private function resolve(array $originIds): array
    {
        $originIds = array_values(array_unique($originIds));
        if ($originIds === []) {
            return [];
        }

        // Une requête pour toute la main, jamais une par carte : le motif que
        // `DeckCardRepository::summarizeDecks()` impose partout ailleurs dans ce dépôt.
        $cards = $this->entityManager->getRepository(CardRiftbound::class)
            ->findBy(['originId' => $originIds]);

        $byOriginId = [];
        foreach ($cards as $card) {
            $originId = $card->getOriginId();
            if ($originId !== null) {
                $byOriginId[$originId] = $card;
            }
        }

        return $byOriginId;
    }

    /**
     * @return list<string>
     */
    private function domainIds(CardRiftbound $card): array
    {
        $domains = [];
        foreach ($card->getDomains() as $domain) {
            $originId = $domain->getOriginId();
            if ($originId !== null) {
                $domains[] = $originId;
            }
        }

        return $domains;
    }

    /**
     * Les identifiants de classification, que `card/_types.html.twig` sait déjà rendre en
     * pictogrammes — l'écran de mise en place n'a donc aucune table à réinventer.
     *
     * @return list<string>
     */
    private function typeIds(CardRiftbound $card): array
    {
        $types = [];
        foreach ($card->getClassifications() as $classification) {
            $originId = $classification->getOriginId();
            if ($originId !== null) {
                $types[] = $originId;
            }
        }

        return $types;
    }
}
