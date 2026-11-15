<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundDomainIdentity;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundGroupResolver;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\RiftboundDeckLegality;

/**
 * The full state of a deck, as the builder renders it.
 *
 * **Every mutation returns this whole payload**, rather than a `204` or a diff. A `204`
 * would cost a second round trip to refresh counters the mutation already knew; a diff
 * would need patch logic on the client, which is a second implementation of the deck state
 * and the one that would drift. At this size — six groups, a few dozen lines — sending
 * everything is both simpler and smaller than the machinery to avoid it.
 *
 * The **labels of the legality checks come from the server**, never rebuilt from a status
 * code on the client: the rules live in `RiftboundDeckLegality`, and a client that composed
 * its own sentences would be a second place where the rules are written down. The builder is
 * Riftbound's own, so it takes `RiftboundDeckLegality` by its class rather than through
 * `DeckLegalityService`: there is no other game's legality it could ever be asked for.
 */
final readonly class RiftboundDeckSerializer
{
    public function __construct(
        private RiftboundDeckLegality $legality,
        private RiftboundCatalogSerializer $cards,
        private RiftboundGroupResolver $groups,
        private RiftboundDomainIdentity $identity,
    ) {
    }

    /**
     * @param array<string, list<DeckCard>> $sections
     *
     * @return array<string, mixed>
     */
    public function deck(Deck $deck, array $sections): array
    {
        return [
            'id' => $deck->getId(),
            'name' => $deck->getName(),
            'revision' => $deck->getRevision(),
            'updatedAt' => $deck->getUpdatedAt()?->format(DATE_ATOM),
            // Un deck importé est de la donnée dérivée : le client doit le savoir pour
            // afficher un écran en lecture seule plutôt que des boutons qui échoueront.
            'imported' => $deck->isImported(),
            'identity' => $this->identity->of($deck),
            'groups' => $this->groups($sections),
            'legality' => $this->legality($deck, $sections),
            'text' => $this->text($sections),
        ];
    }

    /**
     * @param array<string, list<DeckCard>> $sections
     *
     * @return list<array<string, mixed>>
     */
    private function groups(array $sections): array
    {
        $groups = [];

        // L'ordre vient de la mise en place d'une partie (rule 110), pas de la fréquence
        // d'usage : un groupe vide reste à sa place plutôt que de disparaître, sinon la
        // liste se réorganiserait sous le curseur au premier ajout.
        foreach (RiftboundGroupResolver::ORDER as $key) {
            $lines = $sections[$key] ?? [];
            $groups[] = [
                'key' => $key,
                'count' => array_reduce(
                    $lines,
                    static fn (int $total, DeckCard $line): int => $total + $line->getQuantity(),
                    0,
                ),
                'cards' => $this->lines($lines),
            ];
        }

        return $groups;
    }

    /**
     * @param list<DeckCard> $lines
     *
     * @return list<array<string, mixed>>
     */
    private function lines(array $lines): array
    {
        $serialized = [];
        foreach ($lines as $line) {
            $card = $line->getCard();
            if (!$card instanceof CardRiftbound) {
                continue;
            }

            $serialized[] = ['quantity' => $line->getQuantity()] + $this->cards->card($card);
        }

        // Par coût puis par nom : c'est l'ordre dans lequel on relit une courbe, et le seul
        // qui ne bouge pas quand une quantité change.
        usort($serialized, static fn (array $a, array $b): int
            => [$a['cost'], $a['name']] <=> [$b['cost'], $b['name']]);

        return $serialized;
    }

    /**
     * @param array<string, list<DeckCard>> $sections
     *
     * @return array<string, mixed>
     */
    private function legality(Deck $deck, array $sections): array
    {
        $checks = $this->legality->checks($deck, $sections);
        $failed = array_filter($checks, static fn (LegalityCheck $c): bool => $c->status === LegalityCheck::FAIL);

        return [
            'legal' => $failed === [],
            'checks' => array_map(static fn (LegalityCheck $check): array => [
                'status' => $check->status,
                'label' => $check->label,
                // Ce que `label` dit en français, sous une forme relisible : le sujet nomme la
                // contrainte sans dépendre de la phrase, et les deux nombres se comparent d'une
                // analyse à l'autre là où « Main deck 39 (≥ 40) » ne se compare à rien.
                'subject' => $check->subject,
                'actual' => $check->actual,
                'expected' => $check->expected,
                // Null quand le règlement ne dit rien — le client affiche alors `§20`, et
                // surtout pas un numéro plausible.
                'rule' => $check->rule,
                // Les cartes que la ligne accuse, quand elle peut les nommer : c'est ce qui
                // rend une ligne en échec cliquable jusqu'à la carte fautive. Vide pour une
                // contrainte de taille, qui n'accuse aucune carte en particulier.
                'cardIds' => $check->cardIds,
            ], $checks),
        ];
    }

    /**
     * La vue Texte : **exactement** le format de `Resources/Decks/*.txt`.
     *
     * Les en-têtes viennent de `RiftboundDeckListParser::SECTIONS` retourné, donc l'export
     * ne peut pas dériver du seul format que l'import sait relire. C'est ce qui en fait le
     * seul export sans perte du projet, et la raison pour laquelle il n'y a pas de second
     * format « code de deck ».
     *
     * @param array<string, list<DeckCard>> $sections
     */
    private function text(array $sections): string
    {
        $blocks = [];

        // `EXPORT_ORDER`, pas l'ordre d'affichage : les seize fichiers mettent le main deck
        // en troisième, et c'est ce qui rend l'aller-retour identique à l'octet près.
        foreach (RiftboundDeckListParser::EXPORT_ORDER as $key) {
            $lines = $sections[$key] ?? [];
            if ($lines === []) {
                continue;
            }

            $block = [(RiftboundDeckListParser::HEADERS[$key] ?? $key) . ':'];

            // Quantité décroissante puis nom : l'ordre des fichiers, et surtout un ordre
            // **déterministe** — sans lui, deux exports du même deck peuvent différer selon
            // ce que la base a renvoyé, et le diff d'une liste versionnée devient illisible.
            $sorted = $lines;
            usort($sorted, static fn (DeckCard $a, DeckCard $b): int => [
                $b->getQuantity(), (string) $a->getCard()?->getName(),
            ] <=> [$a->getQuantity(), (string) $b->getCard()?->getName()]);

            foreach ($sorted as $line) {
                $block[] = sprintf('%d %s', $line->getQuantity(), (string) $line->getCard()?->getName());
            }

            $blocks[] = implode("\n", $block);
        }

        return implode("\n\n", $blocks);
    }
}
