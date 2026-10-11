<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Damage;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TextCopies;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **« Combien de Bonus Damage ce Deal-ci porte-t-il ? »** (712-715) — le lecteur UNIQUE, relu à
 * chaque Deal, et le pendant de {@see \App\Plugin\Riftbound\Game\Layers\PermissionRestrictions}
 * pour une famille qui ne retire ni n'accorde aucun droit.
 *
 * ```
 * 713.    Bonus Damage is an intrinsic property that can be granted to Deal actions …
 * 714.    If more than one instance of Bonus Damage is applied or granted to a Deal action, all
 *         instances are summed and applied once.
 * 714.1.  Bonus Damage can only be a positive value …
 * 714.2.  If, for any reason, Bonus Damage would be a negative number, then no Bonus Damage is
 *         applied to the action.
 * 715.2.  If the Deal action has multiple targets, the amount of Damage dealt to each target is
 *         increased by Bonus Damage individually and separately.
 * 715.4.  If no damage was Dealt, then Bonus Damage will not apply.
 * ```
 *
 * <a id="trois-sources-une-somme"></a>
 * ## TROIS sources, une somme (714), et aucune n'est un `ActiveEffect`
 *
 * | Source | Ce qui la porte | Ce qui la borne |
 * |---|---|---|
 * | `Annie, Fiery` — « *Your spells and abilities deal 1* » | une passive du Board (363) | le CONTRÔLEUR de l'item qui résout (740.1.a) |
 * | `Ziggs, Short-Fused` — « *Abilities of friendly gear deal 1* » | une passive du Board (363) | la SOURCE de l'item : une capacité d'un gear ami, vivant ou noté (`#la-source-de-litem`) |
 * | `Void Gate` — « *Spells and abilities affecting units here each deal 1* » | la carte d'un **LIEU** | la Location de la CIBLE, les DEUX camps |
 * | `Ravenborn Tome` — « *The next spell you play this turn deals 1* » | une **passive RETARDÉE** (391.4) | `first`, `this_turn`, et la carte que le PLAY a nommée |
 *
 * Les deux premières se **relisent** du Board à chaque Deal ({@see BonusDamageModifier}
 * `#rien-nest-stocke`) ; la troisième est déjà portée par le plateau depuis le schéma 1.38, donc
 * **aucun schéma ne monte** pour cette famille.
 *
 * <a id="le-balayage-porte-sur-les-deux-boards"></a>
 * ## Le balayage porte sur les DEUX Boards, et la carte d'un LIEU est une source
 *
 * Copie conforme de `PermissionRestrictions::sources()` et de `DeathReplacements::sources()`, pour
 * la raison qui les a écrites : `Void Gate` **EST** un Battlefield, donc son « *here* » se résout à
 * son propre index — `Boardgame::locationOf()` ne cherche que les occupants. Et un Bonus de lieu
 * s'applique aux sorts de l'adversaire, ce que `LayersResolver::friendlyGrants()` `#chaque-ami` ne
 * sait pas faire par construction.
 *
 * <a id="au-play-et-non-au-deal"></a>
 * ## La fenêtre du Tome se consomme au PLAY, jamais au premier Deal — tranché en T1
 *
 * ⚖️ n°1 de la task-142 (option A), et c'est le TEXTE qui décide : « *The **next spell you play**
 * this turn deals 1 Bonus Damage* » nomme la carte par l'acte de la **jouer**, pas par celui de
 * blesser. La 715.4 dit d'ailleurs l'autre moitié sans se contredire — son exemple GRANTE 3 Bonus
 * Damage à une capacité qui n'exécute aucun Deal, et conclut « *no deal action is performed for the
 * Bonus Damage to apply to* » : la propriété est bien **accordée**, elle ne s'applique simplement à
 * rien. Consommer la fenêtre au premier Deal aurait fait porter le Bonus au sort SUIVANT dès que le
 * premier ne blesse personne, c'est-à-dire à une carte que le texte ne nomme pas.
 *
 * Elle est donc notée sur le {@see ChainItem} au moment où le play se paie
 * ({@see \App\Plugin\Riftbound\Game\Play\PlayCard}`::complete()`, à côté de
 * `consumeDelayedDiscounts()` et pour la même raison : l'offre chiffre sans jouer). `ChainItem::
 * $choices` est **opaque par contrat**, donc une clef de plus n'est pas un schéma de plus — la
 * stance du `[Repeat]` déclaré de la task-82.
 */
final readonly class BonusDamage
{
    /**
     * La clef de `ChainItem::$choices` qui porte ce qu'une fenêtre a accordé à CE sort
     * (`#au-play-et-non-au-deal`). Elle n'est ni une désignation ni un mode, donc aucun des deux
     * lecteurs de choix ne la voit : les deux filtrent sur leur propre préfixe.
     */
    public const GRANTED_CHOICE = 'bonus_damage';

    public function __construct(
        private PrintedCharacteristics $printed,
        /**
         * 391.4 — la fenêtre du Tome, qu'aucune carte du Board ne porte : le sort qui l'a créée a
         * fini de résoudre. C'est le TROISIÈME lecteur de `delayedAbilities` après l'état d'entrée
         * ({@see \App\Plugin\Riftbound\Game\Play\EntryStateResolver} `#la-fenetre`) et la remise
         * ({@see \App\Plugin\Riftbound\Game\Play\CostResolver} `#la-remise-dune-fenetre`).
         */
        private DelayedAbilityReader $delayed,
    ) {
    }

    /**
     * **713 / 714 — le Bonus Damage de CE Deal-ci sur CETTE cible-là**, sommé et jamais négatif.
     *
     * @param int         $seatIndex        740.1.a — le contrôleur de l'item qui résout, c'est-à-dire
     *                                      le « *your* » d'`Annie, Fiery`
     * @param string|null $sourceInstanceId l'objet dont l'instruction vient — la carte du Chain Item
     *                                      pour un sort, la source pour une capacité
     */
    public function forDeal(
        Boardgame $game,
        int $seatIndex,
        ?string $sourceInstanceId,
        CardInstance $target,
    ): int {
        $bonus = $this->granted($game, $sourceInstanceId);

        foreach ($this->sources($game) as [$source, $sourceLocation]) {
            // 136.2.b / 718.3 (task-170) — un objet ATTACHÉ ajoute le Bonus de son Effect Text, lu
            // depuis lui (`EffectTextPassive` `#lue-depuis-lattache`) ; détaché, la section dort.
            // 714 / 136.2.c (task-190) — un texte présent N fois porte N instances du Bonus, et elles
            // se somment (`TextCopies` `#la-source-unique`) ; un Effect Text, lui, est présent une fois.
            $modifiers = $source->attachedToInstanceId() === null
                ? TextCopies::repeat(
                    $this->printed->bonusDamageModifiers($source->cardId),
                    TextCopies::of($game, $source, $this->printed),
                )
                : [
                    ...$this->printed->bonusDamageModifiers($source->cardId),
                    ...$this->printed->bonusDamageModifiers($source->cardId, effectText: true),
                ];

            foreach ($modifiers as $modifier) {
                if ($this->reaches($game, $modifier, $source, $sourceLocation, $seatIndex, $target, $sourceInstanceId)) {
                    // 714 — « *all instances are summed and applied once* » : deux `Annie, Fiery`
                    // donnent 2, et le premier trouvé ne gagne pas (la stance opposée à celle de
                    // la 370.2, qui n'en applique qu'un).
                    $bonus += $modifier->amount;
                }
            }
        }

        // 714.2 — un total négatif n'est pas appliqué. Il n'a aucun occupant (chaque instance est
        // positive par construction), et la borne est écrite parce que c'est la règle qui la pose.
        return max(0, $bonus);
    }

    /**
     * <a id="la-fenetre-a-servi"></a>
     * **391.4 — cette carte que l'on vient de jouer porte-t-elle le Bonus d'une fenêtre ?**
     *
     * Appelée par le seul chemin qui JOUE réellement, jamais par l'offre — la discipline de
     * `CostResolver::consumeDelayedDiscounts()` mot pour mot : une fenêtre `first` dépensée en
     * affichant un prix disparaîtrait pour une carte que personne n'a posée.
     *
     * L'entrée `first` **quitte le plateau dès qu'elle a servi**, et le retrait est silencieux si
     * l'identifiant a déjà disparu — deux lecteurs peuvent donc consommer dans le même pas sans
     * qu'un ordre d'appel devienne une règle de jeu.
     */
    public function grantDelayedTo(Boardgame $game, int $seatIndex, ?CardInstance $played, ChainItem $item): void
    {
        if ($played === null) {
            return;
        }

        $granted = 0;

        foreach ($game->delayedAbilities() as $entry) {
            if ($entry->controllerIndex !== $seatIndex) {
                continue;
            }

            $instruction = $this->delayed->read($entry);

            // `applies` est `null` sur un déclencheur retardé (391.2), qui n'accorde aucun Bonus :
            // la condition sur `bonusDamage` l'exclut déjà, et la relire ici le DIT
            // ({@see \App\Plugin\Riftbound\Game\Effect\DelayedInstruction} `#deux-charges`).
            if ($instruction?->bonusDamage === null || $instruction->applies === null
                || !$this->admits($instruction->applies, $played)
            ) {
                continue;
            }

            $granted += $instruction->bonusDamage;

            if ($entry->quantifier === DelayedQuantifier::First) {
                $game->removeDelayedAbility($entry->id);
            }
        }

        if ($granted > 0) {
            $item->choose(self::GRANTED_CHOICE, (string) $granted);
        }
    }

    /**
     * Ce qu'une fenêtre a accordé au sort qui résout, ou `0` (`#au-play-et-non-au-deal`).
     *
     * L'item est retrouvé par l'INSTANCE que l'exécuteur porte déjà et non par le sommet de la
     * Chain : une capacité déclenchée peut s'être empilée par-dessus le sort qui résout, et lire le
     * sommet aurait alors chiffré le mauvais item.
     */
    private function granted(Boardgame $game, ?string $sourceInstanceId): int
    {
        if ($sourceInstanceId === null) {
            return 0;
        }

        foreach ($game->chain()->items() as $item) {
            if ($item->instanceId !== $sourceInstanceId) {
                continue;
            }

            $granted = $item->choice(self::GRANTED_CHOICE);

            return is_string($granted) ? (int) $granted : 0;
        }

        return 0;
    }

    /**
     * **Ce modificateur-là atteint-il ce Deal-ci ?** — les deux clauses de
     * {@see BonusDamageModifier}, dans l'ordre du moins cher au plus cher.
     */
    private function reaches(
        Boardgame $game,
        BonusDamageModifier $modifier,
        CardInstance $source,
        ?string $sourceLocation,
        int $seatIndex,
        CardInstance $target,
        ?string $sourceInstanceId,
    ): bool {
        // 740.1.a — « *YOUR spells and abilities* » : le camp se lit sur le siège dont l'item
        // résout, jamais sur le contrôleur de la cible.
        if ($modifier->friendlySource && $source->controllerIndex() !== $seatIndex) {
            return false;
        }

        if ($modifier->abilitySourceType !== null
            && !$this->isAbilityOf($game, $modifier->abilitySourceType, $source, $sourceInstanceId)
        ) {
            return false;
        }

        if (!$modifier->atSourceLocation) {
            return true;
        }

        // 359.3.f.1 / 715.2 — « *affecting units **here*** » se lit sur la CIBLE et à l'instant du
        // Deal : un sort joué depuis la Base qui frappe au `Void Gate` porte le Bonus. `null` est
        // un aveu et n'atteint personne, la stance de `LayersResolver::reaches()`.
        return $sourceLocation !== null && $sourceLocation === $game->locationOf($target->instanceId);
    }

    /**
     * <a id="la-source-de-litem"></a>
     * **713 / 808.1.d.3 (task-228) — l'item qui résout est-il une CAPACITÉ d'un objet de ce type, ami de la
     * passive ?** ({@see BonusDamageModifier} `#la-source-de-litem`)
     *
     * L'objet est retrouvé par `findCard()`, qui rend aussi un token qui a cessé d'exister (186.1) : un Bomb mort
     * est lu par ses dernières caractéristiques (808.1.d.3). **Un SORT n'est jamais une capacité** : sa carte est
     * dans la zone de la Chain pendant qu'il résout (328), et c'est ce qui le distingue d'une capacité dont la
     * source est au Board, au Trash ou notée — aucun Chain Item n'a à être retrouvé, ce qui garde la lecture
     * juste pour une exécution qui n'en a pas.
     */
    private function isAbilityOf(Boardgame $game, string $type, CardInstance $passive, ?string $sourceInstanceId): bool
    {
        if ($sourceInstanceId === null || $game->chain()->zone->find($sourceInstanceId) !== null) {
            return false;
        }

        $object = $game->findCard($sourceInstanceId);

        return $object !== null && $object->controllerIndex() === $passive->controllerIndex()
            && in_array($type, $this->printed->cardTypesOf($object), true);
    }

    /**
     * 355.9.b — la carte jouée satisfait-elle la population que la fenêtre décrit ? La lecture
     * d'`EntryStateResolver::admits()` mot pour mot : un type, lu à la couche 0.
     */
    private function admits(TargetRequirement $requirement, CardInstance $card): bool
    {
        foreach ($this->printed->cardTypesOf($card) as $type) {
            if ($requirement->admitsType($type)) {
                return true;
            }
        }

        return false;
    }

    /**
     * **107 — les objets du Board qui peuvent porter une passive**, avec la Location de chacun
     * (`#le-balayage-porte-sur-les-deux-boards`).
     *
     * @return list<array{0: CardInstance, 1: string|null}>
     */
    private function sources(Boardgame $game): array
    {
        $sources = [];

        foreach ($game->players() as $seatIndex => $player) {
            foreach ($player->base->cards() as $object) {
                $sources[] = [$object, ZoneId::Base->value.':'.$seatIndex];
            }

            // 107.4 — une Legend est sur le Board et n'est à aucune des deux Locations de la
            // 141.1.a.1 : son « *here* » ne trouve rien, ce qui applique MOINS que la carte.
            foreach ($player->legendZone->cards() as $object) {
                $sources[] = [$object, null];
            }
        }

        foreach ($game->battlefields() as $index => $battlefield) {
            $location = ZoneId::Battlefield->value.':'.$index;

            $sources[] = [$battlefield->card, $location];

            foreach ($battlefield->units->cards() as $unit) {
                $sources[] = [$unit, $location];
            }
        }

        return $sources;
    }
}
