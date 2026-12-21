//! `Turn\Triggering` — les déclencheurs du tour (cyberpunk E8/2.13, E8/2.18, fiche E11/3.29) : un mot-clef
//! rencontré par un geste ([`reach`]), un événement arrivé ([`heard`]), un moment du tour ([`moment`]), une pièce
//! dépensée ([`spent`]) ou vaincue ([`defeated`]). Chaque ligne rencontrée devient en attente ou reste sautée et
//! nommée ([`Reached`]).
//!
//! Le moteur PHP fait foi : les genres sautés, l'ordre des émissions et les états lus (avant ou après) sont ceux de
//! `Game\Turn\Triggering.php`.

use std::collections::BTreeMap;

use crate::cards::ast::{Timing, TriggerKeyword, Verb};
use crate::cards::{AttackTrigger, CardBook};
use crate::effect::event::hearing::Heard;
use crate::effect::event::occurrence::Occurrence;
use crate::effect::event::seen::{Seen, zone_of};
use crate::effect::event::triggered::Triggered;
use crate::effect::event::{Hearing, matching};
use crate::referee::NotPorted;
use crate::state::{CardInstance, GameState, ZoneKind};

use super::index;
use super::skipped::{Reached, SkippedEffect, SkippedGenre};

/// `Turn\Triggering` — le point d'entrée unique des déclencheurs du tour.
pub struct Triggering<'a> {
    book: &'a CardBook,
    hearing: Hearing<'a>,
    triggered: Triggered<'a>,
}

