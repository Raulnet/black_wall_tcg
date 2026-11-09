<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Game\Decision\Playbook\Index\CardUsage;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexReader;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\RefusedUsage;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\ResolvedPrecondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\UnservablePlay;
use RuntimeException;
use stdClass;

/**
 * **L'écrivain d'un index de deck** (task E2/3.4) — `Resources/Decks/{slug}.index.json`, au format de
 * `DeckIndex.schema.json` (task 1.13), relu par {@see DeckIndexReader} (task 2.9). La forme de
 * {@see RiftboundPlaybookWriter} : `pathFor()`, `write()` idempotent, `remove()`, le dossier injecté.
 *
 * <a id="canonique"></a>
 * ## Un JSON canonique
 *
 * Les clefs dans l'ordre du schéma (`formatVersion`, `deck`, `versions`, `compiledAt`, `cards`, `refused`,
 * `unclassified`, `unservable`), les listes dans l'ordre où {@see DeckIndexCompiler} les rend (cartes et refus triés
 * par la 2.8, `unclassified` et `unservable` triés par la 3.4), les drapeaux de l'écrivain de Playbook. Un objet vide
 * s'écrit `{}` et non `[]` (`cards` d'un deck vide, une réservation nulle), et une réservation ne porte que ses
 * dimensions non nulles — « une dimension absente vaut 0 » (`$defs.Usage.reservation`).
 *
 * <a id="date"></a>
 * ## `compiledAt` date le contenu, pas le passage
 *
 * La règle de `RiftboundPlaybookWriter::dateFor()` : la date du fichier existant quand le contenu **privé de
 * `compiledAt`** est identique, `$today` sinon. Comparer les fichiers entiers ferait que la date se justifie
 * elle-même ; recompiler sans rien changer n'écrit donc aucun octet et ne touche pas au `mtime`, ce que le garde de la
 * 5.1 (recompiler, rougir sur un diff) demande.
 *
 * <a id="garde"></a>
 * ## Le garde compare ce que `write()` compare
 *
 * {@see self::drift()} pose la question de `#date` sans écrire : le fichier suivi, `compiledAt` neutralisé, contre la
 * recompilation encodée par le même `payload()`. Une seule définition de « même contenu » sert donc l'écriture
 * idempotente et le garde — un garde qui comparerait autrement rougirait sur ce que l'écrivain juge inchangé.
 */
