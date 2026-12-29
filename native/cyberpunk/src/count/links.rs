//! Les liens réels d'une partie (cyberpunk E17/2.8, `document/engine/combos.md#lien`) : chaque fait où une carte jouée par un siège
//! agit sur une autre qu'il a jouée, relevé au pas où il a lieu. **Il observe, il ne décide rien** : aucun pas, aucune réponse ne le
//! lit, et une recherche, qui joue ses tirages par l'arbitre seul, n'en relève pas.
//!
//! <a id="a-quel-play"></a>
//! **À quel play une carte répond** (`combos.md#a-qui`) : à celui où elle est entrée en jeu, tenu par [`Links::entries`]. L'effet
//! d'une ligne activée répond, lui, à son activation. Une carte jouée pendant le tour adverse a un play comme une autre, qui se range
//! au propre tour suivant (ADR 0939).
//!
//! <a id="la-cause"></a>
//! **Ce qui a déclenché une capacité** se lit de son événement, qui garde sa carte, et de ce que le pas vient de faire. Trois verbes
//! seulement sont l'œuvre d'une carte jouée : `play`, la carte de l'événement elle-même ; `spend`, l'activation dont c'est le coût ou
//! l'effet qui incline ; `defeat`, l'effet qui vainc. Un paiement, une attaque, un combat ou un vol n'en sont pas.

use std::collections::HashMap;

use serde::{Deserialize, Serialize};

use super::spends;
use crate::cards::CardBook;
use crate::cards::ast::{EventNode, Trigger, Verb};
use crate::effect::ability;
use crate::fact::Fact;
use crate::referee::{Guard, InstructionBody, InstructionMoved, Revealed, StepTaken};
use crate::request::ActionKind;
use crate::state::{EffectInstance, GameState};
use crate::turn::play_rules;

#[cfg(test)]
mod tests;

/// La forme d'un lien, dans l'ordre de `combos.md#lien`.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Hash, Deserialize, Serialize)]
#[serde(rename_all = "lowercase")]
pub(crate) enum Form {
    Equipped,
    Played,
    Targeted,
    Triggered,
}

impl Form {
    pub(crate) const ALL: [Form; 4] = [Form::Equipped, Form::Played, Form::Targeted, Form::Triggered];

    /// Un bit par forme et par sens, dans l'ordre des formes ; `backwards` : le plus tardif des deux plays agit sur l'autre.
    pub(crate) fn bit(self, backwards: bool) -> u8 {
        1 << (2 * self as u8 + u8::from(backwards))
    }
}

/// Un lien : `from` a agi, `to` a reçu, chacun par le rang de son play parmi ceux du siège.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize)]
pub(crate) struct Link {
    pub(crate) from: u16,
    pub(crate) to: u16,
    pub(crate) form: Form,
    /// Le propre tour du siège où le fait a lieu ; pendant le tour adverse, son tour suivant.
    pub(crate) turn: u16,
    /// Le pas de la trace qui le fonde, compté de 0.
    pub(crate) step: usize,
}

/// Une carte qu'un effet a mise en main, et que son siège a jouée ensuite.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize)]
pub(crate) struct Brought {
    pub(crate) play: u16,
    /// Le play de la carte dont l'effet l'a mise en main.
    pub(crate) by: u16,
    /// Celui de la carte qui a déclenché cet effet, s'il y en a une.
    pub(crate) with: Option<u16>,
    pub(crate) turn: u16,
    pub(crate) step: usize,
}

/// Une carte qu'un effet vient de mettre en main : son identité, `by` et `with`.
type Taken<'a> = (&'a str, u16, Option<u16>);

/// Les liens d'un siège et les cartes mises en main, dans l'ordre de la partie.
#[derive(Debug, Clone, Default, PartialEq, Eq)]
pub(crate) struct SeatLinks {
    pub(crate) links: Vec<Link>,
    pub(crate) brought: Vec<Brought>,
}

/// Le nombre de tours entre la première carte d'une chaîne et sa dernière, au plus ; entre une carte mise en main et le tour où elle est
/// jouée, et entre la carte d'un counter et son dernier acte aussi.
pub(crate) const WIDEST: usize = 3;

