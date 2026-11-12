<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Chain\Gate;

/**
 * **Un balayage de {@see TerminalSweep} en cours : ses états atteints et le budget de copies de sa décision** (task
 * E3/3.5.1, ADR 0174 points 1 et 3). Un objet par appel de `sweep()`, jamais partagé entre deux balayages : la
 * déduplication vaut « dans un même balayage » (`TerminalSweep#etats-distincts`) ; le budget, lui, est celui de la
 * décision entière ({@see CopyBudget}), que chaque balayage reçoit.
 *
 * <a id="la-clef"></a>
 * ## La clef d'un état
 *
 * Le plateau sérialisé — ce que `RiftboundLookahead::step()` encode déjà pour copier — **sans** la graine ni les
 * compteurs d'opérations aléatoires (`rngSeed`, `rngOperationCounts`) : deux chemins vers le même plateau tirent un
 * nombre différent de fois, et doivent se reconnaître. Canonisé : les clefs des objets sont triées à chaque niveau ;
 * l'ordre des LISTES est gardé, parce qu'il est porteur de sens (l'ordre d'un deck, d'un registre du tour) — **sauf
 * dans une zone que le moteur déclare non ordonnée** (`"ordered": false` : la Base, les unités d'un Battlefield, sa
 * zone face cachée), dont les cartes sont triées par instance : deux unités arrivées dans l'autre ordre y sont le même
 * plateau, et c'est le moteur qui le dit, pas ce fichier — **et sauf le registre du tour** (`turnLedger`, ses faits
 * avec leur phase), comparé comme un ensemble de faits : deux Moves joués dans l'autre ordre y crient les mêmes faits
 * dans l'autre ordre, et sans cela aucun ordre de deux gestes ne se reconnaîtrait jamais (mesuré : c'est la seule
 * différence entre les deux ordres du test). Ce que ce choix coûte, nommé : un lecteur qui demanderait l'ORDRE de
 * deux faits passés du même tour verrait deux plateaux comme un seul — la branche fermée peut alors manquer un
 * `found` (un `not_found` de trop), jamais en fabriquer un. Deux états de même clef sont traités comme le même
 * plateau : fermer la branche qui arrive sur le second n'en perd rien d'autre.
 */
final class SweepStates
{
    /** Les deux champs d'un plateau qui disent COMMENT on y est arrivé, pas ce qu'il est (`#la-clef`). */
    private const PATH_FIELDS = ['rngSeed', 'rngOperationCounts'];

    /** Le registre du tour, comparé comme un ensemble de faits (`#la-clef`). */
    private const LEDGER = 'turnLedger';

    /** @var array<string, true> */
    private array $known = [];

    public function __construct(
        private readonly Gate $gate,
        private readonly ?CopyBudget $budget = null,
    ) {
    }

    /** Une copie de recherche peut-elle être jouée ? Toujours sans budget (un balayage hors de la chaîne, 3.5). */
    public function mayCopy(): bool
    {
        return $this->budget?->spend($this->gate) ?? true;
    }

    /** L'état est-il atteint pour la première fois dans ce balayage ? Le retient ; compte un état reconnu. */
    public function isNew(Boardgame $board): bool
    {
        $key = self::key($board);
        if (isset($this->known[$key])) {
            $this->budget?->knownState();

            return false;
        }
        $this->known[$key] = true;

        return true;
    }

    /** Les copies que la décision a jouées, quand le budget est épuisé (`SweepResult#budget-de-copies`). */
    public function copiesPlayed(): int
    {
        return $this->budget?->played() ?? 0;
    }

    /** `#la-clef`. */
    public static function key(Boardgame $board): string
    {
        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
        foreach (self::PATH_FIELDS as $field) {
            unset($state[$field]);
        }
        $ledger = $state[self::LEDGER] ?? null;
        if (\is_array($ledger)) {
            $state[self::LEDGER] = self::asFacts($ledger);
        }

        return hash('sha256', json_encode(self::sorted($state), \JSON_THROW_ON_ERROR));
    }

    /**
     * Les faits du registre, chacun canonisé puis triés : la forme liste (`TurnLedger::jsonSerialize()`) ou la forme
     * objet, dont seule la liste `entries` est un ensemble.
     *
     * @param array<mixed> $ledger
     *
     * @return array<mixed>
     */
    private static function asFacts(array $ledger): array
    {
        if (!array_is_list($ledger)) {
            $entries = $ledger['entries'] ?? null;

            return \is_array($entries) ? [...$ledger, 'entries' => self::asFacts($entries)] : $ledger;
        }
        $facts = array_map(
            static fn (mixed $fact): string => json_encode(self::sorted($fact), \JSON_THROW_ON_ERROR),
            $ledger,
        );
        sort($facts, \SORT_STRING);

        return $facts;
    }

    private static function sorted(mixed $value): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }
        $value = array_map(self::sorted(...), $value);
        if (!array_is_list($value)) {
            ksort($value, \SORT_STRING);
        }
        if (false === ($value['ordered'] ?? null) && \is_array($value['cards'] ?? null)) {
            $cards = $value['cards'];
            usort($cards, static fn (mixed $a, mixed $b): int => strcmp(
                \is_array($a) ? (string) ($a['instanceId'] ?? '') : '',
                \is_array($b) ? (string) ($b['instanceId'] ?? '') : '',
            ));
            $value['cards'] = $cards;
        }

        return $value;
    }
}
