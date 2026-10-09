<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Play\TargetZone;

/**
 * **Ce qu'un pas qui CHANGE UNE CARTE DE ZONE porte en plus d'une cible** (108, 124, task-129) :
 * où elle va, et — pour deux cartes du corpus — d'où elle part quand aucune cible ne la nomme.
 *
 * <a id="pourquoi-un-objet"></a>
 * ## Pourquoi un objet et non deux champs sur le pas
 *
 * `EffectStep` `#pauvre` porte un champ par chose que le moteur sait passer à une Game Action, et
 * la liste est longue. Ces deux-là ne se lisent JAMAIS l'un sans l'autre — la destination n'a de
 * sens que si l'on sait quelle carte part, et l'origine n'a de sens que pour une destination —,
 * donc ils voyagent ensemble, la stance de {@see CreatedToken} pour la 440.3.
 *
 * <a id="deux-facons-de-nommer-la-carte"></a>
 * ## La carte est DÉSIGNÉE, ou c'est celle qu'un `reveal` vient de montrer
 *
 * ```
 * 425.1.a.2. [Revealing] does not cause the card to leave the zone it is in.
 * ```
 *
 * « *Reveal the top card of your Main Deck. If it's a unit, draw it. Otherwise, **put it in your
 * trash*** » (`Pakaa Protector`, ven-033-166) ne désigne rien : la carte révélée est restée sur le
 * dessus du Main Deck, donc « *it* » se relit là — exactement ce que
 * {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
 * `#la-carte-revelee-est-lobjet-de-laction` lit déjà pour un `draw` et un `recycle`. Le pas ne
 * porte alors ni `requirement` ni `boundToStep`, et `$fromTopOfMainDeck` dit à l'exécution où
 * chercher.
 *
 * **Partout ailleurs `false`**, et c'est la carte que la 355.9.a a fait désigner : celle d'une zone
 * hors Board (les quatre « *return a unit from your trash to your hand* »), celle qu'une main
 * offre (`Altar of Memories`) ou celle qu'un pas antérieur a visée sur le Board
 * (`Keeper's Verdict`).
 */
final readonly class CardPlacement
{
    public function __construct(
        public PlacementDestination $destination,
        /**
         * 425.1.a.2 — la carte est le DESSUS du Main Deck du siège qui accomplit, jamais une cible
         * (`#deux-facons-de-nommer-la-carte`).
         */
        public bool $fromTopOfMainDeck = false,
        /**
         * <a id="la-source-depuis-sa-zone"></a>
         * **385.2 — « *return THIS from your trash to your hand* »** (`Super Mega Death Rocket!`,
         * task-158) : la carte est la SOURCE (355.10.d), et elle doit encore être dans la zone que
         * la phrase nomme. Une source qui a quitté le Trash depuis la détection n'y est plus, et
         * l'instruction ne trouve rien (359.3.f.2.a). `null` pour toute autre forme.
         */
        public ?TargetZone $sourceOrigin = null,
        /**
         * <a id="bannies-avec-moi"></a>
         * **428.3 — « *put EACH in its trash* »** (`Virtuoso`, task-186) : la population est ce que la
         * SOURCE a banni, relue au Bannissement en résolution
         * ({@see \App\Plugin\Riftbound\Game\Effect\Condition\BanishedWithTheSource}) — aucune
         * désignation, aucun rang lié. `$banishedType` borne le type imprimé (« *spells* »).
         */
        public bool $eachBanishedWithTheSource = false,
        public ?string $banishedType = null,
    ) {
    }

    /**
     * **L'identifiant que la couverture et l'offre de modes impriment.**
     *
     * Il porte la destination parce que c'est elle qui distingue deux branches d'un « *top or
     * bottom* » (355.3) : deux options étiquetées `place_in_zone` seraient un choix dont rien ne
     * dirait ce qu'il tranche. Le client **imprime** cet identifiant, il ne le traduit jamais
     * (`.agent/routing.md`).
     */
    public function label(): string
    {
        return $this->destination->value;
    }
}