final readonly class DeckIndexWriter
{
    private const ENCODE = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE;

    public function __construct(private string $decksDir)
    {
    }

    public function pathFor(string $slug): string
    {
        return $this->decksDir . '/' . $slug . DeckIndexReader::SUFFIX;
    }

    /**
     * Les slugs dont un index est présent dans le dossier, triés — ce que `riftbound:deck-index:build` confronte aux
     * Playbooks déclarés pour retirer un index orphelin (task E2/4.3).
     *
     * @return list<string>
     */
    public function indexedSlugs(): array
    {
        $slugs = [];
        foreach (glob($this->decksDir . '/*' . DeckIndexReader::SUFFIX) ?: [] as $path) {
            $slugs[] = basename($path, DeckIndexReader::SUFFIX);
        }
        sort($slugs);

        return $slugs;
    }

    /**
     * Retire l'index d'un deck qui n'a plus de Playbook, et dit s'il y en avait un — **jamais un index sans
     * Playbook** : un index qui survivrait à son Playbook se lirait comme un index courant
     * (`RiftboundPlaybookWriter#perime`).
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

    /** Écrit l'index et dit **s'il a changé quelque chose** (`#date`). */
    public function write(DeckIndex $index, string $today): bool
    {
        $path = $this->pathFor($index->deck);
        $payload = self::payload($index, null);
        $existing = is_file($path) ? (string) file_get_contents($path) : null;
        $encoded = self::encode(self::payload($index, self::dateFor($existing, $payload, $today))) . "\n";
        if ($existing === $encoded) {
            return false;
        }
        if (false === file_put_contents($path, $encoded)) {
            throw new RuntimeException(sprintf('Deck index "%s" could not be written.', $path));
        }

        return true;
    }

    /**
     * `#garde` — ce qui sépare l'index **suivi** de `$index` recompilé, **hors `compiledAt`** ; `null` quand ils sont
     * égaux. N'écrit rien : c'est la comparaison même de {@see self::write()} (`#date`), rendue au garde de la task
     * E2/5.1 (`riftbound:deck-index:build --check`, `make deck-index-check`) avec la version qui a bougé.
     */
    public function drift(DeckIndex $index): ?DeckIndexDrift
    {
        $path = $this->pathFor($index->deck);
        if (!is_file($path)) {
            return new DeckIndexDrift(true);
        }
        $neutral = self::payload($index, null);
        $tracked = json_decode((string) file_get_contents($path));
        if (!$tracked instanceof stdClass) {
            return new DeckIndexDrift(false, ['fichier' => [null, 'un JSON lisible']]);
        }
        $tracked->compiledAt = null;
        if (self::encode($tracked) === self::encode($neutral)) {
            return null;
        }
        $versions = $tracked->versions ?? null;
        $moved = [];
        foreach (self::versions($index) as $name => $compiled) {
            $previous = $versions instanceof stdClass ? ($versions->{$name} ?? null) : null;
            if ($previous !== $compiled) {
                $moved[$name] = [\is_string($previous) ? $previous : null, $compiled];
            }
        }

        return new DeckIndexDrift(false, $moved);
    }

    /**
     * `#date` — la date existante quand le contenu hors `compiledAt` est le même, `$today` sinon.
     *
     * @param array<string, mixed> $neutral le payload, `compiledAt` à `null`
     */
    private static function dateFor(?string $existing, array $neutral, string $today): string
    {
        $previous = null === $existing ? null : json_decode($existing);
        if (!$previous instanceof stdClass || !\is_string($previous->compiledAt ?? null)) {
            return $today;
        }
        $date = $previous->compiledAt;
        $previous->compiledAt = null;

        return self::encode($previous) === self::encode($neutral) ? $date : $today;
    }

    /** @return array<string, mixed> */
    private static function payload(DeckIndex $index, ?string $compiledAt): array
    {
        $cards = [];
        foreach ($index->cards as $cardId => $usages) {
            $cards[$cardId] = ['usages' => array_map(self::usage(...), $usages)];
        }

        return [
            'formatVersion' => DeckIndex::FORMAT_VERSION,
            'deck' => $index->deck,
            'versions' => self::versions($index),
            'compiledAt' => $compiledAt,
            'cards' => [] === $cards ? new stdClass() : $cards,
            'refused' => array_map(self::refusal(...), $index->refused),
            'unclassified' => $index->unclassified,
            'unservable' => array_map(self::unservable(...), $index->unservable),
        ];
    }

    /** @return array{playbook: string, classification: string, compiler: string} */
    private static function versions(DeckIndex $index): array
    {
        return [
            'playbook' => $index->version->playbook,
            'classification' => (string) $index->version->classification,
            'compiler' => DeckIndexReader::COMPILER,
        ];
    }

    /** @return array<string, mixed> */
    private static function usage(CardUsage $usage): array
    {
        $reservation = array_filter(
            $usage->reservation->jsonSerialize(),
            static fn (int $amount): bool => 0 !== $amount,
        );

        return [
            'play' => $usage->play->id,
            'version' => $usage->play->version,
            'step' => $usage->step,
            'preconditions' => array_map(static fn (ResolvedPrecondition $precondition): array => [
                'variable' => $precondition->variable->value,
                'operator' => $precondition->operator->value,
                'value' => $precondition->value,
                'box' => $precondition->box->value,
            ], $usage->preconditions),
            'reservation' => [] === $reservation ? new stdClass() : $reservation,
        ];
    }

    /** @return array<string, string|null> */
    private static function refusal(RefusedUsage $refusal): array
    {
        return [
            'cardId' => $refusal->cardId,
            'play' => $refusal->play,
            'step' => $refusal->step,
            'variable' => $refusal->variable?->value,
            'box' => $refusal->box?->value,
            'reason' => $refusal->reason->value,
        ];
    }

    /** @return array<string, int|string|null> */
    private static function unservable(UnservablePlay $play): array
    {
        return [
            'id' => $play->reference->id,
            'version' => $play->reference->version,
            'role' => $play->reference->role->value,
            'status' => $play->status?->value,
        ];
    }

    private static function encode(mixed $payload): string
    {
        $encoded = json_encode($payload, self::ENCODE);
        if (false === $encoded) {
            throw new RuntimeException('Deck index could not be encoded.');
        }

        return $encoded;
    }
}
