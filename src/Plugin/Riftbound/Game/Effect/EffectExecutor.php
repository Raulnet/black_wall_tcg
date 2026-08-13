<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\TurnDraw;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **340.1 / 359.3.d** — exécuter les effets de jeu d'un Chain Item qui résout. Le no-op que
 * `ChainProcess::resolve()` annonçait depuis la task-02 a désormais son corps.
 *
 * Fonction pure d'un `Boardgame`, comme tout ce qui vit sous `Game/` : aucun corpus, aucune base,
 * aucune session. Ce qui traverse la frontière est un `CompiledEffect`, que
 * `RiftboundEffectCompiler` a produit depuis l'artefact CardAst — cette classe ne lit jamais un
 * artefact, ne connaît aucun `cardId`, et n'a **jamais un handler par carte** (la décision
 * d'architecture de la task-04 : le CardAst est la source unique, le PHP est le dictionnaire
 * d'exécution).
 *
 * <a id="atomique"></a>
 * ## L'atomicité, et ce qu'elle veut dire ici
 *
 * §52 / RFT-GAME-012 : un effet termine **tout** avant que quoi que ce soit d'autre ne soit traité.
 * Concrètement, `execute()` déroule ses pas de bout en bout sans jamais rendre la main au moteur de
 * pas — aucune fenêtre d'opportunité ne s'ouvre à l'intérieur, aucun snapshot ne coupe la boucle.
 * C'est le critère de découpe de la task-02 appliqué à l'envers : un pas se termine là où une
 * fenêtre s'ouvre, et il ne s'en ouvre aucune pendant une résolution.
 *
 * **Les déclenchements sont donc collectés, pas résolus** — ce sera la seconde tranche de la
 * task-04. Aujourd'hui il n'y a rien à collecter : aucun trigger n'a de détecteur, ce qui rend
 * l'atomicité vraie par vacuité et vérifiable seulement le jour où elle cessera de l'être. Elle est
 * écrite maintenant parce que la structure de la boucle est ce qui la garantit, et qu'une boucle
 * qui rendrait la main entre deux pas serait beaucoup plus coûteuse à corriger après coup.
 *
 * <a id="cibles"></a>
 * ## Quatre handlers écrits et inatteignables, exprès
 *
 * `Exhaust`, `Ready`, `DealDamage` et `Heal` visent une cible (355.8), et la 355.8 n'a **aucun
 * producteur** dans cette tranche : `RiftboundEffectCompiler` refuse tout effet qui cible, donc
 * aucun sort du corpus n'atteint ces quatre branches aujourd'hui. `riftbound:effects:coverage` le
 * dit noir sur blanc plutôt que de le laisser deviner.
 *
 * Ils sont écrits quand même parce que la task-05 (les morts) et la task-06 (le combat) consomment
 * le suivi des dégâts que `DealDamage` pose, et que leurs appelants construiront des `EffectStep`
 * avec cible directement — c'est aussi ainsi qu'ils se testent aujourd'hui.
 *
 * <a id="ignorees"></a>
 * ## Une instruction qu'on ne peut pas suivre est **ignorée**, jamais refusée
 *
 * 359.3.e.6 : « *Instructions that can't be followed, either because of illegal targets or other
 * circumstances, are ignored.* » Épuiser une unité déjà épuisée, soigner une unité intacte, viser
 * une carte qui a quitté le plateau (359.3.e.2) ne lèvent donc rien — à la différence stricte du
 * chemin discrétionnaire de la 164.2, où le même geste demandé par un **joueur** est refusé
 * (`RefusalCode::CardAlreadyExhausted`). Deux règles, deux réponses, et les confondre ferait
 * planter une résolution parfaitement légale.
 *
 * Le refus, lui, a lieu **avant** : une carte dont un effet n'est pas exécutable n'est pas jouable
 * du tout (`RefusalCode::EffectNotExecutable`), plutôt que jouable et résolue à moitié.
 */
