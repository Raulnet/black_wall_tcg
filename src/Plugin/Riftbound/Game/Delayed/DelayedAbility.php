<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Delayed;

use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;

/**
 * **391 — une capacité RETARDÉE en attente sur le plateau**, et ce que le snapshot en porte.
 *
 * ```
 * 391.    Delayed Abilities are a type of Ability that specifies a window of applicability during
 *         which they are active.
 * 391.4.  Delayed Passive Abilities are Passive Abilities that are applicable only during a
 *         specified window of time. The time that the Delayed Passive Ability applies will be
 *         recognized in the effect that initiates it.
 * ```
 *
 * <a id="pourquoi-stocke"></a>
 * ## Pourquoi le plateau la porte — la règle des trois précédents
 *
 * « *On ne stocke que ce que rien ne redérive* » : `pendingTriggers` (1.24), `turnLedger` (1.35) et
 * `activeEffects` (1.16) sont les trois précédents, et celle-ci est du même genre. Une capacité
 * retardée n'a **aucune source sur le Board** — le sort qui l'a créée est au Trash, et sa capacité
 * a fini de résoudre —, donc rien sur le plateau ne dirait qu'elle est en attente. C'est le sens
 * exact du ⚖️ n°1 de la task-86 (option A, Raulnet 2026-09-06).
 *
 * <a id="pas-un-activeeffect"></a>
 * ## Ce n'est PAS une quatrième sorte d'`ActiveEffect` (l'option B, refusée)
 *
 * Un {@see \App\Plugin\Riftbound\Game\Layers\ActiveEffect} est une **couche** (479) posée sur un
 * objet : il a un porteur, il entre dans une somme, et le résolveur le lit en calculant une
 * caractéristique. Une capacité retardée n'est posée sur rien et ne change aucune caractéristique —
 * elle attend un fait. Les ranger ensemble aurait donné un `ActiveEffect` dont `instanceId` et
 * `amount` n'auraient eu aucun sens.
 *
 * <a id="la-recette"></a>
 * ## La RECETTE, jamais l'effet
 *
 * Ce qui est stocké est l'{@see EffectAddress} du nœud plus le **rang** du pas qui l'a posé, et
 * l'effet se **rejoue** en recompilant (`PrintedCharacteristics::delayedOf()`). Une compilation est
 * une fonction pure de ces coordonnées (355.15 pour les choix), donc sérialiser un `CompiledEffect`
 * aurait été une seconde vérité à tenir d'accord avec l'artefact — exactement ce que les 1.31, 1.34
 * et 1.37 refusent pour un arrêt de résolution.
 *
 * **Trois choses ne se redérivent pas et sont donc portées** : le **contrôleur** (740.1.a — le
 * siège dont la résolution a posé l'entrée), la **fenêtre** et le **quantificateur** (le premier
 * dit quand elle tombe, le second si elle est encore là), et l'objet **lié** quand la carte écrit
 * « *when **it** dies* » (359.3.e.14, résolu en instance au moment de la pose).
 */
