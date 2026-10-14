<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Un fait qui vient d'avoir lieu**, tel que le détecteur de déclenchements le lira (§50, 383.2.c).
 *
 * Cinq champs, et le troisième est celui sans lequel la tranche 2 de la task-04 avait échoué une
 * première fois :
 *
 * | Champ | La question | Règle |
 * |---|---|---|
 * | `event` | qu'est-il arrivé | `GameEvent` |
 * | `seatIndex` | **à qui** — le siège dont l'action a produit le fait | 383, `reference.role` |
 * | `sourceInstanceId` | **où / à quoi** — l'objet auquel c'est arrivé, ou la **localité** | 383.4.a, 359.3.f.1 |
 * | `participantInstanceIds` | **qui d'autre en hérite** | 468.3.c |
 * | `facts` | **ce que le fait porte en plus** — la charge utile (task-98) | {@see EventFact} |
 *
 * <a id="participants"></a>
 * ## Pourquoi un quatrième champ (⚖️ n°1 de la task-40, option A)
 *
 * Un Conquer (471.1) est un fait de **joueur** que deux familles de cartes écoutent avec deux « à
 * quoi » **différents**, mesurés sur le corpus :
 *
 * | Ce que la carte dit | Sujet | Ce qu'elle compare | Combien |
 * |---|---|---|---|
 * | « *When **I** conquer* » | `self/any` + `self` | l'**unité** qui écoute | 32 |
 * | « *When you conquer **here*** » | `any/here` + `controller` | le **Battlefield** | 13 |
 * | « *When you conquer* » | `any/any` + `controller` | rien — le siège suffit | 12 |
 *
 * Un seul `sourceInstanceId` ne peut pas satisfaire les deux premières. **Émettre deux événements
 * serait faux** et pas seulement redondant : la troisième forme ne compare aucun identifiant
 * (`TriggerListener::requiresTheSource()` rend `false`), donc elle entendrait les deux et partirait
 * **deux fois** pour un seul Conquer. C'est l'option B du ⚖️, écartée pour ça.
 *
 * La source reste donc la **localité** — le Battlefield, exactement ce que `held` fait déjà pour
 * « *hold here* » (471.2, `ScoreHolds`) — et les objets qui **héritent** du fait voyagent à côté.
 * La 468.3.c l'écrit pour le Combat : « *Units at this battlefield inherit the same combat result
 * as their controllers* » ; la 471.1 ne le dit pas d'un Conquer, mais la question qu'une carte pose
 * est la même (« *When I conquer* » sur une unité qui n'a rien fait d'autre qu'être là).
 *
 * **Ils sont lus à l'instant du fait et jamais dérivés du plateau plus tard**, ce qui est l'option C
 * écartée : le détecteur tourne en **fin de pas**, donc après le Cleanup — une unité morte entre
 * les deux ne serait plus « là » alors qu'elle a bel et bien conquis.
 *
 * **Ce n'est pas une liste de cibles ni une liste d'affectés** : `concerns()` ne sert qu'à répondre
 * « ce fait me concerne-t-il ». Ce que l'effet fera ensuite est la résolution de la capacité, et
 * elle ne lit jamais ce champ.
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
 * **La FILE ne quitte jamais le pas qui la produit.** `Boardgame` la porte, elle n'est **jamais
 * sérialisée**, et `docs/getdesign.md` §12.12 dit pourquoi : la suite des snapshots *est* déjà le
 * flux d'une partie, et un `events[]` à côté d'elle serait la seconde structure que le contrat
 * d'état interdit. Un événement est le moyen qu'a le moteur de se parler à lui-même pendant un pas.
 *
 * <a id="registre"></a>
 * **Le REGISTRE DU TOUR, lui, se stocke — et c'est autre chose** (schéma 1.35, task-75). La 383.1.b
 * fait compter « *the [Nth] time* » quelque chose s'est produit ce tour, et rien sur un plateau ne
 * redérive ce compte ; `Boardgame::emit()` appende donc chaque fait à {@see TurnLedger}, qui vit
 * dans l'état, ne porte que le tour courant et n'est **jamais servi** au navigateur. C'est un
 * compteur de règle, pas un flux — le `#pas-un-flux` du registre le développe. D'où les deux
 * méthodes de sérialisation ci-dessous, qui n'existent que pour lui.
 *
 * <a id="lorigine-ne-se-stocke-pas"></a>
 * ## `playedFrom` est le SIXIÈME champ, et le SEUL que la sérialisation ignore (task-135)
 *
 * La 811 fait écouter à sept cartes du corpus « *when you play a card **from face down*** » (et ses
 * deux autres impressions — {@see TriggerOrigin} `#deux-mots-un-fait`), donc la circonstance d'un
 * `card_played` doit dire **d'où**. `ChainItem::$origin` le porte (420.1.a), mais l'item n'existe
 * déjà plus quand le détecteur tourne : un permanent résout à sa finalisation (337.2) et quitte la
 * Chain (359.2) dans le **même** pas que son cri, et `detect()` draine la file en fin de pas. Lire
 * l'item à la détection rendrait donc `null` pour toutes les entrées de cette famille.
 *
 * **Il n'est ni dans `jsonSerialize()` ni dans `fromArray()`, et ce n'est pas un oubli** : son
 * unique lecteur ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector}) vit dans
 * le **même pas** que son unique écrivain ({@see \App\Plugin\Riftbound\Game\Play\PlayCard}), et
 * `drainEvents()` lit ET vide, donc aucun événement ne franchit un snapshot avec cette donnée
 * pendante (`#interne`). C'est la stance de `CardInstance` `#la-case-davant` — un souvenir dont
 * l'écriture et la lecture tiennent dans une seule résolution —, et c'est pourquoi **aucun schéma
 * ne monte pour lui** : ce que la 1.51 porte est l'origine sur l'ITEM, pas sur le fait.
 *
 * **Le REGISTRE en garde donc une copie sans l'origine, et c'est exact** : ce que le registre sert
 * est le compte de la 383.1, qui ne lit aucune origine — et un sujet FILTRÉ y est refusé par le
 * compilateur (`RiftboundEffectCompiler` `#ordinal-et-filtre`) pour la raison voisine, un registre
 * portant des faits et non les objets tels qu'ils étaient.
 */