/// Le play d'une carte ([lequel](self#a-quel-play)).
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub(super) struct Entry {
    pub(super) seat: i64,
    pub(super) play: u16,
}

/// Où en est un siège à un instant : le tour où il joue, ou jouera, et combien de plays il a faits.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub(crate) struct Told {
    pub(crate) turn: u16,
    pub(crate) plays: u16,
}

/// Une carte qu'un siège a jouée, appelée, activée ou fait bloquer, et où en était alors l'autre : ce que lit
/// [le contre](crate::campaign) (`combos.md#contre`).
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub(crate) struct Reply {
    /// Sa place dans [`super::catalogue`].
    pub(crate) card: u16,
    /// Le play où la carte est entrée en jeu.
    pub(crate) body: u16,
    pub(crate) told: Told,
}

/// Un play de la partie en cours.
#[derive(Debug, Clone, Copy)]
struct Played {
    /// Son propre tour, qu'il ait lieu ou non.
    turn: u16,
    /// Le play où la même carte est entrée en jeu : lui-même, sauf pour une activation.
    body: u16,
    /// Où en était l'autre siège.
    told: Told,
}

/// Ce qu'un effet en attente ou en cours doit à des cartes jouées.
#[derive(Debug, Clone, Copy)]
struct Effect {
    /// Le play de sa source.
    source: Option<Entry>,
    /// Le play qui l'a déclenché, du même siège.
    with: Option<u16>,
    /// Une de ses instructions s'est exécutée : son lien est écrit.
    acted: bool,
}

/// Une carte en main par un effet, jusqu'à ce qu'elle la quitte.
#[derive(Debug, Clone, Copy)]
struct Held {
    by: u16,
    with: Option<u16>,
    turn: u16,
    step: usize,
}

/// Ce que ce pas a fait qui peut déclencher une capacité, hors de la carte jouée.
enum Act<'a> {
    None,
    /// Ces cartes viennent d'être inclinées ou vaincues, `verb` le dit, par ce play.
    By {
        verb: Verb,
        cards: Vec<&'a str>,
        play: Option<Entry>,
    },
}

#[derive(Debug, Default)]
struct Seat {
    found: SeatLinks,
    plays: Vec<Played>,
    /// Les propres tours finis.
    ended: u16,
    held: HashMap<String, Held>,
}

/// L'observateur, tenu par [`super::Plays`], qui lui dit chaque play.
pub(super) struct Links {
    book: &'static CardBook,
    seats: [Seat; 2],
    entries: HashMap<String, Entry>,
    effects: HashMap<i64, Effect>,
    /// La `sequence` du dernier effet vu.
    sequence: i64,
    /// Les déclencheurs créés qui attendent leur moment : leur carte, leur place, et le play de l'effet qui les a créés.
    created: Vec<(String, String, Option<Entry>)>,
    /// Le pas en cours.
    step: usize,
}

/// Les cartes que l'instruction `at` de l'effet en cours a liées.
pub(super) fn bound<'a>(state: &'a GameState, at: &'a str) -> impl Iterator<Item = &'a String> {
    let done = state.effects.resolving.iter().flat_map(|one| &one.done);

    done.filter(move |one| one.at == at).flat_map(|one| &one.cards)
}

fn index(seat: i64) -> usize {
    usize::from(seat == 1)
}

impl Links {
    pub(super) fn new() -> Result<Links, Guard> {
        Ok(Links {
            book: play_rules::book()?,
            seats: Default::default(),
            entries: HashMap::new(),
            effects: HashMap::new(),
            sequence: 0,
            created: Vec::new(),
            step: 0,
        })
    }

    /// Un propre tour de ce siège est fini.
    pub(super) fn turn_ended(&mut self, seat: usize) {
        self.seats[seat].ended += 1;
    }

    /// Ce que chaque siège a relevé, `plays` disant combien de ses plays ont un tour : ceux d'un tour sans Main Phase n'en ont pas.
    pub(super) fn settled(self, plays: [usize; 2]) -> [SeatLinks; 2] {
        let [zero, one] = self.seats.map(|seat| seat.found);

        [(zero, plays[0]), (one, plays[1])].map(|(mut found, plays)| {
            found.links.retain(|link| usize::from(link.from.max(link.to)) < plays);
            found.brought.retain(|brought| usize::from(brought.play) < plays);
            found
        })
    }

