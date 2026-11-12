<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Combat;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Cleanup\SpecialCleanup;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Damage\DamagePrevention;
use App\Plugin\Riftbound\Game\Layers\AssignmentKeyword;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Turn\ProcedureReplacements;
use App\Plugin\Riftbound\Game\TurnState;

/**
 * **Les trois Steps of Combat** (règles 465-468) et la fenêtre de la 347 — fonction pure d'un
 * `Boardgame`, comme `Cleanup` et le moteur de tour.
 *
 * <a id="qui-decide"></a>
 * ## Un seul des trois Steps attend quelqu'un
 *
 * | Step | Qui agit | Règle |
 * |---|---|---|
 * | 1 — Combat Showdown | **le joueur qui a le Focus**, jusqu'à ce que tous passent | 347, 348 |
 * | 2 — Combat Damage | personne : « *the following Tasks become Outstanding* » | 467.1 |
 * | 3 — Resolution | personne, idem | 468.2 |
 *
 * C'est ce qui donne son rythme au Combat, et c'est le critère de découpe de la task-02 appliqué
 * tel quel : **un pas se termine là où une fenêtre d'opportunité s'ouvre**. L'ouverture du Combat
 * en est un (elle finit sur une fenêtre), chaque passe de Focus en est un, les dégâts en sont un,
 * la Resolution en est un.
 *
 * <a id="focus"></a>
 * ## Le Focus, et pourquoi il n'est pas la Priority
 *
 * Un Showdown fait circuler le **Focus** (347.2.b), pas la Priority : les deux sont des droits
 * distincts (311) et la 313.2 lie seulement l'un à l'autre — gagner le Focus donne Priority, jamais
 * l'inverse. Ce Process appelle donc `Boardgame::grantFocus()`, qui accorde les deux, et n'a aucune
 * raison de toucher à `grantPriorityTo()`.
 *
 * La 345 dit qui l'ouvre — « *the player who applied Contested status to the Battlefield gains
 * Focus* » — et la 466.2.c.1.a le redit pour un Combat, où c'est l'Attacker : c'est **le même joueur**,
 * puisque la 466.2.c.1 définit l'Attacker par le Contested. Les deux règles ne peuvent pas
 * diverger, ce qui est pourquoi ce fichier n'a qu'un chemin.
 *
 * **466.2.c.1.b — l'autre voie ne touche pas au Focus** : « *If a showdown was already ongoing when
 * the combat opens, the player who has Focus maintains their Focus.* » C'est la promotion de la 323.13
 * (`Cleanup::showdownBecomesCombat()`), qui ne passe pas par ce fichier et n'appelle pas `grantFocus()`.
 *
 * <a id="ecarte"></a>
 * ## Écarté nommément
 *
 * - **466.2.b — les « start of combat effects »** et **468.7.b — « at the end of Combat »** :
 *   aucune carte du corpus n'écoute un événement de ces deux moments-là, et il n'y a pas
 *   d'émetteur pour eux. Même arbitrage que les deux tâches vides du tour (315.2.a.1, 317.1.a).
 *
 * **La 466.2.d n'est PAS écartée** : « *Add items to the Combat Chain if establishing Attacker and
 * Defender has caused Triggered Abilities to become Pending* » a un occupant, `[Disarm]` (831), qui
 * se déclenche sur `gains_attacker_designation` (383.4.e) — crié par la 323.2 au Cleanup qui pose la
 * désignation, pour les deux voies d'ouverture de la 466.1 (task-225, `#t1-focus`) ;
 * - **467.2.c.2 — l'ordre ENTRE unités qui ne portent aucune contrainte** reste libre et suit celui
 *   des unités du plateau — déterministe et arbitraire, exactement comme l'ordre intra-siège des
 *   déclenchements (383.3.d). Ce que Tank contraint est écrit, lui, depuis la task-54 (`#assign`) ;
 * - **467.2.c.5 et 467.2.c.10 — les replacement effects dans l'assignation.** Aucun n'est
 *   compilé, donc elles restent hors périmètre. `Backline` (467.2.c.6 à c.9) est écrit depuis la
 *   task-148 (`#lordre-dassignation`) ;
 * - **468.1.a.2 (3d) — le Recall des Attackers si des Defenders restent.** Écrit, lui : c'est ce
 *   qui distingue un assaut repoussé d'un assaut victorieux, et la 468.3.d en fait la condition du
 *   « No Result » ;
 * - **473.1.b — les restrictions du Final Point.** Un Conquer qui amènerait au Victory Score exige
 *   d'avoir scoré **tous** les battlefields ce tour, sinon le joueur pioche à la place. Écrit,
 *   parce que c'est la seule restriction de la 473 qui s'applique à un Conquer et que l'ignorer
 *   ferait gagner des parties qui ne devraient pas l'être.
 */
final class CombatProcess
{
    /** 708 — « *A Unit "is Mighty" as long as its Might is 5 or greater* ». */
    private const MIGHTY = 5;

    public function __construct(
        private readonly Cleanup $cleanup,
        private readonly UnitMight $might,
        // 467.2.a/b — « *I don't deal combat damage* » (054.1) : la MÊME question que le ciblage et
        // le Move posent, sur un troisième droit ({@see PermissionRestrictions}). Rien n'est
        // stocké, donc une source qui meurt rend sa contribution à l'unité sans qu'aucun chemin
        // n'ait à défaire quoi que ce soit.
        private readonly PermissionRestrictions $restrictions,
        // 438.5 — « *The damage dealt as a result of that assignment will be affected by the Prevent
        // action* » (task-151). `null` : rien n'est prévenu, un plateau monté à la main.
        private readonly ?DamagePrevention $prevention = null,
        // 369.1 / 470.1 (task-195) — le point d'un Conquer remplacé par une pioche ({@see ProcedureReplacements}
        // `#piocher-au-lieu-de-scorer`). `null` : rien ne le remplace.
        private readonly ?ProcedureReplacements $procedures = null,
        // 170.11.a / 190.4 (task-222) — un gear `[Deploy]` à ce Battlefield n'est ni un participant ni un occupant
        // ({@see Battlefield} `#un-gear-n-occupe-rien`). `null` : rien n'est filtré, un plateau monté à la main.
        private readonly ?PrintedCharacteristics $printed = null,
    ) {
    }

    /**
     * Effectue **une** tâche du Combat, et rend ce qu'elle a produit pour la narration du pas.
     *
     * La tâche est un argument **et reste vérifiée**, exactement comme dans
     * `RiftboundTurnEngine::perform()` et pour la même raison : l'appelant a lu l'état, écrit un
     * snapshot, et il revient — le plateau qu'il rend peut ne plus être celui qu'il avait lu.
     *
     * @return array<string, mixed> ce que la tâche a fait, dans le `detail` du pas
     *
     * @throws \LogicException si cette tâche n'est pas celle que le Combat attend
     */
    public function perform(Boardgame $game, CombatTaskId $task): array
    {
        $expected = $this->outstanding($game);
        if ($expected !== $task) {
            throw new \LogicException(sprintf(
                'Rule %s: this Combat expects %s, not "%s".',
                $task->rule(),
                $expected === null ? 'a player to act' : sprintf('"%s"', $expected->value),
                $task->value,
            ));
        }

        return match ($task) {
            CombatTaskId::Open => $this->performOpen($game),
            CombatTaskId::Close => ['scored' => $this->closeShowdown($game)],
            CombatTaskId::Damage => ['damaged' => $this->dealCombatDamage($game)],
            CombatTaskId::Resolve => $this->resolveCombat($game),
        };
    }

