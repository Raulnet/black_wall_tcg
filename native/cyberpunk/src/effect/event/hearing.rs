//! `Effect\Event\Hearing` — qui entend un événement, et ce que cela rend en attente (10.16.1, 10.16.2) : chaque
//! ligne d'une carte dont le déclencheur écrit en mots est rencontré ([`EventMatch`]), à la fois.
//!
//! - **Où un déclencheur travaille** : une Unit ou une Legend au terrain, une Legend face visible au Legends area,
//!   un Gear équipé là pour une ligne que son porteur porte (11.9.4, 4.11.3) — jamais la main, le deck, le trash,
//!   les Eddies, une Legend face cachée. Les auditeurs se lisent sur l'état AVANT l'événement quand il a déplacé une
//!   pièce (10.10.1), en attente sur l'état après, contrôlés par le siège qui les controlled là.
//! - **« The first time … each turn »** (`first_time_each_turn`) est une condition du déclencheur : la première
//!   occurrence du tour, lue pour CHAQUE copie de la partie, en jeu ou non, écrit sa marque — la carte du corpus, sa
//!   ligne, le siège pour qui elle se lit, la pièce que « this » désigne — et seule une occurrence qui l'écrit
//!   déclenche, une fois.
//! - **Un événement qu'une condition regarde en arrière ce tour** écrit la même marque pour chaque copie, et ne rend
//!   rien en attente. La lecture syntaxique de ces conditions (`EventCondition::lookedBack()`) est portée ici avec
//!   l'audition qui l'appelle ; leur évaluation est la fiche 3.19 ([`condition`](crate::effect::condition)), qui ne
//!   fait que LIRE la marque écrite ici.
//! - **Les déclencheurs que les effets ont créés** ([`Awaited`]) sont entendus avant les lignes des cartes, dans
//!   l'ordre où ils ont été créés.
//! - **Un moment du tour** (« At the start of your turn », « At the end of your turn ») : chaque ligne des pièces en
//!   jeu du joueur du tour qui l'attend, une fois.
//!
//! **Un déclencheur dont les mots ne sont pas tous lus** ([`EventMatch::unread`]) n'est entendu de personne : sa
//! ligne n'est ni en attente ni comptée sautée, et le registre le nomme.

use std::collections::HashSet;

use crate::cards::ast::{CardAst, CardType, ConditionNode, EventNode, Line, LineGenre, OnlyEvent, Timing, Trigger};
use crate::cards::{Card, CardBook};
use crate::referee::NotPorted;
use crate::state::{Binding, GameState, TurnMark, ZoneKind};

use super::awaited::Awaited;
use super::listener::Listener;
use super::matching::{EVENTS, EventMatch, EventRead, Worded};
use super::occurrence::Occurrence;
use super::seen::{CARD_ZONES, Seen, controller_of};
use super::triggered::{PowerSource, Triggered};

/// Ce que `Hearing::heard()` et `Hearing::moment()` rendent : l'état avec les effets en attente et les marques
/// écrites, combien, et chaque fois une ligne non exécutée a été rencontrée (sa copie et sa carte).
pub struct Heard {
    pub state: GameState,
    pub count: i64,
    pub left: Vec<(String, String)>,
}

/// `Effect\Event\Hearing` — le lecteur qui fait entendre.
pub struct Hearing<'a> {
    book: &'a CardBook,
    triggered: Triggered<'a>,
    awaited: Awaited<'a>,
}

/// La clef de `TurnMark::key()` — ce que deux marques de la même première fois partagent.
pub fn turn_mark_key(mark: &TurnMark) -> String {
    format!(
        "{}#{}@{}:{}",
        mark.card,
        mark.line,
        mark.seat,
        mark.about.as_deref().unwrap_or("-")
    )
}