    /// Les liens que ce pas vient de fonder, et les cartes qu'un effet y a mises en main : leur identité, `by` et `with`.
    pub(super) fn last(&self, seat: usize) -> (Vec<Link>, Vec<Taken<'_>>) {
        let Seat { found, held, .. } = &self.seats[seat];
        let last = |step: usize| step + 1 == self.step;
        let mut taken: Vec<_> = held
            .iter()
            .filter(|(_, held)| last(held.step))
            .map(|(card, held)| (card.as_str(), held.by, held.with))
            .collect();
        taken.sort_unstable();

        (
            found.links.iter().filter(|link| last(link.step)).copied().collect(),
            taken,
        )
    }

    /// Le tour où ce siège joue, ou jouera.
    pub(super) fn turn(&self, seat: i64) -> u16 {
        self.seats[index(seat)].ended + 1
    }

    /// Le pas en cours.
    pub(super) fn steps(&self) -> usize {
        self.step
    }

    /// Le play de la source de cet effet.
    pub(super) fn source(&self, effect: i64) -> Option<Entry> {
        self.effects.get(&effect).and_then(|effect| effect.source)
    }

    /// Le propre tour où ce play est joué, qu'il ait lieu ou non.
    pub(super) fn played(&self, seat: i64, play: u16) -> u16 {
        self.seats[index(seat)].plays[usize::from(play)].turn
    }

    /// Pour chaque play de ce siège, celui où la même carte est entrée en jeu.
    pub(super) fn bodies(&self, seat: usize) -> Vec<u16> {
        self.seats[seat].plays.iter().map(|play| play.body).collect()
    }

    /// Chaque play de ce siège, ceux qui n'ont pas de propre tour compris, `cards` disant la carte de chacun.
    pub(super) fn replies(&self, seat: usize, cards: &[u16]) -> Vec<Reply> {
        let plays = self.seats[seat].plays.iter().zip(cards);

        plays
            .map(|(play, &card)| Reply {
                card,
                body: play.body,
                told: play.told,
            })
            .collect()
    }

    pub(super) fn told(&self, seat: i64) -> Told {
        Told {
            turn: self.turn(seat),
            plays: self.seats[index(seat)].plays.len() as u16,
        }
    }

