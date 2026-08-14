<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use RuntimeException;

/**
 * Écrit `{slug}.playbook.json` à côté de la liste qu'il décrit, **et ne le réécrit pas quand rien
 * n'a changé**.
 *
 * <a id="suivi"></a>
 * **Le fichier est suivi dans git**, même raisonnement que `resources/deck-baseline/` : ce qui
 * compte n'est pas son contenu mais qu'il **bouge**. Une étude qui dérive en silence est le défaut
 * que rien d'autre ne signalerait, et le diff est le seul garde contre elle.
 *
 * <a id="date"></a>
 * **D'où la seule subtilité de cette classe : `derivedAt` date le contenu, pas le passage.** Une
 * horloge posée à chaque exécution ferait bouger le fichier tous les jours, donc rendrait le diff
 * illisible précisément là où il est le seul signal — on ne saurait plus distinguer « l'étude a
 * bougé » de « quelqu'un a relancé la commande ». Le contenu est donc comparé au fichier existant
 * **en ignorant la date**, et la date n'est renouvelée que s'il diffère.
 */
final readonly class RiftboundPlaybookWriter
{
    /**
     * `JSON_PRETTY_PRINT` parce que le fichier est suivi et relu par un humain ; les slashes non
     * échappés parce qu'une clef de chaîne n'en contient pas et qu'un `\/` serait du bruit de
     * diff.
     */
    private const ENCODE = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE;

    public function __construct(private string $decksDir)
    {
    }

    public function pathFor(string $slug): string
    {
        return $this->decksDir . '/' . $slug . '.playbook.json';
    }

    /**
     * Écrit le playbook et dit **s'il a changé quelque chose**.
     *
     * @param array<string, mixed> $payload
     */
    public function write(string $slug, array $payload, string $today): bool
    {
        $path = $this->pathFor($slug);
        $existing = $this->readExisting($path);

        $payload['derivedFrom']['derivedAt'] = $this->dateFor($existing, $payload, $today);

        $encoded = json_encode($payload, self::ENCODE);
        if ($encoded === false) {
            throw new RuntimeException(sprintf('Playbook of "%s" could not be encoded.', $slug));
        }
        $encoded .= "\n";

        if ($existing !== null && $existing['raw'] === $encoded) {
            return false;
        }

        if (file_put_contents($path, $encoded) === false) {
            throw new RuntimeException(sprintf('Playbook "%s" could not be written.', $path));
        }

        return true;
    }

    /**
     * La date à porter : celle du fichier existant quand le contenu dérivé est identique, celle du
     * jour sinon.
     *
     * La comparaison porte sur le payload **privé de sa date**, ce qui est le seul champ que la
     * dérivation ne produit pas. Comparer les fichiers entiers ferait que la date se justifie
     * elle-même — elle diffère, donc on la renouvelle, donc elle diffère.
     *
     * @param array{raw: string, decoded: array<string, mixed>}|null $existing
     * @param array<string, mixed>                                   $payload
     */
    private function dateFor(?array $existing, array $payload, string $today): string
    {
        if ($existing === null) {
            return $today;
        }

        $previous = $existing['decoded'];
        $previousDate = $previous['derivedFrom']['derivedAt'] ?? null;

        // La comparaison se fait à date NEUTRALISÉE des deux côtés, pas date retirée d'un seul :
        // le dériveur pose la clef (pour sa place) avec la valeur `null`, donc la retirer ici
        // ferait différer deux payloads identiques par la seule présence d'une clef.
        $previous['derivedFrom']['derivedAt'] = null;

        return $previous === $payload && \is_string($previousDate) ? $previousDate : $today;
    }

    /**
     * @return array{raw: string, decoded: array<string, mixed>}|null
     */
    private function readExisting(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }

        $raw = (string) file_get_contents($path);
        $decoded = json_decode($raw, true);

        // Un fichier illisible est traité comme absent plutôt que fatal : le dériveur est la
        // source, donc le réécrire est la bonne réponse — et le diff dira ce qui s'est passé.
        return \is_array($decoded) ? ['raw' => $raw, 'decoded' => $decoded] : null;
    }
}