    /**
     * 323.12 puis 323.11 — le Battlefield candidat s'ouvre, **en Combat si deux camps y sont**.
     *
     * L'ordre des deux règles est celui du règlement et il décide : la 323.11 exclut explicitement
     * les Battlefields « *without a Combat staged* », donc là où les deux sont possibles, c'est le
     * Combat. 344.1 le redit depuis l'autre bout.
     *
     * @return array<string, mixed>
     */
    private function performOpen(Boardgame $game): array
    {
        $index = $this->stagedBattlefields($game)[0]
            ?? throw new \LogicException('Rule 323.12: nothing is Staged.');

        $asCombat = $game->battlefieldAt($index)->combatIsStaged($this->printed);
        $showdown = $this->open($game, $index, $asCombat);

        return [
            'battlefield' => $game->battlefieldAt($index)->card->cardId,
            'combat' => $asCombat,
            'attacker' => $showdown?->attackerIndex(),
            'defender' => $showdown?->defenderIndex(),
        ];
    }

    /**
     * **466.2 — le Combat s'ouvre** : désignations, Focus à l'Attacker.
     *
     * ```
     * 466.2.c.  2. Establish who is Attacker and who is Defender.
     * 466.2.c.1.   The Attacker is the player whose unit(s) applied the Contested status.
     * 466.2.c.2.   The Defender is the player who did not apply the Contested status.
     * 466.2.c.1.a. If a showdown opens as part of combat, this player gains Focus as the showdown
     *              begins.
     * ```
     *
     * **Le ⚖️ n°1 de la task-06 est ici**, en une ligne : l'Attacker se **lit** sur le Battlefield,
     * il ne se déclare pas. Ce qui rendait ça impossible avant la tranche 1 était que
     * `Battlefield` portait un booléen `contested` au lieu du siège.
     *
     * `null` si le Battlefield n'est plus contesté ou n'a plus deux camps — la 463.2 (« *If Staged
     * Combats stop being Staged before the Steps of Combat are initiated, they are not resolved* »)
     * et le Cleanup entre le staging et l'ouverture rendent ce cas réel.
     *
     * <a id="designations-maintenant"></a>
     * ## Les unités présentes sont désignées MAINTENANT — défaut trouvé par la task-23, tranche 1
     *
     * ```
     * 466.2.c.3.   The attacker and defender gain the Attacker or Defender designation now…
     *              Units at the Contested Battlefield controlled by the Attacker or Defender gain
     *              the Attacker or Defender designation now, as appropriate.
     * 466.2.c.3.a. If a Unit … becomes present at this Battlefield AFTER this moment, it will gain
     *              the … designation during the Cleanup phase following the action…
     * ```
     *
     * **Ce code lisait la `.a` comme si elle couvrait tout le monde**, et le commentaire de la
     * task-06 l'écrivait ainsi : « les désignations des unités appartiennent à la 323.2 ». La 323.2
     * en reste bien le **seul écrivain** — ça, c'était juste, et ça ne change pas — mais rien ne
     * faisait courir de Cleanup entre l'ouverture du Combat et le Damage Step, si bien que les
     * unités entraient dans la 467.2 **sans désignation**.
     *
     * **C'était invisible jusqu'à Assault (807) et Shield (814)**, et c'est ce qui rend le défaut
     * intéressant : personne ne lisait ces marqueurs sauf la 323.2 elle-même, qui les repose au
     * Combat Cleanup de la 468.1. Le résultat était juste **à un moment près** — et la 467.2 dit
     * « *using their current Might* », donc ce moment-là est précisément celui où un attaquant
     * frappe plus fort. Mesuré : sans le correctif, un `[Assault 2]` ne s'appliquait qu'à la
     * **létalité** (le Combat Cleanup a posé la désignation entre-temps) et pas aux dégâts
     * infligés — un attaquant renforcé qui survit et ne tue rien, sans erreur et sans trace.
     *
     * Le correctif est **un Cleanup rendu Outstanding** (319.7 : « *After the status of any number
     * of Game Objects changes for any reason* ») et non un second écrivain : la 323.2 fait le
     * travail, à l'instant où la règle le demande.
     */
    public function open(Boardgame $game, int $battlefieldIndex, bool $asCombat): ?Showdown
    {
        $battlefield = $game->battlefieldAt($battlefieldIndex);
        $contester = $battlefield->contestedBy();

        if ($contester === null) {
            return null;
        }

        $showdown = new Showdown($battlefieldIndex, $asCombat ? CombatStep::Showdown : null);

        if ($asCombat) {
            $defender = CombatOpening::defenderOf($battlefield, $contester, $this->printed);
            if ($defender === null) {
                return null;
            }

            // Seules les **désignations de joueurs** sont posées ici (466.2.c.1/c.2). Celles des
            // UNITÉS appartiennent à la 323.2, qui en est le seul écrivain — mais elles sont dues
            // MAINTENANT (`#designations-maintenant`), d'où le Cleanup rendu Outstanding plus bas.
            $showdown->designate($contester, $defender);
        }

        $game->beginShowdown($showdown);

        // 344 / 466.1 — c'est cette méthode qui décide de la nature de la fenêtre, donc c'est elle qui
        // nomme le fait. **La seconde voie de la 466.1** (la promotion de la 323.13) crie le même par le
        // même émetteur ({@see CombatOpening}) : source, participants et siège sont relus au Battlefield.
        // **Le siège est celui qui CONTESTE** (190.3.a.1) — son acte ouvre la fenêtre, et c'est à
        // lui que la 345 vient de donner le Focus.
        CombatOpening::announce($game, $battlefield, $contester, $asCombat);

        // 345 / 466.2.c.1.a — l'un pour un Showdown, l'autre pour un Combat, et c'est le même siège.
        // **Après `beginShowdown()` et pas avant** : la 313.5 interdit le Focus en Neutral State, et
        // l'état ne cesse d'être Neutral qu'une fois le Showdown posé.
        $game->grantFocus($contester);

        if ($asCombat) {
            // 466.2.c.3 / 319.7 — voir `#designations-maintenant`. Le Cleanup est le seul écrivain
            // des désignations d'unités (323.2) et il n'a rien à faire de plus ici : aucune unité
            // n'a de dégâts, rien n'entre ni ne sort du Board, et le Showdown qui vient de s'ouvrir
            // rend les 323.8-323.13 sans objet.
            $this->cleanup->becomesOutstanding($game, CleanupTrigger::StatusChanged);
        }

        return $showdown;
    }

    /**
     * **347.2 / 348** — le siège qui a le Focus passe. Rend `true` si le Showdown se ferme.
     *
     * ```
     * 347.2.a. If all Players have passed once in sequence, the Showdown ends.
     * 347.2.b. Otherwise, Focus passes to the next Player in Turn Order.
     * ```
     *
     * L'ordre des deux compte : on compte la passe **puis** on regarde si la séquence est complète,
     * sans quoi le dernier joueur à passer ne serait jamais compté.
     */
    public function passFocus(Boardgame $game, int $seatIndex): bool
    {
        $showdown = $game->showdown() ?? throw new \LogicException('Rule 347: no Showdown is in progress.');

        $showdown->passed();

        if (!$showdown->everyoneHasPassed(count($game->players()))) {
            // 347.2.b — au suivant dans l'ordre du tour.
            $game->grantFocus(1 - $seatIndex);

            return false;
        }

        // 348 — « *the Showdown Closes* ». Le Focus tombe **ici**, sur la dernière passe, et pas
        // au pas suivant : tant qu'un siège le détient, `awaitedSeat()` l'attend, et le moteur ne
        // reprendrait jamais la main pour enchaîner sur la 348.1 ou la 348.2.
        $game->grantPriorityTo(null);
        $game->clearFocus();

        return true;
    }

