<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Exception\DeckIndexNotCompiled;

/**
 * **La liste d'un deck, par son slug** (task E2/3.4) — ce que {@see DeckIndexCompiler} compile : les `cardId`
 * distincts du deck que le slug désigne. Une interface pour que le compilateur se teste sur une liste écrite à la main
 * sans base ; l'implémentation de production est {@see RiftboundDeckCardSource}.
 */
interface DeckCardSource
{
    /**
     * @return list<string>|null les `cardId` distincts du deck, triés ; `null` quand aucun deck ne porte ce slug — une
     *                           réponse, que le compilateur traduit en refus nommé
     *
     * @throws DeckIndexNotCompiled `ambiguous_deck` quand deux decks portent ce slug
     */
    public function cardIdsOf(string $slug): ?array;
}