final readonly class DelayedAbility implements \JsonSerializable
{
    /**
     * @param string      $id                identifiant sur ce plateau, `d:{n}` — voir
     *                                       `Boardgame::$delayedAbilities`
     * @param int         $controllerIndex   740.1.a — le siège dont la résolution l'a posée
     * @param int         $stepIndex         le rang du pas `delayed` dans l'effet que l'adresse
     *                                       désigne
     * @param string|null $boundToInstanceId 359.3.e.14 — l'objet que « *it* » désigne, `null`
     *                                       quand la carte décrit une population au lieu de lier
     */
    public function __construct(
        public string $id,
        public int $controllerIndex,
        public EffectAddress $address,
        public int $stepIndex,
        public DelayedWindow $window,
        public DelayedQuantifier $quantifier,
        public ?string $boundToInstanceId = null,
        /**
         * <a id="surveille-et-vise"></a>
         * **359.3.e.14 / 393 — l'objet que l'effet retardé VISE**, `null` quand il n'en vise aucun
         * (schéma 1.52).
         *
         * ```
         * 393. Delayed Abilities will execute regardless of whether the source of the Delayed
         *      Ability is still on the board or not.
         * ```
         *
         * **« Surveillé » n'est pas « visé »**, et c'est la raison d'un second champ plutôt que
         * d'une seconde lecture de `$boundToInstanceId` : celui-là est comparé à l'objet du FAIT
         * par {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector} (« *when
         * **it** dies* »), donc l'y ranger ferait lire `ending_step_started` comme « concerne cette
         * unité » — un fait de phase ne concerne aucun objet, et la capacité ne partirait **jamais**.
         *
         * Il est recopié à l'inscription depuis la table de la 355.15 du sort qui crée l'entrée, et
         * voyage jusqu'à la résolution par `ChainItem::$identity` ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem}
         * `#lidentite-du-fait`) : une capacité retardée n'a aucune source sur le Board, donc rien
         * d'autre ne saurait dire sur quoi elle agit.
         */
        public ?string $targetInstanceId = null,
        /**
         * <a id="le-lieu-note"></a>
         * **359.3.f.3.a / 359.3.f.3.b — le lieu que la capacité génératrice a NOTÉ**, `null` quand elle n'en a noté
         * aucun (task-209, schéma 1.94).
         *
         * ```
         * 359.3.f.3.b. … that information may be referenced from the trigger condition of the linked triggered
         *              ability if specified. Example: Iascylla reads "When I hold, at the start of your next Main
         *              Phase, you may move an enemy unit to this battlefield." The "this battlefield" in her
         *              delayed triggered ability refers to the battlefield she held …
         * ```
         *
         * Recopié à l'inscription depuis la charge utile du fait qui a fait partir la capacité génératrice
         * (`EventFact::At`, posé au moment du fait), et non relu sur la source : Iascylla peut avoir bougé, ou être
         * morte (393), quand la capacité retardée part. Il voyage jusqu'à l'item sous la même clef de fait.
         */
        public ?string $notedLocation = null,
        /**
         * <a id="n-fois"></a>
         * **391.2 — combien de départs il RESTE à un « *the next N times* »** (task-211, schéma 1.96), `null`
         * pour toute autre entrée — dont le quantificateur seul dit si elle est encore là.
         * ```
         * 391.2. Delayed Triggers are Triggered Abilities that can be recognized by describing a specific time
         *        of the turn, or by structuring a Triggered Ability with a specific frame of time as a restriction.
         * ```
         * « *The next three times you play a unit this turn, draw 1* » (`Fanfare`) part trois fois puis s'épuise ;
         * la fenêtre du tour la retire sinon (317.2.c). **Stocké parce que rien ne le redérive** : le registre du
         * tour compte les faits, pas les départs d'une entrée, et deux Fanfare ont chacune leur compte.
         */
        public ?int $remaining = null,
    ) {
    }

    /**
     * <a id="le-compte-note"></a>
     * **391.2 / 359.3.e.11 (task-228) — la clef de l'adresse qui porte le compte qu'un effet retardé jouera**
     * (`DelayedInstruction` `#le-compte-note`) : « *play THAT MANY Bomb tokens* » relit ce que le pas précédent a
     * fait. Il voyage dans `choices`, la table opaque que l'entrée, sa capacité en attente et son Chain Item
     * sérialisent déjà ({@see EffectAddress}) — aucune clef d'état de plus : la recompilation de la recette est
     * une fonction pure de ces coordonnées (`#la-recette`), et le compte en est une.
     */
    public static function countKey(int $stepIndex): string
    {
        return sprintf('noted_count:%d', $stepIndex);
    }

    /** `#n-fois` — la même entrée, `$fired` départs plus tard ; `null` quand elle est épuisée. */
    public function spent(int $fired): ?self
    {
        if ($this->remaining === null || $this->remaining - $fired <= 0) {
            return null;
        }

        return new self(
            $this->id,
            $this->controllerIndex,
            $this->address,
            $this->stepIndex,
            $this->window,
            $this->quantifier,
            $this->boundToInstanceId,
            $this->targetInstanceId,
            $this->notedLocation,
            $this->remaining - $fired,
        );
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'controllerIndex' => $this->controllerIndex,
            'cardId' => $this->address->cardId,
            'section' => $this->address->section->value,
            'abilityIndex' => $this->address->abilityIndex,
            'choices' => $this->address->choices,
            'stepIndex' => $this->stepIndex,
            'window' => $this->window->value,
            'quantifier' => $this->quantifier->value,
            'boundToInstanceId' => $this->boundToInstanceId,
            // schéma 1.52 — ABSENTE quand l'effet retardé ne vise aucun objet (`#surveille-et-vise`),
            // jamais `null` servi : la stance des deux clefs d'identité d'un item.
            ...($this->targetInstanceId === null ? [] : ['targetInstanceId' => $this->targetInstanceId]),
            // schéma 1.94 — ABSENTE quand rien n'a été noté (`#le-lieu-note`).
            ...($this->notedLocation === null ? [] : ['notedLocation' => $this->notedLocation]),
            // schéma 1.96 — ABSENTE hors d'un « *the next N times* » (`#n-fois`).
            ...($this->remaining === null ? [] : ['remaining' => $this->remaining]),
        ];
    }

    /**
     * **La relecture LÈVE sur une fenêtre ou un quantificateur inconnus** — la stance de
     * `SuspensionStage::from()` : un snapshot écrit par un moteur plus récent n'est jamais lu à
     * moitié.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $choices */
        $choices = is_array($data['choices'] ?? null) ? $data['choices'] : [];

        return new self(
            (string) ($data['id'] ?? ''),
            (int) ($data['controllerIndex'] ?? 0),
            new EffectAddress(
                (string) ($data['cardId'] ?? ''),
                AbilitySection::from((string) ($data['section'] ?? AbilitySection::RulesText->value)),
                isset($data['abilityIndex']) && is_int($data['abilityIndex']) ? $data['abilityIndex'] : null,
                $choices,
            ),
            (int) ($data['stepIndex'] ?? 0),
            DelayedWindow::from((string) ($data['window'] ?? '')),
            DelayedQuantifier::from((string) ($data['quantifier'] ?? '')),
            isset($data['boundToInstanceId']) && is_string($data['boundToInstanceId'])
                ? $data['boundToInstanceId']
                : null,
            // Absente d'un état 1.51, et `null` en est la lecture EXACTE : aucun effet retardé ne
            // visait l'objet que son sort avait désigné — `Hostile Takeover` était refusée par son
            // nom (`delayed:applied:lose_control:binding:outer`).
            isset($data['targetInstanceId']) && is_string($data['targetInstanceId'])
                ? $data['targetInstanceId']
                : null,
            // Absente d'un état 1.93, et `null` en est la lecture EXACTE : aucune entrée ne notait de lieu — le
            // compilateur refusait `Iascylla` (`delayed:applied:suspends:move`).
            is_string($data['notedLocation'] ?? null) ? $data['notedLocation'] : null,
            // Absente d'un état 1.95, et `null` en est la lecture EXACTE : aucune entrée ne comptait ses départs —
            // le compilateur refusait `Fanfare` (`unresolved`).
            is_int($data['remaining'] ?? null) ? $data['remaining'] : null,
        );
    }
}
