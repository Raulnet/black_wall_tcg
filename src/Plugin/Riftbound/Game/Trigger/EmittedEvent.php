<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

/**
 * **Un fait qui vient d'avoir lieu**, tel que le détecteur de déclenchements le lira (§50, 383.2.c).
 *
 * Trois champs, et le troisième est celui sans lequel la tranche 2 avait échoué une première fois :
 *
 * | Champ | La question | Règle |
 * |---|---|---|
 * | `event` | qu'est-il arrivé | `GameEvent` |
 * | `seatIndex` | **à qui** — le siège dont l'action a produit le fait | 383, `reference.role` |
 * | `sourceInstanceId` | **à quoi** — l'objet auquel c'est arrivé | 383.4.a, 359.3.f.1 |
 *
 * <a id="a-quoi"></a>
 * ## Pourquoi « à qui » ne suffit pas, mesuré sur deux cartes
 *
 * `Cloud Drake` (« *when you play **me*** ») et `Yordle Explorer` (« *when you play a card **with
 * Power cost 🌈🌈 or more*** ») écoutent le même événement, du même siège. Sans `sourceInstanceId`,
 * le premier piocherait à **chaque** carte jouée par son contrôleur au lieu d'une fois en entrant
 * (383.4.a). Et `Grove of the God-Willow` (« *when you hold **here*** ») partait deux fois, une par
 * battlefield tenu, faute que l'événement dise **lequel**.
 *
 * `null` est une réponse légitime et non un défaut : certains événements n'ont pas d'objet
 * (`beginning_phase_started` et sa famille). Aucun des deux que ce moteur émet n'est dans ce cas,
 * et un `null` y ferait simplement échouer tout sujet plus précis qu'`any` — ce qui est le bon
 * comportement (359.3.e.6 : une instruction qu'on ne peut pas suivre est ignorée).
 *
 * <a id="interne"></a>
 * **Il ne quitte jamais le pas qui le produit.** `Boardgame` porte la file, elle n'est **jamais
 * sérialisée**, et `docs/getdesign.md` §12.12 dit pourquoi : la suite des snapshots *est* déjà le
 * flux d'une partie, et un `events[]` à côté d'elle serait la seconde structure que le contrat
 * d'état interdit. Un événement est le moyen qu'a le moteur de se parler à lui-même pendant un pas.
 */
final readonly class EmittedEvent
{
    /**
     * @param int         $seatIndex        le siège dont l'action a produit le fait — celui qu'un
     *                                      `reference.role: controller` compare au contrôleur de
     *                                      la capacité qui écoute
     * @param string|null $sourceInstanceId l'objet auquel c'est arrivé : la carte jouée (353), le
     *                                      battlefield tenu (469.2). Voir `#a-quoi`
     */
    public function __construct(
        public GameEvent $event,
        public int $seatIndex,
        public ?string $sourceInstanceId = null,
    ) {
    }
}