final readonly class EmittedEvent
{
    /**
     * @param int          $seatIndex             le siège dont l'action a produit le fait — celui
     *                                            qu'un `reference.role: controller` compare au
     *                                            contrôleur de la capacité qui écoute
     * @param string|null  $sourceInstanceId      l'objet auquel c'est arrivé : la carte jouée
     *                                            (353), le battlefield tenu (471.2) ou conquis
     *                                            (471.1). Voir `#a-quoi`
     * @param list<string> $participantInstanceIds les objets qui **héritent** du fait sans en être
     *                                            la localité (468.3.c). Voir `#participants`
     * @param EventFacts   $facts                 la CHARGE UTILE du fait — l'Energy payée (445.1),
     *                                            l'excédent assigné (467.2.c.4), la sorte de la
     *                                            cause (355.9.a.2), les circonstances d'un Combat.
     *                                            Vide partout où rien n'est mesuré, ce qui est le
     *                                            cas de la plupart des cris ({@see EventFacts}
     *                                            `#absente`)
     * @param ZoneId|null $playedFrom             420.1.a — la zone d'où la carte est partie, posée
     *                                            au seul cri de `card_played` et **TRANSITOIRE**
     *                                            (`#lorigine-ne-se-stocke-pas`)
     * @param list<string> $activatedFor          383.4.g.1 — `#une-activation`
     */
    public function __construct(
        public GameEvent $event,
        public int $seatIndex,
        public ?string $sourceInstanceId = null,
        public array $participantInstanceIds = [],
        public EventFacts $facts = new EventFacts(),
        public ?ZoneId $playedFrom = null,
        /**
         * <a id="une-activation"></a>
         * **383.4.g.1 — les seules sources qui ENTENDENT ce fait**, `[]` pour tout fait réel
         * (task-159, `Reckoner's Arena`, {@see \App\Plugin\Riftbound\Game\Effect\ActivatedTriggersInstruction}).
         * Un fait d'activation n'entre jamais au registre du tour (`Boardgame::emitActivation()`),
         * donc ce champ n'est jamais sérialisé.
         */
        public array $activatedFor = [],
        /**
         * <a id="les-attaches-notees"></a>
         * **808.1.d.3 / 719.5 — ce que l'objet portait au moment où il est parti** (task-190), `[]` pour
         * tout fait qui ne regarde pas en arrière (`GameEvent::looksBack()`). La 719.5 détache tout ce
         * qu'un porteur portait dès qu'il quitte le Board, donc quand le détecteur relit la mort, l'attache
         * n'existe plus : la note est ce qui dit qu'il avait son texte deux fois
         * ({@see \App\Plugin\Riftbound\Game\Layers\TextCopies} `#la-source-unique`). **TRANSITOIRE**
         * comme `playedFrom` : seul le détecteur la lit, dans le même drain, et le registre du tour ne la
         * sérialise pas — aucun de ses lecteurs ne la demande.
         *
         * @var list<string>
         */
        public array $attachedAtDeparture = [],
        /**
         * <a id="un-acte"></a>
         * **383.4.e.2.a — l'ACTE dont ce fait fait partie** (task-227), ou `null` : les faits qu'un même geste du moteur
         * produit ensemble — les désignations d'Attacker qu'une passe de Cleanup pose sur les unités arrivées par une même
         * action (`Cleanup` `#elle-crie-la-transition`), les épuisements d'une même Game Action (`Exhaust` `#un-acte`,
         * task-232). Un écouteur de groupe part une fois par acte
         * (`RiftboundTriggerDetector` `#un-acte`) ; un fait sans acte est le sien. **TRANSITOIRE** comme `playedFrom` :
         * seul le détecteur le compare, dans le même drain ({@see \App\Plugin\Riftbound\Game\Boardgame::newAct()}).
         */
        public ?int $act = null,
    ) {
    }

    /**
     * **Ce fait concerne-t-il cet objet-ci ?** — « *me* » (383.4.a) et « *here* » (359.3.f.1) posent
     * deux questions et ce moteur y répond par la même comparaison (`TriggerListener` `#source`).
     *
     * `sourceInstanceId` **ou** un participant : les deux populations sont disjointes par
     * construction — la source est la localité, les participants sont ce qu'elle contient — donc
     * l'union ne peut pas faire partir une capacité deux fois pour un même événement.
     *
     * Un `null` ne concerne rien, et c'est la 359.3.e.6 sous une autre forme : un objet qu'on ne
     * sait pas nommer ne satisfait aucun sujet plus précis qu'`any`.
     */
    public function concerns(?string $instanceId): bool
    {
        if ($instanceId === null) {
            return false;
        }

        return $this->sourceInstanceId === $instanceId
            || in_array($instanceId, $this->participantInstanceIds, true);
    }

    /**
     * Les quatre champs tels quels — voir `#registre` pour le seul écrivain de cette forme.
     *
     * **`facts` n'est écrite que NON VIDE** (schéma 1.42) : une table vide et une clef absente
     * disent la même chose ici — « aucune charge utile mesurée » —, et l'écrire partout gonflerait
     * chaque entrée du registre d'un `{}` que personne ne lit.
     *
     * @return array{event: string, seatIndex: int, sourceInstanceId: string|null, participantInstanceIds: list<string>, facts?: array<string, int|bool|string>}
     */
    public function jsonSerialize(): array
    {
        $payload = [
            'event' => $this->event->value,
            'seatIndex' => $this->seatIndex,
            // `null` est une réponse et non un défaut : certains faits n'ont aucun objet
            // (`beginning_phase_started` et sa famille). Voir `#a-quoi`.
            'sourceInstanceId' => $this->sourceInstanceId,
            'participantInstanceIds' => $this->participantInstanceIds,
        ];

        if (!$this->facts->isEmpty()) {
            $payload['facts'] = $this->facts->jsonSerialize();
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $participants = [];
        foreach ($data['participantInstanceIds'] ?? [] as $participant) {
            $participants[] = (string) $participant;
        }

        return new self(
            // La stance de `SuspensionStage::from()` : une valeur inconnue LÈVE. Un plateau écrit
            // par un moteur qui émettrait un fait de plus ne doit pas se relire à moitié — un
            // événement silencieusement perdu fausserait un compte de la 383.1 sans rien casser.
            event: GameEvent::from((string) $data['event']),
            seatIndex: (int) $data['seatIndex'],
            sourceInstanceId: isset($data['sourceInstanceId']) ? (string) $data['sourceInstanceId'] : null,
            participantInstanceIds: $participants,
            // Absente d'un état 1.41, et `EventFacts::none()` en est la lecture EXACTE : aucun cri
            // ne portait de charge utile, donc aucune condition ne pouvait en lire une. La
            // relecture LÈVE sur une clef inconnue, la stance de `GameEvent::from()` au-dessus.
            facts: EventFacts::fromArray($data['facts'] ?? null),
        );
    }
}
