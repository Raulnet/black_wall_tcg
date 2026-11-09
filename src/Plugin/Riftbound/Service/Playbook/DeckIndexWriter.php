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
            'versions' => [
                'playbook' => $index->version->playbook,
                'classification' => (string) $index->version->classification,
                'compiler' => DeckIndexReader::COMPILER,
            ],
            'compiledAt' => $compiledAt,
            'cards' => [] === $cards ? new stdClass() : $cards,
            'refused' => array_map(self::refusal(...), $index->refused),
            'unclassified' => $index->unclassified,
            'unservable' => array_map(self::unservable(...), $index->unservable),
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
