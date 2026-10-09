<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * Rule 415 — Readying, **le point de passage unique** de la Game Action et de son cri.
 *
 * ```
 * 415.1.   Readying is an action that marks a non-spell Game Object on the board as available.
 * 415.1.c. If a Unit is instructed to be Readied while it is already Ready, nothing additional
 *          happens.
 * 415.3.a. A player Readies all non-spell Game Objects they Control during the Awakening Phase.
 * ```
 *
 * <a id="un-seul-point-de-passage"></a>
 * ## Pourquoi une classe pour trois lignes — la leçon de `became_mighty`
 *
 * Le fait a **deux** producteurs : l'Awakening Phase, qui redresse tout ce qu'un joueur contrôle
 * (415.3.a, {@see ReadyAll}), et le handler d'effet `ready` d'une instruction de carte
 * ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor}). `GameEvent::BecameMighty`
 * `#became-mighty-relu` a nommé la faute qu'un cri posé dans un seul des deux commet : il se
 * tairait pour l'autre, sans erreur et sans trace. Les deux appellent donc cette classe — le motif
 * de {@see ZoneTransfer}, que Kill, Discard, ReturnToHand et Recycle ont adopté à la task-55.
 *
 * <a id="la-transition-seule"></a>
 * ## Il ne crie que sur la TRANSITION, et la 415.1.c le dit
 *
 * « *nothing additional happens* » : redresser ce qui est déjà prêt n'est pas un fait. Le filtre
 * sur `isExhausted()` n'est donc pas une optimisation — c'est ce qui fait que la liste rendue
 * signifie « *ce que ceci a réellement changé* », que la narration du tour et le snapshot lisent
 * tous deux, et c'est ce qui empêche l'Awakening Phase de crier une fois par objet du plateau au
 * lieu d'une fois par objet **redressé**.
 *
 * <a id="le-siege-est-le-controleur"></a>
 * ## Le siège crié est le CONTRÔLEUR de l'objet, jamais celui qui a joué l'effet
 *
 * La 415.3.a fait redresser « *Game Objects **they Control*** », donc le fait appartient au
 * contrôleur de l'objet. C'est ce qui laisse les deux formes du corpus entendre le même cri,
 * chacune par son bout : « *when I become ready* » (`subject.object: self`, comparé à la source) et
 * « *when you ready a friendly unit* » (`filtered`, comparé au siège).
 *
 * **Le contrôleur est passé en ARGUMENT et non relu de l'objet** : `CardInstance` porte bien un
 * `controllerIndex`, mais l'appelant le connaît déjà — `ReadyAll` boucle par siège (415.3.a) et le
 * handler d'effet résout la cible depuis le Board. Le relire ici ferait une seconde source pour un
 * fait que l'appelant tient, ce que `#jamais-deux-listes` refuse ailleurs.
 */
final class Ready
{
    public function __construct(
        // 054.1 / 415 — « *I can't be readied* » (`Maduli the Gatekeeper`, unl-144-219). La même
        // question que le ciblage (757), le Move (144) et la somme de Combat (465.2) posent, sur un
        // quatrième droit ({@see PermissionRestrictions}). Rien n'est stocké : une source qui meurt
        // rend le droit sans qu'aucun chemin n'ait à défaire quoi que ce soit.
        private readonly PermissionRestrictions $restrictions,
    ) {
    }

    /**
     * Redresse une carte et crie si elle l'était.
     *
     * <a id="je-ne-me-redresse-pas"></a>
     * ## 054.1 — un objet peut avoir perdu le DROIT d'être redressé, et le refus est ici
     *
     * Le point de passage unique est aussi le seul endroit où la question se pose une fois pour
     * les deux producteurs (`#un-seul-point-de-passage`) : l'Awakening Phase (415.3.a) et le
     * handler d'effet `ready` demandent tous deux à cette méthode, donc une unité interdite reste
     * épuisée quel que soit ce qui a essayé de la redresser.
     *
     * **Le refus sort par le MÊME `false` que la 415.1.c**, et c'est exact des deux côtés : rien
     * n'a changé, donc rien n'est crié (`unit_readied` n'a pas eu lieu) et la liste de `ReadyAll`
     * continue de signifier « *ce que ceci a réellement changé* ». Ce sont deux règles distinctes
     * qui produisent la même réponse, et elles sont écrites l'une sous l'autre plutôt que fondues.
     *
     * <a id="un-readying-sans-effet"></a>
     * **Une POPULATION ne se lit que sous un EFFET** ({@see PassivePermission} `#seulement-sur-soi`,
     * task-148) : « *spells and abilities can't ready enemy units and gear* » (`Mageseeker Warden`)
     * n'interdit que ce qu'un sort ou une capacité redresse — l'Awakening Phase (415.3.a) n'est ni
     * l'un ni l'autre. `$byAnEffect` vaut donc `true` pour le seul handler d'effet `ready`, et une
     * restriction de source (« *I can't be readied* », `Maduli`) est lue dans les deux cas.
     *
     * @return bool `true` si l'objet a changé d'état — c'est-à-dire si un `unit_readied` est parti
     */
    public function apply(Boardgame $game, CardInstance $card, int $controllerIndex, bool $byAnEffect = false): bool
    {
        // 415.1.c — « *nothing additional happens* » : pas de changement, pas de cri.
        if (!$card->isExhausted()) {
            return false;
        }

        // 054.1 / 415 — voir `#je-ne-me-redresse-pas` et `#un-readying-sans-effet`.
        if ($this->restrictions->forbid($game, $card, PassivePermission::BeReadied, onlyWhatItSaysOfItself: !$byAnEffect)) {
            return false;
        }

        // <a id="pas-pendant-lawaken"></a>
        // 315.1.b (task-210) — « *Units don't ready during the Awaken Phase* » : seul le Readying SANS effet est
        // celui de l'Awaken Phase (415.3.a, {@see ReadyAll}), donc c'est lui, et lui seul, que la population quitte
        // ({@see PassivePermission} `#pas-pendant-lawaken`).
        if (!$byAnEffect && $this->restrictions->forbid($game, $card, PassivePermission::ReadyDuringAwakenPhase)) {
            return false;
        }

        $card->setExhausted(false);

        $game->emit(new EmittedEvent(GameEvent::UnitReadied, $controllerIndex, $card->instanceId));

        return true;
    }
}
