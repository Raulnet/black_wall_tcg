<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostDirection;
use App\Plugin\Riftbound\Game\Play\CostModifier;
use App\Plugin\Riftbound\Game\Play\CostResolver;

/**
 * **821.1.c — le PRIX que `[Weaponmaster]` demande**, et le seul endroit qui le compose.
 *
 * ```
 * 821.1.c.   "… Pay the cost of its Equip ability, reduced by [A], to attach it to this unit."
 * 821.1.c.2. The cost of the Equip ability is determined as though that Equip ability was being
 *            activated choosing the unit with the Weaponmaster ability, as modulated by any
 *            abilities that alter Equip costs.
 * 821.1.c.3. If the chosen card's Equip cost does not contain [A], it can still be paid, but will
 *            not be reduced.
 * 821.1.c.4. If the chosen card doesn't have an Equip cost, it can't be paid.
 * 821.1.c.5. If the Equip cost can't be paid … it stays in its current location …
 * 135.2.e.5. Power of any Domain is represented by a swirling rainbow symbol. Its shorthand is [A].
 * ```
 *
 * <a id="ce-que-reduit-le-a"></a>
 * ## Ce que « *reduced by [A]* » réduit — ⚖️ n°2 de la task-63, tranché : UN Power, tout domaine
 *
 * La 135.2.e.5 définit `[A]` comme « *Power of any Domain* », les dix-huit rappels imprimés disent
 * « *for :rb_rune_rainbow: less* », et la 356.4.c cite « *[A] less* » comme une remise ordinaire.
 * La remise est donc un `CostModifier` **sans domaine**, que `CostResolver::powerPartOf()`
 * applique quel que soit celui du coût — la lecture opposée (ne réduire que les coûts déjà écrits
 * en `[A]`) laisserait 35 Equip sur 40 au plein tarif et ferait de la 821.1.c.3 la règle plutôt
 * que l'exception.
 *
 * **821.1.c.3 se lit donc « pas de composante Power »** : un Equip en Energy seule traverse la
 * remise sans bouger, la 356.6 bornant à zéro ce qui n'a rien à retirer.
 *
 * <a id="pas-une-activation"></a>
 * ## Elle ne passe PAS par `RiftboundActivation`, et la 821.1.c.6 dit pourquoi
 *
 * « *The Equip ability is not activated this way* » : personne ne joue cette capacité, aucun item
 * n'est posé pour elle, et le garde de la 136.2.b qui retire un `[Equip]` de l'offre ne s'applique
 * pas — il protège une **activation**. Le coût se lit donc à la source
 * ({@see RiftboundEffectCompiler::equipCostOf()} `#le-cout-dun-equip`).
 *
 * <a id="ce-qui-nest-pas-payable"></a>
 * ## Ce qui n'est pas payable ne pose AUCUNE question
 *
 * `.agent/moteur.md` — « une question à réponse unique ne se pose pas ». Un coût qu'aucun
 * paiement ne peut couvrir ne laisserait que `basecost:decline:`, donc une question dont la
 * réponse est écrite ; la 821.1.c.5 en tire directement l'issue (« *it stays in its current
 * location* ») et l'appelant retire la capacité (383.3.a.2).
 *
 * **TROIS Equipment sur 40 y tombent à la LECTURE depuis la task-102**, contre huit avant elle —
 * le détail par famille est mesuré dans `WeaponmasterEquipTest`. La garde `nonStandard !== []`
 * n'a toujours **aucun occupant** (le seul coût non standard du corpus, une unité amie tuée, est
 * écarté plus tôt par `equipCostOf()`), mais **`recycle !== null` en a un** : `Last Rites`
 * (sfd-150-221) se lit maintenant et ne se paie pas ici. C'est exactement la raison pour laquelle
 * cette garde restait écrite sans occupant — ce sont deux questions, « sait-on lire ce coût » et
 * « sait-on le payer », et la seconde a survécu à la première.
 *
 * **Un pool qui ne couvre pas n'en fait PAS partie** : le coût est payable, le joueur peut encore
 * taper des runes, donc la question s'ouvre et `basecost:pay:` reste absente tant qu'elle serait
 * fausse — la stance de la 383.3.a mot pour mot.
 */