    /**
     * **La tâche que le Combat rend Outstanding**, ou `null` quand il attend un joueur — ou qu'il
     * n'y a rien à faire.
     *
     * <a id="hors-turntaskid"></a>
     * ## Pourquoi ce n'est pas un `TurnTaskId`
     *
     * `TurnTaskId` est « un `case` par **position du tour** », et un Combat n'en est pas une : il
     * court *à l'intérieur* d'une phase, déclenché par un Move, et peut en principe s'ouvrir depuis
     * n'importe où (§58 : « la structure du Combat ne dépend pas de sa source »). Le mettre dans
     * cette enum aurait cassé son invariant — `phase()`, `step()` et `at()` n'auraient su quoi
     * répondre. C'est la même répartition que la Chain, dont les pas (`chain:resolve`,
     * `chain:finalize_ability`) sont déjà des branches à part dans `RiftboundAdvanceSession`.
     *
     * <a id="335"></a>
     * ## L'ordre de lecture est celui de la 335
     *
     * ```
     * 335.   If there are no Outstanding Tasks, no pending Chain Items, no ongoing Showdown or
     *        Combat, and it is the Main Phase, the Turn Player receives priority.
     * 335.1. If there are no Outstanding Tasks, no pending Chain Items, and there is an ongoing
     *        Showdown, the player with Focus receives priority.
     * ```
     *
     * Un Showdown en cours **gèle le tour** : c'est pour ça que `RiftboundTurnEngine::outstanding()`
     * rend `null` tant qu'il y en a un, et que cette méthode est lue avant lui.
     */
    public function outstanding(Boardgame $game): ?CombatTaskId
    {
        $showdown = $game->showdown();

        if ($showdown === null) {
            // 323.11 / 323.12 — un Showdown ou un Combat Staged, en Neutral Open, et un seul
            // Battlefield candidat : aucune alternative, donc aucune décision à demander.
            return $game->turnState() === TurnState::NeutralOpen && count($this->stagedBattlefields($game)) === 1
                ? CombatTaskId::Open
                : null;
        }

        if (!$showdown->everyoneHasPassed(count($game->players()))) {
            // 347 — la fenêtre est ouverte et attend celui qui a le Focus. Sauf pendant les Steps
            // 2 et 3, qui ne sont pas une fenêtre : la 467.1 et la 468.2 en font des Tasks.
            return match ($showdown->step()) {
                CombatStep::Damage => CombatTaskId::Damage,
                CombatStep::Resolution => CombatTaskId::Resolve,
                default => null,
            };
        }

        return match ($showdown->step()) {
            // 348.2 — un Non-Combat Showdown se ferme en établissant le contrôle.
            null => CombatTaskId::Close,
            // 348.1 — un Combat Showdown enchaîne sur les Steps restants.
            CombatStep::Showdown, CombatStep::Damage => CombatTaskId::Damage,
            CombatStep::Resolution => CombatTaskId::Resolve,
        };
    }

    /**
     * **323.11 / 323.12** — les Battlefields où un Showdown ou un Combat est Staged, dans l'ordre du
     * plateau.
     *
     * Un seul candidat → le moteur ouvre sans demander (`outstanding()`). Plusieurs → c'est la
     * Decision Request de la 323.11/323.12, et le Turn Player choisit.
     *
     * **Un Combat Staged compte aussi comme un Showdown Staged** (323.7 s'applique à *chaque*
     * Battlefield contesté), donc `showdownIsStaged()` suffit à énumérer les candidats ; c'est
     * `combatIsStaged()` qui décidera de la nature de ce qui s'ouvre.
     *
     * @return list<int>
     */
    public function stagedBattlefields(Boardgame $game): array
    {
        $staged = [];

        foreach ($game->battlefields() as $index => $battlefield) {
            if ($battlefield->showdownIsStaged($this->printed)) {
                $staged[] = $index;
            }
        }

        return $staged;
    }

    /**
     * **348** — le Showdown se ferme, et les deux branches de la règle divergent ici.
     *
     * ```
     * 348.1. If it is a Combat Showdown, proceed with the remaining steps of Combat.
     * 348.2. If it is a Non-Combat Showdown, do the following: [establish Control, 348.2.a]
     * ```
     *
     * @return list<string> ce que la fermeture a produit, pour la narration du pas
     */
    public function closeShowdown(Boardgame $game): array
    {
        $showdown = $game->showdown() ?? throw new \LogicException('Rule 348: no Showdown is in progress.');

        if ($showdown->isCombat()) {
            // 348.1 / 467 — on passe au Combat Damage Step. Le Showdown est clos, le Combat non.
            $showdown->enterStep(CombatStep::Damage);

            return [];
        }

        // 348.2.a — un seul camp reste, et il ne contrôle pas encore : il établit le contrôle, ce
        // qui est un Conquer (348.2.a.1) sous la garde de la 472.
        $scored = $this->establishControl($game, $showdown->battlefieldIndex);
        $game->endShowdown();
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

        return $scored;
    }

    /**
     * **467 — Step 2, le Combat Damage Step.** Simultané, et il écrit dans `CardInstance::$damage`.
     *
     * ```
     * 467.1.   If both Attacking and Defending units remain at this battlefield, the following
     *          Tasks become Outstanding, in the specified order:
     * 467.2.a. Sum the Might of all Attacking Units.
     * 467.2.b. Sum the Might of all Defending Units.
     * 467.2.c. Starting with the Attacker, each player assigns an amount of damage equal to their
     *          summed Might among the other's Units.
     * 467.2.d. Deal Damage to each unit equal to the amount assigned to it.
     * ```
     *
     * <a id="apres"></a>
     * **Le Cleanup est rendu Outstanding APRÈS l'assignation, jamais pendant**, et c'est la 321 que
     * la task-05 a encodée dans la structure : `Cleanup` ne connaît pas ce fichier, ce fichier
     * appelle le Cleanup une fois son travail fini. C'est aussi ce que la 467.2.c.1.a exige côté
     * règle — « *When all Damage is assigned, it will be Dealt simultaneously* » : tuer une unité au
     * milieu de l'assignation changerait les cibles restantes.
     *
     * **Assigner et infliger sont deux gestes** (467.2.c.1 : « *Assigning Damage is not Dealing
     * Damage* »), et ils sont deux boucles ici. La distinction est observable dès qu'un effet lit
     * les dégâts assignés, et invisible sans — l'écrire en une passe aurait été juste aujourd'hui
     * et faux au premier `Lotus Trap`.
     *
     * @return list<string> les `instanceId` blessés, pour la narration du pas
     */
    public function dealCombatDamage(Boardgame $game): array
    {
        $showdown = $game->showdown() ?? throw new \LogicException('Rule 467: no Combat is in progress.');
        $battlefield = $game->battlefieldAt($showdown->battlefieldIndex);

        $attackers = $showdown->attackerIndex() === null ? [] : $battlefield->unitsOf($showdown->attackerIndex(), $this->printed);
        $defenders = $showdown->defenderIndex() === null ? [] : $battlefield->unitsOf($showdown->defenderIndex(), $this->printed);

        // 467.1 — « *If both … remain* ». Sinon aucun dégât, et on passe directement au Step 3.
        if ($attackers !== [] && $defenders !== []) {
            // 467.2.c — « *Starting with the Attacker* ». L'ordre est sans effet tant que
            // l'assignation est simultanée, et il est suivi parce que la règle le nomme.
            $byAttacker = $this->assign($game, $this->totalMight($game, $attackers), $defenders, $showdown->attackerIndex(), $showdown->battlefieldIndex);
            $byDefender = $this->assign($game, $this->totalMight($game, $defenders), $attackers, $showdown->defenderIndex(), $showdown->battlefieldIndex);
            $assigned = [...$byAttacker, ...$byDefender];

            // task-98 — 467.2.c.4 : l'excédent est noté sur le Showdown parce que son lecteur est
            // à DEUX pas de moteur d'ici — le `conquered` et le `combat_won` du Resolution Step
            // (468) —, et que le Combat Cleanup aura retiré les dégâts des morts entre les deux
            // ({@see Showdown} `#lexcedent`). Il est noté même à **zéro** : « on a assigné sans
            // excéder » n'est pas « personne n'a assigné ».
            $this->recordExcess($showdown, $showdown->attackerIndex(), $byAttacker);
            $this->recordExcess($showdown, $showdown->defenderIndex(), $byDefender);

            // 467.2.d — et seulement maintenant (`#apres`).
            foreach ([[$byAttacker, $showdown->attackerIndex()], [$byDefender, $showdown->defenderIndex()]] as [$pairs, $dealer]) {
                foreach ($pairs as [$unit, $amount]) {
                    // 438.5 — un Prevent Value de l'unité s'applique ; une fenêtre « *spell and
                    // ability damage* » non (418.6 : c'est un dégât de COMBAT). Zéro n'est pas un
                    // dégât (438.4).
                    $dealt = $this->prevention?->passing($game, $unit, $amount, false) ?? $amount;

                    if ($dealt > 0) {
                        // 142.4.c (task-193) — le siège qui assigne a marqué ces dégâts (`CardInstance` `#marque-par`).
                        $unit->markDamage($dealt, $dealer);
                        // 418 (task-157) — `GameEvent` `#des-degats-infliges`, le siège qui assigne.
                        $game->emit(new EmittedEvent(GameEvent::DamageDealt, $dealer ?? $unit->controllerIndex(), $unit->instanceId));
                    }
                }
            }
        }

        // 467.3 — « *Skip the FEPR process and cancel any outstanding tasks. Proceed to the
        // Resolution Step.* » Aucune fenêtre ne s'ouvre ici, ce qui est pourquoi le pas suivant
        // enchaîne sans attendre personne.
        $showdown->enterStep(CombatStep::Resolution);

        return array_map(static fn (array $pair): string => $pair[0]->instanceId, $assigned ?? []);
    }

