<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\NamedPlays;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;

/**
 * The guard of the library of the plays (cyberpunk E17/3.1, `document/playbook/README.md#garde`): what the document says and
 * its two schemas cannot hold. It reads a library they accept, of any version; one before `1.2` says no link, and is not
 * asked any.
 */
final class LibraryGuard
{
    /**
     * @param array<string, mixed> $library
     *
     * @return iterable<string, string> what is wrong, by its path
     */
    public static function violations(array $library): iterable
    {
        if (PlayLibrary::fingerprint($library) !== $library['fingerprint']) {
            yield '$.fingerprint' => 'pas celle de son contenu';
        }
        $campaigns = array_column($library['campaigns'], 'id');
        foreach ($library['campaigns'] as $rank => $campaign) {
            if (LibraryCampaign::id($campaign) !== $campaign['id'] || array_search($campaign['id'], $campaigns, true) !== $rank) {
                yield \sprintf('$.campaigns[%d].id', $rank) => 'pas celui de ce qu\'elle joue, ou déjà cité';
            }
        }
        $names = array_fill_keys(array_map(ComboLinks::name(...), $library['plays']), true);
        $before = null;
        foreach ($library['plays'] as $rank => $play) {
            $path = \sprintf('$.plays[%d]', $rank);
            $name = SynthesisRows::name($play, isset($play['links']) ? ['cards', 'links'] : ['cards']);
            if (null !== $before && SynthesisRows::compare($before, $name) >= 0) {
                yield $path => 'pas dans l\'ordre de ses cartes puis de ses liens, ou là deux fois';
            }
            $before = $name;
            if (\count($play['cards']) > 2 && !isset($names[ComboLinks::name(ComboLinks::start($play))])) {
                yield $path.'.start' => 'son début n\'est pas dans la bibliothèque';
            }
            if (!isset($play['links']) && version_compare($library['format'], '1.2', '>=')) {
                yield $path.'.links' => 'un play dit ses liens depuis la 1.2';
            }
            yield from self::play($play, $path);
            yield from self::provenance($play['provenance'], $campaigns, $path.'.provenance');
        }
    }

    /**
     * @param array<string, mixed> $play
     *
     * @return iterable<string, string>
     */
    private static function play(array $play, string $path): iterable
    {
        if (\array_slice($play['cards'], 0, -1) !== $play['start']) {
            yield $path.'.start' => 'pas ses cartes sans la dernière';
        }
        $drifts = $play['drifts'];
        sort($drifts, \SORT_STRING);
        if ($drifts !== $play['drifts'] || \in_array($play['cards'][\count($play['cards']) - 1], $drifts, true)) {
            yield $path.'.drifts' => 'pas dans l\'ordre des octets, ou sa propre carte';
        }
        $categories = $play['categories'] ?? ['chain'];
        if (isset($play['counters']) !== \in_array('counter', $categories, true)) {
            yield $path.'.counters' => '`counters` et la catégorie counter vont ensemble';
        }
        if (1 === \count($play['cards'])) {
            if (['counter'] !== $categories || [] !== $drifts || [] !== ($play['links'] ?? []) || isset($play['otherLinks'])) {
                yield $path => 'un play d\'une seule carte est un counter, sans lien ni dérive';
            }

            return;
        }
        if ('chain' !== $categories[0]) {
            yield $path.'.categories' => 'un play de plusieurs cartes est une chaîne, dite d\'abord';
        }
        if (isset($play['links'])) {
            $fault = NamedPlays::fault(['cards' => $play['cards'], 'links' => $play['links']]);
            if (null !== $fault) {
                yield $path.'.links' => $fault;
            }
            if (\in_array(ComboLinks::ofLast($play), $play['otherLinks'] ?? [], true)) {
                yield $path.'.otherLinks' => 'ses propres liens';
            }
        }
    }

    /**
     * @param array{enteredBy: string, weighedBy: list<string>} $provenance
     * @param list<string>                                      $campaigns those the library cites, in their order
     *
     * @return iterable<string, string>
     */
    private static function provenance(array $provenance, array $campaigns, string $path): iterable
    {
        if (!\in_array($provenance['enteredBy'], $provenance['weighedBy'], true)) {
            yield $path.'.enteredBy' => 'pas parmi celles qui l\'ont pesé';
        }
        if (array_values(array_intersect($campaigns, $provenance['weighedBy'])) !== $provenance['weighedBy']) {
            yield $path.'.weighedBy' => 'une campagne que la bibliothèque ne cite pas, ou pas dans leur ordre';
        }
    }
}