    /// Les plays de celles de ces cartes que `seat` a jouées.
    pub(super) fn plays_of<'a>(&self, seat: i64, cards: impl IntoIterator<Item = &'a String>) -> Vec<u16> {
        let entries = cards.into_iter().filter_map(|card| self.entry(card));

        entries
            .filter(|entry| entry.seat == seat)
            .map(|entry| entry.play)
            .collect()
    }

    /// Si la carte du play `body` de `seat`, partie au pas `step` quand il en était à `told`, a cassé une chaîne
    /// (`counters.md#chaine`) : deux ou trois cartes déjà liées dont elle était, la fenêtre ouverte, que rien n'a prolongées
    /// ensuite et dont la fenêtre s'est fermée avant la fin de la partie. `turns` : combien de tours le siège a eus, le dernier coupé
    /// ou non.
    pub(super) fn broken(&self, seat: i64, body: u16, told: Told, step: usize, turns: (usize, bool)) -> bool {
        let Seat { found, plays, .. } = &self.seats[index(seat)];
        let (played, cut) = turns;
        let turn = |play: usize| usize::from(plays[play].turn);
        let near = |first: usize, play: &usize| turn(*play) <= turn(first) + WIDEST;
        // Le premier des deux plays, le second, et le lien fait au tour du second, avant ce pas si `before`.
        let linked = |one: usize, other: usize, before: bool| {
            found.links.iter().any(|link| {
                (usize::from(link.from.min(link.to)), usize::from(link.from.max(link.to))) == (one, other)
                    && usize::from(link.turn) == turn(other)
                    && (!before || link.step < step)
            })
        };
        let ended = |chain: &[usize]| {
            let mut next = (chain[chain.len() - 1] + 1..plays.len()).take_while(|play| near(chain[0], play));
            chain.iter().any(|&play| plays[play].body == body)
                && !next.any(|next| turn(next) <= played && chain.iter().any(|&play| linked(play, next, false)))
        };
        let closes = |first: usize| {
            let last = turn(first) + WIDEST;
            usize::from(told.turn) <= last && (last < played || (last == played && !cut))
        };

        let made = usize::from(told.plays);

        (0..made).filter(|&first| closes(first)).any(|first| {
            let after = |play: usize| (play + 1..made).take_while(move |next| near(first, next));
            after(first)
                .filter(|&second| linked(first, second, true))
                .any(|second| {
                    ended(&[first, second])
                        || after(second).any(|third| {
                            (linked(first, third, true) || linked(second, third, true))
                                && ended(&[first, second, third])
                        })
                })
        })
    }

    pub(super) fn entry(&self, card: &str) -> Option<Entry> {
        self.entries.get(card).copied()
    }

    fn links(&mut self, from: Option<Entry>, to: Option<Entry>, form: Form) {
        let (Some(from), Some(to)) = (from, to) else { return };
        if from.seat != to.seat || from.play == to.play {
            return;
        }
        let link = Link {
            from: from.play,
            to: to.play,
            form,
            turn: self.turn(from.seat),
            step: self.step,
        };
        let links = &mut self.seats[index(from.seat)].found.links;
        // Le même fait refait plus tard ne dit rien de plus : le premier est gardé, le seul qui puisse être à temps.
        if !links
            .iter()
            .any(|one| (one.from, one.to, one.form) == (link.from, link.to, form))
        {
            links.push(link);
        }
    }

    /// `card` est jouée, appelée ou, avec `activated`, activée par `seat`, à quelque tour que ce soit. Rend son play.
    fn plays(&mut self, seat: i64, card: &str, activated: bool) -> Entry {
        let held = if activated {
            None
        } else {
            self.entries.remove(card);
            self.seats[index(seat)].held.remove(card)
        };
        let turn = self.turn(seat);
        let body = self.entry(card).map(|entry| entry.play);
        let told = self.told(1 - seat);
        let of = &mut self.seats[index(seat)];
        let play = of.plays.len() as u16;
        of.plays.push(Played {
            turn,
            body: body.unwrap_or(play),
            told,
        });
        if let Some(Held { by, with, turn, step }) = held {
            of.found.brought.push(Brought {
                play,
                by,
                with,
                turn,
                step,
            });
        }
        let entry = Entry { seat, play };
        if !activated {
            self.entries.insert(card.to_owned(), entry);
        }

        entry
    }

    pub(super) fn stepped(&mut self, step: &StepTaken) -> Result<(), Guard> {
        let mut act = Act::None;
        match &step.revealed {
            Revealed::InstructionResolved {
                effect, at, done, body, ..
            } => act = self.resolved(step, *effect, at, *done, body),
            Revealed::DelayedRestricted { effect, restricted, .. } if !restricted.is_empty() => {
                let source = self.acts(*effect);
                for card in restricted.iter().flat_map(|one| &one.cards) {
                    self.links(source, self.entry(card), Form::Targeted);
                }
            }
            Revealed::TriggerCreated { effect, created, .. } => {
                let source = self.acts(*effect);
                self.created.push((created.card.clone(), created.at.clone(), source));
            }
            Revealed::PreventedInstruction { effect, .. } => {
                self.acts(*effect);
            }
            _ => {}
        }

        self.appeared(&step.state, &act, None)
    }

    pub(super) fn answered(&mut self, fact: &Fact, after: &GameState) -> Result<(), Guard> {
        use ActionKind::*;
        let seat = fact.seat();
        let Some(card) = fact.designates().first() else {
            return self.appeared(after, &Act::None, None);
        };
        let mut act = Act::None;
        let mut activation = None;
        match fact.option() {
            PlayUnit | PlayGear | PlayProgram | PlayLegend | GoSolo | CallLegend | ReactCallLegend
            | ReactPlayProgram => {
                let play = Some(self.plays(seat, card, false));
                match (fact.option(), fact.designates().get(1)) {
                    (PlayGear, Some(holder)) => self.links(play, self.entry(holder), Form::Equipped),
                    // Elle entre au field avec les Gears qu'elle portait (4.12) : c'est ce play-ci qui les porte désormais.
                    (PlayLegend | GoSolo, _) => {
                        let field = &after.seats[index(seat)].zones.field;
                        for gear in field.iter().filter(|one| one.equipped_to.as_ref() == Some(card)) {
                            self.links(self.entry(&gear.id), play, Form::Equipped);
                        }
                    }
                    _ => {}
                }
            }
            Activate | ReactActivate => {
                let play = Some(self.plays(seat, card, true));
                activation = Some((card.as_str(), play));
                if spends(self.book, fact, after)? {
                    act = Act::By {
                        verb: Verb::Spend,
                        cards: vec![card],
                        play,
                    };
                }
            }
            SellForTurn => {
                self.seats[index(seat)].held.remove(card);
            }
            _ => {}
        }

        self.appeared(after, &act, activation)
    }

    /// Une instruction de cet effet s'exécute : ce qui l'a déclenché l'a servi. Rend le play de sa source.
    fn acts(&mut self, effect: i64) -> Option<Entry> {
        let of = self.effects.get_mut(&effect)?;
        let first = !std::mem::replace(&mut of.acted, true);
        let (source, with) = (of.source, of.with);
        if let (true, Some(play), Some(source)) = (first, with, source) {
            let seat = source.seat;
            self.links(Some(Entry { seat, play }), Some(source), Form::Triggered);
        }

        source
    }

    /// Une instruction résolue. Sans `done`, elle n'a trouvé rien à faire : elle ne s'est pas exécutée (10.6.1).
    fn resolved<'a>(
        &mut self,
        step: &'a StepTaken,
        effect: i64,
        at: &'a str,
        done: bool,
        body: &'a InstructionBody,
    ) -> Act<'a> {
        let Some(seat) = step.seat else { return Act::None };
        let source = if done { self.acts(effect) } else { None };
        let bound = || bound(&step.state, at);
        let mut touched: Vec<&String> = Vec::new();
        let mut act = Act::None;
        match body {
            InstructionBody::Played { cards, holder, .. } => {
                for card in cards {
                    let play = Some(self.plays(seat, card, false));
                    self.links(source, play, Form::Played);
                    let holder = holder.as_ref().and_then(|holder| self.entry(holder));
                    self.links(play, holder, Form::Equipped);
                }
            }
            InstructionBody::Called { card, .. } => {
                let play = Some(self.plays(seat, card, false));
                self.links(source, play, Form::Played);
            }
            InstructionBody::Defeated { defeated, .. } => {
                touched.extend(defeated.iter().map(|one| &one.card));
                act = Act::By {
                    verb: Verb::Defeat,
                    cards: defeated.iter().map(|one| one.card.as_str()).collect(),
                    play: source,
                };
            }
            InstructionBody::Turned { verb, turned, .. } => {
                touched.extend(turned);
                if *verb == "spend" {
                    act = Act::By {
                        verb: Verb::Spend,
                        cards: turned.iter().map(String::as_str).collect(),
                        play: source,
                    };
                }
            }
            InstructionBody::Given { cards, .. }
            | InstructionBody::Used { cards, .. }
            | InstructionBody::Restricted { cards, .. } => touched.extend(cards),
            InstructionBody::GivenEffects { .. } => touched.extend(bound()),
            InstructionBody::Moved { moved } | InstructionBody::MovedAfterPlayed { moved, .. } => {
                // Les Gears partis avec leur porteur sont montrés aussi : seules les cartes désignées sont liées à la place.
                let left = |one: &&InstructionMoved| {
                    ["field", "legends"].contains(&one.from.as_str()) && bound().any(|card| *card == one.card)
                };
                touched.extend(moved.iter().filter(left).map(|one| &one.card));
                for one in moved.iter().filter(|one| one.from == "hand") {
                    self.seats[index(one.seat)].held.remove(&one.card);
                }
                let taken = moved.iter().filter(|one| one.to == "hand");
                self.holds(
                    source,
                    effect,
                    taken.filter(|one| one.seat == seat).map(|one| &one.card),
                );
            }
            // `draw` ne montre rien : ses cartes sont dans ce qu'il a lié.
            InstructionBody::Nothing if done => {
                let hand = &step.state.seats[index(seat)].zones.hand;
                let drawn = bound().filter(|id| hand.iter().any(|card| card.id == **id));
                self.holds(source, effect, drawn);
            }
            _ => {}
        }
        for card in touched {
            self.links(source, self.entry(card), Form::Targeted);
        }

        act
    }

    /// Cet effet vient de mettre ces cartes dans la main de son siège.
    fn holds<'a>(&mut self, source: Option<Entry>, effect: i64, cards: impl Iterator<Item = &'a String>) {
        let Some(Entry { seat, play }) = source else { return };
        let held = Held {
            by: play,
            with: self.effects.get(&effect).and_then(|effect| effect.with),
            turn: self.turn(seat),
            step: self.step,
        };
        let hand = &mut self.seats[index(seat)].held;
        hand.extend(cards.map(|card| (card.clone(), held)));
    }

    /// Les effets que ce pas a fait naître, et le pas est fini.
    fn appeared(
        &mut self,
        state: &GameState,
        act: &Act<'_>,
        activation: Option<(&str, Option<Entry>)>,
    ) -> Result<(), Guard> {
        let effects = &state.effects;
        if effects.sequence > self.sequence {
            let resolving = effects.resolving.iter().map(|one| &one.effect);
            let seen = self.sequence;
            for one in effects.pending.iter().chain(resolving).filter(|one| one.id > seen) {
                let effect = self.born(one, act, activation)?;
                self.effects.insert(one.id, effect);
            }
            self.sequence = effects.sequence;
        }
        self.step += 1;

        Ok(())
    }

    fn born(
        &mut self,
        one: &EffectInstance,
        act: &Act<'_>,
        activation: Option<(&str, Option<Entry>)>,
    ) -> Result<Effect, Guard> {
        let card = one.source.id.as_str();
        let source = match (&one.node, one.trigger, activation) {
            // Un déclencheur créé plus tôt : l'effet est celui de la carte qui l'a créé, telle qu'elle était jouée alors.
            (Some(node), _, _) => {
                let created = self.created.iter().position(|(of, at, _)| of == card && at == node);
                created.and_then(|at| self.created.remove(at).2)
            }
            (None, None, Some((activated, play))) if activated == card => play,
            _ => self.entry(card),
        };
        let source = source.filter(|source| source.seat == one.controller);
        let with = match source {
            Some(source) => self.cause(one, act)?.filter(|cause| cause.seat == source.seat),
            None => None,
        };

        Ok(Effect {
            source,
            with: with.map(|cause| cause.play),
            acted: false,
        })
    }

    /// Le play qui a fait l'événement de cette capacité ([lequel](self#la-cause)).
    fn cause(&self, one: &EffectInstance, act: &Act<'_>) -> Result<Option<Entry>, Guard> {
        let Some(trigger) = one.trigger.filter(|_| one.node.is_none()) else {
            return Ok(None);
        };
        let line = ability::line(self.book, &one.source.card, one.line, one.id)?;
        let triggers = line.ability.as_ref().map(|ability| ability.triggers.as_slice());
        let Some(Trigger::Text(text)) = triggers.and_then(|triggers| triggers.get(trigger as usize)) else {
            return Ok(None);
        };
        let Some(EventNode::Event(event)) = &text.event else {
            return Ok(None);
        };
        let at = format!("triggers.{trigger}.event.target");
        let bound = one.bound.iter().find(|bound| bound.at == at);
        let Some(card) = bound.and_then(|bound| bound.cards.first()) else {
            return Ok(None);
        };

        Ok(match act {
            _ if event.verbs.contains(&Verb::Play) => self.entry(card),
            Act::By { verb, cards, play } if event.verbs.contains(verb) && cards.contains(&card.as_str()) => *play,
            _ => None,
        })
    }
}
