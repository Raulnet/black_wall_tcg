<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

/**
 * **Ce qui sépare un index de deck suivi de sa recompilation** (task E2/5.1) — rendu par
 * {@see DeckIndexWriter::drift()}, rapporté par `riftbound:deck-index:build --check` (`make deck-index-check`).
 *
 * <a id="quoi"></a>
 * Trois réponses, dans l'ordre où le garde les nomme :
 *
 * - **aucun index suivi** (`$absent`) : le Playbook existe, son index n'a jamais été écrit ou a été retiré ;
 * - **une version a bougé** (`$moved`, par nom : `playbook`, `classification`, `compiler`, chacune `[suivie,
 *   recompilée]`) — la cascade du cadrage : l'empreinte du Playbook n'invalide que son deck, la version de
 *   classification les invalide tous ;
 * - **le contenu seul** (`$moved` vide) : mêmes versions, contenu différent. Rien de ce que les versions datent n'a
 *   bougé, donc c'est ce qu'elles ne datent pas — le compilateur sans changement de `formatVersion`, la liste du deck
 *   en base, le statut d'un Play au magasin — ou une retouche à la main du fichier suivi.
 *
 * `compiledAt` n'entre dans aucune des trois : la date n'est pas du contenu (`DeckIndexWriter#date`).
 */
final readonly class DeckIndexDrift
{
    /** @param array<string, array{?string, string}> $moved */
    public function __construct(public bool $absent, public array $moved = [])
    {
    }

    public function describe(): string
    {
        if ($this->absent) {
            return 'aucun index suivi pour ce Playbook';
        }
        if ([] === $this->moved) {
            return 'contenu seul, à versions égales — le compilateur, la liste en base ou le magasin des Plays a '
                . 'bougé sans qu\'une version le date, ou le fichier suivi a été retouché';
        }
        $parts = [];
        foreach ($this->moved as $name => [$tracked, $compiled]) {
            $parts[] = sprintf('%s %s → %s', $name, $tracked ?? '(illisible)', $compiled);
        }

        return implode(' ; ', $parts);
    }
}
