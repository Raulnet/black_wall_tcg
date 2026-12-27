//! `Worlds` — les mondes que la recherche tire (cyberpunk E15/2.1) : depuis une [`SearchInput`] et une graine, un
//! [`GameState`] complet, jouable, et tel que le siège qui cherche n'y verrait rien de changé.
//!
//! <a id="le-tirage"></a>
//! **Le tirage est uniforme et ne déduit rien** (ADR 0913) : par joueur, ses Legends non vues sont battues entre leurs places, et son
//! main deck non vu entre les siennes — main, deck et Eddies ensemble. Ni ce que l'adversaire a joué, gardé ou changé au
//! mulligan n'y pèse. Tout le reste est recopié de l'entrée : les cartes vues, celles dont
//! [un effet en cours](super::input#la-carte-d-un-effet) dit la place, les dés, les effets, la demande.
//!
//! <a id="le-hasard"></a>
//! **Son hasard est le sien** : le monde de rang `n` est une fonction pure de l'entrée, de la graine et de `n` —
//! `sha256("world:{graine}:{n}")` amorce le générateur du moteur. Un tirage de la partie hache `{graine}:{source}:{rang}`
//! et `random` préfixe le sien : aucun n'est le même, et aucun compteur de la partie ne bouge. Le monde reçoit sa propre
//! graine, tirée elle aussi, et des compteurs à zéro : ce qui s'y pioche, s'y mélange et s'y jette ensuite ne dit rien de
//! ce que la vraie partie tirera.
//!
//! <a id="la-demande-de-l-autre"></a>
//! **Une demande faite à l'AUTRE siège doit tenir dans le monde tiré.** Elle vise parfois ce que lui seul voit (« choisis
//! une Unit de ta main ») : le moteur ne la pose que s'il y a de quoi répondre, et refuse celle qui n'a aucune option. Qu'elle
//! soit posée est public (ADR 0681) ; un monde où elle ne tient pas n'est donc pas possible, et il est retiré, jusqu'à
//! [`MOST_REFUSED`] fois. Les mondes rendus restent équiprobables parmi ceux où elle tient.
//!
//! <a id="la-demande-du-siege"></a>
//! **Une demande faite au siège qui cherche doit offrir dans le monde les actions de l'entrée**, et il est retiré de même
//! sinon : ce serait une autre partie que celle qu'il voit. Aucun effet du corpus ne le demande aujourd'hui : une cible ne lit
//! d'une carte face cachée que [son dos](crate::effect::targets#face-cachee), et le premier monde tient (E15/4.3).

use std::collections::HashMap;

use sha2::{Digest, Sha256};

use super::SearchInput;
use super::input::{Departed, UnseenCard};
use crate::chance::{Chance, Randomizer, Xoshiro256StarStar};
use crate::referee::{Guard, Referee};
use crate::state::{
    Attack, Binding, CardInstance, DelayedTrigger, DepartedThief, EffectInstance, EffectSource, Effects, FoughtFight,
    GameState, LastingEffect, RandomDraws, ReplacedMark, Resolution, SeatState, TurnMark, Zones,
};
use crate::turn;
use crate::view::HiddenCards;
use crate::view::mask::{
    self, MaskedBinding, MaskedCard, MaskedDelayed, MaskedEffects, MaskedInstance, MaskedLasting, MaskedMark,
    MaskedReplaced, MaskedResolution, MaskedSeat, MaskedSource,
};

/// Combien de mondes sont retirés avant de renoncer. Une borne contre une boucle sans fin, pas un réglage : ce que le corpus
/// en demande est publié par `make cyberpunk-rust-world-check`.
pub const MOST_REFUSED: u32 = 1_000;

/// Les mondes d'une entrée, l'un après l'autre.
pub struct Worlds<'a> {
    input: &'a SearchInput<'a>,
    seed: i64,
    rank: u64,
}

/// Un monde tiré.
#[derive(Debug, Clone, PartialEq)]
pub struct World {
    pub state: GameState,
    /// Combien ont été retirés avant lui, pour [la demande de l'autre](self#la-demande-de-l-autre) ou pour
    /// [celle du siège](self#la-demande-du-siege).
    pub refused: u32,
}

