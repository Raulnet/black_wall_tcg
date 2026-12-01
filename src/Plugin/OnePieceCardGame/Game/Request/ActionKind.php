<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\End\IdleTurns;
use App\Plugin\OnePieceCardGame\Game\State\CitesRule;

/**
 * What a legal action DOES — the closed vocabulary of the answers, each attached to the one request it answers.
 *
 * <a id="le-nom-de-ce-qu-on-refuse"></a>
 * **An answer that declines a request is named by what it declines or by what it does instead** (« Ne pas bloquer »,
 * « Ne pas contrer », « Ajouter à ma main », « Garder cette main ») — never « passer », never « ok »: a seat that
 * reads its offer must know what it gives up. `ActionVocabularyTest` holds it on every value and every label.
 *
 * <a id="provisoire"></a>
 * **The rule fiches settle the grain** of the answers they produce (2.1 → 3.6): a case may be split or added there,
 * never renamed into a neutral word. The `pay` answers of a card played are settled by fiche 2.3: `engage_don`,
 * `disengage_don`, `pay_cost` (which also completes what is still owed) and `decline_play`; those of an effect's cost
 * by fiche 3.4: `return_don` (`DON!! −X`, 8.3.1.6), `pay_cost` once per distribution of the DON!! still owed to return,
 * and `decline_cost` (8.3.1.4, the payment abandoned) — also offered beside `choose_nothing` while the buffer has the
 * cards of a cost to choose (one-piece E5/4.24.1, ADR 0484 point 6): the one answer of two requests
 * ([`answers()`](#deux-demandes)).
 *
 * The label is in French, the reference locale of the rulebook (ADR 0180).
 */
#[Draft]
enum ActionKind: string implements CitesRule
{
    case KeepHand = 'keep_hand';
    case RedrawHand = 'redraw_hand';
    case PlayFirst = 'play_first';
    case PlaySecond = 'play_second';
    case PlayCard = 'play_card';
    case ActivateEffect = 'activate_effect';
    case GiveDon = 'give_don';
    case DeclareAttack = 'declare_attack';
    case EndMainPhase = 'end_main_phase';
    case ResetIdleTurns = 'reset_idle_turns';
    case AttackTarget = 'attack_target';
    case Block = 'block';
    case NoBlock = 'no_block';
    case CounterCharacter = 'counter_character';
    case CounterEvent = 'counter_event';
    case NoCounter = 'no_counter';
    case RevealTrigger = 'reveal_trigger';
    case AddToHand = 'add_to_hand';
    case DiscardCharacter = 'discard_character';
    case EngageDon = 'engage_don';
    case DisengageDon = 'disengage_don';
    case PayCost = 'pay_cost';
    case DeclinePlay = 'decline_play';
    case ReturnDon = 'return_don';
    case DeclineCost = 'decline_cost';
    case ChooseTarget = 'choose_target';
    case ChooseNothing = 'choose_nothing';
    case PlaceInOrder = 'place_in_order';
    case ResolveFirst = 'resolve_first';
    case ChooseOption = 'choose_option';
    case ChooseValue = 'choose_value';
    case ApplyEffect = 'apply_effect';
    case DeclineEffect = 'decline_effect';
    case ApplyReplacement = 'apply_replacement';
    case DeclineReplacement = 'decline_replacement';

    public function rule(): string
    {
        return match ($this) {
            self::KeepHand => '5.2.1.6',
            self::RedrawHand => '5.2.1.6.1',
            self::PlayFirst, self::PlaySecond => '5.2.1.5',
            self::PlayCard => '6.5.3.1',
            self::ActivateEffect => '6.5.4.1',
            self::GiveDon => '6.5.5.1',
            self::DeclareAttack => '7.1.1.1',
            self::EndMainPhase => '6.5.2.1',
            self::ResetIdleTurns => IdleTurns::RESET_RULE, // a rule of the platform (ADR 0469), `End/IdleTurns`
            self::AttackTarget => '7.1.1.2',
            self::Block => '10.1.4.1',
            self::NoBlock => '7.1.2.1',
            self::CounterCharacter => '7.1.3.1.1',
            self::CounterEvent => '7.1.3.1.2',
            self::NoCounter => '7.1.3.1',
            self::RevealTrigger => '10.1.5.1',
            self::AddToHand => '10.1.5.2',
            self::DiscardCharacter => '3.7.6.1',
            self::EngageDon => '8.3.1.5',
            self::DisengageDon => '3.9.2',
            self::PayCost => '4.7.1',
            self::DeclinePlay => '6.5.3.1',
            self::ReturnDon => '10.2.10.1',
            self::DeclineCost => '8.3.1.4',
            self::ChooseTarget, self::ChooseOption, self::ChooseValue => '8.4.4',
            self::ChooseNothing => '8.4.4.1',
            self::PlaceInOrder => '3.1.7',
            self::ResolveFirst => '8.6.1.1',
            self::ApplyEffect, self::DeclineEffect => '8.1.2',
            self::ApplyReplacement => '8.1.3.4',
            self::DeclineReplacement => '8.1.3.4.1',
        };
    }