impl<'a> Hearing<'a> {
    pub fn new(book: &'a CardBook) -> Hearing<'a> {
        Hearing {
            book,
            triggered: Triggered::new(book),
            awaited: Awaited::new(book),
        }
    }

    /// `Hearing::heard()` — l'événement est arrivé : les lignes qu'il rencontre deviennent en attente, les marques
    /// s'écrivent. Les auditeurs se lisent sur `$before` s'il est donné (l'événement a déplacé une pièce), les
    /// marques et les effets sur `$after`.
    ///
    /// **Tout ce que l'événement rencontre est lu avant la première écriture** (E13/2.3) : sans `$before`, les auditeurs
    /// et la marge d'un « the next time » se lisent sur l'état d'AVANT ses propres marques, qui est `after` tant que rien
    /// n'y est écrit. Les effets rendus en attente, eux, se lisent sur l'état que les marques ont laissé.
    pub fn heard(
        &self,
        mut after: GameState,
        event: &Occurrence,
        before: Option<&GameState>,
    ) -> Result<Heard, NotPorted> {
        let read = before.unwrap_or(&after);
        let known: HashSet<String> = after.effects.once_per_turn.iter().map(turn_mark_key).collect();
        let mut marks: Vec<TurnMark> = Vec::new();
        let mut met: Vec<(Listener, i64, i64, Vec<Binding>)> = Vec::new();
        for (listener, line, index) in self.listeners(read)? {
            let Some(worded) = worded_at(line, index) else {
                continue;
            };
            if !EVENTS.contains(&worded.timing) {
                continue;
            }
            let first = worded.timing == Timing::FirstTimeEachTurn;
            if !first && !listener.in_play {
                continue;
            }
            let mut times = EventMatch::times(&worded, index as i64, event, &listener, self.book, read)?;
            if !times.is_empty() && first {
                let mark = TurnMark {
                    card: listener.card.clone(),
                    line: line.index,
                    seat: listener.seat,
                    about: EventMatch::about(&worded, &listener),
                    turn: after.turn,
                };
                if known.contains(&turn_mark_key(&mark)) {
                    continue;
                }
                push_mark(&mut marks, mark);
                times.truncate(1);
            }
            if listener.in_play {
                for bound in times {
                    met.push((listener.clone(), line.index, index as i64, bound));
                }
            }
        }
        self.looked_back_marks(read, event, after.turn, &known, &mut marks)?;
        let awaited = self.awaited.heard(&after, event, read)?;

        after.effects.once_per_turn.extend(marks);
        let awaited = awaited.pended(&mut after);
        let pended = self.pended(after, met, before)?;

        Ok(Heard {
            state: pended.state,
            count: pended.count + awaited,
            left: pended.left,
        })
    }

    /// `Hearing::lookedBackMarks()` — E8/2.23.2 : les marques des lignes dont la condition regarde ce tour en
    /// arrière et que `$event` rencontre — écrites, jamais en attente —, celles que le tour a déjà laissées de côté.
    fn looked_back_marks(
        &self,
        read: &GameState,
        event: &Occurrence,
        turn: i64,
        known: &HashSet<String>,
        marks: &mut Vec<TurnMark>,
    ) -> Result<(), NotPorted> {
        for (listener, line, looked) in self.looking_back(read)? {
            let worded = looked.worded();
            if EventMatch::times(&worded, 0, event, &listener, self.book, read)?.is_empty() {
                continue;
            }
            let mark = TurnMark {
                card: listener.card.clone(),
                line: line.index,
                seat: listener.seat,
                about: EventMatch::about(&worded, &listener),
                turn,
            };
            if !known.contains(&turn_mark_key(&mark)) {
                push_mark(marks, mark);
            }
        }

        Ok(())
    }

    /// `Hearing::moment()` — 8.6.2.2, 8.16.1 : les lignes des pièces en jeu de `$seat` qui attendent ce moment de
    /// son tour, chacune en attente une fois.
    pub fn moment(&self, state: GameState, timing: Timing, seat: i64) -> Result<Heard, NotPorted> {
        let mut met: Vec<(Listener, i64, i64, Vec<Binding>)> = Vec::new();
        for (listener, line, index) in self.listeners(&state)? {
            let Some(worded) = worded_at(line, index) else {
                continue;
            };
            if listener.in_play && listener.seat == seat && worded.timing == timing {
                met.push((listener.clone(), line.index, index as i64, Vec::new()));
            }
        }

        self.pended(state, met, None)
    }

    /// `Hearing::pended()` — chaque ligne rencontrée devenue en attente par `Triggered::line()`, ou laissée sautée
    /// et nommées (ADR 0692). `$read` dit l'état où la Power et le siège se lisent (l'état d'avant, quand l'événement
    /// a déplacé une pièce), `None` les lit là où la carte se tient maintenant.
    fn pended(
        &self,
        mut state: GameState,
        met: Vec<(Listener, i64, i64, Vec<Binding>)>,
        read: Option<&GameState>,
    ) -> Result<Heard, NotPorted> {
        let mut count = 0;
        let mut left = Vec::new();
        for (listener, line, index, bound) in met {
            // `$power = null === $read ? null : Seen::of($read, ...)?->power` — lu PARESSEUSEMENT dans
            // `Triggered::line()`, seulement si la ligne se pend : une Power que personne ne garde n'a aucun effet.
            let seen = match read {
                Some(read) => Seen::of(read, &listener.id)?,
                None => None,
            };
            let seat = read.map(|_| listener.seat);
            let power = match (read, &seen) {
                (Some(read), Some(seen)) => PowerSource::Given(read, seen),
                _ => PowerSource::Here,
            };
            match self
                .triggered
                .line(&state, &listener.id, line, index, bound, seat, power)?
            {
                None => left.push((listener.id.clone(), listener.card.clone())),
                Some(effect) => {
                    state.effects.sequence = effect.id;
                    state.effects.pending.push(effect);
                    count += 1;
                }
            }
        }

        Ok(Heard { state, count, left })
    }

    /// `Hearing::listeners()` — chaque copie de la partie avec une ligne dont le déclencheur est écrit en mots,
    /// avec cette ligne et l'index du déclencheur. Toutes les zones qui tiennent des cartes, les deux sièges, dans
    /// l'ordre des `case` de `ZoneKind`.
    fn listeners(&self, state: &GameState) -> Result<Vec<(Listener, &'a Line, usize)>, NotPorted> {
        let mut found = Vec::new();
        for seat in &state.seats {
            for zone in CARD_ZONES {
                let area = match zone {
                    ZoneKind::Hand => &seat.zones.hand,
                    ZoneKind::Deck => &seat.zones.deck,
                    ZoneKind::Field => &seat.zones.field,
                    ZoneKind::Legends => &seat.zones.legends,
                    ZoneKind::Eddies => &seat.zones.eddies,
                    ZoneKind::Trash => &seat.zones.trash,
                    ZoneKind::Removed => &seat.zones.removed,
                    ZoneKind::Fixer | ZoneKind::Gig => continue,
                };
                for card in area {
                    let known = self.known(&card.card)?;
                    for worded in known.worded() {
                        let line = &known.ast.lines[worded.line];
                        let listener = self.listener(state, seat.seat, zone, card, known, line)?;
                        found.push((listener, line, worded.trigger));
                    }
                }
            }
        }

        Ok(found)
    }

    /// `Hearing::listener()` — la copie comme auditrice : son contrôleur, ce que « this » y désigne, si ses
    /// déclencheurs travaillent là où elle se tient.
    fn listener(
        &self,
        state: &GameState,
        seat: i64,
        zone: ZoneKind,
        card: &crate::state::CardInstance,
        known: &Card,
        line: &Line,
    ) -> Result<Listener, NotPorted> {
        let printed = known
            .characteristics()
            .map_err(|error| NotPorted::new(format!("la carte `{}` ({error})", card.card)))?;
        let borne = printed.card_type == CardType::Gear && line.bearer.is_some();
        let self_ = if borne {
            card.equipped_to.clone().unwrap_or_else(|| card.id.clone())
        } else {
            card.id.clone()
        };
        let board = zone == ZoneKind::Field || (zone == ZoneKind::Legends && card.face_up);
        let in_play = board
            && printed.card_type != CardType::Program
            && (printed.card_type != CardType::Gear || card.equipped_to.is_some());
        let controller = controller_of(state, &card.id).unwrap_or(seat);

        Ok(Listener {
            id: card.id.clone(),
            card: card.card.clone(),
            seat: controller,
            self_,
            in_play,
        })
    }

    /// `Hearing::lookingBack()` — E8/2.23.2 : chaque copie avec une ligne dont une condition regarde ce tour en
    /// arrière, avec cette ligne et le déclencheur qui l'attendrait.
    fn looking_back(&self, state: &GameState) -> Result<Vec<(Listener, &'a Line, &'a LookedBack)>, NotPorted> {
        let mut found = Vec::new();
        for seat in &state.seats {
            for zone in CARD_ZONES {
                let area = match zone {
                    ZoneKind::Hand => &seat.zones.hand,
                    ZoneKind::Deck => &seat.zones.deck,
                    ZoneKind::Field => &seat.zones.field,
                    ZoneKind::Legends => &seat.zones.legends,
                    ZoneKind::Eddies => &seat.zones.eddies,
                    ZoneKind::Trash => &seat.zones.trash,
                    ZoneKind::Removed => &seat.zones.removed,
                    ZoneKind::Fixer | ZoneKind::Gig => continue,
                };
                for card in area {
                    let known = self.known(&card.card)?;
                    for looked in known.looked_back() {
                        let line = &known.ast.lines[looked.line];
                        let listener = self.listener(state, seat.seat, zone, card, known, line)?;
                        found.push((listener, line, looked));
                    }
                }
            }
        }

        Ok(found)
    }

    /// La carte du corpus suivi, « non porté » quand il ne la porte pas.
    fn known(&self, slug: &str) -> Result<&'a Card, NotPorted> {
        self.book
            .card_of(slug)
            .ok_or_else(|| NotPorted::new(format!("la carte `{slug}`, absente du corpus suivi")))
    }
}

