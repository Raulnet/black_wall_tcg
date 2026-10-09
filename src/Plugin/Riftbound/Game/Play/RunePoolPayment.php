<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Player;

/**
 * **445.1 — retirer un `CardCost` d'un Rune Pool, et rien d'autre.**
 *
 * ```
 * 445.1.     Paying a resource is the act of removing that resource from your Rune Pool.
 * 163.2.b.   Universal Power … may be spent as Power of any Domain.
 * 809.1.c.1. The Power used to pay this cost may always be of any Domain.
 * ```
 *
 * <a id="un-seul-payeur"></a>
 * ## Pourquoi cette classe existe — deux payeurs, une arithmétique
 *
 * L'ordre de dépense n'est **pas** un détail d'implémentation : la part qui nomme un domaine se
 * sert d'abord (`#apres-le-domaine`), l'universel en dernier (163.2.b), et les poches fléchées
 * applicables avant le pool libre (377.2.b, {@see Player} `#les-poches-dabord`). Trois décisions de
 * règle, dont aucune ne se devine en relisant le code d'en face.
 *
 * Elle vivait entière dans `PlayCard`, qui la posait pour ses trois chemins (le Process of Play, le
 * coût de base d'une déclenchée, le coût optionnel en résolution). La task-134 en ajoute un
 * **quatrième** qui n'est pas un acte de jeu du tout — la Game Action **Hide** (422.2), dont la
 * 811.1.c.1 dit expressément « *Hide is **not** a subset of Play* ». La recopier là-bas aurait fait
 * deux arithmétiques à tenir d'accord sur l'ordre de trois ressources, et `#jamais-deux-listes`
 * posé sur un paiement plutôt que sur une liste.
 *
 * <a id="elle-ne-verifie-rien"></a>
 * ## Elle ne VÉRIFIE pas la couverture, et c'est une borne
 *
 * La question « ce pool couvre-t-il ce coût » a déjà un site unique — {@see CardCost::coveredBy()}
 * `#un-seul-lecteur` —, posée par l'offre et par la garde d'exécution de chaque appelant. La
 * reposer ici en ferait une troisième lecture ; ne pas la poser du tout ferait un paiement à
 * moitié fait, que ce moteur ne sait pas défaire. Elle **lève** donc si le pool se dérobe, la
 * stance qui était déjà celle de `PlayCard::pay()` : bruyant plutôt que poli, parce qu'arriver ici
 * sans couverture est un contournement de la garde et jamais un état du jeu.
 */
