<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckBuild;

use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckCardResolver;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;

/**
 * Relit une liste collée **ligne par ligne**, sans jamais s'arrêter à la première fautive.
 *
 * `RiftboundDeckListParser` lève à la première erreur, et c'est le bon comportement pour
 * l'import du corpus : un fichier du dépôt qui ne parse pas est un bug qu'il faut voir. Ce
 * n'est pas le bon comportement pour une liste collée par quelqu'un, où trois fautes de
 * frappe sur soixante lignes ne doivent pas coûter les cinquante-sept autres — d'où ce
 * second lecteur, qui **collecte** au lieu de lever.
 *
 * Il ne modifie rien : il rend un rapport. Décider quoi en faire appartient à l'appelant,
 * et à l'utilisateur qui lit la prévisualisation avant de valider.
 */
final readonly class RiftboundImportReview
{
    public function __construct(
        private RiftboundDeckCardResolver $resolver,
        private RiftboundGroupResolver $groups,
    ) {
    }

    /**
     * @return array{
     *     lines: list<array{line: int, quantity: int, name: string, group: string, cardId: int}>,
     *     errors: list<array{line: int, text: string, reason: string, suggestion: ?string}>,
     *     counts: array<string, int>
     * }
     */
    public function review(Game $game, string $text): array
    {
        $this->resolver->prime($game);

        $lines = [];
        $errors = [];
        $section = null;

        foreach (preg_split('/\R/', $text) ?: [] as $index => $raw) {
            $number = $index + 1;
            $line = trim($raw);

            if ($line === '') {
                continue;
            }

            if (str_ends_with($line, ':')) {
                $section = $this->section(substr($line, 0, -1));
                if ($section === null) {
                    $errors[] = $this->error($number, $line, sprintf(
                        'Unknown section — expected one of %s',
                        implode(', ', array_values(RiftboundDeckListParser::HEADERS)),
                    ));
                }

                continue;
            }

            $entry = $this->entry($number, $line, $section);
            if (isset($entry['reason'])) {
                $errors[] = $entry;

                continue;
            }

            $lines[] = $entry;
        }

        return ['lines' => $lines, 'errors' => $errors, 'counts' => $this->counts($lines)];
    }

    /**
     * Une ligne `3 Disintegrate`, ou l'erreur qui explique pourquoi elle n'en est pas une.
     *
     * @return array<string, mixed>
     */
    private function entry(int $number, string $line, ?string $section): array
    {
        if (preg_match('/^(\d+)\s+(.+)$/u', $line, $matches) !== 1) {
            return $this->error($number, $line, 'Expected a quantity followed by a card name');
        }

        $quantity = (int) $matches[1];
        $name = trim($matches[2]);

        if ($quantity < 1) {
            return $this->error($number, $line, 'A quantity below one removes nothing — drop the line instead');
        }

        $card = $this->resolver->resolve($name);
        if ($card === null) {
            // La suggestion n'est calculée que sur l'échec : c'est un balayage du corpus, et
            // le faire sur les soixante lignes valides d'une liste correcte serait payé pour
            // rien.
            return $this->error(
                $number,
                $line,
                sprintf('Card "%s" not found', $name),
                $this->resolver->suggest($name),
            );
        }

        // La section déclarée dans le texte l'emporte quand elle existe — c'est le seul
        // endroit où le sideboard et le Chosen Champion peuvent être dits, puisque le type
        // de la carte ne les distingue pas. Sinon on retombe sur la déduction du serveur.
        $group = $section ?? $this->groups->deduce($card);
        if ($group === null) {
            return $this->error($number, $line, sprintf('"%s" is not a card a deck is built from', $name));
        }

        if (!in_array($group, $this->groups->eligibleGroups($card), true)) {
            return $this->error(
                $number,
                $line,
                sprintf('"%s" cannot go in the %s group', (string) $card->getName(), $group),
            );
        }

        return [
            'line' => $number,
            'quantity' => $quantity,
            'name' => (string) $card->getName(),
            'group' => $group,
            'cardId' => (int) $card->getId(),
        ];
    }

    /**
     * @return array{line: int, text: string, reason: string, suggestion: ?string}
     */
    private function error(int $number, string $text, string $reason, ?string $suggestion = null): array
    {
        return ['line' => $number, 'text' => $text, 'reason' => $reason, 'suggestion' => $suggestion];
    }

    /** L'en-tête tel qu'il est écrit, à la casse et aux espaces près — comme le parseur. */
    private function section(string $header): ?string
    {
        $key = strtolower(str_replace([' ', '_'], '', trim($header)));

        return RiftboundDeckListParser::SECTIONS[$key] ?? null;
    }

    /**
     * Les compteurs **avant** validation : c'est ce qui attrape un main deck à 39 alors
     * qu'on croyait en coller 40, au moment où il est encore temps de corriger le texte.
     *
     * @param list<array<string, mixed>> $lines
     * @return array<string, int>
     */
    private function counts(array $lines): array
    {
        $counts = [];
        foreach (RiftboundGroupResolver::ORDER as $group) {
            $counts[$group] = 0;
        }

        foreach ($lines as $line) {
            $counts[$line['group']] += $line['quantity'];
        }

        return $counts;
    }
}
