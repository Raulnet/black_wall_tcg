<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

/**
 * **Le SECOND aveu de Main Phase — celui qui ACTIVE (377, 378).**
 *
 * <a id="aveu"></a>
 * ## Ce que son nom avoue, et ce qu'il n'avoue pas
 *
 * Il fait exactement ce que {@see FirstPlayThenFirstMovePolicy} fait — la première action offerte
 * de chaque genre, dans un ordre déclaré, la 305 quand il ne reste rien — avec **un genre de
 * plus** : `MainPhaseActionKind::Activate`. Le reste est identique au caractère près, `#sans-add`
 * compris (la 316.3 viderait le pool, donc taper d'avance perd une ressource).
 *
 * **« La première activation offerte » n'est pas davantage un jugement que « la première carte ».**
 * La 378 dit « *The controlling player chooses **when and whether** to activate* », et cette
 * politique ne répond ni à *quand* ni à *si* : elle active dès qu'on lui en offre une. C'est donc
 * l'aveu **suivant** de `first_play_then_first_move` `#never-activates`, pas son dépassement — ce
 * qui change est que l'aveu devient MESURABLE, puisqu'il existe enfin quelque chose contre quoi le
 * comparer.
 *
 * <a id="deux-ordres"></a>
 * ## Pourquoi DEUX noms et non un — l'ordre est mesuré, jamais choisi (⚖️ n°1, task-69)
 *
 * La **144.2** écrit que « ***Exhausting** the Unit is the Cost for this action* » : une unité qui
 * a bougé ne peut plus payer un `exhaust:self`, et une unité qui a activé ne peut plus bouger.
 * L'ordre entre `Activate` et `Move` **décide donc lequel des deux gestes une unité fait dans son
 * tour**, ce qui n'est pas cosmétique — et le corpus veut les deux sens :
 *
 * | Carte | Ce qu'elle veut |
 * |---|---|
 * | `Lee Sin, Ascetic` (« *exhaust : Buff me* ») | activer **avant** de bouger |
 * | `Caitlyn, Patrolling` (« *exhaust : … only while I'm at a battlefield* ») | bouger d'abord, activer **au tour suivant** |
 *
 * Choisir un ordre aurait donc été un verdict sur deux cartes qui se contredisent. Les deux sont
 * écrits, nommés, et **mesurés l'un contre l'autre** — c'est la doctrine « un défaut change sur un
 * chiffre » appliquée avant qu'un défaut existe.
 *
 * **L'ordre ne décide que du cas où les DEUX sont offerts dans le même pas**, et c'est une borne à
 * ne pas perdre : la restriction d'usage (377.2.b, « *only while I'm at a battlefield* ») est lue
 * par l'**OFFRE** et jamais ici, donc l'activation de Caitlyn n'est pas offerte tant qu'elle est en
 * base — `[Play, Activate, Move]` passe au Move sans rien perdre.
 *
 * <a id="ce-quun-ordre-ne-verra-jamais"></a>
 * **Ce qu'aucune liste `ORDER` ne verra jamais** (Raulnet, 2026-09-05) : que Caitlyn épuise pour
 * frapper, puis qu'une carte de la MAIN la déplace **et la readie** (`Ride the Wind`, ogn-173-298),
 * et qu'elle frappe à nouveau. Savoir qu'une seconde activation devient possible *parce qu'*une
 * carte non encore jouée la rendra prête est un jugement sur deux cartes — la 378 telle que
 * `#never-activates` la décrit, c'est-à-dire le cas d'usage d'un **scoreur**. Un aveu qui active
 * « la première offerte » peut donc **perdre** contre un aveu qui n'active pas, et ce ne serait pas
 * une preuve que l'activation est mauvaise.
 *
 * <a id="ferme"></a>
 * **La liste des noms est FERMÉE** : {@see MainPhasePolicyCatalog} en est le seul lecteur, et un
 * nom hors liste tombe en `422` à la création plutôt que de se replier en silence.
 */
final readonly class OrderedMainPhasePolicy implements MainPhasePolicy
{
    /** `[Play, Activate, Move]` — activer avant de bouger (le sens de `Lee Sin, Ascetic`). */
    public const ACTIVATE_BEFORE_MOVE = 'first_play_activate_move';

    /** `[Play, Move, Activate]` — bouger avant d'activer (le sens de `Caitlyn, Patrolling`). */
    public const MOVE_BEFORE_ACTIVATE = 'first_play_move_activate';

    /**
     * @param list<MainPhaseActionKind> $order les genres tentés, dans cet ordre — ce qui n'y figure
     *                                         pas n'est jamais joué, et la 305 n'y est pas non plus
     *                                         ({@see MainPhasePolicy::choose()} `#null`)
     */
    private function __construct(
        private string $name,
        private array $order,
    ) {
    }

    public static function activateBeforeMove(): self
    {
        return new self(self::ACTIVATE_BEFORE_MOVE, [
            MainPhaseActionKind::Play,
            MainPhaseActionKind::Activate,
            MainPhaseActionKind::Move,
        ]);
    }

    public static function moveBeforeActivate(): self
    {
        return new self(self::MOVE_BEFORE_ACTIVATE, [
            MainPhaseActionKind::Play,
            MainPhaseActionKind::Move,
            MainPhaseActionKind::Activate,
        ]);
    }

    /**
     * La politique que ce nom désigne, ou `null` s'il n'en désigne aucune (`#ferme`).
     */
    public static function named(string $name): ?self
    {
        return match ($name) {
            self::ACTIVATE_BEFORE_MOVE => self::activateBeforeMove(),
            self::MOVE_BEFORE_ACTIVATE => self::moveBeforeActivate(),
            default => null,
        };
    }

    public function name(): string
    {
        return $this->name;
    }

    public function choose(MainPhaseView $view): ?string
    {
        foreach ($this->order as $kind) {
            $action = $view->first($kind);
            if ($action !== null) {
                return $action;
            }
        }

        return null;
    }
}