    /**
     * **467.2.c.4 — la somme des excédents d'un siège**, notée sur le Showdown (`#lexcedent-est-rendu`).
     *
     * Un siège que la 466.2.c n'a pas désigné n'a rien assigné : rien n'est noté, et la clef reste
     * ABSENTE plutôt que posée à zéro.
     *
     * @param list<array{0: CardInstance, 1: int, 2: int}> $assigned
     */
    private function recordExcess(Showdown $showdown, ?int $seatIndex, array $assigned): void
    {
        if ($seatIndex === null) {
            return;
        }

        $excess = 0;
        foreach ($assigned as [, , $over]) {
            $excess += $over;
        }

        $showdown->recordExcessAssigned($seatIndex, $excess);
    }

    /**
     * **468 — Step 3, le Resolution Step**, dans l'ordre des quatre tâches du règlement.
     *
     * ```
     * 468.1.     1. Perform a Combat Cleanup. [3c Heal all Units, 3d Recall Attackers if Defenders remain]
     * 468.3.     1. Determine Combat Result
     * 468.5.     1. …the player with Units remaining here Establishes Control…
     * 468.5.d.      Establishing Control results in a Conquer if that player has not yet scored…
     * 468.7.     1. Combat ends. [remove designations]
     * ```
     *
     * @return array{recalled: list<string>, scored: list<string>}
     */
    public function resolveCombat(Boardgame $game): array
    {
        $showdown = $game->showdown() ?? throw new \LogicException('Rule 468: no Combat is in progress.');
        $index = $showdown->battlefieldIndex;

        // 468.1 / 324 — le Combat Cleanup, avec ses DEUX insertions : 3c (Heal) et 3d (le Recall
        // des attaquants repoussés). Les deux vivent dans `Cleanup`, à leur place dans la
        // numérotation de la 323 — et cette place décide de l'issue (`Cleanup` `#apres-le-kill`).
        $report = $this->cleanup->invokeSpecial($game, SpecialCleanup::Combat);
        $recalled = $report->recalled;

        // 468.3 — le Combat Result, et il se crie AVANT la 468.5 parce que le règlement l'ordonne
        // ainsi (`GameEvent::CombatWon`). Le « No Result » de la 468.3.d ne crie rien.
        $this->announceCombatResult($game, $showdown, $recalled !== []);

        // 468.5 — le contrôle, qui se lit des unités restantes comme le résultat, donc APRÈS le
        // Cleanup qui a tué et rappelé.
        $scored = $this->establishControl($game, $index);

        // 468.7 — le Combat se termine, et le fait se crie AVANT que les désignations tombent
        // (468.7.a) : la 468.7 est l'étape, la 468.7.a sa première ligne.
        $this->announceCombatEnd($game, $index);

        // 468.7.a — les désignations tombent.
        $this->clearDesignations($game);
        // 468.7.c (task-159) — « *All "this combat" effects expire simultaneously* »
        // (`EffectDuration` `#this-combat`).
        $game->expireActiveEffects(EffectDuration::ThisCombat);
        $game->endShowdown();
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

        return ['recalled' => $recalled, 'scored' => $scored];
    }

    /**
     * **468.3 — le Combat Result**, et le cri que la 383 fait écouter (`GameEvent::CombatWon`).
     *
     * ```
     * 468.3.a. A Player has won a combat if they received either the attacker or defender
     *          designation and are the only Player that has units remaining at this battlefield
     *          during this step.
     * 468.3.d. There is "No Result" if units were recalled during step 3d of the Combat Cleanup,
     *          if both Players have units present during this task, or if neither player has
     *          units present during this task.
     * ```
     *
     * <a id="la-designation-se-lit-sur-le-showdown"></a>
     * **La désignation est lue sur le `Showdown` et jamais sur les unités**, et c'est ce qui
     * distingue cette méthode d'`establishControl()`. Le camp perdant n'a plus d'unité au
     * Battlefield — c'est même la définition de sa défaite —, donc il ne reste aucun marqueur à
     * lire de son côté ; le `Showdown` porte les deux désignations de **joueurs** depuis
     * `open()` (466.2.c.1) et jusqu'à la 468.7, ce qui est exactement l'intervalle où la 468.3 les
     * demande. C'est la même raison qui a fait stocker le Showdown au schéma 1.13.
     *
     * **Le RECALL est vérifié en premier** parce que c'est la cause de « No Result » qu'on oublie :
     * la 468.3.d la nomme avant les deux symétriques, et un assaut repoussé laisse bel et bien un
     * seul camp debout — donc les deux autres tests le déclareraient vainqueur.
     *
     * **`combat_lost` (468.3.b) n'est pas crié**, et c'est écrit là où on le chercherait : aucune
     * capacité du corpus ne l'écoute, donc l'émettre produirait un fait que rien n'entend et un
     * `case` de plus dans deux vocabulaires fermés. La 468.3.b est le complément exact de la
     * condition ci-dessous ; elle est calculée de fait, simplement pas publiée.
     */
    private function announceCombatResult(Boardgame $game, Showdown $showdown, bool $recalled): void
    {
        // 468.3.d — première cause de « No Result », et la moins visible des trois.
        if ($recalled) {
            return;
        }

        $battlefield = $game->battlefieldAt($showdown->battlefieldIndex);
        $occupants = $battlefield->occupyingSeats($this->printed);

        // 468.3.d — les deux autres : les deux camps présents, ou aucun.
        if (count($occupants) !== 1) {
            return;
        }

        $winner = $occupants[0];

        // 468.3.a — « *they received either the attacker or defender designation* ».
        if ($showdown->designationOf($winner) === null) {
            return;
        }

        $game->emit(new EmittedEvent(
            GameEvent::CombatWon,
            $winner,
            $battlefield->card->instanceId,
            $this->instanceIdsOf($battlefield->unitsOf($winner, $this->printed)),
            // task-98 — « *you assigned* » compare au siège du fait, et c'est lui qui a gagné
            // (`#lexcedent-est-rendu`).
            $this->excessFacts($showdown, $winner),
        ));
    }

