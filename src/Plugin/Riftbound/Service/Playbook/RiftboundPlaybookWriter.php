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
 *
 * <a id="empreinte"></a>
 * **Depuis la task-15, cette classe pose une seconde valeur que la dérivation ne produit pas :
 * `contentFingerprint`, l'identité de la dérivation** — ce qu'une partie cite pour dire quelle
 * version du plan l'a fait décider (`.agent/roadmap.md`, « Le cycle du plan »).
 *
 * Elle est ici et pas dans le dériveur pour une raison de forme et non de rangement : **une
 * empreinte ne peut pas porter sur un contenu qui la contient**. Elle porte donc sur le payload
 * dont les DEUX champs remplis par cet écrivain sont neutralisés — exactement l'objet que
 * `dateFor()` comparait déjà. Les deux mécanismes lisent la même normalisation
 * ({@see neutralized()}), ce qui les empêche de diverger : une empreinte qui couvrirait la date
 * changerait à chaque renouvellement de date, et la date se justifierait alors elle-même.
 *
 * Conséquence recherchée, et c'est le test d'idempotence qui la tient : deux passages sur une étude
 * inchangée produisent la même empreinte, donc le même payload, donc **aucun diff**.
 *
 * <a id="v2"></a>
 * **Elle écrit la v2 comme la v1, et la v1 comme avant** (task E2/2.7, `$defs.PlaybookV2`) : `plays`,
 * `deckValues` et leurs entrées `derivedFrom.values` sont du contenu dérivé comme un autre, donc
 * l'empreinte les couvre et l'idempotence les compare sans un mot de plus ici. Ce que la v2 ajoute est
 * un **refus avant toute écriture** : l'écrivain ne décide aucune valeur, il refuse un payload qui lui
 * demanderait d'en compléter une ({@see RiftboundPlaybookV2Guard}, `#aucune-valeur`).
 */
final readonly class RiftboundPlaybookWriter
{
    /**
     * `JSON_PRETTY_PRINT` parce que le fichier est suivi et relu par un humain ; les slashes non
     * échappés parce qu'une clef de chaîne n'en contient pas et qu'un `\/` serait du bruit de
     * diff.
     */
    private const ENCODE = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE;

    private RiftboundPlaybookV2Guard $guard;

    public function __construct(private string $decksDir)
    {
        $this->guard = new RiftboundPlaybookV2Guard();
    }

    public function pathFor(string $slug): string
    {
        return $this->decksDir . '/' . $slug . '.playbook.json';
    }

    /**
     * Retire le playbook d'un deck qui n'en dérive plus, et dit s'il y en avait un.
     *
     * <a id="perime"></a>
     * **Un fichier généré qui survit à sa dérivation est pire qu'un fichier absent**, et le cas
     * s'est produit exactement une fois : quand les candidates ont été bornées à la nature
     * `trigger_enabling` (⚖️ n°1), quatre decks dont la seule chaîne était `cost_enabling` ont
     * cessé d'en dériver une. Leurs fichiers seraient restés sur le disque, `DeckPlaybookLoader`
     * les aurait lus sans rien remarquer, et `deck_plan` aurait suivi un plan que la dérivation
     * courante **refuse** — un plan périmé se lisant exactement comme un plan dérivé.
     *
     * C'est le pendant de l'idempotence : le dériveur est la source, donc l'ensemble des fichiers
     * doit être ce qu'il produit, ni plus ni moins.
     */
    public function remove(string $slug): bool
    {
        $path = $this->pathFor($slug);
        if (!is_file($path)) {
            return false;
        }

        unlink($path);

        return true;
    }

    /**
     * Écrit le playbook et dit **s'il a changé quelque chose** — après l'avoir refusé, slug en tête,
     * s'il n'est pas une v1 ou une v2 que l'écrivain sait écrire sans rien décider (`#v2`).
     *
     * @param array<string, mixed> $payload
     */
    public function write(string $slug, array $payload, string $today): bool
    {
        $this->guard->assertWritable($slug, $payload);

        $path = $this->pathFor($slug);
        $existing = $this->readExisting($path);

        // Une seule normalisation pour les deux champs, et elle est calculée AVANT que l'un ou
        // l'autre ne soit posé : c'est ce qui fait que l'empreinte identifie la dérivation seule.
        $derived = $this->neutralized($payload);

        $payload['derivedFrom']['contentFingerprint'] = $this->fingerprintOf($slug, $derived);
        $payload['derivedFrom']['derivedAt'] = $this->dateFor($existing, $derived, $today);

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
     * La comparaison porte sur le payload **privé des deux champs que cet écrivain remplit**.
     * Comparer les fichiers entiers ferait que la date se justifie elle-même — elle diffère, donc
     * on la renouvelle, donc elle diffère — et l'empreinte a exactement le même problème depuis
     * qu'elle existe, d'où une normalisation commune plutôt que deux.
     *
     * @param array{raw: string, decoded: array<string, mixed>}|null $existing
     * @param array<string, mixed>                                   $derived  déjà neutralisé
     */
    private function dateFor(?array $existing, array $derived, string $today): string
    {
        if ($existing === null) {
            return $today;
        }

        $previous = $existing['decoded'];
        $previousDate = $previous['derivedFrom']['derivedAt'] ?? null;

        return $this->neutralized($previous) === $derived && \is_string($previousDate)
            ? $previousDate
            : $today;
    }

    /**
     * Le payload tel que la **dérivation** l'a produit : les deux champs de l'écrivain remis à
     * `null`.
     *
     * Neutralisés et non retirés, et la nuance a déjà mordu une fois : le dériveur pose les deux
     * clefs (pour leur place) avec la valeur `null`, donc les retirer ici ferait différer deux
     * payloads identiques par la seule présence d'une clef. Un fichier écrit avant que
     * `contentFingerprint` n'existe n'a pas la clef du tout — il est donc lu comme différent, ce
     * qui est la lecture exacte : il ne porte pas l'identité que sa dérivation porte maintenant.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function neutralized(array $payload): array
    {
        $payload['derivedFrom']['derivedAt'] = null;
        $payload['derivedFrom']['contentFingerprint'] = null;

        return $payload;
    }

    /**
     * L'empreinte de ce que la dérivation a produit — l'identité que `session_decisions` cite.
     *
     * Encodée avec les **mêmes drapeaux** que le fichier : l'empreinte est alors celle du fichier
     * privé de ses deux champs d'écrivain, et non celle d'une sérialisation parallèle que personne
     * ne pourrait reproduire en regardant le disque.
     *
     * @param array<string, mixed> $derived déjà neutralisé
     */
    private function fingerprintOf(string $slug, array $derived): string
    {
        $encoded = json_encode($derived, self::ENCODE);
        if ($encoded === false) {
            throw new RuntimeException(sprintf('Playbook of "%s" could not be fingerprinted.', $slug));
        }

        return 'sha256:' . hash('sha256', $encoded);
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
