<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Campaign\CampaignReport;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * **Lancer une campagne sur plusieurs paires de decks** — le dixième contrat de `Core/Contract/`.
 *
 * Une campagne enchaîne N paires de decks, joue `runs` parties par paire (graines 1..N identiques,
 * pour que les paires soient comparables), et rend un rapport agrégé. Le rapport porte le débit
 * (parties/s) et le pic mémoire : c'est la métrique de pertinence du moteur PHP, publiée à chaque
 * évolution dans `.agent/mesures.md`.
 *
 * **Aucun nom de jeu** : les decks arrivent par nom (chaînes opaques), comme `behaviour` dans
 * {@see GameSimulatorInterface}. Le Core ne sait pas ce qu'est un deck.
 */
#[AutoconfigureTag('app.campaign')]
interface CampaignInterface
{
    /**
     * @param list<array{deck1: string, deck2: string}> $pairs
     * @param int $runs  Graines 1..N, identiques pour chaque paire
     * @param bool $withSnapshots  false = simulate (rapide), true = measure (snapshots écrits)
     */
    public function run(array $pairs, int $runs, bool $withSnapshots, string $engine = 'php'): CampaignReport;
}