    /**
     * **468.7 — le Combat se termine**, et le cri que « *a combat that I was in* » écoute.
     *
     * ```
     * 468.7. 1. Combat ends.
     * ```
     *
     * <a id="un-cri-par-camp"></a>
     * ## UN cri par SIÈGE encore présent, et ce n'est pas le fait qui arrive deux fois
     *
     * `combat_won` (468.3) et `conquered` (471.1) crient pour **un** siège parce que gagner et
     * conquérir sont des faits d'un seul joueur. Un Combat, lui, est défini par la 463 comme
     * opposant « *units controlled by two opposing players* » : « *le Combat s'est terminé* »
     * arrive donc **aux deux**, et une unité du camp défenseur « *was in* » ce Combat autant qu'une
     * du camp attaquant.
     *
     * Un cri unique ne servirait qu'un seul d'entre eux : le détecteur exige que le fait soit
     * arrivé **au contrôleur** de la capacité (383, `RiftboundTriggerDetector::matches()`), donc le
     * siège d'en face n'entendrait rien. Chaque cri porte les unités de **son** siège en
     * participants, de sorte qu'une unité entende exactement une fois — celle de son propre camp,
     * où elle figure, jamais celle de l'autre, dont le siège ne correspond pas.
     *
     * **La SOURCE reste le carton du Battlefield** dans les deux cris (107.2), la forme de
     * `combat_won` : c'est la localité du fait, et c'est ce qui laisserait un « here » l'entendre.
     *
     * **Une unité MORTE dans ce Combat n'y est plus**, et ce n'est pas un oubli : le Combat Cleanup
     * (468.1) l'a envoyée au Trash deux appels plus haut, donc sa capacité n'est plus active sur le
     * Board et le look-back de la 808.1.d.3 est réservé à `permanent_killed`
     * (`GameEvent::CombatEnded` `#une-unite-morte-ny-est-plus`).
     */
    private function announceCombatEnd(Boardgame $game, int $battlefieldIndex): void
    {
        $battlefield = $game->battlefieldAt($battlefieldIndex);

        foreach ($battlefield->occupyingSeats($this->printed) as $seatIndex) {
            $game->emit(new EmittedEvent(
                GameEvent::CombatEnded,
                $seatIndex,
                $battlefield->card->instanceId,
                $this->instanceIdsOf($battlefield->unitsOf($seatIndex, $this->printed)),
            ));
        }
    }

    /**
     * **468.5 / 348.2.a — établir le contrôle**, et le Conquer qui en découle (468.5.d, 471.1).
     *
     * ```
     * 468.5.   If no Showdown or Combat is staged at this location, the player with Units remaining
     *          here Establishes Control if they didn't already control this Battlefield.
     * 468.5.a. Clear the Contested Status.
     * 468.5.b. If there are no Units remaining here … the Battlefield becomes Uncontrolled.
     * 468.5.d. Establishing Control results in a Conquer if that player has not yet scored this
     *          Battlefield this turn.
     * ```
     *
     * **Le « if they didn't already control » n'est pas une optimisation** : sans lui, un défenseur
     * qui repousse un assaut sur SON battlefield le « conquerrait » et marquerait un point, alors
     * qu'il n'a rien pris. La 471.1 le dit de son côté — un Conquer est *gagner* le contrôle.
     *
     * @return list<string> les `cardId` des Battlefields qui ont scoré
     */
    private function establishControl(Boardgame $game, int $battlefieldIndex): array
    {
        $battlefield = $game->battlefieldAt($battlefieldIndex);
        $occupants = $battlefield->occupyingSeats($this->printed);

        // 468.5.a — le statut tombe dans tous les cas.
        $battlefield->clearContested();

        if (count($occupants) !== 1) {
            // 468.5.b — personne, ou les deux : dans le premier cas le Battlefield redevient
            // Uncontrolled, dans le second la 468.3.d a rendu « No Result » et rien ne change.
            if ($occupants === []) {
                $battlefield->setController(null);
            }

            return [];
        }

        $winner = $occupants[0];
        if ($battlefield->controllerIndex() === $winner) {
            return [];
        }

        // 170.11.c — « *unoccupied and uncontrolled* » : le contrôleur d'AVANT est lu ici, une
        // ligne avant qu'il ne change, parce que c'est le seul instant où il existe encore
        // (`#un-lieu-ouvert`).
        $priorController = $battlefield->controllerIndex();

        $battlefield->setController($winner);

        return $this->conquer($game, $battlefieldIndex, $winner, $priorController);
    }

    /**
     * **471.1 / 472 / 473 — le Conquer**, la seconde source de points de ce moteur.
     *
     * ```
     * 471.1.     Conquer: A player gains Control of a Battlefield they did not yet Score this turn.
     * 472.       A player may only Score, from either method, once per Battlefield per turn.
     * 473.1.b.   When a player tries to Gain a Point through a Conquer, and their current Point
     *            Total is 1 point from the Victory Score … [473.1.b.1]
     * 473.1.b.1. If the player has Scored every Battlefield this turn, that player Gains the Final
     *            Point. If … not, that player draws a card instead.
     * ```
     *
     * **La 473.1.b est la seule restriction de la 473 qui morde ici**, et elle mord dans un sens
     * précis : elle borne le *dernier* point, pas les autres, et seulement pour un Conquer —
     * 473.1.a.1 exempte explicitement le Hold. Sans elle, une partie se gagnerait sur un Conquer
     * unique là où le règlement demande d'avoir tout pris.
     *
     * **La pioche de remplacement n'est pas écrite** : elle demande `TurnDraw`, que ce fichier ne
     * connaît pas et qui emporte un Burn Out (432). Ce qui manque est un collaborateur, pas une
     * règle — le point est correctement refusé, seule sa compensation manque, et elle est nommée
     * ici plutôt que silencieuse.
     *
     * <a id="deux-refus-et-un-seul-fait"></a>
     * ## Les DEUX refus de cette méthode ne portent pas sur la même chose, et le cri le montre
     *
     * | Refus | Ce qu'il borne | Le Conquer a-t-il eu lieu ? |
     * |---|---|---|
     * | 472 / 471.1 — déjà scoré ce tour | le **fait** : la 471.1 définit un Conquer comme « *gains Control of a Battlefield they did not yet Score this turn* » | **non** — rien n'est crié |
     * | 473.1.b — le Final Point | le **point** : « *tries to **Gain a Point** through a Conquer* » | **oui** — le cri part |
     *
     * C'est la lecture littérale des deux règles, et c'est la seule qui ne fasse pas dépendre un
     * déclenchement du **score** de son contrôleur : « *When I conquer, draw 1* » piocherait
     * autrement selon que son joueur est à un point de la victoire ou non, ce que rien n'écrit.
     * Le contrôle, lui, est déjà établi quand on arrive ici — `establishControl()` a posé le
     * contrôleur —, donc le fait de la 471.1 est accompli dans les deux branches.
     *
     * @return list<string>
     */
    private function conquer(
        Boardgame $game,
        int $battlefieldIndex,
        int $seatIndex,
        ?int $priorController,
    ): array {
        // 472 / 471.1 — « a Battlefield they did not yet Score this turn ». C'est la DÉFINITION du
        // Conquer et non une garde de point : reprendre un Battlefield déjà scoré ce tour n'est pas
        // un Conquer, donc rien n'a lieu et rien n'est crié (`#deux-refus-et-un-seul-fait`).
        if ($game->hasScoredThisTurn($battlefieldIndex)) {
            return [];
        }

        $player = $game->player($seatIndex);
        $battlefield = $game->battlefieldAt($battlefieldIndex);

        $finalPointRefused = $this->finalPointRefused($game, $seatIndex);
        $scoringForbidden = $this->scoringForbidden($game, $battlefieldIndex, $seatIndex);

        if (!$finalPointRefused && !$scoringForbidden
            && $this->procedures?->drawsInsteadOfScoring($game, $seatIndex) !== true
        ) {
            $player->addPoints(1);
        }

        $game->markScoredThisTurn($battlefieldIndex);

        // 471.1 — le Conquer a eu lieu, quel que soit le sort du point. La source est le
        // Battlefield (la localité, pour « *here* ») et les participants sont les unités du
        // vainqueur qui y restent (468.3.c) — `EmittedEvent` `#participants`.
        $game->emit(new EmittedEvent(
            GameEvent::Conquered,
            $seatIndex,
            $battlefield->card->instanceId,
            $this->instanceIdsOf($battlefield->unitsOf($seatIndex, $this->printed)),
            $this->conquerFacts($game, $battlefield, $seatIndex, $priorController),
        ));

        return $finalPointRefused || $scoringForbidden ? [] : [$battlefield->card->cardId];
    }