/// Un déclencheur écrit en mots et lu en entier : la position de sa ligne dans `ast.lines`, son index dans la ligne.
#[derive(Debug, Clone, Copy)]
pub(crate) struct WordedTrigger {
    line: usize,
    trigger: usize,
}

/// `Hearing::worded()` — les lignes d'une carte dont un déclencheur est écrit en mots et lu en entier : le genre
/// `triggered`, un déclencheur en clair (`timing` porté, pas un mot-clef), et [`EventMatch::unread`] nul. Ne dépend que
/// de la carte : calculé une fois, au chargement du livre (E13/2.2).
pub(crate) fn worded(ast: &CardAst) -> Vec<WordedTrigger> {
    let mut found = Vec::new();
    for (position, line) in ast.lines.iter().enumerate() {
        if line.genre != LineGenre::Triggered {
            continue;
        }
        let Some(ability) = &line.ability else {
            continue;
        };
        for (index, trigger) in ability.triggers.iter().enumerate() {
            let Some(worded) = worded_trigger(trigger) else {
                continue;
            };
            if EventMatch::unread(&worded).is_none() {
                found.push(WordedTrigger {
                    line: position,
                    trigger: index,
                });
            }
        }
    }

    found
}

/// `Hearing::lookedBack()` — `EventCondition::lookedBack()` : les conditions d'une ligne qui regardent ce tour en
/// arrière (`test` `event`, durée `this_turn`), chacune comme le déclencheur « first time … each turn » qui
/// l'attendrait, retenu quand [`EventMatch::unread`] le lit en entier. Lecture syntaxique portée avec
/// l'audition ; l'évaluation de la condition est la fiche 3.19, qui lit la marque écrite ici. Ne dépend que de la
/// carte : calculé une fois, au chargement du livre (E13/2.2).
pub(crate) fn looked_back(ast: &CardAst) -> Vec<LookedBack> {
    let mut found = Vec::new();
    for (position, line) in ast.lines.iter().enumerate() {
        let Some(ability) = &line.ability else {
            continue;
        };
        let mut conditions: Vec<Option<&ConditionNode>> = vec![ability.condition.as_ref()];
        conditions.extend(ability.effects.iter().map(crate::effect::asked::node_condition));
        for condition in conditions {
            let Some(ConditionNode::Condition(condition)) = condition else {
                continue;
            };
            if condition.test != crate::cards::ast::ConditionTest::Event {
                continue;
            }
            let Some(OnlyEvent::Event(event)) = &condition.event else {
                continue;
            };
            if event.duration != Some(crate::cards::ast::Duration::ThisTurn) {
                continue;
            }
            // `EventCondition::trigger()` : la durée retirée, le déclencheur synthétisé « first time ».
            let mut synthesized = (*event).clone();
            synthesized.duration = None;
            let looked = LookedBack {
                line: position,
                event: synthesized,
                text: condition.text.clone(),
            };
            if EventMatch::unread(&looked.worded()).is_none() {
                found.push(looked);
            }
        }
    }

    found
}