impl<'a> Worlds<'a> {
    /// `seed` est la graine de la recherche, jamais celle de la partie, que l'entrée ne porte pas.
    pub fn of(input: &'a SearchInput<'a>, seed: i64) -> Worlds<'a> {
        Worlds { input, seed, rank: 0 }
    }

    /// Le monde suivant. `Err` : aucun n'a tenu la demande ouverte en [`MOST_REFUSED`] retirages, avec le dernier
    /// refus du moteur.
    pub fn draw(&mut self) -> Result<World, Guard> {
        let key: [u8; 32] = Sha256::digest(format!("world:{}:{}", self.seed, self.rank)).into();
        self.rank += 1;
        let mut chance = Randomizer::new(Xoshiro256StarStar::from_seed(key));
        let mut refused = 0;
        loop {
            let state = drawn(self.input, &mut chance)?;
            match self.holds(&state) {
                Ok(()) => return Ok(World { state, refused }),
                Err(guard) if refused == MOST_REFUSED => return Err(guard),
                Err(_) => refused += 1,
            }
        }
    }

    /// La demande ouverte tient dans ce monde : [celle de l'autre siège](self#la-demande-de-l-autre) y a de quoi répondre,
    /// [celle du siège qui cherche](self#la-demande-du-siege) y offre les actions de l'entrée.
    fn holds(&self, world: &GameState) -> Result<(), Guard> {
        let Some(offer) = Referee::new(Chance::Seeded).offer(world)? else {
            return Ok(());
        };
        if offer.request().seat != self.input.viewer() || self.input.actions().is_empty() {
            return Ok(());
        }
        let book = turn::cards().ok_or_else(Guard::unreadable_cards)?;
        let named = mask::actions(&offer, &HiddenCards::of(world, self.input.viewer(), book)?)
            .map_err(|error| Guard::invalid("inconsistent_action", error.to_string()))?;
        if named.iter().map(|(action, _)| action).eq(self.input.actions()) {
            return Ok(());
        }

        Err(Guard::invalid(
            "another_root_offer",
            "un monde tiré n'offre pas les actions de l'entrée",
        ))
    }
}

/// Un tirage : chaque place cachée remplie, l'état rebâti autour.
fn drawn(input: &SearchInput, chance: &mut Randomizer) -> Result<GameState, Guard> {
    let broken = |message: &str| Guard::invalid("world_chance", message);
    let seed = chance.get_int(0, i64::MAX).map_err(broken)?;
    let mut filled = Filled(HashMap::new());
    for owner in [0, 1] {
        let unseen = input.unseen(owner);
        for pool in [&unseen.legends, &unseen.main] {
            let cards: Vec<&UnseenCard> = pool.cards.iter().collect();
            let cards = chance.shuffle(&cards).map_err(broken)?;
            let places = pool.places.iter().map(|place| place.name.as_str());
            filled.0.extend(places.zip(cards));
        }
        let known = unseen.known.iter();
        filled.0.extend(known.map(|one| (one.place.name.as_str(), &one.card)));
    }
    let state = &input.state;
    let seats = state.seats.iter().map(|seat| filled.seat(seat));

    Ok(GameState {
        seed: Some(seed),
        random_draws: RandomDraws::default(),
        turn: state.turn,
        first_player: state.first_player,
        active_seat: state.active_seat,
        phase: state.phase,
        seats: seats.collect::<Result<_, _>>()?,
        request: state.request.cloned(),
        attack: state.attack.as_ref().map(|attack| Attack {
            attacker: filled.id(attack.attacker),
            target: attack.target.map(|target| filled.id(target)),
            step: attack.step,
            chosen: attack.chosen.to_vec(),
        }),
        empty_fixer_turns: state.empty_fixer_turns,
        overtime: state.overtime,
        result: state.result.cloned(),
        phase_step: state.phase_step,
        effects: filled.effects(&state.effects, &input.departed)?,
    })
}

/// La carte de chaque place cachée, par le nom de la place. La table se consulte et ne se parcourt jamais.
struct Filled<'a>(HashMap<&'a str, &'a UnseenCard>);