    /**
     * <a id="lexcedent-du-siege"></a>
     * **467.2.c.4 — ce que ce siège a assigné au-delà du létal**, ou une table VIDE quand il n'a
     * rien assigné du tout (467.1 : le Damage Step est sauté si un seul camp reste).
     *
     * « *you assigned* » compare au siège du fait : le vainqueur d'un Combat pour la 468.3, le
     * conquérant pour la 471.1.
     */
    private function excessFacts(?Showdown $showdown, int $seatIndex): EventFacts
    {
        $excess = $showdown?->excessAssignedBy($seatIndex);

        return $excess === null
            ? EventFacts::none()
            : EventFacts::none()->with(EventFact::ExcessDamage, $excess);
    }

    /**
     * <a id="un-lieu-ouvert"></a>
     * **Les TROIS circonstances d'un Conquer** (task-98, ⚖️ n°5), posées au site du cri parce que
     * c'est le dernier instant où elles sont toutes vraies — la 468.7.a retire les désignations
     * juste après, et le Cleanup (323.2, 323.5) efface le reste avant que le détecteur ne regarde.
     *
     * | Clef | Règle | Ce qu'elle lit |
     * |---|---|---|
     * | `after_attack` | 466.2.c | le siège qui conquiert portait la désignation **Attaquant** |
     * | `open_battlefield` | 170.11.c | le lieu était **inoccupé et non contrôlé** avant le Move qui l'a pris |
     * | `mighty_participants` | 708 | combien de ses unités présentes sont **Mighty** (Might ≥ 5) |
     *
     * **`after_attack` est ABSENTE hors d'un Combat**, et c'est la lettre : un Conquer sur un lieu
     * vide (471.1) n'a ni attaquant ni défenseur, donc « après une attaque » n'y a pas de réponse —
     * `false` en fabriquerait une. Dans un Combat elle est posée dans les deux sens : un défenseur
     * qui repousse et prend le lieu a **mesuré** `false`.
     *
     * **`open_battlefield` se lit sur DEUX faits et non un** : le contrôleur d'avant
     * (`$priorController`, lu une ligne avant qu'il ne change) et le fait que le Showdown ne soit
     * **pas** un Combat. Le second porte l'« inoccupé » : la 464 fait d'un Combat une opposition
     * entre les unités de deux joueurs, donc un Combat prouve que le lieu était occupé. Le lire
     * après coup sur le plateau aurait été faux dans les deux sens — l'unité qui conquiert y est
     * déjà, et les unités qu'elle a chassées n'y sont plus.
     *
     * **`mighty_participants` est un COMPTE et pas un booléen** : « *with one or more [Mighty]
     * units* » se lit `>= 1`, et une carte qui dirait « *two or more* » n'aurait rien à ajouter au
     * vocabulaire. La Might est celle que le résolveur rend **à cet instant** (142.4.b), donc
     * renforts et compteurs compris.
     */
    private function conquerFacts(
        Boardgame $game,
        Battlefield $battlefield,
        int $seatIndex,
        ?int $priorController,
    ): EventFacts {
        $showdown = $game->showdown();
        $facts = $this->excessFacts($showdown, $seatIndex);

        if ($showdown?->isCombat() === true) {
            $facts = $facts->with(EventFact::AfterAttack, $showdown->attackerIndex() === $seatIndex);
        }

        $facts = $facts->with(
            EventFact::OpenBattlefield,
            $priorController === null && $showdown?->isCombat() !== true,
        );
        // 170.11.b (task-214) — « *that was uncontrolled* » : le contrôleur d'avant, lu une ligne avant qu'il change.
        $facts = $facts->with(EventFact::WasUncontrolled, $priorController === null);

        $mighty = 0;
        foreach ($battlefield->unitsOf($seatIndex, $this->printed) as $unit) {
            // 708 — « *as long as its Might is 5 or greater* ».
            if (($this->might->of($game, $unit) ?? 0) >= self::MIGHTY) {
                ++$mighty;
            }
        }

        return $facts->with(EventFact::MightyParticipants, $mighty);
    }

    /**
     * Les `instanceId` d'une garnison, pour les **participants** d'un fait de joueur (468.3.c).
     *
     * Lus à l'instant du fait et jamais dérivés plus tard : le détecteur tourne en fin de pas,
     * donc après le Cleanup, et une unité morte entre les deux ne serait plus là alors qu'elle a
     * bel et bien conquis (`EmittedEvent` `#participants`, option C du ⚖️ n°1).
     *
     * @param list<CardInstance> $units
     *
     * @return list<string>
     */
    private function instanceIdsOf(array $units): array
    {
        return array_map(
            static fn (CardInstance $unit): string => $unit->instanceId,
            $units,
        );
    }

    /**
     * <a id="un-conquer-qui-marque"></a>
     * **Un Conquer de CE siège sur CE Battlefield lui gagnerait-il un point, sur ce plateau ?** — la condition même de
     * {@see self::conquer()}, lue sans rien conquérir : le Battlefield n'est pas déjà scoré ce tour (472 / 471.1), le
     * Final Point n'est pas refusé (473.1.b), aucun Score n'est interdit (054.1 / 473.1), rien ne le remplace par une
     * pioche. Le balayage terminal (portes 1 et 2, E3/3.5.1 et 3.5.2, `TerminalSweep#le-but`) la lit pour restreindre
     * son but au lieu qui peut scorer, au lieu de la recalculer. Aucun effet de bord.
     */
    public function conquerWouldScore(Boardgame $game, int $battlefieldIndex, int $seatIndex): bool
    {
        return !$game->hasScoredThisTurn($battlefieldIndex)
            && !$this->finalPointRefused($game, $seatIndex)
            && !$this->scoringForbidden($game, $battlefieldIndex, $seatIndex)
            && $this->procedures?->drawsInsteadOfScoring($game, $seatIndex) !== true;
    }

