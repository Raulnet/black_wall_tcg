<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Showdown;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * Comment un siège CPU répond à la fenêtre d'un Showdown (347).
 *
 * Le pendant de {@see \App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicy} pour l'autre
 * fenêtre du moteur, et il est **séparé** plutôt que fusionné avec elle parce que les deux répondent
 * à des règles différentes : la 338.1 offre de jouer une `[Reaction]` ou de passer **Priority**, la
 * 347 offre de jouer une `[Action]` ou de passer le **Focus**. Un siège pourrait vouloir se taire
 * sur la Chain et agir en Showdown ; une interface commune l'aurait interdit d'avance — et le ⚖️ n°1
 * de la task-115 a reconduit la séparation en connaissance de cause.
 *
 * <a id="deux-moities"></a>
 * **Le contrat des deux moitiés (task-07) est ce qui impose son existence** : une attente offerte à
 * un humain doit avoir un répondeur nommé **dans le même commit**, sinon la première partie CPU qui
 * atteint la fenêtre s'arrête pour toujours.
 *
 * <a id="deux-choix"></a>
 * ## L'interface a cessé d'être binaire, et c'est tout ce que la task-115 change au contrat
 *
 * Elle portait `passes(): bool` **sans vue**, et ce que son propre docblock avouait est arrivé :
 * « *Le jour où une `[Action]` deviendra exécutable, passer deviendra un vrai choix* ». Elles le
 * sont — la mesure d'entrée de la task-115 compte 4 fenêtres à réponse sur 1 022 pour la paire de
 * référence et 15 sur 286 pour une paire à Showdowns fréquents —, donc l'interface porte désormais
 * la question que la 347 pose réellement : jouer **quoi**, ou passer le Focus.
 *
 * **Une interface sans vue ne pouvait rendre qu'une réponse** : il n'y avait rien à regarder, donc
 * {@see PassFocusAlwaysPolicy} n'était pas un choix mais la seule valeur exprimable. C'est ce que
 * {@see ShowdownView} `#pourquoi-une-vue` corrige.
 *
 * <a id="le-mecanisme-et-pas-la-decision"></a>
 * **Ce que cette task livre est le MÉCANISME et jamais la décision**
 * ([ADR 0065](../../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md),
 * recadrage Raulnet du 2026-09-14) : un siège CPU **peut** désormais jouer dans un Showdown et se
 * nomme par `behaviour` ; *ce qu'il devrait* y jouer viendra du plan de jeu et des simulations. Le
 * défaut reste donc l'aveu, et il ne changera que sur un chiffre.
 */
interface ShowdownPolicy extends NamedPolicy
{
    /**
     * L'identifiant du geste à jouer, ou `null` pour **passer le Focus** (347.2).
     *
     * <a id="null"></a>
     * **`null` et non l'identifiant de la passe**, alors que la 347.2 est bien dans l'offre. C'est
     * la distinction que {@see \App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicy::choose()}
     * `#null` impose, et elle vaut ici pour une raison de règle plus forte encore : passer est le
     * seul geste que la **347.2.a** compte pour fermer la fenêtre, les deux autres la rouvrent
     * (347.1.b, « *When that Chain closes, Focus passes to the next Player* »). L'appelant a besoin
     * de distinguer « je réponds ceci » de « je rends le Focus », et fabriquer l'identifiant de la
     * passe ici obligerait une politique à connaître le format d'action que
     * {@see OfferedShowdownAction} lui refuse justement.
     *
     * L'identifiant rendu doit venir de `$view->actions` — l'appelant le revérifie contre l'offre
     * (`RiftboundSeatOffer::assertLegalInShowdown()`), et un identifiant inventé est un défaut de
     * moteur, pas un refus poli.
     */
    public function choose(ShowdownView $view): ?string;
}