final readonly class RunePoolPayment
{
    /**
     * **445.1** — l'Energy, puis le Power du domaine demandé, puis le `[A]`.
     *
     * @param Payable|null $for 377.2.b — ce que ce paiement paie, qui décide des poches
     *                          applicables. `null` dit « ce paiement n'est pas nommé », donc seul
     *                          le pool libre répond ({@see Payable} `#null-est-sûr`)
     */
    public function spend(Player $player, CardCost $cost, ?Payable $for = null): void
    {
        // 356.4 (task-168) — `CardCost` `#un-ou-l-autre-en-moins` : la répartition que ce pool couvre.
        $cost = $cost->settledBy($player->spendableEnergy($for), $player->spendablePower($for));

        // 377.2.b / 054 — les POCHES applicables paient EN PREMIER, et le joueur ne choisit pas
        // ({@see Player} `#les-poches-dabord`).
        if (!$player->spendEnergyFor($cost->energy, $for) || !$this->spendColored($player, $cost, $for)) {
            // Interdit d'arriver ici : l'appelant a posé la même question une ligne plus haut
            // (`#elle-ne-verifie-rien`).
            throw new \LogicException('Rule 445.1: the Rune Pool did not hold what the payment promised.');
        }

        $this->spendAnyPower($player, $cost->anyPower, $for);
    }

    /**
     * **163.2 / 135.2.e.6.c** — la part du Power qui nomme ses domaines.
     *
     * <a id="lun-ou-lautre"></a>
     * ## Un domaine, ou l'un OU l'autre
     *
     * Un coût à un domaine se paie dans ce domaine, l'universel en renfort ({@see Player}
     * `#luniversel-en-dernier`). Le `[C]` d'une carte bi-domaine se paie dans **l'un ou l'autre**
     * (`CardCost` `#lun-ou-lautre`) : les colonnes des domaines acceptés, **triées**, puis
     * l'universel — l'ordre même où `PaymentSolver` `#lun-ou-lautre` compte le pool, donc la lecture
     * et le geste ne divergent pas.
     *
     * **Quelle colonne quand le pool porte les deux** n'est pas une question posée, pour la raison de
     * `#un-choix-non-offert` : le siège a CHOISI la rune au moment de la taper — c'est là que le
     * domaine se décide —, et ne porter les deux couleurs au moment de payer veut dire qu'il en a
     * tapé plus qu'il n'en fallait. L'ordre alphabétique tranche alors, déterministe et nommé.
     */
    private function spendColored(Player $player, CardCost $cost, ?Payable $for): bool
    {
        $domains = $cost->powerDomains();

        if (count($domains) <= 1) {
            return $domains === [] || $player->spendPowerFor($domains[0], $cost->power, $for);
        }

        $due = $cost->power;
        $pool = $player->spendablePower($for);

        foreach ([...$domains, AddAbility::UNIVERSAL_POWER] as $column) {
            $take = min($due, $pool[$column] ?? 0);

            if ($take > 0 && !$player->spendPowerFor($column, $take, $for)) {
                return false;
            }

            $due -= $take;
        }

        return $due === 0;
    }

    /**
     * **809.1.c.1 / 135.2.e.5** — le Power « de n'importe quel domaine », pris dans le pool **après**
     * la part qui nomme un domaine.
     *
     * <a id="apres-le-domaine"></a>
     * ## L'ordre des deux n'est pas une préférence
     *
     * Payer le Power « de n'importe quel domaine » en premier lui laisserait manger la couleur que
     * `$cost->power` exige, et le paiement échouerait sur un pool qui le couvrait. La part contrainte
     * passe donc d'abord, et celle-ci prend ce qui reste.
     *
     * <a id="un-choix-non-offert"></a>
     * ## Dans QUEL domaine, quand plusieurs restent — un choix que ce moteur ne pose pas
     *
     * L'ordre de drainage est celui des clefs (`ksort`), donc déterministe et arbitraire. Il ne
     * décide de quelque chose que si le pool porte, **après** la part contrainte, plus de Power qu'il
     * n'en faut dans deux domaines — c'est-à-dire si le joueur a tapé plus que nécessaire. C'est la
     * stance de `PaymentSolver` `#pool-dabord` un cran plus loin : la 317.2.d vide le pool à la fin
     * du tour, donc ce qu'on y garde est déjà perdu. Ce qui l'ouvrirait est une carte qui rende
     * précieux de conserver une couleur dans le tour, et il n'y en a aucune que ce moteur exécute.
     */
    private function spendAnyPower(Player $player, int $amount, ?Payable $for): void
    {
        $pool = $player->spendablePower($for);
        ksort($pool);

        // 163.2.b — **l'universel en DERNIER**, et dit plutôt que subi : l'alphabet le plaçait déjà
        // après les six domaines de la 163.2.a, ce qui est un accident et non une règle. Ce que
        // l'ordre décide est la stance de `Player` `#luniversel-en-dernier` — un Power qui peut
        // tout payer se garde pour la fin.
        $universal = $pool[AddAbility::UNIVERSAL_POWER] ?? null;
        unset($pool[AddAbility::UNIVERSAL_POWER]);

        if ($universal !== null) {
            $pool[AddAbility::UNIVERSAL_POWER] = $universal;
        }

        foreach ($pool as $each => $held) {
            if ($amount === 0) {
                return;
            }

            $take = min($amount, $held);
            if ($take > 0 && !$player->spendPowerFor((string) $each, $take, $for)) {
                throw new \LogicException('Rule 445.1: the Rune Pool did not hold what the payment promised.');
            }

            $amount -= $take;
        }

        if ($amount > 0) {
            // Même stance que ci-dessus : l'appelant vient de répondre oui.
            throw new \LogicException('Rule 809.1.c.1: the Rune Pool did not hold the Power of any Domain due.');
        }
    }
}
