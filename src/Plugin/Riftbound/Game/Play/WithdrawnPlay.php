<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * Ce qu'une **reprise** (445.2.a → 358.5) a défait — la réponse de `PlayCard::withdraw()`.
 *
 * <a id="pourquoi-un-objet"></a>
 * **Trois faits et pas un**, ce qui est la raison d'être de cette classe : les autres méthodes du
 * Process of Play rendent une `CardInstance` parce qu'une carte déplacée est tout ce qu'il y a à
 * dire d'elles. Défaire en dit trois, et le journal les demande tous les trois — quelle carte est
 * revenue, **où** elle est revenue (la 420.1.a en donne deux zones, donc la lire après coup
 * supposerait de fouiller les deux), et **ce qui est parti avec elle** (`PlayCard` `#au-dessus`).
 *
 * **Rien de ce qui concerne les RUNES n'est ici**, et c'est la frontière de `Game/` : annuler un
 * tap demande de savoir ce que la carte avait ajouté, donc le corpus (`AddAbilities` — « *the
 * Domain … is therefore an ARGUMENT* »). La couche session le fait après cet appel, et le rapport
 * qu'elle en tire se range à côté de celui-ci dans le journal.
 */
final readonly class WithdrawnPlay
{
    /**
     * @param CardInstance $card la carte reprise, telle qu'elle est revenue dans sa zone
     * @param ZoneId $origin 420.1.a — la zone d'où elle était partie, et où elle vient de rentrer
     * @param list<ChainItem> $undone 358.5 — les capacités déclenchées posées au-dessus d'elle,
     *                                parties avec elle, du plus ancien au plus récent
     */
    public function __construct(
        public CardInstance $card,
        public ZoneId $origin,
        public array $undone = [],
    ) {
    }
}