    /**
     * 473.1.b — le Final Point d'un Conquer exige d'avoir scoré TOUS les battlefields ce tour ; 194.3.a — contre le
     * Victory Score COURANT (`Cleanup::victoryScore()`, task-159).
     */
    private function finalPointRefused(Boardgame $game, int $seatIndex): bool
    {
        return $game->player($seatIndex)->points() + 1 >= $this->cleanup->victoryScore($game)
            && !$this->hasScoredEveryBattlefield($game);
    }

    /**
     * 054.1 / 473.1 (task-166) — « *opponents can't score points* » : le Gain est retiré, le Conquer a lieu et crie
     * quand même (383.4.c.2.c, {@see PassivePermission} `#ne-pas-marquer`).
     */
    private function scoringForbidden(Boardgame $game, int $battlefieldIndex, int $seatIndex): bool
    {
        return $this->restrictions->forbidsSeat($game, $seatIndex, PassivePermission::ScorePoints, $battlefieldIndex);
    }

    /** 473.1.b.1 — « *If the player has Scored every Battlefield this turn* ». */
    private function hasScoredEveryBattlefield(Boardgame $game): bool
    {
        foreach (array_keys($game->battlefields()) as $index) {
            if (!$game->hasScoredThisTurn($index)) {
                return false;
            }
        }

        return true;
    }

    /**
     * 468.7.a — « *Remove Attacker and Defender Designation from all Units and Players.* »
     *
     * Le seul retrait **en bloc**, et il est ici plutôt qu'en 323.2 parce qu'il ne constate rien :
     * la 323.2 entretient les désignations *pendant* un Combat (323.2.a à 323.2.c), celle-ci les
     * efface **parce que le Combat se termine**. Balayer toutes les zones et pas seulement le
     * Battlefield : une unité désignée peut être morte (elle est au Trash) ou avoir été rappelée à
     * sa Base par la 3d, et « *from all Units* » ne fait pas d'exception.
     */
    private function clearDesignations(Boardgame $game): void
    {
        foreach ($game->allZones() as $zone) {
            foreach ($zone->cards() as $card) {
                $card->removeStatusMarker(Showdown::ATTACKER);
                $card->removeStatusMarker(Showdown::DEFENDER);
            }
        }
    }

    /**
     * 467.2.a / 467.2.b — la somme des Might d'un camp.
     *
     * Une unité dont le corpus ne donne pas le Might compte pour **zéro** et non pour rien : la
     * 143.2.c traite un Might négatif comme 0 « *when summing Might to be assigned as damage in the
     * Combat Damage Step* », et une unité sans Might connu est le même cas de figure — elle est
     * présente, elle ne frappe pas.
     *
     * **Le `max(0, …)` est redondant depuis la task-23 et il reste** : le résolveur borne déjà sa
     * réponse (`LayersResolver` `#jamais-negative`), et cette ligne lit la même 143.2.c par son
     * autre bout — celui du `null`, qui n'est pas un Might négatif mais une unité que le corpus ne
     * décrit pas. Les deux disent la même chose et se justifient séparément.
     *
     * <a id="stun-ne-compte-pas"></a>
     * ## Une unité Stunned ne contribue RIEN, et sa Might reste entière (424.1.b/c)
     *
     * ```
     * 424.1.b. A Stunned Unit does not contribute its might to damage in the combat damage step.
     * 424.1.c. A Stunned Unit must still have damage applied to it equal to, or greater than, its
     *          full might value to be killed.
     * ```
     *
     * **Le refus est ICI et pas dans le résolveur**, et les deux sous-règles ne laissent aucune
     * autre place : la 424.1.b retire une contribution à une **somme**, la 424.1.c garde la valeur
     * « *full* » pour mourir. Un `LayersResolver` qui rendrait 0 pour une unité Stunned la ferait
     * mourir au premier dégât — le sens exactement opposé à celui de la seconde. Le résolveur ne
     * bouge donc **pas d'une ligne** : la `might` servie à l'écran reste entière, et c'est ce
     * total-ci qui l'ignore.
     *
     * **Les deux camps sont dans le même cas**, et c'est écrit ainsi parce que la règle ne les
     * distingue pas : « *a Stunned Unit* », sans un mot sur l'attaque ou la défense. Cette méthode
     * répond pour la 467.2.a comme pour la 467.2.b, donc une unité Stunned qui **défend** n'ajoute
     * rien non plus — elle reste en revanche une cible d'assignation ordinaire de la 467.2.c, à sa
     * Might pleine, que `#assign` lit par le même `UnitMight`.
     *
     * **Le `continue` plutôt qu'un `+= 0`** : ce que la règle retire est la contribution, pas la
     * valeur. Lire la Might puis la jeter aurait rendu la même somme et laissé croire, au lecteur
     * suivant, que la 424 est une arithmétique de la 479.
     *
     * <a id="je-ne-frappe-pas"></a>
     * ## « *I don't deal combat damage* » est le MÊME retrait, écrit par une carte (054.1)
     *
     * `Galio, Indefatigable` (unl-171-219) porte une passive qui retire à sa propre source le droit
     * de la 467.2.a ({@see PassivePermission} `#ce-quun-lecteur-promet`), et ce site est le seul où
     * la question se pose : c'est ici que la contribution d'une unité entre dans une **somme**.
     * Elle est lue **après** le Stun et jamais à sa place — deux règles distinctes qui produisent
     * le même `continue`, et les confondre ferait tomber l'une avec l'autre le jour où une carte
     * n'écrirait que l'une des deux.
     *
     * **Ce que la 424.1.c dit du Stun vaut ici sans une ligne** : la Might servie à l'écran reste
     * entière, `#assign` continue de la lire par le même `UnitMight`, donc Galio meurt à sa Might
     * pleine sans jamais rien apporter à la somme de son camp.
     *
     * @param list<CardInstance> $units
     */
    private function totalMight(Boardgame $game, array $units): int
    {
        $total = 0;
        foreach ($units as $unit) {
            // 424.1.b — voir `#stun-ne-compte-pas`.
            if ($unit->isStunned()) {
                continue;
            }

            // 054.1 / 467.2.a — voir `#je-ne-frappe-pas`, le jumeau exact de la ligne au-dessus.
            if ($this->restrictions->forbid($game, $unit, PassivePermission::DealCombatDamage)) {
                continue;
            }

            $total += max(0, $this->might->of($game, $unit) ?? 0);
        }

        return $total;
    }

