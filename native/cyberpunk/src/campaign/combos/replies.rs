//! Le contre d'une issue (cyberpunk E17/2.2, `document/engine/combos.md#contre`) : ce que l'adversaire a joué, appelé ou activé, et les
//! {Blocker} qu'il a utilisés, entre la dernière carte du début et celle qui le suit, ou jusqu'à la fermeture de la fenêtre ou la fin de
//! la partie.
//!
//! **C'est un relevé, pas une cause** : il dit ce qui a été joué pendant ce temps, jamais que l'issue en vient.
//!
//! <a id="ordre"></a>
//! **L'ordre se lit de l'autre siège.** Les plays de chaque siège sont rangés à part ; chaque carte adverse garde donc où en était celui
//! du début quand elle a été jouée ([`Told`]) : son tour, et combien de plays il avait faits. Elle est après le play de rang `r` si ce
//! nombre dépasse `r`.
//!
//! <a id="marque"></a>
//! **Ses cartes qui ont fait un counter y sont marquées**, des seuls actes que [`crate::count`] a gardés et qui ont eu lieu dans le même
//! intervalle. Rien n'est relevé une seconde fois : ce sont les actes que [`super::counters`] compte pour l'autre siège.

use std::collections::BTreeMap;

use serde::{Serialize, Serializer};

use super::counters::{Named, add, name};
use super::record::Taken;
use crate::count::{Amounts, Stance, Target, Told, catalogue};

/// Le temps d'une issue, dit par le siège du début.
#[derive(Debug, Clone, Copy)]
pub(super) struct Interval {
    /// Le rang de la dernière carte du début.
    after: usize,
    /// Le rang de celle qui suit, s'il y en a une.
    next: Option<usize>,
    /// Le dernier tour de la fenêtre.
    last: usize,
}

/// `counter`.
#[derive(Debug, Default, Serialize)]
pub(super) struct Replies {
    /// Les parties où il n'a rien joué.
    none: i64,
    /// Par carte, dans l'ordre du catalogue, qui est celui de leurs noms.
    #[serde(serialize_with = "cards")]
    cards: BTreeMap<u16, Replied>,
}

#[derive(Debug, Default)]
struct Replied {
    games: i64,
    marks: BTreeMap<Named, Mark>,
}

/// Ce que la carte a pris dans l'intervalle, sous une forme et des cibles.
#[derive(Debug)]
struct Mark {
    form: Stance,
    reduced: [i64; 6],
    games: i64,
}

/// `counter.cards[]`.
#[derive(Serialize)]
struct Row<'a> {
    card: &'static str,
    games: i64,
    /// Aucune, la clef n'est pas écrite.
    #[serde(skip_serializing_if = "Vec::is_empty")]
    counters: Vec<Marked<'a>>,
}

/// `counter.cards[].counters[]`.
#[derive(Serialize)]
struct Marked<'a> {
    form: Stance,
    #[serde(serialize_with = "reduced")]
    reduced: &'a [i64; 6],
    games: i64,
}

#[derive(Serialize)]
struct Reduced {
    target: Target,
    total: i64,
}

impl Interval {
    /// Rien ne suit le play `after` : jusqu'à la fin du tour `last`, ou de la partie.
    pub(super) fn closed(after: usize, last: usize) -> Interval {
        Interval {
            after,
            next: None,
            last,
        }
    }

    /// Jusqu'au play `next`, exclu : une réponse à lui est après lui.
    pub(super) fn until(after: usize, next: usize, last: usize) -> Interval {
        Interval {
            after,
            next: Some(next),
            last,
        }
    }

    fn holds(self, told: Told) -> bool {
        let plays = usize::from(told.plays);

        plays > self.after && self.next.is_none_or(|next| plays <= next) && usize::from(told.turn) <= self.last
    }
}

impl Replies {
    /// Une partie de cette issue : `rival`, ce que l'adversaire y a fait.
    pub(super) fn take_in(&mut self, rival: &Taken<'_>, interval: Interval) {
        // Une carte y est une fois par son nom ; ses actes sont à chacun de ses corps joué dans l'intervalle.
        let mut played: BTreeMap<u16, Vec<u16>> = BTreeMap::new();
        for reply in rival.replies.iter().filter(|reply| interval.holds(reply.told)) {
            played.entry(reply.card).or_default().push(reply.body);
        }
        self.none += i64::from(played.is_empty());
        for (card, bodies) in played {
            let row = self.cards.entry(card).or_default();
            row.games += 1;
            let mut forms: BTreeMap<Stance, Amounts> = BTreeMap::new();
            for act in rival.acts.iter().filter(|act| interval.holds(act.told)) {
                if bodies.contains(&rival.bodies[usize::from(act.play)]) {
                    add(forms.entry(act.stance).or_default(), act.reduced);
                }
            }
            for (form, amounts) in forms {
                let mark = row.marks.entry(name(form, &amounts)).or_insert(Mark {
                    form,
                    reduced: [0; 6],
                    games: 0,
                });
                mark.games += 1;
                for (sum, amount) in mark.reduced.iter_mut().zip(amounts) {
                    *sum += i64::from(amount);
                }
            }
        }
    }
}

fn cards<S: Serializer>(cards: &BTreeMap<u16, Replied>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(cards.iter().map(|(&card, replied)| {
        let marks = replied.marks.values().map(|mark| Marked {
            form: mark.form,
            reduced: &mark.reduced,
            games: mark.games,
        });

        Row {
            card: catalogue()[usize::from(card)],
            games: replied.games,
            counters: marks.collect(),
        }
    }))
}

fn reduced<S: Serializer>(reduced: &[i64; 6], serializer: S) -> Result<S::Ok, S::Error> {
    let targets = Target::ALL.into_iter().zip(*reduced);

    serializer.collect_seq(
        targets
            .filter(|&(_, total)| total > 0)
            .map(|(target, total)| Reduced { target, total }),
    )
}