final readonly class EffectExecutor
{
    public function __construct(
        private TurnDraw $draw,
        private Channel $channel,
    ) {
    }

    /**
     * Exécute toutes les instructions, dans l'ordre du texte (359.3.d), sans interruption
     * (`#atomique`).
     *
     * @param int $seatIndex le **contrôleur** de l'item qui résout — pas le joueur du tour, qu'un
     *                       sort `[Reaction]` n'est pas (813.1.c.1)
     */
    public function execute(Boardgame $game, int $seatIndex, CompiledEffect $effect): void
    {
        foreach ($effect->steps as $step) {
            $this->perform($game, $seatIndex, $step);
        }
    }

    private function perform(Boardgame $game, int $seatIndex, EffectStep $step): void
    {
        match ($step->effect) {
            // 413 — 413.4 avec son Burn Out, que `TurnDraw` séquence pour n'importe quel siège.
            ExecutableEffect::Draw => $this->draw->forSeat($game, $seatIndex, (int) $step->amount),

            // 430 — 430.4.b : « Players may also Channel runes when Game Effects direct them to do
            // so ». 430.2.a fait entrer les runes prêtes ; « channel exhausted » est une
            // stipulation de carte que `EffectStep` ne porte pas, donc que le compilateur refuse.
            ExecutableEffect::Channel => $this->channel->fromRuneDeck($game->player($seatIndex), (int) $step->amount),

            ExecutableEffect::Exhaust => $this->setExhausted($game, $step, true),
            ExecutableEffect::Ready => $this->setExhausted($game, $step, false),
            ExecutableEffect::DealDamage => $this->dealDamage($game, $step),
            ExecutableEffect::Heal => $this->heal($game, $step),
        };
    }

    /**
     * 414 / 415 — marquer un Game Object du plateau comme dépensé ou disponible.
     *
     * Déjà dans l'état demandé : rien à faire, et c'est la 359.3.e.6 (`#ignorees`), pas un oubli.
     */
    private function setExhausted(Boardgame $game, EffectStep $step, bool $exhausted): void
    {
        $this->onBoard($game, $step)?->setExhausted($exhausted);
    }

    /**
     * 417.1.b — « *mark the specified amount of Damage on the Unit* ».
     *
     * 417.1.e/417.1.e.1 : seuls les **Valid Damage** sont infligés, c'est-à-dire un entier positif
     * supérieur ou égal à 1. Un `Deal 0` n'est donc pas « infliger zéro » mais « ne rien infliger »,
     * et la nuance comptera dès qu'un trigger écoutera « quand je subis des dégâts ».
     */
    private function dealDamage(Boardgame $game, EffectStep $step): void
    {
        if ((int) $step->amount < 1) {
            return;
        }

        $this->onBoard($game, $step)?->markDamage((int) $step->amount);
    }

    /**
     * 418.1 — « *Damage being cleared from Units is Healing* ».
     *
     * Sans quantité, tous les dégâts partent : voir `ExecutableEffect::needsAmount()` pour
     * pourquoi l'absence est ici une instruction et non une donnée manquante.
     */
    private function heal(Boardgame $game, EffectStep $step): void
    {
        $this->onBoard($game, $step)?->healDamage($step->amount);
    }

    /**
     * La cible, **si elle est encore là**.
     *
     * 359.3.e.2 : une cible qui a changé de zone n'est plus légale, et 359.3.e.5 la laisse
     * simplement non affectée. `findCard()` rendant `null` couvre les deux — la carte n'existe
     * plus, ou elle a quitté le plateau — et l'instruction est ignorée (`#ignorees`).
     */
    private function onBoard(Boardgame $game, EffectStep $step): ?CardInstance
    {
        $card = $game->findCard((string) $step->targetInstanceId);

        return $card !== null && $card->zone()->isOnBoard() ? $card : null;
    }
}