/// Une condition qui regarde ce tour en arrière, telle que `EventCondition::trigger()` la synthétise : la position de
/// sa ligne dans `ast.lines`, son événement sans sa durée, et son texte.
#[derive(Debug, Clone)]
pub(crate) struct LookedBack {
    line: usize,
    event: crate::cards::ast::Event,
    text: String,
}

impl LookedBack {
    /// Le déclencheur « first time … each turn » qui attendrait cet événement.
    fn worded(&self) -> Worded<'_> {
        Worded {
            timing: Timing::FirstTimeEachTurn,
            event: EventRead::Event(&self.event),
            text: &self.text,
        }
    }
}

/// Une marque ajoutée à la collection, dédoublonnée par sa clef — le tableau associatif du PHP, où une clef déjà
/// vue garde sa position.
pub(crate) fn push_mark(marks: &mut Vec<TurnMark>, mark: TurnMark) {
    let key = turn_mark_key(&mark);
    if let Some(one) = marks.iter_mut().find(|one| turn_mark_key(one) == key) {
        *one = mark;
    } else {
        marks.push(mark);
    }
}

/// Le déclencheur d'une ligne à cet index, vu comme un déclencheur écrit en mots — `None` pour un mot-clef ou un
/// nœud non lu (leur `timing` est `null` en PHP, donc pas « écrit en mots »).
fn worded_at(line: &Line, index: usize) -> Option<Worded<'_>> {
    let ability = line.ability.as_ref()?;
    let trigger = ability.triggers.get(index)?;
    worded_trigger(trigger)
}

/// Un déclencheur du CardAst vu comme un déclencheur écrit en mots.
fn worded_trigger(trigger: &Trigger) -> Option<Worded<'_>> {
    let Trigger::Text(text) = trigger else {
        return None;
    };
    let event = match &text.event {
        None => EventRead::Null,
        Some(EventNode::Event(event)) => EventRead::Event(event),
        Some(EventNode::Unparsed(_)) => EventRead::Unparsed,
    };

    Some(Worded {
        timing: text.timing,
        event,
        text: &text.text,
    })
}
