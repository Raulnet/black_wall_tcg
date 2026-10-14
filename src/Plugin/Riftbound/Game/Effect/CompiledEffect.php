<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\ResourcePurpose;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **Ce qu'un Chain Item exécute quand il résout** (340.1, 359.3.d) — une suite ordonnée
 * d'instructions, et rien d'autre.
 *
 * <a id="ordre"></a>
 * ## L'ordre est celui de la carte, et il porte du sens
 *
 * 359.3.d : « *execute the game effect of the spell, **from top to bottom** of the rules text* ».
 * Un `sequence` du CardAst s'aplatit donc en plusieurs pas dans l'ordre du texte, jamais en un
 * ensemble — « Discard 2, then draw 2 » (359.3.e.11) ne dit pas la même chose dans l'autre sens.
 *
 * <a id="plat"></a>
 * ## Plat, et pas un arbre
 *
 * Le CardAst est un arbre ; ceci est une liste. Toute la structure conditionnelle du corpus
 * (`conditional`, `shortfall`, `optional`, `for_each`, `unless`…) est **hors périmètre de la
 * tranche**, donc rien à aplatir : `RiftboundEffectCompiler` refuse ces nœuds au lieu de les
 * approximer. Le jour où ils entrent, ils entrent comme structure ici — pas comme un champ
 * `condition` sur `EffectStep`, qui rendrait chaque handler responsable de la logique de la carte.
 */
