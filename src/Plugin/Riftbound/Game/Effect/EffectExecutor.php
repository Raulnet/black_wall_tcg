<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\Kill;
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
 * ## Les cibles arrivent d'à côté, et c'est la 355 qui l'impose
 *
 * `Exhaust`, `Ready`, `DealDamage` et `Heal` visent une cible (355.8). Ils ont été écrits une
 * tranche avant leur producteur et ne pouvaient alors être atteints que par un appelant interne
 * (le Combat, le ménage de fin de geste) qui construisait un pas avec une instance déjà connue.
 *
 * **Depuis la task-16, un sort du corpus les atteint**, et il le fait par l'autre chemin : le
 * compilateur pose une `TargetRequirement` sur le pas, le Process of Play fait choisir à l'étape 2
 * (355.5), le `ChainItem` fige le choix (355.15), et `execute()` reçoit ici cette table.
 *
 * **Elle est clefée par le rang du pas** (`CompiledEffect` `#par-rang`) : `ogn-248-298` porte six
 * « Deal 1 to a unit » d'affilée, qui sont six cibles distinctes et non une répétée.
 *
 * <a id="cible-partie"></a>
 * **Une cible manquante à la table ne lève pas.** 359.3.e.6 la traite comme une instruction qu'on
 * ne peut pas suivre, donc elle est ignorée (`#ignorees`) — même réponse qu'une cible qui a quitté
 * le plateau entre le choix et la résolution (359.3.e.2), ce qui est justement le cas qu'une
 * Reaction produit. Le contrôle « toutes les cibles ont été choisies » est celui de la 355.8, et il
 * a lieu **avant** de finaliser, pas ici.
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
        private Kill $kill,
    ) {
    }

    /**
     * Exécute toutes les instructions, dans l'ordre du texte (359.3.d), sans interruption
     * (`#atomique`).
     *
     * @param int $seatIndex le **contrôleur** de l'item qui résout — pas le joueur du tour, qu'un
     *                       sort `[Reaction]` n'est pas (813.1.c.1)
     * @param array<int, string> $targets 355.15 — les cibles figées à l'étape 2, clefées par le
     *                                    rang du pas (`#cibles`)
     */
    public function execute(Boardgame $game, int $seatIndex, CompiledEffect $effect, array $targets = []): void
    {
        foreach ($effect->steps as $index => $step) {
            $this->perform($game, $seatIndex, $step, $targets[$index] ?? null);
        }
    }

    private function perform(Boardgame $game, int $seatIndex, EffectStep $step, ?string $chosen): void
    {
        match ($step->effect) {
            // 413 — 413.4 avec son Burn Out, que `TurnDraw` séquence pour n'importe quel siège.
            ExecutableEffect::Draw => $this->draw->forSeat($game, $seatIndex, (int) $step->amount),

            // 430 — 430.4.b : « Players may also Channel runes when Game Effects direct them to do
            // so ». 430.2.a fait entrer les runes prêtes ; « channel exhausted » est une
            // stipulation de carte que `EffectStep` ne porte pas, donc que le compilateur refuse.
            ExecutableEffect::Channel => $this->channel->fromRuneDeck($game->player($seatIndex), (int) $step->amount),

            ExecutableEffect::Exhaust => $this->setExhausted($game, $step, $chosen, true),
            ExecutableEffect::Ready => $this->setExhausted($game, $step, $chosen, false),
            ExecutableEffect::DealDamage => $this->dealDamage($game, $step, $chosen),
            ExecutableEffect::Heal => $this->heal($game, $step, $chosen),
            ExecutableEffect::Kill => $this->kill($game, $step, $chosen),
        };
    }

    /**
     * 414 / 415 — marquer un Game Object du plateau comme dépensé ou disponible.
     *
     * Déjà dans l'état demandé : rien à faire, et c'est la 359.3.e.6 (`#ignorees`), pas un oubli.
     */
    private function setExhausted(Boardgame $game, EffectStep $step, ?string $chosen, bool $exhausted): void
    {
        $this->onBoard($game, $step, $chosen)?->setExhausted($exhausted);
    }

    /**
     * 417.1.b — « *mark the specified amount of Damage on the Unit* ».
     *
     * 417.1.e/417.1.e.1 : seuls les **Valid Damage** sont infligés, c'est-à-dire un entier positif
     * supérieur ou égal à 1. Un `Deal 0` n'est donc pas « infliger zéro » mais « ne rien infliger »,
     * et la nuance comptera dès qu'un trigger écoutera « quand je subis des dégâts ».
     */
    private function dealDamage(Boardgame $game, EffectStep $step, ?string $chosen): void
    {
        if ((int) $step->amount < 1) {
            return;
        }

        $this->onBoard($game, $step, $chosen)?->markDamage((int) $step->amount);
    }

    /**
     * 418.1 — « *Damage being cleared from Units is Healing* ».
     *
     * Sans quantité, tous les dégâts partent : voir `ExecutableEffect::needsAmount()` pour
     * pourquoi l'absence est ici une instruction et non une donnée manquante.
     */
    private function heal(Boardgame $game, EffectStep $step, ?string $chosen): void
    {
        $this->onBoard($game, $step, $chosen)?->healDamage($step->amount);
    }

    /**
     * **428.1.a.1 — l'Active Kill** : la cible va au Trash, et sa mort est annoncée avant.
     *
     * Une seule ligne parce que les deux gestes vivent dans `Kill`, partagés avec le Kill passif de
     * la 428.1.a.2 — voir `Kill` `#deux-appelants` pour pourquoi ils ne peuvent pas être écrits
     * deux fois.
     *
     * **Une cible qui a quitté le plateau est ignorée** (`#ignorees`) : `onBoard()` rend `null` et
     * rien ne part. C'est la 359.3.e.2 comme partout ailleurs ici, et non un `if` de prudence.
     */
    private function kill(Boardgame $game, EffectStep $step, ?string $chosen): void
    {
        $card = $this->onBoard($game, $step, $chosen);

        if ($card !== null) {
            $this->kill->byInstruction($game, $card);
        }
    }

    /**
     * La cible, **si elle est encore là**.
     *
     * 359.3.e.2 : une cible qui a changé de zone n'est plus légale, et 359.3.e.5 la laisse
     * simplement non affectée. `findCard()` rendant `null` couvre les deux — la carte n'existe
     * plus, ou elle a quitté le plateau — et l'instruction est ignorée (`#ignorees`).
     *
     * Les deux origines d'une cible se lisent ici dans l'ordre que `EffectStep` `#deux-cibles`
     * décrit : l'instance qu'un appelant interne portait sur le pas, sinon le choix de la 355 que
     * le `ChainItem` a figé. Elles ne coexistent jamais — la construction du pas le refuse.
     */
    private function onBoard(Boardgame $game, EffectStep $step, ?string $chosen): ?CardInstance
    {
        $card = $game->findCard((string) ($step->targetInstanceId ?? $chosen));

        return $card !== null && $card->zone()->isOnBoard() ? $card : null;
    }
}