impl Filled<'_> {
    /// L'identité de la carte d'une place, ou l'identité déjà dite d'une carte vue.
    fn id(&self, name: &str) -> String {
        self.0.get(name).map_or(name, |card| card.id.as_str()).to_owned()
    }

    fn ids(&self, names: &[&str]) -> Vec<String> {
        names.iter().map(|name| self.id(name)).collect()
    }

    fn seat(&self, seat: &MaskedSeat) -> Result<SeatState, Guard> {
        let zones = &seat.zones;
        let cards = |cards: &[MaskedCard]| -> Result<Vec<CardInstance>, Guard> {
            cards.iter().map(|card| self.card(card, seat.seat)).collect()
        };

        Ok(SeatState {
            seat: seat.seat,
            zones: Zones {
                hand: cards(&zones.hand)?,
                deck: cards(&zones.deck)?,
                field: cards(&zones.field)?,
                legends: cards(&zones.legends)?,
                eddies: cards(&zones.eddies)?,
                trash: cards(&zones.trash)?,
                fixer: zones.fixer.to_vec(),
                gig: zones.gig.to_vec(),
                removed: cards(&zones.removed)?,
            },
            sold_this_turn: seat.sold_this_turn.map(|id| self.id(id)),
            called_this_turn: seat.called_this_turn.map(|id| self.id(id)),
        })
    }

    /// Une carte cachée est face cachée, au joueur dont la zone la tient, sans Lag ni porteur (5.3.1.2, 11.3.1, 4.10.1).
    fn card(&self, card: &MaskedCard, holder: i64) -> Result<CardInstance, Guard> {
        let (name, state) = match card {
            MaskedCard::Seen(card) => return Ok((*card).clone()),
            MaskedCard::Hidden { id, state, .. } => (*id, *state),
        };
        let Some(card) = self.0.get(name) else {
            return Err(Guard::invalid(
                "unfilled_place",
                format!("{name} n'a reçu aucune carte"),
            ));
        };

        Ok(CardInstance {
            id: card.id.clone(),
            card: card.card.as_str().into(),
            owner: holder,
            face_up: false,
            state,
            lag: false,
            equipped_to: None,
        })
    }

    fn effects(&self, effects: &MaskedEffects, departed: &[Departed]) -> Result<Effects, Guard> {
        let resolution = |one: &Option<MaskedResolution>| one.as_ref().map(|one| self.resolution(one, departed));
        let pending = effects.pending.iter().map(|one| self.instance(one, departed));
        let marks = effects.once_per_turn.iter().map(|one| self.mark(one));
        let replaced = effects.replaced.iter().map(|one| self.replaced(one));

        Ok(Effects {
            sequence: effects.sequence,
            pending: pending.collect::<Result<_, _>>()?,
            resolving: resolution(&effects.resolving).transpose()?,
            lasting: effects
                .lasting
                .iter()
                .map(|one| self.lasting(one))
                .collect::<Result<_, _>>()?,
            delayed: effects
                .delayed
                .iter()
                .map(|one| self.delayed(one))
                .collect::<Result<_, _>>()?,
            once_per_turn: marks.collect(),
            resolver: effects.resolver,
            replaced: replaced.collect(),
            suspended: resolution(&effects.suspended).transpose()?,
        })
    }

    fn bindings(&self, bindings: &[MaskedBinding]) -> Vec<Binding> {
        let filled = |binding: &MaskedBinding| Binding {
            at: binding.at.to_owned(),
            cards: self.ids(&binding.cards),
            dice: binding.dice.to_vec(),
            seats: binding.seats.to_vec(),
            amount: binding.amount,
            option: binding.option,
        };

        bindings.iter().map(filled).collect()
    }

    fn instance(&self, effect: &MaskedInstance, departed: &[Departed]) -> Result<EffectInstance, Guard> {
        let thief = departed.iter().find(|one| one.effect == effect.id);

        Ok(EffectInstance {
            id: effect.id,
            controller: effect.controller,
            source: source(&effect.source)?,
            line: effect.line,
            trigger: effect.trigger,
            node: effect.node.map(str::to_owned),
            bound: self.bindings(&effect.bound),
            thief: thief.map(|one| DepartedThief {
                zone: one.zone,
                power: one.power,
            }),
        })
    }

    fn resolution(&self, resolution: &MaskedResolution, departed: &[Departed]) -> Result<Resolution, Guard> {
        Ok(Resolution {
            effect: self.instance(&resolution.effect, departed)?,
            next: resolution.next.to_owned(),
            done: self.bindings(&resolution.done),
        })
    }

    fn lasting(&self, lasting: &MaskedLasting) -> Result<LastingEffect, Guard> {
        Ok(LastingEffect {
            source: source(&lasting.source)?,
            controller: lasting.controller,
            line: lasting.line,
            at: lasting.at.to_owned(),
            cards: self.ids(&lasting.cards),
            amount: lasting.amount,
            duration: lasting.duration,
            while_: lasting.while_,
            turn: lasting.turn,
        })
    }

    fn delayed(&self, delayed: &MaskedDelayed) -> Result<DelayedTrigger, Guard> {
        Ok(DelayedTrigger {
            source: source(&delayed.source)?,
            controller: delayed.controller,
            line: delayed.line,
            at: delayed.at.to_owned(),
            timing: delayed.timing,
            turn: delayed.turn,
            bound: self.bindings(&delayed.bound),
        })
    }

    fn mark(&self, mark: &MaskedMark) -> TurnMark {
        TurnMark {
            card: mark.card.to_owned(),
            line: mark.line,
            seat: mark.seat,
            about: mark.about.map(|about| self.id(about)),
            turn: mark.turn,
        }
    }

    fn replaced(&self, mark: &MaskedReplaced) -> ReplacedMark {
        ReplacedMark {
            card: self.id(mark.card),
            line: mark.line,
            verb: mark.verb,
            cards: self.ids(&mark.cards),
            dice: mark.dice.to_vec(),
            applied: mark.applied,
            fight: mark.fight.as_ref().map(|fight| FoughtFight {
                attacker: self.id(fight.attacker),
                target: self.id(fight.target),
            }),
        }
    }
}

