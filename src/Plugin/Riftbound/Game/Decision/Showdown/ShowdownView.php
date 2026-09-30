<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Showdown;

/**
 * Ce qu'un siège peut consulter pour décider de la fenêtre d'un Showdown (347, 308.1.a) — **et rien
 * d'autre**.
 *
 * <a id="masquage"></a>
 * ## Le masquage est structurel, exactement comme pour `ReactionView`
 *
 * Ce qu'elle porte de l'offre est **déjà** ce qu'un humain peut jouer : la liste que
 * `RiftboundSeatOffer::showdownActions()` produit — la même, au même instant, que celle contre
 * laquelle `POST /action` vérifie le geste d'un joueur (`RiftboundApplySessionAction`). Une machine
 * et un joueur décident donc de la même liste, et la question « l'IA en voit-elle plus ? » n'a pas
 * de lieu où se poser.
 *
 * <a id="pourquoi-une-vue"></a>
 * ## Pourquoi elle n'existait pas, et ce que son absence coûtait
 *
 * {@see ShowdownPolicy} portait `passes(): bool` — **sans vue**. Une interface sans vue ne peut pas
 * répondre autre chose que oui : il n'y avait rien à regarder, donc rien à décider, et
 * {@see PassFocusAlwaysPolicy} n'était pas un choix mais la **seule valeur exprimable**. C'est mot
 * pour mot ce que {@see \App\Plugin\Riftbound\Game\Decision\Reaction\ReactionView}
 * `#pourquoi-une-vue` a corrigé pour la 338.1 à la task-74, et l'écart a duré dix plans de plus
 * ici : un siège CPU rendait le Focus **sans regarder ce qu'il tenait**, y compris quand il tenait
 * de quoi répondre — mesuré, 4 fenêtres sur 1 022 sur la paire de référence et 15 sur 286 sur une
 * paire à Showdowns fréquents (`docs/tasks/task-115-un-siege-cpu-qui-joue-dans-un-showdown.md#mesures`).
 *
 * <a id="la-fenetre-est-un-lieu"></a>
 * ## Trois entiers de plus que `ReactionView`, et ils disent ce qui SÉPARE les deux fenêtres
 *
 * Un Showdown se tient **à un Battlefield** (335, 347) ; l'étape Execute de la 338.1 ne se tient
 * nulle part. Une vue qui ne porterait que `seatIndex` et `actions` serait donc `ReactionView`
 * renommée, et le ⚖️ n°1 de la task-115 (« *`ReactionView` et `ShowdownView` restent deux vues* »)
 * n'aurait aucune substance. Ce qui est servi en plus est ce que la **fenêtre** est, et que l'offre
 * ne dit pas : le lieu (`battlefieldIndex`) et sa **garnison** de chaque côté (190.3.a.1, 465.2.a/b).
 *
 * **Des COMPTES et non des unités décrites** : décrire un objet demande le corpus, que
 * `Game/Decision/` n'a pas et n'aura pas
 * ([ADR 0065](../../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)),
 * et une seconde description d'unité à côté de celle de la projection serait deux choses à tenir
 * d'accord. Un compte est une **lecture**, ce qu'une décision a le droit de recevoir.
 *
 * **{@see FirstShowdownPlayPolicy} ne les lit pas**, et c'est dit plutôt que caché : le premier aveu
 * qui joue ne juge rien, par définition. Ils sont là parce que la fenêtre *est* cela, et ils sont
 * **vérifiés par un test** plutôt que promis — sans quoi un champ faux attendrait son premier
 * lecteur pour se voir.
 *
 * <a id="le-detenteur-du-focus"></a>
 * **Le détenteur du Focus est `seatIndex`, et il n'a pas de champ à lui** : la 308.1.a n'ouvre cette
 * attente **qu'**au détenteur du Focus, donc le siège à qui l'on demande EST ce détenteur. Un second
 * champ qui le redirait serait une seconde vérité à tenir d'accord avec la première.
 *
 * <a id="pas-le-plateau"></a>
 * **Elle ne porte pas le plateau, et `MechanicsAndDecisionAreDecoupledTest` le vérifie sur les
 * `use`** : jamais un `Boardgame`, jamais un `Player`, jamais une `Zone`, jamais un `Battlefield`.
 */
final readonly class ShowdownView
{
    /**
     * @param list<OfferedShowdownAction> $actions          dans l'ordre stable de l'énumération —
     *                                                      voir `RiftboundTurnActions::forShowdown()`,
     *                                                      dont l'ordre est lui-même un engagement
     *                                                      pour que deux journaux se comparent ligne
     *                                                      à ligne : la passe d'abord (347.2), puis
     *                                                      les taps du plateau (429.3), puis les
     *                                                      cartes, puis les capacités
     * @param int                         $battlefieldIndex 335 / 347 — le lieu où ce Showdown se tient
     * @param int                         $friendlyUnits    190.3.a.1 — la garnison de CE siège à ce lieu
     * @param int                         $enemyUnits       190.3.a.1 — celle des autres sièges, additionnée :
     *                                                      la 485 ne met qu'un adversaire en face en Duel,
     *                                                      et une table par siège affirmerait un Mode que
     *                                                      ce moteur ne monte pas
     */
    public function __construct(
        public int $seatIndex,
        public array $actions,
        public int $battlefieldIndex,
        public int $friendlyUnits,
        public int $enemyUnits,
    ) {
    }

    /**
     * L'identifiant du **premier** geste qui ne soit pas la passe, ou `null` s'il n'y en a aucun.
     *
     * « Premier » veut dire premier dans l'ordre où le moteur a énuméré, et c'est tout ce que ça
     * veut dire : une politique qui s'en sert choisit de façon déterministe et **arbitraire**, ce
     * que son nom doit avouer ({@see FirstShowdownPlayPolicy} `#aveu`).
     */
    public function firstAnswer(): ?string
    {
        foreach ($this->actions as $action) {
            // 429.2.a — ni la passe, ni un tap ({@see ShowdownActionKind::Add}) : une réponse.
            if ($action->kind !== ShowdownActionKind::Pass && $action->kind !== ShowdownActionKind::Add) {
                return $action->id;
            }
        }

        return null;
    }

    /**
     * Le genre de ce geste, lu de la vue et **jamais déduit de l'identifiant** :
     * {@see ShowdownActionKind} `#trois-comme-la-338-1` l'interdit ici pour la raison qui l'interdit
     * dans les deux autres fenêtres — un identifiant d'instance contient lui-même des deux-points.
     */
    public function kindOf(string $actionId): ?ShowdownActionKind
    {
        foreach ($this->actions as $action) {
            if ($action->id === $actionId) {
                return $action->kind;
            }
        }

        return null;
    }

    /**
     * Combien de gestes la fenêtre offrait — ce qui distingue « il a choisi de passer » de « passer
     * était tout ce qu'il pouvait faire ».
     *
     * C'est la question que `RiftboundAdvanceSession` pose pour décider si `decided_by` peut
     * honnêtement porter un nom de politique ou doit porter `only_legal_action`.
     */
    public function count(): int
    {
        return count($this->actions);
    }
}