final readonly class CompiledEffect
{
    /**
     * <a id="adresse"></a>
     * **`$address` dit d'où cet effet vient, et un seul pas s'en sert** — celui de la 391.
     *
     * Une capacité **retardée** est posée par une résolution et lue bien plus tard, sur un plateau
     * relu d'un snapshot : le plateau doit donc pouvoir retrouver le même nœud, et ce qu'il stocke
     * est cette adresse ({@see EffectAddress} `#pourquoi`, ⚖️ n°1 de la task-86). Elle est
     * **optionnelle** parce qu'un appelant interne (le Combat, le Cleanup) fabrique des pas qu'aucun
     * artefact ne porte — et un `delayed` sans adresse LÈVE plutôt que de s'inscrire sans recette.
     *
     * <a id="la-poche"></a>
     * **`$purpose` est la BORNE d'usage de ce que cet effet AJOUTE** (377.2.b, 430.1, task-104),
     * `null` partout ailleurs — ce qui est le cas de tout le corpus sauf six capacités.
     *
     * Elle vit ICI et non sur un `EffectStep`, pour une raison de règle : la borne est écrite sur
     * la **capacité** (« *[Add] 2. Use only to play spells* » est une phrase de la capacité, pas de
     * son instruction), et le compilateur la lit au seul endroit qui tienne l'artefact de la
     * capacité entière. Un champ par pas aurait demandé de la recopier sur chacun.
     *
     * <a id="lusage-a-lacceptation"></a>
     * **`$usesTheTurnOnAcceptance` — 383.3.e.2.a (task-232)** : la capacité est bornée par tour (« *Once each turn* ») et
     * s'ouvre sur un « *you may* » ; son usage s'inscrit au registre du tour quand son contrôleur ACCEPTE, jamais à son
     * départ ni sur un refus (383.3.e.2.b). Comme `$purpose`, c'est une phrase de la CAPACITÉ, donc elle vit ici ; le
     * geste qui accepte (`PlayCard` `#lusage-a-lacceptation`) la lit.
     *
     * @param list<EffectStep> $steps dans l'ordre du texte (`#ordre`)
     */
    public function __construct(
        public array $steps,
        public ?EffectAddress $address = null,
        public ?ResourcePurpose $purpose = null,
        public bool $usesTheTurnOnAcceptance = false,
    ) {
        if ($steps === []) {
            // Un sort sans instruction n'existe pas : le compilateur rend `null` quand il ne sait
            // pas compiler, et un `CompiledEffect` vide serait un troisième état qui résout à vide
            // en prétendant avoir suivi la carte.
            throw new \LogicException('Rule 359.3.d: a compiled effect with no instruction is not an effect.');
        }
    }

    /**
     * **355.5 / 355.8** — les cibles qu'il faudra choisir avant que cet item puisse être finalisé,
     * clefées par le **rang du pas** qui les consommera.
     *
     * <a id="par-rang"></a>
     * **Le rang et pas un identifiant de liaison.** Le CardAst nomme ses cibles (`bindingId`), et
     * s'en servir aurait été tentant ; mais le rang est ce que `EffectExecutor` parcourt déjà, et
     * c'est la seule clef qu'une carte comme `ogn-248-298` — six « Deal 1 to a unit » d'affilée —
     * rend non ambiguë sans que rien n'ait à relire l'artefact au moment de résoudre. Le pas 0 et le
     * pas 3 y demandent la même chose et ne visent pas la même unité.
     *
     * **Une liste vide veut dire « rien à choisir »**, ce qui est le cas de la quasi-totalité du
     * corpus exécutable : la 355.8 ne demande alors aucune décision et le Process of Play enchaîne.
     *
     * <a id="un-pas-garde"></a>
     * **824.1.c (task-180, ⚖️ n°1 en A) — un pas GARDÉ par un seuil n'a de cible à choisir que si
     * le seuil tient**, lu sur `$board` pour le contrôleur `$seatIndex` (`EffectStep`
     * `#garde-par-un-seuil`). Sans plateau, la liste est celle de la carte imprimée — tous les pas
     * gardés compris —, ce qui est la réponse de toute lecture qui ne sait pas encore qui joue.
     *
     * @return array<int, TargetRequirement>
     */
    public function targetRequirements(?Boardgame $board = null, ?int $seatIndex = null): array
    {
        $required = [];

        foreach ($this->steps as $index => $step) {
            if ($board !== null && $seatIndex !== null && !$step->isActiveOn($board, $seatIndex)) {
                continue;
            }

            if ($step->requirement !== null) {
                $required[$index] = $step->requirement;
            }
        }

        // <a id="le-lieu-que-la-suite-exige"></a>
        // 355.16 (task-157) — une clause bornée à la Location d'un rang ANTÉRIEUR contraint ce que
        // ce rang peut désigner (`TargetRequirement` `#le-lieu-que-la-suite-exige`). Dérivé ici, le
        // seul endroit où les deux rangs se voient, plutôt qu'écrit par le compilateur : un second
        // écrivain finirait par ne plus coïncider avec la borne qu'il double.
        foreach ($required as $index => $requirement) {
            // 740.1 (task-164) — ou à son CONTRÔLEUR (`TargetRequirement` `#le-meme-controleur`).
            $rank = $requirement->boundRank();

            if ($rank !== null && $rank < $index && isset($required[$rank]) && $required[$rank]->colocated === null) {
                $required[$rank] = $required[$rank]->withColocated($requirement);
            }
        }

        return $required;
    }

    /** 355.8 — cet effet demande-t-il qu'on choisisse au moins une cible ? */
    public function needsTargets(): bool
    {
        return $this->targetRequirements() !== [];
    }

    /**
     * <a id="only-adds-resources"></a>
     * **337.2 / 430.2 (task-51) — cette capacité N'ADD-t-elle QUE des ressources ?**
     *
     * C'est le prédicat qui décide si `PlayCard::complete()` doit résoudre l'activation
     * **immédiatement**, comme une Unit ou un Gear (`ChainProcess`
     * `#ability-resolvesimmediately`), plutôt que d'ouvrir la fenêtre d'une capacité activée
     * ordinaire (407.4). Il ne teste pas « le premier pas », il teste **tous** : une capacité qui
     * Add PUIS fait autre chose (un `sequence`) doit garder sa fenêtre, sans quoi son second pas
     * résoudrait sans que personne n'ait pu réagir au premier.
     *
     * Un `CompiledEffect` ne contient jamais zéro pas (`#constructeur`), donc ce prédicat ne peut
     * jamais répondre `true` par vacuité.
     */
    public function onlyAddsResources(): bool
    {
        foreach ($this->steps as $step) {
            if ($step->effect !== ExecutableEffect::AddResource) {
                return false;
            }
        }

        return true;
    }

    /**
     * <a id="les-instructions-inertes"></a>
     * **420.3.c / 359.3.e.6 (task-203) — les instructions INERTES que cet effet porte**, à son niveau ou dans
     * la branche d'une condition ({@see InertInstruction} `#la-lecture-litterale`) : ce que
     * `riftbound:effects:coverage` compte et ce que le journal d'une résolution consigne
     * (`detail.inert_instruction`). Vide pour toute carte qui n'en imprime pas.
     *
     * @return list<string>
     */
    public function inertInstructions(): array
    {
        $inert = [];
        $steps = $this->steps;

        while ($steps !== []) {
            $step = array_shift($steps);

            if ($step->effect instanceof InertInstruction) {
                $inert[] = $step->effect->instruction;
            } elseif ($step->effect instanceof ConditionalInstruction) {
                array_push($steps, ...$step->effect->then, ...$step->effect->else);
            }
        }

        return $inert;
    }
}
