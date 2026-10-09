<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;

/**
 * La Chain telle qu'un siège la voit — **le champ que la task-02 a laissé à celle-ci**, avec la
 * règle « pas de champ sans producteur » : la Chain n'en avait aucun avant le Process of Play.
 *
 * <a id="public"></a>
 * **Tout y est public, et ce n'est pas un relâchement du masquage.** La 328 fait de la Chain une
 * *Non-Board Zone* où le carton d'une carte jouée est **posé face visible** — c'est la zone qui
 * existe précisément pour que les adversaires voient ce qui est en train d'être joué et puissent y
 * répondre (359.3.c). Masquer une carte de la Chain rendrait les Reactions injouables.
 *
 * **La carte est décrite ici et pas assemblée par le navigateur** (task-09) : dire qu'un item porte
 * telle carte, tel nom et telle image demande de lire le corpus, ce qui est la définition même de
 * ce qui ne doit pas vivre dans le JS. Un item **sans carte** est légitime et arrivera : une
 * capacité activée est un item de plein droit dont aucune carte ne quitte sa zone (400).
 *
 * <a id="source"></a>
 * **Et depuis le 2026-08-25, une capacité dit DE QUI elle vient** (décision Raulnet). L'item de
 * sorte `ability` porte `card: null` — la phrase ci-dessus, toujours vraie — donc la surimpression
 * de §12.13 n'avait rien à mettre dans son `.rb-chain__name` et y écrivait la **sorte**. Elle
 * annonçait « capacité » là où le design écrit un nom, ce que la tranche 8 avait nommé comme sa
 * quatrième remontée faute d'un champ à lire.
 *
 * `source` est ce champ, et c'est la **même** question que `card` posée à l'envers : `ChainItem`
 * `#zone` dit que l'`instanceId` d'un item-capacité désigne la carte qui la porte, laquelle ne
 * bouge pas — elle n'est donc pas dans la Zone de la Chain, et aucune énumération ne la
 * rencontrait. `RiftboundCardLocator` la **retrouve** et la décrit dans la forme de la 7a
 * (`#forme` : `{instanceId, cardId, name, location}`), avec le `location` en plus que `card` n'a
 * pas — un item-carte est sur la Chain par définition (354), une source est *quelque part*.
 *
 * **`null` quand l'item EST une carte**, et la clef est là quand même comme pour `suspended` :
 * `card` la décrit déjà, et deux champs pour une même carte seraient deux vérités à tenir
 * d'accord. Le discriminant est le **`kind`** et surtout pas `sourceAbilityIndex` — `ChainItem`
 * `#quelle-capacite` a déjà payé cette confusion une fois : le second dit *laquelle* des capacités
 * de la source, et son `null` ne veut « c'est une carte » que sur un item posé complet.
 *
 * **Rien ne fuit, et sans garde à écrire ici** : le locator ne visite que des zones publiques
 * (`RiftboundCardLocator` `#public`), donc il n'y a pas de branche par siège à oublier — comme
 * `suspended`, ce champ est servi aux **deux**.
 *
 * <a id="suspendue"></a>
 * **Un item peut RÉSOUDRE ET ATTENDRE, et c'est la vue qui le dit** (⚖️ n°2 de la tranche 8,
 * tranché par Raulnet le 2026-08-24). Depuis la tranche 7b, une résolution s'arrête pour demander
 * une désignation (419.3, 422.1.a) ; l'item concerné reste **Finalized** — la 329 ne connaît que
 * deux statuts et il n'était pas question d'en inventer un troisième — mais une surimpression qui
 * n'afficherait que ce statut dirait « finalisé » d'un item qui attend quelqu'un.
 *
 * `suspended` est donc un fait de la **vue**, dérivé de `Boardgame::suspendedResolution()` :
 * `null` pour tous les items sauf celui qui résout, un objet pour lui. Deux formes et non trois —
 * la clef est **toujours présente**, parce qu'ici « la question ne se pose pas » et « il n'attend
 * rien » sont la même chose, à l'inverse du `detail` de la 422.1.a qui, lui, se tait par siège.
 *
 * **Il est servi aux DEUX sièges**, et le ⚖️ n°1 de la 7b l'avait déjà tranché dans l'autre sens :
 * « il doit défausser » est **public** (l'item résout sur la Chain, où le carton est posé face
 * visible, 328), *ce qu'il tient* ne l'est pas. `remaining` l'est au même titre — le « *Discard X* »
 * de la 422.5 est imprimé sur la carte que tout le monde voit.
 *
 * Ce qu'il ne porte **pas** : le rang de l'instruction (`stepIndex`). Il ne répond à aucune
 * question d'affichage — c'est un numéro de pas interne — et il vit déjà dans `awaiting.detail`,
 * servi au seul siège qui doit répondre.
 */