    /**
     * <a id="assign"></a>
     * 467.2.c.3 / 467.2.c.4 — répartir `$amount` de dégâts sur `$targets`, **de quoi être létal et
     * pas plus**, une unité à la fois.
     *
     * ```
     * 467.2.c.3. Units must have lethal damage assigned to them in full before damage is assigned
     *            to a different Unit.
     * 467.2.c.4. Units cannot have more damage assigned to them than the minimum required to
     *            constitute lethal damage unless no further units remain.
     * ```
     *
     * Les deux ensemble décrivent un algorithme et pas une préférence : on remplit une unité
     * jusqu'au létal, puis on passe à la suivante, et le reliquat va sur la dernière quand il n'y a
     * plus personne. L'**ordre** entre unités qui ne portent aucune contrainte, lui, reste libre ici
     * (`#ecarte`, 467.2.c.2) ; celui que Tank et Backline imposent est posé par `inAssignmentOrder()` avant la boucle.
     *
     * <a id="lexcedent-est-rendu"></a>
     * **Le RELIQUAT est rendu au lieu d'être jeté** (task-98, ⚖️ n°3) : `467.2.c.4` borne
     * l'assignation au minimum létal « *unless no further units remain* », donc tout ce qui passe
     * au-delà sur la dernière cible **est** l'excédent que « *if you assigned 3 or more excess
     * damage* » interroge. Il est calculé ici et nulle part ailleurs : le `needed` de chaque cible
     * est déjà sous la main, et le recalculer plus tard le ferait sur un plateau où le Combat
     * Cleanup a retiré les dégâts des morts (323.4).
     *
     * @param list<CardInstance> $targets
     *
     * @return list<array{0: CardInstance, 1: int, 2: int}> la cible, ce qui lui est assigné, et
     *                                                      ce que cette assignation met AU-DELÀ
     *                                                      du létal (467.2.c.4)
     */
    private function assign(
        Boardgame $game,
        int $amount,
        array $targets,
        ?int $dealer = null,
        ?int $battlefieldIndex = null,
    ): array {
        $targets = $this->inAssignmentOrder($game, $targets, $dealer, $battlefieldIndex);
        $assigned = [];

        foreach ($targets as $position => $target) {
            if ($amount <= 0) {
                break;
            }

            // 142.4.b — le létal est « non-zero and >= Might », donc il en faut au moins 1 même
            // face à une unité à 0 Might, et il en faut d'autant moins qu'elle est déjà blessée.
            // 438.5.a (task-151) — et la Prevent Value suivie sur elle s'y ajoute.
            $needed = $this->lethalAssignment($game, $target, $dealer);
            $last = $position === count($targets) - 1;

            // 467.2.c.4 — pas plus que le minimum létal… « *unless no further units remain* ».
            $give = $last ? $amount : min($amount, $needed);

            $assigned[] = [$target, $give, max(0, $give - $needed)];
            $amount -= $give;
        }

        return $assigned;
    }

    /**
     * <a id="le-letal-assigne"></a>
     * **467.2.c.5 — le minimum létal à ASSIGNER, les Replacements de dégâts appliqués à l'assignation.**
     *
     * Ce qui reste à marquer est la 142.4.b (« *non-zero* », d'où au moins 1) ; une passive du siège qui
     * assigne qui rend létal tout dégât qu'il marque le ramène à 1 (142.4.c, `Elder Dragon`, `UnitMight`
     * `#tout-degat-suffit`). Les Replacements de l'unité s'appliquent à l'assignation (467.2.c.5), Prevent
     * d'abord (`DamagePrevention` `#doubler`) : il faut assigner la Prevent Value (438.5.a), plus de quoi
     * atteindre le reste une fois doublé (467.2.c.4.a — « *the minimum applied value* »).
     */
    private function lethalAssignment(Boardgame $game, CardInstance $target, ?int $dealer): int
    {
        $remaining = max(1, ($this->might->of($game, $target) ?? 0) - $target->damage());

        if ($dealer !== null && $this->might->killedByAnyDamageOf($game, $target, $dealer)) {
            $remaining = 1;
        }

        $factor = $this->prevention?->doublingFactorOn($game, $target) ?? 1;

        return intdiv($remaining + $factor - 1, $factor) + ($this->prevention?->valueOn($game, $target) ?? 0);
    }

    /**
     * **815.1.b / 826.3 / 467.2.c.6 — Tank d'ABORD, Backline en DERNIER**, dans un ordre stable sinon.
     *
     * ```
     * 826.4.b.  … Units with Backline are invalid assignments until all units without Backline
     *           have lethal damage assigned to them.
     * 467.2.c.6. … That player must assign combat damage first to the unit with Tank, then to the
     *           unit with no abilities, then to the unit with Backline.
     * 467.2.c.8. … the assigning player chooses only one of those abilities to apply …
     * ```
     *
     * <a id="lordre-dassignation"></a>
     * ## Trois rangs, et une unité qui porte les DEUX mots-clefs se range sous Tank
     *
     * Backline (826, task-148) est le jumeau inversé de Tank : la même partition, un troisième
     * groupe en queue. Une unité à Tank ET Backline ne peut pas satisfaire les deux (467.2.c.8) et
     * le joueur qui assigne CHOISIT lequel s'applique ; ce moteur n'a aucune question
     * d'assignation — l'assignation est un pas du moteur, jamais un geste —, donc le choix est une
     * CONVENTION nommée : Tank, le premier rang. Zéro occupant au corpus (aucune carte n'accorde
     * Tank à une Backline qui s'y trouve). Aucun `RefusalCode` n'existe pour une assignation qui
     * sauterait un rang, et pour la même raison : personne ne l'envoie.
     *
     * ```
     * 815.1.b.   [Tank] is functionally short for "I must be assigned lethal damage before any
     *            other unit with the same controller as me that does not have [Tank]."
     * 815.1.c.2. If more than one unit with Tank is present with the same controller in Combat,
     *            damage may be assigned to any of them. Units without Tank are invalid assignments
     *            until all units with Tank have lethal damage assigned to them.
     * ```
     *
     * <a id="pourquoi-une-partition"></a>
     * ## Une partition STABLE, jamais un tri qui départagerait les Tanks entre eux
     *
     * La 815.1.c.2 laisse le contrôleur assigner « *to any of them* » entre plusieurs porteurs de
     * Tank — ce n'est PAS un ordre imposé, c'est une absence de contrainte, exactement comme
     * `#ecarte` le dit déjà des unités qui n'en portent aucune. Trier les Tanks entre eux inventerait
     * donc une règle ; la partition garde l'ordre du plateau à l'intérieur de chaque groupe, ce qui
     * revient au comportement d'avant la task-54 dès que `$targets` n'a qu'une seule sorte d'unité.
     *
     * <a id="pourquoi-pas-un-filtre"></a>
     * ## Elle épuise le budget sur les Tanks avant que le reste ne soit atteignable — 815.1.c.2
     *
     * « *Units without Tank are invalid assignments until all units with Tank have lethal damage
     * assigned to them* » : `assign()` n'a rien de plus à faire pour l'honorer, parce que la boucle
     * remplit ses cibles dans l'ordre où elle les reçoit. Poser les Tanks en tête suffit donc à
     * rendre les non-Tanks injoignables tant que le budget n'a pas rempli les premiers — la même
     * garantie qu'un filtre séparé aurait demandé d'écrire à la main.
     *
     * @param list<CardInstance> $targets
     *
     * @return list<CardInstance>
     */
    private function inAssignmentOrder(
        Boardgame $game,
        array $targets,
        ?int $dealer = null,
        ?int $battlefieldIndex = null,
    ): array {
        $tanks = [];
        $others = [];
        $backline = [];
        // 815.1.c / 826.4 (task-194) — « *You ignore [Tank] while assigning combat damage here* »
        // (`LayersResolver` `#ignorer-a-lassignation`) : la contrainte que le siège ignore ne range plus.
        $ignores = fn (AssignmentKeyword $keyword): bool => $dealer !== null && $battlefieldIndex !== null
            && $this->might->ignoresAssignmentKeyword($game, $dealer, $battlefieldIndex, $keyword);
        $ignoresTank = $ignores(AssignmentKeyword::Tank);
        $ignoresBackline = $ignores(AssignmentKeyword::Backline);

        foreach ($targets as $target) {
            if (!$ignoresTank && $this->might->hasTank($game, $target)) {
                $tanks[] = $target;
            } elseif (!$ignoresBackline && $this->might->hasBackline($game, $target)) {
                $backline[] = $target;
            } else {
                $others[] = $target;
            }
        }

        return [...$tanks, ...$others, ...$backline];
    }
}
