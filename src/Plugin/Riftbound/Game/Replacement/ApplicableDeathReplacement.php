<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **Le Replacement que la 370.2 a retenu pour CETTE mort-là** — la passive lue, plus la source
 * vivante qui la porte.
 *
 * ```
 * 370.2. A Replacement Effect can only be applied once to an event.
 * ```
 *
 * Deux objets et pas un, parce que les deux sont nécessaires et qu'aucun ne se dérive de l'autre :
 * {@see DeathReplacement} est ce que la **carte** imprime (lu par `cardId`, partagé par toutes ses
 * copies — 119), `$source` est l'**instance** qui l'applique, celle que `ReplacementObject::Source`
 * désigne et celle dont le contrôleur décide du camp (740.1.a).
 */
final readonly class ApplicableDeathReplacement
{
    public function __construct(
        /**
         * <a id="une-source-qui-peut-manquer"></a>
         * **392 — `null` pour un Replacement RETARDÉ** (390.3), qui n'a **aucune source sur le
         * Board** : « *regardless of whether the source of the Delayed Ability is still on the
         * board or not* ». C'est la même stance que `ChainItem::$instanceId`, nullable pour ce seul
         * cas depuis le schéma 1.39.
         *
         * Aucun pas de son corps ne peut viser `ReplacementObject::Source` — le lecteur le refuse
         * par son nom ({@see \App\Plugin\Riftbound\Service\GameSetup\DelayedAbilityShape}
         * `#le-replacement-retarde`) —, donc ce `null` n'atteint jamais l'exécution.
         */
        public ?CardInstance $source,
        public DeathReplacement $replacement,
        /**
         * **390 — l'entrée retardée qui l'a fournie**, `null` pour une passive du Board.
         *
         * Son unique lecteur est le point d'interception, qui retire l'entrée `first` dès qu'elle
         * a servi — la stance de la remise de la task-86 : ce qui la consomme est le chemin qui
         * l'APPLIQUE, et lui seul.
         */
        public ?string $delayedId = null,
        /**
         * **374 — le contrôleur du Replacement** : celui de sa source, ou celui de l'entrée
         * retardée qui le porte (740.1.a). C'est LUI qui décide d'un Replacement optionnel
         * (371.2.a), et non le contrôleur de l'objet qui allait mourir.
         */
        public ?int $controllerIndex = null,
        /** Le rang de ce Replacement parmi ceux que la carte de la source imprime (`#la-clef`). */
        public int $printedIndex = 0,
    ) {
    }

    /**
     * <a id="la-clef"></a>
     * **372 (task-175) — ce qui distingue ce Replacement des autres qui s'appliquent à la même mort** :
     * l'entrée retardée qui le porte, ou l'instance de sa source (suivie de son rang quand la carte en
     * imprime plus d'un). C'est ce que la question d'ordre sert comme candidate et ce que la décision
     * retient (`ReplacementChoices`, schéma 1.70).
     */
    public function key(): string
    {
        if ($this->delayedId !== null) {
            return $this->delayedId;
        }

        $source = $this->source === null ? '' : $this->source->instanceId;

        return $this->printedIndex === 0 ? $source : $source . '#' . $this->printedIndex;
    }

    /** 371.2 — le contrôleur PEUT-il l'appliquer : sa source n'a pas à s'épuiser, ou elle est prête (414). */
    public function sourceReady(): bool
    {
        $cost = $this->replacement->optionalCost;

        return $cost === null || !$cost->exhaustsSource || ($this->source !== null && !$this->source->isExhausted());
    }
}