final readonly class RiftboundChainView
{
    public function __construct(
        private RiftboundHandView $cards,
        private RiftboundCardLocator $locator,
    ) {
    }

    /**
     * @return array{closed: bool, passes: int, items: list<array<string, mixed>>}
     */
    public function of(Boardgame $board): array
    {
        $chain = $board->chain();
        $described = [];
        foreach ($this->cards->describe($chain->zone->cards()) as $card) {
            $described[(string) $card['instanceId']] = $card;
        }

        // Lue UNE fois pour toute la liste : la 419.3 n'en suspend qu'une à la fois
        // (`Boardgame::suspendResolution()` lève sur une seconde), donc la relire par item ferait
        // N lectures d'un fait unique.
        $suspended = $board->suspendedResolution();

        // Les sources en UN lot, pour la raison qui fait décrire une main en une requête : c'est
        // la boucle qui décide du nombre d'allers en base, pas le nombre d'items du jour.
        $sources = $this->locator->describeAll($board, $this->abilitySources($chain->items()));

        return [
            // 331.1 — dérivé de la Chain et de rien d'autre, comme `Boardgame::turnState()`.
            'closed' => !$chain->isEmpty(),
            // 339.1 — combien de joueurs ont passé d'affilée : ce qui dit à un écran si la
            // résolution est proche, et qu'aucun compte de l'état ne remplace (`Chain` `#passes`).
            'passes' => $chain->passesInSequence(),
            'items' => array_map(
                fn (ChainItem $item): array => $this->item(
                    $item,
                    $item->instanceId === null ? null : ($described[$item->instanceId] ?? null),
                    $suspended,
                    $item->delayedAddress !== null
                        ? RiftboundCardLocator::delayedSource($item->delayedAddress)
                        : ($item->instanceId === null ? null : ($sources[$item->instanceId] ?? null)),
                ),
                $chain->items(),
            ),
        ];
    }

    /**
     * Les instances dont il faut retrouver la **source** — celles des items de sorte `ability`, et
     * elles seules.
     *
     * **C'est le `kind` qui décide et jamais `sourceAbilityIndex`**, voir `#source` : 328/400 le
     * servent et il ne peut pas manquer, là où l'index répond à « laquelle des capacités ».
     *
     * @param list<ChainItem> $items
     *
     * @return list<string>
     */
    private function abilitySources(array $items): array
    {
        $sources = [];
        foreach ($items as $item) {
            // 392 — une capacité RETARDÉE n'a AUCUNE source à situer, donc rien à demander au
            // localisateur : {@see RiftboundCardLocator::delayedSource()} décrit la sienne.
            if ($item->kind === ChainItemKind::Ability && $item->instanceId !== null) {
                $sources[] = $item->instanceId;
            }
        }

        return $sources;
    }

    /**
     * @param array<string, mixed>|null $card
     * @param array{instanceId: string|null, cardId: string|null, name: string|null, location: string|null}|null $source
     *
     * @return array<string, mixed>
     */
    private function item(
        ChainItem $item,
        ?array $card,
        ?SuspendedResolution $suspended,
        ?array $source,
    ): array {
        return [
            'instanceId' => $item->instanceId,
            'controller' => $item->controllerIndex,
            'kind' => $item->kind->value,
            'status' => $item->status()->value,
            // La règle qui met cette sorte d'item sur la Chain, pour la puce `.rb-ruleref` : un
            // écran qui affiche une Chain doit pouvoir dire de quoi il parle.
            'rule' => $item->kind->rule(),
            // 355 — ce qui a déjà été choisi, et qui ne changera plus (355.15).
            'choices' => $item->choices(),
            // 419.3 — cet item est-il en train de résoudre ET d'attendre ? Voir `#suspendue`.
            // 392 — le `!== null` est indispensable depuis qu'un item peut n'avoir aucune source :
            // `null === null` aurait dit « celui-ci est suspendu » de tout item retardé, sur un
            // plateau où rien ne l'est.
            // 392 (task-209) — une capacité retardée se nomme par son IDENTITÉ (`ChainItem` `#lidentite-dun-retarde`).
            'suspended' => $suspended !== null && $suspended->instanceId !== null && $suspended->instanceId === $item->identityKey()
                ? ['remaining' => $suspended->remaining]
                : null,
            'card' => $card,
            // 400 — la carte qui PORTE cette capacité, `null` quand l'item est lui-même une carte
            // (`card` la décrit déjà). Voir `#source`.
            'source' => $source,
        ];
    }
}