final readonly class WeaponmasterEquip
{
    public function __construct(
        private RiftboundEffectCompiler $effects,
        private CostResolver $costs,
        // 821.1.c.2 — « *as though that Equip ability was being activated choosing the unit with
        // the Weaponmaster ability* » : la remise se chiffre sur CETTE unité, nommée par la règle
        // ({@see RiftboundActivationDiscount}`::onNamedUnit()`).
        private RiftboundActivationDiscount $discounts,
    ) {
    }

    /**
     * Cet item est-il la capacité que la 821 synthétise, une fois son Equipment désigné ?
     *
     * Les deux moitiés comptent : avant la désignation il n'y a **pas encore** de prix à composer,
     * et `pendingAbility()` demande la cible avant le coût (355 est l'étape 2, 357 la 4).
     */
    public function chosenEquipmentOf(Boardgame $board, ChainItem $item): ?string
    {
        if ($item->sourceKeyword !== TriggeredKeyword::Weaponmaster) {
            return null;
        }

        $chosen = $item->choice(RiftboundTargetChoice::choiceKey(0));

        return is_string($chosen) ? $chosen : null;
    }

    /**
     * **Le prix résolu**, ou `null` quand il n'y a rien à payer qui puisse l'être (`#ce-qui-nest-pas
     * -payable`). Les deux réponses sont distinctes de « le pool ne couvre pas », qui est un fait
     * du plateau et non du coût.
     */
    public function costOf(Boardgame $board, ChainItem $item): ?CardCost
    {
        $instanceId = $this->chosenEquipmentOf($board, $item);

        if ($instanceId === null) {
            return null;
        }

        $equipment = $board->findCard($instanceId);

        if ($equipment === null) {
            // 359.3.e.2 — l'Equipment a quitté le Board entre la désignation et le paiement.
            return null;
        }

        $costs = $this->effects->equipCostOf($equipment->cardId);

        // 821.1.c.6 / 417.6 / 423 — un coût à DÉSIGNATIONS est écarté ici comme un coût non
        // standard, et pour une raison de plus : la 821 paie le coût « *as though that Equip
        // ability was being activated* » **sans activer la capacité**, donc il n'y a aucun item
        // Pending sur lequel ouvrir l'arrêt qui poserait la question. `Last Rites` (sfd-150-221)
        // est le premier occupant de cette garde, qui n'en avait aucun avant la task-102, et la
        // DÉFAUSSE de la task-114 y tombe par le même `questionCount()` — un `[Equip]` qui
        // demanderait de défausser n'a pas plus d'item où poser sa question.
        if ($costs === null || $costs->nonStandard !== [] || $costs->questionCount() > 0) {
            // 821.1.c.4 et 357.2 — rien à payer, ou un coût que `PaymentSolver` ne sait pas couvrir.
            return null;
        }

        return $this->costs->totalForAbility(
            $board,
            $item->controllerIndex,
            $costs,
            $equipment,
            // 821.1.c — la remise que la RÈGLE pose, sans domaine (`#ce-que-reduit-le-a`), et le
            // seul modificateur de ce chemin qu'aucune carte n'écrit.
            [[new CostModifier(CostDirection::Decrease, 0, 1), 1]],
            // 356.4.a / 821.1.c.2 — « *as modulated by any abilities that alter Equip costs* » : la
            // remise que l'Equipment écrit sur son propre coût, lue par le MÊME namer que
            // l'activation ({@see RiftboundEffectCompiler} `#la-remise-dun-equip`). **Zéro occupant
            // au corpus** — la seule carte concernée lit une caractéristique de sa cible et reste
            // refusée par son nom —, et elle est passée quand même : un `[Equip]` remisé qui se
            // paierait au tarif plein ici et au tarif remisé par `activate:` serait exactement les
            // deux prix que le site unique existe pour empêcher.
            printedDiscount: $this->discounts->onNamedUnit(
                $board,
                $this->effects->equipDiscountOf($equipment->cardId),
                $item->sourceInstanceId(),
            ),
        );
    }
}