    /** The one request this answer belongs to: an offer refuses an answer of another request. */
    public function request(): RequestKind
    {
        return match ($this) {
            self::KeepHand, self::RedrawHand => RequestKind::Mulligan,
            self::PlayFirst, self::PlaySecond => RequestKind::FirstOrSecond,
            self::PlayCard, self::ActivateEffect, self::GiveDon, self::DeclareAttack,
            self::EndMainPhase, self::ResetIdleTurns => RequestKind::Main,
            self::AttackTarget => RequestKind::AttackTarget,
            self::Block, self::NoBlock => RequestKind::Block,
            self::CounterCharacter, self::CounterEvent, self::NoCounter => RequestKind::Counter,
            self::RevealTrigger, self::AddToHand => RequestKind::Trigger,
            self::DiscardCharacter => RequestKind::DiscardCharacter,
            self::EngageDon, self::DisengageDon, self::PayCost, self::DeclinePlay, self::ReturnDon,
            self::DeclineCost => RequestKind::Pay,
            self::ChooseTarget, self::ChooseNothing, self::PlaceInOrder => RequestKind::Target,
            self::ResolveFirst => RequestKind::Order,
            self::ChooseOption, self::ChooseValue, self::ApplyEffect, self::DeclineEffect, self::ApplyReplacement,
            self::DeclineReplacement => RequestKind::Choice,
        };
    }

    /**
     * <a id="deux-demandes"></a>
     * Whether this answer belongs to a `$kind` request: its `request()`, and for `decline_cost` the `target` request
     * of a cost's cards too (ADR 0484, point 6) — not paying is offered while the cards are chosen as while the DON!!
     * are engaged.
     */
    public function answers(RequestKind $kind): bool
    {
        return $kind === $this->request() || (self::DeclineCost === $this && RequestKind::Target === $kind);
    }

    /** True when this answer declines what the request offers — its label then names what is declined. */
    public function declines(): bool
    {
        return in_array($this, [
            self::KeepHand, self::EndMainPhase, self::NoBlock, self::NoCounter, self::AddToHand,
            self::DeclinePlay, self::DeclineCost, self::ChooseNothing, self::DeclineEffect, self::DeclineReplacement,
        ], true);
    }

    /** The name the screen shows, in the reference locale (fr_FR). */
    public function label(): string
    {
        return match ($this) {
            self::KeepHand => 'Garder cette main',
            self::RedrawHand => 'Tout repiocher',
            self::PlayFirst => 'Jouer en premier',
            self::PlaySecond => 'Jouer en second',
            self::PlayCard => 'Jouer cette carte',
            self::ActivateEffect => 'Activer cet effet',
            self::GiveDon => 'Donner des DON!! à cette carte',
            self::DeclareAttack => 'Attaquer avec cette carte',
            self::EndMainPhase => 'Fin de la phase Principale',
            self::ResetIdleTurns => 'Remettre à zéro les tours passés',
            self::AttackTarget => 'Attaquer cette carte',
            self::Block => 'Bloquer avec cette carte',
            self::NoBlock => 'Ne pas bloquer',
            self::CounterCharacter => 'Contrer avec ce Personnage',
            self::CounterEvent => 'Contrer avec cet Événement',
            self::NoCounter => 'Ne pas contrer',
            self::RevealTrigger => 'Révéler et activer',
            self::AddToHand => 'Ajouter à ma main',
            self::DiscardCharacter => 'Défausser ce Personnage',
            self::EngageDon => 'Épuiser cette DON!!',
            self::DisengageDon => 'Reprendre cette DON!!',
            self::PayCost => 'Payer ce coût',
            self::DeclinePlay => 'Ne pas jouer cette carte',
            self::ReturnDon => 'Renvoyer cette DON!!',
            self::DeclineCost => 'Ne pas payer ce coût',
            self::ChooseTarget => 'Choisir cette cible',
            self::ChooseNothing => 'Ne rien choisir',
            self::PlaceInOrder => 'Placer dans cet ordre',
            self::ResolveFirst => 'Résoudre cet effet d\'abord',
            self::ChooseOption => 'Choisir cette option',
            self::ChooseValue => 'Choisir ce nombre',
            self::ApplyEffect => 'Appliquer cet effet',
            self::DeclineEffect => 'Ne pas activer cet effet',
            self::ApplyReplacement => 'Appliquer ce remplacement',
            self::DeclineReplacement => 'Ne pas appliquer ce remplacement',
        };
    }
}