/// La source d'un effet, que l'entrée dit toujours en entier ([pourquoi](super::input#la-carte-d-un-effet)).
fn source(source: &MaskedSource) -> Result<EffectSource, Guard> {
    match source {
        MaskedSource::Seen(source) => Ok((*source).clone()),
        MaskedSource::Hidden { id, .. } => Err(Guard::invalid(
            "hidden_source",
            format!("l'effet de {id} n'a pas de carte"),
        )),
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::cards::CardBook;
    use crate::deck;
    use crate::state::{self, CURRENT, Readiness};
    use crate::view::Reading;

    /// Aucun effet ne lit une carte cachée : l'une des deux Legends offertes est donc redressée dans l'entrée, et plus aucun monde
    /// n'offre ce que l'entrée dit. Le tirage les retire tous, puis renonce.
    #[test]
    fn un_monde_qui_n_offre_pas_les_actions_de_l_entree_est_retire() {
        let book = CardBook::shared().unwrap();
        let mut state = state::read(CURRENT, include_str!("../../tests/search-merc-legends.json").trim()).unwrap();
        state.seats[1].zones.legends[0].face_up = true;
        let [first, second] = deck::of_state(&state, book).unwrap();
        let offer = Referee::new(Chance::Seeded).offer(&state).unwrap();
        let reading = Reading::of(&state, book, Some(1), offer.as_ref()).unwrap();
        let mut input = SearchInput::of(&reading, [&first, &second]).unwrap();
        assert_eq!(Worlds::of(&input, 1).draw().unwrap().refused, 0);

        let ready = CardInstance {
            state: Some(Readiness::Ready),
            ..state.seats[1].zones.legends[1].clone()
        };
        input.state.seats[1].zones.legends[1] = MaskedCard::Seen(&ready);
        let refused = Worlds::of(&input, 1).draw().unwrap_err();
        assert!(
            refused.to_string().contains("n'offre pas les actions de l'entrée"),
            "{refused}"
        );
    }
}
