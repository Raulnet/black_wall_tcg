<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **431.3 / 431.5 — « *If you couldn't channel N runes this way, draw 1* »** : un pas qui ne
 * s'exécute que si un pas ANTÉRIEUR a fait MOINS que ce qu'il demandait (task-150, ⚖️ n°6 option A).
 *
 * ```
 * 431.3. If there aren't sufficient runes in the Rune Deck, channel as many as possible.
 * 431.5. … e.g., "Channel 2 runes exhausted. If you couldn't channel 2 runes this way, draw 1."
 * ```
 *
 * <a id="le-resultat-dun-pas"></a>
 * ## Ce qu'il lit est le RÉSULTAT d'un pas, et ce résultat n'est stocké nulle part
 *
 * Un `conditional` pose une question au PLATEAU ({@see ConditionalInstruction}) ; celui-ci pose une
 * question à la RÉSOLUTION : « combien de runes le pas {@see $ofStep} a-t-il posées ? ». Le plateau
 * ne le sait pas après coup — un Rune Deck vide peut l'être depuis le début, et une rune channelée
 * est indiscernable d'une autre à la Base. Le nombre vit donc le temps de la boucle
 * d'{@see EffectExecutor::execute()} (`#le-manque-est-transitoire`), la stance de `#la-case-davant` :
 * TRANSITOIRE, jamais sérialisé, et **aucun schéma ne monte**.
 *
 * C'est possible parce que **rien ne suspend entre les deux pas** : un Channel ne pose aucune
 * question (431.2), et le compilateur refuse qu'un pas de `then` en pose une
 * (`RiftboundEffectCompiler` `#un-manque-est-deux-pas`). Une reprise ne peut donc jamais tomber
 * entre l'écrivain et le lecteur.
 *
 * <a id="un-seul-ecrivain"></a>
 * **Un seul pas antérieur le produit : un Channel.** Les deux cartes du corpus (`Mobilize`,
 * `Catalyst of Aeons`) l'écrivent sous ce verbe et sous aucun autre ; un `shortfall` sur une autre
 * action est refusé par son nom à la compilation.
 */
final readonly class ShortfallInstruction implements CompiledInstruction
{
    /**
     * @param int             $ofStep    le rang du Channel dont le résultat est comparé
     * @param int             $requested ce que ce Channel demandait (431.5, « *channel 2 runes* »)
     * @param list<EffectStep> $then     ce qui s'exécute quand il a posé MOINS
     */
    public function __construct(
        public int $ofStep,
        public int $requested,
        public array $then,
    ) {
        if ($then === []) {
            throw new \LogicException('Rule 431.5: a shortfall with nothing to do is not an instruction.');
        }

        if ($requested < 1) {
            throw new \LogicException('Rule 431.3: a shortfall compares a Channel that asked for at least one rune.');
        }
    }

    /** 431.5 — « *If you couldn't channel N runes this way* ». */
    public function isShort(int $placed): bool
    {
        return $placed < $this->requested;
    }

    public function rule(): string
    {
        return '431.5';
    }

    public function label(): string
    {
        return 'shortfall:channel';
    }

    public function needsTarget(): bool
    {
        return false;
    }

    public function choosesFromHand(): bool
    {
        return false;
    }

    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    public function mayNameItsSource(): bool
    {
        return false;
    }

    public function takesAmount(): bool
    {
        return false;
    }

    public function needsAmount(): bool
    {
        return false;
    }
}