impl<'a> Triggering<'a> {
    pub fn new(book: &'a CardBook) -> Triggering<'a> {
        Triggering {
            book,
            hearing: Hearing::new(book),
            triggered: Triggered::new(book),
        }
    }

    /// `Triggering::reach()` — sur chaque carte atteinte, dans l'ordre, les lignes que ce mot-clef déclenche
    /// deviennent en attente ; toute autre ligne sur ce mot-clef reste sautée et nommée (ADR 0692), une fois par
    /// carte qui en laisse une. `$controller` et `$powers` disent ce que les pièces ÉTAIENT quand elles viennent de
    /// quitter la zone qui les donnait (`defeated`).
    pub fn reach(
        &self,
        state: &GameState,
        genre: SkippedGenre,
        reached: &[CardInstance],
        controller: Option<i64>,
        powers: &BTreeMap<String, i64>,
    ) -> Result<Reached, NotPorted> {
        let keyword = match genre {
            SkippedGenre::Play => TriggerKeyword::Play,
            SkippedGenre::Call => TriggerKeyword::Call,
            SkippedGenre::Attack => TriggerKeyword::Attack,
            SkippedGenre::Defeated => TriggerKeyword::Defeated,
            _ => {
                return Err(NotPorted::new(format!(
                    "`{}` is no trigger keyword (10.17).",
                    genre.as_str()
                )));
            }
        };
        let mut state = state.clone();
        let mut count = 0;
        let mut skipped = Vec::new();
        for card in reached {
            if !self.prints(card, genre)? {
                continue;
            }
            // E8/2.23.5, 11.6.3 : le porteur d'un Gear vaincu avec lui.
            let holder = if genre == SkippedGenre::Defeated {
                card.equipped_to.clone()
            } else {
                None
            };
            let power = powers.get(&card.id).copied();
            let pended = self
                .triggered
                .pend(&state, keyword, &card.id, controller, power, holder.as_deref())?;
            state = pended.state;
            count += pended.count;
            if pended.left {
                skipped.push(SkippedEffect::new(card.id.clone(), card.card.clone(), genre));
            }
        }

        Ok(Reached { state, count, skipped })
    }

    /// `Triggering::heard()` — L'UNIQUE entrée des déclencheurs écrits en mots, appelée là où le moteur fait la
    /// chose : chaque ligne que l'événement rencontre devient en attente, ou reste sautée et nommée, son genre celui
    /// du moment.
    pub fn heard(
        &self,
        after: &GameState,
        event: &Occurrence,
        before: Option<&GameState>,
    ) -> Result<Reached, NotPorted> {
        let heard = self.hearing.heard(after, event, before)?;
        let genre = match event.verb {
            Verb::Steal => SkippedGenre::Steal,
            Verb::WinFight | Verb::LoseFight => SkippedGenre::Fight,
            Verb::Defeat => SkippedGenre::Defeated,
            Verb::Attack => SkippedGenre::Attack,
            Verb::Play => SkippedGenre::Play,
            Verb::Spend => SkippedGenre::Spend,
            Verb::Use => SkippedGenre::Use,
            _ => SkippedGenre::Adjust,
        };

        Ok(reached(heard, genre))
    }

    /// `Triggering::moment()` — un moment du tour de `$seat` (« At the start of your turn », « At the end of your
    /// turn ») : chaque ligne de ses pièces en jeu qui l'attend devient en attente une fois.
    pub fn moment(&self, state: &GameState, timing: Timing, seat: i64) -> Result<Reached, NotPorted> {
        let heard = self.hearing.moment(state, timing, seat)?;
        let genre = if timing == Timing::EndOfYourTurn {
            SkippedGenre::EndOfTurn
        } else {
            SkippedGenre::StartOfTurn
        };

        Ok(reached(heard, genre))
    }

    /// `Triggering::spent()` — 3.6 : chacune de `$ids` qui est une Unit ou une Legend au terrain ou au Legends area
    /// vient d'être dépensée — par une attaque déclarée, un coût payé, un effet —, un événement `spend` chacune
    /// (10.16.3), lue sur l'état que les événements précédents ont laissé.
    pub fn spent(&self, state: &GameState, ids: &[String]) -> Result<Reached, NotPorted> {
        let mut reached = Reached {
            state: state.clone(),
            count: 0,
            skipped: Vec::new(),
        };
        for id in ids {
            let Some(seen) = Seen::of(&reached.state, id)? else {
                continue;
            };
            let zone = zone_of(&reached.state, index(seen.seat), id);
            if !matches!(zone, Some(ZoneKind::Field) | Some(ZoneKind::Legends)) {
                continue;
            }
            let event = Occurrence {
                verb: Verb::Spend,
                seat: seen.seat,
                actor: None,
                target: Some(seen),
                dice: Vec::new(),
                keyword: None,
            };
            let next = self.heard(&reached.state, &event, None)?;
            reached = reached.then(Some(next));
        }

        Ok(reached)
    }

    /// `Triggering::defeated()` — 11.6, 11.6.2 : `$id` vient d'être vaincue, par `$seat` (l'Unit adverse, ou le
    /// contrôleur de l'effet) : « an ARASAKA Unit is defeated », lu sur ce qu'elle ÉTAIT avant (10.10.1).
    pub fn defeated(
        &self,
        before: &GameState,
        after: &GameState,
        id: &str,
        seat: i64,
    ) -> Result<Option<Reached>, NotPorted> {
        let Some(seen) = Seen::of(before, id)? else {
            return Ok(None);
        };
        let event = Occurrence {
            verb: Verb::Defeat,
            seat,
            actor: None,
            target: Some(seen),
            dice: Vec::new(),
            keyword: None,
        };

        Ok(Some(self.heard(after, &event, Some(before))?))
    }

    /// `Triggering::prints()` — la carte imprime-t-elle ce genre de déclencheur (`Characteristics::$play`,
    /// `$call`, `prints(Trigger::Attack)`, `prints(Trigger::Defeated)`).
    fn prints(&self, card: &CardInstance, genre: SkippedGenre) -> Result<bool, NotPorted> {
        let printed = matching::characteristics(self.book, &card.card)?;
        Ok(match genre {
            SkippedGenre::Play => printed.play,
            SkippedGenre::Call => printed.call,
            SkippedGenre::Attack => printed.triggers.contains(&AttackTrigger::Attack),
            SkippedGenre::Defeated => printed.triggers.contains(&AttackTrigger::Defeated),
            _ => {
                return Err(NotPorted::new(format!(
                    "`{}` is no trigger keyword (10.17).",
                    genre.as_str()
                )));
            }
        })
    }
}

/// Ce que `Hearing` a laissé, rendu comme un `Reached` du genre du moment — les lignes non exécutées rencontrées
/// nommées sautées (ADR 0692).
fn reached(heard: Heard, genre: SkippedGenre) -> Reached {
    Reached {
        state: heard.state,
        count: heard.count,
        skipped: heard
            .left
            .into_iter()
            .map(|(id, card)| SkippedEffect::new(id, card, genre))
            .collect(),
    }
}
